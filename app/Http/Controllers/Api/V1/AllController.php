<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Astro\AstroAllService;
use App\Services\Astro\BookAllService;
use App\Services\Kp\KpInputResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AllController extends Controller
{
    public function __construct(
        private BookAllService $bookAll,
        private AstroAllService $astroAll,
        private KpInputResolver $inputs,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $input = $this->inputs->validatedDateTime($request, false, [
            'days' => ['nullable', 'integer', 'between:1,15'],
        ]);
        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);
        $resolvedTime = $this->inputs->resolveTime($input['date'], $input['time'] ?? null, $place['timezone']);
        $days = isset($input['days']) ? (int) $input['days'] : 10;

        return api_success('All astro data fetched successfully.', $this->astroAll->build(
            $input['date'],
            $place,
            $houses['good'],
            $houses['bad'],
            $input['time'] ?? null,
            $resolvedTime,
            $days,
        ));
    }

    public function book(Request $request): JsonResponse
    {
        $input = $this->inputs->validatedDateTime($request, false);
        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);
        $resolvedTime = $this->inputs->resolveTime($input['date'], $input['time'] ?? null, $place['timezone']);

        return api_success('Book All data fetched successfully.', $this->bookAll->build(
            $input['date'],
            $place,
            $houses['good'],
            $houses['bad'],
            $input['time'] ?? null,
            $resolvedTime,
        ));
    }
}
