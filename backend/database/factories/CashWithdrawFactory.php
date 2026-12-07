<?php

namespace Database\Factories;

use App\Models\CashWithdraw;
use App\Models\ChartOfAccount;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashWithdraw>
 */
class CashWithdrawFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'credit_account_id' => ChartOfAccount::factory()->asset(),
            'debit_account_id' => ChartOfAccount::factory()->asset(),
            'withdraw_by_emp_id' => Employee::factory(),
            'withdraw_date' => fake()->date(),
            'amount' => fake()->randomFloat(2, 100, 5000),
            'purpose' => fake()->optional()->sentence(),
            'approved_at' => now(),
        ];
    }

    /**
     * Indicate that the record has not been approved yet.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }
}
