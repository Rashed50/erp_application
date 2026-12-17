<?php

namespace App\Services\Attendance;

use App\Models\AttendanceAdjustment;
use App\Models\AttendanceDevice;
use App\Models\AttendanceHoliday;
use App\Models\AttendanceLog;
use App\Models\AttendanceSetting;
use App\Models\DailyAttendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceCalculationService
{
    private const BREAK_MINIMUM_HOURS = 5.0;

    /** @var list<string> */
    private const DEFAULT_WEEKEND_DAYS = ['Friday', 'Saturday'];

    /**
     * Work out how much of the elapsed shift counts as worked time.
     *
     * The configured break is only deducted once the employee has been present
     * for at least 5 hours. Short shifts keep the full elapsed time.
     *
     * @return array{break_minutes: int, worked_hours: float}
     */
    private function workHours(float $grossHours, int $breakMinutes): array
    {
        $gross = max(0, $grossHours);
        $applyBreak = $gross >= self::BREAK_MINIMUM_HOURS;
        $effectiveBreak = $applyBreak ? max(0, $breakMinutes) : 0;

        return [
            'break_minutes' => $effectiveBreak,
            'worked_hours' => max(0, $gross - ($effectiveBreak / 60)),
        ];
    }

    /**
     * @return list<string>
     */
    private function weekendDays(?AttendanceSetting $settings): array
    {
        $configured = $settings?->rules['weekend_days'] ?? self::DEFAULT_WEEKEND_DAYS;
        $days = is_array($configured) ? $configured : self::DEFAULT_WEEKEND_DAYS;

        return collect($days)
            ->filter(fn ($day) => is_string($day) && trim($day) !== '')
            ->map(fn (string $day) => strtolower(trim($day)))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, AttendanceHoliday>|null  $holidays
     * @return array{is_holiday: bool, is_weekly_off: bool, holiday_names: list<string>, status: string, reason: ?string}
     */
    private function dayContext(
        string $date,
        ?int $workOrderId,
        ?AttendanceSetting $settings,
        ?Collection $holidays = null,
    ): array {
        $day = Carbon::parse($date);

        $holidays ??= AttendanceHoliday::query()
            ->whereDate('holiday_date', $day->toDateString())
            ->get();

        $holidayNames = $holidays
            ->filter(fn (AttendanceHoliday $holiday): bool => $holiday->project_id === null
                || ($workOrderId !== null && (int) $holiday->project_id === (int) $workOrderId))
            ->pluck('name')
            ->values()
            ->all();

        $isHoliday = $holidayNames !== [];
        $isWeeklyOff = in_array(strtolower($day->englishDayOfWeek), $this->weekendDays($settings), true);

        $status = match (true) {
            $isHoliday => 'holiday',
            $isWeeklyOff => 'weekly_off',
            default => 'present',
        };

        $reason = match (true) {
            $isHoliday && $isWeeklyOff => 'weekly_off_holiday',
            $isHoliday => 'holiday',
            $isWeeklyOff => 'weekly_off',
            default => null,
        };

        return [
            'is_holiday' => $isHoliday,
            'is_weekly_off' => $isWeeklyOff,
            'holiday_names' => $holidayNames,
            'status' => $status,
            'reason' => $reason,
        ];
    }

    public function processDate(string $date, ?string $deviceSerialNumber = null): array
    {
        $settings = AttendanceSetting::query()->where('name', 'default')->first();
        $device = $deviceSerialNumber
            ? AttendanceDevice::query()->where('serial_number', $deviceSerialNumber)->firstOrFail()
            : null;

        $query = AttendanceLog::query()
            ->whereDate('event_time', $date)
            ->whereIn('processing_status', ['pending', 'processed']);

        if ($device) {
            $query->where('attendance_device_id', $device->id);
        }

        $logs = $query->orderBy('event_time')->get();
        $groups = $logs->groupBy(fn ($log) => trim((string) $log->pin));
        $holidays = AttendanceHoliday::query()->whereDate('holiday_date', $date)->get();

        $processed = 0;
        $unmapped = 0;
        $skipped = 0;

        foreach ($groups as $pin => $employeeLogs) {
            $employee = Employee::query()->where('id', $pin)->first();

            if (! $employee) {
                AttendanceLog::query()->whereIn('id', $employeeLogs->pluck('id'))
                    ->update(['processing_status' => 'unmapped', 'processing_error' => 'No employee matches device PIN / employee_id.']);
                $unmapped++;

                continue;
            }

            $tz = $device?->timezone ?: $employeeLogs->first()?->device?->timezone ?: config('app.timezone');
            $dayLogs = $employeeLogs->filter(fn ($log) => Carbon::parse($log->event_time, $tz)->toDateString() === $date);
            if ($dayLogs->isEmpty()) {
                continue;
            }

            $first = $dayLogs->min('event_time');
            $last = $dayLogs->max('event_time');
            $attendance = DailyAttendance::query()
                ->where('employee_auto_id', $employee->id)
                ->whereDate('attendance_date', $date)
                ->first();

            if ($attendance && ($attendance->locked_at || $attendance->source === 'manual')) {
                $skipped++;

                continue;
            }

            $breakMinutes = $attendance?->break_minutes ?? $settings?->default_break_minutes ?? 60;
            $standardHours = (float) ($attendance?->standard_work_hours ?? $settings?->standard_work_hours ?? 9);
            $overtimeThreshold = (float) ($attendance?->overtime_threshold_hours ?? $settings?->overtime_threshold_hours ?? 9);

            $firstAt = Carbon::parse($first, $tz);
            $lastAt = Carbon::parse($last, $tz);
            $grossHours = max(0, $firstAt->diffInSeconds($lastAt, false) / 3600);
            $hours = $this->workHours($grossHours, (int) $breakMinutes);
            $breakMinutes = $hours['break_minutes'];
            $workedHours = $hours['worked_hours'];
            $isSinglePunch = $firstAt->equalTo($lastAt);
            $context = $this->dayContext($date, $attendance?->work_order_id, $settings, $holidays);
            $status = $isSinglePunch ? 'incomplete' : $context['status'];
            $fullOvertime = ! $isSinglePunch && ($context['is_holiday'] || $context['is_weekly_off']);
            $overtimeHours = $fullOvertime ? $workedHours : max(0, $workedHours - $overtimeThreshold);
            $approvedOvertimeHours = $fullOvertime ? $workedHours : 0;

            DB::transaction(function () use (
                $employee,
                $date,
                $firstAt,
                $lastAt,
                $breakMinutes,
                $grossHours,
                $workedHours,
                $standardHours,
                $overtimeThreshold,
                $overtimeHours,
                $approvedOvertimeHours,
                $status,
                $dayLogs,
                &$processed
            ) {
                $attendance = DailyAttendance::query()->updateOrCreate(
                    ['employee_auto_id' => $employee->id, 'attendance_date' => $date],
                    [
                        'source' => 'biometric',
                        'status' => $status,
                        'first_punch_at' => $firstAt,
                        'last_punch_at' => $lastAt,
                        'break_minutes' => $breakMinutes,
                        'gross_hours' => round($grossHours, 2),
                        'worked_hours' => round($workedHours, 2),
                        'standard_work_hours' => $standardHours,
                        'overtime_threshold_hours' => $overtimeThreshold,
                        'overtime_hours' => round($overtimeHours, 2),
                        'approved_overtime_hours' => round($approvedOvertimeHours, 2),
                        'payable_day_fraction' => $status === 'incomplete' ? 0 : 1,
                    ]
                );

                AttendanceLog::query()->whereIn('id', $dayLogs->pluck('id'))
                    ->update([
                        'processing_status' => 'processed',
                        'processing_error' => null,
                        'processed_at' => now(),
                    ]);
                $processed++;
            });
        }

        return [
            'date' => $date,
            'groups_found' => $groups->count(),
            'processed_employees' => $processed,
            'unmapped_pin_groups' => $unmapped,
            'skipped_existing_or_locked' => $skipped,
        ];
    }

    public function manualCheckIn(string $employeeId, string $date, string $inTime, ?int $actorId = null, string $status = 'present', ?int $workOrderId = null): DailyAttendance
    {
        $employee = Employee::query()->where('id', $employeeId)->firstOrFail();
        $settings = AttendanceSetting::query()->where('name', 'default')->first();
        $context = $this->dayContext($date, $workOrderId, $settings);
        $effectiveStatus = $status === 'present' ? $context['status'] : $status;

        return DB::transaction(function () use ($employee, $date, $inTime, $actorId, $settings, $effectiveStatus, $workOrderId) {
            $row = DailyAttendance::query()->where('employee_auto_id', $employee->id)
                ->whereDate('attendance_date', $date)->lockForUpdate()->first();

            if ($row?->locked_at) {
                abort(422, 'Attendance record is locked.');
            }
            if ($row?->first_punch_at) {
                abort(422, 'IN has already been recorded for this employee and date.');
            }
            if ($row?->last_punch_at) {
                abort(422, 'OUT has already been recorded for this employee and date.');
            }

            return DailyAttendance::query()->updateOrCreate(
                ['employee_auto_id' => $employee->id, 'attendance_date' => $date],
                [
                    'source' => 'manual',
                    'status' => $effectiveStatus,
                    'first_punch_at' => Carbon::parse($inTime),
                    'last_punch_at' => null,
                    'break_minutes' => $settings?->default_break_minutes ?? 60,
                    'gross_hours' => 0,
                    'worked_hours' => 0,
                    'standard_work_hours' => $settings?->standard_work_hours ?? 9,
                    'overtime_threshold_hours' => $settings?->overtime_threshold_hours ?? 9,
                    'overtime_hours' => 0,
                    'approved_overtime_hours' => 0,
                    'payable_day_fraction' => 0,
                    'entered_by_employee_auto_id' => $actorId,
                    'work_order_id' => $workOrderId,
                ]
            );
        });
    }

    /**
     * Calculate, but do not save, the OUT result for the confirmation modal.
     *
     * @param  list<int|string>  $employeeIds
     * @return array{attendance_date: string, any_full_overtime: bool, employees: list<array<string, mixed>>}
     */
    public function previewCheckOuts(array $employeeIds, string $date, string $outTime, ?int $breakMinutes = null): array
    {
        $settings = AttendanceSetting::query()->where('name', 'default')->first();
        $rows = DailyAttendance::query()
            ->with('employee')
            ->whereDate('attendance_date', $date)
            ->whereIn('employee_auto_id', $employeeIds)
            ->get()
            ->keyBy('employee_auto_id');

        $holidays = AttendanceHoliday::query()->whereDate('holiday_date', $date)->get();
        $out = Carbon::parse($outTime);
        $employees = [];
        $anyFullOvertime = false;

        foreach ($employeeIds as $employeeId) {
            $row = $rows->get($employeeId);
            $employee = $row?->employee;

            $result = [
                'employee_auto_id' => $row?->employee_auto_id ?? (int) $employeeId,
                'employee_code' => $employee?->employee_code,
                'name' => $employee?->name,
                'first_punch_at' => $row?->first_punch_at,
                'last_punch_at' => $out,
                'worked_hours' => 0,
                'overtime_threshold_hours' => 0,
                'overtime_hours' => 0,
                'approved_overtime_hours' => 0,
                'full_overtime' => false,
                'status' => null,
                'reason' => null,
                'holiday_names' => [],
                'error' => null,
            ];

            if (! $row || ! $row->first_punch_at) {
                $employees[] = [...$result, 'error' => 'Record IN first before recording OUT.'];

                continue;
            }

            if ($row->locked_at) {
                $employees[] = [...$result, 'error' => 'Attendance record is locked.'];

                continue;
            }

            if ($row->last_punch_at) {
                $employees[] = [...$result, 'error' => 'OUT has already been recorded for this employee and date.'];

                continue;
            }

            if ($out->lessThanOrEqualTo(Carbon::parse($row->first_punch_at))) {
                $employees[] = [...$result, 'error' => 'OUT time must be later than IN time. Overnight shifts are not handled by this endpoint.'];

                continue;
            }

            $calculation = $this->calculateCheckOut($row, $out, $breakMinutes, $settings, $holidays);
            $anyFullOvertime = $anyFullOvertime || $calculation['full_overtime'];

            $employees[] = [...$result, ...$calculation];
        }

        return [
            'attendance_date' => $date,
            'any_full_overtime' => $anyFullOvertime,
            'employees' => $employees,
        ];
    }

    public function manualCheckOut(string $employeeId, string $date, string $outTime, ?int $actorId = null, ?int $breakMinutes = null): array
    {
        $employee = Employee::query()->where('id', $employeeId)->firstOrFail();
        $settings = AttendanceSetting::query()->where('name', 'default')->first();

        return DB::transaction(function () use ($employee, $date, $outTime, $actorId, $breakMinutes, $settings) {
            $row = DailyAttendance::query()->where('employee_auto_id', $employee->id)
                ->whereDate('attendance_date', $date)->lockForUpdate()->first();

            if (! $row || ! $row->first_punch_at) {
                abort(422, 'Record IN first before recording OUT.');
            }
            if ($row->locked_at) {
                abort(422, 'Attendance record is locked.');
            }
            if ($row->last_punch_at) {
                abort(422, 'OUT has already been recorded for this employee and date.');
            }

            $in = Carbon::parse($row->first_punch_at);
            $out = Carbon::parse($outTime);
            if ($out->lessThanOrEqualTo($in)) {
                abort(422, 'OUT time must be later than IN time. Overnight shifts are not handled by this endpoint.');
            }

            $holidays = AttendanceHoliday::query()->whereDate('holiday_date', $date)->get();
            $calculation = $this->calculateCheckOut($row, $out, $breakMinutes, $settings, $holidays);

            $row->fill([
                'source' => 'manual',
                'status' => $calculation['status'],
                'last_punch_at' => $out,
                'break_minutes' => $calculation['break_minutes'],
                'gross_hours' => $calculation['gross_hours'],
                'worked_hours' => $calculation['worked_hours'],
                'standard_work_hours' => $row->standard_work_hours ?? $settings?->standard_work_hours ?? 9,
                'overtime_threshold_hours' => $calculation['overtime_threshold_hours'],
                'overtime_hours' => $calculation['overtime_hours'],
                'approved_overtime_hours' => $calculation['approved_overtime_hours'],
                'payable_day_fraction' => 1,
                'entered_by_employee_auto_id' => $actorId ?? $row->entered_by_employee_auto_id,
            ])->save();

            return [
                'attendance' => $row->refresh()->load('employee'),
                'calculation' => $calculation,
            ];
        });
    }

    /**
     * Shared OUT math. Weekly-off and holiday work counts every worked hour as
     * overtime and is auto-approved so payroll picks it up.
     *
     * @param  Collection<int, AttendanceHoliday>  $holidays
     * @return array<string, mixed>
     */
    private function calculateCheckOut(DailyAttendance $row, Carbon $out, ?int $breakMinutes, ?AttendanceSetting $settings, Collection $holidays): array
    {
        $in = Carbon::parse($row->first_punch_at);
        $break = $breakMinutes ?? (int) ($row->break_minutes ?? $settings?->default_break_minutes ?? 60);
        $gross = max(0, $in->diffInSeconds($out, false) / 3600);
        $hours = $this->workHours($gross, $break);
        $break = $hours['break_minutes'];
        $worked = $hours['worked_hours'];
        $threshold = (float) ($row->overtime_threshold_hours ?? $settings?->overtime_threshold_hours ?? 9);

        $context = $this->dayContext(
            $row->attendance_date instanceof Carbon ? $row->attendance_date->toDateString() : (string) $row->attendance_date,
            $row->work_order_id,
            $settings,
            $holidays,
        );
        $fullOvertime = $context['is_holiday'] || $context['is_weekly_off'];

        return [
            'break_minutes' => $break,
            'gross_hours' => round($gross, 2),
            'worked_hours' => round($worked, 2),
            'overtime_threshold_hours' => $threshold,
            'overtime_hours' => round($fullOvertime ? $worked : max(0, $worked - $threshold), 2),
            'approved_overtime_hours' => round($fullOvertime ? $worked : 0, 2),
            'payable_day_fraction' => 1,
            'full_overtime' => $fullOvertime,
            'status' => $context['status'],
            'reason' => $context['reason'],
            'holiday_names' => $context['holiday_names'],
        ];
    }

    public function recalculateManual(array $data, int $employeeAutoId, ?int $actorEmployeeAutoId = null): DailyAttendance
    {
        $settings = AttendanceSetting::query()->where('name', 'default')->first();
        $date = $data['attendance_date'];

        $first = ! empty($data['first_punch_at']) ? Carbon::parse($data['first_punch_at']) : null;
        $last = ! empty($data['last_punch_at']) ? Carbon::parse($data['last_punch_at']) : null;
        $breakMinutes = (int) ($data['break_minutes'] ?? $settings?->default_break_minutes ?? 60);
        $standardHours = (float) ($settings?->standard_work_hours ?? 9);
        $threshold = (float) ($settings?->overtime_threshold_hours ?? 9);

        $gross = ($first && $last && $last->greaterThanOrEqualTo($first))
            ? $first->diffInSeconds($last, false) / 3600
            : 0;
        $hours = $this->workHours($gross, $breakMinutes);
        $breakMinutes = $hours['break_minutes'];
        $worked = $hours['worked_hours'];
        $status = $data['status'] ?? (($first && $last && ! $first->equalTo($last)) ? 'present' : 'incomplete');

        return DB::transaction(function () use (
            $data,
            $employeeAutoId,
            $actorEmployeeAutoId,
            $date,
            $first,
            $last,
            $breakMinutes,
            $standardHours,
            $threshold,
            $gross,
            $worked,
            $status,
            $settings
        ) {
            $existing = DailyAttendance::query()
                ->where('employee_auto_id', $employeeAutoId)
                ->whereDate('attendance_date', $date)
                ->lockForUpdate()->first();

            if ($existing?->locked_at) {
                abort(422, 'This attendance record is locked and cannot be edited.');
            }

            $context = $this->dayContext($date, $existing?->work_order_id, $settings);
            $effectiveStatus = ($status === 'present' && $first && $last)
                ? $context['status']
                : $status;
            $fullOvertime = in_array($effectiveStatus, ['holiday', 'weekly_off'], true);
            $overtime = $fullOvertime ? $worked : max(0, $worked - $threshold);
            $approvedOvertime = $fullOvertime ? $worked : 0;
            $payableFraction = $data['payable_day_fraction']
                ?? match ($effectiveStatus) {
                    'present', 'holiday', 'weekly_off' => 1,
                    'half_day' => 0.5,
                    default => 0,
                };

            $values = [
                'source' => 'manual',
                'status' => $effectiveStatus,
                'first_punch_at' => $first,
                'last_punch_at' => $last,
                'break_minutes' => $breakMinutes,
                'gross_hours' => round($gross, 2),
                'worked_hours' => round($worked, 2),
                'standard_work_hours' => $standardHours,
                'overtime_threshold_hours' => $threshold,
                'overtime_hours' => round($overtime, 2),
                'payable_day_fraction' => (float) $payableFraction,
                'notes' => $data['notes'] ?? null,
                'entered_by_employee_auto_id' => $actorEmployeeAutoId,
                'approved_overtime_hours' => round($approvedOvertime, 2),
            ];

            if ($existing) {
                AttendanceAdjustment::query()->create([
                    'daily_attendance_id' => $existing->id,
                    'requested_by_employee_auto_id' => $actorEmployeeAutoId,
                    'old_values' => $existing->only([
                        'status',
                        'first_punch_at',
                        'last_punch_at',
                        'break_minutes',
                        'worked_hours',
                        'overtime_hours',
                        'approved_overtime_hours',
                        'notes',
                    ]),
                    'requested_values' => $values,
                    'reason' => $data['adjustment_reason'] ?? 'Manual attendance update',
                    'status' => 'approved',
                    'reviewed_by_employee_auto_id' => $actorEmployeeAutoId,
                    'reviewed_at' => now(),
                ]);
            }

            return DailyAttendance::query()->updateOrCreate(
                ['employee_auto_id' => $employeeAutoId, 'attendance_date' => $date],
                $values
            );
        });
    }

    public function generateMonthlyWorkRecords(int $year, int $month): array
    {
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $salaryMonth = $startDate->toDateString();

        return DB::transaction(function () use (
            $startDate,
            $endDate,
            $salaryMonth
        ) {
            // Find employees who have attendance records for this month.
            $employeeIds = DB::table('daily_attendances')
                ->whereBetween('attendance_date', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->distinct()
                ->pluck('employee_auto_id');

            $processed = 0;

            foreach ($employeeIds as $employeeId) {
                $records = DB::table('daily_attendances')
                    ->where('employee_auto_id', $employeeId)
                    ->whereBetween('attendance_date', [
                        $startDate->toDateString(),
                        $endDate->toDateString(),
                    ])
                    ->get();

                $workingDays = 0;
                $presentDays = 0;
                $absentDays = 0;
                $paidLeaveDays = 0;
                $unpaidLeaveDays = 0;
                $totalWorkingHours = 0;
                $overtimeHours = 0;

                foreach ($records as $record) {
                    $status = $record->status;

                    // Exclude holidays and weekly off days from scheduled
                    // working days. Incomplete records remain reviewable.
                    if (! in_array($status, ['holiday', 'weekly_off'])) {
                        $workingDays++;
                    }

                    // Use payable day fractions for present-day totals.
                    if (in_array($status, ['present', 'late', 'offsite'])) {
                        $presentDays += (float) $record->payable_day_fraction;
                    } elseif ($status === 'half_day') {
                        $presentDays += (float) $record->payable_day_fraction;
                    } elseif ($status === 'absent') {
                        $absentDays++;
                    }

                    // Sum recorded working hours.
                    $totalWorkingHours += (float) $record->worked_hours;

                    // Only approved overtime is included in payroll-ready totals.
                    $overtimeHours += (float) $record->approved_overtime_hours;
                }

                // Count approved leave by its leave type.
                $leaves = DB::table('attendance_leaves')
                    ->where('employee_auto_id', $employeeId)
                    ->whereBetween('leave_date', [
                        $startDate->toDateString(),
                        $endDate->toDateString(),
                    ])
                    ->where('status', 'approved')
                    ->get(['leave_type', 'day_fraction']);

                foreach ($leaves as $leave) {
                    if ($leave->leave_type === 'unpaid') {
                        $unpaidLeaveDays += (float) $leave->day_fraction;
                    } else {
                        $paidLeaveDays += (float) $leave->day_fraction;
                    }
                }

                // Create or update one monthly summary per employee.
                DB::table('emp_works')->updateOrInsert(
                    [
                        'employee_id' => $employeeId,
                        'salary_month' => $salaryMonth,
                    ],
                    [
                        'working_days' => $workingDays,
                        'present_days' => round($presentDays, 2),
                        'absent_days' => $absentDays,
                        'paid_leave_days' => round($paidLeaveDays, 2),
                        'unpaid_leave_days' => round($unpaidLeaveDays, 2),
                        'total_working_hours' => round($totalWorkingHours, 2),
                        'overtime_hours' => round($overtimeHours, 2),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                $processed++;
            }

            return [
                'salary_month' => $salaryMonth,
                'employees_processed' => $processed,
            ];
        });
    }

    /**
     * Employees waiting for OUT, with the attendance row (IN time and status)
     * the OUT screen lists beside each employee.
     *
     * @param  array<int, string>  $employeeIds
     */
    public function getDailyAttendancePunchOutPendingEmployees(array $employeeIds, string $date, ?string $workOrderId = null): Collection
    {
        $query = DailyAttendance::query()
            ->whereDate('attendance_date', $date)
            ->whereIn('status', ['present', 'holiday', 'weekly_off'])
            ->whereNull('last_punch_at')
            ->with(['employee', 'shift']);

        if (! empty($employeeIds)) {
            $query->whereHas('employee', function ($q) use ($employeeIds) {
                $q->whereIn('employee_code', $employeeIds);
            });
        }
        if ($workOrderId) {
            $query->where('work_order_id', $workOrderId);
        }

        return $query->get()
            ->map(function (DailyAttendance $attendance): ?array {
                $employee = $attendance->employee;

                if (! $employee) {
                    return null;
                }

                return [
                    'id' => $employee->id,
                    'emp_auto_id' => $employee->id,
                    'employee_code' => $employee->employee_code,
                    'name' => $employee->name,
                    'shift' => $attendance->shift ? [
                        'id' => $attendance->shift->id,
                        'name' => $attendance->shift->name,
                    ] : null,
                    'shift_name' => $attendance->shift?->name,
                    'attendance' => [
                        'id' => $attendance->id,
                        'status' => $attendance->status,
                        'attendance_date' => $attendance->attendance_date?->toDateString(),
                        'first_punch_at' => $attendance->first_punch_at?->format('Y-m-d H:i:s'),
                        'last_punch_at' => $attendance->last_punch_at?->format('Y-m-d H:i:s'),
                    ],
                ];
            })
            ->filter()
            ->values();
    }
}
