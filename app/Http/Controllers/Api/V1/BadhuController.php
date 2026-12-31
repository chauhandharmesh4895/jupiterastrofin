<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Astro\BadhuService;
use App\Services\Astro\BookBadhuService;
use App\Services\Kp\KpInputResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BadhuController extends Controller
{
    public function __construct(
        private BookBadhuService $bookBadhu,
        private BadhuService $badhu,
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

        return api_success('Badhu all-astro data fetched successfully.', $this->badhu->build(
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

        return api_success('Book Badhu data fetched successfully.', $this->bookBadhu->build(
            $input['date'],
            $place,
            $houses['good'],
            $houses['bad'],
            $input['time'] ?? null,
            $resolvedTime,
        ));
    }
}
