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
 * This file defines question and grading strategy classes for music theory
 * question subtypes related to keyboard input.
 *
 * @package    qtype_musictheory
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * The music theory keyboard input question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_keyboard_input extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_keyboard_allornothing',
        ];
    }

    /**
     * Returns the expected data.
     */
    public function get_expected_data() {
        return ['answer' => PARAM_CLEANHTML];
    }

    /**
     * Returns the keyboard answer mode.
     *
     * @return string
     */
    private function keyboard_mode(): string {
        $mode = isset($this->musictheory_keyboardmode) ? (string) $this->musictheory_keyboardmode : 'single';
        return in_array($mode, ['single', 'chord', 'sequence'], true) ? $mode : 'single';
    }

    /**
     * Returns canonical target notes for multi-note keyboard questions.
     *
     * @return string[]
     */
    private function keyboard_target_notes(): array {
        $raw = trim((string) ($this->musictheory_keyboardnotes ?? ''));
        if ($raw === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw)), static function ($note) {
            return $note !== '';
        }));
    }

    /**
     * Converts a canonical note name to a keyboard answer token.
     *
     * @param string $note
     * @return string|null
     */
    private function keyboard_note_token(string $note): ?string {
        if (!preg_match('/^([A-G])(n|#|b|x|bb)?(\d)$/', $note, $matches)) {
            return null;
        }
        $noteobject = new Note($matches[1], $matches[2] !== '' ? $matches[2] : 'n', (int) $matches[3]);
        $pcreg = $noteobject->getPitchClassKeyboardRegister();
        return $pcreg['pitchclass'] . '-' . $pcreg['register'];
    }

    /**
     * Returns the MIDI value represented by a keyboard token.
     *
     * @param string $token
     * @return int|null
     */
    private function keyboard_token_midi(string $token): ?int {
        $parts = explode('-', $token);
        if (count($parts) < 2) {
            return null;
        }
        return ((int) $parts[1] + 1) * 12 + (int) $parts[0];
    }

    /**
     * Returns a human-readable name for a keyboard token.
     *
     * @param string $token
     * @return string
     */
    private function keyboard_token_name(string $token): string {
        $parts = explode('-', $token);
        if (count($parts) < 2) {
            return $token;
        }
        $names = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
        $name = $names[((int) $parts[0] % 12 + 12) % 12];
        $letter = $name[0];
        $accidental = strlen($name) > 1 ? substr($name, 1) : 'n';
        return $this->format_note_name($letter, $accidental, (int) $parts[1], true);
    }

    /**
     * Splits a keyboard answer into tokens.
     *
     * @param mixed $answer
     * @return string[]
     */
    private function keyboard_answer_tokens($answer): array {
        $raw = trim((string) $answer);
        if ($raw === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw)), static function ($token) {
            return $token !== '' && preg_match('/^\d+-\d+$/', $token);
        }));
    }

    /**
     * Handles the grade response operation.
     *
     * @param array $response The parameter value.
     */
    public function grade_response(array $response) {
        $correctresponse = $this->get_correct_response();
        $params = [];
        $params['considerregister'] = $this->musictheory_considerregister;
        $params['mode'] = $this->keyboard_mode();

        return $this->gradingstrategy->grade($response, $correctresponse, $params);
    }

    /**
     * Returns the correct response.
     */
    public function get_correct_response() {
        $mode = $this->keyboard_mode();
        if ($mode !== 'single') {
            $tokens = [];
            foreach ($this->keyboard_target_notes() as $note) {
                $token = $this->keyboard_note_token($note);
                if ($token !== null) {
                    $tokens[] = $token;
                }
            }
            if ($mode === 'chord') {
                usort($tokens, function ($a, $b) {
                    return ($this->keyboard_token_midi($a) ?? 0) <=> ($this->keyboard_token_midi($b) ?? 0);
                });
            }
            return ['answer' => implode(',', $tokens)];
        }

        $ltr = $this->musictheory_givennoteletter;
        $acc = $this->musictheory_givennoteaccidental;
        if ($this->musictheory_considerregister) {
            $reg = $this->musictheory_givennoteregister;
        } else {
            $reg = 4;
        }
        $note = new Note($ltr, $acc, $reg);
        $pcreg = $note->getPitchClassKeyboardRegister();
        return ['answer' => $pcreg['pitchclass'] . '-' . $pcreg['register']];
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        $resp = $response !== null ? $response : $this->get_correct_response();
        $tokens = $this->keyboard_answer_tokens($resp['answer'] ?? '');
        $midis = [];
        foreach ($tokens as $token) {
            $midi = $this->keyboard_token_midi($token);
            if ($midi !== null) {
                $midis[] = $midi;
            }
        }
        if (empty($midis)) {
            return [];
        }
        $mode = $this->keyboard_mode();
        if ($mode === 'chord' || (count($midis) > 1 && $mode !== 'sequence')) {
            return [\qtype_musictheory\local\audio::chord_event($midis)];
        }
        $events = [];
        foreach ($midis as $index => $midi) {
            $events[] = \qtype_musictheory\local\audio::note_event($midi, (float) $index, 1.0);
        }
        return $events;
    }

    /**
     * Returns whether the complete response.
     *
     * @param array $response The parameter value.
     */
    public function is_complete_response(array $response) {
        if (!isset($response['answer'])) {
            return false;
        }
        $tokens = $this->keyboard_answer_tokens($response['answer']);
        $correct = $this->keyboard_answer_tokens($this->get_correct_response()['answer'] ?? '');
        return count($tokens) > 0 && count($tokens) === count($correct);
    }

    /**
     * Returns whether the same response.
     *
     * @param array $prevresponse The parameter value.
     * @param array $newresponse The parameter value.
     */
    public function is_same_response(array $prevresponse, array $newresponse) {
        return question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'answer'
        );
    }

    /**
     * Handles the summarise response operation.
     *
     * @param array $response The parameter value.
     */
    public function summarise_response(array $response) {
        if (!array_key_exists('answer', $response)) {
            return null;
        }
        $names = [];
        foreach ($this->keyboard_answer_tokens($response['answer']) as $token) {
            $names[] = $this->keyboard_token_name($token);
        }
        return implode(', ', $names);
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        $tokens = $this->keyboard_answer_tokens($response['answer'] ?? '');
        $correct = $this->keyboard_answer_tokens($this->get_correct_response()['answer'] ?? '');
        if (empty($tokens)) {
            return get_string('validationerror_empty', 'qtype_musictheory');
        }
        if (count($tokens) !== count($correct)) {
            return get_string('validationerror_keyboard_note_count', 'qtype_musictheory', count($correct));
        }
        return '';
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        if ($this->keyboard_mode() !== 'single') {
            $names = [];
            foreach ($this->keyboard_target_notes() as $note) {
                if (preg_match('/^([A-G])(n|#|b|x|bb)?(\d)$/', $note, $matches)) {
                    $names[] = $this->format_note_name(
                        $matches[1],
                        $matches[2] !== '' ? $matches[2] : 'n',
                        (int) $matches[3],
                        true
                    );
                }
            }
            return get_string('questiontext_keyboard_input_notes', 'qtype_musictheory') . ': <b>' .
                    implode(', ', $names) . '</b>';
        }

        $qtext = get_string('questiontext_keyboard_input', 'qtype_musictheory');
        switch ($this->musictheory_givennoteaccidental) {
            case 'n':
                $acc = '';
                break;
            case 'b':
            case 'x':
            case 'bb':
                $acc = get_string('acc_' . $this->musictheory_givennoteaccidental, 'qtype_musictheory');
                break;
            case '#':
                $acc = get_string('acc_sharp', 'qtype_musictheory');
                break;
        }
        $note = get_string('note' . strtolower($this->musictheory_givennoteletter), 'qtype_musictheory');
        $note .= $acc;
        if ($this->musictheory_considerregister) {
            $note .= $this->musictheory_givennoteregister;
        }
        return $qtext . ': <b>' . $note . '</b>';
    }
}

