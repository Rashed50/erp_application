<?php

use App\Models\CompanySetting;
use Database\Seeders\CompanyProfileSeeder;

it('seeds the main company profile with proper info', function () {
    $this->seed(CompanyProfileSeeder::class);

    $company = CompanySetting::sole();

    expect($company->company_name)->toBe('SN ENGINEERING WORKS')
        ->and($company->address)->toBe('BLUE SEA MARKET, NAUJOR, GAZIPUR')
        ->and($company->email)->toBe('SNENGINEERINGW@GMAIL.COM')
        ->and($company->phone)->toBe('01721393543');
});

it('keeps the company profile values a user already saved when run again', function () {
    $this->seed(CompanyProfileSeeder::class);

    $company = CompanySetting::sole();
    $company->update([
        'company_name' => 'Custom Works Ltd',
        'address' => 'Dhaka, Bangladesh',
        'email' => 'hello@custom.test',
        'phone' => '01900000000',
    ]);

    $this->seed(CompanyProfileSeeder::class);
    $company->refresh();

    expect(CompanySetting::count())->toBe(1)
        ->and($company->company_name)->toBe('Custom Works Ltd')
        ->and($company->address)->toBe('Dhaka, Bangladesh')
        ->and($company->email)->toBe('hello@custom.test')
        ->and($company->phone)->toBe('01900000000');
});

it('backfills only the missing fields of an existing company profile', function () {
    $company = CompanySetting::factory()->create([
        'company_name' => 'Custom Works Ltd',
        'address' => null,
        'email' => null,
        'phone' => '',
    ]);

    $this->seed(CompanyProfileSeeder::class);
    $company->refresh();

    expect($company->company_name)->toBe('Custom Works Ltd')
        ->and($company->email)->toBe('SNENGINEERINGW@GMAIL.COM')
        ->and($company->phone)->toBe('01721393543')
        ->and($company->address)->toBe('BLUE SEA MARKET, NAUJOR, GAZIPUR');
});
