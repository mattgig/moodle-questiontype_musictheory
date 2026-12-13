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
 * This defines renderer classes for music theory question subtypes related
 * to intervals.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders music theory interval writing questions.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_interval_write_renderer extends qtype_musictheory_renderer {
    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $inputname = $qa->get_qt_field_name('answer');
        $question = $qa->get_question();
        $initialinput = $qa->get_last_qt_var('answer');
        if ($options->rightanswer) {
            $correctresponsearray = $question->get_correct_response();
            $correctresponse = $correctresponsearray['answer'];
        } else {
            $correctresponse = null;
        }

        $keyboardsetting = $this->keyboard_input_setting($question);
        $moduleparams = [
            [
                'inputname'        => $inputname,
                'optionsxml'       => $question->musictheory_optionsxml,
                'readonly'         => $options->readonly,
                'initialinput'     => $initialinput,
                'correctresponse'  => $correctresponse,
                'correctrespstr'   => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                ],
            ],
        ];

        if ($keyboardsetting !== 2) {
            $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);
        }

        $inputattributes = [
            'type'  => 'hidden',
            'name'  => $inputname,
            'value' => $initialinput,
            'id'    => $inputname,
        ];

        $questiontext = $question->format_questiontext($qa);
        $input = html_writer::empty_tag('input', $inputattributes);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $result .= html_writer::tag('div', $input, ['class' => 'ablock']);

        if ($keyboardsetting !== 2) {
            $javascriptdivattr = [
                'id'    => 'musictheory_div_canvas_' . $inputname,
                'class' => 'ablock',
                'data-musictheory-params' => json_encode($moduleparams[0]),
            ];
            $result .= html_writer::start_tag('div', $javascriptdivattr);
            if (!$options->readonly) {
                $result .= $this->output->help_icon('interval_write_questionasui', 'qtype_musictheory', '');
            }
            $result .= html_writer::end_tag('div');
        }

        if ($keyboardsetting > 0 && (!$options->readonly || $keyboardsetting === 2)) {
            $result .= $this->pitchpicker_html($qa, $question, [
                'subtype' => 'interval-write',
                'mode' => 'single',
                'maxkeys' => 1,
                'clef' => (string) $question->musictheory_clef,
                'readonly' => !empty($options->readonly),
            ]);
        }

        $result .= $this->audio_controls($qa, $options);

        if ($qa->get_state() == question_state::$invalid) {
            $result .= html_writer::nonempty_tag(
                'div',
                $question->get_validation_error(['answer' => $initialinput]),
                ['class' => 'validationerror']
            );
        }

        return $result;
    }

    /**
     * Handles the correct response operation.
     *
     * @param question_attempt $qa The parameter value.
     */
    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $correctresponsearray = $question->get_correct_response();
        return get_string('correctansweris', 'qtype_musictheory') . ' ' .
                $question->format_note_list($correctresponsearray['answer']);
    }
}

