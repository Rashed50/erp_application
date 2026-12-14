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
            'name' => 'Innovative Engineering',
            'code' => 'IE',
            'email' => 'info@innovativeengineering.com',
            'phone' => '01711000001',
            'address' => 'Blue Sea Market, Naujor, Gazipur',
            'logo' => 'innovative-engineering.png',
        ],
        [
            'name' => 'Green Traders',
            'code' => 'GT',
            'email' => 'info@greentraders.com',
            'phone' => '01711000002',
            'address' => 'Uttara, Dhaka, Bangladesh',
            'logo' => 'green-traders.png',
        ],
        [
            'name' => 'SN Engineering Works',
            'code' => 'SNE',
            'email' => 'info@snengineering.com',
            'phone' => '01711000003',
            'address' => 'Joydevpur, Gazipur, Dhaka',
            'logo' => 'sn-engineering.png',
        ],
        [
            'name' => 'Biswas Engineering Works',
            'code' => 'BEW',
            'email' => 'info@biswasengineering.com',
            'phone' => '01711000004',
            'address' => 'Dhaka, Bangladesh',
            'logo' => 'biswas-engineering.png',
        ],
        [
            'name' => 'NN Engineering',
            'code' => 'NIS',
            'email' => 'info@nnengineering.com',
            'phone' => '01711000005',
            'address' => 'Tongi, Gazipur, Dhaka',
            'logo' => 'nn-engineering.png',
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
            // logos existed, without overwriting logos the user uploaded.
            if (! $company->wasRecentlyCreated) {
                $company->fill(array_filter([
                    'logo' => $this->existingLogo($company->logo) ?? $logoPath,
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
     * The stored logo path, or null when its file no longer exists on the disk
     * (e.g. a path left behind by a deleted upload or an older seeder).
     */
    private function existingLogo(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = Storage::disk(config('filesystems.uploads.public_disk', 'public'));

        return $disk->exists($path) ? $path : null;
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
