@extends('admin.layouts.app')

@section('title', 'Cities')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Cities'])
@endsection

@section('content')
    @php
        $loadedCities = $cities->count();
        $stats = [
            ['Total Cities', $totalCitiesCount, 'map-pin', 'primary'],
            ['Active Cities', $activeCitiesCount, 'circle-check', 'success'],
            ['Inactive Cities', $totalCitiesCount - $activeCitiesCount, 'circle-x', 'danger'],
            ['Loaded in Table', $loadedCities, 'table', 'info'],
        ];
    @endphp

    <div class="row g-2 g-md-3">
        @foreach ($stats as [$label, $count, $icon, $color])
            <div class="col-6 col-md-3">
                <div class="card">
                    <div class="card-body d-flex align-items-center gap-3 p-2 p-md-3">
                        <span class="avatar-md rounded bg-{{ $color }}-subtle text-{{ $color }} d-none d-md-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="ti ti-{{ $icon }} fs-xxl"></i>
                        </span>
                        <div>
                            <p class="text-muted mb-0">{{ $label }}</p>
                            <h3 class="mb-0 fw-semibold">{{ number_format($count) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h4 class="card-title mb-0">Cities List</h4>
                <span class="badge bg-primary-subtle text-primary">{{ number_format($loadedCities) }} Loaded</span>
                @if (! $hasFilter && $totalCitiesCount > 500)
                    <small class="text-muted">Showing first 500 cities. Filter by Country, State, or City to load specific rows.</small>
                @endif
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.locations.countries.index') }}" class="btn btn-sm btn-soft-primary">Countries</a>
                <a href="{{ route('admin.locations.states.index') }}" class="btn btn-sm btn-soft-primary">States</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.locations.cities.index') }}" class="row g-2 mb-3 align-items-end">
                <div class="col-md-3">
                    <label for="country_id" class="form-label mb-1">Country</label>
                    <select id="country_id" name="country_id" class="form-select" data-toggle="select2" data-placeholder="All Countries" data-allow-clear="true" data-clear-targets="#state_id,#city_id" data-auto-submit="true">
                        <option value="">All Countries</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected($countryId === $country->id)>{{ $country->name }} ({{ $country->iso2 }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="state_id" class="form-label mb-1">State</label>
                    <select id="state_id" name="state_id" class="form-select" data-toggle="select2-state" data-ajax-url="{{ route('admin.locations.state-search') }}" data-placeholder="All States" data-clear-targets="#city_id" data-auto-submit="true">
                        @if ($selectedState)
                            <option value="{{ $selectedState->id }}" selected>{{ $selectedState->name }}{{ $selectedState->country ? ' ('.$selectedState->country->name.')' : '' }}</option>
                        @endif
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="city_id" class="form-label mb-1">City</label>
                    <select id="city_id" name="city_id" class="form-select" data-toggle="select2-city" data-ajax-url="{{ route('admin.locations.city-search') }}" data-include-inactive="1" data-placeholder="Search city..." data-auto-submit="true">
                        @if ($selectedCity)
                            <option value="{{ $selectedCity->id }}" selected>{{ $selectedCity->name }}{{ $selectedCity->state ? ', '.$selectedCity->state->name : '' }}{{ $selectedCity->country ? ', '.$selectedCity->country->name : '' }}</option>
                        @endif
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label mb-1">Status</label>
                    <select id="status" name="status" class="form-select" data-toggle="select2" data-placeholder="All Status" data-allow-clear="true" data-auto-submit="true">
                        <option value="">All Status</option>
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <a href="{{ route('admin.locations.cities.index') }}" class="btn btn-light btn-sm w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table data-tables="export-data" data-empty="No cities found." class="table table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">Sr No.</th>
                            <th data-priority="1">City</th>
                            <th>State</th>
                            <th>Country</th>
                            <th>Coordinates</th>
                            <th>Timezone</th>
                            <th data-priority="2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cities as $key => $city)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td class="fw-semibold">{{ $city->name }}</td>
                                <td>{{ $city->state?->name ?: '-' }}</td>
                                <td>{{ $city->country?->name ?: '-' }}</td>
                                <td>{{ number_format((float) $city->latitude, 4) }}, {{ number_format((float) $city->longitude, 4) }}</td>
                                <td>{{ $city->timezone ?: 'Auto' }}</td>
                                <td>
                                    @if ($city->flag)
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">Inactive</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.partials.datatables')
    @include('admin.partials.select2')
@endsection
