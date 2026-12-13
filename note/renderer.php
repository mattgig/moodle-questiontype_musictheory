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
 * to notes/pitch.
 *
 * @package    qtype_musictheory
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders music theory note writing questions.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_write_renderer extends qtype_musictheory_renderer {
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

        $moduleparams = [
            [
                'inputname'        => $inputname,
                'optionsxml'       => $this->client_options_xml($question),
                'readonly'         => $options->readonly,
                'initialinput'     => $initialinput,
                'correctresponse'  => $correctresponse,
                'correctrespstr'   => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                ],
            ],
        ];

        $keyboardsetting = $this->keyboard_input_setting($question);
        if ($keyboardsetting !== 2) {
            $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);
        }

        $inputattributes = [
            'type'  => 'hidden',
            'name'  => $inputname,
            'value' => $initialinput,
            'id'    => $inputname,
        ];

        if ($options->readonly) {
            $inputattributes['readonly'] = 'readonly';
        }

        $questiontext = $question->format_questiontext($qa);
        $input = html_writer::empty_tag('input', $inputattributes);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $result .= $this->prompt_control($qa, $options);

        $result .= html_writer::tag('div', $input, ['class' => 'ablock']);

        if ($keyboardsetting !== 2) {
            $javascriptdivattr = [
                'id'    => 'musictheory_div_canvas_' . $inputname,
                'class' => 'ablock',
                'data-musictheory-params' => json_encode($moduleparams[0]),
            ];
            $result .= html_writer::start_tag('div', $javascriptdivattr);
            if (!$options->readonly) {
                $result .= $this->output->help_icon('note_write_questionasui', 'qtype_musictheory', '');
            }
            $result .= html_writer::end_tag('div');
        }

        if ($keyboardsetting > 0 && (!$options->readonly || $keyboardsetting === 2)) {
            $result .= $this->pitchpicker_html($qa, $question, [
                'subtype' => 'note-write',
                'mode' => 'single',
                'maxkeys' => 1,
                'clef' => (string) $question->musictheory_clef,
                'readonly' => !empty($options->readonly),
                'allowaccidentals' => !empty($question->musictheory_includealterations),
                'preferredaccidental' => in_array($question->musictheory_givennoteaccidental, ['#', 'b'], true) ?
                        (string) $question->musictheory_givennoteaccidental : '#',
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
        $correctansstr = ($question->musictheory_considerregister) ? 'correctansweris' : 'correctansweris_morethanone';
        return get_string($correctansstr, 'qtype_musictheory') . ' ' .
                $question->summarise_response($correctresponsearray);
    }
}

/**
 * Renders music theory note identification questions.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_identify_renderer extends qtype_musictheory_renderer {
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

        $ltrselectid = $qa->get_qt_field_name('musictheory_answer_ltr');
        $accselectid = $qa->get_qt_field_name('musictheory_answer_acc');

        if ($question->musictheory_considerregister) {
            $regselectid = $qa->get_qt_field_name('musictheory_answer_reg');
        }

        $ltr = $question->musictheory_givennoteletter;
        $acc = $question->musictheory_givennoteaccidental;
        $reg = $question->musictheory_givennoteregister;

        $currltr = $qa->get_last_qt_var('musictheory_answer_ltr');
        $curracc = $qa->get_last_qt_var('musictheory_answer_acc');
        $currreg = $qa->get_last_qt_var('musictheory_answer_reg');

        $moduleparams = [
            [
                'inputname'        => $ltrselectid,
                'optionsxml'       => $question->musictheory_optionsxml,
                'readonly'         => true,
                'initialinput'     => $ltr . $acc . $reg,
                'correctresponse'  => null,
                'correctrespstr'   => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                ],
            ],
        ];
        if ($this->show_notation_prompt()) {
            $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);
        }

        $selectoptionsltr = [
            ''  => '',
            'C' => get_string('notec', 'qtype_musictheory'),
            'D' => get_string('noted', 'qtype_musictheory'),
            'E' => get_string('notee', 'qtype_musictheory'),
            'F' => get_string('notef', 'qtype_musictheory'),
            'G' => get_string('noteg', 'qtype_musictheory'),
            'A' => get_string('notea', 'qtype_musictheory'),
            'B' => get_string('noteb', 'qtype_musictheory'),
        ];

        $ltrselectattributes = [
            'name' => $ltrselectid,
            'id'   => $ltrselectid,
        ];

        if ($question->musictheory_includealterations) {
            $selectoptionsacc = [
                ''   => '',
                'n'  => get_string('acc_n', 'qtype_musictheory'),
                '#'  => get_string('acc_sharp', 'qtype_musictheory'),
                'b'  => get_string('acc_b', 'qtype_musictheory'),
                'x'  => get_string('acc_x', 'qtype_musictheory'),
                'bb' => get_string('acc_bb', 'qtype_musictheory'),
            ];

            $accselectattributes = [
                'name' => $accselectid,
                'id'   => $accselectid,
            ];
        }

        if ($question->musictheory_considerregister) {
            $selectoptionsreg = [
                ''  => '',
                '1' => '1',
                '2' => '2',
                '3' => '3',
                '4' => '4',
                '5' => '5',
                '6' => '6',
            ];

            $regselectattributes = [
                'name' => $regselectid,
                'id'   => $regselectid,
            ];
        }

        if ($options->readonly) {
            $ltrselectattributes['disabled'] = 'true';
            if ($question->musictheory_includealterations) {
                $accselectattributes['disabled'] = 'true';
            }
            if ($question->musictheory_considerregister) {
                $regselectattributes['disabled'] = 'true';
            }
        }

        $combinedclass = '';
        if ($options->correctness) {
            $corrresp = $question->get_correct_response();
            $lettercorrect = ($currltr === $corrresp['musictheory_answer_ltr']);
            $acccorrect = ($curracc === ($corrresp['musictheory_answer_acc'] ?? 'n'));
            if (!is_null($currltr)) {
                if ($lettercorrect) {
                    $ltrselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $ltrselectattributes['class'] = $this->feedback_class(0);
                }
            }
            if ($question->musictheory_includealterations && !is_null($curracc)) {
                if ($acccorrect) {
                    $accselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $accselectattributes['class'] = $this->feedback_class(0);
                }
            }
            if (!is_null($currltr)) {
                if (!$question->musictheory_includealterations) {
                    $combinedclass = $this->feedback_class($lettercorrect ? 1 : 0);
                } else if ($acccorrect) {
                    $combinedclass = $this->feedback_class($lettercorrect ? 1 : 0.5);
                } else {
                    $combinedclass = $this->feedback_class(0);
                }
            }
            if ($question->musictheory_considerregister && !is_null($currreg)) {
                if ($currreg === $corrresp['musictheory_answer_reg']) {
                    $regselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $regselectattributes['class'] = $this->feedback_class(0);
                }
            }
        }

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $prompt = $this->prompt_control($qa, $options);
        if ($this->show_notation_prompt()) {
            $javascriptdivattr = [
                'id'    => 'musictheory_div_canvas_' . $ltrselectid,
                'class' => 'ablock',
                'data-musictheory-params' => json_encode($moduleparams[0]),
            ];
            $prompt .= html_writer::tag('div', '', $javascriptdivattr);
        }

        if ($usecombined) {
            $accidentals = $question->musictheory_includealterations ?
                    ['n', '#', 'b', 'x', 'bb'] : ['n'];
            $notecontrols = $this->combined_note_select(
                $ltrselectid,
                $accselectid,
                (string) $currltr,
                (string) $curracc,
                $system,
                $accidentals,
                $combinedclass,
                $options->readonly
            );
            $fields = $this->answer_field(
                get_string('notelbl', 'qtype_musictheory'),
                $notecontrols,
                $accselectid . '_note_select'
            );
        } else {
            $notecontrols = html_writer::select($selectoptionsltr, $ltrselectid, $currltr, true, $ltrselectattributes);
            if ($question->musictheory_includealterations) {
                $notecontrols .= html_writer::select(
                    $selectoptionsacc,
                    $accselectid,
                    $curracc,
                    true,
                    $accselectattributes
                );
            }
            $fields = $this->answer_field(get_string('notelbl', 'qtype_musictheory'), $notecontrols);
        }
        if ($question->musictheory_considerregister) {
            $fields .= $this->answer_field(
                get_string('answer_register', 'qtype_musictheory'),
                html_writer::select($selectoptionsreg, $regselectid, $currreg, true, $regselectattributes),
                $regselectid
            );
        }
        $result .= $this->answer_card($prompt, $fields);

        $result .= $this->audio_controls($qa, $options);

        if ($qa->get_state() == question_state::$invalid) {
            $currentltr = $qa->get_last_qt_var('musictheory_answer_ltr');
            if ($question->musictheory_includealterations) {
                $currentacc = $qa->get_last_qt_var('musictheory_answer_acc');
            }
            if ($question->musictheory_considerregister) {
                $currentreg = $qa->get_last_qt_var('musictheory_answer_reg');
            }
            $answerarray = [];
            $answerarray['musictheory_answer_ltr'] = $currentltr;

            if ($question->musictheory_includealterations) {
                $answerarray['musictheory_answer_acc'] = $currentacc;
            }
            if ($question->musictheory_considerregister) {
                $answerarray['musictheory_answer_reg'] = $currentreg;
            }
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
        $note = $question->format_note_name(
            $correctresponsearray['musictheory_answer_ltr'],
            $question->musictheory_includealterations ?
                        $correctresponsearray['musictheory_answer_acc'] : 'n',
            $correctresponsearray['musictheory_answer_reg'] ?? null,
            (bool) $question->musictheory_considerregister
        );
        return get_string('correctansweris', 'qtype_musictheory') . ' <b>' . $note . '</b>';
    }
}

/**
 * Renders aural note identification questions (listen and identify the note).
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_aural_identify_renderer extends qtype_musictheory_note_identify_renderer {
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
        return $this->audio_prompt($qa, $options);
    }
}

/**
 * Renders aural note writing questions (listen and notate the note).
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_aural_write_renderer extends qtype_musictheory_note_write_renderer {
    /**
     * Handles the client options xml operation.
     *
     * @return string The result.
     *
     * @param mixed $question The parameter value.
     */
    protected function client_options_xml($question): string {
        return self::strip_xml_elements(parent::client_options_xml($question), ['note']);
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
}