/**
 * Renders music theory interval identification questions.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_interval_identify_renderer extends qtype_musictheory_renderer {
    /**
     * Returns a client-side options XML with the graded interval removed.
     *
     * @param mixed $question
     * @return string
     */
    protected function client_options_xml($question): string {
        return self::strip_xml_elements(
            parent::client_options_xml($question),
            ['direction', 'size', 'quality']
        );
    }

    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $sizeselectid = $qa->get_qt_field_name('musictheory_answer_size');
        $qualityselectid = $qa->get_qt_field_name('musictheory_answer_quality');
        $question = $qa->get_question();
        $system = $this->note_naming_system($question);

        $direction = ($question->musictheory_direction == 'above') ? '+' : '-';
        $interval = new Interval($direction, $question->musictheory_quality, $question->musictheory_size);
        $ltr = $question->musictheory_givennoteletter;
        $acc = $question->musictheory_givennoteaccidental;
        $reg = $question->musictheory_givennoteregister;
        $givennote = new Note($ltr, $acc, $reg);
        $notefrominterval = $givennote->getNoteFromInterval($interval);

        $currqual = $qa->get_last_qt_var('musictheory_answer_quality');
        $currsize = $qa->get_last_qt_var('musictheory_answer_size');

        $initialinput = (string) $notefrominterval;

        $moduleparams = [
            [
                'inputname'        => $sizeselectid,
                'optionsxml'       => $this->client_options_xml($question),
                'readonly'         => true,
                'initialinput'     => $initialinput,
                'correctresponse'  => null,
                'correctrespstr'   => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                ],
            ],
        ];

        $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);

        $selectoptionssize = ['' => get_string('selectasize', 'qtype_musictheory')];
        for ($size = 2; $size <= 13; $size++) {
            $selectoptionssize[(string) $size] =
                    \qtype_musictheory\local\note_names::format_interval_size($size, $system);
        }

        $sizeselectattributes = [
            'name' => $sizeselectid,
            'id'   => $sizeselectid,
        ];

        $selectoptionsquality = ['' => get_string('selectaquality', 'qtype_musictheory')];
        foreach (['D', 'm', 'M', 'P', 'A'] as $qualityoption) {
            $selectoptionsquality[$qualityoption] =
                    \qtype_musictheory\local\note_names::format_interval_quality($qualityoption, $system);
        }

        $qualityselectattributes = [
            'name' => $qualityselectid,
            'id'   => $qualityselectid,
        ];

        if ($options->readonly) {
            $sizeselectattributes['disabled'] = 'true';
            $qualityselectattributes['disabled'] = 'true';
        }

        if ($options->correctness) {
            $corrresp = $question->get_correct_response();
            if (!is_null($currqual)) {
                if ($currqual === $corrresp['musictheory_answer_quality']) {
                    $qualityselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $qualityselectattributes['class'] = $this->feedback_class(0);
                }
            }
            if (!is_null($currsize)) {
                if ($currsize === $corrresp['musictheory_answer_size']) {
                    $sizeselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $sizeselectattributes['class'] = $this->feedback_class(0);
                }
            }
        }

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $prompt = $this->prompt_control($qa, $options);
        $javascriptdivattr = [
            'id'    => 'musictheory_div_canvas_' . $sizeselectid,
            'class' => 'ablock',
            'data-musictheory-params' => json_encode($moduleparams[0]),
        ];
        $prompt .= html_writer::tag('div', '', $javascriptdivattr);

        $fields = $this->answer_field(
            get_string('answer_quality', 'qtype_musictheory'),
            html_writer::select(
                $selectoptionsquality,
                $qualityselectid,
                $currqual,
                true,
                $qualityselectattributes
            ),
            $qualityselectid
        );
        $fields .= $this->answer_field(
            get_string('answer_size', 'qtype_musictheory'),
            html_writer::select($selectoptionssize, $sizeselectid, $currsize, true, $sizeselectattributes),
            $sizeselectid
        );
        $result .= $this->answer_card($prompt, $fields);

        $result .= $this->audio_controls($qa, $options);

        if ($qa->get_state() == question_state::$invalid) {
            $currentquality = $qa->get_last_qt_var('musictheory_answer_quality');
            $currentsize = $qa->get_last_qt_var('musictheory_answer_size');
            $answerarray = [
                'musictheory_answer_quality' => $currentquality,
                'musictheory_answer_size'    => $currentsize,
            ];
            $result .= html_writer::nonempty_tag(
                'div',
                $question->get_validation_error($answerarray),
                ['class' => 'validationerror']
            );
        }

        return $result;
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
        return $this->audio_prompt($qa, $options);
    }

    /**
     * Handles the prompt label operation.
     *
     * @return string The result.
     */
    protected function prompt_label(): string {
        return get_string('playinterval', 'qtype_musictheory');
    }

    /**
     * Handles the correct response operation.
     *
     * @param question_attempt $qa The parameter value.
     */
    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $correctresponsearray = $question->get_correct_response();
        $interval = $question->format_interval_name(
            $correctresponsearray['musictheory_answer_quality'],
            $correctresponsearray['musictheory_answer_size']
        );
        return get_string('correctansweris', 'qtype_musictheory') . ' <b>' . $interval . '</b>';
    }
}
