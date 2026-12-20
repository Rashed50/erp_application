<?php

use App\Models\AttendanceSetting;
use App\Models\AttendanceShift;
use App\Models\User;

describe('show', function () {
    it('returns 401 when no token is provided', function () {
        $this->getJson('/api/attendance/settings')->assertStatus(401);
    });

    it('returns 403 without the settings.update permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/attendance/settings')
            ->assertStatus(403);
    });

    it('returns the default office hours and weekly off days', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/attendance/settings')
            ->assertOk()
            ->assertJsonPath('data.default_shift_start', '08:00')
            ->assertJsonPath('data.default_shift_end', '18:00')
            ->assertJsonPath('data.default_break_minutes', 60)
            ->assertJsonPath('data.standard_work_hours', 9)
            ->assertJsonPath('data.overtime_threshold_hours', 9)
            ->assertJsonPath('data.weekend_days', ['Friday', 'Saturday']);
    });
});

describe('update', function () {
    it('returns 403 for a user without the settings.update permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson('/api/attendance/settings', [])
            ->assertStatus(403);
    });

    it('validates required fields and weekend day names', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->putJson('/api/attendance/settings', [
                'default_shift_start' => '08:00',
                'default_shift_end' => '18:00',
                'default_break_minutes' => 60,
                'standard_work_hours' => 9,
                'overtime_threshold_hours' => 9,
                'weekend_days' => ['Funday'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['weekend_days.0'], 'data');
    });

    it('updates office hours, break, thresholds and weekend days', function () {
        AttendanceShift::query()->create([
            'name' => 'Standard Day Shift',
            'code' => 'DAY_STD',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'break_minutes' => 60,
            'standard_work_hours' => 8,
            'overtime_threshold_hours' => 8,
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->putJson('/api/attendance/settings', [
                'default_shift_start' => '08:30',
                'default_shift_end' => '17:30',
                'default_break_minutes' => 45,
                'standard_work_hours' => 8.5,
                'overtime_threshold_hours' => 8.5,
                'late_grace_minutes' => 15,
                'early_leave_grace_minutes' => 10,
                'weekend_days' => ['Friday', 'Saturday', 'Sunday'],
            ])
            ->assertOk()
            ->assertJsonPath('data.default_shift_start', '08:30')
            ->assertJsonPath('data.default_shift_end', '17:30')
            ->assertJsonPath('data.default_break_minutes', 45)
            ->assertJsonPath('data.standard_work_hours', 8.5)
            ->assertJsonPath('data.overtime_threshold_hours', 8.5)
            ->assertJsonPath('data.late_grace_minutes', 15)
            ->assertJsonPath('data.weekend_days', ['Friday', 'Saturday', 'Sunday']);

        $settings = AttendanceSetting::query()->where('name', 'default')->firstOrFail();

        expect($settings->default_shift_start)->toBe('08:30:00')
            ->and($settings->default_shift_end)->toBe('17:30:00')
            ->and($settings->default_break_minutes)->toBe(45)
            ->and($settings->standard_work_hours)->toBe(8.5)
            ->and($settings->overtime_threshold_hours)->toBe(8.5)
            ->and($settings->rules['weekend_days'])->toBe(['Friday', 'Saturday', 'Sunday']);

        $this->assertDatabaseHas('attendance_shifts', [
            'code' => 'DAY_STD',
            'start_time' => '08:30:00',
            'end_time' => '17:30:00',
            'break_minutes' => 45,
            'standard_work_hours' => 8.5,
            'overtime_threshold_hours' => 8.5,
        ]);
    });
});

describe('working hours', function () {
    it('returns the default shift times to any authenticated user', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/attendance/working-hours')
            ->assertOk()
            ->assertJsonPath('data.default_shift_start', '08:00')
            ->assertJsonPath('data.default_shift_end', '18:00')
            ->assertJsonPath('data.default_break_minutes', 60);
    });

    it('reflects updated working settings', function () {
        $admin = adminUser();

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/attendance/settings', [
                'default_shift_start' => '08:30',
                'default_shift_end' => '17:30',
                'default_break_minutes' => 45,
                'standard_work_hours' => 8.5,
                'overtime_threshold_hours' => 8.5,
                'weekend_days' => ['Friday', 'Saturday'],
            ])
            ->assertOk();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/attendance/working-hours')
            ->assertOk()
            ->assertJsonPath('data.default_shift_start', '08:30')
            ->assertJsonPath('data.default_shift_end', '17:30')
            ->assertJsonPath('data.default_break_minutes', 45);
    });
});
