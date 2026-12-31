<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Services\Astro\BookBadhuService;
use App\Services\Astro\DailyFormatService;
use App\Services\Astro\DailyPredictionService;
use App\Services\Astro\OutlookService;
use App\Services\Astro\PanchakService;
use App\Services\Astro\PositionalService;
use App\Services\Kp\Astronomy;
use App\Services\Kp\KpCalculator;
use App\Services\Kp\KpInputResolver;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AstroPreviewController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const TABS = [
        'panchak' => 'Panchak',
        'kp' => 'KP Intraday & Chart',
        'daily_format' => 'Daily Format',
        'daily_prediction' => 'Daily Prediction',
        'outlook' => 'Outlook',
        'positional' => 'Positional 15 Rules',
        'book_badhu' => 'Book Badhu',
    ];

    public function __construct(
        private KpInputResolver $inputs,
        private KpCalculator $calculator,
        private PanchakService $panchak,
        private DailyFormatService $dailyFormat,
        private DailyPredictionService $dailyPrediction,
        private OutlookService $outlook,
        private PositionalService $positional,
        private BookBadhuService $bookBadhu,
    ) {}

    public function preview(Request $request): View
    {
        $timezoneDefault = (string) config('kp.timezone');
        $today = CarbonImmutable::now($timezoneDefault)->toDateString();

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$|^24:00$/'],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'good_houses' => ['nullable'],
            'bad_houses' => ['nullable'],
            'days' => ['nullable', 'integer', 'between:1,15'],
            'tab' => ['nullable', Rule::in(array_keys(self::TABS))],
        ]);

        $date = $validated['date'] ?? $today;
        $time = $validated['time'] ?? null;
        $days = isset($validated['days']) ? (int) $validated['days'] : 10;
        $tab = $validated['tab'] ?? 'panchak';

        $good = ($validated['good_houses'] ?? null) !== null && $validated['good_houses'] !== ''
            ? $this->inputs->parseHouses($validated['good_houses'], 'good_houses')
            : config('kp.default_good_houses');
        $bad = ($validated['bad_houses'] ?? null) !== null && $validated['bad_houses'] !== ''
            ? $this->inputs->parseHouses($validated['bad_houses'], 'bad_houses')
            : config('kp.default_bad_houses');
        $bad = array_values(array_filter($bad, fn (int $h): bool => ! in_array($h, $good, true)));

        $city = isset($validated['city_id'])
            ? City::query()->active()->find((int) $validated['city_id'])
            : (City::query()->active()->where('name', 'Surat')->first() ?? City::query()->active()->first());

        $place = null;
        $payload = null;
        $resolvedTime = $time ?? '09:15';

        if ($city !== null) {
            $place = $this->inputs->place($city->id);
            $resolvedTime = $this->inputs->resolveTime($date, $time, $place['timezone']);
            [$year, $month] = array_map('intval', explode('-', $date));

            $payload = match ($tab) {
                'kp' => [
                    'chart' => $this->calculator->chart($date, $resolvedTime, $place, $good, $bad),
                    'intraday' => $this->calculator->intraday($date, $place, $good, $bad, $time),
                ],
                'daily_format' => $this->dailyFormat->build($date, $place, $good, $bad, $time, $resolvedTime),
                'daily_prediction' => $this->dailyPrediction->build($date, $place, $good, $bad, $time, $resolvedTime),
                'outlook' => $this->outlook->build($date, $place, $good, $bad, $days),
                'positional' => $this->positional->build($date, $place, $resolvedTime),
                'book_badhu' => $this->bookBadhu->build($date, $place, $good, $bad, $time, $resolvedTime),
                default => [
                    'panchak_today' => $this->panchak->today($date, $resolvedTime, $place['timezone']),
                    'month_panchak' => $this->panchak->monthWindows($year, $month, $place['timezone']),
                ],
            };
        }

        return view('admin.astro.preview', [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'date' => $date,
            'time' => $time ?? $resolvedTime,
            'days' => $days,
            'goodHouses' => $good,
            'badHouses' => $bad,
            'goodHousesStr' => implode(',', $good),
            'badHousesStr' => implode(',', $bad),
            'houseOptions' => Astronomy::houseOptions(),
            'place' => $place,
            'payload' => $payload,
        ]);
    }

    public function clearCache(Request $request): RedirectResponse
    {
        $driver = config('cache.default');

        if ($driver === 'database') {
            $table = (string) config('cache.stores.database.table', 'cache');
            DB::table($table)
                ->where(function ($query): void {
                    $query->where('key', 'like', '%panchak.month.v1.%')
                        ->orWhere('key', 'like', '%daily_format.gochar.v1.%')
                        ->orWhere('key', 'like', '%book_badhu.month.v1.%');
                })
                ->delete();
        } else {
            Cache::flush();
        }

        return back()->with('success', 'Astro calculation cache cleared successfully.');
    }
}
