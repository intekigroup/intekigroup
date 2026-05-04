<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Staff>
 */
class StaffFactory extends Factory
{
    protected $model = \App\Models\Staff::class;

    public function definition(): array
    {
        return [
            'staff_code'      => 'S-' . $this->faker->unique()->numerify('#####'),
            'full_name'       => $this->faker->name(),
            'phone'           => '+255700' . $this->faker->unique()->numerify('######'),
            'position'        => 'Staff',
            'employment_type' => 'full_time',
            'work_mode'       => 'office',
            'joining_date'    => now()->subYear()->toDateString(),
            'salary_type'     => 'monthly',
            'basic_salary'    => 500000,
            'payment_method'  => 'bank',
            'status'          => 'active',
        ];
    }
}
