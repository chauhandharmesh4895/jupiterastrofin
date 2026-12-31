<?php

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->country(),
            'iso2' => fake()->unique()->countryCode(),
            'iso3' => strtoupper(fake()->unique()->lexify('???')),
            'phonecode' => '91',
            'capital' => fake()->city(),
            'currency' => 'INR',
            'timezones' => json_encode([
                ['zoneName' => 'Asia/Kolkata', 'gmtOffset' => 19800],
            ]),
            'latitude' => 21.0,
            'longitude' => 72.0,
            'flag' => true,
        ];
    }
}
