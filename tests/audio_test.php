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
 * Unit tests for the audio event helpers.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory\local\audio;

/**
 * Unit tests for the audio event helpers.
 *
 * @covers \qtype_musictheory\local\audio
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class audio_test extends advanced_testcase {
    /**
     * Note names convert to the expected MIDI numbers.
     */
    public function test_note_name_to_midi(): void {
        $this->assertEquals(60, audio::note_name_to_midi('C4'));
        $this->assertEquals(69, audio::note_name_to_midi('A4'));
        $this->assertEquals(61, audio::note_name_to_midi('C#4'));
        $this->assertEquals(59, audio::note_name_to_midi('Cb4'));
        $this->assertEquals(62, audio::note_name_to_midi('D4'));
        $this->assertNull(audio::note_name_to_midi('H4'));
    }

    /**
     * Letter/accidental/register converts to the expected MIDI number.
     */
    public function test_note_to_midi(): void {
        $this->assertEquals(62, audio::note_to_midi('D', 'n', 4));
        $this->assertEquals(63, audio::note_to_midi('D', '#', 4));
        $this->assertEquals(61, audio::note_to_midi('D', 'b', 4));
    }

    /**
     * A melodic sequence is laid out with sequential onsets.
     */
    public function test_events_from_note_names(): void {
        $events = audio::events_from_note_names(['C4', 'E4', 'G4']);
        $this->assertCount(3, $events);
        $this->assertEquals(0.0, $events[0]['onset']);
        $this->assertEquals(1.0, $events[1]['onset']);
        $this->assertEquals(2.0, $events[2]['onset']);
        $this->assertEquals(60, $events[0]['midi']);
    }

    /**
     * A two-note interval can be played melodically or harmonically.
     */
    public function test_interval_events(): void {
        $melodic = audio::interval_events(['C4', 'E4'], 'melodic');
        $this->assertCount(2, $melodic);
        $this->assertEquals(60, $melodic[0]['midi']);
        $this->assertEquals(64, $melodic[1]['midi']);

        $harmonic = audio::interval_events(['C4', 'E4'], 'harmonic');
        $this->assertCount(1, $harmonic);
        $this->assertEquals([60, 64], $harmonic[0]['midi']);
    }

    /**
     * A chord becomes a single event with all notes together.
     */
    public function test_chord_from_note_names(): void {
        $events = audio::chord_from_note_names(['C4', 'E4', 'G4']);
        $this->assertCount(1, $events);
        $this->assertEquals([60, 64, 67], $events[0]['midi']);
        $this->assertEquals(0.0, $events[0]['onset']);
    }

    /**
     * Comma separated note lists are parsed.
     */
    public function test_events_from_note_list(): void {
        $chord = audio::events_from_note_list('C4,E4,G4', true);
        $this->assertCount(1, $chord);
        $this->assertEquals([60, 64, 67], $chord[0]['midi']);

        $melody = audio::events_from_note_list('C4,E4,G4', false);
        $this->assertCount(3, $melody);
    }

    /**
     * A reference note is prepended and the material is shifted.
     */
    public function test_prepend_reference(): void {
        $events = audio::events_from_note_names(['E4']);
        $combined = audio::prepend_reference($events, 60, 1.0, 1.0);
        $this->assertCount(2, $combined);
        $this->assertEquals(60, $combined[0]['midi']);
        $this->assertEquals(0.0, $combined[0]['onset']);
        $this->assertEquals(64, $combined[1]['midi']);
        $this->assertEquals(2.0, $combined[1]['onset']);
    }
}
