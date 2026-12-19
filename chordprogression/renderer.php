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
 * This defines the renderer class for the music theory chord progression
 * dictation question subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders music theory chord progression dictation questions.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordprogression_write_renderer extends qtype_musictheory_renderer {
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
        $containerid = 'musictheory_chordprogressioneditor_' . str_replace(':', '-', $inputname);
        [$metronome, $beatspermeasure] = $this->metronome_options($question);
        $metronometoggleid = $metronome ? $this->metronome_toggle_id($qa) : null;

        $referencenote = $this->normalize_reference_note(isset($question->musictheory_reference) ?
                (string) $question->musictheory_reference : '');
        $firstduration = 'q';
        foreach (explode(',', (string) $question->musictheory_chordprogression) as $token) {
            $token = trim($token);
            if ($token === '' || strncmp($token, 'R:', 2) === 0) {
                continue;
            }
            $colon = strrpos($token, ':');
            if ($colon !== false && substr($token, $colon + 1) !== '') {
                $firstduration = substr($token, $colon + 1);
            }
            break;
        }
        $leadingrests = [];
        foreach (explode(',', (string) $question->musictheory_chordprogression) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            if (strncmp($token, 'R:', 2) === 0) {
                $leadingrests[] = $token;
                continue;
            }
            break;
        }
        $given = '';
        if ($referencenote !== '') {
            // Keep any leading rests; the reference note opens the first chord.
            $given = implode(',', $leadingrests);
        } else if (!$options->readonly && !empty($question->musictheory_showfirstnote)) {
            $given = $this->first_event_prefix($question->musictheory_chordprogression);
        }

        $moduleparams = [
            'inputname' => $inputname,
            'containerid' => $containerid,
            'readonly' => $options->readonly ? 1 : 0,
            'timesig' => $question->musictheory_chordprogressiontimesig,
            'measures' => (int) $question->musictheory_chordprogressionmeasures,
            'clef' => $question->musictheory_clef,
            'playanswer' => (int) $question->musictheory_playanswer,
            'metronome' => (int) $metronome,
            'beatspermeasure' => $beatspermeasure,
            'metronometoggleid' => $metronometoggleid,
            'reference' => '',
            'referencenote' => $referencenote,
            'referenceduration' => $firstduration,
            'tempo' => (int) $question->musictheory_tempo,
            'instrument' => $this->effective_instrument($question),
            'instrumentselectid' => !empty($question->musictheory_studentinstrument) ?
                    'musictheory_instrumentselect_' . str_replace(':', '-', $inputname) : '',
            'temposliderid' => 'musictheory_tempo_' . str_replace(':', '-', $inputname),
            'showfirstnote' => (int) $question->musictheory_showfirstnote,
            'given' => $given,
            'strtempo' => get_string('tempo', 'qtype_musictheory'),
            'strgraphical' => get_string('editor_graphical', 'qtype_musictheory'),
            'strabc' => get_string('editor_abc', 'qtype_musictheory'),
            'strabchint' => get_string('editor_abchint', 'qtype_musictheory'),
            'strplayanswer' => get_string('playmyanswer', 'qtype_musictheory'),
            'strnewchord' => get_string('editor_newchord', 'qtype_musictheory'),
            'strinput' => get_string('editor_input', 'qtype_musictheory'),
            'strnote' => get_string('editor_note', 'qtype_musictheory'),
            'strrest' => get_string('editor_rest', 'qtype_musictheory'),
            'strremove' => get_string('editor_remove_last', 'qtype_musictheory'),
            'strclear' => get_string('editor_clear', 'qtype_musictheory'),
            'streditorcontrols' => get_string('editor_controls', 'qtype_musictheory'),
            'strcanvas' => get_string('editor_canvas', 'qtype_musictheory'),
            'strtool' => get_string('editor_tool', 'qtype_musictheory'),
            'stradd' => get_string('editor_addnote', 'qtype_musictheory'),
            'strerase' => get_string('editor_erasenote', 'qtype_musictheory'),
            'strhintadd' => get_string('editor_hint_add', 'qtype_musictheory'),
            'strhinterase' => get_string('editor_hint_erase', 'qtype_musictheory'),
            'strhintselect' => get_string('editor_hint_select', 'qtype_musictheory'),
            'strhintrest' => get_string('editor_hint_rest', 'qtype_musictheory'),
            'strhintopen' => get_string('editor_hint_open', 'qtype_musictheory'),
            'strhintcommit' => get_string('editor_hint_commit', 'qtype_musictheory'),
        ];
        $moduleparams = array_merge($moduleparams, $this->editor_label_params($qa));
        $moduleparams = array_merge($moduleparams, $this->editor_keyboard_params($question, !empty($options->readonly)));
        $this->page->requires->js_call_amd('qtype_musictheory/chordprogressioneditor', 'init', [$containerid]);

        $inputattributes = [
            'type'  => 'hidden',
            'name'  => $inputname,
            'value' => $initialinput,
            'id'    => $inputname,
        ];

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext', 'id' => $this->question_text_id($qa)]);

        $result .= $this->prompt_control($qa, $options);
        $result .= html_writer::tag('div', html_writer::empty_tag('input', $inputattributes), ['class' => 'ablock']);
        $result .= html_writer::tag('div', '', [
            'id' => $containerid,
            'class' => 'ablock musictheory-chordprogressioneditor',
            'data-musictheory-params' => json_encode($moduleparams),
        ]);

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
        return get_string('playprogression', 'qtype_musictheory');
    }

    /**
     * Handles the tempo slider id operation.
     *
     * @return string|null The result.
     *
     * @param question_attempt $qa The parameter value.
     */
    protected function tempo_slider_id(question_attempt $qa): ?string {
        return 'musictheory_tempo_' . str_replace(':', '-', $qa->get_qt_field_name('answer'));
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
                str_replace(
                    [',', '+'],
                    [' | ', ' '],
                    htmlspecialchars((string) $correctresponsearray['answer'], ENT_QUOTES, 'UTF-8')
                );
    }
}
