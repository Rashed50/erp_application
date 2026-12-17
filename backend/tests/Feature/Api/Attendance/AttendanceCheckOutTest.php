<?php

use App\Models\AttendanceHoliday;
use App\Models\AttendanceSetting;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\EmployeeWork;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Attendance\AttendanceCalculationService;

function pendingAttendance(string $date, array $attributes = []): DailyAttendance
{
    $employee = Employee::factory()->create();

    return DailyAttendance::create([
        'employee_auto_id' => $employee->id,
        'work_order_id' => $attributes['work_order_id'] ?? null,
        'attendance_date' => $date,
        'attendance_shift_id' => null,
        'status' => $attributes['status'] ?? 'present',
        'source' => 'manual',
        'first_punch_at' => array_key_exists('first_punch_at', $attributes)
            ? $attributes['first_punch_at']
            : "{$date} 09:00:00",
        'last_punch_at' => null,
        'break_minutes' => 60,
        'standard_work_hours' => 8,
        'overtime_threshold_hours' => 8,
        'payable_day_fraction' => 0,
    ]);
}

/**
 * @return array<string, mixed>
 */
function checkOutPayload(DailyAttendance $attendance, string $date, string $outTime = '18:00:00'): array
{
    return [
        'ids' => [$attendance->employee_auto_id],
        'attendance_date' => $date,
        'last_punch_at' => "{$date} {$outTime}",
        'status' => 'present',
    ];
}

