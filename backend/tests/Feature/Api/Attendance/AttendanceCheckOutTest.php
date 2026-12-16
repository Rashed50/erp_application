<?php

use App\Models\AttendanceHoliday;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkOrder;

function pendingAttendance(string $date, array $attributes = []): DailyAttendance
{
    $employee = Employee::factory()->create();

    return DailyAttendance::create([
        'employee_auto_id' => $employee->id,
        'work_order_id' => $attributes['work_order_id'] ?? null,
        'attendance_date' => $date,
        'attendance_shift_id' => null,
        'status' => 'present',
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

    it('marks a Friday as full overtime without saving', function () {
        $attendance = pendingAttendance('2026-12-11');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out/preview', checkOutPayload($attendance, '2026-12-11'))
            ->assertOk()
            ->assertJsonPath('data.any_full_overtime', true)
            ->assertJsonPath('data.employees.0.full_overtime', true)
            ->assertJsonPath('data.employees.0.reason', 'friday')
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

    it('marks a global holiday as full overtime and returns its name', function () {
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
            ->assertJsonPath('data.employees.0.reason', 'holiday')
            ->assertJsonPath('data.employees.0.holiday_names', ['Eid ul-Fitr'])
            ->assertJsonPath('data.employees.0.overtime_hours', 8);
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
});

describe('check-out', function () {
    it('returns 403 without the attendance.check_out permission', function () {
        $attendance = pendingAttendance('2026-12-11');

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/attendance/check-out', checkOutPayload($attendance, '2026-12-11'))
            ->assertStatus(403);
    });

    it('saves full, auto-approved overtime on a Friday', function () {
        $attendance = pendingAttendance('2026-12-11');

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-out', checkOutPayload($attendance, '2026-12-11'))
            ->assertOk()
            ->assertJsonPath('data.0.full_overtime', true)
            ->assertJsonPath('data.0.reason', 'friday');

        $this->assertDatabaseHas('daily_attendances', [
            'id' => $attendance->id,
            'status' => 'present',
            'last_punch_at' => '2026-12-11 18:00:00',
            'break_minutes' => 60,
            'worked_hours' => 8,
            'overtime_hours' => 8,
            'approved_overtime_hours' => 8,
            'payable_day_fraction' => 1,
        ]);
    });

    it('saves full, auto-approved overtime on a holiday', function () {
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
            ->assertJsonPath('data.0.holiday_names', ['Victory Day']);

        $this->assertDatabaseHas('daily_attendances', [
            'id' => $attendance->id,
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
