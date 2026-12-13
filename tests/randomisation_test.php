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
 * Unit tests for the random material generators.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use Melody;
use Rhythm;
use advanced_testcase;
use qtype_musictheory_randomiser;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for the random material generators.
 *
 * @covers \qtype_musictheory_randomiser
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class randomisation_test extends advanced_testcase {
    /**
     * Target beat calculation.
     */
    public function test_target_beats(): void {
        $this->assertEqualsWithDelta(4.0, qtype_musictheory_randomiser::target_beats('4/4', 1), 0.0001);
        $this->assertEqualsWithDelta(8.0, qtype_musictheory_randomiser::target_beats('4/4', 2), 0.0001);
        $this->assertEqualsWithDelta(3.0, qtype_musictheory_randomiser::target_beats('6/8', 1), 0.0001);
    }

    /**
     * A generated rhythm fills the requested measures exactly.
     */
    public function test_random_rhythm(): void {
        for ($i = 0; $i < 20; $i++) {
            $body = qtype_musictheory_randomiser::get_random_rhythm('4/4', 1);
            $rhythm = Rhythm::parse('4/4', $body);
            $this->assertNotNull($rhythm, 'Generated rhythm did not parse: ' . $body);
            $this->assertEqualsWithDelta(4.0, $rhythm->get_total_beats(), 0.0001);
        }
    }

    /**
     * Generated rhythms fill simple and compound meters exactly.
     */
    public function test_random_rhythm_meters(): void {
        foreach (['4/4' => 4.0, '3/4' => 3.0, '2/4' => 2.0, '6/8' => 3.0] as $timesig => $beats) {
            for ($i = 0; $i < 10; $i++) {
                $body = qtype_musictheory_randomiser::get_random_rhythm($timesig, 1);
                $rhythm = Rhythm::parse($timesig, $body);
                $this->assertNotNull($rhythm, "Invalid rhythm for $timesig: $body");
                $this->assertEqualsWithDelta($beats, $rhythm->get_total_beats(), 0.0001);
            }
        }
    }

    /**
     * Restricted random rhythms use only the allowed durations.
     */
    public function test_random_rhythm_with_allowed_durations(): void {
        $allowed = ['q', 'e'];
        for ($i = 0; $i < 10; $i++) {
            $body = qtype_musictheory_randomiser::get_random_rhythm('4/4', 1, $allowed);
            $rhythm = Rhythm::parse('4/4', $body);
            $this->assertNotNull($rhythm, 'Generated rhythm did not parse: ' . $body);
            $this->assertEqualsWithDelta(4.0, $rhythm->get_total_beats(), 0.0001);
            foreach ($rhythm->get_tokens() as $token) {
                $duration = (substr($token, 0, 1) === 'r') ? substr($token, 1) : $token;
                $this->assertContains($duration, $allowed, 'Unexpected duration ' . $token . ' in ' . $body);
            }
        }
    }

    /**
     * Restricting random rhythms to whole notes produces a whole-note measure.
     */
    public function test_random_rhythm_allows_longer_values(): void {
        $body = qtype_musictheory_randomiser::get_random_rhythm('4/4', 1, ['w']);
        $this->assertEquals('w', $body);
    }

    /**
     * A generated melody fills the requested measures exactly.
     */
    public function test_random_melody(): void {
        for ($i = 0; $i < 20; $i++) {
            $body = qtype_musictheory_randomiser::get_random_melody('4/4', 1, 'treble');
            $melody = Melody::parse('4/4', $body);
            $this->assertNotNull($melody, 'Generated melody did not parse: ' . $body);
            $this->assertEqualsWithDelta(4.0, $melody->get_total_beats(), 0.0001);
        }
    }
}
