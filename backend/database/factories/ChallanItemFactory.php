<?php

namespace Database\Factories;

use App\Models\Challan;
use App\Models\ChallanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChallanItem>
 */
class ChallanItemFactory extends Factory
{
    protected $model = ChallanItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'challan_id' => Challan::factory(),
            'product_id' => null,
            'item_name' => fake()->words(3, true),
            'description' => null,
            'qty' => fake()->numberBetween(1, 10),
            'unit_id' => null,
        ];
    }
}
