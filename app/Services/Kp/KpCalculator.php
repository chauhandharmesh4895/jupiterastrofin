<?php

namespace App\Services\Kp;

use Carbon\CarbonImmutable;

class KpCalculator
{
    /**
     * @var list<string>
     */
    private const LORDS = ['Mars', 'Venus', 'Mercury', 'Moon', 'Sun', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Saturn', 'Jupiter'];

    /**
     * @var list<array{0: string, 1: int}>
     */
    private const VIMSHOTTARI = [
        ['Ketu', 7], ['Venus', 20], ['Sun', 6], ['Moon', 10], ['Mars', 7],
        ['Rahu', 18], ['Jupiter', 16], ['Saturn', 19], ['Mercury', 17],
    ];

    /**
     * @var array<int|string, array{0: int, 1: int}>
     */
    private const SBC_RING = [
        0 => [3, 1], 1 => [2, 1], 2 => [1, 2], 3 => [1, 3], 4 => [1, 4], 5 => [1, 5], 6 => [1, 6], 7 => [1, 7], 8 => [1, 8],
        9 => [2, 9], 10 => [3, 9], 11 => [4, 9], 12 => [5, 9], 13 => [6, 9], 14 => [7, 9], 15 => [8, 9], 16 => [9, 8],
        17 => [9, 7], 18 => [9, 6], 19 => [9, 5], 20 => [9, 4], 21 => [9, 2], 22 => [8, 1], 23 => [7, 1], 24 => [6, 1],
        25 => [5, 1], 26 => [4, 1], 'A' => [9, 3],
    ];

    /**
     * @var array<int|string, array<string, int>>
     */
    private array $sbcLines = [];

    public function __construct(private Astronomy $astronomy)
    {
        foreach (self::SBC_RING as $key => $cell) {
            $this->sbcLines[$key] = $this->sarvatobhadraLines($cell[0], $cell[1]);
        }
    }

    /**
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @return array<string, mixed>
     */
    public function chart(string $date, string $time, array $place, array $goodHouses, array $badHouses): array
    {
        [$year, $month, $day] = $this->dateParts($date);
        [$hour, $minute] = $this->timeParts($time);
        $jd = $this->astronomy->julianDay($date, $time, $place['timezone']);
        $context = $this->context($jd, $place['latitude'], $place['longitude']);
        $planets = [];

        foreach (Astronomy::BODIES as $body) {
            $planets[] = $this->planetRow($body, $context);
        }

        $cusps = [];
        for ($house = 1; $house <= 12; $house++) {
            $longitude = $context['cusps'][$house];
            $lords = $this->starSub($longitude);
            $nakshatra = $this->astronomy->nakshatra($longitude);
            $cusps[] = [
                'house' => $house,
                'longitude' => round($longitude, 6),
                'sign' => Astronomy::SIGNS[$this->astronomy->signIndex($longitude)],
                'sign_index' => $this->astronomy->signIndex($longitude),
                'degree_in_sign' => round(fmod($longitude, 30), 2),
                'nakshatra' => $nakshatra['name'],
                'pada' => $nakshatra['pada'],
                'star_lord' => $lords['star'],
                'sub_lord' => $lords['sub'],
                'sub_sub_lord' => $this->subSub($longitude),
            ];
        }

        $moon = $context['sidereal']('Moon');
        $lagna = $context['cusps'][1];
        $moonLords = $this->starSub($moon);
        $lagnaLords = $this->starSub($lagna);
        $weekday = CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'UTC')->dayOfWeek;
        $dayLord = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'][$weekday];
        $ruling = [
            $dayLord,
            self::LORDS[$this->astronomy->signIndex($moon)],
            $moonLords['star'],
            $moonLords['sub'],
            self::LORDS[$this->astronomy->signIndex($lagna)],
            $lagnaLords['star'],
            $lagnaLords['sub'],
        ];

        $fruitful = [];
        foreach (Astronomy::BODIES as $body) {
            foreach ($this->signification($body, $context) as $house) {
                if (in_array($house, config('kp.fruitful_houses'), true)) {
                    $fruitful[] = $body;
                    break;
                }
            }
        }

        $moonHouses = $this->signification('Moon', $context);
        $starHouses = $this->signification($moonLords['star'], $context);
        $subHouses = $this->signification($moonLords['sub'], $context);
        $strength = $this->strength([$moonHouses, $starHouses, $subHouses], $goodHouses, $badHouses);

        return [
            'date' => $date,
            'time' => sprintf('%02d:%02d', $hour, $minute),
            'city_id' => $place['id'],
            'city' => $place['name'],
            'state' => $place['state'],
            'country' => $place['country'],
            'latitude' => $place['latitude'],
            'longitude' => $place['longitude'],
            'timezone' => $place['timezone'],
            'julian_day' => round($jd, 8),
            'ayanamsa' => 'kp',
            'ayanamsa_degrees' => round($this->astronomy->ayanamsa($jd), 6),
            'kp_offset' => config('kp.offset'),
            'market_closed' => $this->marketClosed($date),
            'good_houses' => Astronomy::formatHouses($goodHouses),
            'bad_houses' => Astronomy::formatHouses($badHouses),
            'strength' => $strength,
            'signal' => $this->rowSignal($strength),
            'vedha' => $this->vedha($context),
            'planets' => $planets,
            'cusps' => $cusps,
            'ruling_planets' => [
                'day_lord' => $dayLord,
                'planets' => array_values(array_unique($ruling)),
                'moon_rashi_lord' => self::LORDS[$this->astronomy->signIndex($moon)],
                'moon_star_lord' => $moonLords['star'],
                'moon_sub_lord' => $moonLords['sub'],
                'lagna_rashi_lord' => self::LORDS[$this->astronomy->signIndex($lagna)],
                'lagna_star_lord' => $lagnaLords['star'],
                'lagna_sub_lord' => $lagnaLords['sub'],
            ],
            'fruitful_significators' => $fruitful,
        ];
    }

