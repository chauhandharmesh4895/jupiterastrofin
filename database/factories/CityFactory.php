<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->city(),
            'state_id' => State::factory(),
            'state_code' => 'GJ',
            'country_id' => fn (array $attributes): int => (int) State::query()->find($attributes['state_id'])?->country_id,
            'country_code' => 'IN',
            'latitude' => 21.17,
            'longitude' => 72.83,
            'timezone' => 'Asia/Kolkata',
            'flag' => true,
        ];
    }

    public function surat(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Surat',
            'latitude' => 21.17,
            'longitude' => 72.83,
            'timezone' => 'Asia/Kolkata',
        ]);
    }
}
