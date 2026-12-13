<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Shared music material generator for fixed and random dictation questions.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\local;


/**
 * Generates rhythm, melody, chord progression and polyphony material.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class composition {
    /** Twelfths per whole note (the smallest supported subdivision is a triplet sixteenth). */
    private const TWELFTHS = [
        'w' => 48,
        'h' => 24,
        'h.' => 36,
        'q' => 12,
        'q.' => 18,
        'e' => 6,
        'e.' => 9,
        's' => 3,
        'q*2/3' => 8,
        'e*2/3' => 4,
        's*2/3' => 2,
    ];

    /** @var int|null Optional deterministic random seed. */
    private static $seed = null;

    /**
     * Sets a deterministic seed for tests.
     *
     * @param int|null $seed
     */
    public static function set_seed(?int $seed): void {
        self::$seed = $seed;
        if ($seed !== null) {
            mt_srand($seed);
        }
    }

    /**
     * Returns a random integer, using the test seed when one is set.
     *
     * @param int $min
     * @param int $max
     * @return int
     */
    private static function rand_int(int $min, int $max): int {
        if ($max <= $min) {
            return $min;
        }
        return mt_rand($min, $max);
    }

    /**
     * Picks a random element.
     *
     * @param array $items
     * @return mixed
     */
    private static function pick(array $items) {
        $items = array_values($items);
        return $items[self::rand_int(0, count($items) - 1)];
    }

    /**
     * Resolves a preset and overrides into generator options.
     *
     * @param string $type
     * @param string $preset
     * @param array $overrides
     * @return array
     */
    public static function resolve_options(string $type, string $preset, array $overrides = []): array {
        $preset = in_array($preset, ['beginner', 'intermediate', 'advanced', 'custom'], true) ?
                $preset : 'intermediate';
        $options = self::preset_options($type, $preset);

        if ($preset === 'custom') {
            foreach ($overrides as $key => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $options[$key] = $value;
            }
            if (!empty($overrides['density'])) {
                $options['durations'] = self::density_durations($overrides['density']);
            }
            if (!empty($overrides['rests'])) {
                $options['restprobability'] = self::rest_probability($overrides['rests']);
            }
            if (!empty($overrides['voices'])) {
                $options['voices'] = max(2, min(4, (int) $overrides['voices']));
            }
            if (isset($overrides['inversions']) && $overrides['inversions'] !== '') {
                $options['inversions'] = (bool) (int) $overrides['inversions'];
            }
            if (isset($overrides['sevenths']) && $overrides['sevenths'] !== '') {
                $options['sevenths'] = (bool) (int) $overrides['sevenths'];
            }
        }

        if (!empty($overrides['keymode'])) {
            $options['keymode'] = $overrides['keymode'];
        }
        if (!empty($overrides['alloweddurations'])) {
            $options['alloweddurations'] = $overrides['alloweddurations'];
        }

        return $options;
    }

    /**
     * Builds options from submitted edit form data.
     *
     * @param array $data
     * @param string $type
     * @return array
     */
    public static function options_from_form(array $data, string $type): array {
        $overrides = [
            'keymode' => $data['musictheory_compositionkeymode'] ?? '',
            'rests' => $data['musictheory_compositionrests'] ?? '',
            'density' => $data['musictheory_compositiondensity'] ?? '',
            'contour' => $data['musictheory_compositioncontour'] ?? '',
            'voices' => $data['musictheory_compositionvoices'] ?? 0,
            'cadence' => $data['musictheory_compositioncadence'] ?? '',
            'inversions' => $data['musictheory_compositioninversions'] ?? '',
            'sevenths' => $data['musictheory_compositionsevenths'] ?? '',
            'alloweddurations' => $data['musictheory_alloweddurations'] ?? '',
        ];
        return self::resolve_options(
            $type,
            (string) ($data['musictheory_compositionpreset'] ?? ''),
            $overrides
        );
    }

    /**
     * Builds options from a question definition.
     *
     * @param object $question
     * @param string $type
     * @return array
     */
    public static function options_from_question($question, string $type): array {
        $overrides = [
            'keymode' => $question->musictheory_compositionkeymode ?? '',
            'rests' => $question->musictheory_compositionrests ?? '',
            'density' => $question->musictheory_compositiondensity ?? '',
            'contour' => $question->musictheory_compositioncontour ?? '',
            'voices' => $question->musictheory_compositionvoices ?? 0,
            'cadence' => $question->musictheory_compositioncadence ?? '',
            'inversions' => $question->musictheory_compositioninversions ?? '',
            'sevenths' => $question->musictheory_compositionsevenths ?? '',
            'alloweddurations' => $question->musictheory_alloweddurations ?? '',
        ];
        return self::resolve_options(
            $type,
            (string) ($question->musictheory_compositionpreset ?? ''),
            $overrides
        );
    }

    /**
     * Returns the preset defaults for a generator type.
     *
     * @param string $type
     * @param string $preset
     * @return array
     */
    private static function preset_options(string $type, string $preset): array {
        $presets = [
            'rhythm' => [
                'beginner' => [
                    'durations' => ['w', 'h', 'q'],
                    'restprobability' => 0.0,
                    'contour' => 'random',
                    'cadence' => 'tonic',
                ],
                'intermediate' => [
                    'durations' => ['w', 'h', 'h.', 'q', 'q.', 'e'],
                    'restprobability' => 0.08,
                    'contour' => 'random',
                    'cadence' => 'tonic',
                ],
                'advanced' => [
                    'durations' => array_keys(self::TWELFTHS),
                    'restprobability' => 0.16,
                    'contour' => 'random',
                    'cadence' => 'tonic',
                ],
            ],
            'melody' => [
                'beginner' => [
                    'durations' => ['h', 'q'],
                    'restprobability' => 0.0,
                    'maxleap' => 1,
                    'contour' => 'arch',
                    'cadence' => 'tonic',
                ],
                'intermediate' => [
                    'durations' => ['h', 'q', 'q.', 'e'],
                    'restprobability' => 0.06,
                    'maxleap' => 2,
                    'contour' => 'wave',
                    'cadence' => 'tonic',
                ],
                'advanced' => [
                    'durations' => ['h', 'h.', 'q', 'q.', 'e', 'e.', 's', 'q*2/3', 'e*2/3'],
                    'restprobability' => 0.12,
                    'maxleap' => 4,
                    'contour' => 'random',
                    'cadence' => 'tonic',
                ],
            ],
            'chordprogression' => [
                'beginner' => [
                    'durations' => ['w'],
                    'restprobability' => 0.0,
                    'inversions' => false,
                    'sevenths' => false,
                    'cadence' => 'tonic',
                ],
                'intermediate' => [
                    'durations' => ['w'],
                    'restprobability' => 0.04,
                    'inversions' => true,
                    'sevenths' => false,
                    'cadence' => 'tonic',
                ],
                'advanced' => [
                    'durations' => ['w'],
                    'restprobability' => 0.08,
                    'inversions' => true,
                    'sevenths' => true,
                    'cadence' => 'tonic',
                ],
            ],
            'polyphony' => [
                'beginner' => [
                    'durations' => ['h', 'q'],
                    'restprobability' => 0.0,
                    'maxleap' => 1,
                    'voices' => 2,
                    'contour' => 'arch',
                    'cadence' => 'tonic',
                ],
                'intermediate' => [
                    'durations' => ['h', 'q', 'e'],
                    'restprobability' => 0.05,
                    'maxleap' => 2,
                    'voices' => 3,
                    'contour' => 'wave',
                    'cadence' => 'tonic',
                ],
                'advanced' => [
                    'durations' => ['h', 'q', 'q.', 'e', 'e.', 's'],
                    'restprobability' => 0.1,
                    'maxleap' => 3,
                    'voices' => 4,
                    'contour' => 'random',
                    'cadence' => 'tonic',
                ],
            ],
        ];

        $defaults = [
            'durations' => array_keys(self::TWELFTHS),
            'restprobability' => 0.0,
            'maxleap' => 2,
            'contour' => 'random',
            'cadence' => 'tonic',
            'voices' => 2,
            'inversions' => false,
            'sevenths' => false,
        ];

        if ($preset === 'custom') {
            return $defaults;
        }
        if (!isset($presets[$type][$preset])) {
            return $defaults;
        }
        return array_merge($defaults, $presets[$type][$preset]);
    }

    /**
     * Maps a density choice to a duration set.
     *
     * @param string $density
     * @return string[]
     */
    private static function density_durations(string $density): array {
        switch ($density) {
            case 'sparse':
                return ['w', 'h', 'q'];
            case 'dense':
                return ['q', 'q.', 'e', 'e.', 's'];
            default:
                return ['h', 'q', 'q.', 'e'];
        }
    }

    /**
     * Maps a rests choice to a rest probability.
     *
     * @param string $rests
     * @return float
     */
    private static function rest_probability(string $rests): float {
        switch ($rests) {
            case 'many':
                return 0.25;
            case 'some':
                return 0.1;
            default:
                return 0.0;
        }
    }

    /**
     * Normalises duration tokens.
     *
     * @param mixed $value
     * @return string[]
     */
    private static function normalize_durations($value): array {
        $all = array_keys(self::TWELFTHS);
        if (is_array($value)) {
            $tokens = $value;
        } else {
            $value = trim((string) $value);
            $tokens = $value === '' ? $all : explode(',', $value);
        }
        $tokens = array_map(static function ($token) {
            return trim((string) $token);
        }, $tokens);
        $tokens = array_values(array_intersect($all, $tokens));
        return empty($tokens) ? $all : $tokens;
    }

    /**
     * Returns the duration tokens that may be used for generation.
     *
     * @param array $options
     * @return string[]
     */
    private static function allowed_tokens(array $options): array {
        $tokens = self::normalize_durations($options['durations'] ?? '');
        if (!empty($options['alloweddurations'])) {
            $tokens = array_values(array_intersect($tokens, self::normalize_durations($options['alloweddurations'])));
        }
        return empty($tokens) ? self::normalize_durations('') : $tokens;
    }

    /**
     * Returns the greatest common divisor.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    private static function gcd(int $a, int $b): int {
        while ($b !== 0) {
            $temp = $b;
            $b = $a % $b;
            $a = $temp;
        }
        return max(1, $a);
    }

    /**
     * Returns the twelfths in a measure.
     *
     * @param string $timesig
     * @return int
     */
    private static function measure_twelfths(string $timesig): int {
        $parts = explode('/', $timesig);
        if (count($parts) !== 2) {
            return 48;
        }
        $numerator = max(1, (int) $parts[0]);
        $denominator = max(1, (int) $parts[1]);
        return (int) round(48 * $numerator / $denominator);
    }

    /**
     * Returns a single duration token that fills a measure.
     *
     * @param string $timesig
     * @return string
     */
    private static function measure_duration_token(string $timesig): string {
        $twelfths = self::measure_twelfths($timesig);
        foreach (['w' => 48, 'h.' => 36, 'h' => 24, 'q.' => 18, 'q' => 12] as $token => $value) {
            if ($value === $twelfths) {
                return $token;
            }
        }
        $parts = explode('/', $timesig);
        if (count($parts) === 2) {
            $numerator = max(1, (int) $parts[0]);
            $denominator = max(1, (int) $parts[1]);
            $gcd = self::gcd($numerator, $denominator);
            return 'w*' . (int) ($numerator / $gcd) . '/' . (int) ($denominator / $gcd);
        }
        return 'w';
    }

    /**
     * Fills a measure with allowed durations.
     *
     * @param int $remaining
     * @param string[] $allowed
     * @param int $depth
     * @return string[]|null
     */
    private static function fill_measure(int $remaining, array $allowed, int $depth = 0): ?array {
        $failed = [];
        return self::fill_measure_search($remaining, $allowed, $depth, $failed);
    }

    /**
     * Recursive worker for {@see fill_measure()}.
     *
     * @param int $remaining
     * @param string[] $allowed
     * @param int $depth
     * @param array $failed Failed (remaining, depth) states.
     * @return string[]|null
     */
    private static function fill_measure_search(int $remaining, array $allowed, int $depth, array &$failed): ?array {
        if ($remaining === 0) {
            return [];
        }
        if ($remaining < 0 || $depth > 24) {
            return null;
        }

        // A measure longer than the remaining depth can hold cannot be filled.
        $maxduration = 0;
        foreach ($allowed as $token) {
            if (isset(self::TWELFTHS[$token])) {
                $maxduration = max($maxduration, self::TWELFTHS[$token]);
            }
        }
        if ($maxduration <= 0 || $remaining > (24 - $depth + 1) * $maxduration) {
            return null;
        }

        $statekey = $remaining . ':' . $depth;
        if (isset($failed[$statekey])) {
            return null;
        }

        $choices = [];
        foreach ($allowed as $token) {
            if (!isset(self::TWELFTHS[$token])) {
                continue;
            }
            $value = self::TWELFTHS[$token];
            if ($value <= $remaining) {
                $choices[] = [$token, $value];
            }
        }
        if (empty($choices)) {
            $failed[$statekey] = true;
            return null;
        }
        for ($i = count($choices) - 1; $i > 0; $i--) {
            $j = self::rand_int(0, $i);
            $swap = $choices[$i];
            $choices[$i] = $choices[$j];
            $choices[$j] = $swap;
        }
        usort($choices, static function ($a, $b) {
            return $b[1] <=> $a[1];
        });
        foreach ($choices as $choice) {
            $sub = self::fill_measure_search($remaining - $choice[1], $allowed, $depth + 1, $failed);
            if ($sub !== null) {
                array_unshift($sub, $choice[0]);
                return $sub;
            }
        }
        $failed[$statekey] = true;
        return null;
    }

    /**
     * Applies rests to a token list.
     *
     * @param string[] $tokens
     * @param array $options
     * @return string[]
     */
    private static function apply_rests(array $tokens, array $options): array {
        $probability = max(0.0, min(0.8, (float) ($options['restprobability'] ?? 0)));
        if ($probability <= 0 || count($tokens) === 0) {
            return $tokens;
        }
        $result = $tokens;
        $count = count($result);
        $applied = 0;
        for ($i = 0; $i < $count; $i++) {
            if ($i === 0 || ($i === $count - 1 && $count > 2)) {
                continue;
            }
            if (self::rand_int(1, 1000) / 1000.0 <= $probability) {
                $result[$i] = 'r' . $result[$i];
                $applied++;
            }
        }
        if ($applied === $count) {
            $result[0] = $tokens[0];
        }
        return $result;
    }

    /**
     * Generates a rhythm token list.
     *
     * @param string $timesig
     * @param int $measures
     * @param array $options
     * @return string
     */
    public static function generate_rhythm(string $timesig, int $measures, array $options): string {
        $measures = max(1, min(8, $measures));
        $allowed = self::allowed_tokens($options);
        $twelfths = self::measure_twelfths($timesig);
        $tokens = [];
        for ($measure = 0; $measure < $measures; $measure++) {
            $fill = self::fill_measure($twelfths, $allowed);
            if ($fill === null) {
                $fill = self::fill_measure($twelfths, array_keys(self::TWELFTHS));
            }
            if ($fill === null) {
                $fill = array_fill(0, max(1, (int) ($twelfths / 12)), 'q');
            }
            $tokens = array_merge($tokens, $fill);
        }
        $tokens = self::apply_rests($tokens, $options);
        return implode(',', $tokens);
    }

    /**
     * Parses a key mode string into a tonality.
     *
     * @param string $keymode
     * @return \Tonality
     */
    private static function tonality(string $keymode): \Tonality {
        $keymode = trim($keymode);
        if (strlen($keymode) < 2) {
            $keymode = 'CnM';
        }
        $letter = strtoupper($keymode[0]);
        $accidental = $keymode[1] ?? 'n';
        $mode = strtoupper(substr($keymode, -1)) === 'M' ? 'M' : 'm';
        if (!in_array($letter, ['C', 'D', 'E', 'F', 'G', 'A', 'B'], true)) {
            $letter = 'C';
            $accidental = 'n';
        }
        if (!in_array($accidental, ['n', '#', 'b', 'x', 'bb'], true)) {
            $accidental = 'n';
        }
        return new \Tonality(new \Note($letter, $accidental, 4), $mode === 'M');
    }

    /**
     * Builds a two-octave pitch pool for a key and clef.
     *
     * @param string $keymode
     * @param string $clef
     * @return \Note[]
     */
    private static function scale_pool(string $keymode, string $clef): array {
        $keymode = trim($keymode);
        if (strlen($keymode) < 2) {
            $keymode = 'CnM';
        }
        $letter = strtoupper($keymode[0]);
        $accidental = $keymode[1] ?? 'n';
        $mode = strtoupper(substr($keymode, -1)) === 'M' ? 'M' : 'm';
        if (!in_array($letter, ['C', 'D', 'E', 'F', 'G', 'A', 'B'], true)) {
            $letter = 'C';
            $accidental = 'n';
        }
        if (!in_array($accidental, ['n', '#', 'b', 'x', 'bb'], true)) {
            $accidental = 'n';
        }

        $register = 4;
        if ($clef === 'bass') {
            $register = 2;
        } else if ($clef === 'alto' || $clef === 'tenor') {
            $register = 3;
        }

        $tonic = new \Note($letter, $accidental, $register);
        if ($mode === 'M') {
            $scale = new \MajorScale($tonic);
        } else {
            $scale = new \NaturalMinorScale($tonic);
        }
        $degrees = $scale->getScaleDegrees();
        $base = array_slice($degrees, 0, 7);
        $pool = [];
        for ($i = 0; $i < 14; $i++) {
            $note = $base[$i % 7];
            $octave = (int) floor($i / 7);
            $pool[] = new \Note(
                $note->getLetter(),
                $note->getAccidental(),
                $note->getRegister() + $octave
            );
        }
        return $pool;
    }

    /**
     * Returns the MIDI number of a note.
     *
     * @param \Note $note
     * @return int
     */
    private static function midi(\Note $note): int {
        $letters = ['C' => 0, 'D' => 2, 'E' => 4, 'F' => 5, 'G' => 7, 'A' => 9, 'B' => 11];
        $accidentals = ['n' => 0, '#' => 1, 'b' => -1, 'x' => 2, 'bb' => -2];
        $letter = $note->getLetter();
        $accidental = $note->getAccidental();
        return 12 * ($note->getRegister() + 1) + ($letters[$letter] ?? 0) + ($accidentals[$accidental] ?? 0);
    }

    /**
     * Formats a note as a token.
     *
     * @param \Note $note
     * @return string
     */
    private static function note_token(\Note $note): string {
        return $note->getLetter() . $note->getAccidental() . $note->getRegister();
    }

    /**
     * Builds melody events for a rhythm.
     *
     * @param string $timesig
     * @param string $clef
     * @param array $options
     * @param string[] $rhythmtokens
     * @param int $voiceindex
     * @param int $voicecount
     * @return array
     */
    private static function melody_events(
        string $timesig,
        string $clef,
        array $options,
        array $rhythmtokens,
        int $voiceindex,
        int $voicecount
    ): array {
        $pool = self::scale_pool((string) ($options['keymode'] ?? 'CnM'), $clef);
        $starts = [0, 4, 7, 10];
        $index = $starts[min($voiceindex, count($starts) - 1)];
        $index = max(0, min(count($pool) - 1, $index));
        $maxleap = max(1, min(4, (int) ($options['maxleap'] ?? 2)));
        $contour = (string) ($options['contour'] ?? 'random');
        $total = count($rhythmtokens);
        $events = [];
        $step = 1;

        foreach ($rhythmtokens as $rhythmtoken) {
            $rest = substr($rhythmtoken, 0, 1) === 'r';
            $duration = $rest ? substr($rhythmtoken, 1) : $rhythmtoken;
            if ($rest) {
                $events[] = ['rest' => true, 'note' => null, 'duration' => $duration];
                continue;
            }

            $direction = self::contour_direction($contour, count($events), $total, $step);
            $steps = [1, 1, 1, 2, -1, -1, -1, -2];
            if ($maxleap >= 3) {
                $steps[] = 3;
                $steps[] = -3;
            }
            if ($maxleap >= 4) {
                $steps[] = 4;
                $steps[] = -4;
            }
            $weighted = [];
            foreach ($steps as $candidate) {
                if (abs($candidate) > $maxleap) {
                    continue;
                }
                $weighted[] = $candidate;
                if ($direction !== 0 && $candidate * $direction > 0) {
                    $weighted[] = $candidate;
                    $weighted[] = $candidate;
                }
            }
            $move = self::pick($weighted);
            $step = $move;
            $index += $move;
            if ($index < 0) {
                $index = -$index;
            } else if ($index >= count($pool)) {
                $index = 2 * (count($pool) - 1) - $index;
            }
            $index = max(0, min(count($pool) - 1, $index));
            $events[] = ['rest' => false, 'note' => $pool[$index], 'duration' => $duration];
        }

        if ($voiceindex === 0 || $voicecount === 1) {
            self::apply_cadence($events, $pool, (string) ($options['cadence'] ?? 'tonic'));
        }
        return $events;
    }

    /**
     * Returns a preferred melodic direction.
     *
     * @param string $contour
     * @param int $position
     * @param int $total
     * @param int $previousstep
     * @return int
     */
    private static function contour_direction(string $contour, int $position, int $total, int $previousstep): int {
        switch ($contour) {
            case 'rising':
                return 1;
            case 'falling':
                return -1;
            case 'arch':
                return $position < $total / 2 ? 1 : -1;
            case 'wave':
                return ($position % 4) < 2 ? 1 : -1;
            default:
                return $previousstep >= 0 ? 1 : -1;
        }
    }

    /**
     * Moves the last note to a cadence degree.
     *
     * @param array $events
     * @param \Note[] $pool
     * @param string $cadence
     */
    private static function apply_cadence(array &$events, array $pool, string $cadence): void {
        $targets = $cadence === 'dominant' ? [4, 11] : [0, 7];
        $last = null;
        foreach ($events as $index => $event) {
            if (!$event['rest']) {
                $last = $index;
            }
        }
        if ($last === null) {
            return;
        }
        $current = self::midi($events[$last]['note']);
        $best = null;
        $bestdistance = PHP_INT_MAX;
        foreach ($pool as $candidate) {
            if (!in_array(array_search($candidate, $pool, true), $targets, true)) {
                continue;
            }
            $distance = abs(self::midi($candidate) - $current);
            if ($distance < $bestdistance) {
                $best = $candidate;
                $bestdistance = $distance;
            }
        }
        if ($best !== null) {
            $events[$last]['note'] = $best;
        }
    }

    /**
     * Formats melody events as tokens.
     *
     * @param array $events
     * @return string
     */
    private static function format_melody(array $events): string {
        $tokens = [];
        foreach ($events as $event) {
            if ($event['rest']) {
                $tokens[] = 'R:' . $event['duration'];
            } else {
                $tokens[] = self::note_token($event['note']) . ':' . $event['duration'];
            }
        }
        return implode(',', $tokens);
    }

    /**
     * Generates a melody token list.
     *
     * @param string $timesig
     * @param int $measures
     * @param string $clef
     * @param array $options
     * @return string
     */
    public static function generate_melody(string $timesig, int $measures, string $clef, array $options): string {
        $rhythm = self::generate_rhythm($timesig, $measures, $options);
        $rhythmtokens = array_values(array_filter(explode(',', $rhythm), static function ($token) {
            return $token !== '';
        }));
        $events = self::melody_events($timesig, $clef, $options, $rhythmtokens, 0, 1);
        return self::format_melody($events);
    }

    /**
     * Returns chord progression templates.
     *
     * @param bool $ismajor
     * @param bool $advanced
     * @return array
     */
    private static function progression_templates(bool $ismajor, bool $advanced): array {
        if ($ismajor) {
            $templates = [
                ['I', 'IV', 'V', 'I'],
                ['I', 'V', 'vi', 'IV', 'I'],
                ['I', 'vi', 'IV', 'V', 'I'],
                ['I', 'ii', 'V', 'I'],
                ['I', 'IV', 'I', 'V', 'I'],
            ];
            if ($advanced) {
                $templates = array_merge($templates, [
                    ['I', 'vi', 'ii', 'V7', 'I'],
                    ['I6', 'IV', 'V7', 'I'],
                    ['I', 'V65', 'I', 'IV', 'V7', 'I'],
                    ['I', 'iii', 'vi', 'ii', 'V7', 'I'],
                    ['I', 'IV6', 'I64', 'V7', 'I'],
                ]);
            }
            return $templates;
        }
        $templates = [
            ['i', 'iv', 'V', 'i'],
            ['i', 'VI', 'III', 'VII', 'i'],
            ['i', 'iv', 'V', 'i'],
            ['i', 'VI', 'iv', 'V', 'i'],
        ];
        if ($advanced) {
            $templates = array_merge($templates, [
                ['i', 'iv', 'V7', 'i'],
                ['i', 'VI', 'iv', 'V', 'i'],
                ['i', 'iv', 'V65', 'i'],
                ['i', 'III', 'VI', 'iv', 'V7', 'i'],
            ]);
        }
        return $templates;
    }

    /**
     * Builds chord note arrays for a progression.
     *
     * @param string $keymode
     * @param string $clef
     * @param int $length
     * @param array $options
     * @return array
     */
    private static function progression_chords(string $keymode, string $clef, int $length, array $options): array {
        $tonality = self::tonality($keymode);
        $advanced = !empty($options['inversions']) || !empty($options['sevenths']);
        $templates = self::progression_templates($tonality->isMajor(), $advanced);
        $template = self::pick($templates);
        $romans = [];
        $index = 0;
        while (count($romans) < max(1, $length - 1)) {
            $romans[] = $template[$index % count($template)];
            $index++;
        }
        $cadence = (string) ($options['cadence'] ?? 'tonic');
        if ($length === 1) {
            $romans = [$tonality->isMajor() ? 'I' : 'i'];
        } else if ($cadence === 'dominant') {
            $romans[] = 'V';
        } else {
            $romans[] = $tonality->isMajor() ? 'I' : 'i';
        }

        $register = 4;
        if ($clef === 'bass') {
            $register = 3;
        } else if ($clef === 'alto' || $clef === 'tenor') {
            $register = 3;
        }

        $chords = [];
        $previous = null;
        foreach ($romans as $roman) {
            if (!empty($options['inversions']) && preg_match('/^(I|ii|iii|IV|V|vi|i|iv|VI|III|VII)$/', $roman)) {
                $roman .= self::pick(['', '', '6', '64']);
            }
            $hf = new \HarmonicFunction($tonality, $roman, $register);
            if (!$hf->isSupported()) {
                $roman = $tonality->isMajor() ? 'I' : 'i';
                $hf = new \HarmonicFunction($tonality, $roman, $register);
            }
            $notes = $hf->getChordFactors();
            usort($notes, static function ($a, $b) {
                return self::midi($a) <=> self::midi($b);
            });
            if ($previous !== null && !empty($notes)) {
                $prevavg = 0;
                foreach ($previous as $note) {
                    $prevavg += self::midi($note);
                }
                $prevavg /= count($previous);
                foreach ($notes as $noteindex => $note) {
                    while (self::midi($note) < $prevavg - 7 && $note->getRegister() < 8) {
                        $note = new \Note($note->getLetter(), $note->getAccidental(), $note->getRegister() + 1);
                    }
                    while (self::midi($note) > $prevavg + 7 && $note->getRegister() > 0) {
                        $note = new \Note($note->getLetter(), $note->getAccidental(), $note->getRegister() - 1);
                    }
                    $notes[$noteindex] = $note;
                }
            }
            $chords[] = $notes;
            $previous = $notes;
        }
        return $chords;
    }

    /**
     * Generates a chord progression token list.
     *
     * @param string $timesig
     * @param int $measures
     * @param string $clef
     * @param array $options
     * @return string
     */
    public static function generate_chord_progression(
        string $timesig,
        int $measures,
        string $clef,
        array $options
    ): string {
        $length = max(1, min(8, $measures));
        $chords = self::progression_chords((string) ($options['keymode'] ?? 'CnM'), $clef, $length, $options);
        $duration = self::measure_duration_token($timesig);
        $probability = max(0.0, min(0.5, (float) ($options['restprobability'] ?? 0)));
        $tokens = [];
        foreach ($chords as $index => $notes) {
            if (
                $index > 0 && $index < count($chords) - 1 &&
                    $probability > 0 && self::rand_int(1, 1000) / 1000.0 <= $probability
            ) {
                $tokens[] = 'R:' . $duration;
                continue;
            }
            $notetokens = [];
            foreach ($notes as $note) {
                $notetokens[] = self::note_token($note);
            }
            $tokens[] = implode('+', $notetokens) . ':' . $duration;
        }
        return implode(',', $tokens);
    }

    /**
     * Generates a polyphonic token list (one line per voice).
     *
     * @param string $timesig
     * @param int $measures
     * @param string $clef
     * @param array $options
     * @return string
     */
    public static function generate_polyphony(
        string $timesig,
        int $measures,
        string $clef,
        array $options
    ): string {
        $voices = max(2, min(4, (int) ($options['voices'] ?? 2)));
        $rhythm = self::generate_rhythm($timesig, $measures, $options);
        $rhythmtokens = array_values(array_filter(explode(',', $rhythm), static function ($token) {
            return $token !== '';
        }));
        $lines = [];
        $events = [];
        for ($voice = 0; $voice < $voices; $voice++) {
            $voiceoptions = $options;
            if ($voice > 0) {
                $voiceoptions['contour'] = ['arch', 'wave', 'falling', 'rising'][$voice % 4];
            }
            $voiceevents = self::melody_events($timesig, $clef, $voiceoptions, $rhythmtokens, $voice, $voices);
            $events[] = $voiceevents;
        }
        $pool = self::scale_pool((string) ($options['keymode'] ?? 'CnM'), $clef);
        self::adjust_polyphony($events, $pool);
        foreach ($events as $voiceevents) {
            $lines[] = self::format_melody($voiceevents);
        }
        return implode("\n", $lines);
    }

    /**
     * Adjusts upper voices so they remain above lower voices and consonant.
     *
     * @param array $events
     * @param \Note[] $pool
     */
    private static function adjust_polyphony(array &$events, array $pool): void {
        $count = count($events);
        if ($count < 2) {
            return;
        }
        $consonant = [0, 3, 4, 7, 8, 9];
        for ($voice = 1; $voice < $count; $voice++) {
            $eventcount = min(count($events[$voice]), count($events[0]));
            for ($i = 0; $i < $eventcount; $i++) {
                if ($events[$voice][$i]['rest']) {
                    continue;
                }
                $lower = [];
                for ($lowerindex = 0; $lowerindex < $voice; $lowerindex++) {
                    if (!empty($events[$lowerindex][$i]['note'])) {
                        $lower[] = self::midi($events[$lowerindex][$i]['note']);
                    }
                }
                if (empty($lower)) {
                    continue;
                }
                $current = self::midi($events[$voice][$i]['note']);
                $best = null;
                $bestdistance = PHP_INT_MAX;
                foreach ($pool as $candidate) {
                    $candidate = new \Note(
                        $candidate->getLetter(),
                        $candidate->getAccidental(),
                        $candidate->getRegister()
                    );
                    $midi = self::midi($candidate);
                    if ($midi <= max($lower)) {
                        continue;
                    }
                    $ok = true;
                    foreach ($lower as $lowernote) {
                        if (
                            !in_array((($midi - $lowernote) % 12 + 12) % 12, $consonant, true) &&
                                !in_array((($lowernote - $midi) % 12 + 12) % 12, $consonant, true)
                        ) {
                            $ok = false;
                            break;
                        }
                    }
                    if (!$ok) {
                        continue;
                    }
                    $distance = abs($midi - $current);
                    if ($distance < $bestdistance) {
                        $best = $candidate;
                        $bestdistance = $distance;
                    }
                }
                if ($best !== null) {
                    $events[$voice][$i]['note'] = $best;
                }
            }
        }
    }
}
