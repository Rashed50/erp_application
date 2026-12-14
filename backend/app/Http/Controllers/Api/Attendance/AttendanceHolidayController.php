<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\StoreAttendanceHolidayRequest;
use App\Http\Requests\Attendance\UpdateAttendanceHolidayRequest;
use App\Http\Resources\AttendanceHolidayResource;
use App\Http\Responses\ApiResponse;
use App\Models\AttendanceHoliday;
use App\Services\Attendance\AttendanceHolidayService;
use App\Services\Attendance\AttendanceHolidaySyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class AttendanceHolidayController extends Controller
{
    public function __construct(
        private readonly AttendanceHolidayService $attendanceHolidayService,
        private readonly AttendanceHolidaySyncService $attendanceHolidaySyncService,
    ) {}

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

    /**
     * Fetch the online feed and return what would be imported. Nothing is
     * written until the admin confirms through `sync`.
     */
    public function syncPreview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2200'],
        ]);

        try {
            $result = $this->attendanceHolidaySyncService->preview($data['year']);
        } catch (RuntimeException $exception) {
            return ApiResponse::error($exception->getMessage(), 502);
        }

        return ApiResponse::success($result);
    }

    public function sync(Request $request): JsonResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2200'],
        ]);

        try {
            $result = $this->attendanceHolidaySyncService->apply($data['year']);
        } catch (RuntimeException $exception) {
            return ApiResponse::error($exception->getMessage(), 502);
        }

        return ApiResponse::success($result, __('Holidays synced successfully.'));
    }
}
