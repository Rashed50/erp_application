<?php

namespace Database\Factories;

use App\Models\Challan;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Challan>
 */
class ChallanFactory extends Factory
{
    protected $model = Challan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => null,
            'customer_id' => Customer::factory(),
            'work_order_id' => null,
            'challan_number' => 'CH-'.now()->format('ym').'-'.fake()->unique()->numerify('####'),
            'description' => fake()->sentence(3),
            'issue_date' => now()->toDateString(),
            'signature_by' => fake()->name(),
            'created_by' => null,
            'updated_by' => null,
        ];
    }
}
