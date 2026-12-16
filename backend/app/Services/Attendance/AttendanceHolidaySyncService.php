<?php

namespace App\Services\Attendance;

use App\Models\AttendanceHoliday;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AttendanceHolidaySyncService
{
    public function __construct(private readonly IcsCalendarParser $parser) {}

    /**
     * Fetch a year from the feed and show what would change, without writing.
     *
     * @return array{source: string, year: int, new: int, existing: int, holidays: list<array{holiday_date: string, name: string, status: string}>}
     */
    public function preview(int $year): array
    {
        $holidays = [];
        $new = 0;
        $existing = 0;

        foreach ($this->feedHolidays($year) as $holiday) {
            $status = $this->exists($holiday) ? 'existing' : 'new';
            $status === 'existing' ? $existing++ : $new++;

            $holidays[] = [...$holiday, 'status' => $status];
        }

        return [
            'source' => (string) config('holidays.feed_url'),
            'year' => $year,
            'new' => $new,
            'existing' => $existing,
            'holidays' => $holidays,
        ];
    }

    /**
     * Add the feed's holidays that are not already in the table.
     *
     * @return array{year: int, imported: int, skipped: int}
     */
    public function apply(int $year): array
    {
        $imported = 0;
        $skipped = 0;

        foreach ($this->feedHolidays($year) as $holiday) {
            if ($this->exists($holiday)) {
                $skipped++;

                continue;
            }

            AttendanceHoliday::create([
                'holiday_date' => $holiday['holiday_date'],
                'name' => $holiday['name'],
                'holiday_type' => 'public',
                'project_id' => null,
                'is_paid' => true,
            ]);

            $imported++;
        }

        return ['year' => $year, 'imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * @return list<array{holiday_date: string, name: string}>
     */
    private function feedHolidays(int $year): array
    {
        $feed = Cache::remember(
            'attendance-holidays-feed:'.md5((string) config('holidays.feed_url')),
            now()->addMinutes((int) config('holidays.cache_ttl_minutes', 360)),
            fn () => $this->fetchFeed(),
        );

        return $this->parser->parse($feed, $year);
    }

    private function fetchFeed(): string
    {
        try {
            $response = Http::timeout((int) config('holidays.timeout_seconds', 15))
                ->withUserAgent((string) config('holidays.feed_user_agent', 'ERP-HolidaySync/1.0'))
                ->get((string) config('holidays.feed_url'));
        } catch (ConnectionException $exception) {
            throw new RuntimeException(__('Could not reach the holiday feed.'), previous: $exception);
        }

        if ($response->failed()) {
            throw new RuntimeException(__('Could not fetch the holiday feed (HTTP :status).', [
                'status' => $response->status(),
            ]));
        }

        return $response->body();
    }

    /**
     * @param  array{holiday_date: string, name: string}  $holiday
     */
    private function exists(array $holiday): bool
    {
        return AttendanceHoliday::query()
            ->where('holiday_date', $holiday['holiday_date'])
            ->where('holiday_type', 'public')
            ->where('name', $holiday['name'])
            ->whereNull('project_id')
            ->exists();
    }
}
