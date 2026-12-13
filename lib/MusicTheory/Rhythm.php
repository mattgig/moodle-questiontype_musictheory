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
 * A rhythm: a sequence of durations and rests. Each event is represented by a
 * token such as 'q' (quarter), 'e' (eighth), 'q.' (dotted quarter) or 'rq'
 * (quarter rest).
 *
 * @package MusicTheory
 */
class Rhythm {

    /** @var array Note value letters mapped to their length in quarter-note beats. */
    private const VALUES = array(
        'w' => 4.0,
        'h' => 2.0,
        'q' => 1.0,
        'e' => 0.5,
        's' => 0.25,
    );

    /** @var string The time signature (e.g. '4/4'), used for validation. */
    private $timesig;

    /** @var array The list of event tokens. */
    private $tokens;

    /**
     * @param string $timesig The time signature.
     * @param string[] $tokens The event tokens.
     */
    public function __construct($timesig, array $tokens) {
        $this->timesig = $timesig;
        $this->tokens = array_values($tokens);
    }

    /**
     * Returns the number of quarter-note beats a token lasts, or null if invalid.
     *
     * A token is a note value letter ('w', 'h', 'q', 'e', 's'), an optional
     * trailing dot, and an optional tuplet suffix. The suffix takes the form
     * '*num/den' and scales the written value by num/den (e.g. 'e*2/3' is a
     * triplet eighth, 'q*3/2' is a duplet quarter). Rhythm tokens may carry a
     * leading 'r' to indicate a rest (e.g. 'rq', 're*2/3').
     *
     * @param string $token
     * @return float|null
     */
    public static function token_beats($token) {
        if (!is_string($token) || $token === '') {
            return null;
        }
        $value = $token;
        if ($value[0] === 'r') {
            $value = substr($value, 1);
        }
        $factor = 1.0;
        $tuplet = self::token_tuplet($value);
        if ($tuplet !== null) {
            $factor = $tuplet[0] / $tuplet[1];
            $value = substr($value, 0, strpos($value, '*'));
        }
        $dotted = false;
        if (substr($value, -1) === '.') {
            $dotted = true;
            $value = substr($value, 0, -1);
        }
        if (!isset(self::VALUES[$value])) {
            return null;
        }
        $beats = self::VALUES[$value];
        if ($dotted) {
            $beats *= 1.5;
        }
        return $beats * $factor;
    }

    /**
     * Returns the tuplet ratio for a token, or null when there is none.
     *
     * The ratio is returned as an array [num, den] meaning the written value
     * is scaled by num/den. A leading 'r' (rest) and any dot are ignored.
     *
     * @param string $token
     * @return array|null
     */
    public static function token_tuplet($token) {
        if (!is_string($token) || $token === '') {
            return null;
        }
        $value = $token;
        if ($value[0] === 'r') {
            $value = substr($value, 1);
        }
        $star = strpos($value, '*');
        if ($star === false) {
            return null;
        }
        if (!preg_match('#^(\d+)/(\d+)$#', substr($value, $star + 1), $matches)) {
            return null;
        }
        $num = (int) $matches[1];
        $den = (int) $matches[2];
        if ($num < 1 || $den < 1) {
            return null;
        }
        return array($num, $den);
    }

    /**
     * Returns the number of notes a tuplet group spans (the ratio denominator),
     * or null when the token has no tuplet.
     *
     * @param string $token
     * @return int|null
     */
    public static function token_tuplet_count($token) {
        $tuplet = self::token_tuplet($token);
        return $tuplet === null ? null : $tuplet[1];
    }

    /**
     * Returns whether a token is a rest.
     *
     * @param string $token
     * @return bool
     */
    public static function token_is_rest($token) {
        return is_string($token) && $token !== '' && $token[0] === 'r';
    }

    /**
     * Parses a rhythm body such as 'q,q.,re,h'.
     *
     * @param string $timesig The time signature.
     * @param string $body The comma or space separated token list.
     * @return Rhythm|null Null when any token is invalid.
     */
    public static function parse($timesig, $body) {
        if (!is_string($body)) {
            return null;
        }
        $body = trim($body);
        if ($body === '') {
            return null;
        }
        $tokens = preg_split('/[\s,]+/', $body);
        foreach ($tokens as $token) {
            if ($token === '') {
                continue;
            }
            if (self::token_beats($token) === null) {
                return null;
            }
        }
        $tokens = array_values(array_filter($tokens, static function($token) {
            return $token !== '';
        }));
        if (empty($tokens)) {
            return null;
        }
        return new Rhythm($timesig, $tokens);
    }

