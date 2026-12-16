<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

describe('options', function () {
    it('returns 401 when no token is provided', function () {
        $this->getJson('/api/roles/options')->assertStatus(401);
    });

    it('returns 403 without the roles.view permission', function () {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/roles/options')
            ->assertForbidden();
    });

    it('returns every role, newest first, with only the id and name', function () {
        $actor = adminUser();
        Role::query()->update(['created_at' => now()->subDay()]);
        foreach (range(1, 20) as $number) {
            Role::create(['name' => "Role {$number}", 'guard_name' => 'web', 'created_at' => now()->subDay()]);
        }
        $newest = Role::create(['name' => 'Accountant', 'guard_name' => 'web']);
        $newest->givePermissionTo(Permission::findOrCreate('sales.view', 'web'));

        $this->actingAs($actor, 'sanctum')
            ->getJson('/api/roles/options')
            ->assertOk()
            ->assertJsonCount(22, 'data')
            ->assertExactJsonStructure(['success', 'message', 'code', 'data' => ['*' => ['id', 'name']]])
            ->assertJsonPath('data.0', ['id' => $newest->id, 'name' => 'Accountant']);
    });
});
