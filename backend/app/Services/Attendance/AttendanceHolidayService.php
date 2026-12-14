<?php

namespace App\Services\Attendance;

use App\Models\AttendanceHoliday;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class AttendanceHolidayService
{
    /**
     * @param  array{year?: ?int, holiday_type?: ?string, search?: ?string}  $filters
     * @return array{holidays: Collection<int, AttendanceHoliday>, years: list<int>}
     */
    public function all(array $filters): array
    {
        $holidays = AttendanceHoliday::query()
            ->with('project:id,work_order_no,work_title')
            ->when($filters['year'] ?? null, fn ($query, $year) => $query->whereYear('holiday_date', $year))
            ->when($filters['holiday_type'] ?? null, fn ($query, $type) => $query->where('holiday_type', $type))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('holiday_date')
            ->orderBy('id')
            ->get();

        return [
            'holidays' => $holidays,
            'years' => $this->years(),
        ];
    }

    /**
     * @return list<int>
     */
    public function years(): array
    {
        $years = AttendanceHoliday::query()
            ->orderByDesc('holiday_date')
            ->pluck('holiday_date')
            ->map(fn ($date) => Carbon::parse($date)->year)
            ->unique()
            ->values()
            ->all();

        $currentYear = (int) now()->year;

        if (! in_array($currentYear, $years, true)) {
            $years[] = $currentYear;
        }

        rsort($years);

        return $years;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): AttendanceHoliday
    {
        return AttendanceHoliday::create($this->normalize($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AttendanceHoliday $holiday, array $data): AttendanceHoliday
    {
        $holiday->fill($this->normalize($data))->save();

        return $holiday;
    }

    public function delete(AttendanceHoliday $holiday): void
    {
        $holiday->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        return [
            ...Arr::only($data, ['holiday_date', 'name', 'holiday_type', 'notes']),
            'project_id' => ($data['holiday_type'] ?? null) === 'project'
                ? ($data['project_id'] ?? null)
                : null,
            'is_paid' => (bool) ($data['is_paid'] ?? true),
        ];
    }
}
