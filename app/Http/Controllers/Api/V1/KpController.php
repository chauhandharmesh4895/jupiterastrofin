<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\KpSetting;
use App\Services\Kp\Astronomy;
use App\Services\Kp\KpCalculator;
use App\Services\Kp\KpInputResolver;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KpController extends Controller
{
    public function __construct(
        private KpCalculator $calculator,
        private KpInputResolver $inputs,
    ) {}

    public function chart(Request $request): JsonResponse
    {
        $input = $this->inputs->validatedDateTime($request, true);
        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);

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
        $input = $this->inputs->validatedDateTime($request, false);
        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);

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

        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);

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
        $good = $setting?->good_houses ?? config('kp.default_good_houses');
        $bad = $setting?->bad_houses ?? config('kp.default_bad_houses');

        return api_success('KP settings fetched successfully.', [
            'good_houses' => Astronomy::formatHouses($good),
            'bad_houses' => Astronomy::formatHouses($bad),
            'house_options' => Astronomy::houseOptions(),
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
            'good_houses' => ['present'],
            'bad_houses' => ['present'],
        ]);

        $good = $this->inputs->parseHouses($request->input('good_houses'), 'good_houses');
        $bad = $this->inputs->parseHouses($request->input('bad_houses'), 'bad_houses');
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
            'good_houses' => Astronomy::formatHouses($setting->good_houses),
            'bad_houses' => Astronomy::formatHouses($setting->bad_houses),
        ]);
    }
}
