<?php

namespace App\Services\Kp;

use Carbon\CarbonImmutable;

class Astronomy
{
    public const BODIES = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Rahu', 'Ketu'];

    public const SIGNS = [
        'Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo',
        'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces',
    ];

    public const NAKSHATRAS = [
        'Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra', 'Punarvasu', 'Pushya', 'Ashlesha',
        'Magha', 'Purva Phalguni', 'Uttara Phalguni', 'Hasta', 'Chitra', 'Swati', 'Vishakha', 'Anuradha',
        'Jyeshtha', 'Moola', 'Purvashadha', 'Uttarashadha', 'Shravana', 'Dhanishta', 'Shatabhisha',
        'Purva Bhadrapad', 'Uttara Bhadrapad', 'Revati',
    ];

    /**
     * @var list<string>
     */
    public const NAKSHATRA_NATURES = [
        'K', 'U', 'M', 'D', 'R', 'T', 'C', 'K', 'T',
        'U', 'U', 'D', 'K', 'R', 'C', 'M', 'R', 'T',
        'T', 'U', 'D', 'C', 'C', 'C', 'U', 'D', 'R',
    ];

    /**
     * @var array<string, string>
     */
    public const NATURE_NAMES = [
        'K' => 'Kshipra',
        'U' => 'Ugra',
        'M' => 'Mishra',
        'D' => 'Dhruva',
        'R' => 'Mridu',
        'T' => 'Tikshna',
        'C' => 'Chara',
    ];

    /**
     * @var array<string, int>
     */
    public const NATURE_WEIGHTS = [
        'K' => 12,
        'R' => 6,
        'D' => 4,
        'M' => 0,
        'C' => 0,
        'U' => -10,
        'T' => -12,
    ];

    /**
     * @var list<string>
     */
    public const TITHIS = [
        'Pratipada', 'Dwitiya', 'Tritiya', 'Chaturthi', 'Panchami', 'Shashthi', 'Saptami',
        'Ashtami', 'Navami', 'Dashami', 'Ekadashi', 'Dwadashi', 'Trayodashi', 'Chaturdashi',
    ];

    /**
     * @var list<string>
     */
    public const SIGN_LORDS = [
        'Mars', 'Venus', 'Mercury', 'Moon', 'Sun', 'Mercury',
        'Venus', 'Mars', 'Jupiter', 'Saturn', 'Saturn', 'Jupiter',
    ];

    /**
     * @var list<string>
     */
    public const NAKSHATRA_LORDS = [
        'Ketu', 'Venus', 'Sun', 'Moon', 'Mars', 'Rahu', 'Jupiter', 'Saturn', 'Mercury',
    ];

    /**
     * @var list<string>
     */
    public const OUTER_BODIES = ['Uranus', 'Neptune', 'Pluto'];

    /**
     * @var list<string>
     */
    public const PAAP_BODIES = ['Sun', 'Mars', 'Saturn', 'Rahu', 'Ketu'];

    /**
     * @var list<string>
     */
    public const SHUBH_BODIES = ['Jupiter', 'Venus', 'Mercury'];

    /**
     * @var list<array{0: int, 1: int}>
     */
    public const GANDMOOL_PADAS = [
        [26, 3], [26, 4], [0, 1], [0, 2],
        [8, 3], [8, 4], [9, 1], [9, 2],
        [17, 3], [17, 4], [18, 1], [18, 2],
    ];

    /**
     * Human-readable astrological meanings for each house (1-12).
     *
     * @var array<int, string>
     */
    public const HOUSE_LABELS = [
        1 => 'Self / Wealth Negation',
        2 => 'Wealth / Money',
        3 => 'Courage / Effort',
        4 => 'Happiness / Property',
        5 => 'Children / Speculation',
        6 => 'Disease / Debt',
        7 => 'Business / Partnership',
        8 => 'Sudden Loss / Obstacles',
        9 => 'Fortune / Luck',
        10 => 'Career / Growth',
        11 => 'Profit / Gains',
        12 => 'Expenses / Losses',
    ];

    /**
     * @var list<array{angle: int, name: string, kind: string}>
     */
    public const ASPECTS = [
        ['angle' => 0, 'name' => 'Conjunction', 'kind' => 'c'],
        ['angle' => 60, 'name' => 'Sextile', 'kind' => 's'],
        ['angle' => 90, 'name' => 'Square', 'kind' => 'h'],
        ['angle' => 120, 'name' => 'Trine', 'kind' => 's'],
        ['angle' => 180, 'name' => 'Opposition', 'kind' => 'h'],
    ];