    /**
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @return array<string, mixed>
     */
    public function intraday(string $date, array $place, array $goodHouses, array $badHouses, ?string $time = null): array
    {
        $rows = $this->dayRows($date, $place, $goodHouses, $badHouses);
        $average = $this->averageStrength($rows);
        $nowIndex = $this->nowIndex($date, $time);
        $current = $nowIndex === null ? $average : $rows[$nowIndex]['strength'];

        return [
            'date' => $date,
            'city_id' => $place['id'],
            'city' => $place['name'],
            'state' => $place['state'],
            'country' => $place['country'],
            'latitude' => $place['latitude'],
            'longitude' => $place['longitude'],
            'timezone' => $place['timezone'],
            'good_houses' => Astronomy::formatHouses($goodHouses),
            'bad_houses' => Astronomy::formatHouses($badHouses),
            'market_closed' => $this->marketClosed($date),
            'now_index' => $nowIndex,
            'now_time' => $nowIndex === null ? null : $rows[$nowIndex]['time'],
            'average_strength' => $average,
            'current_strength' => $current,
            'rows' => $rows,
            'windows' => $this->windows($rows),
        ];
    }

    /**
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @return array<string, mixed>
     */
    public function intradayRange(string $from, string $to, array $place, array $goodHouses, array $badHouses): array
    {
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }

        $days = [];
        $cursor = CarbonImmutable::parse($from, config('kp.timezone'))->startOfDay();
        $end = CarbonImmutable::parse($to, config('kp.timezone'))->startOfDay();

        while ($cursor->lte($end)) {
            $date = $cursor->toDateString();
            $rows = $this->dayRows($date, $place, $goodHouses, $badHouses);
            $days[] = [
                'date' => $date,
                'average_strength' => $this->averageStrength($rows),
                'market_closed' => $this->marketClosed($date),
                'rows' => $rows,
            ];
            $cursor = $cursor->addDay();
        }

