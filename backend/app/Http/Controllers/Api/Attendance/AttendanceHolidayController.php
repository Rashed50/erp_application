<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ImportAttendanceHolidaysRequest;
use App\Http\Requests\Attendance\StoreAttendanceHolidayRequest;
use App\Http\Requests\Attendance\UpdateAttendanceHolidayRequest;
use App\Http\Resources\AttendanceHolidayResource;
use App\Http\Responses\ApiResponse;
use App\Models\AttendanceHoliday;
use App\Services\Attendance\AttendanceHolidayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceHolidayController extends Controller
{
    public function __construct(private readonly AttendanceHolidayService $attendanceHolidayService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2200'],
            'holiday_type' => ['nullable', Rule::in(['public', 'company', 'project'])],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $result = $this->attendanceHolidayService->all($filters);

        return ApiResponse::success([
            'holidays' => AttendanceHolidayResource::collection($result['holidays']),
            'years' => $result['years'],
        ]);
    }

    public function store(StoreAttendanceHolidayRequest $request): JsonResponse
    {
        $holiday = $this->attendanceHolidayService->create($request->validated());
        $holiday->load('project:id,work_order_no,work_title');

        return ApiResponse::success(new AttendanceHolidayResource($holiday), __('Holiday created successfully.'), 201);
    }

    public function update(UpdateAttendanceHolidayRequest $request, AttendanceHoliday $attendanceHoliday): JsonResponse
    {
        $holiday = $this->attendanceHolidayService->update($attendanceHoliday, $request->validated());
        $holiday->load('project:id,work_order_no,work_title');

        return ApiResponse::success(new AttendanceHolidayResource($holiday), __('Holiday updated successfully.'));
    }

    public function destroy(AttendanceHoliday $attendanceHoliday): JsonResponse
    {
        $this->attendanceHolidayService->delete($attendanceHoliday);

        return ApiResponse::success(message: __('Holiday deleted successfully.'));
    }

    public function import(ImportAttendanceHolidaysRequest $request): JsonResponse
    {
        $result = $this->attendanceHolidayService->importCsv($request->file('file'));

        return ApiResponse::success($result, __('Holidays imported successfully.'));
    }
}