    /**
     * @var list<array{0: int, 1: int, 2: int, 3: int, 4: int}>
     */
    private const MOON = [
        [0, 0, 1, 0, 6288774], [2, 0, -1, 0, 1274027], [2, 0, 0, 0, 658314], [0, 0, 2, 0, 213618], [0, 1, 0, 0, -185116], [0, 0, 0, 2, -114332],
        [2, 0, -2, 0, 58793], [2, -1, -1, 0, 57066], [2, 0, 1, 0, 53322], [2, -1, 0, 0, 45758], [0, 1, -1, 0, -40923], [1, 0, 0, 0, -34720],
        [0, 1, 1, 0, -30383], [2, 0, 0, -2, 15327], [0, 0, 1, 2, -12528], [0, 0, 1, -2, 10980], [4, 0, -1, 0, 10675], [0, 0, 3, 0, 10034],
        [4, 0, -2, 0, 8548], [2, 1, -1, 0, -7888], [2, 1, 0, 0, -6766], [1, 0, -1, 0, -5163], [1, 1, 0, 0, 4987], [2, -1, 1, 0, 4036],
        [2, 0, 2, 0, 3994], [4, 0, 0, 0, 3861], [2, 0, -3, 0, 3665], [0, 1, -2, 0, -2689], [2, 0, -1, 2, -2602], [2, -1, -2, 0, 2390],
        [1, 0, 1, 0, -2348], [2, -2, 0, 0, 2236], [0, 1, 2, 0, -2120], [0, 2, 0, 0, -2069], [2, -2, -1, 0, 2048], [2, 0, 1, -2, -1773],
        [2, 0, 0, 2, -1595], [4, -1, -1, 0, 1215], [0, 0, 2, 2, -1110], [3, 0, -1, 0, -892], [2, 1, 1, 0, -810], [4, -1, -2, 0, 759],
        [0, 2, -1, 0, -713], [2, 2, -1, 0, -700], [2, 1, -2, 0, 691], [2, -1, 0, -2, 596], [4, 0, 1, 0, 549], [0, 0, 4, 0, 537],
        [4, -1, 0, 0, 520], [1, 0, -2, 0, -487], [2, 1, 0, -2, -399], [0, 0, 2, -2, -381], [1, 1, 1, 0, 351], [3, 0, -2, 0, -340],
        [4, 0, -3, 0, 330], [2, -1, 2, 0, 327], [0, 2, 1, 0, -323], [1, 1, -1, 0, 299], [2, 0, 3, 0, 294],
    ];

    /**
     * @var array<string, list<float>>
     */
    private const ELEMENTS = [
        'Mercury' => [0.38709927, 0.00000037, 0.20563593, 0.00001906, 7.00497902, -0.00594749, 252.25032350, 149472.67411175, 77.45779628, 0.16047689, 48.33076593, -0.12534081],
        'Venus' => [0.72333566, 0.00000390, 0.00677672, -0.00004107, 3.39467605, -0.00078890, 181.97909950, 58517.81538729, 131.60246718, 0.00268329, 76.67984255, -0.27769418],
        'Earth' => [1.00000261, 0.00000562, 0.01671123, -0.00004392, -0.00001531, -0.01294668, 100.46457166, 35999.37244981, 102.93768193, 0.32327364, 0.0, 0.0],
        'Mars' => [1.52371034, 0.00001847, 0.09339410, 0.00007882, 1.84969142, -0.00813131, -4.55343205, 19140.30268499, -23.94362959, 0.44441088, 49.55953891, -0.29257343],
        'Jupiter' => [5.20288700, -0.00011607, 0.04838624, -0.00013253, 1.30439695, -0.00183714, 34.39644051, 3034.74612775, 14.72847983, 0.21252668, 100.47390909, 0.20469106],
        'Saturn' => [9.53667594, -0.00125060, 0.05386179, -0.00050991, 2.48599187, 0.00193609, 49.95424423, 1222.49362201, 92.59887831, -0.41897216, 113.66242448, -0.28867794],
        'Uranus' => [19.18916464, -0.00196176, 0.04725744, -0.00004397, 0.77263783, -0.00242939, 313.23810451, 428.48202785, 170.95427630, 0.40805281, 74.01692503, 0.04240589],
        'Neptune' => [30.06992276, 0.00026291, 0.00859048, 0.00005105, 1.77004347, 0.00035372, -55.12002969, 218.45945325, 44.96476227, -0.32241464, 131.78422574, -0.00508664],
        'Pluto' => [39.48211675, -0.00031596, 0.24882730, 0.00005170, 17.14001206, 0.00004818, 238.92903833, 145.20780515, 224.06891629, -0.04062942, 110.30393684, -0.01183482],
    ];