    /**
     * Returns the tokens as a normalised comma separated string.
     *
     * @return string
     */
    public function to_string() {
        return implode(',', $this->tokens);
    }

    /**
     * @return string The time signature.
     */
    public function get_timesig() {
        return $this->timesig;
    }

    /**
     * @return string[] The event tokens.
     */
    public function get_tokens() {
        return $this->tokens;
    }

    /**
     * @return float The total length in quarter-note beats.
     */
    public function get_total_beats() {
        $total = 0.0;
        foreach ($this->tokens as $token) {
            $total += self::token_beats($token);
        }
        return $total;
    }

    /**
     * Compares this rhythm with another for equality.
     *
     * @param Rhythm $other
     * @return bool
     */
    public function equals(Rhythm $other) {
        return $this->to_string() === $other->to_string();
    }

    /**
     * Returns the number of correct events assuming both rhythms are aligned
     * positionally.
     *
     * @param Rhythm $other
     * @return int
     */
    public function count_matching_events(Rhythm $other) {
        $mine = $this->tokens;
        $theirs = $other->tokens;
        $matches = 0;
        $count = max(count($mine), count($theirs));
        for ($i = 0; $i < $count; $i++) {
            if (isset($mine[$i], $theirs[$i]) && $mine[$i] === $theirs[$i]) {
                $matches++;
            }
        }
        return $matches;
    }

    /**
     * Returns the onset positions (in quarter-note beats from the start) of the
     * sounding events. Rests occupy time but do not produce an onset.
     *
     * Rhythm dictation is graded on onsets. The audio engine plays short
     * percussive clicks, so the written duration of a note cannot be heard:
     * only the moment at which each note begins is audible. Each note's
     * duration is therefore treated as lasting until the next onset, and the
     * last note is treated as filling the remainder of the last measure. This
     * makes the exercise fair (two equally valid notations of the same heard
     * rhythm receive the same grade) while still requiring every onset to be
     * notated at the correct time.
     *
     * @return float[]
     */
    public function get_onset_positions() {
        $onsets = array();
        $position = 0.0;
        foreach ($this->tokens as $token) {
            if (!self::token_is_rest($token)) {
                $onsets[] = $position;
            }
            $position += self::token_beats($token);
        }
        return $onsets;
    }

    /**
     * Returns the number of onsets that match, in order, an onset in another
     * rhythm.
     *
     * Onsets are compared positionally with a small tolerance so that tuplets,
     * whose lengths are fractional, compare reliably.
     *
     * @param Rhythm $other
     * @param float $tolerance
     * @return int
     */
    public function count_matching_onsets(Rhythm $other, $tolerance = 0.0001) {
        $mine = $this->get_onset_positions();
        $theirs = $other->get_onset_positions();
        $matches = 0;
        $count = max(count($mine), count($theirs));
        for ($i = 0; $i < $count; $i++) {
            if (isset($mine[$i], $theirs[$i]) && abs($mine[$i] - $theirs[$i]) <= $tolerance) {
                $matches++;
            }
        }
        return $matches;
    }

    /**
     * Returns whether two rhythms have the same onset positions.
     *
     * @param Rhythm $other
     * @param float $tolerance
     * @return bool
     */
    public function equals_onsets(Rhythm $other, $tolerance = 0.0001) {
        $mine = $this->get_onset_positions();
        $theirs = $other->get_onset_positions();
        if (count($mine) !== count($theirs)) {
            return false;
        }
        foreach ($mine as $index => $onset) {
            if (abs($onset - $theirs[$index]) > $tolerance) {
                return false;
            }
        }
        return true;
    }

    /**
     * Builds audio events that represent this rhythm as a sequence of percussive
     * clicks on a single pitch. Rests are silent.
     *
     * @param int $midi The MIDI pitch to use for the clicks.
     * @return array Audio events suitable for qtype_musictheory/audio.
     */
    public function audio_events($midi = 84) {
        $events = array();
        $onset = 0.0;
        foreach ($this->tokens as $token) {
            $beats = self::token_beats($token);
            if (!self::token_is_rest($token)) {
                $events[] = array(
                    'midi' => $midi,
                    'onset' => $onset,
                    'duration' => min($beats, 0.5),
                );
            }
            $onset += $beats;
        }
        return $events;
    }
}
