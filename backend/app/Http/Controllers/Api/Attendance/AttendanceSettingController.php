<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\UpdateAttendanceSettingRequest;
use App\Http\Responses\ApiResponse;
use App\Models\AttendanceSetting;
use App\Models\AttendanceShift;
use Illuminate\Http\JsonResponse;

class AttendanceSettingController extends Controller
{
    public function show(): JsonResponse
    {
        return ApiResponse::success($this->payload($this->defaultSetting()));
    }

    /**
     * Read-only working hours for attendance screens that only need the
     * default IN/OUT times, available without the settings.update permission.
     */
    public function workingHours(): JsonResponse
    {
        $settings = $this->defaultSetting();

        return ApiResponse::success([
            'default_shift_start' => $this->shortTime((string) $settings->default_shift_start),
            'default_shift_end' => $this->shortTime((string) $settings->default_shift_end),
            'default_break_minutes' => (int) $settings->default_break_minutes,
            'standard_work_hours' => (float) $settings->standard_work_hours,
            'overtime_threshold_hours' => (float) $settings->overtime_threshold_hours,
        ]);
    }

    public function update(UpdateAttendanceSettingRequest $request): JsonResponse
    {
        $data = $request->validated();
        $settings = $this->defaultSetting();
        $rules = is_array($settings->rules) ? $settings->rules : [];
        $rules['weekend_days'] = array_values($data['weekend_days']);

        $start = $this->normalizeTime($data['default_shift_start']);
        $end = $this->normalizeTime($data['default_shift_end']);

        $settings->fill([
            'default_shift_start' => $start,
            'default_shift_end' => $end,
            'default_break_minutes' => (int) $data['default_break_minutes'],
            'standard_work_hours' => (float) $data['standard_work_hours'],
            'overtime_threshold_hours' => (float) $data['overtime_threshold_hours'],
            'late_grace_minutes' => (int) ($data['late_grace_minutes'] ?? $settings->late_grace_minutes ?? 0),
            'early_leave_grace_minutes' => (int) ($data['early_leave_grace_minutes'] ?? $settings->early_leave_grace_minutes ?? 0),
            'rules' => $rules,
        ])->save();

        // Keep the seeded standard day shift aligned with the global office hours.
        AttendanceShift::query()->where('code', 'DAY_STD')->update([
            'start_time' => $start,
            'end_time' => $end,
            'break_minutes' => (int) $data['default_break_minutes'],
            'standard_work_hours' => (float) $data['standard_work_hours'],
            'overtime_threshold_hours' => (float) $data['overtime_threshold_hours'],
            'updated_at' => now(),
        ]);

        return ApiResponse::success($this->payload($settings->refresh()), __('Attendance settings updated successfully.'));
    }

    private function defaultSetting(): AttendanceSetting
    {
        return AttendanceSetting::query()->firstOrCreate(
            ['name' => 'default'],
            [
                'standard_work_hours' => 9.00,
                'overtime_threshold_hours' => 9.00,
                'default_break_minutes' => 60,
                'default_shift_start' => '08:00:00',
                'default_shift_end' => '18:00:00',
                'late_grace_minutes' => 10,
                'early_leave_grace_minutes' => 5,
                'deduct_break_from_worked_hours' => true,
                'overtime_requires_approval' => true,
                'allow_manual_attendance' => true,
                'allow_manual_override_of_device_logs' => false,
                'default_daily_status' => 'present',
                'rules' => ['weekend_days' => ['Friday', 'Saturday']],
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(AttendanceSetting $settings): array
    {
        $rules = is_array($settings->rules) ? $settings->rules : [];
        $weekendDays = $rules['weekend_days'] ?? ['Friday', 'Saturday'];

        return [
            'default_shift_start' => $this->shortTime((string) $settings->default_shift_start),
            'default_shift_end' => $this->shortTime((string) $settings->default_shift_end),
            'default_break_minutes' => (int) $settings->default_break_minutes,
            'standard_work_hours' => (float) $settings->standard_work_hours,
            'overtime_threshold_hours' => (float) $settings->overtime_threshold_hours,
            'late_grace_minutes' => (int) $settings->late_grace_minutes,
            'early_leave_grace_minutes' => (int) $settings->early_leave_grace_minutes,
            'weekend_days' => is_array($weekendDays) ? array_values($weekendDays) : ['Friday', 'Saturday'],
        ];
    }

    private function normalizeTime(string $value): string
    {
        return strlen($value) === 5 ? $value.':00' : $value;
    }

    private function shortTime(string $value): string
    {
        return substr($value, 0, 5);
    }
}
