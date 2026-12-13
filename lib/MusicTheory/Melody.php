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
 * A melody: a sequence of pitched notes and rests, each with a duration.
 *
 * An event token is either a note ('C#4:q' - pitch then duration) or a rest
 * ('R:q'). Pitches use letter, accidental and register (e.g. Cn4, F#5, Dbb3).
 *
 * @package MusicTheory
 */
class Melody {

    /** @var array Diatonic pitch classes for the natural note letters. */
    private static $pitchclasses = array('C' => 0, 'D' => 2, 'E' => 4, 'F' => 5, 'G' => 7, 'A' => 9, 'B' => 11);

    /** @var array Accidental offsets. */
    private static $accidentals = array('n' => 0, '#' => 1, 'b' => -1, 'x' => 2, 'bb' => -2);

    /** @var string The time signature (e.g. '4/4'). */
    private $timesig;

    /** @var array The list of events. */
    private $events;

    /**
     * @param string $timesig The time signature.
     * @param array $events The list of events (rest flag, pitch and duration).
     */
    public function __construct($timesig, array $events) {
        $this->timesig = $timesig;
        $this->events = array_values($events);
    }

    /**
     * Returns the MIDI number for a letter/accidental/register pitch.
     *
     * @param string $letter
     * @param string $accidental
     * @param int|string $register
     * @return int|null
     */
    public static function pitch_to_midi($letter, $accidental, $register) {
        if (!isset(self::$pitchclasses[$letter])) {
            return null;
        }
        $offset = isset(self::$accidentals[$accidental]) ? self::$accidentals[$accidental] : 0;
        return ((int) $register + 1) * 12 + self::$pitchclasses[$letter] + $offset;
    }

    /**
     * Parses a melody body such as 'C4:q,D4:q,E4:h' or 'C4:q,R:q,G4:h'.
     *
     * @param string $timesig The time signature.
     * @param string $body The comma separated event list.
     * @return Melody|null Null when any token is invalid.
     */
    public static function parse($timesig, $body) {
        if (!is_string($body) || trim($body) === '') {
            return null;
        }
        $rawtokens = preg_split('/[\s,]+/', trim($body));
        $events = array();
        foreach ($rawtokens as $token) {
            if ($token === '') {
                continue;
            }
            $parts = explode(':', $token);
            if (count($parts) !== 2) {
                return null;
            }
            $pitch = $parts[0];
            $duration = $parts[1];
            if (Rhythm::token_beats($duration) === null || substr($duration, 0, 1) === 'r') {
                return null;
            }
            if ($pitch === 'R') {
                $events[] = array('rest' => true, 'duration' => $duration);
                continue;
            }
            if (!preg_match('/^([A-G])(n|#|b|x|bb)?(\d)$/', $pitch, $matches)) {
                return null;
            }
            $events[] = array(
                'rest' => false,
                'letter' => $matches[1],
                'accidental' => (isset($matches[2]) && $matches[2] !== '') ? $matches[2] : 'n',
                'register' => (int) $matches[3],
                'duration' => $duration,
            );
        }
        if (empty($events)) {
            return null;
        }
        return new Melody($timesig, $events);
    }

    /**
     * @return array The events.
     */
    public function get_events() {
        return $this->events;
    }

    /**
     * Returns the events as a normalised comma separated string.
     *
     * @return string
     */
    public function to_string() {
        $tokens = array();
        foreach ($this->events as $event) {
            if ($event['rest']) {
                $tokens[] = 'R:' . $event['duration'];
            } else {
                $tokens[] = $event['letter'] . $event['accidental'] . $event['register'] . ':' . $event['duration'];
            }
        }
        return implode(',', $tokens);
    }

    /**
     * @return float The total length in quarter-note beats.
     */
    public function get_total_beats() {
        $total = 0.0;
        foreach ($this->events as $event) {
            $total += Rhythm::token_beats($event['duration']);
        }
        return $total;
    }

    /**
     * Compares this melody with another for equality.
     *
     * @param Melody $other
     * @return bool
     */
    public function equals(Melody $other) {
        return $this->to_string() === $other->to_string();
    }

    /**
     * Counts events that match another melody positionally (pitch and duration).
     *
     * @param Melody $other
     * @return int
     */
    public function count_matching_events(Melody $other) {
        $mine = $this->to_string();
        $theirs = $other->to_string();
        $mytokens = explode(',', $mine);
        $theirtokens = explode(',', $theirs);
        $matches = 0;
        $count = max(count($mytokens), count($theirtokens));
        for ($i = 0; $i < $count; $i++) {
            if (isset($mytokens[$i], $theirtokens[$i]) && $mytokens[$i] === $theirtokens[$i]) {
                $matches++;
            }
        }
        return $matches;
    }

    /**
     * Builds audio events for this melody.
     *
     * @return array Audio events suitable for qtype_musictheory/audio.
     */
    public function audio_events() {
        $events = array();
        $onset = 0.0;
        foreach ($this->events as $event) {
            $beats = Rhythm::token_beats($event['duration']);
            if (!$event['rest']) {
                $midi = self::pitch_to_midi($event['letter'], $event['accidental'], $event['register']);
                if ($midi !== null) {
                    $events[] = array(
                        'midi' => $midi,
                        'onset' => $onset,
                        'duration' => $beats * 0.95,
                    );
                }
            }
            $onset += $beats;
        }
        return $events;
    }
}
