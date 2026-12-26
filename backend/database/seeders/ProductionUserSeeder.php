<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Explicit production provisioning. Run only after setting the documented
 * environment variables; ordinary seeding must never rotate passwords.
 */
class ProductionUserSeeder extends Seeder
{
    public function run(): void
    {
        $rotate = filter_var(env('SEED_ROTATE_PASSWORDS', false), FILTER_VALIDATE_BOOL);
        $users = [
            ['SUPER_ADMIN_NAME', 'Super Admin', 'SUPER_ADMIN_EMAIL', 'SUPER_ADMIN_PASSWORD', 'Super Admin', false],
            ['ADMIN_NAME', 'Fahim', 'ADMIN_EMAIL', 'ADMIN_PASSWORD', 'Admin', true],
            ['MD_NAME', null, 'MD_EMAIL', 'MD_PASSWORD', 'MD', true],
            ['ACCOUNTS_OFFICER_NAME', null, 'ACCOUNTS_OFFICER_EMAIL', 'ACCOUNTS_OFFICER_PASSWORD', 'Accounts Officer', true],
            ['OPERATOR_ONE_NAME', null, 'OPERATOR_ONE_EMAIL', 'OPERATOR_ONE_PASSWORD', 'Operator', true],
            ['OPERATOR_TWO_NAME', null, 'OPERATOR_TWO_EMAIL', 'OPERATOR_TWO_PASSWORD', 'Operator', true],
        ];

        $configured = collect($users)->contains(fn (array $row) => filled(env($row[2])) || filled(env($row[3])));
        if (! $configured && ! app()->environment('production')) {
            return;
        }

        $prepared = [];
        foreach ($users as [$nameKey, $defaultName, $emailKey, $passwordKey, $role, $nameRequired]) {
            $name = env($nameKey, $defaultName);
            $email = env($emailKey);
            $password = env($passwordKey);

            if (! $name || ($nameRequired && ! env($nameKey, $defaultName))) {
                throw new \RuntimeException("Set {$nameKey} before provisioning production users.");
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException("Set a valid email in {$emailKey} before provisioning production users.");
            }
            if (! is_string($password) || strlen($password) < 12 || in_array(strtolower($password), ['password', 'changeme1234'], true)) {
                throw new \RuntimeException("Set a password of at least 12 characters in {$passwordKey} before provisioning production users.");
            }
            if (! Role::query()->where('name', $role)->where('guard_name', 'web')->exists()) {
                throw new \RuntimeException("Role {$role} is missing; run RoleSeeder first.");
            }

            $prepared[] = compact('name', 'email', 'password', 'role', 'rotate');
        }

        foreach ($prepared as $row) {
            $user = User::query()->firstOrNew(['email' => $row['email']]);
            $user->name = $row['name'];
            $user->email_verified_at ??= now();

            if (! $user->exists || $row['rotate']) {
                $user->password = Hash::make($row['password']);
            }

            $user->save();
            $user->syncRoles([$row['role']]);
        }
    }
}
