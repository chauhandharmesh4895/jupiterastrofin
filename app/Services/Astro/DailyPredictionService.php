<?php

namespace App\Services\Astro;

use App\Services\Kp\Astronomy;
use App\Services\Kp\KpCalculator;

class DailyPredictionService
{
    /**
     * @var array<string, array{signal: string, note: string|null}>
     */
    private const MOON_D9_RESULTS = [
        'Sun' => ['signal' => 'bullish', 'note' => null],
        'Mars' => ['signal' => 'bullish', 'note' => null],
        'Mercury' => ['signal' => 'sideways', 'note' => 'Sudden Bounce'],
        'Jupiter' => ['signal' => 'bearish', 'note' => null],
        'Venus' => ['signal' => 'bearish', 'note' => null],
        'Saturn' => ['signal' => 'bullish', 'note' => null],
        'Rahu' => ['signal' => 'bullish', 'note' => null],
        'Ketu' => ['signal' => 'bearish', 'note' => null],
    ];

    /**
     * @var array<string, array{mitra: list<string>, tatasth: list<string>, shatru: list<string>}>
     */
    private const FRIENDSHIPS = [
        'Sun' => ['mitra' => ['Moon', 'Mars', 'Jupiter'], 'tatasth' => ['Mercury'], 'shatru' => ['Venus', 'Saturn']],
        'Moon' => ['mitra' => ['Sun', 'Mercury'], 'tatasth' => ['Mars', 'Jupiter', 'Venus', 'Saturn'], 'shatru' => []],
        'Mars' => ['mitra' => ['Sun', 'Moon', 'Jupiter'], 'tatasth' => ['Venus', 'Saturn'], 'shatru' => ['Mercury']],
        'Mercury' => ['mitra' => ['Sun', 'Venus'], 'tatasth' => ['Mars', 'Jupiter', 'Saturn'], 'shatru' => ['Moon']],
        'Jupiter' => ['mitra' => ['Sun', 'Moon', 'Mars'], 'tatasth' => ['Saturn'], 'shatru' => ['Mercury', 'Venus']],
        'Venus' => ['mitra' => ['Mercury', 'Saturn'], 'tatasth' => ['Mars', 'Jupiter'], 'shatru' => ['Sun', 'Moon']],
        'Saturn' => ['mitra' => ['Mercury', 'Venus'], 'tatasth' => ['Jupiter'], 'shatru' => ['Sun', 'Moon', 'Mars']],
    ];

    /**
     * @var array<string, string>
     */
    private const SECTORS = [
        'Sun' => 'NIFTY / PSU Bank',
        'Moon' => 'BANKNIFTY / FMCG',
        'Mars' => 'Metal / Defence',
        'Mercury' => 'IT / Media',
        'Jupiter' => 'Bank / Finance',
        'Venus' => 'Auto / Luxury',
        'Saturn' => 'Oil / Infra',
        'Rahu' => 'New Tech / Pharma',
        'Ketu' => 'Pharma / Chemical',
    ];

    /**
     * @var array<string, list<int>>
     */
    private const OWN_SIGNS = [
        'Sun' => [4],
        'Mars' => [0, 7],
        'Mercury' => [2, 5],
        'Jupiter' => [8, 11],
        'Venus' => [1, 6],
        'Saturn' => [9, 10],
    ];

    /**
     * @var array<int, string>
     */
    private const HOUSE_MEANINGS = [
        1 => 'Body',
        2 => 'Wealth',
        3 => 'Courage',
        4 => 'Happiness',
        5 => 'Children / Speculation',
        6 => 'Disease / Debt',
        7 => 'Partnership',
        8 => 'Sudden / Mortality',
        9 => 'Fortune',
        10 => 'Karma',
        11 => 'Gains',
        12 => 'Expenses',
    ];

    public function __construct(
        private Astronomy $astronomy,
        private KpCalculator $calculator,
        private DailyFormatService $dailyFormat,
        private PanchakService $panchak,
    ) {}

