<?php
// phpcs:ignoreFile -- Third-party MIT library; upstream formatting is preserved.
/* Copyright (c) 2026

  Permission is hereby granted, free of charge, to any person obtaining a copy
  of this software and associated documentation files (the "Software"), to deal
  in the Software without restriction, including without limitation the rights
  to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
  copies of the Software, and to permit persons to whom the Software is
  furnished to do so, subject to the following conditions:

  The above copyright notice and this permission notice shall be included in
  all copies or substantial portions of the Software.

  THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
  IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
  FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
  AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
  LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
  OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
  THE SOFTWARE. */

/**
 * A polyphonic piece: two or more simultaneous melodic voices.
 *
 * Each voice uses the melody token grammar and is written on its own line.
 * For example:
 *
 *   Cn4:q,Dn4:q,En4:h
 *   Cn4:h,Gn4:h
 *
 * @package MusicTheory
 */
class Polyphony {

    /** @var string The time signature (e.g. '4/4'). */
    private $timesig;

    /** @var Melody[] The voices. */
    private $voices;

    /**
     * @param string $timesig The time signature.
     * @param Melody[] $voices The voices.
     */
    public function __construct($timesig, array $voices) {
        $this->timesig = $timesig;
        $this->voices = array_values($voices);
    }

    /**
     * Parses a polyphonic body (one melody token list per line).
     *
     * At least two voices are required.
     *
     * @param string $timesig The time signature.
     * @param string $body The newline separated voice list.
     * @return Polyphony|null Null when any voice is invalid or there are fewer than two voices.
     */
    public static function parse($timesig, $body) {
        if (!is_string($body) || trim($body) === '') {
            return null;
        }
        $lines = preg_split('/\r\n|\r|\n/', trim($body));
        $voices = array();
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $melody = Melody::parse($timesig, $line);
            if ($melody === null) {
                return null;
            }
            $voices[] = $melody;
        }
        if (count($voices) < 2) {
            return null;
        }
        return new Polyphony($timesig, $voices);
    }

    /**
     * @return string The time signature.
     */
    public function get_timesig() {
        return $this->timesig;
    }

    /**
     * @return Melody[] The voices.
     */
    public function get_voices() {
        return $this->voices;
    }

    /**
     * @return int The number of voices.
     */
    public function get_voice_count() {
        return count($this->voices);
    }

    /**
     * Returns the voices as a normalised newline separated string.
     *
     * @return string
     */
    public function to_string() {
        $lines = array();
        foreach ($this->voices as $voice) {
            $lines[] = $voice->to_string();
        }
        return implode("\n", $lines);
    }

    /**
     * Compares this polyphony with another for equality.
     *
     * @param Polyphony $other
     * @return bool
     */
    public function equals(Polyphony $other) {
        if (count($this->voices) !== count($other->voices)) {
            return false;
        }
        foreach ($this->voices as $index => $voice) {
            if (!$voice->equals($other->voices[$index])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Counts matching events across all voices.
     *
     * @param Polyphony $other
     * @return array [matches, total]
     */
    public function count_matching_events(Polyphony $other) {
        $matches = 0;
        $total = 0;
        $count = max(count($this->voices), count($other->voices));
        for ($i = 0; $i < $count; $i++) {
            $mine = isset($this->voices[$i]) ? $this->voices[$i] : null;
            $theirs = isset($other->voices[$i]) ? $other->voices[$i] : null;
            if ($mine !== null && $theirs !== null) {
                $matches += $mine->count_matching_events($theirs);
                $total += max(count($mine->get_events()), count($theirs->get_events()));
            } else if ($mine !== null) {
                $total += count($mine->get_events());
            } else if ($theirs !== null) {
                $total += count($theirs->get_events());
            }
        }
        return array($matches, $total);
    }

    /**
     * Parses a list of voice bodies into Melody objects (or null entries for
     * invalid/empty voices).
     *
     * @param string $timesig
     * @param array $bodies
     * @return array
     */
    public static function parse_voice_bodies(string $timesig, array $bodies): array {
        $voices = array();
        foreach ($bodies as $body) {
            $voices[] = Melody::parse($timesig, (string) $body);
        }
        return $voices;
    }

    /**
     * Returns whether two sets of voices match in some order.
     *
     * Entries may be null (an invalid or empty voice). All voices must be
     * matched exactly; extra or missing voices do not match.
     *
     * @param array $voices
     * @param array $others
     * @return bool
     */
    public static function equals_unordered(array $voices, array $others): bool {
        if (count($voices) !== count($others)) {
            return false;
        }
        if (count($voices) > 8) {
            // Keep grading bounded for unusually large polyphonic pieces.
            return self::equals_unordered_greedy($voices, $others);
        }
        $used = array_fill(0, count($others), false);
        return self::equals_unordered_search($voices, $others, 0, $used);
    }

    /**
     * Greedy exact-voice matching used as a safety net for very large pieces.
     *
     * @param array $voices
     * @param array $others
     * @return bool
     */
    private static function equals_unordered_greedy(array $voices, array $others): bool {
        $used = array_fill(0, count($others), false);
        foreach ($voices as $voice) {
            $matched = false;
            foreach ($others as $j => $other) {
                if (!$used[$j] && $voice !== null && $other !== null && $voice->equals($other)) {
                    $used[$j] = true;
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return false;
            }
        }
        return true;
    }

    /**
     * Recursive worker for {@see equals_unordered()}.
     *
     * @param array $voices
     * @param array $others
     * @param int $index
     * @param array $used
     * @return bool
     */
    private static function equals_unordered_search(array $voices, array $others, int $index, array $used): bool {
        if ($index >= count($voices)) {
            return true;
        }
        $voice = $voices[$index];
        for ($j = 0; $j < count($others); $j++) {
            if ($used[$j] || $voice === null || $others[$j] === null) {
                continue;
            }
            if (!$voice->equals($others[$j])) {
                continue;
            }
            $used[$j] = true;
            if (self::equals_unordered_search($voices, $others, $index + 1, $used)) {
                return true;
            }
            $used[$j] = false;
        }
        return false;
    }

    /**
     * Returns the best [matches, total] when voices may be matched in any order.
     *
     * Entries may be null (an invalid or empty voice). The matching that gives
     * the best fraction is used.
     *
     * @param array $voices
     * @param array $others
     * @return array [matches, total]
     */
    public static function best_matching(array $voices, array $others): array {
        if (count($voices) > 8 || count($others) > 8) {
            // Keep grading bounded for unusually large polyphonic pieces.
            return self::best_matching_greedy($voices, $others);
        }
        $bestmatches = 0;
        $besttotal = 0;
        $bestfraction = -1.0;
        $used = array_fill(0, count($others), false);
        self::best_matching_search($voices, $others, 0, $used, 0, 0, $bestmatches, $besttotal, $bestfraction);
        return array($bestmatches, $besttotal);
    }

    /**
     * Greedy voice matching used as a safety net for very large pieces.
     *
     * @param array $voices
     * @param array $others
     * @return array [matches, total]
     */
    private static function best_matching_greedy(array $voices, array $others): array {
        $used = array_fill(0, count($others), false);
        $matches = 0;
        $total = 0;
        foreach ($voices as $voice) {
            $bestindex = -1;
            $bestscore = -1.0;
            $bestmatches = 0;
            $besttotal = 0;
            foreach ($others as $j => $other) {
                if ($used[$j]) {
                    continue;
                }
                $pairmatches = ($voice !== null && $other !== null) ? $other->count_matching_events($voice) : 0;
                $pairtotal = max(
                    $voice !== null ? count($voice->get_events()) : 0,
                    $other !== null ? count($other->get_events()) : 0
                );
                $score = $pairtotal > 0 ? $pairmatches / $pairtotal : 0;
                if ($score > $bestscore) {
                    $bestscore = $score;
                    $bestindex = $j;
                    $bestmatches = $pairmatches;
                    $besttotal = $pairtotal;
                }
            }
            if ($bestindex >= 0 && $bestscore > 0) {
                $used[$bestindex] = true;
                $matches += $bestmatches;
                $total += $besttotal;
            } else {
                $total += $voice !== null ? count($voice->get_events()) : 0;
            }
        }
        foreach ($others as $j => $other) {
            if (!$used[$j] && $other !== null) {
                $total += count($other->get_events());
            }
        }
        return array($matches, $total);
    }

    /**
     * Recursive worker for {@see best_matching()}.
     *
     * @param array $voices
     * @param array $others
     * @param int $index
     * @param array $used
     * @param int $matches
     * @param int $total
     * @param int $bestmatches
     * @param int $besttotal
     * @param float $bestfraction
     * @return void
     */
    private static function best_matching_search(array $voices, array $others, int $index, array $used,
            int $matches, int $total, int &$bestmatches, int &$besttotal, float &$bestfraction): void {
        if ($index >= count($voices)) {
            for ($j = 0; $j < count($others); $j++) {
                if (!$used[$j] && $others[$j] !== null) {
                    $total += count($others[$j]->get_events());
                }
            }
            $fraction = $total > 0 ? $matches / $total : 0;
            if ($fraction > $bestfraction + 0.0000001) {
                $bestfraction = $fraction;
                $bestmatches = $matches;
                $besttotal = $total;
            }
            return;
        }

        $voice = $voices[$index];

        // Leave this voice unmatched.
        $voicetotal = $voice !== null ? count($voice->get_events()) : 0;
        self::best_matching_search($voices, $others, $index + 1, $used, $matches, $total + $voicetotal,
                $bestmatches, $besttotal, $bestfraction);

        // Match it with one of the unused voices.
        for ($j = 0; $j < count($others); $j++) {
            if ($used[$j]) {
                continue;
            }
            $other = $others[$j];
            $pairmatches = ($voice !== null && $other !== null) ? $other->count_matching_events($voice) : 0;
            $pairtotal = max(
                $voice !== null ? count($voice->get_events()) : 0,
                $other !== null ? count($other->get_events()) : 0
            );
            $used[$j] = true;
            self::best_matching_search($voices, $others, $index + 1, $used, $matches + $pairmatches,
                    $total + $pairtotal, $bestmatches, $besttotal, $bestfraction);
            $used[$j] = false;
        }
    }

    /**
     * @return float The length of the longest voice in quarter-note beats.
     */
    public function get_total_beats() {
        $longest = 0.0;
        foreach ($this->voices as $voice) {
            $longest = max($longest, $voice->get_total_beats());
        }
        return $longest;
    }

    /**
     * Builds audio events for all voices. The voices sound simultaneously.
     *
     * @return array Audio events suitable for qtype_musictheory/audio.
     */
    public function audio_events() {
        $events = array();
        foreach ($this->voices as $voice) {
            $events = array_merge($events, $voice->audio_events());
        }
        return $events;
    }
}