describe('preview', function () {
    it('returns 401 when no token is provided', function () {
        $this->postJson('/api/attendance/check-out/preview', [])->assertStatus(401);
    });

    it('returns 403 without the attendance.check_out permission', function () {
        $attendance = pendingAttendance('2026-12-11');

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-11'))
            ->assertStatus(403);
    });

    it('marks a Friday as weekly off with full overtime without saving', function () {
        $attendance = pendingAttendance('2026-12-11');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-11'))
            ->assertOk()
            ->assertJsonPath('data.any_full_overtime', true)
            ->assertJsonPath('data.employees.0.full_overtime', true)
            ->assertJsonPath('data.employees.0.status', 'weekly_off')
            ->assertJsonPath('data.employees.0.reason', 'weekly_off')
            ->assertJsonPath('data.employees.0.worked_hours', 8)
            ->assertJsonPath('data.employees.0.overtime_hours', 8)
            ->assertJsonPath('data.employees.0.approved_overtime_hours', 8);

        $this->assertDatabaseHas('daily_attendances', [
            'id' => $attendance->id,
            'last_punch_at' => null,
            'overtime_hours' => 0,
            'approved_overtime_hours' => 0,
        ]);
    });

    it('marks a global holiday as full overtime and returns its name and status', function () {
        AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-12-10',
            'name' => 'Eid ul-Fitr',
            'holiday_type' => 'public',
            'project_id' => null,
        ]);

        $attendance = pendingAttendance('2026-12-10');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-10'))
            ->assertOk()
            ->assertJsonPath('data.employees.0.full_overtime', true)
            ->assertJsonPath('data.employees.0.status', 'holiday')
            ->assertJsonPath('data.employees.0.reason', 'holiday')
            ->assertJsonPath('data.employees.0.holiday_names', ['Eid ul-Fitr'])
            ->assertJsonPath('data.employees.0.overtime_hours', 8);
    });

    it('uses configured weekend days for weekly off status', function () {
        AttendanceSetting::query()->create([
            'name' => 'default',
            'standard_work_hours' => 9,
            'overtime_threshold_hours' => 9,
            'default_break_minutes' => 60,
            'default_shift_start' => '08:00:00',
            'default_shift_end' => '18:00:00',
            'rules' => ['weekend_days' => ['Sunday']],
        ]);

        $sunday = pendingAttendance('2026-12-13');
        $saturday = pendingAttendance('2026-12-12');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', [
                'ids' => [$sunday->employee_auto_id],
                'attendance_date' => '2026-12-13',
                'last_punch_at' => '2026-12-13 18:00:00',
            ])
            ->assertOk()
            ->assertJsonPath('data.employees.0.status', 'weekly_off')
            ->assertJsonPath('data.employees.0.full_overtime', true);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', [
                'ids' => [$saturday->employee_auto_id],
                'attendance_date' => '2026-12-12',
                'last_punch_at' => '2026-12-12 18:00:00',
            ])
            ->assertOk()
            ->assertJsonPath('data.employees.0.status', 'present')
            ->assertJsonPath('data.employees.0.full_overtime', false);
    });

    it('gives a holiday priority over weekly off status', function () {
        AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-12-11',
            'name' => 'Friday Holiday',
            'holiday_type' => 'public',
            'project_id' => null,
        ]);

        $attendance = pendingAttendance('2026-12-11');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-11'))
            ->assertOk()
            ->assertJsonPath('data.employees.0.status', 'holiday')
            ->assertJsonPath('data.employees.0.reason', 'weekly_off_holiday');
    });

    it('does not deduct break when the employee works less than 5 hours', function () {
        $attendance = pendingAttendance('2026-12-09');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-09', '13:00:00'))
            ->assertOk()
            ->assertJsonPath('data.employees.0.worked_hours', 4)
            ->assertJsonPath('data.employees.0.break_minutes', 0)
            ->assertJsonPath('data.employees.0.overtime_hours', 0);
    });

    it('deducts break when the employee works at least 5 hours', function () {
        $attendance = pendingAttendance('2026-12-09');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-09', '14:00:00'))
            ->assertOk()
            ->assertJsonPath('data.employees.0.worked_hours', 4)
            ->assertJsonPath('data.employees.0.break_minutes', 60);
    });

    it('applies a project holiday only to the matching work order', function () {
        $matchingWorkOrder = WorkOrder::factory()->create();
        $otherWorkOrder = WorkOrder::factory()->create();

        AttendanceHoliday::factory()->forProject($matchingWorkOrder)->create([
            'holiday_date' => '2026-12-10',
            'name' => 'Project Shutdown',
        ]);

        $matching = pendingAttendance('2026-12-10', ['work_order_id' => $matchingWorkOrder->id]);
        $other = pendingAttendance('2026-12-10', ['work_order_id' => $otherWorkOrder->id]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', [
                'ids' => [$matching->employee_auto_id, $other->employee_auto_id],
                'attendance_date' => '2026-12-10',
                'last_punch_at' => '2026-12-10 18:00:00',
            ])
            ->assertOk()
            ->assertJsonPath('data.employees.0.full_overtime', true)
            ->assertJsonPath('data.employees.0.holiday_names', ['Project Shutdown'])
            ->assertJsonPath('data.employees.1.full_overtime', false)
            ->assertJsonPath('data.employees.1.reason', null);
    });

    it('keeps the normal threshold on a regular day', function () {
        $attendance = pendingAttendance('2026-12-09');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-09'))
            ->assertOk()
            ->assertJsonPath('data.any_full_overtime', false)
            ->assertJsonPath('data.employees.0.full_overtime', false)
            ->assertJsonPath('data.employees.0.worked_hours', 8)
            ->assertJsonPath('data.employees.0.overtime_hours', 0)
            ->assertJsonPath('data.employees.0.approved_overtime_hours', 0);
    });

    it('honours an explicitly supplied break instead of the row break', function () {
        $attendance = pendingAttendance('2026-12-09');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', [
                ...checkOutPayload($attendance, '2026-12-09'),
                'break_minutes' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('data.employees.0.worked_hours', 9)
            ->assertJsonPath('data.employees.0.overtime_hours', 1);
    });

    it('reports an employee who has not checked in', function () {
        $attendance = pendingAttendance('2026-12-09', ['first_punch_at' => null]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-09'))
            ->assertOk()
            ->assertJsonPath('data.employees.0.error', 'Record IN first before recording OUT.')
            ->assertJsonPath('data.any_full_overtime', false);
    });

    it('rejects an OUT time that is not after the IN time', function () {
        $attendance = pendingAttendance('2026-12-09');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-09', '08:00:00'))
            ->assertOk()
            ->assertJsonPath('data.employees.0.error', 'OUT time must be later than IN time. Overnight shifts are not handled by this endpoint.');
    });
});

describe('pending out list', function () {
    it('returns the attendance IN time for each pending employee', function () {
        pendingAttendance('2026-12-15');

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/attendance/get-employees-for-attendance-out?date=2026-12-15')
            ->assertOk()
            ->assertJsonPath('data.employees.0.attendance.status', 'present')
            ->assertJsonPath('data.employees.0.attendance.first_punch_at', '2026-12-15 09:00:00');
    });

    it('includes employees checked in on a weekly off or holiday', function () {
        pendingAttendance('2026-12-11', ['status' => 'weekly_off']);
        pendingAttendance('2026-12-10', ['status' => 'holiday']);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/attendance/get-employees-for-attendance-out?date=2026-12-11')
            ->assertOk()
            ->assertJsonPath('data.employees.0.attendance.status', 'weekly_off');

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/attendance/get-employees-for-attendance-out?date=2026-12-10')
            ->assertOk()
            ->assertJsonPath('data.employees.0.attendance.status', 'holiday');
    });
});