    public function n360(float $degrees): float
    {
        $value = fmod($degrees, 360.0);

        return $value < 0 ? $value + 360.0 : $value;
    }

    public function w180(float $degrees): float
    {
        return $this->n360($degrees + 180.0) - 180.0;
    }

    /**
     * Convert a local city date and time to a Julian day.
     *
     * The clock time is interpreted in the city timezone, converted to UTC, and then
     * turned into a Julian day. The IST offset is not subtracted again.
     */
    public function julianDay(string $date, string $time, string $timezone): float
    {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        [$hour, $minute] = array_map('intval', explode(':', $time));

        $utc = CarbonImmutable::create($year, $month, $day, 0, 0, 0, $timezone)
            ->addHours($hour)
            ->addMinutes($minute)
            ->utc();

        return ($utc->getTimestamp() / 86400) + 2440587.5;
    }

    public function ayanamsa(float $jd): float
    {
        $t = ($jd - 2451545) / 36525;

        return 23.85306 + 1.3969713 * $t;
    }

    public function siderealLongitude(string $body, float $jd): float
    {
        return $this->n360($this->tropicalLongitude($body, $jd) - $this->ayanamsa($jd));
    }

    public function tropicalLongitude(string $body, float $jd): float
    {
        return match ($body) {
            'Sun' => $this->sunLongitude($jd),
            'Moon' => $this->moonLongitude($jd),
            'Rahu' => $this->nodeLongitude($jd),
            'Ketu' => $this->n360($this->nodeLongitude($jd) + 180.0),
            default => $this->planetLongitude($body, $jd),
        };
    }

    public function isRetrograde(string $body, float $jd): bool
    {
        if ($body === 'Sun' || $body === 'Moon') {
            return false;
        }

        if ($body === 'Rahu' || $body === 'Ketu') {
            return true;
        }

        return $this->speed($body, $jd) < 0;
    }

    public function signIndex(float $longitude): int
    {
        return (int) floor($longitude / 30);
    }

    /**
     * @return array{index: int, pada: int, name: string, nature: string, nature_name: string}
     */
    public function nakshatra(float $longitude): array
    {
        $width = 360 / 27;
        $index = (int) floor($longitude / $width);
        $nature = self::NAKSHATRA_NATURES[$index];

        return [
            'index' => $index,
            'pada' => (int) floor(($longitude - $index * $width) / ($width / 4)) + 1,
            'name' => self::NAKSHATRAS[$index],
            'nature' => $nature,
            'nature_name' => self::NATURE_NAMES[$nature],
        ];
    }

    /**
     * @return array{number: int, shukla: bool, paksha: string, name: string, elongation: float}
     */
    public function tithiOf(float $jd): array
    {
        $elongation = $this->n360($this->siderealLongitude('Moon', $jd) - $this->siderealLongitude('Sun', $jd));
        $number = (int) floor($elongation / 12) + 1;
        $shukla = $number <= 15;
        $index = $shukla ? $number : $number - 15;
        $name = $index === 15 ? ($shukla ? 'Purnima' : 'Amavasya') : self::TITHIS[$index - 1];

        return [
            'number' => $number,
            'shukla' => $shukla,
            'paksha' => $shukla ? 'Shukla' : 'Krishna',
            'name' => $name,
            'elongation' => $elongation,
        ];
    }

    public function speed(string $body, float $jd): float
    {
        if ($body === 'Rahu' || $body === 'Ketu') {
            return -0.0529;
        }

        return $this->w180($this->tropicalLongitude($body, $jd + 0.25) - $this->tropicalLongitude($body, $jd - 0.25)) * 2;
    }

