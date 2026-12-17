<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
// use App\Http\Requests\Attendance\StoreManualAttendanceRequest;
// use App\Models\DailyAttendance;
// use App\Models\Employee;
// use App\Services\Attendance\AttendanceCalculationService;
// use Illuminate\Http\Request;

use App\Http\Requests\Attendance\ProcessAttendanceLogsRequest;
use App\Http\Resources\EmployeeResource;
use App\Http\Responses\ApiResponse;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\WorkOrder;
use App\Rules\Approved;
use App\Services\Attendance\AttendanceCalculationService;
use App\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function __construct(private readonly EmployeeService $employeeService) {}

    public function index(Request $request)
    {
        $query = DailyAttendance::query()->with('employee');

        if ($request->filled('date')) {
            $query->whereDate('attendance_date', $request->date);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('attendance_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('attendance_date', '<=', $request->date_to);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('employee_id')) {

            $employee = Employee::query()->where('employee_code', $request->employee_id)->first();
            if (! $employee) {
                return response()->json(['data' => [], 'message' => 'Employee not found.']);
            }
            $query->where('employee_auto_id', $employee->id);
        }

        return $query->orderByDesc('attendance_date')
            ->paginate(min(max((int) $request->input('per_page', 25), 1), 200));
    }

    public function getEmployeesForAttendanceIN(Request $request): JsonResponse
    {
        $employee_ids = explode(',', $request->input('employee_code', ''));

        // Trim, remove empties,
        $employee_ids = collect($employee_ids)->map(fn ($id) => trim($id))->filter()->values()->all();

        $presentIds = DailyAttendance::query()
            ->whereDate('attendance_date', $request->date)
            ->whereIn('status', ['present', 'late', 'half_day', 'offsite', 'holiday', 'weekly_off'])
            ->pluck('employee_auto_id')
            ->toArray();

        $not_in_Employees = $this->employeeService
            ->getActiveEmployeesForAttendanceIN($employee_ids)
            ->whereNotIn('id', $presentIds)
            ->values();

        return ApiResponse::success([
            'employees' => EmployeeResource::collection($not_in_Employees),
            'form_data' => $request->all(),
            'presentIds' => $presentIds,
        ]);
    }

    public function getEmployeesForAttendanceOUT(Request $request, AttendanceCalculationService $service): JsonResponse
    {

        $employee_ids = explode(',', $request->input('employee_code', ''));
        $employee_ids = collect($employee_ids)->map(fn ($id) => trim($id))->filter()->values()->all();

        $pendingEmployees = $service->getDailyAttendancePunchOutPendingEmployees($employee_ids, $request->date);

        return ApiResponse::success([
            'employees' => $pendingEmployees,
            'form_data' => $request->all(),
            'ids' => $employee_ids,
        ]);
    }

    public function show(DailyAttendance $dailyAttendance)
    {
        return $dailyAttendance->load('employee', 'shift', 'adjustments');
    }

    public function checkIn(Request $request, AttendanceCalculationService $service): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'first_punch_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'shift_id' => ['nullable'],
            'status' => [
                'required',
                'string',
                'in:present,absent,late,half_day,leave,holiday,weekly_off,incomplete,offsite',
            ],
            'work_order_id' => ['required', 'integer', 'exists:work_orders,id', new Approved(WorkOrder::class)],
        ]);

        foreach ($data['ids'] as $employeeId) {
            $service->manualCheckIn(
                $employeeId,
                $data['attendance_date'],
                $data['first_punch_at'],
                $request->user()?->id,
                $data['status'],
                $data['work_order_id']
            );
        }

        return response()->json([
            'message' => count($data['ids']).' employee(s) IN recorded. OUT is pending.',
        ], 201);
    }

    public function checkOut(Request $request, AttendanceCalculationService $service): JsonResponse
    {

        // return response()->json(['status' => 200, 'success' => true, 'dd' => $request->all()]);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'last_punch_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'shift_id' => ['nullable'],
            'status' => [
                'required',
                'string',
                'in:present,absent,late,half_day,leave,holiday,weekly_off,incomplete,offsite',
            ],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
        ]);

        $results = [];

        foreach ($data['ids'] as $employeeId) {
            $result = $service->manualCheckOut(
                $employeeId,
                $data['attendance_date'],
                $data['last_punch_at'],
                $request->user()?->id,
                array_key_exists('break_minutes', $data) ? (int) $data['break_minutes'] : null
            );

            $attendance = $result['attendance'];
            $calculation = $result['calculation'];

            $results[] = [
                'employee_auto_id' => $attendance->employee_auto_id,
                'employee_code' => $attendance->employee?->employee_code,
                'name' => $attendance->employee?->name,
                'worked_hours' => $calculation['worked_hours'],
                'overtime_hours' => $calculation['overtime_hours'],
                'approved_overtime_hours' => $calculation['approved_overtime_hours'],
                'full_overtime' => $calculation['full_overtime'],
                'status' => $attendance->status,
                'reason' => $calculation['reason'],
                'holiday_names' => $calculation['holiday_names'],
            ];
        }

        return response()->json([
            'message' => count($data['ids']).' employee(s) OUT recorded; hours and overtime calculated.',
            'data' => $results,
        ]);
    }

    /**
     * Calculate the OUT result for the confirmation modal without saving.
     */
    public function previewCheckOut(Request $request, AttendanceCalculationService $service): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'last_punch_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
        ]);

        $result = $service->previewCheckOuts(
            $data['ids'],
            $data['attendance_date'],
            $data['last_punch_at'],
            array_key_exists('break_minutes', $data) ? (int) $data['break_minutes'] : null,
        );

        return ApiResponse::success($result);
    }

    public function update(Request $request, int $id, AttendanceCalculationService $service): JsonResponse
    {
        $attendance = DailyAttendance::findOrFail($id);

        $data = $request->validate([
            'status' => ['required', 'string', Rule::in([
                'present',
                'absent',
                'late',
                'half_day',
                'leave',
                'holiday',
                'weekly_off',
                'incomplete',
                'offsite',
            ])],
            'first_punch_at' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'last_punch_at' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ]);

        if (
            $data['first_punch_at'] && $data['last_punch_at']
            && $data['last_punch_at'] < $data['first_punch_at']
        ) {
            return response()->json([
                'message' => 'Last punch cannot be before first punch.',
            ], 422);
        }

        $updated = $service->recalculateManual([
            'attendance_date' => $attendance->attendance_date->toDateString(),
            'status' => $data['status'],
            'first_punch_at' => $data['first_punch_at'] ?? null,
            'last_punch_at' => $data['last_punch_at'] ?? null,
            'notes' => $attendance->notes,
            'break_minutes' => $attendance->break_minutes,
        ], $attendance->employee_auto_id, $request->user()?->emp_auto_id);

        return response()->json([
            'message' => 'Attendance updated successfully.',
            'data' => $updated->load('employee'),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        DailyAttendance::findOrFail($id)->delete();

        return response()->json(['message' => 'Attendance deleted successfully.']);
    }

    public function processLogs(
        ProcessAttendanceLogsRequest $request,
        AttendanceCalculationService $service
    ) {
        return response()->json([
            'message' => 'Attendance log processing completed.',
            'data' => $service->processDate($request->validated('date'), $request->validated('device_serial_number')),
        ]);
    }

    public function generateMonthlyRecords(
        Request $request,
        AttendanceCalculationService $service
    ) {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2200'],
            'month' => ['required', 'integer', 'between:1,12'],
        ]);

        $result = $service->generateMonthlyWorkRecords(
            $data['year'],
            $data['month']
        );

        return response()->json([
            'message' => 'Monthly work records generated successfully.',
            'data' => $result,
        ]);
    }

    private function actorEmployeeAutoId(Request $request): ?int
    {
        $value = $request->user()?->emp_auto_id;

        return $value !== null ? (int) $value : null;
    }
}
