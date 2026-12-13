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
 * Score analysis renderer.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders score-analysis questions.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_score_analysis_renderer extends qtype_musictheory_renderer {
    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $inputname = $qa->get_qt_field_name('answer');
        $containerid = 'musictheory_scoreanalysis_' . str_replace(':', '-', $inputname);
        $initialanswer = $qa->get_last_qt_var('answer');
        $showcorrect = !empty($options->rightanswer);

        $moduleparams = [
            'inputname' => $inputname,
            'containerid' => $containerid,
            'questiontextid' => $this->question_text_id($qa),
            'abc' => (string) $question->musictheory_scoreabc,
            'tasks' => $question->get_render_tasks($showcorrect),
            'initialanswer' => (string) $initialanswer,
            'readonly' => !empty($options->readonly),
            'showcorrect' => $showcorrect,
            'hideplayback' => !empty($question->musictheory_useembeddedaudio),
            'strscore' => get_string('score', 'qtype_musictheory'),
            'strplayscore' => get_string('score_play', 'qtype_musictheory'),
            'strstopscore' => get_string('score_stop', 'qtype_musictheory'),
            'strtasks' => get_string('score_task_groups', 'qtype_musictheory'),
            'strmissingmark' => get_string('score_mark_unresolved', 'qtype_musictheory'),
            'straberror' => get_string('score_abc_error', 'qtype_musictheory'),
            'strcorrect' => get_string('correct', 'qtype_musictheory'),
            'strincorrect' => get_string('incorrect', 'qtype_musictheory'),
            'stranswer' => get_string('answer', 'qtype_musictheory'),
        ];

        $this->page->requires->js_call_amd('qtype_musictheory/scorequestion', 'init', [$containerid]);

        $inputattributes = [
            'type' => 'hidden',
            'name' => $inputname,
            'value' => $initialanswer,
            'id' => $inputname,
        ];

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag(
            'div',
            $questiontext,
            ['class' => 'qtext', 'id' => $this->question_text_id($qa)]
        );
        $result .= html_writer::tag(
            'div',
            html_writer::empty_tag('input', $inputattributes),
            ['class' => 'ablock']
        );
        $result .= html_writer::tag('div', '', [
            'id' => $containerid,
            'class' => 'ablock musictheory-scoreanalysis',
            'data-musictheory-params' => json_encode($moduleparams),
        ]);

        if ($qa->get_state() == question_state::$invalid) {
            $result .= html_writer::nonempty_tag(
                'div',
                $question->get_validation_error(['answer' => $initialanswer]),
                ['class' => 'validationerror']
            );
        }

        return $result;
    }

    /**
     * Handles the show notation prompt operation.
     *
     * @return bool The result.
     */
    protected function show_notation_prompt(): bool {
        return false;
    }

    /**
     * Handles the prompt control operation.
     *
     * @return string The result.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    protected function prompt_control(question_attempt $qa, question_display_options $options): string {
        return '';
    }

    /**
     * Handles the correct response operation.
     *
     * @param question_attempt $qa The parameter value.
     */
    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $tasks = $question->get_render_tasks(true);
        $items = [];
        foreach ($tasks as $task) {
            $answers = [];
            foreach ($task['marks'] as $mark) {
                $correct = isset($mark['correct']) ? (array) $mark['correct'] : [];
                $answers[] = s($mark['label'] . ': ' . implode(' / ', array_map('strval', $correct)));
            }
            if ($answers) {
                $items[] = html_writer::tag('div', html_writer::tag('strong', s($task['prompt'])) .
                        html_writer::alist($answers));
            }
        }
        return get_string('correctansweris', 'qtype_musictheory') .
                html_writer::tag('div', implode('', $items), ['class' => 'musictheory-scoreanalysis-correct']);
    }
}