/**
 * A randomly generated keyboard input question.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_keyboard_input_random extends qtype_musictheory_keyboard_input {
    /**
     * Generates a random target note for the attempt.
     *
     * @param question_attempt_step $step
     * @param mixed $variant
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        if (!$this->apply_random_example('keyboard-input-random')) {
            $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
            $this->musictheory_givennoteletter = qtype_musictheory_randomiser::get_random_field($letters);
            $this->musictheory_givennoteaccidental = $this->musictheory_includealterations ?
                    qtype_musictheory_randomiser::get_random_accidental(false) : 'n';
            $this->musictheory_givennoteregister = (string) random_int(3, 5);
        }
        $step->set_qt_var('_var_givennoteletter', $this->musictheory_givennoteletter);
        $step->set_qt_var('_var_givennoteaccidental', $this->musictheory_givennoteaccidental);
        $step->set_qt_var('_var_givennoteregister', $this->musictheory_givennoteregister);
        $step->set_qt_var('_var_considerregister', $this->musictheory_considerregister);
        $step->set_qt_var('_var_includealterations', $this->musictheory_includealterations);
        $this->set_random_attempt_questiontext($step);
        parent::start_attempt($step, $variant);
    }

    /**
     * Restores the random target note for an attempt.
     *
     * @param question_attempt_step $step
     */
    public function apply_attempt_state(question_attempt_step $step) {
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_considerregister = $step->get_qt_var('_var_considerregister');
        $this->musictheory_includealterations = $step->get_qt_var('_var_includealterations');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}

