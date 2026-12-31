<?php

namespace App\Services\Astro;

use App\Services\Kp\Astronomy;

class DailyAstroSummaryService
{
    /**
     * @var list<string>
     */
    private const BENEFICS = ['Jupiter', 'Venus'];

    /**
     * @var list<string>
     */
    private const MALEFICS = ['Saturn', 'Mars', 'Rahu', 'Ketu'];

    public function __construct(private Astronomy $astronomy) {}

    /**
     * Compute the daily planetary and lunar summary matching the UI verdict heuristics.
     *
     * @return array{
     *     score: int,
     *     signal: string,
     *     tithi: array{number: int, name: string, paksha: string, shukla: bool},
     *     nakshatra: array{index: int, pada: int, name: string, nature: string, nature_name: string},
     *     reasons: list<array{weight: float|int, type: string, text: string}>,
     *     flags: list<string>,
     *     moon_aspects: list<array{time: string, body: string, angle: int, aspect: string, weight: int}>,
     *     planet_aspects: list<array{a: string, b: string, angle: int, aspect: string, orb: float, weight: float}>
     * }
     */
    public function analyzeDay(string $date, string $timezone): array
    {
        $jdStart = $this->astronomy->julianDay($date, '00:00', $timezone);
        $jdEnd = $jdStart + 1.0;
        $jdNoon = $jdStart + 0.5;

        $moon = $this->astronomy->siderealLongitude('Moon', $jdNoon);
        $tithi = $this->astronomy->tithiOf($jdNoon);
        $nakshatra = $this->astronomy->nakshatra($moon);

        $positions = [];
        foreach (Astronomy::BODIES as $body) {
            $positions[$body] = [
                'longitude' => $this->astronomy->siderealLongitude($body, $jdNoon),
                'retrograde' => $this->astronomy->isRetrograde($body, $jdNoon),
            ];
        }

        $raw = 0.0;
        $reasons = [];
        $flags = [];

        if ($tithi['number'] === 15 || $tithi['number'] === 30) {
            $flags[] = $tithi['number'] === 15 ? 'Full Moon: turning point' : 'New Moon: turning point';
            $reasons[] = [
                'weight' => 0,
                'type' => 'tithi',
                'text' => sprintf('%s (%s Paksha): trend may change', $tithi['name'], $tithi['paksha']),
            ];
        } else {
            $pakshaWeight = $tithi['shukla'] ? 10 : -10;
            $raw += $pakshaWeight;
            $reasons[] = [
                'weight' => $pakshaWeight,
                'type' => 'tithi',
                'text' => sprintf(
                    '%s Paksha, %s: %s',
                    $tithi['paksha'],
                    $tithi['name'],
                    $tithi['shukla'] ? 'Waxing Moon (bullish bias)' : 'Waning Moon (bearish bias)',
                ),
            ];
        }

        $nakshatraWeight = Astronomy::NATURE_WEIGHTS[$nakshatra['nature']];
        $raw += $nakshatraWeight;
        $reasons[] = [
            'weight' => $nakshatraWeight,
            'type' => 'nakshatra',
            'text' => sprintf('Moon Nakshatra %s (%s)', $nakshatra['name'], $nakshatra['nature_name']),
        ];

        if ($nakshatra['nature'] === 'C') {
            $flags[] = 'Chara Nakshatra: volatility';
        }

        $moonAspects = [];
        foreach ($this->astronomy->moonAspectsInDay($jdStart, $jdEnd) as $event) {
            $weight = $this->moonWeight($event['body'], $event['aspect']['kind']);
            if ($weight !== 0) {
                $raw += $weight;
                $reasons[] = [
                    'weight' => $weight,
                    'type' => 'moon_aspect',
                    'text' => sprintf('Moon-%s %s', $event['body'], $event['aspect']['name']),
                ];
            }

            $moonAspects[] = [
                'time' => $this->astronomy->dateTimeFromJulianDay($event['jd'], $timezone)->format('H:i'),
                'body' => $event['body'],
                'angle' => $event['aspect']['angle'],
                'aspect' => $event['aspect']['name'],
                'weight' => $weight,
            ];
        }

        $planetAspects = [];
        $names = ['Sun', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Rahu'];
        $count = count($names);

        for ($i = 0; $i < $count; $i++) {
            for ($k = $i + 1; $k < $count; $k++) {
                $a = $names[$i];
                $b = $names[$k];

                if ($a === 'Sun' && ($b === 'Mercury' || $b === 'Venus')) {
                    continue;
                }

                $separation = abs($this->astronomy->w180($positions[$a]['longitude'] - $positions[$b]['longitude']));

                foreach (Astronomy::ASPECTS as $aspect) {
                    if (($a === 'Rahu' || $a === 'Ketu' || $b === 'Rahu' || $b === 'Ketu') && $aspect['kind'] === 's') {
                        continue;
                    }

                    $orb = abs($separation - $aspect['angle']);
                    if ($orb > 3.0) {
                        continue;
                    }

                    $weight = $this->pairWeight($a, $b, $aspect['kind']);
                    $scaled = round($weight * (1 - $orb / 3) * 10) / 10;

                    $planetAspects[] = [
                        'a' => $a,
                        'b' => $b,
                        'angle' => $aspect['angle'],
                        'aspect' => $aspect['name'],
                        'orb' => round($orb, 1),
                        'weight' => $scaled,
                    ];

                    if ($scaled != 0.0) {
                        $raw += $scaled;
                        $reasons[] = [
                            'weight' => $scaled,
                            'type' => 'planet_aspect',
                            'text' => sprintf('%s-%s %s (orb %.1f°)', $a, $b, $aspect['name'], $orb),
                        ];
                    }
                }
            }
        }

        if ($positions['Mercury']['retrograde']) {
            $flags[] = 'Mercury retrograde: volatility/confusion';
        }

        foreach ($this->astronomy->moonPhases($jdStart - 4.0, $jdStart + 5.0) as $phase) {
            if (abs($phase['jd'] - $jdNoon) <= 3.0 && $phase['eclipse'] !== null && $phase['eclipse'] !== 'penumbral') {
                $raw -= 8;
                $label = $phase['eclipse'] === 'solar' ? 'Solar' : 'Lunar';
                $flags[] = $label.' eclipse near (±3 days)';
                $reasons[] = [
                    'weight' => -8,
                    'type' => 'eclipse',
                    'text' => 'Around '.strtolower($label).' eclipse time',
                ];
            }
        }

        foreach ($this->astronomy->stations($jdStart - 3.0, $jdStart + 4.0) as $station) {
            if (abs($station['jd'] - $jdNoon) <= 1.5) {
                $flags[] = sprintf(
                    '%s %s: reversal window',
                    $station['body'],
                    $station['to'] === 'retro' ? 'turns retrograde' : 'turns direct',
                );
            }
        }

        usort($reasons, fn (array $a, array $b): int => abs($b['weight']) <=> abs($a['weight']));

        $score = max(-100, min(100, (int) round($raw * 2.5)));
        $signal = $score >= 20 ? 'bullish' : ($score <= -20 ? 'bearish' : 'sideways');

        return [
            'score' => $score,
            'signal' => $signal,
            'tithi' => [
                'number' => $tithi['number'],
                'name' => $tithi['name'],
                'paksha' => $tithi['paksha'],
                'shukla' => $tithi['shukla'],
            ],
            'nakshatra' => $nakshatra,
            'reasons' => $reasons,
            'flags' => $flags,
            'moon_aspects' => $moonAspects,
            'planet_aspects' => $planetAspects,
        ];
    }

    private function moonWeight(string $body, string $kind): int
    {
        if (in_array($body, self::BENEFICS, true)) {
            return $kind === 'h' ? -2 : ($kind === 'c' ? 12 : 9);
        }

        if (in_array($body, self::MALEFICS, true)) {
            return $kind === 's' ? 3 : ($kind === 'c' ? -6 : -5);
        }

        return 0;
    }

    private function pairWeight(string $a, string $b, string $kind): int
    {
        $ba = in_array($a, self::BENEFICS, true);
        $bb = in_array($b, self::BENEFICS, true);
        $ma = in_array($a, self::MALEFICS, true);
        $mb = in_array($b, self::MALEFICS, true);

        if ($ba && $bb) {
            return $kind === 'h' ? -1 : 5;
        }

        if (($ba || $bb) && ! $ma && ! $mb) {
            return $kind === 'h' ? -1 : 3;
        }

        if ($ma && $mb) {
            return $kind === 's' ? -1 : -5;
        }

        if (($ba && $mb) || ($bb && $ma)) {
            return $kind === 'c' ? -2 : ($kind === 'h' ? -3 : 1);
        }

        if ($ma || $mb) {
            return $kind === 's' ? 0 : -3;
        }

        return 0;
    }
}
