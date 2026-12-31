<?php

namespace App\Services\Location;

use App\Models\City;
use DateTimeZone;

class CityTimezone
{
    /**
     * Resolve an IANA timezone for a city.
     *
     * A stored city timezone wins. A country with one timezone uses that zone.
     * A country with several timezones uses the zone whose reference point is
     * nearest to the city. The first timezone in the country list is not used
     * just because it is first.
     */
    public function resolve(City $city): ?string
    {
        if (is_string($city->timezone) && $this->isValid($city->timezone)) {
            return $city->timezone;
        }

        $zones = $this->countryZones($city);

        if (count($zones) === 1) {
            return $zones[0];
        }

        if ($zones === []) {
            return null;
        }

        return $this->nearestZone($city, $zones);
    }

    /**
     * @return list<string>
     */
    private function countryZones(City $city): array
    {
        $zones = [];

        foreach ($city->country?->timezoneList() ?? [] as $timezone) {
            $name = is_array($timezone) ? ($timezone['zoneName'] ?? null) : null;

            if (is_string($name) && $this->isValid($name) && ! in_array($name, $zones, true)) {
                $zones[] = $name;
            }
        }

        return $zones;
    }

    /**
     * @param  list<string>  $zones
     */
    private function nearestZone(City $city, array $zones): ?string
    {
        $nearest = null;
        $nearestDistance = null;

        foreach ($zones as $zone) {
            $location = (new DateTimeZone($zone))->getLocation();

            if ($location === false) {
                continue;
            }

            $distance = $this->distanceKm(
                (float) $city->latitude,
                (float) $city->longitude,
                (float) $location['latitude'],
                (float) $location['longitude'],
            );

            if ($nearestDistance === null || $distance < $nearestDistance) {
                $nearest = $zone;
                $nearestDistance = $distance;
            }
        }

        return $nearest;
    }

    private function distanceKm(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        $earthRadius = 6371.0;
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);
        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB)) * sin($longitudeDelta / 2) ** 2;

        return 2 * $earthRadius * asin(min(1, sqrt($haversine)));
    }

    private function isValid(string $timezone): bool
    {
        return in_array($timezone, timezone_identifiers_list(), true);
    }
}
