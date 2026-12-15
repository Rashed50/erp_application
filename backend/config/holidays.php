<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Online holiday feed
    |--------------------------------------------------------------------------
    |
    | OfficeHolidays publishes a public iCalendar feed per country. The clean
    | feed omits the country name from event titles. Sync only previews the
    | feed; an admin still confirms before rows are written.
    |
    */

    'feed_url' => env('HOLIDAY_FEED_URL', 'https://www.officeholidays.com/ics-clean/bangladesh'),

    'feed_user_agent' => env('HOLIDAY_FEED_USER_AGENT', 'ERP-HolidaySync/1.0'),

    'cache_ttl_minutes' => (int) env('HOLIDAY_FEED_CACHE_MINUTES', 360),

    'timeout_seconds' => (int) env('HOLIDAY_FEED_TIMEOUT', 15),

];
