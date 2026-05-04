<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Brand>
 */
class BrandFactory extends Factory
{
    protected $model = \App\Models\Brand::class;

    public function definition(): array
    {
        return [
            'code'        => strtoupper($this->faker->unique()->lexify('???')),
            'name'        => $this->faker->company(),
            'legal_name'  => $this->faker->company() . ' Ltd',
            'type'        => 'general',
            'color'       => '#1a3fe6',
            'is_active'   => true,
            'sort_order'  => 0,
        ];
    }
}
