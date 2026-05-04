<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Client>
 */
class ClientFactory extends Factory
{
    protected $model = \App\Models\Client::class;

    public function definition(): array
    {
        return [
            'client_code' => 'C-' . $this->faker->unique()->numerify('#####'),
            'client_type' => 'individual',
            'name'        => $this->faker->name(),
            'phone'       => '+255700' . $this->faker->unique()->numerify('######'),
            'source'      => 'walkin',
        ];
    }
}