describe('check-out', function () {
    it('returns 403 without the attendance.check_out permission', function () {
        $attendance = pendingAttendance('2026-12-11');

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/attendance/check-out', checkOutPayload($attendance, '2026-12-11'))
            ->assertStatus(403);
    });

    it('saves weekly off status and full auto-approved overtime on a Friday', function () {
        $attendance = pendingAttendance('2026-12-11');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out', checkOutPayload($attendance, '2026-12-11'))
            ->assertOk()
            ->assertJsonPath('data.0.full_overtime', true)
            ->assertJsonPath('data.0.status', 'weekly_off')
            ->assertJsonPath('data.0.reason', 'weekly_off');

        $this->assertDatabaseHas('daily_attendances', [
            'id' => $attendance->id,
            'status' => 'weekly_off',
            'last_punch_at' => '2026-12-11 18:00:00',
            'break_minutes' => 60,
            'worked_hours' => 8,
            'overtime_hours' => 8,
            'approved_overtime_hours' => 8,
            'payable_day_fraction' => 1,
        ]);
    });

    it('saves holiday status and full auto-approved overtime on a holiday', function () {
        AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-12-10',
            'name' => 'Victory Day',
            'holiday_type' => 'public',
            'project_id' => null,
        ]);

        $attendance = pendingAttendance('2026-12-10');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out', checkOutPayload($attendance, '2026-12-10'))
            ->assertOk()
            ->assertJsonPath('data.0.full_overtime', true)
            ->assertJsonPath('data.0.status', 'holiday')
            ->assertJsonPath('data.0.holiday_names', ['Victory Day']);

        $this->assertDatabaseHas('daily_attendances', [
            'id' => $attendance->id,
            'status' => 'holiday',
            'worked_hours' => 8,
            'overtime_hours' => 8,
            'approved_overtime_hours' => 8,
        ]);
    });

    it('keeps approved overtime at zero on a regular day', function () {
        $attendance = pendingAttendance('2026-12-09');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out', checkOutPayload($attendance, '2026-12-09'))
            ->assertOk()
            ->assertJsonPath('data.0.full_overtime', false);

        $this->assertDatabaseHas('daily_attendances', [
            'id' => $attendance->id,
            'worked_hours' => 8,
            'overtime_hours' => 0,
            'approved_overtime_hours' => 0,
        ]);
    });

    it('returns 422 when the employee has no IN record', function () {
        $attendance = pendingAttendance('2026-12-09', ['first_punch_at' => null]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out', checkOutPayload($attendance, '2026-12-09'))
            ->assertStatus(422);
    });

    it('returns 422 when OUT has already been recorded', function () {
        $attendance = pendingAttendance('2026-12-09');
        $attendance->update(['last_punch_at' => '2026-12-09 18:00:00']);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out', checkOutPayload($attendance, '2026-12-09'))
            ->assertStatus(422);
    });
});

describe('monthly summary', function () {
    it('excludes worked weekly off from working days but keeps its worked and approved overtime hours', function () {
        $employee = Employee::factory()->create();

        DailyAttendance::create([
            'employee_auto_id' => $employee->id,
            'attendance_date' => '2026-12-10',
            'status' => 'present',
            'source' => 'manual',
            'first_punch_at' => '2026-12-10 09:00:00',
            'last_punch_at' => '2026-12-10 18:00:00',
            'worked_hours' => 8,
            'approved_overtime_hours' => 0,
            'payable_day_fraction' => 1,
        ]);

        DailyAttendance::create([
            'employee_auto_id' => $employee->id,
            'attendance_date' => '2026-12-11',
            'status' => 'weekly_off',
            'source' => 'manual',
            'first_punch_at' => '2026-12-11 09:00:00',
            'last_punch_at' => '2026-12-11 18:00:00',
            'worked_hours' => 8,
            'overtime_hours' => 8,
            'approved_overtime_hours' => 8,
            'payable_day_fraction' => 1,
        ]);

        app(AttendanceCalculationService::class)->generateMonthlyWorkRecords(2026, 12);

        $work = EmployeeWork::query()
            ->where('employee_id', $employee->id)
            ->whereDate('salary_month', '2026-12-01')
            ->firstOrFail();

        expect((float) $work->working_days)->toBe(1.0)
            ->and((float) $work->present_days)->toBe(1.0)
            ->and((float) $work->total_working_hours)->toBe(16.0)
            ->and((float) $work->overtime_hours)->toBe(8.0);
    });
});