    /**
     * Detect new and full moons with eclipse classification inside [jdStart, jdEnd].
     *
     * @return list<array{jd: float, kind: string, eclipse: string|null, node_distance: float}>
     */
    public function moonPhases(float $jdStart, float $jdEnd): array
    {
        $phases = [];
        $step = 0.5;
        $newMoon = fn (float $jd): float => $this->w180($this->siderealLongitude('Moon', $jd) - $this->siderealLongitude('Sun', $jd));
        $fullMoon = fn (float $jd): float => $this->w180($this->siderealLongitude('Moon', $jd) - $this->siderealLongitude('Sun', $jd) - 180.0);

        for ($jd = $jdStart; $jd < $jdEnd; $jd += $step) {
            foreach ([[$newMoon, 'new'], [$fullMoon, 'full']] as [$fn, $kind]) {
                $a = $fn($jd);
                $b = $fn($jd + $step);

                if ($a < 0 && $b >= 0 && abs($a) < 90 && abs($b) < 90) {
                    $crossing = $this->bisect($fn, $jd, $jd + $step);
                    $sun = $this->tropicalLongitude('Sun', $crossing);
                    $node = $this->nodeLongitude($crossing);
                    $distance = min(abs($this->w180($sun - $node)), abs($this->w180($sun - $node - 180.0)));

                    $eclipse = null;
                    if ($kind === 'new' && $distance < 15.4) {
                        $eclipse = 'solar';
                    } elseif ($kind === 'full' && $distance < 10.5) {
                        $eclipse = 'lunar';
                    } elseif ($kind === 'full' && $distance < 13.2) {
                        $eclipse = 'penumbral';
                    }

                    $phases[] = [
                        'jd' => $crossing,
                        'kind' => $kind,
                        'eclipse' => $eclipse,
                        'node_distance' => $distance,
                    ];
                }
            }
        }

        usort($phases, fn (array $a, array $b): int => $a['jd'] <=> $b['jd']);

        return $phases;
    }

    /**
     * Detect retrograde/direct planet stations inside [jdStart, jdEnd].
     *
     * @return list<array{jd: float, body: string, to: string}>
     */
    public function stations(float $jdStart, float $jdEnd): array
    {
        $stations = [];

        foreach (['Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn'] as $body) {
            $fn = fn (float $jd): float => $this->speed($body, $jd);

            for ($jd = $jdStart; $jd < $jdEnd; $jd += 1.0) {
                $a = $fn($jd);
                $b = $fn($jd + 1.0);

                if (($a < 0) !== ($b < 0)) {
                    $stations[] = [
                        'jd' => $this->bisect($fn, $jd, $jd + 1.0),
                        'body' => $body,
                        'to' => $b < 0 ? 'retro' : 'direct',
                    ];
                }
            }
        }

        usort($stations, fn (array $a, array $b): int => $a['jd'] <=> $b['jd']);

        return $stations;
    }

    public function d9SignIndex(float $longitude): int
    {
        return (int) floor($longitude / (30.0 / 9.0)) % 12;
    }

    /**
     * @param  array{index: int, pada: int, name?: string, nature?: string, nature_name?: string}  $nakshatra
     */
    public function isGandmool(array $nakshatra): bool
    {
        foreach (self::GANDMOOL_PADAS as [$nakIndex, $pada]) {
            if ($nakshatra['index'] === $nakIndex && $nakshatra['pada'] === $pada) {
                return true;
            }
        }

        return false;
    }

    /**
     * Convert stored house numbers (1-12) to readable text labels.
     *
     * @param  list<int>  $houses
     * @return list<string>
     */
    public static function formatHouses(array $houses): array
    {
        return array_values(array_map(
            fn (int $house): string => self::HOUSE_LABELS[$house] ?? (string) $house,
            $houses,
        ));
    }

    /**
     * Machine keys for each house (1-12) to support frontend/backend localization.
     *
     * @var array<int, string>
     */
    public const HOUSE_KEYS = [
        1 => 'self_wealth_negation',
        2 => 'wealth_money',
        3 => 'courage_effort',
        4 => 'happiness_property',
        5 => 'children_speculation',
        6 => 'disease_debt',
        7 => 'business_partnership',
        8 => 'sudden_loss_obstacles',
        9 => 'fortune_luck',
        10 => 'career_growth',
        11 => 'profit_gains',
        12 => 'expenses_losses',
    ];

