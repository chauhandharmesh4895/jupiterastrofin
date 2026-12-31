<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\State;
use App\Services\Location\CityTimezone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function __construct(private CityTimezone $timezones) {}

    public function byState(Request $request, int $stateId): JsonResponse
    {
        $input = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if (! State::query()->active()->whereKey($stateId)->exists()) {
            return api_error('State not found.', 404);
        }

        $cities = City::query()
            ->active()
            ->with(['state:id,name', 'country:id,name,iso2,timezones'])
            ->where('state_id', $stateId)
            ->when($input['search'] ?? null, function ($query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($input['per_page'] ?? 50);

        return api_success('Cities fetched successfully.', $this->page($cities));
    }

    public function search(Request $request): JsonResponse
    {
        $input = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'country_id' => ['nullable', 'integer', 'min:1'],
            'state_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $cities = City::query()
            ->active()
            ->with(['state:id,name', 'country:id,name,iso2,timezones'])
            ->when($input['search'] ?? null, function ($query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->when($input['country_id'] ?? null, function ($query, int $countryId): void {
                $query->where('country_id', $countryId);
            })
            ->when($input['state_id'] ?? null, function ($query, int $stateId): void {
                $query->where('state_id', $stateId);
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($input['per_page'] ?? 25);

        return api_success('Cities fetched successfully.', $this->page($cities));
    }

    public function show(int $id): JsonResponse
    {
        $city = City::query()
            ->active()
            ->with(['state:id,name', 'country:id,name,iso2,timezones'])
            ->find($id);

        if ($city === null) {
            return api_error('City not found.', 404);
        }

        return api_success('City fetched successfully.', $this->payload($city));
    }

    /**
     * @return array{items: mixed, pagination: array{current_page: int, per_page: int, total: int, last_page: int}}
     */
    private function page(mixed $cities): array
    {
        return [
            'items' => $cities->getCollection()->map(fn (City $city): array => $this->payload($city))->values(),
            'pagination' => [
                'current_page' => $cities->currentPage(),
                'per_page' => $cities->perPage(),
                'total' => $cities->total(),
                'last_page' => $cities->lastPage(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(City $city): array
    {
        return [
            'id' => $city->id,
            'name' => $city->name,
            'state_id' => $city->state_id,
            'state' => $city->state?->name,
            'country_id' => $city->country_id,
            'country' => $city->country?->name,
            'country_code' => $city->country_code,
            'latitude' => $city->latitude,
            'longitude' => $city->longitude,
            'timezone' => $this->timezones->resolve($city),
        ];
    }
}
