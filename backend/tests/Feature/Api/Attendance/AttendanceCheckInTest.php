<?php

use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkOrder;

/**
 * @return array<string, mixed>
 */
function checkInPayload(Employee $employee, ?WorkOrder $workOrder): array
{
    return [
        'ids' => [$employee->id],
        'attendance_date' => '2026-12-15',
        'first_punch_at' => '2026-12-15 09:00:00',
        'shift_id' => null,
        'status' => 'present',
        'work_order_id' => $workOrder?->id,
    ];
}

describe('check-in', function () {
    it('returns 403 without the attendance.check_in permission', function () {
        $employee = Employee::factory()->create();
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/attendance/check-in', checkInPayload($employee, $workOrder))
            ->assertStatus(403);
    });

    it('returns 422 when no work order is selected', function () {
        $employee = Employee::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-in', checkInPayload($employee, null))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['work_order_id'], 'data');

        expect(DailyAttendance::query()->count())->toBe(0);
    });

    it('records the IN punch with the selected work order', function () {
        $employee = Employee::factory()->create();
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-in', checkInPayload($employee, $workOrder))
            ->assertStatus(201);

        $attendance = DailyAttendance::query()->where('employee_auto_id', $employee->id)->first();

        expect($attendance)->not->toBeNull()
            ->and($attendance->attendance_date->toDateString())->toBe('2026-12-15')
            ->and($attendance->work_order_id)->toBe($workOrder->id)
            ->and($attendance->source)->toBe('manual')
            ->and($attendance->status)->toBe('present');
    });

    it('rejects a work order that is not approved', function () {
        $employee = Employee::factory()->create();
        $workOrder = WorkOrder::factory()->pending()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-in', checkInPayload($employee, $workOrder))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['work_order_id'], 'data');
    });

    it('records weekly_off status when checking in on a weekly off day', function () {
        $employee = Employee::factory()->create();
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/check-in', [
                ...checkInPayload($employee, $workOrder),
                'attendance_date' => '2026-12-11',
                'first_punch_at' => '2026-12-11 09:00:00',
            ])
            ->assertStatus(201);

        $attendance = DailyAttendance::query()
            ->where('employee_auto_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-11')
            ->first();

        expect($attendance?->status)->toBe('weekly_off');
    });
});
