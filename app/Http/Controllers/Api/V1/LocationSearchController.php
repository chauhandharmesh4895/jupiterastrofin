<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Services\Location\CityTimezone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationSearchController extends Controller
{
    public function __construct(private CityTimezone $timezones) {}

    public function index(Request $request): JsonResponse
    {
        $input = $request->validate([
            'search' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $search = $input['search'];

        $countries = Country::query()
            ->active()
            ->where('name', 'like', '%'.$search.'%')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'iso2']);

        $states = State::query()
            ->active()
            ->with('country:id,name')
            ->where('name', 'like', '%'.$search.'%')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'country_id']);

        $cities = City::query()
            ->active()
            ->with(['state:id,name', 'country:id,name,timezones'])
            ->where('name', 'like', '%'.$search.'%')
            ->orderBy('name')
            ->orderBy('id')
            ->limit(20)
            ->get();

        return api_success('Locations fetched successfully.', [
            'countries' => $countries->map(fn (Country $country): array => [
                'id' => $country->id,
                'name' => $country->name,
                'iso2' => $country->iso2,
            ])->values(),
            'states' => $states->map(fn (State $state): array => [
                'id' => $state->id,
                'name' => $state->name,
                'country_id' => $state->country_id,
                'country' => $state->country?->name,
            ])->values(),
            'cities' => $cities->map(fn (City $city): array => [
                'id' => $city->id,
                'name' => $city->name,
                'state' => $city->state?->name,
                'country' => $city->country?->name,
                'latitude' => $city->latitude,
                'longitude' => $city->longitude,
                'timezone' => $this->timezones->resolve($city),
            ])->values(),
        ]);
    }
}