    /**
     * Return all 12 house options pairing integer storage values, translation keys, and English labels.
     *
     * @return list<array{value: int, key: string, label: string}>
     */
    public static function houseOptions(): array
    {
        $options = [];

        foreach (self::HOUSE_LABELS as $value => $label) {
            $options[] = [
                'value' => $value,
                'key' => self::HOUSE_KEYS[$value],
                'label' => $label,
            ];
        }

        return $options;
    }

    /**
     * Find exact Moon aspects occurring within [jdStart, jdEnd].
     *
     * @param  list<string>  $bodies
     * @return list<array{jd: float, body: string, aspect: array{angle: int, name: string, kind: string}}>
     */
    public function moonAspectsInDay(float $jdStart, float $jdEnd, array $bodies = ['Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Rahu']): array
    {
        $aspects = [];

        foreach ($bodies as $body) {
            foreach (self::ASPECTS as $aspect) {
                foreach ([1, -1] as $sign) {
                    if (($aspect['angle'] === 0 || $aspect['angle'] === 180) && $sign === -1) {
                        continue;
                    }

                    $fn = fn (float $jd): float => $this->w180(
                        $this->siderealLongitude('Moon', $jd) - $this->siderealLongitude($body, $jd) - $sign * $aspect['angle'],
                    );
                    $a = $fn($jdStart);
                    $b = $fn($jdEnd);

                    if ($a < 0 && $b >= 0 && abs($a) < 30 && abs($b) < 30) {
                        $aspects[] = [
                            'jd' => $this->bisect($fn, $jdStart, $jdEnd),
                            'body' => $body,
                            'aspect' => $aspect,
                        ];
                    }
                }
            }
        }

        usort($aspects, fn (array $a, array $b): int => $a['jd'] <=> $b['jd']);

        return $aspects;
    }

    public function dateTimeFromJulianDay(float $jd, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp((int) round(($jd - 2440587.5) * 86400), $timezone);
    }

    /**
     * Bisect a sign-changing scalar function over [a, b].
     *
     * @param  callable(float): float  $fn
     */
    public function bisect(callable $fn, float $a, float $b): float
    {
        $fa = $fn($a);

        for ($i = 0; $i < 40; $i++) {
            $mid = ($a + $b) / 2;
            $fm = $fn($mid);

            if (($fa < 0) === ($fm < 0)) {
                $a = $mid;
                $fa = $fm;
            } else {
                $b = $mid;
            }
        }

        return ($a + $b) / 2;
    }

    /**
     * Bisect a discrete state transition over [a, b].
     *
     * @param  callable(float): mixed  $stateFn
     */
    public function bisectTransition(callable $stateFn, float $a, float $b): float
    {
        $initial = $stateFn($a);

        for ($i = 0; $i < 40; $i++) {
            $mid = ($a + $b) / 2;

            if ($stateFn($mid) === $initial) {
                $a = $mid;
            } else {
                $b = $mid;
            }
        }

        return ($a + $b) / 2;
    }

    /**
     * Detect Vishti (Bhadra) Karana between 09:15 and 15:45 in the given timezone.
     *
     * @return array{from: string, to: string, residence: string, signal: string}|null
     */
    public function bhadraWindow(string $date, string $timezone, int $moonSignIndex): ?array
    {
        $from = null;
        $to = null;

        for ($minutes = 555; $minutes <= 945; $minutes += 15) {
            $slotTime = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            $jd = $this->julianDay($date, $slotTime, $timezone);
            $elongation = $this->n360($this->siderealLongitude('Moon', $jd) - $this->siderealLongitude('Sun', $jd));
            $karana = (int) floor($elongation / 6.0);

            if ($karana >= 7 && $karana <= 56 && $karana % 7 === 0) {
                if ($from === null) {
                    $from = $slotTime;
                }
                $endMinutes = $minutes + 15;
                $to = sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60);
            }
        }

        if ($from === null || $to === null) {
            return null;
        }

        $residence = in_array($moonSignIndex, [3, 4, 10, 11], true)
            ? 'earth'
            : (in_array($moonSignIndex, [0, 1, 2, 7], true) ? 'heaven' : 'netherworld');

        $signal = $residence === 'earth' ? 'bearish' : ($residence === 'heaven' ? 'bullish' : 'sideways');

