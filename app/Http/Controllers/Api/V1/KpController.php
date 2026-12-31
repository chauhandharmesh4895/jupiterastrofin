<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\KpSetting;
use App\Services\Kp\KpCalculator;
use App\Services\Location\CityTimezone;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KpController extends Controller
{
    public function __construct(
        private KpCalculator $calculator,
        private CityTimezone $timezones,
    ) {}

    public function chart(Request $request): JsonResponse
    {
        $input = $this->validatedChart($request, true);
        $place = $this->place((int) $input['city_id']);
        $houses = $this->housesFor($request, $input);

        return api_success('KP chart fetched successfully.', $this->calculator->chart(
            $input['date'],
            $input['time'],
            $place,
            $houses['good'],
            $houses['bad'],
        ));
    }

    public function intraday(Request $request): JsonResponse
    {
        $input = $this->validatedChart($request, false);
        $place = $this->place((int) $input['city_id']);
        $houses = $this->housesFor($request, $input);

        return api_success('KP intraday table fetched successfully.', $this->calculator->intraday(
            $input['date'],
            $place,
            $houses['good'],
            $houses['bad'],
            $input['time'] ?? null,
        ));
    }

    public function intradayRange(Request $request): JsonResponse
    {
        $input = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d'],
            'city_id' => ['required', 'integer', 'min:1'],
            'good_houses' => ['nullable'],
            'bad_houses' => ['nullable'],
        ]);

        $from = $input['from'];
        $to = $input['to'];
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }

        $days = CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) + 1;
        if ($days > (int) config('kp.max_range_days')) {
            throw ValidationException::withMessages([
                'to' => ['The date range may not be longer than '.config('kp.max_range_days').' days.'],
            ]);
        }

        $place = $this->place((int) $input['city_id']);
        $houses = $this->housesFor($request, $input);

        return api_success('KP date-range table fetched successfully.', $this->calculator->intradayRange(
            $from,
            $to,
            $place,
            $houses['good'],
            $houses['bad'],
        ));
    }

    public function settings(Request $request): JsonResponse
    {
        $setting = $request->user()->kpSetting;

        return api_success('KP settings fetched successfully.', [
            'good_houses' => $setting?->good_houses ?? config('kp.default_good_houses'),
            'bad_houses' => $setting?->bad_houses ?? config('kp.default_bad_houses'),
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
            'good_houses' => ['present'],
            'bad_houses' => ['present'],
        ]);

        $good = $this->parseHouses($request->input('good_houses'), 'good_houses');
        $bad = $this->parseHouses($request->input('bad_houses'), 'bad_houses');
        $bad = array_values(array_filter($bad, fn (int $house): bool => ! in_array($house, $good, true)));

        if ($good === [] && $bad === []) {
            throw ValidationException::withMessages([
                'good_houses' => ['Enter at least one good or bad house.'],
            ]);
        }

        $setting = DB::transaction(function () use ($request, $good, $bad): KpSetting {
            return KpSetting::query()->updateOrCreate(
                ['user_id' => $request->user()->id],
                ['good_houses' => $good, 'bad_houses' => $bad],
            );
        });

        return api_success('KP settings saved successfully.', [
            'good_houses' => $setting->good_houses,
            'bad_houses' => $setting->bad_houses,
        ]);
    }

    /**
     * @return array{date: string, time?: string, city_id: int, good_houses?: mixed, bad_houses?: mixed}
     */
    private function validatedChart(Request $request, bool $timeRequired): array
    {
        return $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => [$timeRequired ? 'required' : 'nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$|^24:00$/'],
            'city_id' => ['required', 'integer', 'min:1'],
            'good_houses' => ['nullable'],
            'bad_houses' => ['nullable'],
        ]);
    }

    /**
     * @return array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}
     */
    private function place(int $cityId): array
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
     * @param  array<string, mixed>  $input
     * @return array{good: list<int>, bad: list<int>}
     */
    private function housesFor(Request $request, array $input): array
    {
        $setting = $request->user()->kpSetting;
        $good = array_key_exists('good_houses', $input) && $input['good_houses'] !== null
            ? $this->parseHouses($input['good_houses'], 'good_houses')
            : ($setting?->good_houses ?? config('kp.default_good_houses'));
        $bad = array_key_exists('bad_houses', $input) && $input['bad_houses'] !== null
            ? $this->parseHouses($input['bad_houses'], 'bad_houses')
            : ($setting?->bad_houses ?? config('kp.default_bad_houses'));

        $bad = array_values(array_filter($bad, fn (int $house): bool => ! in_array($house, $good, true)));

        return ['good' => array_values($good), 'bad' => array_values($bad)];
    }

    /**
     * @return list<int>
     */
    private function parseHouses(mixed $value, string $field): array
    {
        if (is_string($value)) {
            $parts = preg_split('/[,\s]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        } elseif (is_array($value)) {
            $parts = $value;
        } else {
            throw ValidationException::withMessages([
                $field => ['Enter house numbers from 1 to 12.'],
            ]);
        }

        $houses = [];

        foreach ($parts as $part) {
            if (! is_numeric($part) || (int) $part != $part || (int) $part < 1 || (int) $part > 12) {
                throw ValidationException::withMessages([
                    $field => ['House numbers must be unique integers from 1 to 12.'],
                ]);
            }

            $house = (int) $part;
            if (! in_array($house, $houses, true)) {
                $houses[] = $house;
            }
        }

        return $houses;
    }
}
