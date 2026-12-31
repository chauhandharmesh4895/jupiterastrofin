<?php

namespace App\Services\Astro;

use App\Services\Kp\Astronomy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class PanchakService
{
    /**
     * @var array<int, array{signal: string, sign: string, sign_index: int, lord: string}>
     */
    private const PANCHAK_SIGNS = [
        10 => ['signal' => 'bearish', 'sign' => 'Aquarius', 'sign_index' => 10, 'lord' => 'Saturn'],
        11 => ['signal' => 'bullish', 'sign' => 'Pisces', 'sign_index' => 11, 'lord' => 'Jupiter'],
    ];

    public function __construct(private Astronomy $astronomy) {}

    /**
     * Compute Panchak status for the given date, clock time, and timezone.
     *
     * @return array{
     *     active: bool,
     *     signal: string|null,
     *     sign: string|null,
     *     sign_index: int|null,
     *     lord: string|null,
     *     moon_longitude: float,
     *     moon_sign: string,
     *     moon_sign_index: int,
     *     moon_degree_in_sign: float
     * }
     */
    public function today(string $date, string $time, string $timezone): array
    {
        $jd = $this->astronomy->julianDay($date, $time, $timezone);
        $moonLon = $this->astronomy->siderealLongitude('Moon', $jd);
        $signIndex = $this->astronomy->signIndex($moonLon);
        $panchak = self::PANCHAK_SIGNS[$signIndex] ?? null;

        return [
            'active' => $panchak !== null,
            'signal' => $panchak['signal'] ?? null,
            'sign' => $panchak['sign'] ?? null,
            'sign_index' => $panchak['sign_index'] ?? null,
            'lord' => $panchak['lord'] ?? null,
            'moon_longitude' => round($moonLon, 6),
            'moon_sign' => Astronomy::SIGNS[$signIndex],
            'moon_sign_index' => $signIndex,
            'moon_degree_in_sign' => round(fmod($moonLon, 30), 2),
        ];
    }

    /**
     * Compute all Aquarius (bearish) and Pisces (bullish) Panchak windows within the given month.
     *
     * @return list<array{
     *     signal: string,
     *     sign: string,
     *     sign_index: int,
     *     lord: string,
     *     start_at: string,
     *     end_at: string,
     *     start_day: int,
     *     start_time: string,
     *     end_day: int,
     *     end_time: string
     * }>
     */
    public function monthWindows(int $year, int $month, string $timezone): array
    {
        $cacheKey = sprintf('panchak.month.v1.%04d-%02d.%s', $year, $month, $timezone);

        return Cache::rememberForever($cacheKey, fn (): array => $this->computeMonthWindows($year, $month, $timezone));
    }

    /**
     * @return list<array{
     *     signal: string,
     *     sign: string,
     *     sign_index: int,
     *     lord: string,
     *     start_at: string,
     *     end_at: string,
     *     start_day: int,
     *     start_time: string,
     *     end_day: int,
     *     end_time: string
     * }>
     */
    private function computeMonthWindows(int $year, int $month, string $timezone): array
    {
        $monthStart = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $timezone);
        $monthEnd = $monthStart->endOfMonth()->setTime(23, 59, 0);

        $jdStart = ($monthStart->utc()->getTimestamp() / 86400) + 2440587.5;
        $jdEnd = ($monthEnd->utc()->getTimestamp() / 86400) + 2440587.5;

        $totalHours = ($monthStart->daysInMonth + 12) * 24;
        $windows = [];
        $currentSign = -1;
        $windowStart = 0.0;
        $prevJd = $jdStart - 6.0;

        for ($hour = 0; $hour <= $totalHours; $hour++) {
            $jd = ($jdStart - 6.0) + $hour / 24.0;
            $sign = $this->panchakSignAt($jd);

            if ($hour === 0) {
                $currentSign = $sign;
                $windowStart = $jd;
                $prevJd = $jd;

                continue;
            }

            if ($sign !== $currentSign) {
                $crossing = $this->bisectSignBoundary($prevJd, $jd, $currentSign);

                if (isset(self::PANCHAK_SIGNS[$currentSign]) && $crossing > $jdStart && $windowStart < $jdEnd) {
                    $windows[] = $this->formatWindow(
                        self::PANCHAK_SIGNS[$currentSign],
                        max($windowStart, $jdStart),
                        min($crossing, $jdEnd),
                        $timezone,
                    );
                }

                $currentSign = $sign;
                $windowStart = $crossing;
            }

            $prevJd = $jd;
        }

        if (isset(self::PANCHAK_SIGNS[$currentSign]) && $windowStart < $jdEnd) {
            $windows[] = $this->formatWindow(
                self::PANCHAK_SIGNS[$currentSign],
                max($windowStart, $jdStart),
                $jdEnd,
                $timezone,
            );
        }

        return $windows;
    }

    private function panchakSignAt(float $jd): int
    {
        $moonLon = $this->astronomy->siderealLongitude('Moon', $jd);

        if ($moonLon >= 330.0) {
            return 11;
        }

        if ($moonLon >= 300.0) {
            return 10;
        }

        return -1;
    }

    private function bisectSignBoundary(float $lo, float $hi, int $initialSign): float
    {
        for ($step = 0; $step < 24; $step++) {
            $mid = ($lo + $hi) / 2;

            if ($this->panchakSignAt($mid) === $initialSign) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }

        return ($lo + $hi) / 2;
    }

    /**
     * @param  array{signal: string, sign: string, sign_index: int, lord: string}  $meta
     * @return array{
     *     signal: string,
     *     sign: string,
     *     sign_index: int,
     *     lord: string,
     *     start_at: string,
     *     end_at: string,
     *     start_day: int,
     *     start_time: string,
     *     end_day: int,
     *     end_time: string
     * }
     */
    private function formatWindow(array $meta, float $startJd, float $endJd, string $timezone): array
    {
        $start = $this->astronomy->dateTimeFromJulianDay($startJd, $timezone);
        $end = $this->astronomy->dateTimeFromJulianDay($endJd, $timezone);

        return [
            ...$meta,
            'start_at' => $start->format('Y-m-d H:i'),
            'end_at' => $end->format('Y-m-d H:i'),
            'start_day' => (int) $start->format('d'),
            'start_time' => $start->format('H:i'),
            'end_day' => (int) $end->format('d'),
            'end_time' => $end->format('H:i'),
        ];
    }
}
