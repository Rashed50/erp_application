<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ImportAttendanceHolidaysRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // CSV exported from Excel can arrive as text/plain, text/csv, or
            // application/vnd.ms-excel, so match the content type rather than
            // the filename extension.
            'file' => [
                'required',
                'file',
                'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel',
                'max:2048',
            ],
        ];
    }
}
