<?php

namespace Database\Factories;

use App\Models\KpSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpSetting>
 */
class KpSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'good_houses' => [2, 7, 10, 11],
            'bad_houses' => [1, 8, 12],
        ];
    }
}
