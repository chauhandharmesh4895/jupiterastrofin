<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Astro\PositionalService;
use App\Services\Kp\KpInputResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PositionalController extends Controller
{
    public function __construct(
        private PositionalService $positional,
        private KpInputResolver $inputs,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $input = $this->inputs->validatedDateTime($request, false);
        $place = $this->inputs->place((int) $input['city_id']);
        $resolvedTime = $this->inputs->resolveTime($input['date'], $input['time'] ?? null, $place['timezone']);

        return api_success('Positional rules fetched successfully.', $this->positional->build(
            $input['date'],
            $place,
            $resolvedTime,
        ));
    }
}
