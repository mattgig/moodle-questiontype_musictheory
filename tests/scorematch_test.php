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
 * Unit tests for score-matching questions.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory_score_match;
use qtype_musictheory_strategy_scorematch_creditbyprompt;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');
require_once($CFG->dirroot . '/question/type/musictheory/questiontype.php');

/**
 * Unit tests for score-matching questions.
 *
 * @covers \qtype_musictheory_score_match
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scorematch_test extends advanced_testcase {
    /**
     * Builds a score-matching question.
     *
     * @return qtype_musictheory_score_match
     */
    private function make_question(): qtype_musictheory_score_match {
        $question = new qtype_musictheory_score_match(
            new qtype_musictheory_strategy_scorematch_creditbyprompt()
        );
        $question->musictheory_scorematch = [
            'mode' => 'single-score',
            'score' => "X:1\nM:4/4\nL:1/4\nK:C\nC D E F|G A B c|",
            'regions' => [
                ['id' => 'r1', 'label' => 'A', 'type' => 'measure', 'fromMeasure' => 1, 'toMeasure' => 1],
                ['id' => 'r2', 'label' => 'B', 'type' => 'measure', 'fromMeasure' => 2, 'toMeasure' => 2],
            ],
            'options' => [],
            'prompts' => [
                ['id' => 'p1', 'label' => 'Clip 1', 'audio' => ['fromMeasure' => 1, 'toMeasure' => 1],
                    'correct' => ['r1']],
                ['id' => 'p2', 'label' => 'Clip 2', 'audio' => ['fromMeasure' => 2, 'toMeasure' => 2],
                    'correct' => ['r2', 'r3']],
            ],
            'shufflePrompts' => true,
            'shuffleOptions' => true,
        ];
        return $question;
    }

    /**
     * Missing prompt labels use the localized default.
     */
    public function test_default_prompt_label_is_localized(): void {
        $question = $this->make_question();
        $data = $question->musictheory_scorematch;
        $data['prompts'] = [['id' => 'p1', 'audio' => ['fromMeasure' => 1, 'toMeasure' => 1]]];
        $question->musictheory_scorematch = $data;
        $prompts = $question->get_prompts();
        $this->assertSame(
            get_string('scorematch_clipn', 'qtype_musictheory', 1),
            $prompts[0]['label']
        );
    }

    /**
     * Correct response is a student-format JSON string.
     */
    public function test_correct_response(): void {
        $question = $this->make_question();
        $correct = json_decode($question->get_correct_response()['answer'], true);
        $this->assertSame('r1', $correct['p1']);
        $this->assertSame('r2', $correct['p2']);
        $this->assertSame(['r2', 'r3'], $question->get_correct_answer_map()['p2']);
    }

    /**
     * Grading awards partial credit per correct prompt.
     */
    public function test_grading(): void {
        $question = $this->make_question();
        $response = ['answer' => json_encode(['p1' => 'r1', 'p2' => 'r3'])];
        [$fraction] = $question->grade_response($response);
        $this->assertEqualsWithDelta(1, $fraction, 0.0001);

        $response = ['answer' => json_encode(['p1' => 'r2', 'p2' => 'r3'])];
        [$fraction] = $question->grade_response($response);
        $this->assertEqualsWithDelta(0.5, $fraction, 0.0001);

        $this->assertSame([1, 2], $question->get_num_parts_right($response));
    }

    /**
     * Completeness enforces one-to-one matching.
     */
    public function test_completeness_and_duplicates(): void {
        $question = $this->make_question();
        $this->assertTrue($question->is_complete_response(['answer' => json_encode([
            'p1' => 'r1',
            'p2' => 'r2',
        ])]));
        $this->assertFalse($question->is_complete_response(['answer' => json_encode([
            'p1' => 'r1',
            'p2' => 'r1',
        ])]));
        $this->assertFalse($question->is_complete_response(['answer' => json_encode(['p1' => 'r1'])]));
    }

    /**
     * Student render data hides correct targets unless review is requested.
     */
    public function test_render_data(): void {
        $question = $this->make_question();
        $student = $question->get_render_data(false);
        $this->assertSame('single-score', $student['mode']);
        $this->assertArrayNotHasKey('correct', $student['prompts'][0]);
        $this->assertTrue($student['shufflePrompts']);

        $review = $question->get_render_data(true);
        $this->assertSame(['r1'], $review['prompts'][0]['correct']);
    }

    /**
     * Score-match options survive an XML round trip.
     */
    public function test_options_xml_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $source = (object) [
            'musictheory_scorematchdata' => json_encode($this->make_question()->musictheory_scorematch),
        ];
        $xml = $qtype->get_options_xml($source, 'score-match');
        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);
        $this->assertSame('single-score', $target->musictheory_scorematch['mode']);
        $this->assertSame('r1', $target->musictheory_scorematch['prompts'][0]['correct'][0]);
    }
}
