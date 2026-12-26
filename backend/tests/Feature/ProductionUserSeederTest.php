<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ProductionUserSeeder;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
});

afterEach(function () {
    foreach (['SUPER_ADMIN_EMAIL', 'SUPER_ADMIN_PASSWORD', 'SUPER_ADMIN_NAME', 'ADMIN_EMAIL', 'ADMIN_PASSWORD', 'MD_NAME', 'MD_EMAIL', 'MD_PASSWORD', 'ACCOUNTS_OFFICER_NAME', 'ACCOUNTS_OFFICER_EMAIL', 'ACCOUNTS_OFFICER_PASSWORD', 'OPERATOR_ONE_NAME', 'OPERATOR_ONE_EMAIL', 'OPERATOR_ONE_PASSWORD', 'OPERATOR_TWO_NAME', 'OPERATOR_TWO_EMAIL', 'OPERATOR_TWO_PASSWORD', 'SEED_ROTATE_PASSWORDS'] as $key) {
        putenv($key);
    }
});

function setSeedEnv(string $key, string $value): void
{
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

function seedUserEnvironment(): void
{
    setSeedEnv('SUPER_ADMIN_EMAIL', 'owner@example.test');
    setSeedEnv('SUPER_ADMIN_PASSWORD', 'owner-strong-password');
    setSeedEnv('ADMIN_EMAIL', 'fahim@example.test');
    setSeedEnv('ADMIN_PASSWORD', 'fahim-strong-password');
    setSeedEnv('MD_EMAIL', 'md@example.test');
    setSeedEnv('MD_PASSWORD', 'md-strong-password');
    setSeedEnv('MD_NAME', 'Managing Director');
    setSeedEnv('ACCOUNTS_OFFICER_EMAIL', 'accounts@example.test');
    setSeedEnv('ACCOUNTS_OFFICER_PASSWORD', 'accounts-strong-password');
    setSeedEnv('ACCOUNTS_OFFICER_NAME', 'Accounts Officer');
    setSeedEnv('OPERATOR_ONE_EMAIL', 'operator1@example.test');
    setSeedEnv('OPERATOR_ONE_PASSWORD', 'operator-one-strong');
    setSeedEnv('OPERATOR_ONE_NAME', 'Operator One');
    setSeedEnv('OPERATOR_TWO_EMAIL', 'operator2@example.test');
    setSeedEnv('OPERATOR_TWO_PASSWORD', 'operator-two-strong');
    setSeedEnv('OPERATOR_TWO_NAME', 'Operator Two');
}

it('creates the five production users with the intended roles', function () {
    seedUserEnvironment();

    $this->seed(ProductionUserSeeder::class);

    $fahim = User::where('email', 'fahim@example.test')->sole();
    expect(User::count())->toBe(6)
        ->and($fahim->name)->toBe('Fahim')
        ->and($fahim->getRoleNames()->all())->toBe(['Admin'])
        ->and($fahim->hasAllPermissions(Permission::pluck('name')))->toBeTrue()
        ->and($fahim->hasRole('Super Admin'))->toBeFalse()
        ->and(User::where('email', 'md@example.test')->first()->hasPermissionTo('sales.approve'))->toBeTrue()
        ->and(User::where('email', 'md@example.test')->first()->hasPermissionTo('sales.create'))->toBeFalse()
        ->and(User::where('email', 'accounts@example.test')->first()->hasPermissionTo('payroll.pay'))->toBeTrue()
        ->and(User::where('email', 'accounts@example.test')->first()->hasPermissionTo('payroll.approve'))->toBeFalse()
        ->and(User::where('email', 'operator1@example.test')->first()->hasPermissionTo('sales.create'))->toBeTrue()
        ->and(User::where('email', 'operator1@example.test')->first()->hasPermissionTo('sales.approve'))->toBeFalse();
});

it('is idempotent and keeps passwords unless rotation is requested', function () {
    seedUserEnvironment();
    $this->seed(ProductionUserSeeder::class);
    $hash = User::where('email', 'fahim@example.test')->value('password');

    $this->seed(ProductionUserSeeder::class);

    expect(User::count())->toBe(6)
        ->and(Role::count())->toBe(5)
        ->and(User::where('email', 'fahim@example.test')->value('password'))->toBe($hash);
});

it('refuses a weak production password before creating any user', function () {
    seedUserEnvironment();
    setSeedEnv('OPERATOR_TWO_PASSWORD', 'short');

    expect(fn () => $this->seed(ProductionUserSeeder::class))->toThrow(RuntimeException::class)
        ->and(User::count())->toBe(0);
});

it('synchronises role permissions on rerun', function () {
    Role::findByName('Operator', 'web')->givePermissionTo('sales.approve');

    $this->seed(RoleSeeder::class);

    expect(Role::findByName('Operator', 'web')->hasPermissionTo('sales.approve'))->toBeFalse();
});

it('skips cleanly outside production when no provisioning values are set', function () {
    $this->seed(ProductionUserSeeder::class);

    expect(User::count())->toBe(0);
});
