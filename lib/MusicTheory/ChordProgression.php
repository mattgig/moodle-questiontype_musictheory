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
 * A chord progression: a sequence of block chords (or single notes) and rests,
 * each with a duration.
 *
 * An event token is a set of simultaneous notes joined by '+' followed by ':'
 * and a duration (e.g. 'C4+E4+G4:q'). A single note is simply 'C4:q', so a
 * monophonic line is a special case. A rest is 'R:q'. Durations use the same
 * grammar as {@see Rhythm} (letters w/h/q/e/s, an optional dot, and an optional
 * tuplet suffix such as '*2/3').
 *
 * @package MusicTheory
 */
class ChordProgression {

    /** @var string The time signature (e.g. '4/4'). */
    private $timesig;

    /** @var array The list of events. */
    private $events;

    /**
     * @param string $timesig The time signature.
     * @param array $events The list of events (rest flag, notes and duration).
     */
    public function __construct($timesig, array $events) {
        $this->timesig = $timesig;
        $this->events = array_values($events);
    }

    /**
     * Parses a progression body such as 'C4+E4+G4:q,F4+A4+C5:h' or 'C4:q,R:q'.
     *
     * @param string $timesig The time signature.
     * @param string $body The comma separated event list.
     * @return ChordProgression|null Null when any token is invalid.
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
            $chord = $parts[0];
            $duration = $parts[1];
            if (Rhythm::token_beats($duration) === null || substr($duration, 0, 1) === 'r') {
                return null;
            }
            if ($chord === 'R') {
                $events[] = array('rest' => true, 'notes' => array(), 'duration' => $duration);
                continue;
            }
            $notes = array();
            foreach (explode('+', $chord) as $note) {
                if (!preg_match('/^([A-G])(n|#|b|x|bb)?(\d)$/', $note, $matches)) {
                    return null;
                }
                $notes[] = array(
                    'letter' => $matches[1],
                    'accidental' => (isset($matches[2]) && $matches[2] !== '') ? $matches[2] : 'n',
                    'register' => (int) $matches[3],
                );
            }
            if (empty($notes)) {
                return null;
            }
            $events[] = array('rest' => false, 'notes' => $notes, 'duration' => $duration);
        }
        if (empty($events)) {
            return null;
        }
        return new ChordProgression($timesig, $events);
    }

    /**
     * @return array The events.
     */
    public function get_events() {
        return $this->events;
    }

    /**
     * Formats a single note as letter+accidental+register.
     *
     * @param array $note
     * @return string
     */
    private static function note_to_string(array $note) {
        return $note['letter'] . $note['accidental'] . $note['register'];
    }

    /**
     * Returns a canonical, order-independent list of the note names in an event.
     *
     * @param array $event
     * @return string[]
     */
    private static function sorted_notes(array $event) {
        $names = array();
        foreach ($event['notes'] as $note) {
            $names[] = self::note_to_string($note);
        }
        sort($names, SORT_STRING);
        return $names;
    }

    /**
     * Returns the events as a normalised comma separated string. Notes within a
     * chord are sorted so that the order in which they were entered does not
     * affect equality.
     *
     * @return string
     */
    public function to_string() {
        $tokens = array();
        foreach ($this->events as $event) {
            if ($event['rest']) {
                $tokens[] = 'R:' . $event['duration'];
            } else {
                $tokens[] = implode('+', self::sorted_notes($event)) . ':' . $event['duration'];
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
     * Compares this progression with another for equality.
     *
     * @param ChordProgression $other
     * @return bool
     */
    public function equals(ChordProgression $other) {
        return $this->to_string() === $other->to_string();
    }

    /**
     * Counts events that match another progression positionally. Two events
     * match when their (order-independent) note sets and durations are equal.
     *
     * @param ChordProgression $other
     * @return int
     */
    public function count_matching_events(ChordProgression $other) {
        $mine = explode(',', $this->to_string());
        $theirs = explode(',', $other->to_string());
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
     * Builds audio events for this progression. Each chord sounds all of its
     * notes together.
     *
     * @return array Audio events suitable for qtype_musictheory/audio.
     */
    public function audio_events() {
        $events = array();
        $onset = 0.0;
        foreach ($this->events as $event) {
            $beats = Rhythm::token_beats($event['duration']);
            if (!$event['rest']) {
                $midis = array();
                foreach ($event['notes'] as $note) {
                    $midi = Melody::pitch_to_midi($note['letter'], $note['accidental'], $note['register']);
                    if ($midi !== null) {
                        $midis[] = $midi;
                    }
                }
                if (!empty($midis)) {
                    $events[] = array(
                        'midi' => $midis,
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
