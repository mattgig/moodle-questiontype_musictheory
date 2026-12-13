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
 * Unit tests for the music theory grading strategies.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory_strategy_all_or_nothing;
use qtype_musictheory_strategy_chordqualitywrite_allornothing;
use qtype_musictheory_strategy_harmonicfunctionid_allornothing;
use qtype_musictheory_strategy_harmonicfunctionwrite_allornothing;
use qtype_musictheory_strategy_keyboard_allornothing;
use qtype_musictheory_strategy_note_allornothing;
use qtype_musictheory_strategy_scale_creditbynote;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for the music theory grading strategies.
 *
 * @covers \qtype_musictheory_strategy_all_or_nothing
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class grading_test extends advanced_testcase {
    /**
     * The generic all-or-nothing strategy compares responses literally.
     */
    public function test_all_or_nothing(): void {
        $strategy = new qtype_musictheory_strategy_all_or_nothing();

        [$fraction] = $strategy->grade(['answer' => 'C4'], ['answer' => 'C4']);
        $this->assertEquals(1, $fraction);

        [$fraction] = $strategy->grade(['answer' => 'D4'], ['answer' => 'C4']);
        $this->assertEquals(0, $fraction);

        [$fraction] = $strategy->grade([], ['answer' => 'C4']);
        $this->assertEquals(0, $fraction);

        [$fraction] = $strategy->grade(['wrong' => 'C4'], ['answer' => 'C4']);
        $this->assertEquals(0, $fraction);
    }

    /**
     * Note grading respects the alteration and register options.
     */
    public function test_note_all_or_nothing(): void {
        $strategy = new qtype_musictheory_strategy_note_allornothing();
        $params = ['includealterations' => 1, 'considerregister' => 1];

        [$fraction] = $strategy->grade(
            ['answer' => 'C#4-treble'],
            ['answer' => 'C#4-treble'],
            $params
        );
        $this->assertEquals(1, $fraction);

        [$fraction] = $strategy->grade(
            ['answer' => 'C#4-treble'],
            ['answer' => 'Cn4-treble'],
            $params
        );
        $this->assertEquals(0, $fraction);

        // When the register is ignored, a different register still matches.
        $ignoreregister = ['includealterations' => 1, 'considerregister' => 0];
        [$fraction] = $strategy->grade(
            ['answer' => 'C#5-treble'],
            ['answer' => 'C#4-treble'],
            $ignoreregister
        );
        $this->assertEquals(1, $fraction);

        // An empty or malformed response must never receive credit.
        [$fraction] = $strategy->grade([], ['answer' => 'C#4-treble'], $params);
        $this->assertEquals(0, $fraction);

        [$fraction] = $strategy->grade(
            ['answer' => 'C#4'],
            ['answer' => 'C#4-treble'],
            $params
        );
        $this->assertEquals(0, $fraction);
    }

    /**
     * Keyboard grading compares pitch class and, optionally, register.
     */
    public function test_keyboard_all_or_nothing(): void {
        $strategy = new qtype_musictheory_strategy_keyboard_allornothing();

        [$fraction] = $strategy->grade(
            ['answer' => '0-4'],
            ['answer' => '0-4'],
            ['considerregister' => 1]
        );
        $this->assertEquals(1, $fraction);

        [$fraction] = $strategy->grade(
            ['answer' => '0-5'],
            ['answer' => '0-4'],
            ['considerregister' => 1]
        );
        $this->assertEquals(0, $fraction);

        // Wrong pitch class always fails.
        [$fraction] = $strategy->grade(
            ['answer' => '1-4'],
            ['answer' => '0-4'],
            ['considerregister' => 0]
        );
        $this->assertEquals(0, $fraction);

        // Empty or malformed responses must never receive credit.
        [$fraction] = $strategy->grade([], ['answer' => '0-4'], ['considerregister' => 1]);
        $this->assertEquals(0, $fraction);

        [$fraction] = $strategy->grade(
            ['answer' => '0'],
            ['answer' => '0-4'],
            ['considerregister' => 1]
        );
        $this->assertEquals(0, $fraction);
    }

    /**
     * Chord keyboard grading is order-insensitive; sequence grading is ordered.
     */
    public function test_keyboard_multi_mode_grading(): void {
        $strategy = new qtype_musictheory_strategy_keyboard_allornothing();

        [$fraction] = $strategy->grade(
            ['answer' => '7-4,0-4,4-4'],
            ['answer' => '0-4,4-4,7-4'],
            ['considerregister' => 1, 'mode' => 'chord']
        );
        $this->assertEquals(1, $fraction);

        [$fraction] = $strategy->grade(
            ['answer' => '7-4,0-4,4-4'],
            ['answer' => '0-4,4-4,7-4'],
            ['considerregister' => 1, 'mode' => 'sequence']
        );
        $this->assertEquals(0, $fraction);

        [$fraction] = $strategy->grade(
            ['answer' => '0-4,4-4,7-4'],
            ['answer' => '0-4,4-4,7-4'],
            ['considerregister' => 1, 'mode' => 'sequence']
        );
        $this->assertEquals(1, $fraction);
    }

    /**
     * Scale grading awards a partial grade per correct note.
     */
    public function test_scale_credit_by_note(): void {
        $strategy = new qtype_musictheory_strategy_scale_creditbynote();

        [$fraction] = $strategy->grade(
            ['answer' => 'C4,D4,E4'],
            ['answer' => 'C4,D4,F4']
        );
        $this->assertEqualsWithDelta(0.5, $fraction, 0.0001);

        [$fraction] = $strategy->grade(
            ['answer' => 'C4,D4,F4'],
            ['answer' => 'C4,D4,F4']
        );
        $this->assertEqualsWithDelta(1, $fraction, 0.0001);

        // Empty or degenerate responses must not earn credit.
        [$fraction] = $strategy->grade([], ['answer' => 'C4,D4,E4']);
        $this->assertEquals(0, $fraction);

        [$fraction] = $strategy->grade(['answer' => 'C4'], ['answer' => 'C4']);
        $this->assertEquals(0, $fraction);
    }

    /**
     * Other strategies must also reject empty responses cleanly.
     */
    public function test_empty_responses_do_not_earn_credit(): void {
        $chord = new qtype_musictheory_strategy_chordqualitywrite_allornothing();
        [$fraction] = $chord->grade([], ['answer' => 'C4,E4,G4']);
        $this->assertEquals(0, $fraction);

        $hfwrite = new qtype_musictheory_strategy_harmonicfunctionwrite_allornothing();
        [$fraction] = $hfwrite->grade([], ['answer' => 'C4,E4,G4']);
        $this->assertEquals(0, $fraction);

        $hfidentify = new qtype_musictheory_strategy_harmonicfunctionid_allornothing();
        [$fraction] = $hfidentify->grade(
            [],
            [
                'musictheory_answer_hfprimary' => 'I',
                'musictheory_answer_hfinvext' => 'r',
            ],
            'CnM'
        );
        $this->assertEquals(0, $fraction);
    }

    /**
     * The aural note subtypes and their renderers must be available.
     */
    public function test_aural_subtypes_available(): void {
        $this->assertTrue(class_exists('qtype_musictheory_note_aural_write'));
        $this->assertTrue(class_exists('qtype_musictheory_note_aural_identify'));
        $this->assertTrue(class_exists('qtype_musictheory_note_aural_write_renderer'));
        $this->assertTrue(class_exists('qtype_musictheory_note_aural_identify_renderer'));
        $this->assertTrue(class_exists('qtype_musictheory_chord_aural_write'));
        $this->assertTrue(class_exists('qtype_musictheory_chord_aural_identify'));
        $this->assertTrue(class_exists('qtype_musictheory_chord_aural_write_renderer'));
        $this->assertTrue(class_exists('qtype_musictheory_chord_aural_identify_renderer'));
    }

    /**
     * The random dictation subtypes must be available.
     */
    public function test_random_dictation_subtypes_available(): void {
        $this->assertTrue(class_exists('qtype_musictheory_rhythm_write_random'));
        $this->assertTrue(class_exists('qtype_musictheory_melody_write_random'));
        $this->assertTrue(class_exists('qtype_musictheory_rhythm_write'));
        $this->assertTrue(class_exists('qtype_musictheory_melody_write'));
    }
}
