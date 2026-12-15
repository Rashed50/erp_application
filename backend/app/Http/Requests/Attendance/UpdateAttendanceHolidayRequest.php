<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Validation\Rules\Unique;

class UpdateAttendanceHolidayRequest extends StoreAttendanceHolidayRequest
{
    /**
     * Let the holiday being edited keep its own row.
     */
    protected function uniqueHolidayRule(): Unique
    {
        return parent::uniqueHolidayRule()
            ->ignore($this->route('attendance_holiday'));
    }
}
