<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use App\Models\ConcernCompany;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ConcernCompanySeeder extends Seeder
{
    /**
     * The sub-companies ("Quotation For" options), each with a sample logo so
     * the quotation letterhead can be previewed locally. Keyed by name so
     * re-seeding only inserts missing ones.
     *
     * @var array<int, array{name: string, code: string, email: string, phone: string, address: string, logo: string}>
     */
    protected array $companies = [
        [
            'name' => 'Al Noor Trading Co.',
            'code' => 'ANT',
            'email' => 'info@alnoortrading.com',
            'phone' => '01711000001',
            'address' => 'Blue Sea Market, Naujor, Gazipur',
            'logo' => 'al-noor-trading.svg',
        ],
        [
            'name' => 'Saudi Build Solutions LLC',
            'code' => 'SBS',
            'email' => 'info@saudibuild.com',
            'phone' => '01711000002',
            'address' => 'Riyadh, Saudi Arabia',
            'logo' => 'saudi-build-solutions.svg',
        ],
        [
            'name' => 'Gulf Engineering Works',
            'code' => 'GEW',
            'email' => 'info@gulfengineering.com',
            'phone' => '01711000003',
            'address' => 'Dammam, Saudi Arabia',
            'logo' => 'gulf-engineering.svg',
        ],
        [
            'name' => 'Al Faisal Contracting Est.',
            'code' => 'AFC',
            'email' => 'info@alfaisal.com',
            'phone' => '01711000004',
            'address' => 'Jeddah, Saudi Arabia',
            'logo' => 'al-faisal-contracting.svg',
        ],
        [
            'name' => 'Najd Industrial Services',
            'code' => 'NIS',
            'email' => 'info@najdindustrial.com',
            'phone' => '01711000005',
            'address' => 'Riyadh, Saudi Arabia',
            'logo' => 'najd-industrial.svg',
        ],
    ];

    public function run(): void
    {
        $mainCompany = CompanySetting::query()->oldest('id')->first()
            ?? CompanySetting::create([]);

        foreach ($this->companies as $index => $row) {
            $logoPath = $this->publishLogo($row['logo']);

            $company = ConcernCompany::query()->firstOrCreate(
                ['name' => $row['name']],
                [
                    'company_setting_id' => $mainCompany->id,
                    'code' => $row['code'],
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'address' => $row['address'],
                    'logo' => $logoPath,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );

            // Backfill the sample logo (and missing contacts) on rows seeded before
            // logos existed, without overwriting values the user has set.
            if (! $company->wasRecentlyCreated) {
                $company->fill(array_filter([
                    'logo' => $company->logo ?: $logoPath,
                    'email' => $company->email ?: $row['email'],
                    'phone' => $company->phone ?: $row['phone'],
                    'address' => $company->address ?: $row['address'],
                ], fn ($value) => $value !== null));

                if ($company->isDirty()) {
                    $company->save();
                }
            }
        }
    }

    /**
     * Copy a bundled sample logo onto the public disk (once) and return its path.
     */
    private function publishLogo(string $file): ?string
    {
        $source = database_path("seeders/logos/{$file}");
        if (! is_file($source)) {
            return null;
        }

        $target = "concern-companies/{$file}";
        $disk = Storage::disk(config('filesystems.uploads.public_disk', 'public'));

        if (! $disk->exists($target)) {
            $disk->put($target, file_get_contents($source));
        }

        return $target;
    }
}
