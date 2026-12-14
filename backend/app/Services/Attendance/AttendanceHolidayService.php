<?php

namespace App\Services\Attendance;

use App\Models\AttendanceHoliday;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
     * Import holidays from a CSV file. Rows that are already present are
     * skipped rather than reported as failures.
     *
     * @return array{imported: int, skipped: int, failed: int, errors: list<array{line: int, message: string}>}
     */
    public function importCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => __('The uploaded file could not be read.'),
            ]);
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '');

            if ($header === false) {
                throw ValidationException::withMessages([
                    'file' => __('The CSV file is empty.'),
                ]);
            }

            $header = $this->normalizeHeader($header);

            if (array_diff(['holiday_date', 'name'], $header) !== []) {
                throw ValidationException::withMessages([
                    'file' => __('The CSV must include the holiday_date and name columns.'),
                ]);
            }

            $imported = 0;
            $skipped = 0;
            $errors = [];
            $line = 1;
            $rows = 0;

            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                if (++$rows > 1000) {
                    $errors[] = [
                        'line' => $line,
                        'message' => __('Import is limited to 1,000 rows.'),
                    ];

                    break;
                }

                $payload = $this->payloadFromRow($row, $header);
                $validator = Validator::make($payload, $this->importRules($payload));

                if ($validator->fails()) {
                    $errors[] = [
                        'line' => $line,
                        'message' => $validator->errors()->first(),
                    ];

                    continue;
                }

                if ($this->isDuplicate($payload)) {
                    $skipped++;

                    continue;
                }

                AttendanceHoliday::create($payload);
                $imported++;
            }
        } finally {
            fclose($handle);
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'failed' => count($errors),
            'errors' => $errors,
        ];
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

    /**
     * @param  array<int, string|null>  $header
     * @return array<int, string>
     */
    private function normalizeHeader(array $header): array
    {
        return array_map(function ($column) {
            $column = (string) $column;

            // Strip the UTF-8 BOM that spreadsheet exports often prepend.
            $column = preg_replace('/^\xEF\xBB\xBF/', '', $column);

            return strtolower(trim($column));
        }, $header);
    }

    /**
     * @param  array<int, string|null>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        return array_filter($row, fn ($value) => trim((string) $value) !== '') === [];
    }

    /**
     * @param  array<int, string|null>  $row
     * @param  array<int, string>  $header
     * @return array<string, mixed>
     */
    private function payloadFromRow(array $row, array $header): array
    {
        $values = [];

        foreach ($header as $index => $column) {
            $values[$column] = trim((string) ($row[$index] ?? ''));
        }

        $type = $values['holiday_type'] ?? '';
        $type = $type !== '' ? $type : 'public';
        $projectId = null;

        if ($type === 'project' && ($values['work_order_no'] ?? '') !== '') {
            $projectId = WorkOrder::query()
                ->where('work_order_no', $values['work_order_no'])
                ->value('id');
        }

        $isPaidRaw = $values['is_paid'] ?? '';

        // Accept the spellings a spreadsheet produces; anything else is kept
        // as-is so the boolean validation rule reports it on the row.
        $isPaid = match (strtolower($isPaidRaw)) {
            '', '1', 'true', 'yes' => true,
            '0', 'false', 'no' => false,
            default => $isPaidRaw,
        };

        return [
            'holiday_date' => $values['holiday_date'] ?? '',
            'name' => $values['name'] ?? '',
            'holiday_type' => $type,
            'project_id' => $projectId,
            'is_paid' => $isPaid,
            'notes' => ($values['notes'] ?? '') !== '' ? $values['notes'] : null,
            'work_order_no' => $values['work_order_no'] ?? '',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function importRules(array $payload): array
    {
        return [
            'holiday_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:150'],
            'holiday_type' => ['required', Rule::in(['public', 'company', 'project'])],
            'project_id' => [
                'nullable',
                'integer',
                Rule::requiredIf($payload['holiday_type'] === 'project'),
                'exists:work_orders,id',
            ],
            'is_paid' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function isDuplicate(array $payload): bool
    {
        return AttendanceHoliday::query()
            ->where('holiday_date', $payload['holiday_date'])
            ->where('holiday_type', $payload['holiday_type'])
            ->when(
                $payload['holiday_type'] === 'project',
                fn ($query) => $query->where('project_id', $payload['project_id']),
                fn ($query) => $query->whereNull('project_id')->where('name', $payload['name']),
            )
            ->exists();
    }
}
