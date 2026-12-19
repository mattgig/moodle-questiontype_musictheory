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
 * Unit tests for the options XML round trip.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use ReflectionMethod;
use advanced_testcase;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');
require_once($CFG->dirroot . '/question/type/musictheory/questiontype.php');

/**
 * Unit tests for the options XML round trip.
 *
 * @covers \qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class options_xml_test extends advanced_testcase {
    /**
     * Note write options survive a serialise/parse round trip.
     */
    public function test_note_write_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_considerregister' => 1,
            'musictheory_includealterations' => 1,
            'musictheory_clef' => 'bass',
            'musictheory_givennoteletter' => 'F',
            'musictheory_givennoteaccidental' => '#',
            'musictheory_givennoteregister' => 3,
        ];
        $xml = $qtype->get_options_xml($source, 'note-write');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertEquals('bass', $target->musictheory_clef);
        $this->assertEquals('F', $target->musictheory_givennoteletter);
        $this->assertEquals('#', $target->musictheory_givennoteaccidental);
        $this->assertEquals('3', (string) $target->musictheory_givennoteregister);
        $this->assertEquals(1, $target->musictheory_considerregister);
        $this->assertEquals(1, $target->musictheory_includealterations);
    }

    /**
     * Rhythm write options survive a serialise/parse round trip.
     */
    public function test_rhythm_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_rhythmtimesig' => '3/4',
            'musictheory_rhythmmeasures' => 2,
            'musictheory_rhythm' => 'q,q,h',
        ];
        $xml = $qtype->get_options_xml($source, 'rhythm-write');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertEquals('3/4', $target->musictheory_rhythmtimesig);
        $this->assertEquals(2, $target->musictheory_rhythmmeasures);
        $this->assertEquals('q,q,h', $target->musictheory_rhythm);
    }

    /**
     * Melody write options survive a serialise/parse round trip.
     */
    public function test_melody_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_clef' => 'treble',
            'musictheory_melodytimesig' => '4/4',
            'musictheory_melodymeasures' => 1,
            'musictheory_melody' => 'C4:q,D4:q,E4:h',
        ];
        $xml = $qtype->get_options_xml($source, 'melody-write');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertEquals('treble', $target->musictheory_clef);
        $this->assertEquals('4/4', $target->musictheory_melodytimesig);
        $this->assertEquals('C4:q,D4:q,E4:h', $target->musictheory_melody);
    }

    /**
     * Chord progression write options survive a serialise/parse round trip.
     */
    public function test_chordprogression_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_clef' => 'bass',
            'musictheory_chordprogressiontimesig' => '3/4',
            'musictheory_chordprogressionmeasures' => 2,
            'musictheory_chordprogression' => 'C4+E4+G4:q,F4+A4+C5:h',
        ];
        $xml = $qtype->get_options_xml($source, 'chordprogression-write');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertEquals('bass', $target->musictheory_clef);
        $this->assertEquals('3/4', $target->musictheory_chordprogressiontimesig);
        $this->assertEquals(2, $target->musictheory_chordprogressionmeasures);
        $this->assertEquals('C4+E4+G4:q,F4+A4+C5:h', $target->musictheory_chordprogression);
    }

    /**
     * Polyphonic write options survive a serialise/parse round trip.
     */
    public function test_polyphony_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $material = "Cn4:q,Dn4:q,En4:h\nCn4:h,Gn4:h";
        $source = (object) [
            'musictheory_clef' => 'treble',
            'musictheory_polyphonytimesig' => '4/4',
            'musictheory_polyphonymeasures' => 1,
            'musictheory_polyphony' => $material,
        ];
        $xml = $qtype->get_options_xml($source, 'polyphony-write');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertEquals('treble', $target->musictheory_clef);
        $this->assertEquals('4/4', $target->musictheory_polyphonytimesig);
        $this->assertEquals(1, $target->musictheory_polyphonymeasures);
        $this->assertEquals($material, $target->musictheory_polyphony);
    }

    /**
     * Special characters are escaped so the options XML stays well formed.
     */
    public function test_options_xml_escapes_values(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_rhythmtimesig' => '4/4',
            'musictheory_rhythmmeasures' => 1,
            'musictheory_rhythm' => 'q&q<q',
        ];
        $xml = $qtype->get_options_xml($source, 'rhythm-write');
        $this->assertStringContainsString('q&amp;q&lt;q', $xml);

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);
        $this->assertEquals('q&q<q', $target->musictheory_rhythm);
    }

    /**
     * The subtype can be recovered from a stored options XML blob.
     */
    public function test_infer_subtype_from_options_xml(): void {
        $qtype = new \qtype_musictheory();
        $method = new ReflectionMethod(\qtype_musictheory::class, 'infer_subtype_from_options');
        $method->setAccessible(true);

        $options = (object) [
            'musictheory_optionsxml' => '<?xml version="1.0"?><options><note-write><clef>treble</clef></note-write></options>',
        ];
        $this->assertEquals('note-write', $method->invoke($qtype, $options));

        $random = (object) [
            'musictheory_randomoptionsxml' =>
                    '<?xml version="1.0"?><options><melody-write-random><measures>1</measures></melody-write-random></options>',
        ];
        $this->assertEquals('melody-write-random', $method->invoke($qtype, $random));

        $this->assertNull($method->invoke($qtype, (object) []));
    }

    /**
     * Legacy scale identification questions with one stored response are widened.
     */
    public function test_scale_identify_single_response_is_widened(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_clef' => 'treble',
            'musictheory_givennoteletter' => 'C',
            'musictheory_givennoteaccidental' => 'n',
            'musictheory_givennoteregister' => 4,
            'musictheory_displaykeysignature' => 0,
            'musictheory_scaletype' => 'major',
            'musictheory_possiblescalesinresponse' => ['major'],
        ];
        $xml = $qtype->get_options_xml($source, 'scale-identify');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertEquals(
            ['major', 'natural', 'harmonic', 'melodic'],
            $target->musictheory_possiblescalesinresponse
        );
    }

    /**
     * An explicit three-item scale response list is preserved.
     */
    public function test_scale_identify_three_responses_are_preserved(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_clef' => 'bass',
            'musictheory_givennoteletter' => 'A',
            'musictheory_givennoteaccidental' => 'n',
            'musictheory_givennoteregister' => 3,
            'musictheory_displaykeysignature' => 0,
            'musictheory_scaletype' => 'natural',
            'musictheory_possiblescalesinresponse' => ['major', 'natural', 'harmonic'],
        ];
        $xml = $qtype->get_options_xml($source, 'scale-identify');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertEquals(
            ['major', 'natural', 'harmonic'],
            $target->musictheory_possiblescalesinresponse
        );
    }

    /**
     * Keyboard multi-note options survive a serialise/parse round trip.
     */
    public function test_keyboard_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_includestaticnote' => 0,
            'musictheory_considerregister' => 1,
            'musictheory_givennoteletter' => 'C',
            'musictheory_givennoteaccidental' => 'n',
            'musictheory_givennoteregister' => 4,
            'musictheory_keyboardmode' => 'chord',
            'musictheory_keyboardnotes' => 'C4,E4,G4',
        ];
        $xml = $qtype->get_options_xml($source, 'keyboard-input');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertEquals('chord', $target->musictheory_keyboardmode);
        $this->assertEquals('C4,E4,G4', $target->musictheory_keyboardnotes);
        $this->assertEquals(1, $target->musictheory_considerregister);
    }

    /**
     * Keyboard random options serialise the target note choice settings.
     */
    public function test_keyboard_random_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_includealterations' => 1,
            'musictheory_considerregister' => 1,
            'musictheory_avoiddoubleaccidentals' => 1,
            'musictheory_avoidconfusingkeys' => 1,
        ];
        $xml = $qtype->get_randomoptions_xml($source, 'keyboard-input-random');
        $target = (object) ['musictheory_randomoptionsxml' => $xml];
        $qtype->initialise_random_options_from_xml($target);

        $this->assertEquals(1, $target->musictheory_includealterations);
        $this->assertEquals(1, $target->musictheory_considerregister);
    }

    /**
     * Custom random examples survive a serialise/parse round trip.
     */
    public function test_random_examples_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $examples = "# preferred examples\nclef=treble note=C4\nclef=bass note=F#3";
        $source = (object) [
            'musictheory_clef_random' => ['treble', 'bass'],
            'musictheory_includealterations' => 1,
            'musictheory_considerregister' => 1,
            'musictheory_avoiddoubleaccidentals' => 1,
            'musictheory_avoidconfusingkeys' => 1,
            'musictheory_randomexamples' => $examples,
        ];
        $xml = $qtype->get_randomoptions_xml($source, 'note-write-random');
        $this->assertStringContainsString('<examples>', $xml);
        $this->assertStringContainsString('<example>clef=treble note=C4</example>', $xml);

        $target = (object) ['musictheory_randomoptionsxml' => $xml];
        $qtype->initialise_random_options_from_xml($target);

        $this->assertEquals($examples, $target->musictheory_randomexamples);
    }

    /**
     * Saving without a recoverable subtype is refused (so imports cannot orphan questions).
     */
    public function test_save_question_options_rejects_missing_subtype(): void {
        $qtype = new \qtype_musictheory();
        $result = $qtype->save_question_options((object) ['id' => 999999]);
        $this->assertNotEmpty($result);
        $this->assertNotEmpty($result->error);
    }
}
