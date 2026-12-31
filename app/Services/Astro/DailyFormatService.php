<?php

namespace App\Services\Astro;

use App\Services\Kp\Astronomy;
use App\Services\Kp\KpCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class DailyFormatService
{
    /**
     * @var array<string, int>
     */
    private const EXALTED = [
        'Sun' => 0, 'Moon' => 1, 'Mars' => 9, 'Mercury' => 5,
        'Jupiter' => 3, 'Venus' => 11, 'Saturn' => 6,
    ];

    /**
     * @var array<string, array{0: int, 1: float, 2: float}>
     */
    private const MOOL_TRIKON = [
        'Sun' => [4, 0.0, 20.0],
        'Moon' => [1, 3.0, 30.0],
        'Mars' => [0, 0.0, 12.0],
        'Mercury' => [5, 16.0, 20.0],
        'Jupiter' => [8, 0.0, 10.0],
        'Venus' => [6, 0.0, 15.0],
        'Saturn' => [10, 0.0, 20.0],
    ];

    /**
     * @var array<string, float>
     */
    private const COMBUST_ORBS = [
        'Moon' => 12.0,
        'Mars' => 17.0,
        'Mercury' => 13.0,
        'Venus' => 9.0,
        'Jupiter' => 11.0,
        'Saturn' => 15.0,
    ];

    /**
     * @var array<string, list<string>>
     */
    private const FRIENDS = [
        'Sun' => ['Moon', 'Mars', 'Jupiter'],
        'Moon' => ['Sun', 'Mercury'],
        'Mars' => ['Sun', 'Moon', 'Jupiter'],
        'Mercury' => ['Sun', 'Venus'],
        'Jupiter' => ['Sun', 'Moon', 'Mars'],
        'Venus' => ['Mercury', 'Saturn'],
        'Saturn' => ['Mercury', 'Venus'],
    ];

    /**
     * @var array<string, list<string>>
     */
    private const ENEMIES = [
        'Sun' => ['Venus', 'Saturn'],
        'Moon' => [],
        'Mars' => ['Mercury'],
        'Mercury' => ['Moon'],
        'Jupiter' => ['Mercury', 'Venus'],
        'Venus' => ['Sun', 'Moon'],
        'Saturn' => ['Sun', 'Moon', 'Mars'],
    ];

    /**
     * @var array<string, list<int>>
     */
    private const ASPECT_HOUSES = [
        'Sun' => [7],
        'Moon' => [7],
        'Mars' => [4, 7, 8],
        'Mercury' => [7],
        'Jupiter' => [5, 7, 9],
        'Venus' => [7],
        'Saturn' => [3, 7, 10],
        'Rahu' => [5, 7, 9],
        'Ketu' => [5, 7, 9],
    ];

    public function __construct(
        private Astronomy $astronomy,
        private KpCalculator $calculator,
        private DailyAstroSummaryService $dailySummary,
    ) {}

    /**
     * Build the full Daily Format payload for the given date, city, houses, and optional clock time.
     *
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @param  array<string, mixed>|null  $intraday
     * @param  array<string, mixed>|null  $astroSummary
     * @param  array<string, mixed>|null  $snapshot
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
        ?array $astroSummary = null,
        ?array $snapshot = null,
    ): array {
        $timezone = $place['timezone'];
        $intraday ??= $this->calculator->intraday($date, $place, $goodHouses, $badHouses, $time);
        $astroSummary ??= $this->dailySummary->analyzeDay($date, $timezone);
        $snapshot ??= $this->snapshot($date, $timezone);

        $kpAvg = (float) $intraday['average_strength'];
        $rows = $intraday['rows'];
        $windows = $intraday['windows'];
        $marketSummary = $this->marketSummary($rows, $windows);
        $verdicts = $this->verdicts($kpAvg, $snapshot);

        return [
            'date' => $date,
            'day_name' => $snapshot['day_name'],
            'time' => $resolvedTime,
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
            'market_summary' => $marketSummary,
            'index_verdicts' => [
                'nifty' => $verdicts['nifty'],
                'banknifty' => $verdicts['banknifty'],
            ],
            'windows' => $windows,
            'day_lord' => $snapshot['day_lord'],
            'moon_nakshatra' => [
                'name' => $snapshot['moon_nakshatra']['name'],
                'pada' => $snapshot['moon_nakshatra']['pada'],
                'lord' => $snapshot['nakshatra_lord'],
                'same_as_day_lord' => $snapshot['same_as_day_lord'],
            ],
            'kartari' => $snapshot['kartari'],
            'bhadra' => $snapshot['bhadra'],
            'warnings' => $snapshot['warnings'],
            'planet_strengths' => $snapshot['planet_analysis']['rows'],
            'planetary_transits' => $this->cachedTransits($date, $timezone, $snapshot['jd'], $snapshot['longitudes'], $snapshot['signs']),
            'yogas' => $snapshot['yogas'],
            'moon_nakshatra_changes' => $this->moonNakshatraChanges($rows),
            'vedha_windows' => $this->vedhaWindows($rows),
            'moon_aspects_time' => $this->moonAspectsTime($snapshot['j0'], $snapshot['j1'], $timezone),
        ];
    }

    /**
     * Compute the shared 09:15 local sidereal snapshot, dignities, Kartari, Bhadra, warnings, yogas, and tally verdict.
     *
     * @return array<string, mixed>
     */
    public function snapshot(string $date, string $timezone): array
    {
        $jd = $this->astronomy->julianDay($date, '09:15', $timezone);
        $j0 = $this->astronomy->julianDay($date, '00:00', $timezone);
        $j1 = $j0 + 1.0;

        $longitudes = [];
        $signs = [];
        foreach (Astronomy::BODIES as $body) {
            $longitudes[$body] = $this->astronomy->siderealLongitude($body, $jd);
            $signs[$body] = $this->astronomy->signIndex($longitudes[$body]);
        }

        $planetAnalysis = $this->analyzePlanets($jd, $longitudes, $signs);
        $bull = (float) $planetAnalysis['bull'];
        $bear = (float) $planetAnalysis['bear'];

        [$year, $month, $day] = array_map('intval', explode('-', $date));
        $weekday = CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'UTC')->dayOfWeek;
        $dayName = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$weekday];
        $dayLord = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'][$weekday];

        $moonNakshatra = $this->astronomy->nakshatra($longitudes['Moon']);
        $nakshatraLord = Astronomy::NAKSHATRA_LORDS[$moonNakshatra['index'] % 9];
        $sameDayAndNakshatraLord = $dayLord === $nakshatraLord;
        if ($sameDayAndNakshatraLord) {
            $bull += 2.0;
        }

        $kartari = $this->kartari($signs);
        if ($kartari['malefic_kartari']) {
            $bear += 3.0;
        }
        if ($kartari['benefic_kartari']) {
            $bull += 2.0;
        }

        $isGandmool = $this->astronomy->isGandmool($moonNakshatra);
        if ($isGandmool) {
            $bear += 0.25;
        }

        $yogas = $this->yogas($longitudes, $signs, $planetAnalysis['combust'], $planetAnalysis['exalted']);
        foreach ($yogas['d9_conjunctions'] as $entry) {
            if ($entry['signal'] === 'bullish') {
                $bull += 1.0;
            } elseif ($entry['signal'] === 'bearish') {
                $bear += 0.5;
            }
        }
        $bull += count($yogas['sign_exchanges']);

        $ti0 = $this->astronomy->tithiOf($j0);
        $isTrayodashi = $ti0['number'] === 13 || $ti0['number'] === 28;
        if ($isTrayodashi) {
            $bear += 2.0;
        }

        $bhadra = $this->astronomy->bhadraWindow($date, $timezone, $signs['Moon']);
        if ($bhadra !== null) {
            $bear += $bhadra['residence'] === 'earth' ? 1.0 : 0.5;
        }

        $warningData = $this->warningsWithScore($jd, $j0, $j1, $longitudes, $signs, $moonNakshatra, $nakshatraLord, $ti0, $isTrayodashi, $bhadra, $isGandmool);
        $bull += $warningData['bull'];
        $bear += $warningData['bear'];

        $diff = round($bull - $bear, 2);
        $overallVerdict = $diff >= 1.5 ? 'bullish' : (($bear - $bull) >= 1.5 ? 'bearish' : 'sideways');

        return [
            'jd' => $jd,
            'j0' => $j0,
            'j1' => $j1,
            'longitudes' => $longitudes,
            'signs' => $signs,
            'planet_analysis' => $planetAnalysis,
            'weekday' => $weekday,
            'day_name' => $dayName,
            'day_lord' => $dayLord,
            'moon_nakshatra' => $moonNakshatra,
            'nakshatra_lord' => $nakshatraLord,
            'same_as_day_lord' => $sameDayAndNakshatraLord,
            'is_gandmool' => $isGandmool,
            'kartari' => $kartari,
            'ti0' => $ti0,
            'is_trayodashi' => $isTrayodashi,
            'bhadra' => $bhadra,
            'warnings' => $warningData['items'],
            'yogas' => $yogas,
            'verdict' => [
                'signal' => $overallVerdict,
                'bull_points' => round($bull, 2),
                'bear_points' => round($bear, 2),
                'diff' => $diff,
            ],
        ];
    }

    /**
     * Compute Nifty, BankNifty, and overall Daily verdicts using a computed snapshot and KP average.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{verdict: array{signal: string, bull_points: float, bear_points: float, diff: float}, nifty: array{signal: string, score: int}, banknifty: array{signal: string, score: int}}
     */
    public function verdicts(float $kpAvg, array $snapshot): array
    {
        $pscores = $snapshot['planet_analysis']['scores'];
        $idxExtra = ($snapshot['kartari']['malefic_kartari'] ? -5 : 0) + ($snapshot['is_trayodashi'] ? -5 : 0);

        return [
            'verdict' => $snapshot['verdict'],
            'nifty' => $this->indexVerdict($kpAvg, [$pscores['Sun']], $idxExtra),
            'banknifty' => $this->indexVerdict(
                $kpAvg,
                [$pscores['Moon'], $pscores['Mercury'], $pscores['Jupiter']],
                ($snapshot['same_as_day_lord'] ? 10 : 0) + $idxExtra,
            ),
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @return array{rows: list<array<string, mixed>>, scores: array<string, float>, combust: list<string>, exalted: list<string>, bull: float, bear: float}
     */
    private function analyzePlanets(float $jd, array $longitudes, array $signs): array
    {
        $rows = [];
        $scores = [];
        $combust = [];
        $exalted = [];
        $bull = 0.0;
        $bear = 0.0;
        $sunLon = $longitudes['Sun'];

        foreach (Astronomy::BODIES as $body) {
            $lon = $longitudes[$body];
            $signIndex = $signs[$body];
            $evaluation = $this->evaluatePlanet($body, $lon, $sunLon, $jd);
            $nakshatra = $this->astronomy->nakshatra($lon);
            $d9Sign = $this->astronomy->d9SignIndex($lon);
            $score = $evaluation['score'];

            $scores[$body] = $score;
            $bull += $evaluation['bull'];
            $bear += $evaluation['bear'];
            if ($evaluation['combust']) {
                $combust[] = $body;
            }
            if ($evaluation['exalted']) {
                $exalted[] = $body;
            }

            $rows[] = [
                'planet' => $body,
                'sign' => Astronomy::SIGNS[$signIndex],
                'sign_index' => $signIndex,
                'degree_in_sign' => round(fmod($lon, 30.0), 2),
                'nakshatra' => $nakshatra['name'],
                'pada' => $nakshatra['pada'],
                'd9_sign' => Astronomy::SIGNS[$d9Sign],
                'd9_sign_index' => $d9Sign,
                'statuses' => $evaluation['statuses'],
                'status_keys' => $evaluation['status_keys'],
                'score' => $score,
                'signal' => $this->signalFromScore($score),
                'speed' => round($this->astronomy->speed($body, $jd), 2),
            ];
        }

        return [
            'rows' => $rows,
            'scores' => $scores,
            'combust' => $combust,
            'exalted' => $exalted,
            'bull' => $bull,
            'bear' => $bear,
        ];
    }

    /**
     * @return array{score: float, statuses: list<string>, status_keys: list<string>, combust: bool, exalted: bool, bull: float, bear: float}
     */
    private function evaluatePlanet(string $body, float $lon, float $sunLon, float $jd, bool $withStatuses = true): array
    {
        $sign = $this->astronomy->signIndex($lon);
        $deg = fmod($lon, 30.0);
        $score = 0.0;
        $bull = 0.0;
        $bear = 0.0;
        $statuses = [];
        $statusKeys = [];
        $exalted = false;
        $combust = false;

        if (isset(self::EXALTED[$body]) && $sign === self::EXALTED[$body]) {
            $score += 2.0;
            $bull += 1.0;
            $exalted = true;
            if ($withStatuses) {
                $statuses[] = 'Exalted';
                $statusKeys[] = 'exalted';
            }
        }

        if (isset(self::EXALTED[$body]) && $sign === (self::EXALTED[$body] + 6) % 12) {
            $score -= 1.0;
            $bear += 0.5;
            if ($withStatuses) {
                $statuses[] = 'Debilitated';
                $statusKeys[] = 'debilitated';
            }
        }

        if (isset(self::MOOL_TRIKON[$body]) && $sign === self::MOOL_TRIKON[$body][0] && $deg >= self::MOOL_TRIKON[$body][1] && $deg <= self::MOOL_TRIKON[$body][2]) {
            $score += 2.0;
            $bull += 1.0;
            if ($withStatuses) {
                $statuses[] = 'Mool Trikon';
                $statusKeys[] = 'mool_trikon';
            }
        } elseif (Astronomy::SIGN_LORDS[$sign] === $body) {
            $score += 1.0;
            $bull += 1.0;
            if ($withStatuses) {
                $statuses[] = 'Own Sign';
                $statusKeys[] = 'own_sign';
            }
        }

        if ($body !== 'Sun' && isset(self::COMBUST_ORBS[$body]) && abs($this->astronomy->w180($lon - $sunLon)) <= self::COMBUST_ORBS[$body]) {
            $score -= 0.5;
            $bear += 0.5;
            $combust = true;
            if ($withStatuses) {
                $statuses[] = 'Combust';
                $statusKeys[] = 'combust';
            }
        }

        if ($withStatuses && $this->astronomy->isRetrograde($body, $jd) && $body !== 'Rahu' && $body !== 'Ketu') {
            $statuses[] = 'Retrograde';
            $statusKeys[] = 'retrograde';
        }

        $signLord = Astronomy::SIGN_LORDS[$sign];
        if (isset(self::FRIENDS[$body]) && in_array($signLord, self::FRIENDS[$body], true)) {
            $score += 0.5;
            if ($withStatuses) {
                $statuses[] = 'Friendly Sign';
                $statusKeys[] = 'friendly_sign';
            }
        } elseif (isset(self::ENEMIES[$body]) && in_array($signLord, self::ENEMIES[$body], true)) {
            $score -= 0.5;
            if ($withStatuses) {
                $statuses[] = 'Enemy Sign';
                $statusKeys[] = 'enemy_sign';
            }
        }

        if ($deg < 1.0 || $deg > 29.0) {
            $score -= 0.5;
            if ($withStatuses) {
                $statuses[] = 'Sign Edge (Sandhi)';
                $statusKeys[] = 'sandhi';
            }
        }

        if ($this->astronomy->d9SignIndex($lon) === $sign) {
            $score += 1.0;
            if ($withStatuses) {
                $statuses[] = 'Vargottam';
                $statusKeys[] = 'vargottam';
            }
        }

        return [
            'score' => $score,
            'statuses' => $statuses,
            'status_keys' => $statusKeys,
            'combust' => $combust,
            'exalted' => $exalted,
            'bull' => $bull,
            'bear' => $bear,
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @return list<array<string, mixed>>
     */
    private function cachedTransits(string $date, string $timezone, float $jd, array $longitudes, array $signs): array
    {
        $cacheKey = sprintf('daily_format.transits.v1.%s.%s', $date, $timezone);

        return Cache::rememberForever(
            $cacheKey,
            fn (): array => $this->computeTransits($jd, $timezone, $longitudes, $signs),
        );
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @return list<array<string, mixed>>
     */
    private function computeTransits(float $jd, string $timezone, array $longitudes, array $signs): array
    {
        $rows = [];

        foreach (Astronomy::BODIES as $body) {
            $retrogradeChange = $this->retrogradeChange($body, $jd, $timezone);
            $signChange = $this->signChange($body, $jd, $signs[$body], $timezone);
            $currentCat = $this->signalCategory($this->scoreAt($body, $jd));
            $signalChange = $this->nextSignalChange($body, $jd, $currentCat, $timezone);

            $aspects = [];
            foreach (self::ASPECT_HOUSES[$body] as $house) {
                $targetSign = ($signs[$body] + $house - 1) % 12;
                $occupants = [];
                foreach (Astronomy::BODIES as $other) {
                    if ($other !== $body && $signs[$other] === $targetSign) {
                        $occupants[] = $other;
                    }
                }

                $aspects[] = [
                    'house' => $house,
                    'sign' => Astronomy::SIGNS[$targetSign],
                    'sign_index' => $targetSign,
                    'planets' => $occupants,
                ];
            }

            $rows[] = [
                'planet' => $body,
                'sign' => Astronomy::SIGNS[$signs[$body]],
                'sign_index' => $signs[$body],
                'degree_in_sign' => round(fmod($longitudes[$body], 30.0), 2),
                'signal' => $this->signalFromCategory($currentCat),
                'next_signal_change' => $signalChange,
                'retrograde_change' => $retrogradeChange,
                'sign_change' => $signChange,
                'aspects' => $aspects,
            ];
        }

        return $rows;
    }

    /**
     * @return array{status: string, next_type: string|null, next_date: string|null}
     */
    private function retrogradeChange(string $body, float $jd, string $timezone): array
    {
        if ($body === 'Sun' || $body === 'Moon') {
            return ['status' => 'never_retrograde', 'next_type' => null, 'next_date' => null];
        }

        if ($body === 'Rahu' || $body === 'Ketu') {
            return ['status' => 'always_retrograde', 'next_type' => null, 'next_date' => null];
        }

        $isRetro = $this->astronomy->speed($body, $jd) < 0;
        $step = ($body === 'Mercury' || $body === 'Venus') ? 0.5 : 2.0;
        $found = null;

        for ($d = $step; $d <= 900.0; $d += $step) {
            if (($this->astronomy->speed($body, $jd + $d) < 0) !== $isRetro) {
                $found = $this->astronomy->bisectTransition(
                    fn (float $x): bool => $this->astronomy->speed($body, $x) < 0,
                    $jd + $d - $step,
                    $jd + $d,
                );
                break;
            }
        }

        return [
            'status' => $isRetro ? 'retrograde' : 'direct',
            'next_type' => $found !== null ? ($isRetro ? 'direct' : 'retrograde') : null,
            'next_date' => $found !== null ? $this->astronomy->dateTimeFromJulianDay($found, $timezone)->format('Y-m-d') : null,
        ];
    }

    /**
     * @return array{next_sign: string, next_sign_index: int, date: string}|null
     */
    private function signChange(string $body, float $jd, int $currentSign, string $timezone): ?array
    {
        $step = $body === 'Moon' ? 0.1 : (($body === 'Jupiter' || $body === 'Rahu' || $body === 'Ketu') ? 3.0 : ($body === 'Saturn' ? 5.0 : 0.5));
        $limit = $body === 'Moon' ? 5.0 : ($body === 'Saturn' ? 1500.0 : 900.0);

        for ($d = $step; $d <= $limit; $d += $step) {
            if ($this->astronomy->signIndex($this->astronomy->siderealLongitude($body, $jd + $d)) !== $currentSign) {
                $found = $this->astronomy->bisectTransition(
                    fn (float $x): int => $this->astronomy->signIndex($this->astronomy->siderealLongitude($body, $x)),
                    $jd + $d - $step,
                    $jd + $d,
                );
                $nextSign = $this->astronomy->signIndex($this->astronomy->siderealLongitude($body, $found + 0.05));

                return [
                    'next_sign' => Astronomy::SIGNS[$nextSign],
                    'next_sign_index' => $nextSign,
                    'date' => $this->astronomy->dateTimeFromJulianDay($found, $timezone)->format('Y-m-d'),
                ];
            }
        }

        return null;
    }

    /**
     * @return array{signal: string, date: string}|null
     */
    private function nextSignalChange(string $body, float $jd, int $currentCat, string $timezone): ?array
    {
        $step = $body === 'Moon' ? 0.1 : (in_array($body, ['Jupiter', 'Saturn', 'Rahu', 'Ketu'], true) ? 2.0 : 0.5);
        $limit = $body === 'Moon' ? 5.0 : 900.0;

        for ($d = $step; $d <= $limit; $d += $step) {
            $nextCat = $this->signalCategory($this->scoreAt($body, $jd + $d));
            if ($nextCat !== $currentCat) {
                $found = $this->astronomy->bisectTransition(
                    fn (float $x): int => $this->signalCategory($this->scoreAt($body, $x)),
                    $jd + $d - $step,
                    $jd + $d,
                );
                $afterCat = $this->signalCategory($this->scoreAt($body, $found + $step));

                return [
                    'signal' => $this->signalFromCategory($afterCat),
                    'date' => $this->astronomy->dateTimeFromJulianDay($found, $timezone)->format('Y-m-d'),
                ];
            }
        }

        return null;
    }

    private function scoreAt(string $body, float $jd): float
    {
        $lon = $this->astronomy->siderealLongitude($body, $jd);
        $sunLon = $body === 'Sun' ? $lon : $this->astronomy->siderealLongitude('Sun', $jd);

        return $this->evaluatePlanet($body, $lon, $sunLon, $jd, false)['score'];
    }

    private function signalCategory(float $score): int
    {
        if ($score >= 1.0) {
            return 1;
        }

        if ($score <= -1.0) {
            return -1;
        }

        return 0;
    }

    private function signalFromScore(float $score): string
    {
        return $this->signalFromCategory($this->signalCategory($score));
    }

    private function signalFromCategory(int $category): string
    {
        return $category === 1 ? 'bullish' : ($category === -1 ? 'bearish' : 'sideways');
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array{from: string, to: string, signal: string, average_strength: int}>  $windows
     * @return array{
     *     verdict: string,
     *     bullish_minutes: int,
     *     bearish_minutes: int,
     *     sideways_minutes: int,
     *     bullish_windows_count: int,
     *     bearish_windows_count: int,
     *     sideways_windows_count: int
     * }
     */
    private function marketSummary(array $rows, array $windows): array
    {
        $bullMinutes = 0;
        $bearMinutes = 0;
        $sideMinutes = 0;

        foreach ($rows as $row) {
            if ($row['strength'] >= 66) {
                $bullMinutes += 15;
            } elseif ($row['strength'] <= 33) {
                $bearMinutes += 15;
            } else {
                $sideMinutes += 15;
            }
        }

        $bullCount = 0;
        $bearCount = 0;
        $sideCount = 0;
        foreach ($windows as $window) {
            if ($window['signal'] === 'bullish') {
                $bullCount++;
            } elseif ($window['signal'] === 'bearish') {
                $bearCount++;
            } else {
                $sideCount++;
            }
        }

        $verdict = ($bullMinutes > $bearMinutes && $bullMinutes > $sideMinutes)
            ? 'bullish'
            : (($bearMinutes > $bullMinutes && $bearMinutes > $sideMinutes) ? 'bearish' : 'sideways');

        return [
            'verdict' => $verdict,
            'bullish_minutes' => $bullMinutes,
            'bearish_minutes' => $bearMinutes,
            'sideways_minutes' => $sideMinutes,
            'bullish_windows_count' => $bullCount,
            'bearish_windows_count' => $bearCount,
            'sideways_windows_count' => $sideCount,
        ];
    }

    /**
     * @param  list<float>  $planetScores
     * @return array{signal: string, score: int}
     */
    private function indexVerdict(float $kpAvg, array $planetScores, int $extra): array
    {
        $sum = 0.0;
        foreach ($planetScores as $planetScore) {
            $sum += $planetScore * 5.0;
        }

        $score = (int) round(($kpAvg - 50.0) + $sum + $extra);
        $signal = $score >= 10 ? 'bullish' : ($score <= -15 ? 'bearish' : 'sideways');

        return ['signal' => $signal, 'score' => $score];
    }

    /**
     * @param  array<string, int>  $signs
     * @return array{malefic_kartari: bool, benefic_kartari: bool, before_planets: list<string>, after_planets: list<string>}
     */
    private function kartari(array $signs): array
    {
        $before = [];
        $after = [];
        $twelfth = ($signs['Moon'] + 11) % 12;
        $second = ($signs['Moon'] + 1) % 12;

        foreach (Astronomy::BODIES as $body) {
            if ($body === 'Moon') {
                continue;
            }
            if ($signs[$body] === $twelfth) {
                $before[] = $body;
            }
            if ($signs[$body] === $second) {
                $after[] = $body;
            }
        }

        $paap = array_intersect($before, Astronomy::PAAP_BODIES) !== [] && array_intersect($after, Astronomy::PAAP_BODIES) !== [];
        $shubh = array_intersect($before, Astronomy::SHUBH_BODIES) !== [] && array_intersect($after, Astronomy::SHUBH_BODIES) !== [];

        return [
            'malefic_kartari' => $paap,
            'benefic_kartari' => $shubh,
            'before_planets' => $before,
            'after_planets' => $after,
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @param  array{index: int, pada: int, name: string, nature: string, nature_name: string}  $moonNakshatra
     * @param  array{number: int, shukla: bool, paksha: string, name: string, elongation: float}  $ti0
     * @param  array{from: string, to: string, residence: string, signal: string}|null  $bhadra
     * @return array{items: list<array{code: string, signal: string, params: array<string, mixed>, text: string}>, bull: float, bear: float}
     */
    private function warningsWithScore(
        float $jd,
        float $j0,
        float $j1,
        array $longitudes,
        array $signs,
        array $moonNakshatra,
        string $nakshatraLord,
        array $ti0,
        bool $isTrayodashi,
        ?array $bhadra,
        bool $isGandmool,
    ): array {
        $warnings = [];
        $bull = 0.0;
        $bear = 0.0;

        if ($isGandmool) {
            $warnings[] = [
                'code' => 'gandmool',
                'signal' => 'warning',
                'params' => ['nakshatra' => $moonNakshatra['name'], 'pada' => $moonNakshatra['pada']],
                'text' => sprintf('Gandmool: Moon in %s Pada %d', $moonNakshatra['name'], $moonNakshatra['pada']),
            ];
        }

        if ($isTrayodashi) {
            $warnings[] = [
                'code' => 'trayodashi',
                'signal' => 'bearish',
                'params' => [],
                'text' => 'Trayodashi Tithi',
            ];
        }

        if ($bhadra !== null) {
            $warnings[] = [
                'code' => 'bhadra_vishti',
                'signal' => $bhadra['signal'],
                'params' => ['from' => $bhadra['from'], 'to' => $bhadra['to'], 'residence' => $bhadra['residence']],
                'text' => sprintf('Bhadra (Vishti) %s-%s · %s residence', $bhadra['from'], $bhadra['to'], ucfirst($bhadra['residence'])),
            ];
        }

        $sankranti = $this->astronomy->signIndex($this->astronomy->siderealLongitude('Sun', $j0))
            !== $this->astronomy->signIndex($this->astronomy->siderealLongitude('Sun', $j1));
        if ($sankranti) {
            $warnings[] = [
                'code' => 'sun_sankranti',
                'signal' => 'warning',
                'params' => [],
                'text' => 'Sankranti: Sun changes zodiac sign',
            ];
        }

        $ti1 = $this->astronomy->tithiOf($j1 - 0.001);
        $ti2 = $this->astronomy->tithiOf($j1 + 0.5);
        if ((($ti1['number'] - $ti0['number'] + 30) % 30) >= 2) {
            $warnings[] = [
                'code' => 'tithi_decay',
                'signal' => 'warning',
                'params' => [],
                'text' => 'Tithi Decay (Kshay)',
            ];
        }
        if ($ti2['number'] === $ti1['number']) {
            $warnings[] = [
                'code' => 'tithi_extension',
                'signal' => 'warning',
                'params' => [],
                'text' => 'Tithi Extension (Vruddhi)',
            ];
        }

        if ($signs['Moon'] === 3 || $nakshatraLord === 'Moon' || $this->astronomy->d9SignIndex($longitudes['Moon']) === 3) {
            $warnings[] = [
                'code' => 'moon_own_strength',
                'signal' => 'bullish',
                'params' => [],
                'text' => 'Moon in own Sign/Navamsha/Nakshatra strength',
            ];
            $bull += 1.0;
        }

        foreach (['Rahu', 'Ketu'] as $node) {
            if (abs($this->astronomy->w180($longitudes['Moon'] - $longitudes[$node])) <= 3.0) {
                $warnings[] = [
                    'code' => 'moon_node_conjunction',
                    'signal' => 'warning',
                    'params' => ['node' => $node],
                    'text' => sprintf('Moon + %s conjunction: sharp move possible', $node),
                ];
            }
        }

        if (abs($this->astronomy->w180($longitudes['Mercury'] - $longitudes['Sun'])) <= 3.0) {
            $warnings[] = [
                'code' => 'mercury_sun_conjunction',
                'signal' => 'bearish',
                'params' => [],
                'text' => 'Mercury + Sun conjunction (0°): Bearish',
            ];
            $bear += 1.0;
        }

        foreach (['Jupiter', 'Saturn'] as $planet) {
            if (abs($this->astronomy->w180($longitudes[$planet] - $longitudes['Sun'])) <= 3.0) {
                $warnings[] = [
                    'code' => 'sun_planet_conjunction',
                    'signal' => 'bearish',
                    'params' => ['planet' => $planet],
                    'text' => sprintf('Sun + %s conjunction (0°): Bearish', $planet),
                ];
                $bear += 1.0;
            }
        }

        $elong0 = $this->astronomy->n360($longitudes['Moon'] - $longitudes['Sun']);
        if ($elong0 >= 174.0 && $elong0 <= 186.0) {
            $warnings[] = [
                'code' => 'near_full_moon',
                'signal' => 'warning',
                'params' => [],
                'text' => 'Near Full Moon: major move possible',
            ];
        }
        if ($elong0 <= 6.0 || $elong0 >= 354.0) {
            $warnings[] = [
                'code' => 'near_new_moon',
                'signal' => 'warning',
                'params' => [],
                'text' => 'Near New Moon: major move possible',
            ];
        }

        return ['items' => $warnings, 'bull' => $bull, 'bear' => $bear];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @param  list<string>  $combust
     * @param  list<string>  $exalted
     * @return array<string, mixed>
     */
    private function yogas(array $longitudes, array $signs, array $combust, array $exalted): array
    {
        $d9 = [];
        $nakLords = [];
        foreach (Astronomy::BODIES as $body) {
            $d9[$body] = $this->astronomy->d9SignIndex($longitudes[$body]);
            $nakLords[$body] = Astronomy::NAKSHATRA_LORDS[$this->astronomy->nakshatra($longitudes[$body])['index'] % 9];
        }

        $d9Conjunctions = [];
        foreach (['Moon', 'Sun'] as $base) {
            foreach (Astronomy::BODIES as $other) {
                if ($other !== $base && $d9[$other] === $d9[$base]) {
                    $signal = in_array($other, Astronomy::SHUBH_BODIES, true)
                        ? 'bullish'
                        : (in_array($other, Astronomy::PAAP_BODIES, true) ? 'bearish' : 'sideways');
                    $d9Conjunctions[] = [
                        'base_planet' => $base,
                        'planet' => $other,
                        'd9_sign' => Astronomy::SIGNS[$d9[$base]],
                        'd9_sign_index' => $d9[$base],
                        'signal' => $signal,
                    ];
                }
            }
        }

        $signExchanges = [];
        $nakshatraExchanges = [];
        $adjacentSigns = [];
        $sixthEighth = [];
        $count = count(Astronomy::BODIES);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = Astronomy::BODIES[$i];
                $b = Astronomy::BODIES[$j];
                $diff = ($signs[$b] - $signs[$a] + 12) % 12;

                if (Astronomy::SIGN_LORDS[$signs[$a]] === $b && Astronomy::SIGN_LORDS[$signs[$b]] === $a) {
                    $signExchanges[] = ['a' => $a, 'b' => $b];
                }
                if ($nakLords[$a] === $b && $nakLords[$b] === $a) {
                    $nakshatraExchanges[] = ['a' => $a, 'b' => $b];
                }
                if ($diff === 1 || $diff === 11) {
                    $adjacentSigns[] = ['a' => $a, 'b' => $b];
                }
                if ($diff === 5 || $diff === 7) {
                    $sixthEighth[] = ['a' => $a, 'b' => $b];
                }
            }
        }

        return [
            'd9_conjunctions' => $d9Conjunctions,
            'sign_exchanges' => $signExchanges,
            'nakshatra_exchanges' => $nakshatraExchanges,
            'adjacent_signs_2_12' => $adjacentSigns,
            'sixth_eighth_6_8' => $sixthEighth,
            'combust_planets' => $combust,
            'exalted_planets' => $exalted,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{time: string, from: string, to: string}>
     */
    private function moonNakshatraChanges(array $rows): array
    {
        $changes = [];
        $prev = null;

        foreach ($rows as $row) {
            $name = $row['moon_nakshatra'];
            if ($prev !== null && $name !== $prev) {
                $changes[] = ['time' => $row['time'], 'from' => $prev, 'to' => $name];
            }
            $prev = $name;
        }

        return $changes;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{from: string, to: string, signal: string, adjustment: int, items: list<array<string, mixed>>}>
     */
    private function vedhaWindows(array $rows): array
    {
        $segments = [];
        $lastKey = null;

        foreach ($rows as $row) {
            $vedha = $row['vedha'];
            $key = json_encode($vedha);
            $endMinutes = (int) $row['minutes'] + 15;
            $endTime = sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60);

            if ($segments !== [] && $lastKey === $key) {
                $segments[count($segments) - 1]['to'] = $endTime;
            } else {
                $segments[] = [
                    'from' => $row['time'],
                    'to' => $endTime,
                    'signal' => $vedha['signal'],
                    'adjustment' => $vedha['adjustment'],
                    'items' => $vedha['items'],
                ];
                $lastKey = $key;
            }
        }

        return $segments;
    }

    /**
     * @return list<array{time: string, body: string, angle: int, aspect: string}>
     */
    private function moonAspectsTime(float $j0, float $j1, string $timezone): array
    {
        $bodies = ['Sun', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn', 'Rahu', 'Ketu'];
        $events = [];

        foreach ($this->astronomy->moonAspectsInDay($j0, $j1, $bodies) as $event) {
            $events[] = [
                'time' => $this->astronomy->dateTimeFromJulianDay($event['jd'], $timezone)->format('H:i'),
                'body' => $event['body'],
                'angle' => $event['aspect']['angle'],
                'aspect' => $event['aspect']['name'],
            ];
        }

        return $events;
    }
}
