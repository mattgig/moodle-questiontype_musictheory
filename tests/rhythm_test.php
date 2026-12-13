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
 * Unit tests for the rhythm model.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use Rhythm;
use advanced_testcase;
use qtype_musictheory_strategy_rhythm_allornothing;
use qtype_musictheory_strategy_rhythm_creditbynote;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for the rhythm model and grading.
 *
 * @covers \Rhythm
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rhythm_test extends advanced_testcase {
    /**
     * Token durations.
     */
    public function test_token_beats(): void {
        $this->assertEqualsWithDelta(4.0, Rhythm::token_beats('w'), 0.0001);
        $this->assertEqualsWithDelta(1.0, Rhythm::token_beats('q'), 0.0001);
        $this->assertEqualsWithDelta(3.0, Rhythm::token_beats('h.'), 0.0001);
        $this->assertEqualsWithDelta(0.5, Rhythm::token_beats('re'), 0.0001);
        $this->assertEqualsWithDelta(0.25, Rhythm::token_beats('s'), 0.0001);
        $this->assertNull(Rhythm::token_beats('z'));

        // Tuplets.
        $this->assertEqualsWithDelta(1 / 3, Rhythm::token_beats('e*2/3'), 0.0001);
        $this->assertEqualsWithDelta(2 / 3, Rhythm::token_beats('q*2/3'), 0.0001);
        $this->assertEqualsWithDelta(1.5, Rhythm::token_beats('q*3/2'), 0.0001);
        $this->assertEqualsWithDelta(1 / 3, Rhythm::token_beats('re*2/3'), 0.0001);
        $this->assertEqualsWithDelta(1.0, Rhythm::token_beats('q.*2/3'), 0.0001);
        $this->assertEquals([2, 3], Rhythm::token_tuplet('e*2/3'));
        $this->assertEquals(3, Rhythm::token_tuplet_count('e*2/3'));
        $this->assertNull(Rhythm::token_tuplet('e'));
        $this->assertNull(Rhythm::token_beats('e*2'));
    }

    /**
     * Parsing and totals.
     */
    public function test_parse(): void {
        $rhythm = Rhythm::parse('4/4', 'q,q,h');
        $this->assertNotNull($rhythm);
        $this->assertEqualsWithDelta(4.0, $rhythm->get_total_beats(), 0.0001);
        $this->assertEquals('q,q,h', $rhythm->to_string());
        $this->assertNull(Rhythm::parse('4/4', 'q,q,z'));
        $this->assertNull(Rhythm::parse('4/4', ''));

        $tuplets = Rhythm::parse('4/4', 'e*2/3,e*2/3,e*2/3,q');
        $this->assertNotNull($tuplets);
        $this->assertEqualsWithDelta(2.0, $tuplets->get_total_beats(), 0.0001);
    }

    /**
     * Equality and matching events.
     */
    public function test_compare(): void {
        $a = Rhythm::parse('4/4', 'q,q,h');
        $b = Rhythm::parse('4/4', 'q,q,h');
        $c = Rhythm::parse('4/4', 'q,q,q');
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
        $this->assertEquals(2, $a->count_matching_events($c));
    }

    /**
     * Onsets ignore rests and the written duration of the final note.
     */
    public function test_onsets(): void {
        $a = Rhythm::parse('4/4', 'q,q,h');
        $b = Rhythm::parse('4/4', 'q,q,q');
        $c = Rhythm::parse('4/4', 'q,rq,h');
        $d = Rhythm::parse('4/4', 'q,h,q');

        $this->assertEquals([0.0, 1.0, 2.0], $a->get_onset_positions());
        // A shorter final note is still the same heard rhythm.
        $this->assertTrue($a->equals_onsets($b));
        // A rest where a note is held does not produce an onset.
        $this->assertEquals([0.0, 2.0], $c->get_onset_positions());
        $this->assertFalse($a->equals_onsets($c));

        $this->assertEquals(2, $a->count_matching_onsets($d));
        $this->assertTrue($a->equals_onsets(Rhythm::parse('4/4', 'q,q,q')));

        // Tuplets produce fractional onsets that compare with a tolerance.
        $tuplet = Rhythm::parse('4/4', 'e*2/3,e*2/3,e*2/3,h');
        $this->assertEqualsWithDelta(1.0, $tuplet->get_onset_positions()[3], 0.0001);
    }

    /**
     * Audio events are produced for non-rest tokens.
     */
    public function test_audio_events(): void {
        $rhythm = Rhythm::parse('4/4', 'q,rq,h');
        $events = $rhythm->audio_events();
        $this->assertCount(2, $events);
        $this->assertEquals(0.0, $events[0]['onset']);
        $this->assertEquals(2.0, $events[1]['onset']);
    }

    /**
     * Grading strategies compare onsets, not written durations.
     */
    public function test_grading(): void {
        $allornothing = new qtype_musictheory_strategy_rhythm_allornothing();
        [$fraction] = $allornothing->grade(
            ['answer' => 'q,q,h'],
            ['answer' => 'q,q,h']
        );
        $this->assertEquals(1, $fraction);

        // A different final duration describes the same heard rhythm.
        [$fraction] = $allornothing->grade(
            ['answer' => 'q,q,q'],
            ['answer' => 'q,q,h']
        );
        $this->assertEquals(1, $fraction);

        // A wrong onset fails.
        [$fraction] = $allornothing->grade(
            ['answer' => 'q,h,q'],
            ['answer' => 'q,q,h']
        );
        $this->assertEquals(0, $fraction);

        $partial = new qtype_musictheory_strategy_rhythm_creditbynote();
        [$fraction] = $partial->grade(
            ['answer' => 'q,q,q'],
            ['answer' => 'q,q,h']
        );
        $this->assertEqualsWithDelta(1, $fraction, 0.0001);

        [$fraction] = $partial->grade(
            ['answer' => 'q,h,q'],
            ['answer' => 'q,q,h']
        );
        $this->assertEqualsWithDelta(2 / 3, $fraction, 0.0001);

        // An extra note counts against the total.
        [$fraction] = $partial->grade(
            ['answer' => 'q,q,q,q'],
            ['answer' => 'q,q,h']
        );
        $this->assertEqualsWithDelta(3 / 4, $fraction, 0.0001);
    }
}
