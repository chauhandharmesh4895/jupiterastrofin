<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Astro\OutlookService;
use App\Services\Kp\KpInputResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OutlookController extends Controller
{
    public function __construct(
        private OutlookService $outlook,
        private KpInputResolver $inputs,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $input = $this->inputs->validatedDateTime($request, false, [
            'days' => ['nullable', 'integer', 'between:1,15'],
        ]);
        $place = $this->inputs->place((int) $input['city_id']);
        $houses = $this->inputs->housesFor($request->user(), $input['good_houses'] ?? null, $input['bad_houses'] ?? null);
        $days = isset($input['days']) ? (int) $input['days'] : 10;

        return api_success('Multi-day outlook fetched successfully.', $this->outlook->build(
            $input['date'],
            $place,
            $houses['good'],
            $houses['bad'],
            $days,
        ));
    }
}
