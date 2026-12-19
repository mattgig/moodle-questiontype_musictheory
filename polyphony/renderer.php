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
 * This defines the renderer class for the music theory polyphonic dictation
 * question subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders music theory polyphonic dictation questions.
 *
 * Each voice is notated in its own melody editor. The prompt and the answer
 * playback mix all voices together.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_polyphony_write_renderer extends qtype_musictheory_renderer {
    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $voicecount = max(2, (int) $question->get_voice_count());
        [$metronome, $beatspermeasure] = $this->metronome_options($question);
        $metronometoggleid = $metronome ? $this->metronome_toggle_id($qa) : null;

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext', 'id' => $this->question_text_id($qa)]);

        $result .= $this->prompt_control($qa, $options);

        $inputnames = [];
        $voicelabels = [];
        for ($i = 0; $i < $voicecount; $i++) {
            $key = 'answer' . $i;
            $inputname = $qa->get_qt_field_name($key);
            $inputnames[] = $inputname;
            $voicelabels[] = get_string('polyphonyvoice', 'qtype_musictheory', $i + 1);

            $inputattributes = [
                'type'  => 'hidden',
                'name'  => $inputname,
                'value' => $qa->get_last_qt_var($key),
                'id'    => $inputname,
            ];
            $result .= html_writer::tag(
                'div',
                html_writer::empty_tag('input', $inputattributes),
                ['class' => 'ablock']
            );
        }

        $given = [];
        if (!$options->readonly && !empty($question->musictheory_showfirstnote)) {
            foreach ($question->get_voice_bodies() as $body) {
                $given[] = $this->first_event_prefix($body);
            }
        }

        $containerid = 'musictheory_polyphonyeditor_' . str_replace(':', '-', $inputnames[0]);
        $moduleparams = [
            'inputnames' => $inputnames,
            'given' => $given,
            'containerid' => $containerid,
            'readonly' => $options->readonly ? 1 : 0,
            'timesig' => $question->musictheory_polyphonytimesig,
            'measures' => (int) $question->musictheory_polyphonymeasures,
            'clef' => $question->musictheory_clef,
            'playanswer' => (int) $question->musictheory_playanswer,
            'metronome' => (int) $metronome,
            'beatspermeasure' => $beatspermeasure,
            'metronometoggleid' => $metronometoggleid,
            'reference' => isset($question->musictheory_reference) ?
                    (string) $question->musictheory_reference : '',
            'tempo' => (int) $question->musictheory_tempo,
            'instrument' => $this->effective_instrument($question),
            'instrumentselectid' => !empty($question->musictheory_studentinstrument) ?
                    $this->audio_instrument_select_id($qa) : '',
            'temposliderid' => 'musictheory_polyphonytempo_' . str_replace(':', '-', $inputnames[0]),
            'alloweddurations' => $question->get_allowed_durations(),
            'voicelabels' => $voicelabels,
            'strvoice' => get_string('voice', 'qtype_musictheory'),
            'strvoiceediting' => get_string('editingvoice', 'qtype_musictheory'),
            'strclearvoice' => get_string('editor_clearvoice', 'qtype_musictheory'),
            'strtempo' => get_string('tempo', 'qtype_musictheory'),
            'strgraphical' => get_string('editor_graphical', 'qtype_musictheory'),
            'strabc' => get_string('editor_abc', 'qtype_musictheory'),
            'strabchint' => get_string('editor_abchint', 'qtype_musictheory'),
            'strplayanswer' => get_string('playmyanswer', 'qtype_musictheory'),
            'strinput' => get_string('editor_input', 'qtype_musictheory'),
            'strnote' => get_string('editor_note', 'qtype_musictheory'),
            'strrest' => get_string('editor_rest', 'qtype_musictheory'),
            'strremove' => get_string('editor_remove_last', 'qtype_musictheory'),
            'streditorcontrols' => get_string('editor_controls', 'qtype_musictheory'),
            'strcanvas' => get_string('editor_canvas', 'qtype_musictheory'),
        ];

        $moduleparams = array_merge($moduleparams, $this->editor_label_params($qa));
        $moduleparams = array_merge($moduleparams, $this->editor_keyboard_params($question, !empty($options->readonly)));
        $this->page->requires->js_call_amd('qtype_musictheory/polyphonyeditor', 'init', [$containerid]);

        $result .= html_writer::tag('div', '', [
            'id' => $containerid,
            'class' => 'ablock musictheory-polyphonyeditor',
            'data-musictheory-params' => json_encode($moduleparams),
        ]);

        $result .= $this->audio_controls($qa, $options);

        if ($qa->get_state() == question_state::$invalid) {
            $response = [];
            for ($i = 0; $i < $voicecount; $i++) {
                $response['answer' . $i] = $qa->get_last_qt_var('answer' . $i);
            }
            $result .= html_writer::nonempty_tag(
                'div',
                $question->get_validation_error($response),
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
        return get_string('playpolyphony', 'qtype_musictheory');
    }

    /**
     * Handles the tempo slider id operation.
     *
     * @return string|null The result.
     *
     * @param question_attempt $qa The parameter value.
     */
    protected function tempo_slider_id(question_attempt $qa): ?string {
        return 'musictheory_polyphonytempo_' . str_replace(':', '-', $qa->get_qt_field_name('answer0'));
    }

    /**
     * Handles the correct response operation.
     *
     * @param question_attempt $qa The parameter value.
     */
    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $correctresponsearray = $question->get_correct_response();
        $lines = [];
        foreach ($correctresponsearray as $body) {
            $lines[] = str_replace(
                [',', ':'],
                [' ', ' '],
                htmlspecialchars((string) $body, ENT_QUOTES, 'UTF-8')
            );
        }
        return get_string('correctansweris', 'qtype_musictheory') . '<br>' . implode('<br>', $lines);
    }
}
