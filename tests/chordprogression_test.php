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
 * Unit tests for the chord progression model.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use ChordProgression;
use advanced_testcase;
use qtype_musictheory_strategy_chordprogression_allornothing;
use qtype_musictheory_strategy_chordprogression_creditbyevent;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for the chord progression model and grading.
 *
 * @covers \ChordProgression
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class chordprogression_test extends advanced_testcase {
    /**
     * Parsing, totals and normalisation (notes within a chord are sorted).
     */
    public function test_parse(): void {
        $progression = ChordProgression::parse('4/4', 'C4+E4+G4:q,F4+A4+C5:h');
        $this->assertNotNull($progression);
        $this->assertEqualsWithDelta(3.0, $progression->get_total_beats(), 0.0001);
        $this->assertEquals('Cn4+En4+Gn4:q,Fn4+An4+Cn5:h', $progression->to_string());

        // A single note is a one-note chord.
        $line = ChordProgression::parse('4/4', 'C4:q,D4:q,E4:q,F4:q');
        $this->assertNotNull($line);
        $this->assertEqualsWithDelta(4.0, $line->get_total_beats(), 0.0001);

        $this->assertNull(ChordProgression::parse('4/4', 'C4+E4:q,H4:h'));
        $this->assertNull(ChordProgression::parse('4/4', 'C4:zz'));
        $this->assertNull(ChordProgression::parse('4/4', ''));
    }

    /**
     * Rests are parsed.
     */
    public function test_rests(): void {
        $progression = ChordProgression::parse('4/4', 'C4+E4+G4:q,R:q,F4+A4+C5:h');
        $this->assertNotNull($progression);
        $events = $progression->get_events();
        $this->assertTrue($events[1]['rest']);
    }

    /**
     * Tuplets are supported in the duration.
     */
    public function test_tuplets(): void {
        $progression = ChordProgression::parse('4/4', 'C4+E4+G4:e*2/3,C4+E4+G4:e*2/3,C4+E4+G4:e*2/3,F4+A4+C5:q');
        $this->assertNotNull($progression);
        $this->assertEqualsWithDelta(2.0, $progression->get_total_beats(), 0.0001);
    }

    /**
     * Comparison is order independent within a chord.
     */
    public function test_compare(): void {
        $a = ChordProgression::parse('4/4', 'C4+E4+G4:q,F4+A4+C5:h');
        $b = ChordProgression::parse('4/4', 'G4+C4+E4:q,A4+C5+F4:h');
        $c = ChordProgression::parse('4/4', 'C4+E4+G4:q,F4+A4+C5:q');
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
        $this->assertEquals(1, $a->count_matching_events($c));
    }

    /**
     * Audio events sound the notes of each chord together.
     */
    public function test_audio_events(): void {
        $progression = ChordProgression::parse('4/4', 'C4+E4+G4:q,R:q');
        $events = $progression->audio_events();
        $this->assertCount(1, $events);
        $this->assertEquals([60, 64, 67], $events[0]['midi']);
        $this->assertEquals(0.0, $events[0]['onset']);
    }

    /**
     * Grading strategies.
     */
    public function test_grading(): void {
        $allornothing = new qtype_musictheory_strategy_chordprogression_allornothing();
        [$fraction] = $allornothing->grade(
            ['answer' => 'C4+E4+G4:q,F4+A4+C5:h'],
            ['answer' => 'C4+E4+G4:q,F4+A4+C5:h']
        );
        $this->assertEquals(1, $fraction);

        $partial = new qtype_musictheory_strategy_chordprogression_creditbyevent();
        [$fraction] = $partial->grade(
            ['answer' => 'C4+E4+G4:q,G4+B4+D5:h'],
            ['answer' => 'C4+E4+G4:q,F4+A4+C5:h']
        );
        $this->assertEqualsWithDelta(0.5, $fraction, 0.0001);
    }
}
