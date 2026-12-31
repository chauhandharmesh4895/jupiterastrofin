<?php

namespace App\Services\Astro;

use App\Services\Kp\Astronomy;
use App\Services\Kp\KpCalculator;

class BadhuService
{
    public function __construct(
        private KpCalculator $calculator,
        private DailyAstroSummaryService $dailySummary,
        private DailyFormatService $dailyFormat,
        private DailyPredictionService $dailyPrediction,
        private BookBadhuService $bookBadhu,
        private OutlookService $outlook,
        private PositionalService $positional,
        private PanchakService $panchak,
    ) {}

    /**
     * Build the combined Badhu (All Astro) payload combining KP, Panchak, Book Badhu, Daily Format, Daily Prediction, Outlook, and Positional.
     *
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @return array<string, mixed>
     */
    public function build(
        string $date,
        array $place,
        array $goodHouses,
        array $badHouses,
        ?string $time = null,
        string $resolvedTime = '09:15',
        int $outlookDays = 10,
    ): array {
        $timezone = $place['timezone'];
        [$year, $month] = array_map('intval', explode('-', $date));

        $intraday = $this->calculator->intraday($date, $place, $goodHouses, $badHouses, $time);
        $kpChart = $this->calculator->chart($date, $resolvedTime, $place, $goodHouses, $badHouses);
        $astroSummary = $this->dailySummary->analyzeDay($date, $timezone);
        $snapshot = $this->dailyFormat->snapshot($date, $timezone);

        $panchakToday = $this->panchak->today($date, $resolvedTime, $timezone);
        $panchakAt0915 = $resolvedTime === '09:15' ? $panchakToday : $this->panchak->today($date, '09:15', $timezone);
        $monthPanchak = $this->panchak->monthWindows($year, $month, $timezone);

        return [
            'date' => $date,
            'day_name' => $snapshot['day_name'],
            'time' => $resolvedTime,
            'month' => sprintf('%04d-%02d', $year, $month),
            'city_id' => $place['id'],
            'city' => $place['name'],
            'state' => $place['state'],
            'country' => $place['country'],
            'latitude' => $place['latitude'],
            'longitude' => $place['longitude'],
            'timezone' => $timezone,
            'market_closed' => $intraday['market_closed'],
            'good_houses' => Astronomy::formatHouses($goodHouses),
            'bad_houses' => Astronomy::formatHouses($badHouses),
            'summary' => [
                'astro' => $astroSummary,
                'kp' => [
                    'average_strength' => $intraday['average_strength'],
                    'current_strength' => $intraday['current_strength'],
                    'now_index' => $intraday['now_index'],
                    'now_time' => $intraday['now_time'],
                ],
            ],
            'kp' => [
                'chart' => $kpChart,
                'intraday' => $intraday,
            ],
            'panchak' => [
                'panchak_today' => $panchakToday,
                'month_panchak' => $monthPanchak,
            ],
            'book_badhu' => $this->bookBadhu->build($date, $place, $goodHouses, $badHouses, $time, $resolvedTime, $intraday, $snapshot, $panchakAt0915, $monthPanchak),
            'daily_format' => $this->dailyFormat->build($date, $place, $goodHouses, $badHouses, $time, $resolvedTime, $intraday, $astroSummary, $snapshot),
            'daily_prediction' => $this->dailyPrediction->build($date, $place, $goodHouses, $badHouses, $time, $resolvedTime, $intraday, $snapshot, $panchakAt0915),
            'outlook' => $this->outlook->build($date, $place, $goodHouses, $badHouses, $outlookDays, $intraday, $astroSummary),
            'positional' => $this->positional->build($date, $place, $resolvedTime, $snapshot),
        ];
    }
}
