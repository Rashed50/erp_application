<?php

namespace App\Services\Attendance;

class IcsCalendarParser
{
    /**
     * Extract the dated event names from an iCalendar feed.
     *
     * @return list<array{holiday_date: string, name: string}>
     */
    public function parse(string $contents, int $year): array
    {
        $contents = str_replace(["\r\n", "\r"], "\n", $contents);
        $lines = $this->unfold(explode("\n", $contents));

        $events = [];
        $event = null;

        foreach ($lines as $line) {
            if ($line === 'BEGIN:VEVENT') {
                $event = [];

                continue;
            }

            if ($line === 'END:VEVENT') {
                $parsed = $event === null ? null : $this->parseEvent($event, $year);

                if ($parsed !== null) {
                    $events[] = $parsed;
                }

                $event = null;

                continue;
            }

            if ($event === null || ! str_contains($line, ':')) {
                continue;
            }

            [$property, $value] = explode(':', $line, 2);

            // Properties can carry parameters, e.g. DTSTART;VALUE=DATE.
            $name = strtoupper(explode(';', $property)[0]);

            if (in_array($name, ['DTSTART', 'SUMMARY'], true) && ! isset($event[$name])) {
                $event[$name] = $value;
            }
        }

        // A feed can repeat an event; keep the first occurrence of each pair.
        $events = collect($events)
            ->unique(fn (array $event) => $event['holiday_date'].'|'.$event['name'])
            ->sortBy([['holiday_date', 'asc'], ['name', 'asc']])
            ->values()
            ->all();

        return $events;
    }

    /**
     * iCalendar folds long lines with a leading space or tab on the
     * continuation line.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function unfold(array $lines): array
    {
        $unfolded = [];

        foreach ($lines as $line) {
            $line = rtrim($line);

            if ($unfolded !== [] && $line !== '' && ($line[0] === ' ' || $line[0] === "\t")) {
                $unfolded[array_key_last($unfolded)] .= substr($line, 1);

                continue;
            }

            $unfolded[] = $line;
        }

        return $unfolded;
    }

    /**
     * @param  array<string, string>  $event
     * @return array{holiday_date: string, name: string}|null
     */
    private function parseEvent(array $event, int $year): ?array
    {
        $start = $event['DTSTART'] ?? '';
        $name = $event['SUMMARY'] ?? '';

        if (! preg_match('/^(\d{4})(\d{2})(\d{2})/', $start, $matches)) {
            return null;
        }

        $date = "{$matches[1]}-{$matches[2]}-{$matches[3]}";
        $name = $this->unescape($name);

        if ($name === '' || ! str_starts_with($date, $year.'-')) {
            return null;
        }

        return ['holiday_date' => $date, 'name' => $name];
    }

    private function unescape(string $value): string
    {
        $value = str_replace(
            ['\\N', '\\n', '\\,', '\\;', '\\\\'],
            ["\n", "\n", ',', ';', '\\'],
            $value,
        );

        return trim($value);
    }
}
