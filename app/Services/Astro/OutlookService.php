<?php

namespace App\Services\Astro;

use App\Services\Kp\Astronomy;
use App\Services\Kp\KpCalculator;
use Carbon\CarbonImmutable;

class OutlookService
{
    private const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function __construct(
        private Astronomy $astronomy,
        private KpCalculator $calculator,
        private DailyAstroSummaryService $dailySummary,
    ) {}

    /**
     * Build a multi-day KP + Astrology outlook starting from the given date (default 10 days).
     *
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @param  array<string, mixed>|null  $firstDayIntraday
     * @param  array<string, mixed>|null  $firstDayAstro
     * @return array<string, mixed>
     */
    public function build(
        string $date,
        array $place,
        array $goodHouses,
        array $badHouses,
        int $days = 10,
        ?array $firstDayIntraday = null,
        ?array $firstDayAstro = null,
    ): array {
        $timezone = $place['timezone'];
        $cursor = CarbonImmutable::parse($date, $timezone)->startOfDay();
        $items = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $current = $cursor->addDays($offset);
            $ds = $current->toDateString();

            $intraday = ($offset === 0 && $firstDayIntraday !== null)
                ? $firstDayIntraday
                : $this->calculator->intraday($ds, $place, $goodHouses, $badHouses);
            $astro = ($offset === 0 && $firstDayAstro !== null)
                ? $firstDayAstro
                : $this->dailySummary->analyzeDay($ds, $timezone);

            $rows = $intraday['rows'];
            $avg = (float) $intraday['average_strength'];
            $morningRows = array_slice($rows, 0, 12);
            $afternoonRows = array_slice($rows, 12);
            $morningAvg = $this->meanStrength($morningRows);
            $afternoonAvg = $this->meanStrength($afternoonRows);

            $bullSlots = 0;
            $bearSlots = 0;
            foreach ($rows as $row) {
                if ($row['strength'] >= 66) {
                    $bullSlots++;
                } elseif ($row['strength'] <= 33) {
                    $bearSlots++;
                }
            }

            $kpScore = (int) round(($avg - 50.0) * 2.0);
            $jd0915 = $this->astronomy->julianDay($ds, '09:15', $timezone);
            $moonSign0915 = $this->astronomy->signIndex($this->astronomy->siderealLongitude('Moon', $jd0915));
            $bhadra = $this->astronomy->bhadraWindow($ds, $timezone, $moonSign0915);

            $clampedAstro = max(-50, min(50, (int) $astro['score']));
            $totalScore = (int) round(0.65 * $kpScore + 0.35 * $clampedAstro + ($bhadra !== null ? -8 : 0));
            $signal = $totalScore >= 12 ? 'bullish' : ($totalScore <= -12 ? 'bearish' : 'sideways');

            $reasons = $astro['reasons'];
            usort($reasons, fn (array $a, array $b): int => abs($b['weight']) <=> abs($a['weight']));

            $dow = $current->dayOfWeek;

            $items[] = [
                'date' => $ds,
                'day_name' => self::WEEKDAYS[$dow],
                'market_closed' => $dow === 0 || $dow === 6,
                'signal' => $signal,
                'score' => $totalScore,
                'morning_average' => $morningAvg,
                'morning_signal' => $this->slotSignal($morningAvg),
                'afternoon_average' => $afternoonAvg,
                'afternoon_signal' => $this->slotSignal($afternoonAvg),
                'kp_average' => round($avg, 2),
                'kp_score' => $kpScore,
                'bullish_slots_count' => $bullSlots,
                'bearish_slots_count' => $bearSlots,
                'astro_score' => $astro['score'],
                'moon_nakshatra' => [
                    'name' => $rows[0]['moon_nakshatra'],
                    'pada' => $rows[0]['moon_pada'],
                ],
                'top_reasons' => array_slice($reasons, 0, 2),
                'flags' => $astro['flags'],
                'bhadra' => $bhadra,
            ];
        }

        return [
            'start_date' => $date,
            'days_count' => $days,
            'city_id' => $place['id'],
            'city' => $place['name'],
            'state' => $place['state'],
            'country' => $place['country'],
            'latitude' => $place['latitude'],
            'longitude' => $place['longitude'],
            'timezone' => $timezone,
            'good_houses' => Astronomy::formatHouses($goodHouses),
            'bad_houses' => Astronomy::formatHouses($badHouses),
            'days' => $items,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function meanStrength(array $rows): float
    {
        if ($rows === []) {
            return 0.0;
        }

        $sum = 0.0;
        foreach ($rows as $row) {
            $sum += $row['strength'];
        }

        return round($sum / count($rows), 2);
    }

    private function slotSignal(float $strength): string
    {
        if ($strength > 50.0) {
            return 'bullish';
        }

        if ($strength < 50.0) {
            return 'bearish';
        }

        return 'sideways';
    }
}
