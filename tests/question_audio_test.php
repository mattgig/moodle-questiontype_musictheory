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
 * Unit tests for the audio event derivation of the question subtypes.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory_chordquality_write;
use qtype_musictheory_interval_identify;
use qtype_musictheory_interval_write;
use qtype_musictheory_melody_write;
use qtype_musictheory_note_identify;
use qtype_musictheory_note_write;
use qtype_musictheory_rhythm_write;
use qtype_musictheory_scale_identify;
use qtype_musictheory_scale_write;
use qtype_musictheory_strategy_all_or_nothing;
use qtype_musictheory_strategy_chordqualitywrite_allornothing;
use qtype_musictheory_strategy_melody_allornothing;
use qtype_musictheory_strategy_note_allornothing;
use qtype_musictheory_strategy_rhythm_allornothing;
use qtype_musictheory_strategy_scale_creditbynote;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for the audio event derivation of the question subtypes.
 *
 * @covers \qtype_musictheory_note_write
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class question_audio_test extends advanced_testcase {
    /**
     * A note writing question produces a single note event.
     */
    public function test_note_write_audio(): void {
        $question = new qtype_musictheory_note_write(new qtype_musictheory_strategy_note_allornothing());
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = 4;
        $question->musictheory_considerregister = 1;
        $question->musictheory_includealterations = 0;
        $question->musictheory_clef = 'treble';

        $events = $question->get_audio_events();
        $this->assertCount(1, $events);
        $this->assertEquals(60, $events[0]['midi']);
    }

    /**
     * A chord quality writing question produces a chord event.
     */
    public function test_chord_audio(): void {
        $question = new qtype_musictheory_chordquality_write(
            new qtype_musictheory_strategy_chordqualitywrite_allornothing()
        );
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_chordquality = 'major';
        $question->musictheory_clef = 'treble';

        $events = $question->get_audio_events();
        $this->assertCount(1, $events);
        $this->assertIsArray($events[0]['midi']);
        $this->assertCount(3, $events[0]['midi']);
    }

    /**
     * A scale writing question produces a sequence of notes.
     */
    public function test_scale_audio(): void {
        $question = new qtype_musictheory_scale_write(new qtype_musictheory_strategy_scale_creditbynote());
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = 4;
        $question->musictheory_scaletype = 'major';

        $events = $question->get_audio_events();
        $this->assertCount(8, $events);
        $this->assertEquals(0.0, $events[0]['onset']);
        $this->assertEquals(7.0, $events[7]['onset']);
    }

    /**
     * An interval identification question honours the melodic/harmonic mode.
     */
    public function test_interval_audio(): void {
        $question = new qtype_musictheory_interval_identify(new qtype_musictheory_strategy_all_or_nothing());
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = 4;
        $question->musictheory_direction = 'above';
        $question->musictheory_quality = 'M';
        $question->musictheory_size = 3;
        $question->musictheory_intervalplayback = 'melodic';

        $events = $question->get_audio_events();
        $this->assertCount(2, $events);
        $this->assertEquals(60, $events[0]['midi']);
        $this->assertEquals(64, $events[1]['midi']);
        $this->assertEquals(0.0, $events[0]['onset']);
        $this->assertEquals(1.0, $events[1]['onset']);

        $question->musictheory_intervalplayback = 'harmonic';
        $events = $question->get_audio_events();
        $this->assertCount(1, $events);
        $this->assertEquals([60, 64], $events[0]['midi']);
    }

    /**
     * Interval writing playback includes the given note and the answer.
     */
    public function test_interval_write_audio(): void {
        $question = new qtype_musictheory_interval_write(new qtype_musictheory_strategy_all_or_nothing());
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = 4;
        $question->musictheory_direction = 'above';
        $question->musictheory_quality = 'M';
        $question->musictheory_size = 3;
        $question->musictheory_intervalplayback = 'melodic';

        $events = $question->get_audio_events();
        $this->assertCount(2, $events);
        $this->assertEquals(60, $events[0]['midi']);
        $this->assertEquals(64, $events[1]['midi']);

        $question->musictheory_intervalplayback = 'harmonic';
        $events = $question->get_audio_events();
        $this->assertCount(1, $events);
        $this->assertEquals([60, 64], $events[0]['midi']);
    }

    /**
     * A rhythm dictation question produces click events.
     */
    public function test_rhythm_audio(): void {
        $question = new qtype_musictheory_rhythm_write(new qtype_musictheory_strategy_rhythm_allornothing());
        $question->musictheory_rhythmtimesig = '4/4';
        $question->musictheory_rhythm = 'q,q,h';

        $events = $question->get_audio_events();
        $this->assertCount(3, $events);
        $this->assertEquals(0.0, $events[0]['onset']);
        $this->assertEquals(2.0, $events[2]['onset']);
    }

    /**
     * A melody dictation question produces pitched events.
     */
    public function test_melody_audio(): void {
        $question = new qtype_musictheory_melody_write(new qtype_musictheory_strategy_melody_allornothing());
        $question->musictheory_melodytimesig = '4/4';
        $question->musictheory_melody = 'C4:q,D4:q,E4:h';

        $events = $question->get_audio_events();
        $this->assertCount(3, $events);
        $this->assertEquals(60, $events[0]['midi']);
        $this->assertEquals(62, $events[1]['midi']);
    }

    /**
     * Interval identification playback uses the student's named interval.
     */
    public function test_interval_identify_student_response_audio(): void {
        $question = new qtype_musictheory_interval_identify(new qtype_musictheory_strategy_all_or_nothing());
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = 4;
        $question->musictheory_direction = 'above';
        $question->musictheory_quality = 'M';
        $question->musictheory_size = 3;
        $question->musictheory_intervalplayback = 'melodic';

        $events = $question->get_audio_events([
            'musictheory_answer_quality' => 'P',
            'musictheory_answer_size' => '5',
        ]);
        $this->assertCount(2, $events);
        $this->assertEquals(60, $events[0]['midi']);
        $this->assertEquals(67, $events[1]['midi']);
    }

    /**
     * Note identification playback uses the student's named note.
     */
    public function test_note_identify_student_response_audio(): void {
        $question = new qtype_musictheory_note_identify(new qtype_musictheory_strategy_all_or_nothing());
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = 4;
        $question->musictheory_includealterations = 1;
        $question->musictheory_considerregister = 1;

        $events = $question->get_audio_events([
            'musictheory_answer_ltr' => 'D',
            'musictheory_answer_acc' => '#',
            'musictheory_answer_reg' => '5',
        ]);
        $this->assertCount(1, $events);
        $this->assertEquals(75, $events[0]['midi']);
    }

    /**
     * Scale identification playback uses the student's named scale type.
     */
    public function test_scale_identify_student_response_audio(): void {
        $question = new qtype_musictheory_scale_identify(new qtype_musictheory_strategy_scale_creditbynote());
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = 4;
        $question->musictheory_scaletype = 'major';

        $events = $question->get_audio_events([
            'musictheory_answer_tonicletter' => 'C',
            'musictheory_answer_tonicacc' => 'n',
            'musictheory_answer_scaletype' => 'natural',
        ]);
        $this->assertCount(8, $events);
        $this->assertEquals(60, $events[0]['midi']);
        $this->assertEquals(63, $events[2]['midi']);
    }

    /**
     * Partial feedback counts the correct sub-parts.
     */
    public function test_num_parts_right(): void {
        $question = new qtype_musictheory_note_identify(new qtype_musictheory_strategy_all_or_nothing());
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = 4;
        $question->musictheory_includealterations = 0;
        $question->musictheory_considerregister = 1;

        [$parts, $total] = $question->get_num_parts_right([
            'musictheory_answer_ltr' => 'C',
            'musictheory_answer_reg' => '5',
        ]);
        $this->assertEquals(1, $parts);
        $this->assertEquals(2, $total);
    }
}
