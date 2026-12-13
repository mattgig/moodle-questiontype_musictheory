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
 * to scales.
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
 * Renders music theory scale writing questions.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_scale_write_renderer extends qtype_musictheory_renderer {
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
        $correctanswer = $question->get_correct_response();
        $scaleanswer = (string) ($correctanswer['answer'] ?? '');
        $scalemaxkeys = max(1, count(array_filter(array_map('trim', explode(',', $scaleanswer)))));
        $moduleparams = [
            [
                'inputname' => $inputname,
                'optionsxml' => $question->musictheory_optionsxml,
                'readonly' => $options->readonly,
                'initialinput' => $initialinput,
                'correctresponse' => $correctresponse,
                'correctrespstr' => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                ],
            ],
        ];

        if ($keyboardsetting !== 2) {
            $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);
        }

        $inputattributes = [
            'type' => 'hidden',
            'name' => $inputname,
            'value' => $initialinput,
            'id' => $inputname,
        ];

        $questiontext = $question->format_questiontext($qa);
        $input = html_writer::empty_tag('input', $inputattributes);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $result .= html_writer::tag('div', $input, ['class' => 'ablock']);

        if ($keyboardsetting !== 2) {
            $javascriptdivattr = [
                'id' => 'musictheory_div_canvas_' . $inputname,
                'class' => 'ablock',
                'data-musictheory-params' => json_encode($moduleparams[0]),
            ];
            $result .= html_writer::start_tag('div', $javascriptdivattr);
            if (!$options->readonly) {
                $result .= $this->output->help_icon('scale_write_questionasui', 'qtype_musictheory', '');
            }
            $result .= html_writer::end_tag('div');
        }

        if ($keyboardsetting > 0 && (!$options->readonly || $keyboardsetting === 2)) {
            $result .= $this->pitchpicker_html($qa, $question, [
                'subtype' => 'scale-write',
                'mode' => 'sequence',
                'maxkeys' => $scalemaxkeys,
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
 * Renders music theory scale identification questions.
 *
 * @copyright  2015 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_scale_identify_renderer extends qtype_musictheory_renderer {
    /**
     * Returns a client-side options XML with the graded scale removed.
     *
     * @param mixed $question
     * @return string
     */
    protected function client_options_xml($question): string {
        return self::strip_xml_elements(
            parent::client_options_xml($question),
            ['tonic', 'scaletype', 'possiblescalesinresponse']
        );
    }

    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $system = $this->note_naming_system($question);
        $usecombined = ($system !== \qtype_musictheory\local\note_names::ENGLISH);
        $tonicletterselectid = $qa->get_qt_field_name('musictheory_answer_tonicletter');
        $tonicaccselectid = $qa->get_qt_field_name('musictheory_answer_tonicacc');
        $scaletypeselectid = $qa->get_qt_field_name('musictheory_answer_scaletype');

        $currtonicletter = $qa->get_last_qt_var('musictheory_answer_tonicletter');
        $currtonicacc = $qa->get_last_qt_var('musictheory_answer_tonicacc');
        $currscaletype = $qa->get_last_qt_var('musictheory_answer_scaletype');

        $corrresp = $question->get_correct_response();
        $tonic = new Note(
            $question->musictheory_givennoteletter,
            $question->musictheory_givennoteaccidental,
            $question->musictheory_givennoteregister
        );
        $scale = null;
        switch ($question->musictheory_scaletype) {
            case 'major':
                $scale = new MajorScale($tonic);
                break;
            case 'natural':
                $scale = new NaturalMinorScale($tonic);
                break;
            case 'harmonic':
                $scale = new HarmonicMinorScale($tonic);
                break;
            case 'melodic':
                $scale = new MelodicMinorScale($tonic);
                break;
            default:
                $scale = new MajorScale($tonic);
        }

        $initialinput = (string) $scale;

        $ismajor = ($question->musictheory_scaletype === 'major');
        $keysign = new KeySignature($tonic, $ismajor, $question->musictheory_clef);
        $keysignature = !empty($question->musictheory_displaykeysignature) ?
                array_values(array_filter(explode(',', (string) $keysign))) : [];

        $moduleparams = [
            [
                'inputname' => $tonicletterselectid,
                'optionsxml' => $this->client_options_xml($question),
                'readonly' => true,
                'initialinput' => $initialinput,
                'correctresponse' => null,
                'correctrespstr' => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                    'keysignature' => $keysignature,
                ],
            ],
        ];

        $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);

        $selectoptionsletter = [
            '' => get_string('selectanoption', 'qtype_musictheory'),
            'A' => get_string('notea', 'qtype_musictheory'),
            'B' => get_string('noteb', 'qtype_musictheory'),
            'C' => get_string('notec', 'qtype_musictheory'),
            'D' => get_string('noted', 'qtype_musictheory'),
            'E' => get_string('notee', 'qtype_musictheory'),
            'F' => get_string('notef', 'qtype_musictheory'),
            'G' => get_string('noteg', 'qtype_musictheory'),
        ];

        $letterselectattributes = [
            'name' => $tonicletterselectid,
            'id' => $tonicletterselectid,
        ];

        $selectoptionsacc = [
            '' => get_string('selectanoption', 'qtype_musictheory'),
            'n' => '(' . '&#9838;' . ')',
            '#' => '&#9839;',
            'b' => '&#9837;',
        ];

        $accselectattributes = [
            'name' => $tonicaccselectid,
            'id' => $tonicaccselectid,
        ];

        $selectoptionsscaletype = [];
        $selectoptionsscaletype[''] = get_string('selectanoption', 'qtype_musictheory');
        $possiblescales = \qtype_musictheory\local\form_options::normalise_scale_responses(
            $question->musictheory_possiblescalesinresponse
        );
        foreach ($possiblescales as $scaletype) {
            $selectoptionsscaletype[$scaletype] =
                    \qtype_musictheory\local\note_names::format_scaletype($scaletype, $system);
        }

        $scaletypeselectattributes = [
            'name' => $scaletypeselectid,
            'id' => $scaletypeselectid,
        ];

        $combinedclass = '';
        if ($options->correctness) {
            $lettercorrect = ($currtonicletter === $corrresp['musictheory_answer_tonicletter']);
            $acccorrect = ($currtonicacc === $corrresp['musictheory_answer_tonicacc']);
            if (!is_null($currtonicletter)) {
                if ($lettercorrect) {
                    $letterselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $letterselectattributes['class'] = $this->feedback_class(0);
                }
            }
            if (!is_null($currtonicacc)) {
                if ($acccorrect) {
                    $accselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $accselectattributes['class'] = $this->feedback_class(0);
                }
            }
            if (!is_null($currtonicletter) && !is_null($currtonicacc)) {
                $combinedclass = $this->feedback_class(
                    $lettercorrect && $acccorrect ? 1 : ($lettercorrect || $acccorrect ? 0.5 : 0)
                );
            }
            if (!is_null($currscaletype)) {
                if ($currscaletype === $corrresp['musictheory_answer_scaletype']) {
                    $scaletypeselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $scaletypeselectattributes['class'] = $this->feedback_class(0);
                }
            }
        }

        if ($options->readonly) {
            $letterselectattributes['disabled'] = 'true';
            $accselectattributes['disabled'] = 'true';
            $scaletypeselectattributes['disabled'] = 'true';
        }

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $javascriptdivattr = [
            'id' => 'musictheory_div_canvas_' . $tonicletterselectid,
            'class' => 'ablock',
            'data-musictheory-params' => json_encode($moduleparams[0]),
        ];
        $prompt = html_writer::tag('div', '', $javascriptdivattr);

        if ($usecombined) {
            $toniccontrols = $this->combined_note_select(
                $tonicletterselectid,
                $tonicaccselectid,
                (string) $currtonicletter,
                (string) $currtonicacc,
                $system,
                ['n', '#', 'b'],
                $combinedclass,
                (bool) $options->readonly
            );
            $fields = $this->answer_field(
                get_string('tonic', 'qtype_musictheory'),
                $toniccontrols,
                $tonicaccselectid . '_note_select'
            );
        } else {
            $toniccontrols = html_writer::select(
                $selectoptionsletter,
                $tonicletterselectid,
                $currtonicletter,
                true,
                $letterselectattributes
            );
            $toniccontrols .= html_writer::select(
                $selectoptionsacc,
                $tonicaccselectid,
                $currtonicacc,
                true,
                $accselectattributes
            );
            $fields = $this->answer_field(get_string('tonic', 'qtype_musictheory'), $toniccontrols);
        }
        $fields .= $this->answer_field(
            get_string('scaletype', 'qtype_musictheory'),
            html_writer::select(
                $selectoptionsscaletype,
                $scaletypeselectid,
                $currscaletype,
                true,
                $scaletypeselectattributes
            ),
            $scaletypeselectid
        );
        $result .= $this->answer_card($prompt, $fields);

        $result .= $this->audio_controls($qa, $options);

        if ($qa->get_state() == question_state::$invalid) {
            $currenttonicletter = $qa->get_last_qt_var('musictheory_answer_tonicletter');
            $currenttonicacc = $qa->get_last_qt_var('musictheory_answer_tonicacc');
            $currentscaletype = $qa->get_last_qt_var('musictheory_answer_scaletype');
            $answerarray = [
                'musictheory_answer_tonicletter' => $currenttonicletter,
                'musictheory_answer_tonicacc' => $currenttonicacc,
                'musictheory_answer_scaletype' => $currentscaletype,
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
     * Handles the correct response operation.
     *
     * @param question_attempt $qa The parameter value.
     */
    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $correctresponsearray = $question->get_correct_response();
        $tonic = $question->format_note_name(
            $correctresponsearray['musictheory_answer_tonicletter'],
            $correctresponsearray['musictheory_answer_tonicacc']
        );
        $scaletype = $question->format_scale_type_name($correctresponsearray['musictheory_answer_scaletype']);
        return get_string('correctansweris', 'qtype_musictheory') . ' ' . $tonic . ' ' . $scaletype;
    }
}
