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
 * Score matching renderer.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders score-matching questions.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_score_match_renderer extends qtype_musictheory_renderer {
    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $inputname = $qa->get_qt_field_name('answer');
        $containerid = 'musictheory_scorematch_' . str_replace(':', '-', $inputname);
        $initialanswer = $qa->get_last_qt_var('answer');
        $showcorrect = !empty($options->rightanswer);

        $moduleparams = [
            'inputname' => $inputname,
            'containerid' => $containerid,
            'questiontextid' => $this->question_text_id($qa),
            'data' => $question->get_render_data($showcorrect),
            'initialanswer' => (string) $initialanswer,
            'readonly' => !empty($options->readonly),
            'showcorrect' => $showcorrect,
            'replaylimit' => (int) ($question->musictheory_replaylimit ?? 0),
            'tempo' => (int) ($question->musictheory_tempo ?? 90),
            'instrument' => $this->effective_instrument($question),
            'studentinstrument' => !empty($question->musictheory_studentinstrument),
            'instrumentoptions' => $this->audio_instrument_options(),
            'strscore' => get_string('score', 'qtype_musictheory'),
            'strabcerror' => get_string('score_abc_error', 'qtype_musictheory'),
            'strclips' => get_string('scorematch_clips', 'qtype_musictheory'),
            'strregions' => get_string('scorematch_regions', 'qtype_musictheory'),
            'strplay' => get_string('scorematch_play', 'qtype_musictheory'),
            'strstop' => get_string('scorematch_stop', 'qtype_musictheory'),
            'strtempo' => get_string('tempo', 'qtype_musictheory'),
            'strbpm' => get_string('bpm', 'qtype_musictheory'),
            'strinstrument' => get_string('instrument', 'qtype_musictheory'),
            'strcorrect' => get_string('correct', 'qtype_musictheory'),
            'strincorrect' => get_string('incorrect', 'qtype_musictheory'),
            'strdrophere' => get_string('scorematch_drophere', 'qtype_musictheory'),
            'strdropclips' => get_string('scorematch_dropclips', 'qtype_musictheory'),
            'strclear' => get_string('scorematch_clear', 'qtype_musictheory'),
            'strplayed' => get_string('scorematch_played', 'qtype_musictheory'),
            'strlimit' => get_string('scorematch_replaylimit', 'qtype_musictheory'),
            'strunassigned' => get_string('scorematch_unassigned', 'qtype_musictheory'),
            'strselected' => get_string('scorematch_selected', 'qtype_musictheory'),
            'strmatchedto' => get_string('scorematch_matchedto', 'qtype_musictheory'),
            'strmatched' => get_string('scorematch_matched', 'qtype_musictheory'),
        ];

        $this->page->requires->js_call_amd('qtype_musictheory/scorematch', 'init', [$containerid]);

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
            'class' => 'ablock musictheory-scorematch',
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
        $items = [];
        foreach ($question->get_prompts() as $prompt) {
            $correct = [];
            foreach ($prompt['correct'] as $targetid) {
                $correct[] = $question->get_target_label((string) $targetid);
            }
            if ($correct) {
                $items[] = html_writer::tag('div', html_writer::tag(
                    'strong',
                    s($question->get_prompt_label($prompt))
                ) . ': ' . s(implode(' / ', $correct)));
            }
        }
        return get_string('correctansweris', 'qtype_musictheory') .
                html_writer::tag('div', implode('', $items), ['class' => 'musictheory-scorematch-correct']);
    }
}
