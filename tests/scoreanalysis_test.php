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
 * Unit tests for score-analysis questions.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory_score_analysis;
use qtype_musictheory_strategy_scoreanalysis_creditbymark;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');
require_once($CFG->dirroot . '/question/type/musictheory/questiontype.php');

/**
 * Unit tests for score-analysis questions.
 *
 * @covers \qtype_musictheory_score_analysis
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scoreanalysis_test extends advanced_testcase {
    /**
     * Builds a question with two task groups.
     *
     * @return qtype_musictheory_score_analysis
     */
    private function make_question(): qtype_musictheory_score_analysis {
        $question = new qtype_musictheory_score_analysis(
            new qtype_musictheory_strategy_scoreanalysis_creditbymark()
        );
        $question->musictheory_scoreabc = "X:1\nM:4/4\nL:1/4\nK:C\nC D E F|";
        $question->musictheory_scoretasks = [
            'version' => 1,
            'tasks' => [
                [
                    'id' => 't1',
                    'prompt' => 'Name the marked notes.',
                    'color' => '#f5a3b8',
                    'targetKind' => 'note',
                    'answerType' => 'select',
                    'choices' => ['C', 'D', 'E', 'F'],
                    'marks' => [
                        [
                            'id' => 'm1',
                            'targets' => [['startChar' => 20, 'endChar' => 21, 'kind' => 'note']],
                            'correct' => ['C'],
                        ],
                        [
                            'id' => 'm2',
                            'targets' => [['startChar' => 22, 'endChar' => 23, 'kind' => 'note']],
                            'correct' => ['D', 'Re'],
                        ],
                    ],
                ],
                [
                    'id' => 't2',
                    'prompt' => 'Name the marked rhythm.',
                    'color' => '#8ecae6',
                    'targetKind' => 'rhythm',
                    'answerType' => 'text',
                    'choices' => [],
                    'marks' => [
                        [
                            'id' => 'm3',
                            'targets' => [['startChar' => 24, 'endChar' => 25, 'kind' => 'note']],
                            'correct' => ['Viertel'],
                        ],
                    ],
                ],
            ],
        ];
        return $question;
    }

    /**
     * Correct responses are keyed by mark id.
     */
    public function test_correct_response(): void {
        $question = $this->make_question();
        $correct = json_decode($question->get_correct_response()['answer'], true);
        $this->assertSame('C', $correct['m1']);
        $this->assertSame('D', $correct['m2']);
        $this->assertSame('Viertel', $correct['m3']);

        $map = $question->get_correct_answer_map();
        $this->assertSame(['D', 'Re'], $map['m2']);
    }

    /**
     * Student answers are normalised and graded per mark.
     */
    public function test_grading_and_normalisation(): void {
        $question = $this->make_question();
        $response = ['answer' => json_encode([
            'm1' => ' c ',
            'm2' => 'RE',
            'm3' => '  viertel ',
        ])];
        [$fraction] = $question->grade_response($response);
        $this->assertEqualsWithDelta(1, $fraction, 0.0001);

        $response = ['answer' => json_encode([
            'm1' => 'D',
            'm2' => 'D',
            'm3' => 'Achtel',
        ])];
        [$fraction] = $question->grade_response($response);
        $this->assertEqualsWithDelta(1 / 3, $fraction, 0.0001);

        $this->assertTrue(qtype_musictheory_score_analysis::answer_matches('  RE ', ['Re', 'D']));
    }

    /**
     * Incomplete responses are detected.
     */
    public function test_completeness(): void {
        $question = $this->make_question();
        $this->assertFalse($question->is_complete_response(['answer' => json_encode(['m1' => 'C'])]));
        $this->assertTrue($question->is_complete_response(['answer' => json_encode([
            'm1' => 'C',
            'm2' => 'D',
            'm3' => 'Viertel',
        ])]));
    }

    /**
     * ABC and tasks survive an options XML round trip.
     */
    public function test_options_xml_round_trip(): void {
        $qtype = new \qtype_musictheory();
        $tasks = [
            'version' => 1,
            'tasks' => [[
                'id' => 't1',
                'prompt' => 'Name the notes.',
                'color' => '#f5a3b8',
                'targetKind' => 'note',
                'answerType' => 'text',
                'choices' => [],
                'marks' => [[
                    'id' => 'm1',
                    'targets' => [['startChar' => 10, 'endChar' => 11, 'kind' => 'note']],
                    'correct' => ['C'],
                ]],
            ]],
        ];
        $source = (object) [
            'musictheory_scoreabc' => "X:1\nK:C\nC D E F|",
            'musictheory_scoretasks' => $tasks,
        ];
        $xml = $qtype->get_options_xml($source, 'score-analysis');

        $target = (object) ['musictheory_optionsxml' => $xml];
        $qtype->initialise_options_from_xml($target);

        $this->assertSame("X:1\nK:C\nC D E F|", $target->musictheory_scoreabc);
        $this->assertSame('t1', $target->musictheory_scoretasks['tasks'][0]['id']);
        $this->assertSame('C', $target->musictheory_scoretasks['tasks'][0]['marks'][0]['correct'][0]);
    }
    /**
     * Correct answers are omitted from the student render data unless requested.
     */
    public function test_render_tasks_hide_correct_answers(): void {
        $question = $this->make_question();
        $student = $question->get_render_tasks(false);
        $this->assertArrayNotHasKey('correct', $student[0]['marks'][0]);
        $this->assertSame('1.1', $student[0]['marks'][0]['label']);

        $review = $question->get_render_tasks(true);
        $this->assertSame(['C'], $review[0]['marks'][0]['correct']);
    }
}
