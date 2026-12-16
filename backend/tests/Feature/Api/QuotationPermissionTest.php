<?php

use App\Models\InventoryUnit;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Spatie\Permission\Models\Role;

describe('quotation permissions', function () {
    it('lets a non-super-admin role load quotations and the unit lookup', function () {
        (new PermissionSeeder)->run();
        $unit = InventoryUnit::factory()->create(['short_name' => 'pcs']);

        $role = Role::findOrCreate('Operator-phme', 'web');
        $role->givePermissionTo(['quotation.view', 'quotation.create', 'quotation.update', 'quotation.delete']);

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/asset/lookups/inventory-units')
            ->assertOk()
            ->assertJsonPath('data.units.0.id', $unit->id)
            ->assertJsonPath('data.units.0.short_name', 'pcs');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/quotations')
            ->assertOk();
    });

    it('returns 403 for a user without quotation permissions', function () {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/asset/lookups/inventory-units')
            ->assertStatus(403);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/quotations')
            ->assertStatus(403);
    });
});
