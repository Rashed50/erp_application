<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceSettingRequest extends FormRequest
{
    /**
     * Authorization is enforced by the `permission:settings.update` middleware
     * on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'default_shift_start' => ['required', 'date_format:H:i'],
            'default_shift_end' => ['required', 'date_format:H:i'],
            'default_break_minutes' => ['required', 'integer', 'min:0', 'max:720'],
            'standard_work_hours' => ['required', 'numeric', 'min:0', 'max:24'],
            'overtime_threshold_hours' => ['required', 'numeric', 'min:0', 'max:24'],
            'late_grace_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
            'early_leave_grace_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
            'weekend_days' => ['present', 'array'],
            'weekend_days.*' => [
                'string',
                Rule::in(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']),
            ],
        ];
    }
}
