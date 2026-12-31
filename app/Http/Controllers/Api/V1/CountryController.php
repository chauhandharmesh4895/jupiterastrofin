<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $countries = Country::query()
            ->active()
            ->when($input['search'] ?? null, function ($query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($input['per_page'] ?? 50);

        return api_success('Countries fetched successfully.', [
            'items' => $countries->getCollection()->map(fn (Country $country): array => $this->payload($country))->values(),
            'pagination' => $this->pagination($countries),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $country = Country::query()->active()->find($id);

        if ($country === null) {
            return api_error('Country not found.', 404);
        }

        return api_success('Country fetched successfully.', $this->payload($country));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Country $country): array
    {
        return [
            'id' => $country->id,
            'name' => $country->name,
            'iso2' => $country->iso2,
            'iso3' => $country->iso3,
            'phonecode' => $country->phonecode,
            'capital' => $country->capital,
            'currency' => $country->currency,
            'latitude' => $country->latitude,
            'longitude' => $country->longitude,
            'emoji' => $country->emoji,
            'timezones' => $country->timezoneList(),
        ];
    }

    /**
     * @return array{current_page: int, per_page: int, total: int, last_page: int}
     */
    private function pagination(mixed $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];
    }
}
