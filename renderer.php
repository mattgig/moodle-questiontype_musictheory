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
 * Shared renderer helpers for music theory questions.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Renders music theory questions.
 *
 * The class is deliberately concrete so renderer validation and fallback
 * construction can instantiate it; subtype renderers override the empty
 * defaults below.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_renderer extends qtype_renderer {
    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        // Overridden in each music theory question subtype renderer class.
    }

    /**
     * Handles the correct response operation.
     *
     * @param question_attempt $qa The parameter value.
     */
    public function correct_response(question_attempt $qa) {
        // Overridden in each music theory question subtype renderer class.
    }

    /**
     * Whether this question type displays its prompt as music notation.
     *
     * Aural subtypes override this to return false and provide an audio prompt
     * instead.
     *
     * @return bool
     */
    protected function show_notation_prompt(): bool {
        return true;
    }

    /**
     * Returns the HTML for the prompt part of the question (the notation canvas
     * or the audio prompt). Subtypes with an audio prompt override this.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string
     */
    protected function prompt_control(question_attempt $qa, question_display_options $options): string {
        return '';
    }

    /**
     * The label for the audio prompt button. Subtypes can override this to
     * provide a more specific label.
     *
     * @return string
     */
    protected function prompt_label(): string {
        return get_string('playquestion', 'qtype_musictheory');
    }

    /**
     * Builds an audio prompt that plays the question material (used by aural
     * subtypes for dictation).
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string
     */
    protected function audio_prompt(question_attempt $qa, question_display_options $options): string {
        $question = $qa->get_question();
        if (!empty($question->musictheory_useembeddedaudio)) {
            return '';
        }
        if (!method_exists($question, 'get_audio_events')) {
            return '';
        }
        $events = $question->get_audio_events();
        if (empty($events)) {
            return '';
        }

        $reference = isset($question->musictheory_reference) ? (string) $question->musictheory_reference : '';
        if ($reference !== '' && $this->reference_plays_before($question)) {
            $refmidi = \qtype_musictheory\local\audio::note_name_to_midi($reference);
            if ($refmidi !== null) {
                $events = \qtype_musictheory\local\audio::prepend_reference($events, $refmidi);
            }
        }

        $tempo = isset($question->musictheory_tempo) ? (float) $question->musictheory_tempo : 90.0;
        $instrument = $this->effective_instrument($question);
        $replaylimit = isset($question->musictheory_replaylimit) ? (int) $question->musictheory_replaylimit : 0;
        $selectid = !empty($question->musictheory_studentinstrument) ? $this->audio_instrument_select_id($qa) : null;
        [$metronome, $beatspermeasure, $countin, $timesig] = $this->metronome_options($question);
        $metronometoggleid = $metronome ? $this->metronome_toggle_id($qa) : null;

        $button = $this->audio_play_button(
            $events,
            $tempo,
            $instrument,
            $this->prompt_label(),
            $replaylimit,
            $selectid,
            $this->tempo_slider_id($qa),
            $metronome,
            $beatspermeasure,
            $metronometoggleid,
            'btn-primary musictheory-playprompt',
            $countin,
            $timesig
        );
        return html_writer::tag('div', $button, [
            'class' => 'musictheory-audio-prompt',
            'id' => $this->audio_prompt_id($qa),
        ]);
    }

    /**
     * DOM id for the question text wrapper (used by the student card).
     *
     * @param question_attempt $qa
     * @return string
     */
    protected function question_text_id(question_attempt $qa): string {
        return 'musictheory_qtext_' . str_replace(':', '-', $qa->get_qt_field_name('answer'));
    }

    /**
     * DOM id for the audio prompt wrapper.
     *
     * @param question_attempt $qa
     * @return string
     */
    protected function audio_prompt_id(question_attempt $qa): string {
        return 'musictheory_prompt_' . str_replace(':', '-', $qa->get_qt_field_name('answer'));
    }

    /**
     * DOM id for the audio controls wrapper.
     *
     * @param question_attempt $qa
     * @return string
     */
    protected function audio_controls_id(question_attempt $qa): string {
        return 'musictheory_audio_' . str_replace(':', '-', $qa->get_qt_field_name('answer'));
    }

    /**
     * Returns the shared editor labels and moved-node ids.
     *
     * @param question_attempt $qa
     * @return array
     */
    protected function editor_label_params(question_attempt $qa): array {
        return [
            'questiontextid' => $this->question_text_id($qa),
            'promptid' => $this->audio_prompt_id($qa),
            'audiocontrolsid' => $this->audio_controls_id($qa),
            'durationlabels' => \qtype_musictheory\local\durations::short_labels(),
            'accidentallabels' => [
                'n' => get_string('acc_natural', 'qtype_musictheory'),
                '#' => get_string('acc_sharp_name', 'qtype_musictheory'),
                'b' => get_string('acc_flat_name', 'qtype_musictheory'),
                'x' => get_string('acc_doublesharp', 'qtype_musictheory'),
                'bb' => get_string('acc_doubleflat', 'qtype_musictheory'),
            ],
            'strscore' => get_string('score', 'qtype_musictheory'),
            'strplayback' => get_string('playbacksettings', 'qtype_musictheory'),
            'strzoom' => get_string('zoom', 'qtype_musictheory'),
            'strzoomreset' => get_string('zoomreset', 'qtype_musictheory'),
            'strduration' => get_string('note_duration', 'qtype_musictheory'),
            'straccidentals' => get_string('accidentals', 'qtype_musictheory'),
            'strinputmode' => get_string('editor_inputmode', 'qtype_musictheory'),
            'stractive' => get_string('active', 'qtype_musictheory'),
            'strbeats' => get_string('beats', 'qtype_musictheory'),
            'strbpm' => get_string('bpm', 'qtype_musictheory'),
            'strselected' => get_string('editor_selected', 'qtype_musictheory'),
            'strchordselected' => get_string('editor_chordselected', 'qtype_musictheory'),
            'strselectioncontrols' => get_string('editor_selectioncontrols', 'qtype_musictheory'),
            'strmoveleft' => get_string('editor_moveleft', 'qtype_musictheory'),
            'strmoveright' => get_string('editor_moveright', 'qtype_musictheory'),
            'strinsertbefore' => get_string('editor_insertbefore', 'qtype_musictheory'),
            'strinsertafter' => get_string('editor_insertafter', 'qtype_musictheory'),
            'strdeleteselected' => get_string('editor_deleteselected', 'qtype_musictheory'),
            'strdoneselect' => get_string('editor_doneselect', 'qtype_musictheory'),
            'strtogglerest' => get_string('editor_togglerest', 'qtype_musictheory'),
            'strundo' => get_string('editor_undo', 'qtype_musictheory'),
            'strredo' => get_string('editor_redo', 'qtype_musictheory'),
        ];
    }

    /**
     * Builds the optional piano keyboard parameters shared by the composition
     * dictation editors.
     *
     * @param question_definition $question
     * @param bool $readonly
     * @return array
     */
    protected function editor_keyboard_params($question, bool $readonly): array {
        $setting = $this->keyboard_input_setting($question);
        return [
            'keyboardinput' => $setting,
            'keyboardlabels' => (!$readonly && $setting > 0) ? $this->pitchpicker_labels($question) : [],
            'strkeyboard' => get_string('keyboardpanel', 'qtype_musictheory'),
            'strkeyboardhint' => get_string('keyboardpanel_hint', 'qtype_musictheory'),
            'strlabels' => get_string('keyboard_labels', 'qtype_musictheory'),
            'strsound' => get_string('keyboard_sound', 'qtype_musictheory'),
            'stroctaveup' => get_string('keyboard_octaveup', 'qtype_musictheory'),
            'stroctavedown' => get_string('keyboard_octavedown', 'qtype_musictheory'),
            'strkeyboardgroup' => get_string('keyboard_group', 'qtype_musictheory'),
        ];
    }

    /**
     * Whether the reference note should be played before the material.
     *
     * Melody and chord progression dictation draw the reference note inside
     * the editor instead of playing it.
     *
     * @param question_definition $question
     * @return bool
     */
    protected function reference_plays_before($question): bool {
        $type = isset($question->musictheory_musicqtype) ? (string) $question->musictheory_musicqtype : '';
        return strpos($type, 'melody') === false && strpos($type, 'chordprogression') === false;
    }

    /**
     * Returns the list of available melodic instrument presets.
     *
     * @return array
     */
    protected function audio_instrument_options(): array {
        $options = [
            'piano'       => get_string('instrument_piano', 'qtype_musictheory'),
            'epiano'      => get_string('instrument_epiano', 'qtype_musictheory'),
            'organ'       => get_string('instrument_organ', 'qtype_musictheory'),
            'clarinet'    => get_string('instrument_clarinet', 'qtype_musictheory'),
            'guitar'      => get_string('instrument_guitar', 'qtype_musictheory'),
            'harpsichord' => get_string('instrument_harpsichord', 'qtype_musictheory'),
            'marimba'     => get_string('instrument_marimba', 'qtype_musictheory'),
            'strings'     => get_string('instrument_strings', 'qtype_musictheory'),
            'violin'      => get_string('instrument_violin', 'qtype_musictheory'),
            'flute'       => get_string('instrument_flute', 'qtype_musictheory'),
            'cello'       => get_string('instrument_cello', 'qtype_musictheory'),
            'trumpet'     => get_string('instrument_trumpet', 'qtype_musictheory'),
            'harp'        => get_string('instrument_harp', 'qtype_musictheory'),
            'bells'       => get_string('instrument_bells', 'qtype_musictheory'),
            'xylophone'   => get_string('instrument_xylophone', 'qtype_musictheory'),
            'steeldrum'   => get_string('instrument_steeldrum', 'qtype_musictheory'),
            'banjo'       => get_string('instrument_banjo', 'qtype_musictheory'),
            'sitar'       => get_string('instrument_sitar', 'qtype_musictheory'),
            'accordion'   => get_string('instrument_accordion', 'qtype_musictheory'),
            'harmonica'   => get_string('instrument_harmonica', 'qtype_musictheory'),
            'oboe'        => get_string('instrument_oboe', 'qtype_musictheory'),
            'altosax'     => get_string('instrument_altosax', 'qtype_musictheory'),
            'trombone'    => get_string('instrument_trombone', 'qtype_musictheory'),
            'tuba'        => get_string('instrument_tuba', 'qtype_musictheory'),
            'choir'       => get_string('instrument_choir', 'qtype_musictheory'),
            'piccolo'     => get_string('instrument_piccolo', 'qtype_musictheory'),
        ];
        \core_collator::asort($options, \core_collator::SORT_NATURAL);
        return $options;
    }

    /**
     * Returns the list of available percussion instrument presets.
     *
     * @return array
     */
    protected function percussion_instrument_options(): array {
        $options = [
            'woodblock' => get_string('percussion_woodblock', 'qtype_musictheory'),
            'clave'     => get_string('percussion_clave', 'qtype_musictheory'),
            'cowbell'   => get_string('percussion_cowbell', 'qtype_musictheory'),
            'snare'     => get_string('percussion_snare', 'qtype_musictheory'),
            'hihat'     => get_string('percussion_hihat', 'qtype_musictheory'),
            'kick'      => get_string('percussion_kick', 'qtype_musictheory'),
            'tom'       => get_string('percussion_tom', 'qtype_musictheory'),
            'clap'      => get_string('percussion_clap', 'qtype_musictheory'),
        ];
        \core_collator::asort($options, \core_collator::SORT_NATURAL);
        return $options;
    }

    /**
     * Whether the given question is a rhythm dictation question.
     *
     * @param question_definition $question
     * @return bool
     */
    protected function is_percussion_question($question): bool {
        return isset($question->musictheory_musicqtype) &&
                strpos($question->musictheory_musicqtype, 'rhythm') !== false;
    }

    /**
     * Whether the subtype's own editor already provides a "play my answer"
     * control (rhythm, melody, chord progression and polyphony dictation).
     *
     * @param question_definition $question
     * @return bool
     */
    protected function editor_provides_playanswer($question): bool {
        $type = isset($question->musictheory_musicqtype) ? (string) $question->musictheory_musicqtype : '';
        return strpos($type, 'rhythm') !== false ||
                strpos($type, 'melody') !== false ||
                strpos($type, 'chordprogression') !== false ||
                strpos($type, 'polyphony') !== false;
    }

    /**
     * Returns the instrument to use for playback, falling back to a sensible
     * default for the question subtype.
     *
     * @param question_definition $question
     * @return string
     */
    protected function effective_instrument($question): string {
        $instrument = !empty($question->musictheory_instrument) ? $question->musictheory_instrument : '';
        if ($this->is_percussion_question($question)) {
            $percussion = $this->percussion_instrument_options();
            return isset($percussion[$instrument]) ? $instrument : 'woodblock';
        }
        $melodic = $this->audio_instrument_options();
        return isset($melodic[$instrument]) ? $instrument : 'piano';
    }

    /**
     * Returns the run of events up to and including the first sounded note (or
     * chord), used to pre-fill the first event of a pitch dictation answer.
     *
     * Melody and chord progression tokens are comma separated and rests use an
     * 'R:' prefix. Leading rests are included so the first pitch appears at its
     * correct metrical position.
     *
     * @param string $material The comma separated material.
     * @return string The comma separated prefix, or an empty string.
     */
    protected function first_event_prefix($material): string {
        $tokens = array_values(array_filter(
            array_map('trim', explode(',', (string) $material)),
            static function ($token) {
                    return $token !== '';
            }
        ));
        $prefix = [];
        foreach ($tokens as $token) {
            $prefix[] = $token;
            if (strncmp($token, 'R:', 2) !== 0) {
                return implode(',', $prefix);
            }
        }
        return '';
    }

    /**
     * Normalises a reference note name to letter + accidental + register.
     *
     * @param string $reference
     * @return string The normalised note, or an empty string when invalid.
     */
    protected function normalize_reference_note(string $reference): string {
        if (!preg_match('/^([A-G])(n|#|b|x|bb)?(\d)$/', trim($reference), $matches)) {
            return '';
        }
        $accidental = (isset($matches[2]) && $matches[2] !== '') ? $matches[2] : 'n';
        return $matches[1] . $accidental . $matches[3];
    }

    /**
     * Builds a melody prefix in which the reference note is the first sounded
     * note. Leading rests are preserved and the original first note's duration
     * is kept, so the reference note becomes part of the student's answer.
     *
     * @param string $material
     * @param string $reference
     * @return string
     */
    protected function reference_given_prefix(string $material, string $reference): string {
        $note = $this->normalize_reference_note($reference);
        if ($note === '') {
            return '';
        }
        $tokens = array_values(array_filter(
            array_map('trim', explode(',', (string) $material)),
            static function ($token) {
                    return $token !== '';
            }
        ));
        $prefix = [];
        foreach ($tokens as $token) {
            if (strncmp($token, 'R:', 2) === 0) {
                $prefix[] = $token;
                continue;
            }
            $colon = strrpos($token, ':');
            $duration = $colon !== false ? substr($token, $colon + 1) : '';
            $prefix[] = $note . ':' . ($duration !== '' ? $duration : 'q');
            return implode(',', $prefix);
        }
        return $note . ':q';
    }

    /**
     * Returns the DOM id used for the student instrument selector.
     *
     * @param question_attempt $qa
     * @return string
     */
    protected function audio_instrument_select_id(question_attempt $qa): string {
        return 'musictheory_instrumentselect_' . str_replace(':', '-', $qa->get_qt_field_name('answer'));
    }

    /**
     * Returns an instrument selector for students, or an empty string when the
     * question does not allow the student to choose the instrument.
     *
     * @param question_attempt $qa
     * @return string
     */
    protected function audio_instrument_selector(question_attempt $qa): string {
        $question = $qa->get_question();
        if (empty($question->musictheory_studentinstrument)) {
            return '';
        }
        $id = $this->audio_instrument_select_id($qa);
        $options = $this->is_percussion_question($question)
                ? $this->percussion_instrument_options()
                : $this->audio_instrument_options();
        $selected = $this->effective_instrument($question);
        $select = html_writer::select($options, '', $selected, false, ['id' => $id]);
        $label = html_writer::tag('label', get_string('instrument', 'qtype_musictheory'), ['for' => $id]);
        return html_writer::tag('span', $label . ' ' . $select, ['class' => 'musictheory-instrument-selector']);
    }

    /**
     * Returns the DOM id of the student tempo slider, or null when the subtype
     * does not render one. Subtypes with an editor override this.
     *
     * @param question_attempt $qa
     * @return string|null
     */
    protected function tempo_slider_id(question_attempt $qa): ?string {
        return null;
    }

    /**
     * Returns the metronome settings for the given question.
     *
     * The metronome is only meaningful for material that has a time signature
     * (rhythm, melody and chord progression dictation). The result is an
     * [enabled, beatsPerMeasure] pair, where beatsPerMeasure is expressed in
     * quarter-note beats.
     *
     * @param question_definition $question
     * @return array
     */
    protected function metronome_options($question): array {
        $countin = !empty($question->musictheory_countin);
        if (empty($question->musictheory_metronome) && !$countin) {
            return [false, 4, false, ''];
        }
        $type = isset($question->musictheory_musicqtype) ? (string) $question->musictheory_musicqtype : '';
        $timesig = null;
        if (strpos($type, 'chordprogression') !== false) {
            $timesig = isset($question->musictheory_chordprogressiontimesig)
                    ? (string) $question->musictheory_chordprogressiontimesig : null;
        } else if (strpos($type, 'polyphony') !== false) {
            $timesig = isset($question->musictheory_polyphonytimesig)
                    ? (string) $question->musictheory_polyphonytimesig : null;
        } else if (strpos($type, 'melody') !== false) {
            $timesig = isset($question->musictheory_melodytimesig)
                    ? (string) $question->musictheory_melodytimesig : null;
        } else if (strpos($type, 'rhythm') !== false) {
            $timesig = isset($question->musictheory_rhythmtimesig)
                    ? (string) $question->musictheory_rhythmtimesig : null;
        }
        if ($timesig === null || $timesig === '') {
            return [false, 4, false, ''];
        }
        $parts = explode('/', $timesig);
        $num = isset($parts[0]) ? (int) $parts[0] : 4;
        $den = isset($parts[1]) && (int) $parts[1] > 0 ? (int) $parts[1] : 4;
        return [!empty($question->musictheory_metronome), max(1, (int) round($num * (4 / $den))),
                $countin, $timesig];
    }

    /**
     * Returns the DOM id of the student metronome toggle for a question.
     *
     * @param question_attempt $qa
     * @return string
     */
    protected function metronome_toggle_id(question_attempt $qa): string {
        return 'musictheory_metronome_toggle_' . str_replace(':', '-', $qa->get_qt_field_name('answer'));
    }

    /**
     * Returns the markup for a playback icon.
     *
     * @param string $type Icon type ('play' or 'stop').
     * @return string
     */
    protected function playback_icon(string $type = 'play'): string {
        return html_writer::tag('span', '', [
            'class' => 'musictheory-' . $type . '-icon',
            'aria-hidden' => 'true',
        ]);
    }

    /**
     * Builds a "play" button that plays the given audio events in the browser.
     *
     * @param array $events Audio events as built by \qtype_musictheory\local\audio.
     * @param float $tempo Tempo in beats per minute.
     * @param string $instrument Instrument preset (piano, epiano, organ, guitar).
     * @param string|null $label The button label.
     * @param int $replaylimit Maximum replays (0 = unlimited).
     * @param string|null $instrumentselectid Id of a student instrument selector to honour.
     * @param string|null $temposliderid Id of a student tempo slider to honour.
     * @param bool $metronome Whether a quiet metronome should play along.
     * @param int $beatspermeasure Beats per measure (in quarter-note beats) for the metronome.
     * @param string|null $metronometoggleid Id of a student metronome checkbox to honour.
     * @param string $cssclass Extra CSS class for the button.
     * @param bool $countin Whether to play a count-in.
     * @param string $timesig Time signature for the count-in/metronome.
     * @param array $livedata Metadata for fetching events for the current response.
     * @return string HTML for the button, or an empty string if there is nothing to play.
     */
    protected function audio_play_button(
        array $events,
        float $tempo = 90.0,
        string $instrument = 'piano',
        ?string $label = null,
        int $replaylimit = 0,
        ?string $instrumentselectid = null,
        ?string $temposliderid = null,
        bool $metronome = false,
        int $beatspermeasure = 4,
        ?string $metronometoggleid = null,
        string $cssclass = '',
        bool $countin = false,
        string $timesig = '',
        array $livedata = []
    ): string {
        if (empty($events) && empty($livedata)) {
            return '';
        }
        $this->page->requires->js_call_amd('qtype_musictheory/answerplayer', 'init');
        if ($label === null) {
            $label = get_string('playaudio', 'qtype_musictheory');
        }
        $class = 'musictheory-playanswer btn btn-secondary btn-sm';
        if ($cssclass !== '') {
            $class .= ' ' . $cssclass;
        }
        $attributes = [
            'type' => 'button',
            'class' => $class,
            'data-musictheory-events' => json_encode($events),
            'data-musictheory-tempo' => $tempo,
            'data-musictheory-instrument' => $instrument,
            'data-musictheory-replaylimit' => $replaylimit,
        ];
        if ($instrumentselectid !== null) {
            $attributes['data-musictheory-instrument-select'] = $instrumentselectid;
        }
        if ($temposliderid !== null) {
            $attributes['data-musictheory-tempo-select'] = $temposliderid;
        }
        if ($metronome) {
            $attributes['data-musictheory-metronome'] = '1';
            $attributes['data-musictheory-beats-per-measure'] = max(1, $beatspermeasure);
            if ($metronometoggleid !== null) {
                $attributes['data-musictheory-metronome-toggle'] = $metronometoggleid;
            }
        }
        if ($countin) {
            $attributes['data-musictheory-countin'] = '1';
        }
        if ($timesig !== '') {
            $attributes['data-musictheory-timesig'] = $timesig;
        }
        if (!empty($livedata)) {
            $attributes['data-musictheory-live'] = '1';
            $attributes['data-musictheory-response-fields'] = json_encode($livedata['responsefields']);
            $attributes['data-musictheory-questionid'] = $livedata['questionid'];
            $attributes['data-musictheory-qubaid'] = $livedata['qubaid'];
            $attributes['data-musictheory-qaid'] = $livedata['qaid'];
            $attributes['data-musictheory-slot'] = $livedata['slot'];
            $attributes['data-musictheory-checksum'] = $livedata['checksum'];
        }
        $content = $this->playback_icon() .
                html_writer::tag('span', $label, ['class' => 'musictheory-play-label']);
        return html_writer::tag('button', $content, $attributes);
    }

    /**
     * Builds the metadata used to fetch playback events for the current answer.
     *
     * @param question_attempt $qa
     * @param question_definition $question
     * @return array Empty when live playback cannot be used (for example preview).
     */
    protected function live_audio_params(question_attempt $qa, $question): array {
        $qaid = (int) $qa->get_database_id();
        $qubaid = (int) $qa->get_usage_id();
        $questionid = (int) $qa->get_question_id();
        $slot = (int) $qa->get_slot();
        if ($qaid <= 0 || $qubaid <= 0 || $questionid <= 0 || $slot <= 0) {
            return [];
        }

        $responsefields = [];
        if (method_exists($question, 'get_expected_data')) {
            foreach (array_keys($question->get_expected_data()) as $key) {
                $responsefields[$key] = $qa->get_qt_field_name($key);
            }
        }
        if (empty($responsefields)) {
            return [];
        }

        return [
            'responsefields' => $responsefields,
            'questionid' => $questionid,
            'qubaid' => $qubaid,
            'qaid' => $qaid,
            'slot' => $slot,
            'checksum' => \qtype_musictheory\local\live_audio::checksum($qubaid, $questionid, $qaid, $slot),
        ];
    }

    /**
     * Returns the optional keyboard input setting for a question.
     *
     * @param question_definition $question
     * @return int 0 = off, 1 = student choice, 2 = keyboard only.
     */
    protected function keyboard_input_setting($question): int {
        $setting = isset($question->musictheory_keyboardinput) ?
                (int) $question->musictheory_keyboardinput : 0;
        return in_array($setting, [0, 1, 2], true) ? $setting : 0;
    }

    /**
     * Generates note labels for the pitch picker.
     *
     * @param question_definition $question
     * @return array
     */
    protected function pitchpicker_labels($question): array {
        $sharp = [
            ['C', 'n'], ['C', '#'], ['D', 'n'], ['D', '#'], ['E', 'n'], ['F', 'n'],
            ['F', '#'], ['G', 'n'], ['G', '#'], ['A', 'n'], ['A', '#'], ['B', 'n'],
        ];
        return $this->pitchpicker_name_map($question, $sharp);
    }

    /**
     * Returns display labels for every MIDI note using the flat-side spelling.
     *
     * The default label map ({@see pitchpicker_labels()}) names black keys from
     * the sharp side. Notes selected from an answer token keep the spelling of
     * that token, so a flat token such as Ab3 or Cb4 must not be announced as
     * Gis3 or H3. Pitch classes without a flat-side spelling (white keys other
     * than the Cb/Fb positions) fall back to their natural name.
     *
     * @param question_definition $question The question being rendered.
     * @return string[] MIDI note as string, localized note name as value.
     */
    protected function pitchpicker_flatlabels($question): array {
        $flat = [
            ['C', 'n'], ['D', 'b'], ['D', 'n'], ['E', 'b'], ['F', 'b'], ['F', 'n'],
            ['G', 'b'], ['G', 'n'], ['A', 'b'], ['A', 'n'], ['B', 'b'], ['C', 'b'],
        ];
        return $this->pitchpicker_name_map($question, $flat);
    }

    /**
     * Builds a MIDI-to-note-name map from a letter/accidental table.
     *
     * @param question_definition $question The question being rendered.
     * @param array[] $table One [letter, accidental] pair per pitch class.
     * @return string[] MIDI note as string, localized note name as value.
     */
    private function pitchpicker_name_map($question, array $table): array {
        $labels = [];
        for ($midi = 21; $midi <= 108; $midi++) {
            $pc = $midi % 12;
            $register = intdiv($midi, 12) - 1;
            if ($table[$pc] === ['C', 'b']) {
                // Cb sits one semitone below Cn, so its register is one higher
                // than the midi-to-register formula suggests (Cb4 is midi 59).
                $register++;
            }
            $labels[(string) $midi] = $question->format_note_name(
                $table[$pc][0],
                $table[$pc][1],
                $register,
                true
            );
        }
        return $labels;
    }

    /**
     * Builds the configuration for the accessible pitch picker.
     *
     * @param question_attempt $qa
     * @param question_definition $question
     * @param array $overrides
     * @return array
     */
    protected function pitchpicker_config(question_attempt $qa, $question, array $overrides = []): array {
        $setting = isset($question->musictheory_keyboardinput) ?
                (int) $question->musictheory_keyboardinput : 0;
        $config = [
            'inputname' => $qa->get_qt_field_name('answer'),
            'subtype' => 'keyboard-input',
            'mode' => 'single',
            'maxkeys' => 1,
            'clef' => isset($question->musictheory_clef) ? (string) $question->musictheory_clef : 'treble',
            'readonly' => false,
            'instrument' => $this->effective_instrument($question),
            'labels' => $this->pitchpicker_labels($question),
            'flatlabels' => $this->pitchpicker_flatlabels($question),
            'allowaccidentals' => true,
            'showtoggle' => false,
            'defaultmode' => 'staff',
            'strstaff' => get_string('inputmode_staff', 'qtype_musictheory'),
            'strkeyboard' => get_string('inputmode_keyboard', 'qtype_musictheory'),
            'strlabels' => get_string('keyboard_labels', 'qtype_musictheory'),
            'strsound' => get_string('keyboard_sound', 'qtype_musictheory'),
            'strclear' => get_string('keyboard_clear', 'qtype_musictheory'),
            'strundo' => get_string('keyboard_undo', 'qtype_musictheory'),
            'strspelling' => get_string('keyboard_spelling', 'qtype_musictheory'),
            'strremove' => get_string('keyboard_remove_note', 'qtype_musictheory'),
            'strlimit' => get_string('keyboard_limit', 'qtype_musictheory'),
            'strnone' => get_string('keyboard_noneselected', 'qtype_musictheory'),
            'stroctaveup' => get_string('keyboard_octaveup', 'qtype_musictheory'),
            'stroctavedown' => get_string('keyboard_octavedown', 'qtype_musictheory'),
            'strkeyboardgroup' => get_string('keyboard_group', 'qtype_musictheory'),
            'strnoaccidentals' => get_string('keyboard_noaccidentals', 'qtype_musictheory'),
        ];
        if ($setting === 1) {
            $config['showtoggle'] = true;
        } else if ($setting === 2) {
            $config['defaultmode'] = 'keyboard';
        }
        foreach ($overrides as $key => $value) {
            $config[$key] = $value;
        }
        if (!empty($config['readonly'])) {
            $config['showtoggle'] = false;
        } else if ($config['showtoggle']) {
            $config['defaultmode'] = 'staff';
        }
        return $config;
    }

    /**
     * Renders the pitch picker container.
     *
     * @param question_attempt $qa
     * @param question_definition $question
     * @param array $overrides
     * @return string
     */
    protected function pitchpicker_html(question_attempt $qa, $question, array $overrides = []): string {
        $config = $this->pitchpicker_config($qa, $question, $overrides);
        $containerid = 'musictheory_picker_' . str_replace([':', ' '], '-', $config['inputname']);
        $this->page->requires->js_call_amd('qtype_musictheory/pitchpicker', 'init', [$containerid]);
        return html_writer::tag('div', '', [
            'id' => $containerid,
            'class' => 'ablock musictheory-keyboardinput',
            'data-musictheory-picker' => json_encode($config),
        ]);
    }

    /**
     * Builds the "play my answer" and "play the correct answer" controls for a
     * question, based on the question type's get_audio_events() implementation.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string HTML for the controls, or an empty string when the question
     *      type does not support audio playback.
     */
    protected function audio_controls(question_attempt $qa, question_display_options $options): string {
        $question = $qa->get_question();
        if (!method_exists($question, 'get_audio_events')) {
            return '';
        }

        $buttons = '';

        $tempo = isset($question->musictheory_tempo) ? (float) $question->musictheory_tempo : 90.0;
        $instrument = $this->effective_instrument($question);
        $selectid = !empty($question->musictheory_studentinstrument) ? $this->audio_instrument_select_id($qa) : null;
        $selector = $this->audio_instrument_selector($qa);
        $temposliderid = $this->tempo_slider_id($qa);
        [$metronome, $beatspermeasure, $countin, $timesig] = $this->metronome_options($question);
        $metronometoggleid = $metronome ? $this->metronome_toggle_id($qa) : null;

        $metronometoggle = '';
        if ($metronome) {
            $checkbox = html_writer::empty_tag('input', [
                'type' => 'checkbox',
                'id' => $metronometoggleid,
                'checked' => 'checked',
            ]);
            $label = html_writer::tag(
                'label',
                get_string('metronome_toggle', 'qtype_musictheory'),
                ['for' => $metronometoggleid]
            );
            $metronometoggle = html_writer::tag(
                'span',
                $checkbox . ' ' . $label,
                ['class' => 'musictheory-metronome-toggle']
            );
        }

        $response = [];
        foreach ($question->get_expected_data() as $key => $type) {
            $value = $qa->get_last_qt_var($key);
            if ($value !== null && $value !== '') {
                $response[$key] = $value;
            }
        }
        // The play-my-answer control is only offered when the teacher enabled it
        // and the subtype does not already provide its own editor play control.
        // Old graphical subtypes use live metadata so the button reflects edits
        // made before the student submits the answer.
        if (
            !empty($question->musictheory_playanswer) &&
                !$this->editor_provides_playanswer($question)
        ) {
            $events = !empty($response) ? $question->get_audio_events($response) : [];
            $livedata = $this->live_audio_params($qa, $question);
            $canlive = !empty($livedata) && !$options->readonly;
            if (!empty($events) || $canlive) {
                $buttons .= $this->audio_play_button(
                    $events,
                    $tempo,
                    $instrument,
                    get_string('playmyanswer', 'qtype_musictheory'),
                    0,
                    $selectid,
                    $temposliderid,
                    $metronome,
                    $beatspermeasure,
                    $metronometoggleid,
                    'btn-primary musictheory-playmyanswer',
                    $countin,
                    $timesig,
                    $canlive ? $livedata : []
                );
            }
        }

        if ($options->rightanswer) {
            $events = $question->get_audio_events();
            if (!empty($events)) {
                $buttons .= $this->audio_play_button(
                    $events,
                    $tempo,
                    $instrument,
                    get_string('playcorrectanswer', 'qtype_musictheory'),
                    0,
                    $selectid,
                    $temposliderid,
                    $metronome,
                    $beatspermeasure,
                    $metronometoggleid,
                    'btn-outline-secondary musictheory-playcorrectanswer',
                    $countin,
                    $timesig
                );
            }
        }

        $content = $selector . $metronometoggle . $buttons;
        return $content === '' ? '' : html_writer::tag('div', $content, [
            'class' => 'musictheory-audio musictheory-playback-controls',
            'id' => $this->audio_controls_id($qa),
        ]);
    }

    /**
     * Wraps a notation/audio prompt and answer controls in a responsive card.
     *
     * @param string $prompt
     * @param string $fields
     * @return string
     */
    protected function answer_card(string $prompt, string $fields): string {
        if (trim($prompt) === '' && trim($fields) === '') {
            return '';
        }

        $classes = 'musictheory-answer-card';
        if (trim($fields) !== '') {
            $classes .= ' musictheory-answer-card-with-fields';
        }

        $html = html_writer::start_div($classes);
        $html .= html_writer::div($prompt, 'musictheory-answer-prompt');
        if (trim($fields) !== '') {
            $html .= html_writer::div($fields, 'musictheory-answer-fields');
        }
        $html .= html_writer::end_div();
        return $html;
    }

    /**
     * Renders one labelled answer field.
     *
     * @param string $label
     * @param string $control
     * @param string|null $for Id of a single associated control.
     * @return string
     */
    protected function answer_field(string $label, string $control, ?string $for = null): string {
        $labelid = html_writer::random_id('musictheory-answer-label');
        $html = html_writer::start_div('musictheory-answer-field');
        if ($for !== null) {
            $html .= html_writer::tag('label', $label, [
                'class' => 'musictheory-answer-label',
                'for' => $for,
            ]);
        } else {
            $html .= html_writer::tag('span', $label, [
                'class' => 'musictheory-answer-label',
                'id' => $labelid,
            ]);
        }
        $attributes = ['class' => 'musictheory-answer-control'];
        if ($for === null) {
            $attributes['role'] = 'group';
            $attributes['aria-labelledby'] = $labelid;
        }
        $html .= html_writer::div($control, '', $attributes);
        $html .= html_writer::end_div();
        return $html;
    }

    /**
     * Renders a small caption above answer fields.
     *
     * @param string $text
     * @return string
     */
    protected function answer_caption(string $text): string {
        return html_writer::div($text, 'musictheory-answer-caption');
    }

    /**
     * Returns the effective note naming system for a question.
     *
     * @param question_definition $question
     * @return string
     */
    protected function note_naming_system($question): string {
        $override = isset($question->musictheory_notenaming) ?
                (string) $question->musictheory_notenaming : '';
        return \qtype_musictheory\local\note_names::resolve($override);
    }

    /**
     * Returns the options XML that may be sent to the browser.
     *
     * Aural writing questions must not expose their answer-bearing elements in
     * the page DOM, so subclasses can override this to strip them.
     *
     * @param question_definition $question
     * @return string
     */
    protected function client_options_xml($question): string {
        return isset($question->musictheory_optionsxml) ? (string) $question->musictheory_optionsxml : '';
    }

    /**
     * Removes the given element names from an XML document.
     *
     * Returns an empty string if the XML cannot be parsed, so an answer is
     * never exposed accidentally.
     *
     * @param string $xml
     * @param string[] $tags
     * @return string
     */
    protected static function strip_xml_elements(string $xml, array $tags): string {
        if (trim($xml) === '') {
            return '';
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded || !$document->documentElement) {
            return '';
        }
        foreach ($tags as $tag) {
            $matches = [];
            foreach ($document->getElementsByTagName($tag) as $node) {
                $matches[] = $node;
            }
            foreach ($matches as $node) {
                if ($node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }
        return (string) $document->saveXML($document->documentElement);
    }

    /**
     * Renders a combined note select plus hidden letter/accidental fields.
     *
     * @param string $letterfield
     * @param string $accidentalfield
     * @param string $selectedletter
     * @param string $selectedaccidental
     * @param string $system
     * @param string[] $accidentals
     * @param string $feedbackclass
     * @param bool $readonly
     * @return string
     */
    protected function combined_note_select(
        string $letterfield,
        string $accidentalfield,
        string $selectedletter,
        string $selectedaccidental,
        string $system,
        array $accidentals = ['n', '#', 'b'],
        string $feedbackclass = '',
        bool $readonly = false
    ): string {
        static $jsloaded = false;
        if (!$jsloaded) {
            $this->page->requires->js_call_amd('qtype_musictheory/notenaming', 'init');
            $jsloaded = true;
        }

        $letters = ['C', 'D', 'E', 'F', 'G', 'A', 'B'];
        $options = ['' => get_string('selectanoption', 'qtype_musictheory')] +
                \qtype_musictheory\local\note_names::note_options($letters, $accidentals, null, $system);
        $selected = ($selectedletter !== '' && $selectedaccidental !== '') ?
                $selectedletter . $selectedaccidental : '';
        $selectid = $accidentalfield . '_note_select';
        $class = 'musictheory-note-select';
        if ($feedbackclass !== '') {
            $class .= ' ' . $feedbackclass;
        }
        $attributes = [
            'id' => $selectid,
            'class' => $class,
            'data-musictheory-note-select' => '1',
            'data-letter-field' => $letterfield,
            'data-accidental-field' => $accidentalfield,
            'data-system' => $system,
        ];
        if ($readonly) {
            $attributes['disabled'] = 'true';
        }

        $html = html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => $letterfield,
            'id' => $letterfield,
            'value' => $selectedletter,
        ]);
        $html .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => $accidentalfield,
            'id' => $accidentalfield,
            'value' => $selectedaccidental,
        ]);
        $html .= html_writer::select($options, '', $selected, false, $attributes);
        return $html;
    }

    /**
     * Handles the feedback operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function feedback(question_attempt $qa, question_display_options $options) {
        $output = '';
        $hint = null;

        if ($options->feedback) {
            $output .= html_writer::nonempty_tag('div', $this->specific_feedback($qa), ['class' => 'specificfeedback']);
            $hint = $qa->get_applicable_hint();
        }

        if ($options->numpartscorrect) {
            $output .= html_writer::nonempty_tag('div', $this->num_parts_correct($qa), ['class' => 'numpartscorrect']);
        }

        if ($hint) {
            $output .= $this->hint($qa, $hint);
        }

        if ($options->generalfeedback) {
            $output .= html_writer::nonempty_tag('div', $this->general_feedback($qa), ['class' => 'generalfeedback']);
        }

        // Adds a div that can be replaced by the music UI.
        if ($options->rightanswer) {
            $question = $qa->get_question();
            $expecteddata = $question->get_expected_data();
            $response = [];
            foreach ($expecteddata as $key => $fieldtype) {
                $response[$key] = $qa->get_last_qt_var($key);
            }
            $fieldname = array_key_first($expecteddata);
            $grade = $question->grade_response($response);
            $fraction = intval(round($grade[0], 3) * 1000);
            if ($fraction < 1000) {
                $rightanswerdivid = 'musictheory_correctanswerdiv_' .
                        $qa->get_qt_field_name($fieldname);
                $rightanswerattributes = [
                    'class' => 'rightanswer',
                    'name'  => $rightanswerdivid,
                    'id'    => $rightanswerdivid,
                ];
                $output .= html_writer::nonempty_tag('div', $this->correct_response($qa), $rightanswerattributes);
            }
        }

        return $output;
    }
}
