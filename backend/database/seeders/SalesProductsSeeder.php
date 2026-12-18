<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Adds a starter product catalog for sales and purchases: the unique item
 * names from purchase_items plus the generic demo products. Products only;
 * sales are not created here. Idempotent: existing products are skipped.
 *
 * Run with: php artisan db:seed --class=SalesProductsSeeder
 */
class SalesProductsSeeder extends Seeder
{
    public function run(): void
    {
        $userId = User::query()->oldest('id')->value('id');

        $products = [
            // From purchase item names (cleaned from descriptions).
            ['name' => 'Sq Box 3/4" x 3/4" x 1.2mm', 'code' => 'P-PUR-001'],
            ['name' => 'Round Pipe 507 1" x 1.2mm', 'code' => 'P-PUR-002'],
            ['name' => 'Ractan Box 1" x 2" x 1.5mm', 'code' => 'P-PUR-003'],
            ['name' => "W/F 21'", 'code' => 'P-PUR-004'],
            ['name' => "P/C 21'", 'code' => 'P-PUR-005'],
            ['name' => 'Transport Fee', 'code' => 'P-PUR-006'],
            ['name' => '20/39', 'code' => 'P-PUR-007'],
            ['name' => 'Temperature Controller', 'code' => 'P-PUR-008'],
            ['name' => "Baticoupple 6''", 'code' => 'P-PUR-009'],
            ['name' => '30mm (304) Rod', 'code' => 'P-PUR-010'],
            ['name' => 'Carbon', 'code' => 'P-PUR-011'],
            ['name' => 'SS Round 4mm', 'code' => 'P-PUR-012'],
            ['name' => 'Cutting Band', 'code' => 'P-PUR-013'],
            ['name' => '1.5" Pipe Band', 'code' => 'P-PUR-014'],
            ['name' => '6.0X', 'code' => 'P-PUR-015'],
            ['name' => 'Adan Muja', 'code' => 'P-PUR-016'],
            ['name' => 'Filler Rod', 'code' => 'P-PUR-017'],
            ['name' => '1.6*304 Filler Rod', 'code' => 'P-PUR-018'],
            ['name' => '2.4mm SS Filler Rod', 'code' => 'P-PUR-019'],
            ['name' => "8*25' MS Allen Bolt", 'code' => 'P-PUR-020'],
            ['name' => '6" Shap', 'code' => 'P-PUR-021'],
            ['name' => '2" Channel', 'code' => 'P-PUR-022'],
            ['name' => "Mat Sheet 4' x 8' x 2.0mm (304 G) PVC", 'code' => 'P-PUR-023'],
            ['name' => 'Hammer Caster', 'code' => 'P-PUR-024'],

            // Generic demo products (same list as DemoDataSeeder).
            ['name' => 'Portland Cement (50kg Bag)', 'code' => 'P-001'],
            ['name' => 'Steel Rebar 12mm', 'code' => 'P-002'],
            ['name' => 'Steel Rebar 16mm', 'code' => 'P-003'],
            ['name' => 'Red Clay Brick', 'code' => 'P-004'],
            ['name' => 'Concrete Block 20cm', 'code' => 'P-005'],
            ['name' => 'River Sand (m³)', 'code' => 'P-006'],
            ['name' => 'Crushed Stone 20mm (m³)', 'code' => 'P-007'],
            ['name' => 'Plywood Sheet 18mm', 'code' => 'P-008'],
            ['name' => 'PVC Pipe 4"', 'code' => 'P-009'],
            ['name' => 'Electrical Cable 2.5mm', 'code' => 'P-010'],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($products as $row) {
            if (Product::withTrashed()->where('name', $row['name'])->exists()) {
                $skipped++;

                continue;
            }

            if (Product::withTrashed()->where('code', $row['code'])->exists()) {
                $this->command?->warn("Skipping {$row['name']}: code {$row['code']} is already in use.");
                $skipped++;

                continue;
            }

            Product::query()->create([
                'name' => $row['name'],
                'code' => $row['code'],
                'active_status' => true,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $created++;
        }

        $this->command?->info("SalesProductsSeeder: created {$created}, skipped {$skipped}.");
    }
}
