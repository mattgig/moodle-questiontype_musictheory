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
 * to chord quality.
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
 * Renders music theory chord quality writing questions.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordquality_write_renderer extends qtype_musictheory_renderer {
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
        $maxnotes = $question->get_answer_num_notes();

        $keyboardsetting = $this->keyboard_input_setting($question);
        $moduleparams = [
            [
                'inputname'        => $inputname,
                'optionsxml'       => $this->client_options_xml($question),
                'readonly'         => $options->readonly,
                'initialinput'     => $initialinput,
                'correctresponse'  => $correctresponse,
                'correctrespstr'   => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                    'maxnotes' => $maxnotes,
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
                $result .= $this->output->help_icon('chordquality_write_questionasui', 'qtype_musictheory', '');
            }
            $result .= html_writer::end_tag('div');
        }

        if ($keyboardsetting > 0 && (!$options->readonly || $keyboardsetting === 2)) {
            $result .= $this->pitchpicker_html($qa, $question, [
                'subtype' => 'chordquality-write',
                'mode' => 'set',
                'maxkeys' => $maxnotes,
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
 * Renders music theory chord quality identification questions.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordquality_identify_renderer extends qtype_musictheory_renderer {
    /**
     * Returns a client-side options XML with the graded chord removed.
     *
     * @param mixed $question
     * @return string
     */
    protected function client_options_xml($question): string {
        return self::strip_xml_elements(
            parent::client_options_xml($question),
            ['chordroot', 'chordquality']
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
        $chordqualityselectid = $qa->get_qt_field_name('musictheory_answer_chordquality');
        $rootletterselectid = $qa->get_qt_field_name('musictheory_answer_rootletter');
        $rootaccselectid = $qa->get_qt_field_name('musictheory_answer_rootacc');

        $currquality = $qa->get_last_qt_var('musictheory_answer_chordquality');
        $currrootletter = $qa->get_last_qt_var('musictheory_answer_rootletter');
        $currrootacc = $qa->get_last_qt_var('musictheory_answer_rootacc');

        switch ($question->musictheory_clef) {
            case 'treble':
                $reg = 4;
                break;
            case 'alto':
            case 'tenor':
                $reg = 3;
                break;
            case 'bass':
                $reg = 2;
                break;
        }

        $root = new Note($question->musictheory_givennoteletter, $question->musictheory_givennoteaccidental, $reg);

        switch ($question->musictheory_chordquality) {
            case 'major':
                $quality = 'M';
                break;
            case 'minor':
                $quality = 'm';
                break;
            case 'diminished':
                $quality = 'D';
                break;
            case 'augmented':
                $quality = 'A';
                break;
            default:
                $quality = 'M';
        }

        $chord = new Chord($root, $quality, 0);
        $initialinput = (string) $chord;

        $moduleparams = [
            [
                'inputname'        => $chordqualityselectid,
                'optionsxml'       => $this->client_options_xml($question),
                'readonly'         => true,
                'initialinput'     => $initialinput,
                'correctresponse'  => null,
                'correctrespstr'   => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                ],
            ],
        ];

        if ($this->show_notation_prompt()) {
            $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);
        }

        $selectoptionsrootletter = [
            ''  => get_string('selectanoption', 'qtype_musictheory'),
            'A' => get_string('notea', 'qtype_musictheory'),
            'B' => get_string('noteb', 'qtype_musictheory'),
            'C' => get_string('notec', 'qtype_musictheory'),
            'D' => get_string('noted', 'qtype_musictheory'),
            'E' => get_string('notee', 'qtype_musictheory'),
            'F' => get_string('notef', 'qtype_musictheory'),
            'G' => get_string('noteg', 'qtype_musictheory'),
        ];

        $rootletterselectattributes = [
            'name' => $rootletterselectid,
            'id'   => $rootletterselectid,
        ];

        $selectoptionsrootacc = [
            ''   => get_string('selectanoption', 'qtype_musictheory'),
            'n'  => get_string('acc_n', 'qtype_musictheory'),
            '#'  => get_string('acc_sharp', 'qtype_musictheory'),
            'b'  => get_string('acc_b', 'qtype_musictheory'),
            'x'  => get_string('acc_x', 'qtype_musictheory'),
            'bb' => get_string('acc_bb', 'qtype_musictheory'),
        ];

        $rootaccselectattributes = [
            'name' => $rootaccselectid,
            'id'   => $rootaccselectid,
        ];

        $selectoptionschordquality = [
            '' => get_string('selectanoption', 'qtype_musictheory'),
        ];
        foreach (['major', 'minor', 'augmented', 'diminished'] as $qualityoption) {
            $selectoptionschordquality[$qualityoption] =
                    \qtype_musictheory\local\note_names::format_chord_quality($qualityoption, $system);
        }

        $chordqualityselectattributes = [
            'name' => $chordqualityselectid,
            'id'   => $chordqualityselectid,
        ];

        if ($options->readonly) {
            $chordqualityselectattributes['disabled'] = 'true';
            $rootletterselectattributes['disabled'] = 'true';
            $rootaccselectattributes['disabled'] = 'true';
        }

        $combinedclass = '';
        if ($options->correctness) {
            $corrresp = $question->get_correct_response();
            $rootlettercorrect = ($currrootletter === $corrresp['musictheory_answer_rootletter']);
            $rootacccorrect = ($currrootacc === $corrresp['musictheory_answer_rootacc']);
            if (!is_null($currquality)) {
                if ($currquality === $corrresp['musictheory_answer_chordquality']) {
                    $chordqualityselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $chordqualityselectattributes['class'] = $this->feedback_class(0);
                }
            }
            if (!is_null($currrootletter)) {
                if ($rootlettercorrect) {
                    $rootletterselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $rootletterselectattributes['class'] = $this->feedback_class(0);
                }
            }
            if (!is_null($currrootacc)) {
                if ($rootacccorrect) {
                    $rootaccselectattributes['class'] = $this->feedback_class(1);
                } else {
                    $rootaccselectattributes['class'] = $this->feedback_class(0);
                }
            }
            if (!is_null($currrootletter) && !is_null($currrootacc)) {
                $combinedclass = $this->feedback_class(
                    $rootlettercorrect && $rootacccorrect ? 1 :
                    ($rootlettercorrect || $rootacccorrect ? 0.5 : 0)
                );
            }
        }

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $prompt = $this->prompt_control($qa, $options);
        if ($this->show_notation_prompt()) {
            $javascriptdivattr = [
                'id'    => 'musictheory_div_canvas_' . $chordqualityselectid,
                'class' => 'ablock',
                'data-musictheory-params' => json_encode($moduleparams[0]),
            ];
            $prompt .= html_writer::tag('div', '', $javascriptdivattr);
        }

        if ($usecombined) {
            $rootcontrols = $this->combined_note_select(
                $rootletterselectid,
                $rootaccselectid,
                (string) $currrootletter,
                (string) $currrootacc,
                $system,
                ['n', '#', 'b', 'x', 'bb'],
                $combinedclass,
                (bool) $options->readonly
            );
            $fields = $this->answer_field(
                get_string('answer_rootnote', 'qtype_musictheory'),
                $rootcontrols,
                $rootaccselectid . '_note_select'
            );
        } else {
            $rootcontrols = html_writer::select(
                $selectoptionsrootletter,
                $rootletterselectid,
                $currrootletter,
                true,
                $rootletterselectattributes
            );
            $rootcontrols .= html_writer::select(
                $selectoptionsrootacc,
                $rootaccselectid,
                $currrootacc,
                true,
                $rootaccselectattributes
            );
            $fields = $this->answer_field(get_string('answer_rootnote', 'qtype_musictheory'), $rootcontrols);
        }
        $fields .= $this->answer_field(
            get_string('chordquality', 'qtype_musictheory'),
            html_writer::select(
                $selectoptionschordquality,
                $chordqualityselectid,
                $currquality,
                true,
                $chordqualityselectattributes
            ),
            $chordqualityselectid
        );
        $result .= $this->answer_card($prompt, $fields);

        $result .= $this->audio_controls($qa, $options);

        if ($qa->get_state() == question_state::$invalid) {
            $currentchordquality = $qa->get_last_qt_var('musictheory_answer_chordquality');
            $currentrootletter = $qa->get_last_qt_var('musictheory_answer_rootletter');
            $currentrootacc = $qa->get_last_qt_var('musictheory_answer_rootacc');
            $answerarray = [
                'musictheory_answer_chordquality' => $currentchordquality,
                'musictheory_answer_rootletter'   => $currentrootletter,
                'musictheory_answer_rootacc'      => $currentrootacc,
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
        $root = $question->format_note_name(
            $correctresponsearray['musictheory_answer_rootletter'],
            $correctresponsearray['musictheory_answer_rootacc']
        );
        $quality = $question->format_chord_quality_name($correctresponsearray['musictheory_answer_chordquality']);
        return get_string('correctansweris', 'qtype_musictheory') . ' <b>' . $root . ' ' . $quality . '</b>';
    }
}

/**
 * Renders aural chord identification questions (listen and identify the chord).
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chord_aural_identify_renderer extends qtype_musictheory_chordquality_identify_renderer {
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

    /**
     * Handles the prompt label operation.
     *
     * @return string The result.
     */
    protected function prompt_label(): string {
        return get_string('playchord', 'qtype_musictheory');
    }
}

/**
 * Renders aural chord writing questions (listen and notate the chord).
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chord_aural_write_renderer extends qtype_musictheory_chordquality_write_renderer {
    /**
     * Handles the client options xml operation.
     *
     * @return string The result.
     *
     * @param mixed $question The parameter value.
     */
    protected function client_options_xml($question): string {
        return self::strip_xml_elements(
            parent::client_options_xml($question),
            ['chordroot', 'chordquality']
        );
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
        return get_string('playchord', 'qtype_musictheory');
    }
}
