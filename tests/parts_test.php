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
 * Unit tests for partial feedback (get_num_parts_right).
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory_chordprogression_write;
use qtype_musictheory_chordquality_identify;
use qtype_musictheory_harmonicfunction_identify;
use qtype_musictheory_interval_identify;
use qtype_musictheory_melody_write;
use qtype_musictheory_rhythm_write;
use qtype_musictheory_scale_identify;
use qtype_musictheory_strategy_all_or_nothing;
use qtype_musictheory_strategy_chordprogression_allornothing;
use qtype_musictheory_strategy_melody_allornothing;
use qtype_musictheory_strategy_rhythm_allornothing;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for partial feedback (get_num_parts_right).
 *
 * @covers \qtype_musictheory_question
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class parts_test extends advanced_testcase {
    /**
     * Interval identification has two parts.
     */
    public function test_interval_parts(): void {
        $q = new qtype_musictheory_interval_identify(new qtype_musictheory_strategy_all_or_nothing());
        $q->musictheory_quality = 'M';
        $q->musictheory_size = 3;
        [$parts, $total] = $q->get_num_parts_right([
            'musictheory_answer_quality' => 'M',
            'musictheory_answer_size' => '5',
        ]);
        $this->assertEquals(1, $parts);
        $this->assertEquals(2, $total);
    }

    /**
     * Scale identification has three parts.
     */
    public function test_scale_parts(): void {
        $q = new qtype_musictheory_scale_identify(new qtype_musictheory_strategy_all_or_nothing());
        $q->musictheory_givennoteletter = 'C';
        $q->musictheory_givennoteaccidental = 'n';
        $q->musictheory_scaletype = 'major';
        [$parts, $total] = $q->get_num_parts_right([
            'musictheory_answer_tonicletter' => 'C',
            'musictheory_answer_tonicacc' => '#',
            'musictheory_answer_scaletype' => 'major',
        ]);
        $this->assertEquals(2, $parts);
        $this->assertEquals(3, $total);
    }

    /**
     * Chord quality identification has three parts.
     */
    public function test_chord_parts(): void {
        $q = new qtype_musictheory_chordquality_identify(new qtype_musictheory_strategy_all_or_nothing());
        $q->musictheory_givennoteletter = 'C';
        $q->musictheory_givennoteaccidental = 'n';
        $q->musictheory_chordquality = 'major';
        [$parts, $total] = $q->get_num_parts_right([
            'musictheory_answer_rootletter' => 'C',
            'musictheory_answer_rootacc' => 'n',
            'musictheory_answer_chordquality' => 'minor',
        ]);
        $this->assertEquals(2, $parts);
        $this->assertEquals(3, $total);
    }

    /**
     * Harmonic function identification has two parts by default.
     */
    public function test_harmonicfunction_parts(): void {
        $q = new qtype_musictheory_harmonicfunction_identify(new qtype_musictheory_strategy_all_or_nothing());
        $q->musictheory_hfidentifyresponsetypes = ['diatonictriad'];
        $q->musictheory_hfprimary = 'V';
        $q->musictheory_hfinvext = '6';
        [$parts, $total] = $q->get_num_parts_right([
            'musictheory_answer_hfprimary' => 'V',
            'musictheory_answer_hfinvext' => '64',
        ]);
        $this->assertEquals(1, $parts);
        $this->assertEquals(2, $total);
    }

    /**
     * Rhythm dictation counts matching note onsets.
     */
    public function test_rhythm_parts(): void {
        $q = new qtype_musictheory_rhythm_write(new qtype_musictheory_strategy_rhythm_allornothing());
        $q->musictheory_rhythmtimesig = '4/4';
        $q->musictheory_rhythm = 'q,q,h';

        // A different final duration describes the same heard rhythm.
        [$parts, $total] = $q->get_num_parts_right(['answer' => 'q,q,q']);
        $this->assertEquals(3, $parts);
        $this->assertEquals(3, $total);

        // A misplaced onset is not counted.
        [$parts, $total] = $q->get_num_parts_right(['answer' => 'q,h,q']);
        $this->assertEquals(2, $parts);
        $this->assertEquals(3, $total);
    }

    /**
     * Melody dictation counts matching events.
     */
    public function test_melody_parts(): void {
        $q = new qtype_musictheory_melody_write(new qtype_musictheory_strategy_melody_allornothing());
        $q->musictheory_melodytimesig = '4/4';
        $q->musictheory_melody = 'C4:q,D4:q,E4:h';
        [$parts, $total] = $q->get_num_parts_right(['answer' => 'C4:q,D4:q,F4:h']);
        $this->assertEquals(2, $parts);
        $this->assertEquals(3, $total);
    }

    /**
     * Chord progression dictation counts matching events.
     */
    public function test_chordprogression_parts(): void {
        $q = new qtype_musictheory_chordprogression_write(
            new qtype_musictheory_strategy_chordprogression_allornothing()
        );
        $q->musictheory_chordprogressiontimesig = '4/4';
        $q->musictheory_chordprogression = 'C4+E4+G4:q,F4+A4+C5:q,G4+B4+D5:h';
        [$parts, $total] = $q->get_num_parts_right(
            ['answer' => 'C4+E4+G4:q,F4+A4+C5:q,B4+D5+G5:h']
        );
        $this->assertEquals(2, $parts);
        $this->assertEquals(3, $total);
    }
}
