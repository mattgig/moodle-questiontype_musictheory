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
 * Unit tests for the melody model.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use Melody;
use advanced_testcase;
use qtype_musictheory_strategy_melody_allornothing;
use qtype_musictheory_strategy_melody_creditbynote;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for the melody model and grading.
 *
 * @covers \Melody
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class melody_test extends advanced_testcase {
    /**
     * Pitch to MIDI.
     */
    public function test_pitch_to_midi(): void {
        $this->assertEquals(60, Melody::pitch_to_midi('C', 'n', 4));
        $this->assertEquals(61, Melody::pitch_to_midi('C', '#', 4));
        $this->assertEquals(66, Melody::pitch_to_midi('F', '#', 4));
    }

    /**
     * Parsing, totals and normalisation.
     */
    public function test_parse(): void {
        $melody = Melody::parse('4/4', 'C4:q,D4:q,E4:h');
        $this->assertNotNull($melody);
        $this->assertEqualsWithDelta(4.0, $melody->get_total_beats(), 0.0001);
        $this->assertEquals('Cn4:q,Dn4:q,En4:h', $melody->to_string());

        $this->assertNull(Melody::parse('4/4', 'C4:x'));
        $this->assertNull(Melody::parse('4/4', 'H4:q'));
        $this->assertNull(Melody::parse('4/4', ''));

        // Tuplets.
        $tuplets = Melody::parse('4/4', 'C4:e*2/3,D4:e*2/3,E4:e*2/3,F4:q');
        $this->assertNotNull($tuplets);
        $this->assertEqualsWithDelta(2.0, $tuplets->get_total_beats(), 0.0001);
        $this->assertEquals('Cn4:e*2/3,Dn4:e*2/3,En4:e*2/3,Fn4:q', $tuplets->to_string());
    }

    /**
     * Rests are parsed.
     */
    public function test_rests(): void {
        $melody = Melody::parse('4/4', 'C4:q,R:q,E4:h');
        $this->assertNotNull($melody);
        $events = $melody->get_events();
        $this->assertTrue($events[1]['rest']);
    }

    /**
     * Comparison and matching.
     */
    public function test_compare(): void {
        $a = Melody::parse('4/4', 'C4:q,D4:q,E4:h');
        $b = Melody::parse('4/4', 'C4:q,D4:q,E4:h');
        $c = Melody::parse('4/4', 'C4:q,D4:q,F4:h');
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
        $this->assertEquals(2, $a->count_matching_events($c));
    }

    /**
     * Audio events skip rests.
     */
    public function test_audio_events(): void {
        $melody = Melody::parse('4/4', 'C4:q,R:q,E4:h');
        $events = $melody->audio_events();
        $this->assertCount(2, $events);
        $this->assertEquals(60, $events[0]['midi']);
        $this->assertEquals(2.0, $events[1]['onset']);
    }

    /**
     * Grading strategies.
     */
    public function test_grading(): void {
        $allornothing = new qtype_musictheory_strategy_melody_allornothing();
        [$fraction] = $allornothing->grade(
            ['answer' => 'C4:q,D4:q,E4:h'],
            ['answer' => 'C4:q,D4:q,E4:h']
        );
        $this->assertEquals(1, $fraction);

        $partial = new qtype_musictheory_strategy_melody_creditbynote();
        [$fraction] = $partial->grade(
            ['answer' => 'C4:q,D4:q,F4:h'],
            ['answer' => 'C4:q,D4:q,E4:h']
        );
        $this->assertEqualsWithDelta(2 / 3, $fraction, 0.0001);
    }
}
