<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StateController extends Controller
{
    public function index(Request $request, int $countryId): JsonResponse
    {
        $input = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if (! Country::query()->active()->whereKey($countryId)->exists()) {
            return api_error('Country not found.', 404);
        }

        $states = State::query()
            ->active()
            ->where('country_id', $countryId)
            ->when($input['search'] ?? null, function ($query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($input['per_page'] ?? 100);

        return api_success('States fetched successfully.', [
            'items' => $states->getCollection()->map(fn (State $state): array => [
                'id' => $state->id,
                'name' => $state->name,
                'country_id' => $state->country_id,
                'country_code' => $state->country_code,
                'iso2' => $state->iso2,
                'latitude' => $state->latitude,
                'longitude' => $state->longitude,
            ])->values(),
            'pagination' => [
                'current_page' => $states->currentPage(),
                'per_page' => $states->perPage(),
                'total' => $states->total(),
                'last_page' => $states->lastPage(),
            ],
        ]);
    }
}
