<?php

namespace App\Services\Kp;

use App\Models\City;
use App\Models\User;
use App\Services\Location\CityTimezone;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KpInputResolver
{
    public function __construct(private CityTimezone $timezones) {}

    /**
     * Validate common date, time, city_id, and house parameters.
     *
     * @param  array<string, mixed>  $extraRules
     * @return array<string, mixed>
     */
    public function validatedDateTime(Request $request, bool $timeRequired, array $extraRules = []): array
    {
        return $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => [$timeRequired ? 'required' : 'nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$|^24:00$/'],
            'city_id' => ['required', 'integer', 'min:1'],
            'good_houses' => ['nullable'],
            'bad_houses' => ['nullable'],
            ...$extraRules,
        ]);
    }

    /**
     * Resolve an active city record with valid coordinates and IANA timezone.
     *
     * @return array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}
     */
    public function place(int $cityId): array
    {
        $city = City::query()
            ->active()
            ->with(['state:id,name', 'country:id,name,timezones'])
            ->find($cityId);

        if ($city === null) {
            throw ValidationException::withMessages([
                'city_id' => ['The selected city is invalid.'],
            ]);
        }

        if ($city->latitude < -90 || $city->latitude > 90 || $city->longitude < -180 || $city->longitude > 180) {
            throw ValidationException::withMessages([
                'city_id' => ['The selected city does not have valid coordinates.'],
            ]);
        }

        $timezone = $this->timezones->resolve($city);

        if ($timezone === null) {
            throw ValidationException::withMessages([
                'city_id' => ['The selected city timezone could not be resolved.'],
            ]);
        }

        return [
            'id' => $city->id,
            'name' => $city->name,
            'state' => $city->state?->name,
            'country' => $city->country?->name,
            'latitude' => (float) $city->latitude,
            'longitude' => (float) $city->longitude,
            'timezone' => $timezone,
        ];
    }

    /**
     * Resolve effective good and bad houses from request overrides, user settings, or config defaults.
     *
     * @return array{good: list<int>, bad: list<int>}
     */
    public function housesFor(User $user, mixed $goodInput = null, mixed $badInput = null): array
    {
        $setting = $user->kpSetting;
        $good = $goodInput !== null
            ? $this->parseHouses($goodInput, 'good_houses')
            : ($setting?->good_houses ?? config('kp.default_good_houses'));
        $bad = $badInput !== null
            ? $this->parseHouses($badInput, 'bad_houses')
            : ($setting?->bad_houses ?? config('kp.default_bad_houses'));

        $bad = array_values(array_filter($bad, fn (int $house): bool => ! in_array($house, $good, true)));

        return ['good' => array_values($good), 'bad' => array_values($bad)];
    }

    /**
     * Parse and validate a list or delimited string of unique houses (numbers 1-12 or exact house labels).
     *
     * @return list<int>
     */
    public function parseHouses(mixed $value, string $field): array
    {
        if (is_string($value)) {
            $parts = str_contains($value, ',')
                ? array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $item): bool => $item !== ''))
                : (preg_split('/\s+/', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        } elseif (is_array($value)) {
            $parts = $value;
        } else {
            throw ValidationException::withMessages([
                $field => ['Enter house numbers from 1 to 12.'],
            ]);
        }

        $labelMap = [];
        foreach (Astronomy::HOUSE_LABELS as $number => $label) {
            $labelMap[strtolower($label)] = $number;
        }

        $houses = [];

        foreach ($parts as $part) {
            if (is_numeric($part) && (int) $part == $part && (int) $part >= 1 && (int) $part <= 12) {
                $house = (int) $part;
            } elseif (is_string($part) && isset($labelMap[strtolower(trim($part))])) {
                $house = $labelMap[strtolower(trim($part))];
            } else {
                throw ValidationException::withMessages([
                    $field => ['House numbers must be unique integers from 1 to 12.'],
                ]);
            }

            if (! in_array($house, $houses, true)) {
                $houses[] = $house;
            }
        }

        return $houses;
    }

    /**
     * Resolve the effective HH:MM clock time when an optional time input is omitted.
     */
    public function resolveTime(string $date, ?string $time, string $timezone, string $defaultTime = '09:15'): string
    {
        if ($time !== null) {
            return $time;
        }

        $now = CarbonImmutable::now($timezone);

        return $date === $now->toDateString() ? $now->format('H:i') : $defaultTime;
    }
}
