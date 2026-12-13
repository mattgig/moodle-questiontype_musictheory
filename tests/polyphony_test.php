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
 * Unit tests for the polyphony model and grading.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use Polyphony;
use advanced_testcase;
use qtype_musictheory_strategy_polyphony_allornothing;
use qtype_musictheory_strategy_polyphony_creditbyevent;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for the polyphony model and grading.
 *
 * @covers \Polyphony
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class polyphony_test extends advanced_testcase {
    /**
     * Parsing requires at least two valid voices.
     */
    public function test_parse(): void {
        $polyphony = Polyphony::parse('4/4', "Cn4:q,Dn4:q,En4:h\nCn4:h,Gn4:h");
        $this->assertNotNull($polyphony);
        $this->assertEquals(2, $polyphony->get_voice_count());
        $this->assertEqualsWithDelta(4.0, $polyphony->get_total_beats(), 0.0001);

        $this->assertNull(Polyphony::parse('4/4', 'Cn4:q,Dn4:q,En4:h'));
        $this->assertNull(Polyphony::parse('4/4', "Cn4:q\nnot-a-note"));
        $this->assertNull(Polyphony::parse('4/4', ''));
    }

    /**
     * Equality and audio events span all voices.
     */
    public function test_compare_and_audio(): void {
        $a = Polyphony::parse('4/4', "Cn4:q,Dn4:q,En4:q,Fn4:q\nCn4:h,Gn4:h");
        $b = Polyphony::parse('4/4', "Cn4:q,Dn4:q,En4:q,Fn4:q\nCn4:h,Gn4:h");
        $c = Polyphony::parse('4/4', "Cn4:q,Dn4:q,En4:q,Fn4:q\nCn4:h,An4:h");
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
        $this->assertCount(6, $a->audio_events());
    }

    /**
     * Voices may be entered in any order.
     */
    public function test_unordered_matching(): void {
        $a = Polyphony::parse('4/4', "Cn4:q,Dn4:q,En4:h\nCn4:h,Gn4:h");
        $b = Polyphony::parse('4/4', "Cn4:h,Gn4:h\nCn4:q,Dn4:q,En4:h");
        $this->assertTrue(Polyphony::equals_unordered($a->get_voices(), $b->get_voices()));
        [$matches, $total] = Polyphony::best_matching($a->get_voices(), $b->get_voices());
        $this->assertEquals(5, $matches);
        $this->assertEquals(5, $total);
    }

    /**
     * Grading strategies compare every voice independently of its order.
     */
    public function test_grading(): void {
        $correct = [
            'answer0' => 'Cn4:q,Dn4:q,En4:q,Fn4:q',
            'answer1' => 'Cn4:h,Gn4:h',
        ];
        $response = $correct;

        $allornothing = new qtype_musictheory_strategy_polyphony_allornothing();
        [$fraction] = $allornothing->grade($response, $correct);
        $this->assertEquals(1, $fraction);

        // Swapping the voices is still a correct answer.
        $swapped = [
            'answer0' => $correct['answer1'],
            'answer1' => $correct['answer0'],
        ];
        [$fraction] = $allornothing->grade($swapped, $correct);
        $this->assertEquals(1, $fraction);

        $response['answer1'] = 'Cn4:h,An4:h';
        [$fraction] = $allornothing->grade($response, $correct);
        $this->assertEquals(0, $fraction);

        $partial = new qtype_musictheory_strategy_polyphony_creditbyevent();
        [$fraction] = $partial->grade($response, $correct);
        $this->assertEqualsWithDelta(5 / 6, $fraction, 0.0001);

        [$fraction] = $partial->grade($swapped, $correct);
        $this->assertEqualsWithDelta(1, $fraction, 0.0001);
    }
}
