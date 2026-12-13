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
 * Helpers to turn music theory material into audio events for the browser
 * player (qtype_musictheory/audio).
 *
 * An audio event is an associative array with the keys:
 * - midi: int (or int[] for a chord)
 * - onset: beat offset (float)
 * - duration: length in beats (float)
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
// Public API parameter names retain camelCase for compatibility.
// phpcs:disable moodle.NamingConventions.ValidVariableName.VariableNameLowerCase


namespace qtype_musictheory\local;


/**
 * Audio event helpers.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class audio {
    /** @var array Diatonic pitch classes for the natural note letters. */
    private const PITCH_CLASSES = [
        'C' => 0,
        'D' => 2,
        'E' => 4,
        'F' => 5,
        'G' => 7,
        'A' => 9,
        'B' => 11,
    ];

    /** @var array Accidental offsets. */
    private const ACCIDENTAL_OFFSETS = [
        'n' => 0,
        '#' => 1,
        'b' => -1,
        'x' => 2,
        'bb' => -2,
    ];

    /**
     * Converts a note name (e.g. 'C#4', 'Cn4', 'Dbb5') to a MIDI number.
     *
     * @param string $name The note name, including the octave register.
     * @return int|null The MIDI number, or null if the name is invalid.
     */
    public static function note_name_to_midi(string $name): ?int {
        if (!preg_match('/^([A-G])(n|#|b|x|bb)?(-?\d)$/', trim($name), $matches)) {
            return null;
        }
        $letter = $matches[1];
        $accidental = $matches[2] !== '' ? $matches[2] : 'n';
        $register = (int) $matches[3];

        $pitchclass = self::PITCH_CLASSES[$letter] + self::ACCIDENTAL_OFFSETS[$accidental];
        return ($register + 1) * 12 + $pitchclass;
    }

    /**
     * Converts a note given as letter/accidental/register to a MIDI number.
     *
     * @param string $letter
     * @param string $accidental
     * @param int|string $register
     * @return int|null
     */
    public static function note_to_midi(string $letter, string $accidental, $register): ?int {
        if (!isset(self::PITCH_CLASSES[$letter])) {
            return null;
        }
        $offset = self::ACCIDENTAL_OFFSETS[$accidental] ?? 0;
        return ((int) $register + 1) * 12 + self::PITCH_CLASSES[$letter] + $offset;
    }

    /**
     * Builds a single note event.
     *
     * @param int $midi
     * @param float $onset Beat offset.
     * @param float $duration Length in beats.
     * @return array
     */
    public static function note_event(int $midi, float $onset = 0.0, float $duration = 1.0): array {
        return [
            'midi' => $midi,
            'onset' => $onset,
            'duration' => $duration,
        ];
    }

    /**
     * Builds a chord event (all notes sounded together).
     *
     * @param int[] $midis
     * @param float $onset
     * @param float $duration
     * @return array
     */
    public static function chord_event(array $midis, float $onset = 0.0, float $duration = 1.0): array {
        return [
            'midi' => array_values($midis),
            'onset' => $onset,
            'duration' => $duration,
        ];
    }

    /**
     * Builds a melodic sequence from a list of note names.
     *
     * @param string[] $names Note names such as 'C4', 'F#5'.
     * @param float $duration Duration of each note in beats.
     * @return array
     */
    public static function events_from_note_names(array $names, float $duration = 1.0): array {
        $events = [];
        $onset = 0.0;
        foreach ($names as $name) {
            $midi = self::note_name_to_midi((string) $name);
            if ($midi !== null) {
                $events[] = self::note_event($midi, $onset, $duration);
            }
            $onset += $duration;
        }
        return $events;
    }

    /**
     * Builds a chord event from a list of note names.
     *
     * @param string[] $names Note names such as 'C4', 'E4', 'G4'.
     * @param float $duration Duration in beats.
     * @return array
     */
    public static function chord_from_note_names(array $names, float $duration = 1.0): array {
        $midis = [];
        foreach ($names as $name) {
            $midi = self::note_name_to_midi((string) $name);
            if ($midi !== null) {
                $midis[] = $midi;
            }
        }
        return $midis ? [self::chord_event($midis, 0.0, $duration)] : [];
    }

    /**
     * Builds the playback for a two-note interval, either melodic (the notes
     * sound one after another) or harmonic (the notes sound together).
     *
     * @param string[] $names The two note names, e.g. ['C4', 'E4'].
     * @param string $mode 'melodic' or 'harmonic'.
     * @param float $duration Duration of each note in beats.
     * @return array
     */
    public static function interval_events(array $names, string $mode = 'melodic', float $duration = 1.0): array {
        if ($mode === 'harmonic') {
            return self::chord_from_note_names($names, $duration);
        }
        return self::events_from_note_names($names, $duration);
    }

    /**
     * Converts a comma separated list of note names (as used by the scale and
     * chord answer formats) into a chord or sequence of events.
     *
     * @param string $list E.g. 'Cn4,En4,Gn4'.
     * @param bool $asChord Whether all notes should sound together.
     * @param float $duration Duration in beats.
     * @return array
     */
    public static function events_from_note_list(string $list, bool $asChord = false, float $duration = 1.0): array {
        $names = array_filter(array_map('trim', explode(',', $list)), static function ($name) {
            return $name !== '';
        });
        return $asChord ? self::chord_from_note_names($names, $duration) : self::events_from_note_names($names, $duration);
    }

    /**
     * Prepends a reference note (e.g. a tonic) before a list of events and
     * shifts the events so that they play after the reference.
     *
     * @param array $events The material events.
     * @param int $referencemidi The MIDI number of the reference note.
     * @param float $referenceduration Duration of the reference note in beats.
     * @param float $gap Silence between the reference and the material in beats.
     * @return array The combined event list.
     */
    public static function prepend_reference(
        array $events,
        int $referencemidi,
        float $referenceduration = 1.0,
        float $gap = 1.0
    ): array {
        $offset = $referenceduration + $gap;
        $result = [self::note_event($referencemidi, 0.0, $referenceduration)];
        foreach ($events as $event) {
            $event['onset'] = ($event['onset'] ?? 0.0) + $offset;
            $result[] = $event;
        }
        return $result;
    }
}
