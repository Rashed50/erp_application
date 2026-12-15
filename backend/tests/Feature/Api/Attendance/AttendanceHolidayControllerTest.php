<?php

use App\Models\AttendanceHoliday;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\AttendanceHolidaySeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function holidayFeedIcs(): string
{
    return implode("\r\n", [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Office Holidays//EN',
        'BEGIN:VEVENT',
        'UID:20260221@officeholidays',
        'DTSTART;VALUE=DATE:20260221',
        "SUMMARY;LANGUAGE=en-us:Language Martyrs' Day",
        'END:VEVENT',
        'BEGIN:VEVENT',
        'UID:20260320@officeholidays',
        'DTSTART;VALUE=DATE:20260320',
        'SUMMARY;LANGUAGE=en-us:Jumatul Bidah',
        'END:VEVENT',
        'BEGIN:VEVENT',
        'UID:20260326@officeholidays',
        'DTSTART;VALUE=DATE:20260326',
        'SUMMARY;LANGUAGE=en-us:Shab e-',
        ' Barat',
        'END:VEVENT',
        'BEGIN:VEVENT',
        'UID:20251216@officeholidays',
        'DTSTART;VALUE=DATE:20251216',
        'SUMMARY;LANGUAGE=en-us:Victory Day',
        'END:VEVENT',
        'END:VCALENDAR',
    ]);
}

describe('index', function () {
    it('returns 401 when no token is provided', function () {
        $this->getJson('/api/attendance/holidays')->assertStatus(401);
    });

    it('returns 403 without the settings.update permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/attendance/holidays')
            ->assertStatus(403);
    });

    it('lists holidays for the requested year and type', function () {
        AttendanceHoliday::factory()->create(['holiday_date' => '2025-12-16', 'name' => 'Victory Day']);
        AttendanceHoliday::factory()->create(['holiday_date' => '2026-05-01', 'name' => 'May Day']);
        AttendanceHoliday::factory()->create(['holiday_date' => '2026-02-21', 'name' => "Language Martyrs' Day"]);
        AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-04-01',
            'name' => 'Office Day',
            'holiday_type' => 'company',
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/attendance/holidays?year=2026&holiday_type=public')
            ->assertOk()
            ->assertJsonCount(2, 'data.holidays')
            ->assertJsonPath('data.holidays.0.name', "Language Martyrs' Day")
            ->assertJsonPath('data.holidays.1.name', 'May Day');
    });

    it('searches holidays by name', function () {
        AttendanceHoliday::factory()->create(['name' => 'Eid ul-Fitr', 'holiday_date' => '2026-03-21']);
        AttendanceHoliday::factory()->create(['name' => 'Victory Day', 'holiday_date' => '2026-12-16']);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/attendance/holidays?search=eid')
            ->assertOk()
            ->assertJsonCount(1, 'data.holidays')
            ->assertJsonPath('data.holidays.0.name', 'Eid ul-Fitr');
    });

    it('returns the available years including the current year', function () {
        $this->travelTo('2026-06-01');

        AttendanceHoliday::factory()->create(['holiday_date' => '2025-12-16', 'name' => 'Victory Day']);

        $this->actingAs(adminUser(), 'sanctum')
            ->getJson('/api/attendance/holidays')
            ->assertOk()
            ->assertJsonPath('data.years', [2026, 2025]);
    });
});

