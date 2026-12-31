<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Astro\DailyFormatService;
use App\Services\Kp\KpInputResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyFormatController extends Controller
{
    public function __construct(
        private DailyFormatService $dailyFormat,
        private KpInputResolver $inputs,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $input = $this->inputs->validatedDateTime($request, false);
        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);
        $resolvedTime = $this->inputs->resolveTime($input['date'], $input['time'] ?? null, $place['timezone']);

        return api_success('Daily format data fetched successfully.', $this->dailyFormat->build(
            $input['date'],
            $place,
            $houses['good'],
            $houses['bad'],
            $input['time'] ?? null,
            $resolvedTime,
        ));
    }
}
