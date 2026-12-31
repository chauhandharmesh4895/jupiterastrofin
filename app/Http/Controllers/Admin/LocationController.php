<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Services\Location\CityTimezone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(private CityTimezone $timezones) {}

    public function countries(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $countryId = $request->integer('country_id');
        $status = (string) $request->query('status', '');

        $countries = Country::query()
            ->withCount(['states', 'cities'])
            ->when($countryId > 0, fn ($query) => $query->where('id', $countryId))
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($inner) use ($q): void {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('iso2', 'like', '%'.$q.'%');
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('flag', 1))
            ->when($status === 'inactive', fn ($query) => $query->where('flag', 0))
            ->orderBy('name')
            ->get();

        return view('admin.locations.countries', [
            'countries' => $countries,
            'allCountries' => Country::query()->orderBy('name')->get(['id', 'name', 'iso2']),
            'countryId' => $countryId,
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function states(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $countryId = $request->integer('country_id');
        $stateId = $request->integer('state_id');
        $status = (string) $request->query('status', '');

        $states = State::query()
            ->with(['country:id,name,iso2'])
            ->withCount('cities')
            ->when($countryId > 0, fn ($query) => $query->where('country_id', $countryId))
            ->when($stateId > 0, fn ($query) => $query->where('id', $stateId))
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->when($status === 'active', fn ($query) => $query->where('flag', 1))
            ->when($status === 'inactive', fn ($query) => $query->where('flag', 0))
            ->orderBy('name')
            ->get();

        $selectedState = $stateId > 0
            ? State::query()->with('country:id,name,iso2')->find($stateId)
            : null;

        return view('admin.locations.states', [
            'states' => $states,
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'iso2']),
            'selectedState' => $selectedState,
            'q' => $q,
            'countryId' => $countryId,
            'stateId' => $stateId,
            'status' => $status,
        ]);
    }

    public function cities(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $countryId = $request->integer('country_id');
        $stateId = $request->integer('state_id');
        $cityId = $request->integer('city_id');
        $status = (string) $request->query('status', '');
        $hasFilter = $countryId > 0 || $stateId > 0 || $cityId > 0 || $q !== '' || $status !== '';

        $citiesQuery = City::query()
            ->with(['state:id,name', 'country:id,name,iso2'])
            ->when($countryId > 0, fn ($query) => $query->where('country_id', $countryId))
            ->when($stateId > 0, fn ($query) => $query->where('state_id', $stateId))
            ->when($cityId > 0, fn ($query) => $query->where('id', $cityId))
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->when($status === 'active', fn ($query) => $query->where('flag', 1))
            ->when($status === 'inactive', fn ($query) => $query->where('flag', 0))
            ->orderBy('name');

        if (! $hasFilter) {
            $citiesQuery->limit(500);
        } elseif ($stateId === 0 && $cityId === 0 && $q === '') {
            $citiesQuery->limit(2000);
        }

        $cities = $citiesQuery->get();
        $totalCitiesCount = City::query()->count();
        $activeCitiesCount = City::query()->active()->count();

        $selectedState = $stateId > 0
            ? State::query()->with('country:id,name,iso2')->find($stateId)
            : null;
        $selectedCity = $cityId > 0
            ? City::query()->with(['state:id,name', 'country:id,name,iso2'])->find($cityId)
            : null;

        return view('admin.locations.cities', [
            'cities' => $cities,
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'iso2']),
            'selectedState' => $selectedState,
            'selectedCity' => $selectedCity,
            'totalCitiesCount' => $totalCitiesCount,
            'activeCitiesCount' => $activeCitiesCount,
            'hasFilter' => $hasFilter,
            'q' => $q,
            'countryId' => $countryId,
            'stateId' => $stateId,
            'cityId' => $cityId,
            'status' => $status,
        ]);
    }

    public function stateSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $countryId = $request->integer('country_id');

        $states = State::query()
            ->with('country:id,name,iso2')
            ->when($countryId > 0, fn ($query) => $query->where('country_id', $countryId))
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->limit(25)
            ->get();

        return response()->json($states->map(function (State $state): array {
            return [
                'id' => $state->id,
                'name' => $state->name,
                'label' => $state->name.($state->country ? ' ('.$state->country->name.')' : ''),
            ];
        })->values());
    }

    public function citySearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $countryId = $request->integer('country_id');
        $stateId = $request->integer('state_id');
        $includeInactive = $request->boolean('all');

        if ($q === '' && $countryId === 0 && $stateId === 0) {
            return response()->json([]);
        }

        $baseQuery = City::query()
            ->with(['state:id,name', 'country:id,name,iso2,timezones'])
            ->when(! $includeInactive, fn ($query) => $query->active())
            ->when($countryId > 0, fn ($query) => $query->where('country_id', $countryId))
            ->when($stateId > 0, fn ($query) => $query->where('state_id', $stateId))
            ->orderBy('name');

        $cities = (clone $baseQuery)
            ->when($q !== '', fn ($query) => $query->where('name', 'like', $q.'%'))
            ->limit(25)
            ->get();

        if ($cities->isEmpty() && $q !== '') {
            $cities = (clone $baseQuery)
                ->where('name', 'like', '%'.$q.'%')
                ->limit(25)
                ->get();
        }

        return response()->json($cities->map(function (City $city): array {
            $parts = array_filter([$city->name, $city->state?->name, $city->country?->name]);

            return [
                'id' => $city->id,
                'name' => $city->name,
                'label' => implode(', ', $parts),
                'timezone' => $this->timezones->resolve($city),
            ];
        })->values());
    }
}
