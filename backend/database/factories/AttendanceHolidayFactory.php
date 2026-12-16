<?php

namespace Database\Factories;

use App\Models\AttendanceHoliday;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceHoliday>
 */
class AttendanceHolidayFactory extends Factory
{
    protected $model = AttendanceHoliday::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'holiday_date' => now()->addDays(fake()->unique()->numberBetween(1, 3650))->toDateString(),
            'name' => fake()->words(2, true),
            'holiday_type' => 'public',
            'project_id' => null,
            'is_paid' => true,
            'notes' => null,
        ];
    }

    /**
     * A holiday that applies only to one work order.
     */
    public function forProject(WorkOrder $workOrder): static
    {
        return $this->state(fn (array $attributes) => [
            'holiday_type' => 'project',
            'project_id' => $workOrder->id,
        ]);
    }
}
