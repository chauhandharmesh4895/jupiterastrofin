@extends('admin.layouts.app')

@section('title', 'Astro Simulator')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Astro Simulator'])
@endsection

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="card-title mb-0">Astro &amp; KP Simulator</h4>
                <p class="text-muted fs-sm mb-0">Test Panchak, KP, Daily Format, Daily Prediction, Outlook, Positional, and Book Badhu outputs.</p>
            </div>
            <form method="POST" action="{{ route('admin.astro.cache-clear') }}" onsubmit="return confirm('Clear cached monthly Panchak, Gochar, and Book Badhu data?');">
                @csrf
                <button type="submit" class="btn btn-sm btn-soft-warning">
                    <i class="ti ti-refresh me-1"></i> Clear Astro Cache
                </button>
            </form>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.astro.preview') }}" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="{{ $activeTab }}">

                <div class="col-md-2">
                    <label for="date" class="form-label">Date</label>
                    <input type="date" id="date" name="date" value="{{ $date }}" class="form-control">
                </div>

                <div class="col-md-2">
                    <label for="time" class="form-label">Time (Optional)</label>
                    <input type="time" id="time" name="time" value="{{ $time }}" class="form-control">
                </div>

                <div class="col-md-3">
                    <label for="city_id" class="form-label">City</label>
                    <select id="city_id" name="city_id" class="form-select" data-toggle="select2-city" data-ajax-url="{{ route('admin.locations.city-search') }}" data-placeholder="Search active city...">
                        @if ($place !== null)
                            <option value="{{ $place['id'] }}" selected>{{ $place['name'] }}{{ $place['state'] ? ', '.$place['state'] : '' }} ({{ $place['timezone'] }})</option>
                        @endif
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="good_houses" class="form-label">Good Houses</label>
                    <select id="good_houses" name="good_houses[]" class="form-select" data-toggle="select2" data-placeholder="Select Good Houses" multiple>
                        @foreach ($houseOptions as $option)
                            <option value="{{ $option['value'] }}" @selected(in_array($option['value'], $goodHouses, true))>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="bad_houses" class="form-label">Bad Houses</label>
                    <select id="bad_houses" name="bad_houses[]" class="form-select" data-toggle="select2" data-placeholder="Select Bad Houses" multiple>
                        @foreach ($houseOptions as $option)
                            <option value="{{ $option['value'] }}" @selected(in_array($option['value'], $badHouses, true))>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-1">
                    <label for="days" class="form-label">Days</label>
                    <input type="number" id="days" name="days" value="{{ $days }}" min="1" max="15" class="form-control">
                </div>

                <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="nav nav-pills gap-1 flex-wrap">
                        @foreach ($tabs as $tabKey => $tabLabel)
                            <a href="{{ route('admin.astro.preview', ['tab' => $tabKey, 'date' => $date, 'time' => $time, 'city_id' => $place['id'] ?? null, 'good_houses' => $goodHousesStr, 'bad_houses' => $badHousesStr, 'days' => $days]) }}" class="btn btn-sm {{ $activeTab === $tabKey ? 'btn-primary' : 'btn-soft-secondary' }}">
                                {{ $tabLabel }}
                            </a>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="ti ti-player-play me-1"></i> Run Simulation
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($place === null)
        <div class="alert alert-warning">No active city is available to run calculations. Seed or activate a city in <a href="{{ route('admin.locations.cities.index') }}">Locations</a>.</div>
    @else
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h4 class="card-title mb-0">{{ $tabs[$activeTab] }} — {{ $place['name'] }} ({{ $place['timezone'] }})</h4>
                    <small class="text-muted">Date: {{ $date }} · Time: {{ $time }} · Lat/Lon: {{ $place['latitude'] }}, {{ $place['longitude'] }}</small>
                </div>
                <span class="badge bg-primary-subtle text-primary">{{ strtoupper($activeTab) }}</span>
            </div>
            <div class="card-body">
                @if ($activeTab === 'panchak')
                    <div class="mb-3">
                        <h5>Today's Panchak</h5>
                        @if ($payload['panchak_today']['active'])
                            <div class="alert alert-{{ $payload['panchak_today']['signal'] === 'bullish' ? 'success' : 'danger' }} mb-0">
                                Active: <strong>{{ ucfirst($payload['panchak_today']['signal']) }}</strong> · Moon in {{ $payload['panchak_today']['sign'] }} ({{ $payload['panchak_today']['moon_degree_in_sign'] }}°) · Lord: {{ $payload['panchak_today']['lord'] }}
                            </div>
                        @else
                            <div class="alert alert-secondary mb-0">No Panchak today · Moon in {{ $payload['panchak_today']['moon_sign'] }} ({{ $payload['panchak_today']['moon_degree_in_sign'] }}°)</div>
                        @endif
                    </div>
                    <h5>Monthly Panchak Windows</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead><tr><th>Signal</th><th>Sign</th><th>Lord</th><th>From</th><th>To</th></tr></thead>
                            <tbody>
                                @forelse ($payload['month_panchak'] as $win)
                                    <tr>
                                        <td><span class="badge bg-{{ $win['signal'] === 'bullish' ? 'success' : 'danger' }}-subtle text-{{ $win['signal'] === 'bullish' ? 'success' : 'danger' }}">{{ ucfirst($win['signal']) }}</span></td>
                                        <td>{{ $win['sign'] }}</td>
                                        <td>{{ $win['lord'] }}</td>
                                        <td>{{ $win['start_at'] }}</td>
                                        <td>{{ $win['end_at'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted text-center">No windows found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @elseif ($activeTab === 'kp')
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><div class="border rounded p-3"><strong>KP Average Strength:</strong> {{ $payload['intraday']['average_strength'] }}</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>Chart Strength ({{ $time }}):</strong> {{ $payload['chart']['strength'] }} ({{ ucfirst($payload['chart']['signal']) }})</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>Market Status:</strong> {{ $payload['intraday']['market_closed'] ? 'Weekend (Closed)' : 'Open' }}</div></div>
                    </div>
                    <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light"><tr><th>#</th><th>Time</th><th>Moon Nakshatra</th><th>Strength</th><th>Signal</th><th>Moon House</th><th>Star / Sub</th></tr></thead>
                            <tbody>
                                @foreach ($payload['intraday']['rows'] as $row)
                                    <tr>
                                        <td>{{ $row['sr'] }}</td>
                                        <td>{{ $row['time'] }}</td>
                                        <td>{{ $row['moon_nakshatra'] }} (P{{ $row['moon_pada'] }})</td>
                                        <td class="fw-semibold">{{ $row['strength'] }}</td>
                                        <td>{{ ucfirst($row['signal']) }}</td>
                                        <td>{{ $row['planet_house'] }}</td>
                                        <td>{{ $row['star_signification']['planet'] }} / {{ $row['sub_signification']['planet'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif ($activeTab === 'outlook')
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light"><tr><th>Date</th><th>Day</th><th>Signal (Score)</th><th>Morning / Afternoon</th><th>KP Avg</th><th>Astro</th><th>Moon Nakshatra</th></tr></thead>
                            <tbody>
                                @foreach ($payload['days'] as $item)
                                    <tr>
                                        <td>{{ $item['date'] }}</td>
                                        <td>{{ $item['day_name'] }} @if ($item['market_closed']) <span class="badge bg-secondary-subtle text-secondary">Closed</span> @endif</td>
                                        <td><span class="badge bg-{{ $item['signal'] === 'bullish' ? 'success' : ($item['signal'] === 'bearish' ? 'danger' : 'warning') }}-subtle text-{{ $item['signal'] === 'bullish' ? 'success' : ($item['signal'] === 'bearish' ? 'danger' : 'warning') }}">{{ ucfirst($item['signal']) }} ({{ $item['score'] }})</span></td>
                                        <td>{{ $item['morning_average'] }} → {{ $item['afternoon_average'] }}</td>
                                        <td>{{ $item['kp_average'] }}</td>
                                        <td>{{ $item['astro_score'] }}</td>
                                        <td>{{ $item['moon_nakshatra']['name'] }} (P{{ $item['moon_nakshatra']['pada'] }})</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif ($activeTab === 'positional')
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><div class="border rounded p-3"><strong>Active Rules:</strong> {{ $payload['active_rules_count'] }} / {{ $payload['total_rules'] }}</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>NIFTY:</strong> {{ ucfirst($payload['nifty']['signal']) }} (B:{{ $payload['nifty']['bullish_count'] }} / R:{{ $payload['nifty']['bearish_count'] }})</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>BANKNIFTY:</strong> {{ ucfirst($payload['banknifty']['signal']) }} (B:{{ $payload['banknifty']['bullish_count'] }} / R:{{ $payload['banknifty']['bearish_count'] }})</div></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light"><tr><th>#</th><th>Rule</th><th>Active</th><th>Signal</th><th>Value</th><th>Sectors</th></tr></thead>
                            <tbody>
                                @foreach ($payload['rules'] as $rule)
                                    <tr class="{{ $rule['active'] ? 'table-warning' : '' }}">
                                        <td>{{ $rule['number'] }}</td>
                                        <td class="fw-semibold">{{ $rule['name'] }}</td>
                                        <td>{{ $rule['active'] ? 'Yes' : 'No' }}</td>
                                        <td>{{ ucfirst($rule['signal']) }}</td>
                                        <td>{{ $rule['value'] ?: '-' }}</td>
                                        <td>{{ $rule['sectors'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif ($activeTab === 'daily_format')
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><div class="border rounded p-3"><strong>Market Summary:</strong> {{ ucfirst($payload['market_summary']['verdict']) }}</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>NIFTY Verdict:</strong> {{ ucfirst($payload['index_verdicts']['nifty']['signal']) }} ({{ $payload['index_verdicts']['nifty']['score'] }})</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>BANKNIFTY Verdict:</strong> {{ ucfirst($payload['index_verdicts']['banknifty']['signal']) }} ({{ $payload['index_verdicts']['banknifty']['score'] }})</div></div>
                    </div>
                @elseif ($activeTab === 'daily_prediction')
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><div class="border rounded p-3"><strong>Overall Prediction:</strong> {{ ucfirst($payload['prediction']['overall']['signal']) }} (Diff {{ $payload['prediction']['overall']['diff'] }})</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>NIFTY:</strong> {{ ucfirst($payload['prediction']['nifty']['signal']) }}</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>BANKNIFTY:</strong> {{ ucfirst($payload['prediction']['banknifty']['signal']) }}</div></div>
                    </div>
                @elseif ($activeTab === 'book_badhu')
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><div class="border rounded p-3"><strong>Book Verdict:</strong> {{ ucfirst($payload['verdict']['signal']) }}</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>Moon Declination:</strong> {{ $payload['declination']['declination_deg'] }}° {{ ucfirst($payload['declination']['hemisphere']) }}</div></div>
                        <div class="col-md-4"><div class="border rounded p-3"><strong>Tezi/Mandi Rashi:</strong> {{ $payload['tezi_mandi_rashi']['sign'] }} ({{ ucfirst($payload['tezi_mandi_rashi']['signal']) }})</div></div>
                    </div>
                @endif

                <details class="mt-3">
                    <summary class="fw-semibold" style="cursor: pointer;">Inspect Raw JSON Output</summary>
                    <pre class="bg-light border rounded p-3 mt-2 mb-0" style="max-height: 450px; overflow: auto;">{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </details>
            </div>
        </div>
    @endif

    @include('admin.partials.select2')
@endsection