describe('store', function () {
    it('returns 403 for a user without the settings.update permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/attendance/holidays', ['holiday_date' => '2026-02-21'])
            ->assertStatus(403);
    });

    it('requires the date, name and type', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['holiday_date', 'name', 'holiday_type'], 'data');
    });

    it('rejects an unknown holiday type', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [
                'holiday_date' => '2026-02-21',
                'name' => 'Language Martyrs\' Day',
                'holiday_type' => 'national',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['holiday_type'], 'data');
    });

    it('creates a public holiday', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [
                'holiday_date' => '2026-02-21',
                'name' => "Language Martyrs' Day",
                'holiday_type' => 'public',
                'is_paid' => true,
                'notes' => 'Observed nationwide.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.holiday_date', '2026-02-21')
            ->assertJsonPath('data.name', "Language Martyrs' Day")
            ->assertJsonPath('data.holiday_type', 'public')
            ->assertJsonPath('data.project_id', null)
            ->assertJsonPath('data.is_paid', true);

        $this->assertDatabaseHas('attendance_holidays', [
            'holiday_date' => '2026-02-21',
            'name' => "Language Martyrs' Day",
            'holiday_type' => 'public',
            'project_id' => null,
            'is_paid' => true,
        ]);
    });

    it('forces project_id to null for company and public holidays', function () {
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [
                'holiday_date' => '2026-04-01',
                'name' => 'Office Day',
                'holiday_type' => 'company',
                'project_id' => $workOrder->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.project_id', null);

        $this->assertDatabaseHas('attendance_holidays', [
            'name' => 'Office Day',
            'holiday_type' => 'company',
            'project_id' => null,
        ]);
    });

    it('requires a work order for a project holiday', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [
                'holiday_date' => '2026-04-01',
                'name' => 'Project Day',
                'holiday_type' => 'project',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['project_id'], 'data');
    });

    it('rejects a work order that does not exist', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [
                'holiday_date' => '2026-04-01',
                'name' => 'Project Day',
                'holiday_type' => 'project',
                'project_id' => 9999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['project_id'], 'data');
    });

    it('creates a project holiday for a work order', function () {
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [
                'holiday_date' => '2026-04-01',
                'name' => 'Project Day',
                'holiday_type' => 'project',
                'project_id' => $workOrder->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.project_id', $workOrder->id)
            ->assertJsonPath('data.project.work_order_no', $workOrder->work_order_no);

        $this->assertDatabaseHas('attendance_holidays', [
            'holiday_date' => '2026-04-01',
            'name' => 'Project Day',
            'holiday_type' => 'project',
            'project_id' => $workOrder->id,
        ]);
    });

    it('rejects an exact duplicate holiday', function () {
        AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-02-21',
            'name' => "Language Martyrs' Day",
            'holiday_type' => 'public',
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [
                'holiday_date' => '2026-02-21',
                'name' => "Language Martyrs' Day",
                'holiday_type' => 'public',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['holiday_date'], 'data');
    });

    it('allows two different holidays on the same date', function () {
        AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-03-20',
            'name' => 'Jumatul Bidah',
            'holiday_type' => 'public',
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays', [
                'holiday_date' => '2026-03-20',
                'name' => 'Eid ul-Fitr Holiday',
                'holiday_type' => 'public',
            ])
            ->assertStatus(201);
    });
});

