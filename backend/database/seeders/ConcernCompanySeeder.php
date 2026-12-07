<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use App\Models\ConcernCompany;
use Illuminate\Database\Seeder;

class ConcernCompanySeeder extends Seeder
{
    /**
     * The sub-companies the quotations were previously hardcoded to, so
     * existing quotations keep resolving their name. Keyed by name so
     * re-seeding only inserts missing ones.
     *
     * @var array<int, array{name: string, code: string}>
     */
    protected array $companies = [
        ['name' => 'Al Noor Trading Co.', 'code' => 'ANT'],
        ['name' => 'Saudi Build Solutions LLC', 'code' => 'SBS'],
        ['name' => 'Gulf Engineering Works', 'code' => 'GEW'],
        ['name' => 'Al Faisal Contracting Est.', 'code' => 'AFC'],
        ['name' => 'Najd Industrial Services', 'code' => 'NIS'],
    ];

    public function run(): void
    {
        $mainCompany = CompanySetting::query()->oldest('id')->first()
            ?? CompanySetting::create([]);

        foreach ($this->companies as $index => $row) {
            ConcernCompany::query()->firstOrCreate(
                ['name' => $row['name']],
                [
                    'company_setting_id' => $mainCompany->id,
                    'code' => $row['code'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
