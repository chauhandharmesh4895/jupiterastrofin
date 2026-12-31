<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Astro\DailyAstroSummaryService;
use App\Services\Astro\PanchakService;
use App\Services\Kp\Astronomy;
use App\Services\Kp\KpCalculator;
use App\Services\Kp\KpInputResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanchakController extends Controller
{
    public function __construct(
        private PanchakService $panchak,
        private DailyAstroSummaryService $dailySummary,
        private KpCalculator $calculator,
        private KpInputResolver $inputs,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $input = $this->inputs->validatedDateTime($request, false);
        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);
        $time = $this->inputs->resolveTime($input['date'], $input['time'] ?? null, $place['timezone']);
        [$year, $month] = array_map('intval', explode('-', $input['date']));

        $summary = $this->buildSummary($input['date'], $place, $houses, $input['time'] ?? null);
        $kpChart = $this->calculator->chart($input['date'], $time, $place, $houses['good'], $houses['bad']);

        return api_success('Panchak data fetched successfully.', [
            'date' => $input['date'],
            'time' => $time,
            'month' => sprintf('%04d-%02d', $year, $month),
            'city_id' => $place['id'],
            'city' => $place['name'],
            'state' => $place['state'],
            'country' => $place['country'],
            'latitude' => $place['latitude'],
            'longitude' => $place['longitude'],
            'timezone' => $place['timezone'],
            'market_closed' => $kpChart['market_closed'],
            'good_houses' => Astronomy::formatHouses($houses['good']),
            'bad_houses' => Astronomy::formatHouses($houses['bad']),
            'panchak_today' => $this->panchak->today($input['date'], $time, $place['timezone']),
            'month_panchak' => $this->panchak->monthWindows($year, $month, $place['timezone']),
            'summary' => $summary['summary'],
            'kp_chart' => $kpChart,
        ]);
    }

    public function month(Request $request): JsonResponse
    {
        $input = $request->validate([
            'date' => ['nullable', 'required_without_all:year,month', 'date_format:Y-m-d'],
            'year' => ['nullable', 'required_with:month', 'required_without:date', 'integer', 'between:1900,2100'],
            'month' => ['nullable', 'required_with:year', 'required_without:date', 'integer', 'between:1,12'],
            'city_id' => ['required', 'integer', 'min:1'],
        ]);

        $place = $this->inputs->place((int) $input['city_id']);

        if (filled($input['date'] ?? null)) {
            [$year, $month] = array_map('intval', explode('-', (string) $input['date']));
        } else {
            $year = (int) $input['year'];
            $month = (int) $input['month'];
        }

        return api_success('Monthly Panchak windows fetched successfully.', [
            'month' => sprintf('%04d-%02d', $year, $month),
            'year' => $year,
            'month_number' => $month,
            'city_id' => $place['id'],
            'city' => $place['name'],
            'timezone' => $place['timezone'],
            'windows' => $this->panchak->monthWindows($year, $month, $place['timezone']),
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $input = $this->inputs->validatedDateTime($request, false);
        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);
        $time = $this->inputs->resolveTime($input['date'], $input['time'] ?? null, $place['timezone']);
        $summary = $this->buildSummary($input['date'], $place, $houses, $input['time'] ?? null);

        return api_success('Astro summary fetched successfully.', [
            'date' => $input['date'],
            'time' => $time,
            'city_id' => $place['id'],
            'city' => $place['name'],
            'timezone' => $place['timezone'],
            'market_closed' => $summary['market_closed'],
            'good_houses' => Astronomy::formatHouses($houses['good']),
            'bad_houses' => Astronomy::formatHouses($houses['bad']),
            ...$summary['summary'],
        ]);
    }

    /**
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  array{good: list<int>, bad: list<int>}  $houses
     * @return array{market_closed: bool, summary: array{astro: array<string, mixed>, kp: array<string, mixed>}}
     */
    private function buildSummary(string $date, array $place, array $houses, ?string $time): array
    {
        $intraday = $this->calculator->intraday($date, $place, $houses['good'], $houses['bad'], $time);

        return [
            'market_closed' => $intraday['market_closed'],
            'summary' => [
                'astro' => $this->dailySummary->analyzeDay($date, $place['timezone']),
                'kp' => [
                    'average_strength' => $intraday['average_strength'],
                    'current_strength' => $intraday['current_strength'],
                    'now_index' => $intraday['now_index'],
                    'now_time' => $intraday['now_time'],
                ],
            ],
        ];
    }
}