describe('update', function () {
    it('returns 403 for a user without the settings.update permission', function () {
        $holiday = AttendanceHoliday::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson("/api/attendance/holidays/{$holiday->id}", ['name' => 'Changed'])
            ->assertStatus(403);
    });

    it('updates a holiday', function () {
        $holiday = AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-02-21',
            'name' => "Language Martyrs' Day",
            'notes' => null,
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->putJson("/api/attendance/holidays/{$holiday->id}", [
                'holiday_date' => '2026-02-21',
                'name' => "Language Martyrs' Day",
                'holiday_type' => 'public',
                'notes' => 'Updated note.',
            ])
            ->assertOk()
            ->assertJsonPath('data.notes', 'Updated note.');

        $this->assertDatabaseHas('attendance_holidays', [
            'id' => $holiday->id,
            'notes' => 'Updated note.',
        ]);
    });

    it('clears the work order when a project holiday becomes a company holiday', function () {
        $workOrder = WorkOrder::factory()->create();
        $holiday = AttendanceHoliday::factory()->forProject($workOrder)->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->putJson("/api/attendance/holidays/{$holiday->id}", [
                'holiday_date' => $holiday->holiday_date->toDateString(),
                'name' => $holiday->name,
                'holiday_type' => 'company',
                'project_id' => $workOrder->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.holiday_type', 'company')
            ->assertJsonPath('data.project_id', null);
    });

    it('returns 404 for a holiday that does not exist', function () {
        $this->actingAs(adminUser(), 'sanctum')
            ->putJson('/api/attendance/holidays/9999', [
                'holiday_date' => '2026-02-21',
                'name' => "Language Martyrs' Day",
                'holiday_type' => 'public',
            ])
            ->assertNotFound();
    });
});

describe('destroy', function () {
    it('returns 403 for a user without the settings.update permission', function () {
        $holiday = AttendanceHoliday::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->deleteJson("/api/attendance/holidays/{$holiday->id}")
            ->assertStatus(403);
    });

    it('deletes a holiday', function () {
        $holiday = AttendanceHoliday::factory()->create();

        $this->actingAs(adminUser(), 'sanctum')
            ->deleteJson("/api/attendance/holidays/{$holiday->id}")
            ->assertOk();

        $this->assertDatabaseMissing('attendance_holidays', ['id' => $holiday->id]);
    });
});

describe('seeder', function () {
    it('seeds the 2026 public holidays idempotently', function () {
        (new AttendanceHolidaySeeder)->run();

        $this->assertDatabaseCount('attendance_holidays', 34);
        $this->assertDatabaseHas('attendance_holidays', [
            'holiday_date' => '2026-03-26',
            'name' => 'Independence Day',
            'holiday_type' => 'public',
            'is_paid' => true,
        ]);

        (new AttendanceHolidaySeeder)->run();

        $this->assertDatabaseCount('attendance_holidays', 34);
    });
});

describe('sync', function () {
    it('returns 403 for a user without the settings.update permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/attendance/holidays/sync/preview', ['year' => 2026])
            ->assertStatus(403);
    });

    it('previews the feed without writing holidays', function () {
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(holidayFeedIcs())]);

        AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-03-20',
            'name' => 'Jumatul Bidah',
            'holiday_type' => 'public',
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays/sync/preview', ['year' => 2026])
            ->assertOk()
            ->assertJsonPath('data.year', 2026)
            ->assertJsonPath('data.new', 2)
            ->assertJsonPath('data.existing', 1)
            ->assertJsonCount(3, 'data.holidays')
            ->assertJsonPath('data.holidays.0.name', "Language Martyrs' Day")
            ->assertJsonPath('data.holidays.2.name', 'Shab e-Barat');

        $this->assertDatabaseCount('attendance_holidays', 1);
    });

    it('imports only the new holidays and is idempotent', function () {
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(holidayFeedIcs())]);

        AttendanceHoliday::factory()->create([
            'holiday_date' => '2026-03-20',
            'name' => 'Jumatul Bidah',
            'holiday_type' => 'public',
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays/sync', ['year' => 2026])
            ->assertOk()
            ->assertJsonPath('data.imported', 2)
            ->assertJsonPath('data.skipped', 1);

        $this->assertDatabaseCount('attendance_holidays', 3);
        $this->assertDatabaseHas('attendance_holidays', [
            'holiday_date' => '2026-03-26',
            'name' => 'Shab e-Barat',
            'holiday_type' => 'public',
            'is_paid' => true,
        ]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays/sync', ['year' => 2026])
            ->assertOk()
            ->assertJsonPath('data.imported', 0)
            ->assertJsonPath('data.skipped', 3);

        $this->assertDatabaseCount('attendance_holidays', 3);
    });

    it('returns 502 when the feed cannot be fetched', function () {
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('', 500)]);

        $this->actingAs(adminUser(), 'sanctum')
            ->postJson('/api/attendance/holidays/sync/preview', ['year' => 2026])
            ->assertStatus(502);
    });
});
