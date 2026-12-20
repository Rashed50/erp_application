<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use Illuminate\Database\Seeder;

class CompanyProfileSeeder extends Seeder
{
    /**
     * The main company's profile details, matching the sample letterhead in
     * frontend/src/helpers/printShared.js and QuotationSampleSeeder.
     *
     * @var array{company_name: string, address: string, email: string, phone: string}
     */
    protected array $profile = [
        'company_name' => 'SN ENGINEERING WORKS',
        'address' => 'BLUE SEA MARKET, NAUJOR, GAZIPUR',
        'email' => 'SNENGINEERINGW@GMAIL.COM',
        'phone' => '01721393543',
    ];

    public function run(): void
    {
        $company = CompanySetting::query()->oldest('id')->first();

        if (! $company) {
            CompanySetting::create($this->profile);

            return;
        }

        // Backfill only missing fields so values saved from Settings → Company Profile win.
        $missing = array_filter(
            $this->profile,
            fn (string $value, string $field): bool => blank($company->{$field}),
            ARRAY_FILTER_USE_BOTH,
        );

        if ($missing !== []) {
            $company->fill($missing)->save();
        }
    }
}