        return [
            'from' => $from,
            'to' => $to,
            'city_id' => $place['id'],
            'city' => $place['name'],
            'timezone' => $place['timezone'],
            'good_houses' => Astronomy::formatHouses($goodHouses),
            'bad_houses' => Astronomy::formatHouses($badHouses),
            'days' => $days,
        ];
    }

    /**
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     * @return list<array<string, mixed>>
     */
    private function dayRows(string $date, array $place, array $goodHouses, array $badHouses): array
    {
        $rows = [];
        $start = (int) config('kp.slot_start_minutes');
        $count = (int) config('kp.slot_count');
        $step = (int) config('kp.slot_step_minutes');

        for ($index = 0; $index < $count; $index++) {
            $minutes = $start + $index * $step;
            $hour = intdiv($minutes, 60);
            $minute = $minutes % 60;
            $time = sprintf('%02d:%02d', $hour, $minute);
            $jd = $this->astronomy->julianDay($date, $time, $place['timezone']);
            $context = $this->context($jd, $place['latitude'], $place['longitude']);
            $moon = $context['sidereal']('Moon');
            $lords = $this->starSub($moon);
            $moonHouses = $this->signification('Moon', $context);
            $starHouses = $this->signification($lords['star'], $context);
            $subHouses = $this->signification($lords['sub'], $context);
            $strength = $this->strength([$moonHouses, $starHouses, $subHouses], $goodHouses, $badHouses);
            $lagnaSub = $this->starSub($context['cusps'][1])['sub'];
            $nakshatra = $this->astronomy->nakshatra($moon);
            $vedha = $this->vedha($context);

            $rows[] = [
                'sr' => $index + 1,
                'date' => $date,
                'time' => $time,
                'minutes' => $minutes,
                'moon_nakshatra' => $nakshatra['name'],
                'moon_pada' => $nakshatra['pada'],
                'strength' => $strength,
                'signal' => $this->rowSignal($strength),
                'planet_house' => $this->houseOf($moon, $context['cusps']),
                'star_lord_house' => $this->houseOf($context['sidereal']($lords['star']), $context['cusps']),
                'sub_lord_house' => $this->houseOf($context['sidereal']($lords['sub']), $context['cusps']),
                'planet_signification' => ['planet' => 'Moon', 'houses' => $moonHouses],
                'star_signification' => ['planet' => $lords['star'], 'houses' => $starHouses],
                'sub_signification' => ['planet' => $lords['sub'], 'houses' => $subHouses],
                'lagna_sub_lord' => ['planet' => $lagnaSub, 'houses' => $this->signification($lagnaSub, $context)],
                'vedha' => $vedha,
            ];
        }

        return $rows;
    }

    /**
     * @return array{jd: float, cusps: array<int, float>, sidereal: callable(string): float}
     */
    private function context(float $jd, float $latitude, float $longitude): array
    {
        $offset = (float) config('kp.offset');
        $ayanamsa = $this->astronomy->ayanamsa($jd) + $offset;
        $tropical = $this->placidus($jd, $latitude, $longitude);
        $cusps = [];

        for ($house = 1; $house <= 12; $house++) {
            $cusps[$house] = $this->astronomy->n360($tropical[$house] - $ayanamsa);
        }

        $cache = [];

        return [
            'jd' => $jd,
            'cusps' => $cusps,
            'sidereal' => function (string $body) use ($jd, $offset, &$cache): float {
                if (! array_key_exists($body, $cache)) {
                    $cache[$body] = $this->astronomy->n360($this->astronomy->siderealLongitude($body, $jd) - $offset);
                }

                return $cache[$body];
            },
        ];
    }

    /**
     * @return array<int, float>
     */
    private function placidus(float $jd, float $latitude, float $longitude): array
    {
        $obliquity = $this->obliquity($jd);
        $ramc = $this->astronomy->n360($this->gmst($jd) + $longitude);
        $mc = $this->astronomy->n360(rad2deg(atan2(
            $this->sinD($ramc),
            $this->cosD($ramc) * $this->cosD($obliquity)
        )));
        $asc = $this->astronomy->n360(rad2deg(atan2(
            $this->cosD($ramc),
            -($this->sinD($ramc) * $this->cosD($obliquity) + tan(deg2rad($latitude)) * $this->sinD($obliquity))
        )));

        $cusps = [];
        $cusps[10] = $mc;
        $cusps[1] = $asc;
        $cusps[4] = $this->astronomy->n360($mc + 180);
        $cusps[7] = $this->astronomy->n360($asc + 180);
        $cusps[11] = $this->placidusCusp($ramc, $obliquity, $latitude, 30, '11');
        $cusps[12] = $this->placidusCusp($ramc, $obliquity, $latitude, 60, '12');
        $cusps[2] = $this->placidusCusp($ramc, $obliquity, $latitude, 120, '2');
        $cusps[3] = $this->placidusCusp($ramc, $obliquity, $latitude, 150, '3');
        $cusps[5] = $this->astronomy->n360($cusps[11] + 180);
        $cusps[6] = $this->astronomy->n360($cusps[12] + 180);
        $cusps[8] = $this->astronomy->n360($cusps[2] + 180);
        $cusps[9] = $this->astronomy->n360($cusps[3] + 180);

        return $cusps;
    }

    private function placidusCusp(float $ramc, float $obliquity, float $latitude, float $offset, string $kind): float
    {
        $ra = $this->astronomy->n360($ramc + $offset);

        for ($step = 0; $step < 50; $step++) {
            $longitude = $this->longitudeFromRightAscension($ra, $obliquity);
            $declination = $this->declination($longitude, $obliquity);
            $ad = rad2deg(asin(max(-1, min(1, tan(deg2rad($latitude)) * tan(deg2rad($declination))))));
            $dsa = 90 + $ad;
            $nsa = 90 - $ad;
            $next = match ($kind) {
                '11' => $ramc + $dsa / 3,
                '12' => $ramc + 2 * $dsa / 3,
                '2' => $ramc + 180 - 2 * $nsa / 3,
                default => $ramc + 180 - $nsa / 3,
            };
            $next = $this->astronomy->n360($next);

            if (abs(fmod($next - $ra + 540, 360) - 180) < 1e-9) {
                $ra = $next;
                break;
            }

            $ra = $next;
        }

        return $this->longitudeFromRightAscension($ra, $obliquity);
    }

    /**
     * @return array{star: string, sub: string}
     */
    private function starSub(float $longitude): array
    {
        $width = 360 / 27;
        $nakshatra = (int) floor($longitude / $width);
        $within = $longitude - $nakshatra * $width;
        $star = self::VIMSHOTTARI[$nakshatra % 9][0];
        $position = $within / $width * 120;
        $elapsed = 0.0;
        $sub = $star;

        for ($index = 0; $index < 9; $index++) {
            $period = self::VIMSHOTTARI[($nakshatra % 9 + $index) % 9];
            $elapsed += $period[1];
            if ($position < $elapsed) {
                $sub = $period[0];
                break;
            }
        }

        return ['star' => $star, 'sub' => $sub];
    }

    private function subSub(float $longitude): string
    {
        $width = 360 / 27;
        $nakshatra = (int) floor($longitude / $width);
        $within = $longitude - $nakshatra * $width;
        $position = $within / $width * 120;
        $elapsed = 0.0;
        $sub = self::VIMSHOTTARI[$nakshatra % 9][0];
        $subStart = 0.0;
        $subLength = 0.0;

        for ($index = 0; $index < 9; $index++) {
            $period = self::VIMSHOTTARI[($nakshatra % 9 + $index) % 9];
            if ($position < $elapsed + $period[1]) {
                $sub = $period[0];
                $subStart = $elapsed;
                $subLength = $period[1];
                break;
            }
            $elapsed += $period[1];
        }

        $inner = $subLength == 0.0 ? 0.0 : ($position - $subStart) / $subLength * 120;
        $innerElapsed = 0.0;
        $subSub = $sub;
        $startIndex = 0;

        foreach (self::VIMSHOTTARI as $index => $period) {
            if ($period[0] === $sub) {
                $startIndex = $index;
                break;
            }
        }

        for ($index = 0; $index < 9; $index++) {
            $period = self::VIMSHOTTARI[($startIndex + $index) % 9];
            $innerElapsed += $period[1];
            if ($inner < $innerElapsed) {
                $subSub = $period[0];
                break;
            }
        }

        return $subSub;
    }

    /**
     * @param  array<int, float>  $cusps
     */
    private function houseOf(float $longitude, array $cusps): int
    {
        for ($house = 1; $house <= 12; $house++) {
            $span = $this->astronomy->n360($cusps[$house % 12 + 1] - $cusps[$house]);
            $position = $this->astronomy->n360($longitude - $cusps[$house]);
            if ($position < $span) {
                return $house;
            }
        }

        return 1;
    }

    /**
     * @param  array<int, float>  $cusps
     * @return list<int>
     */
    private function owned(string $planet, array $cusps): array
    {
        $houses = [];

        for ($house = 1; $house <= 12; $house++) {
            if (self::LORDS[$this->astronomy->signIndex($cusps[$house])] === $planet && ! in_array($house, $houses, true)) {
                $houses[] = $house;
            }
        }

        return $houses;
    }

    /**
     * @param  array{jd: float, cusps: array<int, float>, sidereal: callable(string): float}  $context
     * @return list<int>
     */
    private function signification(string $planet, array $context): array
    {
        $houses = [$this->houseOf($context['sidereal']($planet), $context['cusps'])];

        foreach ($this->owned($planet, $context['cusps']) as $house) {
            $this->addHouse($houses, $house);
        }

        if ($planet === 'Rahu' || $planet === 'Ketu') {
            $signLord = self::LORDS[$this->astronomy->signIndex($context['sidereal']($planet))];
            $this->addHouse($houses, $this->houseOf($context['sidereal']($signLord), $context['cusps']));
            foreach ($this->owned($signLord, $context['cusps']) as $house) {
                $this->addHouse($houses, $house);
            }

            foreach (['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'] as $body) {
                if ($this->houseOf($context['sidereal']($body), $context['cusps']) === $this->houseOf($context['sidereal']($planet), $context['cusps'])) {
                    $this->addHouse($houses, $this->houseOf($context['sidereal']($body), $context['cusps']));
                    foreach ($this->owned($body, $context['cusps']) as $house) {
                        $this->addHouse($houses, $house);
                    }
                }
            }
        }

        return $houses;
    }

    /**
     * @param  list<int>  $houses
     */
    private function addHouse(array &$houses, int $house): void
    {
        if (! in_array($house, $houses, true)) {
            $houses[] = $house;
        }
    }

    /**
     * @param  list<list<int>>  $lists
     * @param  list<int>  $goodHouses
     * @param  list<int>  $badHouses
     */
    private function strength(array $lists, array $goodHouses, array $badHouses): float
    {
        $good = 0;
        $bad = 0;

        foreach ($lists as $index => $houses) {
            $weight = $index + 1;
            foreach ($houses as $house) {
                if (in_array($house, $goodHouses, true)) {
                    $good += $weight;
                } elseif (in_array($house, $badHouses, true)) {
                    $bad += $weight;
                }
            }
        }

        $score = ($good + $bad) === 0 ? 50.0 : $good / ($good + $bad) * 100;

        return round(max(0, min(100, $score)), 2);
    }

    /**
     * @param  array{jd: float, cusps: array<int, float>, sidereal: callable(string): float}  $context
     * @return array{adjustment: int, signal: string, items: list<array<string, mixed>>}
     */
    private function vedha(array $context): array
    {
        $moonKey = $this->nakshatra28($context['sidereal']('Moon'));
        $lagnaKey = $this->nakshatra28($context['cusps'][1]);
        $moonHits = [];
        $lagnaHits = [];

        foreach (['Sun', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Rahu', 'Ketu'] as $body) {
            $longitude = $context['sidereal']($body);
            $planetKey = $this->nakshatra28($longitude);
            $cell = self::SBC_RING[$planetKey];
            $item = [
                'planet' => $body,
                'nakshatra' => $planetKey === 'A' ? 'Abhijit' : Astronomy::NAKSHATRAS[(int) $planetKey],
                'degree_in_sign' => round(fmod($longitude, 30), 2),
            ];

            if ((string) $planetKey !== (string) $moonKey && isset($this->sbcLines[$moonKey][$cell[0].','.$cell[1]])) {
                $moonHits[] = $item;
            }

            if ((string) $planetKey !== (string) $lagnaKey && isset($this->sbcLines[$lagnaKey][$cell[0].','.$cell[1]])) {
                $lagnaHits[] = $item;
            }
        }

        $malefics = ['Saturn', 'Mars', 'Rahu', 'Ketu', 'Sun'];
        $benefics = ['Jupiter', 'Venus'];
        $mercurySign = $this->astronomy->signIndex($context['sidereal']('Mercury'));
        $mercuryMalefic = false;

        foreach ($malefics as $malefic) {
            if ($this->astronomy->signIndex($context['sidereal']($malefic)) === $mercurySign) {
                $mercuryMalefic = true;
                break;
            }
        }

        $adjustment = 0;
        $items = [];

        foreach ($moonHits as $hit) {
            $weight = $this->vedhaWeight($hit['planet'], 3, $context, $malefics, $benefics, $mercuryMalefic);
            $adjustment += $weight;
            $items[] = [...$hit, 'target' => 'moon', 'weight' => $weight];
        }

        foreach ($lagnaHits as $hit) {
            $weight = $this->vedhaWeight($hit['planet'], 1, $context, $malefics, $benefics, $mercuryMalefic);
            if ($weight === 0) {
                continue;
            }
            $adjustment += $weight;
            $items[] = [...$hit, 'target' => 'lagna', 'weight' => $weight];
        }

        if ($items === []) {
            return ['adjustment' => 0, 'signal' => 'sideways', 'items' => []];
        }

        $adjustment = max(-9, min(6, $adjustment));

        return [
            'adjustment' => $adjustment,
            'signal' => $adjustment > 0 ? 'bullish' : ($adjustment < 0 ? 'bearish' : 'sideways'),
            'items' => $items,
        ];
    }

    /**
     * Compute Sarvatobhadra Nakshatra & Charan Vedha hits on Moon at the given Julian day.
     *
     * @return list<array{
     *     planet: string,
     *     degree_in_sign: float,
     *     nakshatra: string,
     *     pada: int,
     *     moon_nakshatra: string,
     *     moon_pada: int,
     *     same_nakshatra: bool,
     *     line_vedha: bool,
     *     charan_vedha: bool,
     *     signal: string
     * }>
     */
    public function sarvatobhadraMoonVedha(float $jd): array
    {
        $moonLon = $this->astronomy->siderealLongitude('Moon', $jd);
        $moonKey = $this->nakshatra28($moonLon);
        $moonNak = $this->astronomy->nakshatra($moonLon);
        $hits = [];

        foreach (Astronomy::BODIES as $body) {
            if ($body === 'Moon') {
                continue;
            }

            $lon = $this->astronomy->siderealLongitude($body, $jd);
            $planetKey = $this->nakshatra28($lon);
            $cell = self::SBC_RING[$planetKey];
            $planetNak = $this->astronomy->nakshatra($lon);
            $sameNak = $planetNak['index'] === $moonNak['index'];
            $lineVedha = isset($this->sbcLines[$moonKey][$cell[0].','.$cell[1]]);

            if (! $sameNak && ! $lineVedha) {
                continue;
            }

            $signal = in_array($body, ['Jupiter', 'Venus'], true)
                ? 'bullish'
                : (in_array($body, ['Saturn', 'Mars', 'Rahu', 'Ketu', 'Sun'], true) ? 'bearish' : 'sideways');

            $hits[] = [
                'planet' => $body,
                'degree_in_sign' => round(fmod($lon, 30.0), 2),
                'nakshatra' => $planetNak['name'],
                'pada' => $planetNak['pada'],
                'moon_nakshatra' => $moonNak['name'],
                'moon_pada' => $moonNak['pada'],
                'same_nakshatra' => $sameNak,
                'line_vedha' => $lineVedha,
                'charan_vedha' => $planetNak['pada'] === $moonNak['pada'],
                'signal' => $signal,
            ];
        }

        return $hits;
    }

    /**
     * @param  array{jd: float, cusps: array<int, float>, sidereal: callable(string): float}  $context
     * @param  list<string>  $malefics
     * @param  list<string>  $benefics
     */
    private function vedhaWeight(string $body, int $base, array $context, array $malefics, array $benefics, bool $mercuryMalefic): int
    {
        $weight = in_array($body, $benefics, true)
            ? -$base
            : (in_array($body, $malefics, true) ? $base : ($body === 'Mercury' ? ($mercuryMalefic ? $base : -$base) : 0));

        $combustLimits = ['Mercury' => 13, 'Venus' => 9, 'Mars' => 17, 'Jupiter' => 11, 'Saturn' => 15];
        $combust = isset($combustLimits[$body])
            && abs($this->astronomy->w180($context['sidereal']($body) - $context['sidereal']('Sun'))) < $combustLimits[$body];
        $retrograde = in_array($body, ['Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn'], true)
            && $this->astronomy->w180($this->astronomy->siderealLongitude($body, $context['jd'] + 1) - $context['sidereal']($body)) < 0;

        if ($combust || $retrograde) {
            $weight = -$weight;
        }

        return $weight;
    }

    /**
     * @param  array{jd: float, cusps: array<int, float>, sidereal: callable(string): float}  $context
     * @return array<string, mixed>
     */
    private function planetRow(string $body, array $context): array
    {
        $longitude = $context['sidereal']($body);
        $lords = $this->starSub($longitude);
        $nakshatra = $this->astronomy->nakshatra($longitude);

        return [
            'name' => $body,
            'longitude' => round($longitude, 6),
            'sign' => Astronomy::SIGNS[$this->astronomy->signIndex($longitude)],
            'sign_index' => $this->astronomy->signIndex($longitude),
            'degree_in_sign' => round(fmod($longitude, 30), 2),
            'retrograde' => $this->astronomy->isRetrograde($body, $context['jd']),
            'rashi_lord' => self::LORDS[$this->astronomy->signIndex($longitude)],
            'nakshatra' => $nakshatra['name'],
            'pada' => $nakshatra['pada'],
            'star_lord' => $lords['star'],
            'nakshatra_lord' => $lords['star'],
            'sub_lord' => $lords['sub'],
            'sub_sub_lord' => $this->subSub($longitude),
            'house' => $this->houseOf($longitude, $context['cusps']),
            'signification' => $this->signification($body, $context),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function averageStrength(array $rows): float
    {
        $sum = 0.0;

        foreach ($rows as $row) {
            $sum += $row['strength'];
        }

        return round($sum / count($rows), 2);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{from: string, to: string, signal: string, average_strength: int}>
     */
    private function windows(array $rows): array
    {
        $windows = [];
        $current = null;

        foreach ($rows as $row) {
            $signal = $row['strength'] >= 66 ? 'bullish' : ($row['strength'] <= 33 ? 'bearish' : 'sideways');
            if ($current !== null && $current['signal'] === $signal) {
                $current['end'] = $row['minutes'] + 15;
                $current['sum'] += $row['strength'];
                $current['count']++;
            } else {
                if ($current !== null) {
                    $windows[] = $this->windowPayload($current);
                }
                $current = [
                    'signal' => $signal,
                    'start' => $row['minutes'],
                    'end' => $row['minutes'] + 15,
                    'sum' => $row['strength'],
                    'count' => 1,
                ];
            }
        }

        if ($current !== null) {
            $windows[] = $this->windowPayload($current);
        }

        return $windows;
    }

    /**
     * @param  array{signal: string, start: int, end: int, sum: float, count: int}  $window
     * @return array{from: string, to: string, signal: string, average_strength: int}
     */
    private function windowPayload(array $window): array
    {
        return [
            'from' => sprintf('%02d:%02d', intdiv($window['start'], 60), $window['start'] % 60),
            'to' => sprintf('%02d:%02d', intdiv($window['end'], 60), $window['end'] % 60),
            'signal' => $window['signal'],
            'average_strength' => (int) round($window['sum'] / $window['count']),
        ];
    }

    private function nowIndex(string $date, ?string $time): ?int
    {
        $now = CarbonImmutable::now(config('kp.timezone'));

        if ($date !== $now->toDateString()) {
            return null;
        }

        if ($time !== null) {
            [$hour, $minute] = $this->timeParts($time);
            $minutes = $hour * 60 + $minute;
        } else {
            $minutes = $now->hour * 60 + $now->minute;
        }

        $start = (int) config('kp.slot_start_minutes');
        $step = (int) config('kp.slot_step_minutes');
        $end = $start + ((int) config('kp.slot_count') - 1) * $step;

        if ($minutes < $start || $minutes > $end) {
            return null;
        }

        return intdiv($minutes - $start, $step);
    }

    private function rowSignal(float $strength): string
    {
        if ($strength > 50) {
            return 'bullish';
        }

        if ($strength < 50) {
            return 'bearish';
        }

        return 'sideways';
    }

    private function marketClosed(string $date): bool
    {
        $weekday = CarbonImmutable::parse($date, config('kp.timezone'))->dayOfWeek;

        return $weekday === 0 || $weekday === 6;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function dateParts(string $date): array
    {
        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return [$year, $month, $day];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function timeParts(string $time): array
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return [$hour, $minute];
    }

    private function gmst(float $jd): float
    {
        $t = ($jd - 2451545) / 36525;

        return $this->astronomy->n360(280.46061837 + 360.98564736629 * ($jd - 2451545) + 0.000387933 * $t * $t);
    }

    private function obliquity(float $jd): float
    {
        $t = ($jd - 2451545) / 36525;

        return 23.4392911 - 0.0130042 * $t;
    }

    private function longitudeFromRightAscension(float $ra, float $obliquity): float
    {
        return $this->astronomy->n360(rad2deg(atan2($this->sinD($ra), $this->cosD($ra) * $this->cosD($obliquity))));
    }

    private function declination(float $longitude, float $obliquity): float
    {
        return rad2deg(asin($this->sinD($obliquity) * $this->sinD($longitude)));
    }

    private function nakshatra28(float $longitude): int|string
    {
        if ($longitude >= 276 + 40 / 60 && $longitude < 280 + 53 / 60 + 20 / 3600) {
            return 'A';
        }

        return (int) floor($longitude / (360 / 27));
    }

    /**
     * @return array<string, int>
     */
    private function sarvatobhadraLines(int $row, int $column): array
    {
        $directions = [[1, 1], [1, -1], [-1, 1], [-1, -1]];
        $straight = [];

        if ($row === 1 || $row === 9) {
            $straight = [[1, 0], [-1, 0]];
        }

        if ($column === 1 || $column === 9) {
            $straight = [[0, 1], [0, -1]];
        }

        $set = [];

        foreach (array_merge($directions, $straight) as $direction) {
            $nextRow = $row + $direction[0];
            $nextColumn = $column + $direction[1];
            while ($nextRow >= 1 && $nextRow <= 9 && $nextColumn >= 1 && $nextColumn <= 9) {
                $set[$nextRow.','.$nextColumn] = 1;
                $nextRow += $direction[0];
                $nextColumn += $direction[1];
            }
        }

        return $set;
    }

    private function sinD(float $degrees): float
    {
        return sin(deg2rad($degrees));
    }

    private function cosD(float $degrees): float
    {
        return cos(deg2rad($degrees));
    }
}
