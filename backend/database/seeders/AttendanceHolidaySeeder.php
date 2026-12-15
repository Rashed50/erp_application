<?php

namespace Database\Seeders;

use App\Models\AttendanceHoliday;
use Illuminate\Database\Seeder;

class AttendanceHolidaySeeder extends Seeder
{
    /**
     * Bangladesh public holidays for 2026.
     *
     * Islamic/Bengali calendar dates are based on the published 2026 holiday
     * calendars; verify them against the Cabinet Division gazette before using
     * them for payroll decisions.
     *
     * @var list<array{0: string, 1: string}>
     */
    private const HOLIDAYS_2026 = [
        ['2026-02-04', 'Shab-e-Barat'],
        ['2026-02-11', 'Election Day'],
        ['2026-02-12', 'Election Day Holiday'],
        ['2026-02-21', 'Language Martyrs\' Day'],
        ['2026-03-17', 'Shab-e-Qadr'],
        ['2026-03-19', 'Eid ul-Fitr Holiday'],
        ['2026-03-20', 'Jumatul Bidah'],
        ['2026-03-20', 'Eid ul-Fitr Holiday'],
        ['2026-03-21', 'Eid ul-Fitr'],
        ['2026-03-22', 'Eid ul-Fitr Holiday'],
        ['2026-03-23', 'Eid ul-Fitr Holiday'],
        ['2026-03-26', 'Independence Day'],
        ['2026-04-13', 'Chaitra Sankranti'],
        ['2026-04-14', 'Bengali New Year'],
        ['2026-05-01', 'May Day'],
        ['2026-05-01', 'Buddha Purnima'],
        ['2026-05-25', 'Eid al-Adha Holiday'],
        ['2026-05-26', 'Eid al-Adha Holiday'],
        ['2026-05-27', 'Eid al-Adha Holiday'],
        ['2026-05-28', 'Eid al-Adha'],
        ['2026-05-29', 'Eid al-Adha Holiday'],
        ['2026-05-30', 'Eid al-Adha Holiday'],
        ['2026-05-31', 'Eid al-Adha Holiday'],
        ['2026-06-17', 'Muharram'],
        ['2026-06-26', 'Ashura'],
        ['2026-08-05', 'Student-People Uprising Day'],
        ['2026-08-26', 'Eid e-Milad-un Nabi'],
        ['2026-09-04', 'Janmashtami'],
        ['2026-10-20', 'Mahanabami'],
        ['2026-10-21', 'Durga Puja'],
        ['2026-10-22', 'Durga Puja Holiday'],
        ['2026-11-07', 'National Revolution and Solidarity Day'],
        ['2026-12-16', 'Victory Day'],
        ['2026-12-25', 'Christmas Day'],
    ];

    public function run(): void
    {
        foreach (self::HOLIDAYS_2026 as [$date, $name]) {
            AttendanceHoliday::query()->firstOrCreate(
                [
                    'holiday_date' => $date,
                    'name' => $name,
                    'holiday_type' => 'public',
                    'project_id' => null,
                ],
                ['is_paid' => true],
            );
        }
    }
}
