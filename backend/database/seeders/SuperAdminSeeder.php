<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL');
        $password = env('SUPER_ADMIN_PASSWORD');

        if (! $email || ! $password) {
            if (app()->environment(['local', 'testing'])) {
                $email ??= 'superadmin@example.com';
                $password ??= 'password';
            } else {
                throw new \RuntimeException('Set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD before seeding this environment.');
            }
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = env('SUPER_ADMIN_NAME', 'Super Admin');
        $user->email_verified_at ??= now();

        if (! $user->exists || filter_var(env('SUPER_ADMIN_ROTATE_PASSWORD', false), FILTER_VALIDATE_BOOL)) {
            $user->password = Hash::make($password);
        }

        $user->save();
        $user->syncRoles(['Super Admin']);
    }
}
