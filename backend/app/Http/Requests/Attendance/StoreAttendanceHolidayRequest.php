<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreAttendanceHolidayRequest extends FormRequest
{
    /**
     * Authorization is enforced by the `permission:settings.update`
     * middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only project holidays carry a work order; every other type is global.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('holiday_type') !== 'project') {
            $this->merge(['project_id' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'holiday_date' => ['required', 'date', $this->uniqueHolidayRule()],
            'name' => ['required', 'string', 'max:150'],
            'holiday_type' => ['required', Rule::in(['public', 'company', 'project'])],
            'project_id' => [
                'nullable',
                'integer',
                Rule::requiredIf($this->input('holiday_type') === 'project'),
                'exists:work_orders,id',
            ],
            'is_paid' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Two different global holidays may share a date (for example Jumatul
     * Bidah and an Eid holiday), so those are keyed by name as well. A project
     * holiday follows the table's (date, project, type) unique constraint.
     */
    protected function uniqueHolidayRule(): Unique
    {
        return Rule::unique('attendance_holidays')
            ->where(fn ($query) => $query
                ->where('holiday_type', $this->input('holiday_type'))
                ->when(
                    $this->input('holiday_type') === 'project',
                    fn ($query) => $query->where('project_id', $this->input('project_id')),
                    fn ($query) => $query->whereNull('project_id')->where('name', $this->input('name')),
                ));
    }
}
