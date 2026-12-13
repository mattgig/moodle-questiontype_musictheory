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
 * to key signatures.
 *
 * @package    qtype_musictheory
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders music theory keyboard input questions.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_keyboard_input_renderer extends qtype_musictheory_renderer {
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

        $givenmidi = null;
        if ($question->musictheory_includestaticnote) {
            $staticnote = new Note(
                $question->musictheory_staticnoteletter,
                $question->musictheory_staticnoteaccidental,
                $question->musictheory_staticnoteregister
            );
            $pcreg = $staticnote->getPitchClassKeyboardRegister();
            $givenmidi = ((int) $pcreg['register'] + 1) * 12 + (int) $pcreg['pitchclass'];
        }
        $mode = isset($question->musictheory_keyboardmode) ?
                (string) $question->musictheory_keyboardmode : 'single';
        $maxkeys = 1;
        if ($mode !== 'single') {
            $maxkeys = max(1, count(array_filter(array_map(
                'trim',
                explode(',', (string) ($question->musictheory_keyboardnotes ?? ''))
            ))));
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
        $result .= html_writer::tag('div', $input, ['class' => 'ablock']);
        $result .= $this->pitchpicker_html($qa, $question, [
            'subtype' => 'keyboard-input',
            'mode' => $mode,
            'maxkeys' => $maxkeys,
            'givenmidi' => $givenmidi,
            'readonly' => !empty($options->readonly),
            'allowaccidentals' => true,
        ]);
        if (!$options->readonly) {
            $result .= $this->output->help_icon('keyboard_input_questionasui', 'qtype_musictheory', '');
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