    /**
     * Build the full Daily Prediction module payload for the given date, city, houses, and optional time.
     *
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @param  array<string, mixed>|null  $intraday
     * @param  array<string, mixed>|null  $snapshot
     * @param  array<string, mixed>|null  $panchakToday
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
    ): array {
        $timezone = $place['timezone'];
        $intraday ??= $this->calculator->intraday($date, $place, $goodHouses, $badHouses, $time);
        $snapshot ??= $this->dailyFormat->snapshot($date, $timezone);
        $panchakToday ??= $this->panchak->today($date, '09:15', $timezone);

        $jd = (float) $snapshot['jd'];
        $j0 = (float) $snapshot['j0'];
        $j1 = (float) $snapshot['j1'];
        $longitudes = $snapshot['longitudes'];
        $signs = $snapshot['signs'];
        $kpAvg = (float) $intraday['average_strength'];
        $verdicts = $this->dailyFormat->verdicts($kpAvg, $snapshot);

        $moonPaapKartari = $this->moonPaapKartari($longitudes, $signs, (bool) $snapshot['kartari']['paap_kartari']);
        $exchangeOfMoon = $this->exchangeOfMoon($longitudes, $signs);
        $bankBullishOverride = $moonPaapKartari['active'] || $exchangeOfMoon['active'];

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
            'good_houses' => $goodHouses,
            'bad_houses' => $badHouses,
            'day_lord' => $this->bodySnapshot($snapshot['day_lord'], $longitudes),
            'nakshatra_lord' => [
                ...$this->bodySnapshot($snapshot['nakshatra_lord'], $longitudes),
                'nakshatra' => $snapshot['moon_nakshatra']['name'],
                'pada' => $snapshot['moon_nakshatra']['pada'],
                'same_as_day_lord' => $snapshot['same_as_day_lord'],
            ],
            'aspects_of_moon' => $this->moonAspectsAt($longitudes),
            'other_aspects' => $this->otherAspectsAt($longitudes),
            'sbc_vedha' => $this->calculator->sarvatobhadraMoonVedha($jd),
            'd9_conjunction_moon' => $this->d9ConjunctionMoon($jd, $longitudes, $signs),
            'moon_d9_changes' => $this->moonD9Changes($jd),
            'shubh_paap_planets' => $this->shubhPaap($snapshot['ti0']['number'], $signs),
            'planet_friendships' => self::FRIENDSHIPS,
            'rashi_swabhav' => $this->rashiSwabhav($signs['Moon']),
            'planet_sectors' => $this->planetSectors($longitudes, $signs),
            'mercury_status' => $this->mercuryStatus($jd, $timezone),
            'important_rules' => [
                'daily' => ['Moon'],
                'weekly' => ['Moon', 'Mercury', 'Venus'],
                'monthly' => ['Sun', 'Mars'],
                'yearly' => ['Saturn', 'Jupiter', 'Rahu', 'Ketu'],
            ],
            'india_chart' => [
                'lagna_sign' => 'Taurus',
                'moon_sign' => 'Cancer',
                'moon_nakshatra' => 'Pushya',
                'moon_house_from_india_moon' => (($signs['Moon'] - 3 + 12) % 12) + 1,
            ],
            'mul_table_rashi_bhav' => $this->mulTable(),
            'other_planets_d9_conjunction' => $this->otherD9Conjunctions($longitudes),
            'tithi_var_nakshatra_rules' => [
                'tithi' => [
                    'number' => $snapshot['ti0']['number'],
                    'name' => $snapshot['ti0']['name'],
                    'paksha' => $snapshot['ti0']['paksha'],
                ],
                'day_name' => $snapshot['day_name'],
                'nakshatra' => [
                    'name' => $snapshot['moon_nakshatra']['name'],
                    'pada' => $snapshot['moon_nakshatra']['pada'],
                ],
                'same_day_and_nakshatra_lord' => $snapshot['same_as_day_lord'],
            ],
            'shar_parivartan' => array_map(fn (array $pair): array => [
                'a' => $pair['a'],
                'b' => $pair['b'],
                'a_degree' => round(fmod($longitudes[$pair['a']], 30.0), 2),
                'b_degree' => round(fmod($longitudes[$pair['b']], 30.0), 2),
            ], $snapshot['yogas']['shar_parivartan']),
            'planets_with_time' => $this->planetsWithTime($j0, $j1, $longitudes),
            'moon_in_paap_kartari' => $moonPaapKartari,
            'exchange_of_moon' => $exchangeOfMoon,
            'kp_bhadra_panchak' => [
                'kp_average_strength' => $intraday['average_strength'],
                'current_strength' => $intraday['current_strength'],
                'now_index' => $intraday['now_index'],
                'now_time' => $intraday['now_time'],
                'bhadra' => $snapshot['bhadra'],
                'panchak' => $panchakToday,
            ],
            'warnings' => $snapshot['warnings'],
            'thumb_rules_active' => $this->thumbRules($jd, $longitudes, $signs, $snapshot['planet_analysis']['combust']),
            'prediction' => [
                'overall' => $verdicts['verdict'],
                'nifty' => $verdicts['nifty'],
                'banknifty' => $bankBullishOverride
                    ? ['signal' => 'bullish', 'score' => $verdicts['banknifty']['score'], 'override_reason' => 'Moon Paap Kartari or Exchange of Moon']
                    : [...$verdicts['banknifty'], 'override_reason' => null],
            ],
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @return array{planet: string, sign: string, sign_index: int, degree_in_sign: float}
     */
    private function bodySnapshot(string $body, array $longitudes): array
    {
        $lon = $longitudes[$body];
        $signIndex = $this->astronomy->signIndex($lon);

        return [
            'planet' => $body,
            'sign' => Astronomy::SIGNS[$signIndex],
            'sign_index' => $signIndex,
            'degree_in_sign' => round(fmod($lon, 30.0), 2),
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @return list<array{planet: string, angle: int, aspect: string, moon_degree: float, planet_degree: float, orb: float}>
     */
    private function moonAspectsAt(array $longitudes): array
    {
        $items = [];
        $moonLon = $longitudes['Moon'];
        $moonDeg = round(fmod($moonLon, 30.0), 2);

        foreach (Astronomy::BODIES as $body) {
            if ($body === 'Moon') {
                continue;
            }

            $distance = abs($this->astronomy->w180($moonLon - $longitudes[$body]));
            foreach (Astronomy::ASPECTS as $aspect) {
                $orb = abs($distance - $aspect['angle']);
                if ($orb <= 6.0) {
                    $items[] = [
                        'planet' => $body,
                        'angle' => $aspect['angle'],
                        'aspect' => $aspect['name'],
                        'moon_degree' => $moonDeg,
                        'planet_degree' => round(fmod($longitudes[$body], 30.0), 2),
                        'orb' => round($orb, 2),
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * @param  array<string, float>  $longitudes
     * @return list<array{a: string, b: string, angle: int, aspect: string, a_degree: float, b_degree: float, orb: float}>
     */
    private function otherAspectsAt(array $longitudes): array
    {
        $items = [];
        $count = count(Astronomy::BODIES);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = Astronomy::BODIES[$i];
                $b = Astronomy::BODIES[$j];
                if ($a === 'Moon' || $b === 'Moon') {
                    continue;
                }

                $distance = abs($this->astronomy->w180($longitudes[$a] - $longitudes[$b]));
                foreach (Astronomy::ASPECTS as $aspect) {
                    $orb = abs($distance - $aspect['angle']);
                    if ($orb <= 3.0) {
                        $items[] = [
                            'a' => $a,
                            'b' => $b,
                            'angle' => $aspect['angle'],
                            'aspect' => $aspect['name'],
                            'a_degree' => round(fmod($longitudes[$a], 30.0), 2),
                            'b_degree' => round(fmod($longitudes[$b], 30.0), 2),
                            'orb' => round($orb, 2),
                        ];
                    }
                }
            }
        }

        return $items;
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @return array<string, mixed>
     */
    private function d9ConjunctionMoon(float $jd, array $longitudes, array $signs): array
    {
        $moonD9 = $this->astronomy->d9SignIndex($longitudes['Moon']);
        $planets = [];

        foreach (Astronomy::BODIES as $body) {
            if ($body === 'Moon' || $this->astronomy->d9SignIndex($longitudes[$body]) !== $moonD9) {
                continue;
            }

            $planets[] = [
                'planet' => $body,
                'd9_sign' => Astronomy::SIGNS[$moonD9],
                'd9_sign_index' => $moonD9,
                'signal' => self::MOON_D9_RESULTS[$body]['signal'],
                'note' => self::MOON_D9_RESULTS[$body]['note'],
                'degree_in_sign' => round(fmod($longitudes[$body], 30.0), 2),
            ];
        }

        $outerMap = [
            'Uranus' => ['label' => 'Herschel', 'signal' => 'bullish'],
            'Neptune' => ['label' => 'Neptune', 'signal' => 'bearish'],
            'Pluto' => ['label' => 'Pluto', 'signal' => 'bullish'],
        ];
        $outerPlanets = [];
        foreach (Astronomy::OUTER_BODIES as $body) {
            $lon = $this->astronomy->siderealLongitude($body, $jd);
            if ($this->astronomy->d9SignIndex($lon) === $moonD9) {
                $outerPlanets[] = [
                    'body' => $body,
                    'label' => $outerMap[$body]['label'],
                    'd9_sign' => Astronomy::SIGNS[$moonD9],
                    'signal' => $outerMap[$body]['signal'],
                    'degree_in_sign' => round(fmod($lon, 30.0), 2),
                ];
            }
        }

        $vargottam = $moonD9 === $signs['Moon'];
        $ownD9 = $moonD9 === 1 || $moonD9 === 3;

        return [
            'moon_d9_sign' => Astronomy::SIGNS[$moonD9],
            'moon_d9_sign_index' => $moonD9,
            'vargottam' => $vargottam,
            'own_d9' => $ownD9,
            'banknifty_bullish' => $vargottam || $ownD9,
            'planets' => $planets,
            'outer_planets' => $outerPlanets,
        ];
    }

    /**
     * @return list<array{time: string, d9_sign: string, d9_sign_index: int}>
     */
    private function moonD9Changes(float $jd0915): array
    {
        $changes = [];
        $prevD9 = null;

        for ($minute = 555; $minute <= 945; $minute++) {
            $jd = $jd0915 + ($minute - 555) / 1440.0;
            $d9Sign = $this->astronomy->d9SignIndex($this->astronomy->siderealLongitude('Moon', $jd));

            if ($prevD9 === null || $d9Sign !== $prevD9) {
                $changes[] = [
                    'time' => sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60),
                    'd9_sign' => Astronomy::SIGNS[$d9Sign],
                    'd9_sign_index' => $d9Sign,
                ];
                $prevD9 = $d9Sign;
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, int>  $signs
     * @return array<string, mixed>
     */
    private function shubhPaap(int $tithiNumber, array $signs): array
    {
        $mercuryWithPaap = [];
        foreach (Astronomy::PAAP_BODIES as $body) {
            if ($signs[$body] === $signs['Mercury']) {
                $mercuryWithPaap[] = $body;
            }
        }

        $kshinMoon = $tithiNumber >= 23 && $tithiNumber <= 30;

        return [
            'shubh' => ['Moon', 'Venus', 'Jupiter', 'Mercury', 'Neptune'],
            'paap' => ['Sun', 'Mars', 'Saturn', 'Rahu', 'Ketu', 'Herschel', 'Pluto'],
            'kshin_moon' => $kshinMoon,
            'mercury_treated_as_paap' => $mercuryWithPaap !== [],
            'mercury_with_paap_planets' => $mercuryWithPaap,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rashiSwabhav(int $moonSignIndex): array
    {
        $signal = in_array($moonSignIndex, [3, 7, 11], true)
            ? 'bullish'
            : (in_array($moonSignIndex, [1, 4, 9], true) ? 'bearish' : 'sideways');

        return [
            'moon_sign' => Astronomy::SIGNS[$moonSignIndex],
            'moon_sign_index' => $moonSignIndex,
            'signal' => $signal,
            'high_bullish_signs' => ['Cancer', 'Scorpio', 'Pisces'],
            'high_bearish_signs' => ['Taurus', 'Leo', 'Capricorn'],
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @return list<array{planet: string, sector: string, sign: string, sign_index: int, degree_in_sign: float}>
     */
    private function planetSectors(array $longitudes, array $signs): array
    {
        $items = [];

        foreach (Astronomy::BODIES as $body) {
            $items[] = [
                'planet' => $body,
                'sector' => self::SECTORS[$body],
                'sign' => Astronomy::SIGNS[$signs[$body]],
                'sign_index' => $signs[$body],
                'degree_in_sign' => round(fmod($longitudes[$body], 30.0), 2),
            ];
        }

        return $items;
    }

    /**
     * @return array{combust: bool, status: string, next_change_type: string|null, next_change_date: string|null, speed_kala: int, high_volatility: bool}
     */
    private function mercuryStatus(float $jd, string $timezone): array
    {
        $elong = fn (float $x): float => abs($this->astronomy->w180(
            $this->astronomy->siderealLongitude('Mercury', $x) - $this->astronomy->siderealLongitude('Sun', $x),
        ));

        $combust = $elong($jd) < 14.0;
        $nextDate = null;

        for ($step = 0.25; $step <= 120.0; $step += 0.25) {
            if (($elong($jd + $step) < 13.0) !== $combust) {
                $nextDate = $this->astronomy->dateTimeFromJulianDay($jd + $step, $timezone)->format('Y-m-d');
                break;
            }
        }

        $speedKala = (int) round(abs($this->astronomy->w180(
            $this->astronomy->siderealLongitude('Mercury', $jd + 0.5) - $this->astronomy->siderealLongitude('Mercury', $jd - 0.5),
        )) * 60.0);

        return [
            'combust' => $combust,
            'status' => $combust ? 'combust' : 'uday',
            'next_change_type' => $nextDate !== null ? ($combust ? 'uday' : 'combust') : null,
            'next_change_date' => $nextDate,
            'speed_kala' => $speedKala,
            'high_volatility' => $speedKala > 90,
        ];
    }

    /**
     * @return array{signs: list<array{sign_index: int, sign: string, lord: string}>, houses: array<int, string>}
     */
    private function mulTable(): array
    {
        $signs = [];
        foreach (Astronomy::SIGNS as $index => $signName) {
            $signs[] = [
                'sign_index' => $index,
                'sign' => $signName,
                'lord' => Astronomy::SIGN_LORDS[$index],
            ];
        }

        return [
            'signs' => $signs,
            'houses' => self::HOUSE_MEANINGS,
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @return list<array{a: string, b: string, d9_sign: string, d9_sign_index: int, signal: string, a_degree: float, b_degree: float}>
     */
    private function otherD9Conjunctions(array $longitudes): array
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
                if ($a === 'Moon' || $b === 'Moon' || $d9[$a] !== $d9[$b]) {
                    continue;
                }

                $shubhCount = count(array_intersect([$a, $b], Astronomy::SHUBH_BODIES));
                $paapCount = count(array_intersect([$a, $b], Astronomy::PAAP_BODIES));
                $signal = $shubhCount > $paapCount ? 'bullish' : ($paapCount > $shubhCount ? 'bearish' : 'sideways');

                $items[] = [
                    'a' => $a,
                    'b' => $b,
                    'd9_sign' => Astronomy::SIGNS[$d9[$a]],
                    'd9_sign_index' => $d9[$a],
                    'signal' => $signal,
                    'a_degree' => round(fmod($longitudes[$a], 30.0), 2),
                    'b_degree' => round(fmod($longitudes[$b], 30.0), 2),
                ];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, float>  $longitudes
     * @return list<array{planet: string, type: string, to: string, degree_in_sign: float}>
     */
    private function planetsWithTime(float $j0, float $j1, array $longitudes): array
    {
        $changes = [];

        foreach (Astronomy::BODIES as $body) {
            $lon0 = $this->astronomy->siderealLongitude($body, $j0);
            $lon1 = $this->astronomy->siderealLongitude($body, $j1);
            $sign0 = $this->astronomy->signIndex($lon0);
            $sign1 = $this->astronomy->signIndex($lon1);
            $degree = round(fmod($longitudes[$body], 30.0), 2);

            if ($sign0 !== $sign1) {
                $changes[] = [
                    'planet' => $body,
                    'type' => 'sign_change',
                    'to' => Astronomy::SIGNS[$sign1],
                    'degree_in_sign' => $degree,
                ];
            }

            $nak0 = $this->astronomy->nakshatra($lon0);
            $nak1 = $this->astronomy->nakshatra($lon1);
            if ($nak0['index'] !== $nak1['index']) {
                $changes[] = [
                    'planet' => $body,
                    'type' => 'nakshatra_change',
                    'to' => $nak1['name'],
                    'degree_in_sign' => $degree,
                ];
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @return array{active: bool, left_planets: list<string>, right_planets: list<string>, moon_degree_in_sign: float, banknifty_bullish: bool}
     */
    private function moonPaapKartari(array $longitudes, array $signs, bool $signKartari): array
    {
        $moonSign = $signs['Moon'];
        $moonLon = $longitudes['Moon'];
        $twelfth = ($moonSign + 11) % 12;
        $second = ($moonSign + 1) % 12;

        $left = [];
        $right = [];

        foreach (Astronomy::PAAP_BODIES as $body) {
            if (($signs[$body] === $moonSign && $longitudes[$body] < $moonLon) || $signs[$body] === $twelfth) {
                $left[] = $body;
            }
            if (($signs[$body] === $moonSign && $longitudes[$body] > $moonLon) || $signs[$body] === $second) {
                $right[] = $body;
            }
        }

        $jupLeft = ($signs['Jupiter'] === $moonSign && $longitudes['Jupiter'] < $moonLon) || $signs['Jupiter'] === $twelfth;
        $jupRight = ($signs['Jupiter'] === $moonSign && $longitudes['Jupiter'] > $moonLon) || $signs['Jupiter'] === $second;

        if ($jupLeft && $right !== []) {
            $left[] = 'Jupiter';
        }
        if ($jupRight && $left !== []) {
            $right[] = 'Jupiter';
        }

        $active = $signKartari || ($left !== [] && $right !== []);

        return [
            'active' => $active,
            'left_planets' => $left,
            'right_planets' => $right,
            'moon_degree_in_sign' => round(fmod($moonLon, 30.0), 2),
            'banknifty_bullish' => $active,
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @return array{active: bool, planets: list<string>, moon_sign: string, banknifty_bullish: bool}
     */
    private function exchangeOfMoon(array $longitudes, array $signs): array
    {
        $planets = [];
        $moonSign = $signs['Moon'];

        foreach (Astronomy::BODIES as $body) {
            if ($body === 'Moon') {
                continue;
            }

            if ($signs[$body] === 3 && in_array($moonSign, self::OWN_SIGNS[$body] ?? [], true)) {
                $planets[] = $body;
            }
        }

        return [
            'active' => $planets !== [],
            'planets' => $planets,
            'moon_sign' => Astronomy::SIGNS[$moonSign],
            'banknifty_bullish' => $planets !== [],
        ];
    }

    /**
     * @param  array<string, float>  $longitudes
     * @param  array<string, int>  $signs
     * @param  list<string>  $combust
     * @return list<array{key: string, label: string}>
     */
    private function thumbRules(float $jd, array $longitudes, array $signs, array $combust): array
    {
        $retro = [];
        foreach (Astronomy::BODIES as $body) {
            if ($body !== 'Rahu' && $body !== 'Ketu' && $this->astronomy->isRetrograde($body, $jd)) {
                $retro[] = $body;
            }
        }

        $rules = [];
        if (in_array('Mercury', $retro, true)) {
            $rules[] = ['key' => 'mercury_retrograde', 'label' => 'Mercury Retrograde'];
        }
        if (in_array('Mercury', $combust, true)) {
            $rules[] = ['key' => 'mercury_combust', 'label' => 'Mercury Combust'];
        }
        if (in_array('Jupiter', $combust, true)) {
            $rules[] = ['key' => 'jupiter_combust', 'label' => 'Jupiter Combust'];
        }
        if ($signs['Mars'] === $signs['Ketu']) {
            $rules[] = ['key' => 'mars_ketu_yuti', 'label' => 'Mars + Ketu Yuti'];
        }
        if (abs(abs($this->astronomy->w180($longitudes['Mars'] - $longitudes['Saturn'])) - 180.0) <= 6.0 || $signs['Mars'] === $signs['Saturn']) {
            $rules[] = ['key' => 'mars_saturn_relation', 'label' => 'Mars-Saturn Conjunction/Opposition'];
        }
        if (count($retro) >= 2) {
            $rules[] = ['key' => 'multiple_retrograde', 'label' => sprintf('%d Planets Retrograde: %s', count($retro), implode(', ', $retro))];
        }

        $signCounts = array_count_values($signs);
        foreach ($signCounts as $signIndex => $count) {
            if ($count >= 3) {
                $rules[] = ['key' => 'stellium', 'label' => sprintf('Stellium in %s (%d planets)', Astronomy::SIGNS[$signIndex], $count)];
            }
        }

        if ($this->astronomy->d9SignIndex($longitudes['Jupiter']) === $signs['Jupiter']) {
            $rules[] = ['key' => 'jupiter_vargottam', 'label' => 'Jupiter in own D-9 (Vargottam)'];
        }

        return $rules;
    }
}
