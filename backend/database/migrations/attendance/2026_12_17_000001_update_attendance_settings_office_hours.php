<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $setting = DB::table('attendance_settings')->where('name', 'default')->first();

        if ($setting) {
            $rules = json_decode((string) $setting->rules, true);
            $rules = is_array($rules) ? $rules : [];
            $rules['weekend_days'] = ['Friday', 'Saturday'];

            DB::table('attendance_settings')->where('id', $setting->id)->update([
                'default_shift_start' => '08:00:00',
                'default_shift_end' => '18:00:00',
                'standard_work_hours' => 9.00,
                'overtime_threshold_hours' => 9.00,
                'default_break_minutes' => 60,
                'rules' => json_encode($rules),
                'updated_at' => now(),
            ]);
        }

        DB::table('attendance_shifts')->where('code', 'DAY_STD')->update([
            'start_time' => '08:00:00',
            'end_time' => '18:00:00',
            'break_minutes' => 60,
            'standard_work_hours' => 9.00,
            'overtime_threshold_hours' => 9.00,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $setting = DB::table('attendance_settings')->where('name', 'default')->first();

        if ($setting) {
            $rules = json_decode((string) $setting->rules, true);
            $rules = is_array($rules) ? $rules : [];
            $rules['weekend_days'] = ['Saturday', 'Friday'];

            DB::table('attendance_settings')->where('id', $setting->id)->update([
                'default_shift_start' => '09:00:00',
                'default_shift_end' => '18:00:00',
                'standard_work_hours' => 8.00,
                'overtime_threshold_hours' => 8.00,
                'default_break_minutes' => 60,
                'rules' => json_encode($rules),
                'updated_at' => now(),
            ]);
        }

        DB::table('attendance_shifts')->where('code', 'DAY_STD')->update([
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'break_minutes' => 60,
            'standard_work_hours' => 8.00,
            'overtime_threshold_hours' => 8.00,
            'updated_at' => now(),
        ]);
    }
};
