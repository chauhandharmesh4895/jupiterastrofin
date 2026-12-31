@extends('admin.layouts.app')

@section('title', 'States')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'States'])
@endsection

@section('content')
    @php
        $totalStates = $states->count();
        $activeStates = $states->filter(fn ($state) => (bool) $state->flag)->count();
        $stats = [
            ['Total States', $totalStates, 'map', 'primary'],
            ['Active States', $activeStates, 'circle-check', 'success'],
            ['Inactive States', $totalStates - $activeStates, 'circle-x', 'danger'],
        ];
    @endphp

    <div class="row g-2 g-md-3">
        @foreach ($stats as [$label, $count, $icon, $color])
            <div class="col-4">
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
            <div class="d-flex align-items-center gap-2">
                <h4 class="card-title mb-0">States List</h4>
                <span class="badge bg-primary-subtle text-primary">{{ number_format($totalStates) }} Total</span>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.locations.countries.index') }}" class="btn btn-sm btn-soft-primary">Countries</a>
                <a href="{{ route('admin.locations.cities.index') }}" class="btn btn-sm btn-soft-primary">Cities</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.locations.states.index') }}" class="row g-2 mb-3 align-items-end">
                <div class="col-md-4">
                    <label for="country_id" class="form-label mb-1">Country</label>
                    <select id="country_id" name="country_id" class="form-select" data-toggle="select2" data-placeholder="All Countries" data-allow-clear="true" data-clear-targets="#state_id" data-auto-submit="true">
                        <option value="">All Countries</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected($countryId === $country->id)>{{ $country->name }} ({{ $country->iso2 }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="state_id" class="form-label mb-1">State</label>
                    <select id="state_id" name="state_id" class="form-select" data-toggle="select2-state" data-ajax-url="{{ route('admin.locations.state-search') }}" data-placeholder="All States" data-auto-submit="true">
                        @if ($selectedState)
                            <option value="{{ $selectedState->id }}" selected>{{ $selectedState->name }}{{ $selectedState->country ? ' ('.$selectedState->country->name.')' : '' }}</option>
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
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-filter me-1"></i> Filter</button>
                    <a href="{{ route('admin.locations.states.index') }}" class="btn btn-light btn-sm">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table data-tables="export-data" data-empty="No states found." class="table table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">Sr No.</th>
                            <th data-priority="1">State</th>
                            <th>Country</th>
                            <th>Cities</th>
                            <th data-priority="2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($states as $key => $state)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td class="fw-semibold">{{ $state->name }}</td>
                                <td>{{ $state->country?->name }} ({{ $state->country?->iso2 }})</td>
                                <td>{{ number_format($state->cities_count) }}</td>
                                <td>
                                    @if ($state->flag)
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
