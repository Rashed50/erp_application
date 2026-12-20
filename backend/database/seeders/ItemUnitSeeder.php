<?php

namespace Database\Seeders;

use App\Models\InventoryUnit;
use App\Models\User;
use Illuminate\Database\Seeder;

class ItemUnitSeeder extends Seeder
{
    public function run(): void
    {
        $userId = User::query()->value('id') ?? 1;

        $units = [
            ['Box', 'BOX'],
            ['Cube Meter', 'CBM'],
            ['job', 'JOB'],
            ['Kilogram', 'KG'],
            ['Lam Sam', 'LS'],
            ['Metter', 'MTR'],
            ['Piece', 'PCS'],
            ['Running Feet', 'RFT'],
            ['SET', 'SET'],
            ['square Feet', 'SFT'],
            ['Square Meter', 'SQM'],
            ['TON', 'TON'],
        ];

        foreach ($units as [$name, $shortName]) {
            $exists = InventoryUnit::query()
                ->where('name', $name)
                ->orWhere('short_name', $shortName)
                ->exists();

            if ($exists) {
                continue;
            }

            InventoryUnit::create([
                'name' => $name,
                'short_name' => $shortName,
                'status' => 1,
                'created_by' => $userId,
                'updated_by' => null,
            ]);
        }
    }
}