        return [
            'from' => $from,
            'to' => $to,
            'residence' => $residence,
            'signal' => $signal,
        ];
    }

    private function sunLongitude(float $jd): float
    {
        $t = ($jd - 2451545) / 36525;
        $l0 = 280.46646 + 36000.76983 * $t + 0.0003032 * $t * $t;
        $m = 357.52911 + 35999.05029 * $t - 0.0001537 * $t * $t;
        $c = (1.914602 - 0.004817 * $t - 0.000014 * $t * $t) * $this->sinD($m)
            + (0.019993 - 0.000101 * $t) * $this->sinD(2 * $m)
            + 0.000289 * $this->sinD(3 * $m);

        return $this->n360($l0 + $c - 0.00569);
    }

    private function moonLongitude(float $jd): float
    {
        $t = ($jd - 2451545) / 36525;
        $t2 = $t * $t;
        $lp = 218.3164477 + 481267.88123421 * $t - 0.0015786 * $t2;
        $d = 297.8501921 + 445267.1114034 * $t - 0.0018819 * $t2;
        $m = 357.5291092 + 35999.0502909 * $t - 0.0001536 * $t2;
        $mp = 134.9633964 + 477198.8675055 * $t + 0.0087414 * $t2;
        $f = 93.2720950 + 483202.0175233 * $t - 0.0036539 * $t2;
        $e = 1 - 0.002516 * $t - 0.0000074 * $t2;
        $a1 = 119.75 + 131.849 * $t;
        $a2 = 53.09 + 479264.290 * $t;
        $sum = 0.0;

        foreach (self::MOON as $term) {
            $arg = $term[0] * $d + $term[1] * $m + $term[2] * $mp + $term[3] * $f;
            $factor = $term[1] === 0 ? 1.0 : (abs($term[1]) === 1 ? $e : $e * $e);
            $sum += $term[4] * $factor * $this->sinD($arg);
        }

        $sum += 3958 * $this->sinD($a1) + 1962 * $this->sinD($lp - $f) + 318 * $this->sinD($a2);

        return $this->n360($lp + $sum / 1e6);
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function heliocentric(string $name, float $jd): array
    {
        $p = self::ELEMENTS[$name];
        $t = ($jd - 2451545) / 36525;
        $a = $p[0] + $p[1] * $t;
        $e = $p[2] + $p[3] * $t;
        $i = $p[4] + $p[5] * $t;
        $l = $p[6] + $p[7] * $t;
        $peri = $p[8] + $p[9] * $t;
        $node = $p[10] + $p[11] * $t;
        $w = $peri - $node;
        $m = $this->w180($l - $peri);
        $anomaly = deg2rad($m) + $e * sin(deg2rad($m));

        for ($step = 0; $step < 12; $step++) {
            $anomaly = $anomaly + (deg2rad($m) + $e * sin($anomaly) - $anomaly) / (1 - $e * cos($anomaly));
        }

        $xp = $a * (cos($anomaly) - $e);
        $yp = $a * sqrt(1 - $e * $e) * sin($anomaly);
        $cw = $this->cosD($w);
        $sw = $this->sinD($w);
        $cn = $this->cosD($node);
        $sn = $this->sinD($node);
        $ci = $this->cosD($i);
        $si = $this->sinD($i);

        return [
            ($cw * $cn - $sw * $sn * $ci) * $xp + (-$sw * $cn - $cw * $sn * $ci) * $yp,
            ($cw * $sn + $sw * $cn * $ci) * $xp + (-$sw * $sn + $cw * $cn * $ci) * $yp,
            ($sw * $si) * $xp + ($cw * $si) * $yp,
        ];
    }

    private function planetLongitude(string $name, float $jd): float
    {
        $t = ($jd - 2451545) / 36525;
        $earth = $this->heliocentric('Earth', $jd);
        $sample = $jd;
        $distance = 0.0;

        for ($step = 0; $step < 3; $step++) {
            $planet = $this->heliocentric($name, $sample);
            $x = $planet[0] - $earth[0];
            $y = $planet[1] - $earth[1];
            $z = $planet[2] - $earth[2];
            $distance = sqrt($x * $x + $y * $y + $z * $z);
            $sample = $jd - $distance * 0.0057755183;
        }

        $planet = $this->heliocentric($name, $sample);
        $longitude = rad2deg(atan2($planet[1] - $earth[1], $planet[0] - $earth[0]));

        return $this->n360($longitude + 1.3969713 * $t);
    }

    private function nodeLongitude(float $jd): float
    {
        $t = ($jd - 2451545) / 36525;

        return $this->n360(125.0445479 - 1934.1362891 * $t + 0.0020754 * $t * $t);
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
