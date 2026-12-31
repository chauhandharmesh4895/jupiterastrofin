<?php

namespace App\Services\Astro;

use App\Services\Kp\Astronomy;
use App\Services\Kp\KpCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class BookAllService
{
    /**
     * @var list<string>
     */
    private const SIGN_NATURES = [
        'bullish', 'bullish', 'sideways', 'bullish', 'bullish', 'sideways',
        'bullish', 'bearish', 'bullish', 'bearish', 'sideways', 'sideways',
    ];

    /**
     * @var array<string, string>
     */
    private const SECTORS = [
        'Sun' => 'PSU/Govt',
        'Moon' => 'FMCG',
        'Mars' => 'Metal/Defence',
        'Mercury' => 'IT/Media',
        'Jupiter' => 'Bank/Finance',
        'Venus' => 'Auto/Luxury',
        'Saturn' => 'Infra/Oil',
        'Rahu' => 'New Tech',
        'Ketu' => 'Pharma',
    ];

    public function __construct(
        private Astronomy $astronomy,
        private KpCalculator $calculator,
        private DailyFormatService $dailyFormat,
        private PanchakService $panchak,
    ) {}

    /**
     * Build the 15-item Book All astrological overview matching the Book All tab.
     *
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @param  array<string, mixed>|null  $intraday
     * @param  array<string, mixed>|null  $snapshot
     * @param  array<string, mixed>|null  $panchakToday
     * @param  list<array<string, mixed>>|null  $monthPanchak
     * @return array<string, mixed>
     */
    public function build(
        string $date,
        array $place,
        array $goodHouses,
        array $badHouses,
        ?string $time = null,
        string $resolvedTime = '09:15',
        ?array $intraday = null,
        ?array $snapshot = null,
        ?array $panchakToday = null,
        ?array $monthPanchak = null,
    ): array {
        $timezone = $place['timezone'];
        $intraday ??= $this->calculator->intraday($date, $place, $goodHouses, $badHouses, $time);
        $snapshot ??= $this->dailyFormat->snapshot($date, $timezone);
        $panchakToday ??= $this->panchak->today($date, '09:15', $timezone);

        [$year, $month] = array_map('intval', explode('-', $date));
        $monthPanchak ??= $this->panchak->monthWindows($year, $month, $timezone);

        $jd = (float) $snapshot['jd'];
        $longitudes = $snapshot['longitudes'];
        $signs = $snapshot['signs'];
        $kpAvg = (float) $intraday['average_strength'];
        $verdicts = $this->dailyFormat->verdicts($kpAvg, $snapshot);
        $monthData = $this->cachedMonthData($year, $month, $timezone);

        $moonAstronomy = $this->moonMotionAndDeclination($jd, (float) $longitudes['Moon']);
        $moonSign = $signs['Moon'];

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
            'verdict' => $verdicts['verdict'],
            'index_verdicts' => [
                'nifty' => $verdicts['nifty'],
                'banknifty' => $verdicts['banknifty'],
            ],
            'outer_planets' => $this->outerPlanets($jd),
            'declination' => $moonAstronomy['declination'],
            'apogee_perigee' => $moonAstronomy['apogee_perigee'],
            'moon_sign_bias' => [
                'sign' => Astronomy::SIGNS[$moonSign],
                'sign_index' => $moonSign,
                'signal' => self::SIGN_NATURES[$moonSign],
            ],
            'planet_aspects' => $this->planetAspects($longitudes),
            'sector_signals' => $this->sectorSignals($snapshot['planet_analysis']['scores']),
            'monthly_events' => $monthData['events'],
            'all_d9_conjunctions' => $this->allD9Conjunctions($longitudes),
            'sun_solstice_transition' => $this->sunQuadrantTransition($jd, $timezone),
            'moon_declination_extrema' => $this->moonDeclinationExtrema($jd, $timezone),
            'gandmool' => [
                'active_today' => $snapshot['is_gandmool'],
                'today' => $snapshot['is_gandmool'] ? [
                    'nakshatra' => $snapshot['moon_nakshatra']['name'],
                    'pada' => $snapshot['moon_nakshatra']['pada'],
                ] : null,
                'next' => $this->nextGandmool($jd, $timezone),
            ],
            'gann_static_levels' => array_map(fn (int $n): int => $n * $n, range(5, 20)),
            'monthly_calendar' => $monthData['calendar'],
            'month_bhadra' => $monthData['bhadra'],
            'panchak' => [
                'today' => $panchakToday,
                'month_windows' => $monthPanchak,
            ],
            'warnings' => $snapshot['warnings'],
        ];
    }

    /**
     * @return list<array{planet: string, label: string, sign: string, sign_index: int, degree_in_sign: float, d9_sign: string, d9_sign_index: int}>
     */
    private function outerPlanets(float $jd): array
    {
        $labels = ['Uranus' => 'Uranus (Herschel)', 'Neptune' => 'Neptune', 'Pluto' => 'Pluto'];
        $rows = [];

        foreach (Astronomy::OUTER_BODIES as $body) {
            $lon = $this->astronomy->siderealLongitude($body, $jd);
            $signIndex = $this->astronomy->signIndex($lon);
            $d9Sign = $this->astronomy->d9SignIndex($lon);

            $rows[] = [
                'planet' => $body,
                'label' => $labels[$body],
                'sign' => Astronomy::SIGNS[$signIndex],
                'sign_index' => $signIndex,
                'degree_in_sign' => round(fmod($lon, 30.0), 2),
                'd9_sign' => Astronomy::SIGNS[$d9Sign],
                'd9_sign_index' => $d9Sign,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function moonMotionAndDeclination(float $jd, float $moonSidereal): array
    {
        $t = ($jd - 2451545.0) / 36525.0;
        $moonTrop = $this->astronomy->n360($moonSidereal + $this->astronomy->ayanamsa($jd));
        $mm = $this->astronomy->n360(134.9633964 + 477198.8675055 * $t);
        $f = $this->astronomy->n360(93.2720950 + 483202.0175233 * $t);
        $moonLat = 5.128 * sin(deg2rad($f)) + 0.281 * sin(deg2rad($mm + $f));

        $eps = deg2rad(23.44);
        $lam = deg2rad($moonTrop);
        $bet = deg2rad($moonLat);
        $decl = rad2deg(asin(sin($bet) * cos($eps) + cos($bet) * sin($eps) * sin($lam)));

        $daysToPerigee = round($this->astronomy->n360(360.0 - $mm) / 13.065, 1);
        $daysToApogee = round($this->astronomy->n360(180.0 - $mm) / 13.065, 1);

        return [
            'declination' => [
                'declination_deg' => round(abs($decl), 2),
                'hemisphere' => $decl >= 0 ? 'north' : 'south',
                'signed_declination' => round($decl, 2),
                'latitude_deg' => round(abs($moonLat), 2),
                'latitude_hemisphere' => $moonLat >= 0 ? 'north' : 'south',
                'high_declination' => abs($decl) >= 18.0,
            ],
            'apogee_perigee' => [
                'distance_km' => (int) round(385001.0 - 20905.0 * cos(deg2rad($mm))),
                'days_to_perigee' => $daysToPerigee,
                'days_to_apogee' => $daysToApogee,
                'near_perigee' => $daysToPerigee <= 2.0,
                'near_apogee' => $daysToApogee <= 2.0,
            ],
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @return list<array{a: string, b: string, angle: int, signal: string, orb: float}>
     */
    private function planetAspects(array $longitudes): array
    {
        $items = [];
        $count = count(Astronomy::BODIES);
        $targets = [[60, 'bullish'], [120, 'bullish'], [90, 'bearish'], [180, 'bearish']];

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = Astronomy::BODIES[$i];
                $b = Astronomy::BODIES[$j];
                $distance = abs($this->astronomy->w180($longitudes[$a] - $longitudes[$b]));

                foreach ($targets as [$angle, $signal]) {
                    $orb = abs($distance - $angle);
                    if ($orb <= 3.0) {
                        $items[] = [
                            'a' => $a,
                            'b' => $b,
                            'angle' => $angle,
                            'signal' => $signal,
                            'orb' => round($orb, 2),
                        ];
                    }
                }
            }
        }

        return $items;
    }

    /**
     * @param  array<string, float>  $scores
     * @return list<array{planet: string, sector: string, score: float, signal: string}>
     */
    private function sectorSignals(array $scores): array
    {
        $items = [];

        foreach (Astronomy::BODIES as $body) {
            $score = $scores[$body] ?? 0.0;
            $items[] = [
                'planet' => $body,
                'sector' => self::SECTORS[$body],
                'score' => $score,
                'signal' => $score > 0 ? 'bullish' : ($score < 0 ? 'bearish' : 'sideways'),
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, float>  $longitudes
     * @return list<array{a: string, b: string, d9_sign: string, d9_sign_index: int, signal: string}>
     */
    private function allD9Conjunctions(array $longitudes): array
    {
        $d9 = [];
        foreach (Astronomy::BODIES as $body) {
            $d9[$body] = $this->astronomy->d9SignIndex($longitudes[$body]);
        }

        $items = [];
        $count = count(Astronomy::BODIES);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = Astronomy::BODIES[$i];
                $b = Astronomy::BODIES[$j];
                if ($d9[$a] !== $d9[$b]) {
                    continue;
                }

                $shubh = count(array_intersect([$a, $b], Astronomy::SHUBH_BODIES));
                $paap = count(array_intersect([$a, $b], Astronomy::PAAP_BODIES));
                $signal = $shubh > $paap ? 'bullish' : ($paap > $shubh ? 'bearish' : 'sideways');

                $items[] = [
                    'a' => $a,
                    'b' => $b,
                    'd9_sign' => Astronomy::SIGNS[$d9[$a]],
                    'd9_sign_index' => $d9[$a],
                    'signal' => $signal,
                ];
            }
        }

        return $items;
    }

    /**
     * @return array{date: string, quadrant: int, direction: string}|null
     */
    private function sunQuadrantTransition(float $jd, string $timezone): ?array
    {
        $currentQ = (int) floor($this->astronomy->tropicalLongitude('Sun', $jd) / 90.0);

        for ($day = 1; $day <= 200; $day++) {
            $nextQ = (int) floor($this->astronomy->tropicalLongitude('Sun', $jd + $day) / 90.0);
            if ($nextQ !== $currentQ) {
                return [
                    'date' => $this->astronomy->dateTimeFromJulianDay($jd + $day, $timezone)->format('Y-m-d'),
                    'quadrant' => $nextQ,
                    'direction' => ($nextQ === 0 || $nextQ === 3) ? 'north' : 'south',
                ];
            }
        }

        return null;
    }

    /**
     * @return array{north_max: array{date: string, declination_deg: float}|null, south_max: array{date: string, declination_deg: float}|null}
     */
    private function moonDeclinationExtrema(float $jd, string $timezone): array
    {
        $declAt = function (float $x): float {
            $trop = $this->astronomy->tropicalLongitude('Moon', $x);

            return rad2deg(asin(sin(deg2rad(23.44)) * sin(deg2rad($trop))));
        };

        $northMax = null;
        $southMax = null;

        for ($d = 0.25; $d <= 32.0; $d += 0.25) {
            $cur = $declAt($jd + $d);
            $prev = $declAt($jd + $d - 0.25);
            $prev2 = $declAt($jd + $d - 0.5);

            if ($northMax === null && $cur < $prev && $prev >= $prev2) {
                $northMax = [
                    'date' => $this->astronomy->dateTimeFromJulianDay($jd + $d - 0.25, $timezone)->format('Y-m-d'),
                    'declination_deg' => round($prev, 2),
                ];
            }

            if ($southMax === null && $cur > $prev && $prev <= $prev2) {
                $southMax = [
                    'date' => $this->astronomy->dateTimeFromJulianDay($jd + $d - 0.25, $timezone)->format('Y-m-d'),
                    'declination_deg' => round(abs($prev), 2),
                ];
            }

            if ($northMax !== null && $southMax !== null) {
                break;
            }
        }

        return [
            'north_max' => $northMax,
            'south_max' => $southMax,
        ];
    }

    /**
     * @return array{date: string, nakshatra: string, pada: int}|null
     */
    private function nextGandmool(float $jd, string $timezone): ?array
    {
        for ($d = 0.1; $d <= 32.0; $d += 0.1) {
            $nak = $this->astronomy->nakshatra($this->astronomy->siderealLongitude('Moon', $jd + $d));
            if ($this->astronomy->isGandmool($nak)) {
                return [
                    'date' => $this->astronomy->dateTimeFromJulianDay($jd + $d, $timezone)->format('Y-m-d'),
                    'nakshatra' => $nak['name'],
                    'pada' => $nak['pada'],
                ];
            }
        }

        return null;
    }

    /**
     * @return array{events: list<array<string, mixed>>, calendar: list<array<string, mixed>>, bhadra: list<array<string, mixed>>}
     */
    private function cachedMonthData(int $year, int $month, string $timezone): array
    {
        $cacheKey = sprintf('book_all.month.v1.%04d-%02d.%s', $year, $month, $timezone);

        return Cache::rememberForever($cacheKey, fn (): array => $this->computeMonthData($year, $month, $timezone));
    }

    /**
     * @return array{events: list<array<string, mixed>>, calendar: list<array<string, mixed>>, bhadra: list<array<string, mixed>>}
     */
    private function computeMonthData(int $year, int $month, string $timezone): array
    {
        $monthStart = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $timezone);
        $daysInMonth = $monthStart->daysInMonth;
        $events = [];
        $calendar = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $ds = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $jd0915 = $this->astronomy->julianDay($ds, '09:15', $timezone);
            $j0 = $this->astronomy->julianDay($ds, '00:00', $timezone);
            $j1 = $j0 + 1.0;

            $tithi = $this->astronomy->tithiOf($jd0915);
            if ($tithi['number'] === 15) {
                $events[] = ['day' => $day, 'date' => $ds, 'event' => 'Purnima'];
            } elseif ($tithi['number'] === 30) {
                $events[] = ['day' => $day, 'date' => $ds, 'event' => 'Amavasya'];
            } elseif ($tithi['number'] === 13 || $tithi['number'] === 28) {
                $events[] = ['day' => $day, 'date' => $ds, 'event' => 'Trayodashi'];
            }

            foreach (Astronomy::BODIES as $body) {
                $sign0 = $this->astronomy->signIndex($this->astronomy->siderealLongitude($body, $j0));
                $sign1 = $this->astronomy->signIndex($this->astronomy->siderealLongitude($body, $j1));
                if ($sign0 !== $sign1) {
                    $calendar[] = [
                        'day' => $day,
                        'date' => $ds,
                        'type' => 'sign_change',
                        'planet' => $body,
                        'to' => Astronomy::SIGNS[$sign1],
                    ];
                }

                if (! in_array($body, ['Sun', 'Moon', 'Rahu', 'Ketu'], true)) {
                    $retro0 = $this->astronomy->speed($body, $j0) < 0;
                    $retro1 = $this->astronomy->speed($body, $j1) < 0;
                    if ($retro0 !== $retro1) {
                        $calendar[] = [
                            'day' => $day,
                            'date' => $ds,
                            'type' => 'station',
                            'planet' => $body,
                            'to' => $retro1 ? 'retrograde' : 'direct',
                        ];
                    }
                }
            }

            $longs0915 = [];
            foreach (Astronomy::BODIES as $body) {
                $longs0915[$body] = $this->astronomy->siderealLongitude($body, $jd0915);
            }

            $count = count(Astronomy::BODIES);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = Astronomy::BODIES[$i];
                    $b = Astronomy::BODIES[$j];
                    $diff = abs($this->astronomy->w180($longs0915[$a] - $longs0915[$b]));
                    foreach ([60, 90, 120, 150, 180] as $angle) {
                        if (abs($diff - $angle) <= 0.6) {
                            $calendar[] = [
                                'day' => $day,
                                'date' => $ds,
                                'type' => 'aspect',
                                'a' => $a,
                                'b' => $b,
                                'angle' => $angle,
                            ];
                        }
                    }
                }
            }

            $sumLon = $this->astronomy->n360($longs0915['Sun'] + $longs0915['Moon']);
            if (abs($sumLon - 180.0) <= 6.0) {
                $calendar[] = ['day' => $day, 'date' => $ds, 'type' => 'yoga', 'name' => 'Vyatipata'];
            }
            if ($sumLon <= 6.0 || $sumLon >= 354.0) {
                $calendar[] = ['day' => $day, 'date' => $ds, 'type' => 'yoga', 'name' => 'Vaidhrti'];
            }
        }

        $bhadraWindows = [];
        $jdStart = ($monthStart->utc()->getTimestamp() / 86400) + 2440587.5;
        $jdEnd = ($monthStart->endOfMonth()->setTime(23, 59, 0)->utc()->getTimestamp() / 86400) + 2440587.5;
        $inBhadra = false;
        $bhadraStart = 0.0;
        $totalHours = (int) ceil(($jdEnd - $jdStart) * 24);

        for ($hour = 0; $hour <= $totalHours; $hour++) {
            $sample = min($jdEnd, $jdStart + $hour / 24.0);
            $elong = $this->astronomy->n360($this->astronomy->siderealLongitude('Moon', $sample) - $this->astronomy->siderealLongitude('Sun', $sample));
            $karana = (int) floor($elong / 6.0);
            $isBhadra = $karana >= 7 && $karana <= 56 && $karana % 7 === 0;

            if ($isBhadra && ! $inBhadra) {
                $inBhadra = true;
                $bhadraStart = $sample;
            } elseif (! $isBhadra && $inBhadra) {
                $inBhadra = false;
                $bhadraWindows[] = $this->formatBhadraSpan($bhadraStart, $sample, $timezone);
            }
        }

        if ($inBhadra) {
            $bhadraWindows[] = $this->formatBhadraSpan($bhadraStart, $jdEnd, $timezone);
        }

        return [
            'events' => $events,
            'calendar' => $calendar,
            'bhadra' => $bhadraWindows,
        ];
    }

    /**
     * @return array{start_at: string, end_at: string, start_day: int, start_time: string, end_day: int, end_time: string}
     */
    private function formatBhadraSpan(float $startJd, float $endJd, string $timezone): array
    {
        $from = $this->astronomy->dateTimeFromJulianDay($startJd, $timezone);
        $to = $this->astronomy->dateTimeFromJulianDay($endJd, $timezone);

        return [
            'start_at' => $from->format('Y-m-d H:i'),
            'end_at' => $to->format('Y-m-d H:i'),
            'start_day' => $from->day,
            'start_time' => $from->format('H:i'),
            'end_day' => $to->day,
            'end_time' => $to->format('H:i'),
        ];
    }
}