/**
 * A grading strategy that applies the all-or-nothing approach for keyboard
 * input questions, considering the register as appropriate.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_keyboard_allornothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     * @param mixed $params The parameter value.
     */
    public function grade($response, $correctresponse, $params = null) {
        $answer = isset($response['answer']) ? (string) $response['answer'] : '';
        $correct = isset($correctresponse['answer']) ? (string) $correctresponse['answer'] : '';
        if ($answer === '' || $correct === '') {
            return [0, question_state::graded_state_for_fraction(0)];
        }
        $mode = isset($params['mode']) ? (string) $params['mode'] : 'single';
        $atokens = array_values(array_filter(array_map('trim', explode(',', $answer)), static function ($token) {
            return $token !== '';
        }));
        $ctokens = array_values(array_filter(array_map('trim', explode(',', $correct)), static function ($token) {
            return $token !== '';
        }));
        if (count($atokens) !== count($ctokens) || count($ctokens) === 0) {
            return [0, question_state::graded_state_for_fraction(0)];
        }
        if ($mode === 'chord') {
            $sort = static function ($a, $b) {
                $aparts = explode('-', $a);
                $bparts = explode('-', $b);
                $amidi = ((int) ($aparts[1] ?? 0) + 1) * 12 + (int) ($aparts[0] ?? 0);
                $bmidi = ((int) ($bparts[1] ?? 0) + 1) * 12 + (int) ($bparts[0] ?? 0);
                return $amidi <=> $bmidi;
            };
            usort($atokens, $sort);
            usort($ctokens, $sort);
        }
        foreach ($ctokens as $index => $correcttoken) {
            $aparts = explode('-', $atokens[$index]);
            $cparts = explode('-', $correcttoken);
            if (count($aparts) < 2 || count($cparts) < 2) {
                return [0, question_state::graded_state_for_fraction(0)];
            }
            if ((int) $aparts[0] !== (int) $cparts[0]) {
                return [0, question_state::graded_state_for_fraction(0)];
            }
            if (!empty($params['considerregister']) && (int) $aparts[1] !== (int) $cparts[1]) {
                return [0, question_state::graded_state_for_fraction(0)];
            }
        }
        return [1, question_state::graded_state_for_fraction(1)];
    }
}
