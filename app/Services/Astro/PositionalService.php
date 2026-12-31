<?php

namespace App\Services\Astro;

use App\Services\Kp\Astronomy;

class PositionalService
{
    /**
     * @var list<string>
     */
    private const TRANSITING_PLANETS = ['Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn'];

    /**
     * @var list<array{0: string, 1: string}>
     */
    private const SLOW_PAIRS = [
        ['Saturn', 'Jupiter'],
        ['Saturn', 'Rahu'],
        ['Jupiter', 'Rahu'],
        ['Saturn', 'Ketu'],
        ['Jupiter', 'Ketu'],
    ];

    /**
     * @var list<string>
     */
    private const BULLISH_NAK_LORDS = ['Jupiter', 'Venus', 'Mercury', 'Moon'];

    /**
     * @var list<string>
     */
    private const BEARISH_NAK_LORDS = ['Saturn', 'Mars', 'Rahu', 'Ketu'];

    /**
     * @var list<int>
     */
    private const BANKNIFTY_RULE_INDICES = [0, 2, 7, 8, 9, 11];

    public function __construct(private Astronomy $astronomy) {}

    /**
     * Evaluate the 15 Positional rules and NIFTY / BANKNIFTY / Moon Nakshatra verdicts at 09:15 local time.
     *
     * @param  array{id: int, name: string, state: string|null, country: string|null, latitude: float, longitude: float, timezone: string}  $place
     * @param  array<string, mixed>|null  $snapshot
     * @return array<string, mixed>
     */
    public function build(string $date, array $place, string $resolvedTime = '09:15', ?array $snapshot = null): array
    {
        $timezone = $place['timezone'];
        $jd = $snapshot['jd'] ?? $this->astronomy->julianDay($date, '09:15', $timezone);

        $longitudes = $snapshot['longitudes'] ?? null;
        $signs = $snapshot['signs'] ?? null;
        if ($longitudes === null || $signs === null) {
            $longitudes = [];
            $signs = [];
            foreach (Astronomy::BODIES as $body) {
                $longitudes[$body] = $this->astronomy->siderealLongitude($body, $jd);
                $signs[$body] = $this->astronomy->signIndex($longitudes[$body]);
            }
        }

        $elong = fn (string $body): float => abs($this->astronomy->w180($longitudes[$body] - $longitudes['Sun']));
        $mercRetro = $this->astronomy->w180($this->astronomy->siderealLongitude('Mercury', $jd + 1.0) - $longitudes['Mercury']) < 0;

        $retroList = [];
        foreach (self::TRANSITING_PLANETS as $body) {
            if ($this->astronomy->w180($this->astronomy->siderealLongitude($body, $jd + 1.0) - $longitudes[$body]) < 0) {
                $retroList[] = $body;
            }
        }

        $kartariPlanets = [];
        foreach (Astronomy::BODIES as $body) {
            $prevSign = ($signs[$body] + 11) % 12;
            $nextSign = ($signs[$body] + 1) % 12;
            $hasBefore = false;
            $hasAfter = false;

            foreach (Astronomy::PAAP_BODIES as $paap) {
                if ($signs[$paap] === $prevSign) {
                    $hasBefore = true;
                }
                if ($signs[$paap] === $nextSign) {
                    $hasAfter = true;
                }
            }

            if ($hasBefore && $hasAfter) {
                $kartariPlanets[] = $body;
            }
        }

        $signIngresses = [];
        foreach (Astronomy::BODIES as $body) {
            $beforeSign = $this->astronomy->signIndex($this->astronomy->siderealLongitude($body, $jd - 0.4));
            $afterSign = $this->astronomy->signIndex($this->astronomy->siderealLongitude($body, $jd + 0.6));
            if ($beforeSign !== $afterSign) {
                $signIngresses[] = $body;
            }
        }

        $stellium = [];
        $jupiterInStellium = false;
        for ($sign = 0; $sign < 12; $sign++) {
            $group = [];
            foreach (Astronomy::BODIES as $body) {
                if ($signs[$body] === $sign) {
                    $group[] = $body;
                }
            }

            if (count($group) >= 3) {
                if (in_array('Jupiter', $group, true)) {
                    $jupiterInStellium = true;
                }
                $stellium[] = [
                    'sign' => Astronomy::SIGNS[$sign],
                    'sign_index' => $sign,
                    'planets' => $group,
                ];
            }
        }

        $slowConjunctions = [];
        foreach (self::SLOW_PAIRS as [$a, $b]) {
            if ($signs[$a] === $signs[$b]) {
                $slowConjunctions[] = $a.' + '.$b;
            }
        }

        $jupiterD9 = $this->astronomy->d9SignIndex($longitudes['Jupiter']);
        $marsKetuWithJupiter = $signs['Jupiter'] === $signs['Mars'] && $signs['Mars'] === $signs['Ketu'];

        $rules = [
            $this->rule(1, 'mercury_retrograde_or_combust', 'Mercury Retrograde or Combust', $mercRetro || $elong('Mercury') < 13.0, sprintf('Mercury %.2f°', fmod($longitudes['Mercury'], 30.0)), 'sideways', 'Mercury retrograde or combust makes decisions reverse; avoid chasing big directional moves.', 'IT / Media, BANKNIFTY'),
            $this->rule(2, 'mercury_combust', 'Mercury Combust', $elong('Mercury') < 13.0, sprintf('%.2f° from Sun', $elong('Mercury')), 'sideways', 'Mercury combust brings noisy news flow and sideways range.', 'IT / Media'),
            $this->rule(3, 'jupiter_combust', 'Jupiter Combust', $elong('Jupiter') < 11.0, sprintf('%.2f° from Sun', $elong('Jupiter')), 'bearish', 'Jupiter combust weakens banking and financials.', 'Bank / Finance, BANKNIFTY'),
            $this->rule(4, 'mars_ketu_same_sign', 'Mars and Ketu in Same Sign', $signs['Mars'] === $signs['Ketu'], Astronomy::SIGNS[$signs['Mars']], $marsKetuWithJupiter ? 'sideways' : 'bearish', 'Mars-Ketu conjunction brings sharp volatility or sudden drops.', 'Metal / Defence'),
            $this->rule(5, 'mars_saturn_2_12', 'Mars and Saturn in 2/12 Position', ($signs['Saturn'] - $signs['Mars'] + 12) % 12 === 11 || ($signs['Mars'] - $signs['Saturn'] + 12) % 12 === 11, sprintf('Mars %s · Saturn %s', Astronomy::SIGNS[$signs['Mars']], Astronomy::SIGNS[$signs['Saturn']]), 'bearish', 'Mars-Saturn 2/12 alignment indicates pressure and expense yoga.', 'Metal, Oil / Infra'),
            $this->rule(6, 'mars_saturn_conjunction', 'Mars and Saturn Conjunction', $signs['Mars'] === $signs['Saturn'], Astronomy::SIGNS[$signs['Mars']], 'bearish', 'Mars-Saturn conjunction causes sharp tug and bearish pressure.', 'Metal, Oil / Infra'),
            $this->rule(7, 'mars_saturn_opposition', 'Mars and Saturn Opposition (180°)', abs(abs($this->astronomy->w180($longitudes['Mars'] - $longitudes['Saturn'])) - 180.0) <= 6.0, sprintf('%.2f°', abs($this->astronomy->w180($longitudes['Mars'] - $longitudes['Saturn']))), 'bearish', 'Mars-Saturn opposition brings conflict and heavy market swings.', 'Metal, Oil / Infra'),
            $this->rule(8, 'slow_planets_conjunction', 'Slow Planets Conjunction', $slowConjunctions !== [], implode(' · ', $slowConjunctions), 'sideways', 'Slow-planet conjunction favors prolonged consolidation.', 'Bank, Oil / Infra'),
            $this->rule(9, 'jupiter_own_d9', 'Jupiter in Own D-9 Sign', $jupiterD9 === 8 || $jupiterD9 === 11, Astronomy::SIGNS[$jupiterD9], 'bullish', 'Jupiter strong in own Navamsha supports Banking and Finance.', 'Bank / Finance, BANKNIFTY'),
            $this->rule(10, 'jupiter_debilitated', 'Jupiter Debilitated', $signs['Jupiter'] === 9, sprintf('%s %.2f°', Astronomy::SIGNS[$signs['Jupiter']], fmod($longitudes['Jupiter'], 30.0)), 'bearish', 'Debilitated Jupiter weakens Banking sentiment.', 'Bank / Finance'),
            $this->rule(11, 'malefic_kartari', 'Planet in Malefic Kartari', $kartariPlanets !== [], implode(', ', $kartariPlanets), 'bearish', 'Hemmed planets cause bearish pressure in their respective sectors.', 'Affected planet sector'),
            $this->rule(12, 'mercury_sun_venus_conjunction', 'Mercury, Sun, and Venus in Same Sign', $signs['Mercury'] === $signs['Sun'] && $signs['Venus'] === $signs['Sun'], Astronomy::SIGNS[$signs['Sun']], 'bullish', 'Cluster of Mercury-Sun-Venus consolidates briefly before bullish breakout.', 'IT, Auto, NIFTY'),
            $this->rule(13, 'multiple_retrograde_planets', 'More than 2 Planets Retrograde', count($retroList) > 2, implode(', ', $retroList), 'bearish', 'Multiple retrograde planets bring mean-reversion and bearish drag.', 'All sectors'),
            $this->rule(14, 'planetary_sign_ingress', 'Planetary Sign Ingress', $signIngresses !== [], implode(', ', $signIngresses), 'sideways', 'Sign ingress often triggers a directional shift.', 'Changing planet sector'),
            $this->rule(15, 'stellium', 'Stellium (3+ Planets in Same Sign)', $stellium !== [], implode(' · ', array_map(fn (array $s): string => $s['sign'].': '.implode(', ', $s['planets']), $stellium)), $jupiterInStellium ? 'bullish' : 'sideways', 'Three or more planets in one sign drive large movement in that sign sector.', 'Stellium sign sector'),
        ];

        $rule1Active = $rules[0]['active'];
        $activeRulesCount = 0;
        $niftyBull = 0;
        $niftyBear = 0;
        $niftySide = 0;

        foreach ($rules as $index => &$rule) {
            $counted = $rule['active'] && ! ($index === 1 && $rule1Active);
            $rule['counted'] = $counted;
            if (! $counted) {
                continue;
            }

            $activeRulesCount++;
            if ($rule['signal'] === 'bullish') {
                $niftyBull++;
            } elseif ($rule['signal'] === 'bearish') {
                $niftyBear++;
            } else {
                $niftySide++;
            }
        }
        unset($rule);

        $moonNak = $this->astronomy->nakshatra($longitudes['Moon']);
        $nakLord = Astronomy::NAKSHATRA_LORDS[$moonNak['index'] % 9];
        $moonDailySignal = in_array($nakLord, self::BULLISH_NAK_LORDS, true)
            ? 'bullish'
            : (in_array($nakLord, self::BEARISH_NAK_LORDS, true) ? 'bearish' : 'sideways');

        if ($moonDailySignal === 'bullish') {
            $niftyBull++;
        } elseif ($moonDailySignal === 'bearish') {
            $niftyBear++;
        } else {
            $niftySide++;
        }

        $bankBull = 0;
        $bankBear = 0;
        $bankSide = 0;
        foreach (self::BANKNIFTY_RULE_INDICES as $idx) {
            if (! $rules[$idx]['active']) {
                continue;
            }
            if ($rules[$idx]['signal'] === 'bullish') {
                $bankBull++;
            } elseif ($rules[$idx]['signal'] === 'bearish') {
                $bankBear++;
            } else {
                $bankSide++;
            }
        }

        if ($moonDailySignal === 'bullish') {
            $bankBull++;
        } elseif ($moonDailySignal === 'bearish') {
            $bankBear++;
        } else {
            $bankSide++;
        }

        return [
            'date' => $date,
            'time' => $resolvedTime,
            'city_id' => $place['id'],
            'city' => $place['name'],
            'timezone' => $timezone,
            'active_rules_count' => $activeRulesCount,
            'total_rules' => count($rules),
            'nifty' => [
                'signal' => $this->majoritySignal($niftyBull, $niftyBear),
                'bullish_count' => $niftyBull,
                'bearish_count' => $niftyBear,
                'sideways_count' => $niftySide,
            ],
            'banknifty' => [
                'signal' => $this->majoritySignal($bankBull, $bankBear),
                'bullish_count' => $bankBull,
                'bearish_count' => $bankBear,
                'sideways_count' => $bankSide,
            ],
            'moon_nakshatra' => [
                'name' => $moonNak['name'],
                'pada' => $moonNak['pada'],
                'lord' => $nakLord,
                'daily_signal' => $moonDailySignal,
            ],
            'stelliums' => $stellium,
            'retrograde_planets' => $retroList,
            'sign_ingresses' => $signIngresses,
            'malefic_kartari_planets' => $kartariPlanets,
            'slow_planet_conjunctions' => $slowConjunctions,
            'rules' => $rules,
        ];
    }

    /**
     * @return array{number: int, key: string, name: string, active: bool, value: string|null, signal: string, description: string, sectors: string}
     */
    private function rule(int $number, string $key, string $name, bool $active, string $value, string $signal, string $description, string $sectors): array
    {
        return [
            'number' => $number,
            'key' => $key,
            'name' => $name,
            'active' => $active,
            'value' => $value !== '' ? $value : null,
            'signal' => $signal,
            'description' => $description,
            'sectors' => $sectors,
        ];
    }

    private function majoritySignal(int $bullish, int $bearish): string
    {
        if ($bullish > $bearish) {
            return 'bullish';
        }

        if ($bearish > $bullish) {
            return 'bearish';
        }

        return 'sideways';
    }
}
