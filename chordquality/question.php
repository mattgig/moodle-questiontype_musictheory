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
 * question subtypes related to chordquality.
 *
 * @package    qtype_musictheory
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * The music theory chord quality writing question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordquality_write extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_chordqualitywrite_allornothing',
        ];
    }

    /**
     * Returns the expected data.
     */
    public function get_expected_data() {
        return ['answer' => PARAM_CLEANHTML];
    }

    /**
     * Handles the grade response operation.
     *
     * @param array $response The parameter value.
     */
    public function grade_response(array $response) {
        $correctresponse = $this->get_correct_response();
        return $this->gradingstrategy->grade($response, $correctresponse);
    }

    /**
     * Returns the correct response.
     */
    public function get_correct_response() {
        switch ($this->musictheory_chordquality) {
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
        if ($this->musictheory_clef === 'treble') {
            $reg = 4;
        } else {
            $reg = 3;
        }
        $root = new Note($this->musictheory_givennoteletter, $this->musictheory_givennoteaccidental, $reg);
        $chord = new Chord($root, $quality, 0);
        return ['answer' => (string) $chord];
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        $resp = $response !== null ? $response : $this->get_correct_response();
        if (empty($resp['answer'])) {
            return [];
        }
        return \qtype_musictheory\local\audio::events_from_note_list($resp['answer'], true);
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

        $regex = '/^([A-G](n|\#|b|x|bb)[1-6]){1}(,[A-G](n|\#|b|x|bb)[1-6])*$/';
        return preg_match($regex, $response['answer']);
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
        } else {
            return $this->format_note_list(str_replace(' ', '', $response['answer']));
        }
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        if (empty($response['answer'])) {
            return get_string('validationerror_empty', 'qtype_musictheory');
        } else if (preg_match('/\s/', $response['answer'])) {
            return get_string('validationerror_whitespace', 'qtype_musictheory');
        }

        global $OUTPUT;
        $help = $OUTPUT->help_icon('chordquality_write_questionastext', 'qtype_musictheory', true);
        return get_string('validationerror_invalidsyntax', 'qtype_musictheory') . $help;
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        $qtext = get_string('questiontext_chordquality_write', 'qtype_musictheory');
        $chord = $this->format_note_name(
            $this->musictheory_givennoteletter,
            $this->musictheory_givennoteaccidental
        ) .
                ' ' . $this->format_chord_quality_name($this->musictheory_chordquality);

        return $qtext . ': <b>' . $chord . '</b>';
    }

    /**
     * Returns the number of notes in the correct answer for this question.
     *
     * @return integer The number of notes in the correct answer.
     */
    public function get_answer_num_notes() {
        $correctresponsearray = $this->get_correct_response();
        $correctresponse = $correctresponsearray['answer'];
        $maxnotes = count(explode(',', $correctresponse));
        return $maxnotes;
    }
}

/**
 * The music theory random chord quality writing question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordquality_write_random extends qtype_musictheory_chordquality_write {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        if (!$this->apply_random_example('chordquality-write-random')) {
            $this->musictheory_clef = qtype_musictheory_randomiser::get_random_field($this->musictheory_clef_random);
            $this->musictheory_chordquality = qtype_musictheory_randomiser::get_random_field(
                $this->musictheory_chordquality_random
            );
            $chordroot = qtype_musictheory_randomiser::get_random_chord_root(
                $this->musictheory_chordquality,
                $this->musictheory_avoiddoubleaccidentals
            );
            $this->musictheory_givennoteletter = $chordroot->getLetter();
            $this->musictheory_givennoteaccidental = $chordroot->getAccidental();
        }
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'chordquality-write');
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_chordquality', $this->musictheory_chordquality);
        $step->set_qt_var('_var_givennoteletter', $this->musictheory_givennoteletter);
        $step->set_qt_var('_var_givennoteaccidental', $this->musictheory_givennoteaccidental);
        $step->set_qt_var('_var_optionsxml', $this->musictheory_optionsxml);
        $this->set_random_attempt_questiontext($step);
        parent::start_attempt($step, $variant);
    }

    /**
     * Handles the apply attempt state operation.
     *
     * @param question_attempt_step $step The parameter value.
     */
    public function apply_attempt_state(question_attempt_step $step) {
        $this->musictheory_clef = $step->get_qt_var('_var_clef');
        $this->musictheory_chordquality = $step->get_qt_var('_var_chordquality');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}

/**
 * The music theory chord quality identification question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordquality_identify extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_all_or_nothing',
        ];
    }

    /**
     * Handles the grade response operation.
     *
     * @param array $response The parameter value.
     */
    public function grade_response(array $response) {

        $correctresponse = $this->get_correct_response();
        return $this->gradingstrategy->grade($response, $correctresponse);
    }

    /**
     * Returns the correct response.
     */
    public function get_correct_response() {
        $corrresp = [
            'musictheory_answer_rootletter'   => $this->musictheory_givennoteletter,
            'musictheory_answer_rootacc'      => $this->musictheory_givennoteaccidental,
            'musictheory_answer_chordquality' => $this->musictheory_chordquality,
        ];
        return $corrresp;
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        $resp = $response !== null ? $response : $this->get_correct_response();
        if (empty($resp['musictheory_answer_rootletter']) || empty($resp['musictheory_answer_chordquality'])) {
            return [];
        }
        switch ($resp['musictheory_answer_chordquality']) {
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
        $reg = ($this->musictheory_clef === 'treble') ? 4 : 3;
        $root = new Note(
            $resp['musictheory_answer_rootletter'],
            !empty($resp['musictheory_answer_rootacc']) ? $resp['musictheory_answer_rootacc'] : 'n',
            $reg
        );
        $chord = new Chord($root, $quality, 0);
        return \qtype_musictheory\local\audio::events_from_note_list((string) $chord, true);
    }

    /**
     * Returns the num parts right.
     *
     * @param array $response The parameter value.
     */
    public function get_num_parts_right(array $response) {
        $correct = $this->get_correct_response();
        $parts = 0;
        if (($response['musictheory_answer_rootletter'] ?? null) === ($correct['musictheory_answer_rootletter'] ?? null)) {
            $parts++;
        }
        if (($response['musictheory_answer_rootacc'] ?? null) === ($correct['musictheory_answer_rootacc'] ?? null)) {
            $parts++;
        }
        if (($response['musictheory_answer_chordquality'] ?? null) === ($correct['musictheory_answer_chordquality'] ?? null)) {
            $parts++;
        }
        return [$parts, 3];
    }

    /**
     * Returns the expected data.
     */
    public function get_expected_data() {
        $expdata = [
            'musictheory_answer_rootletter'   => PARAM_TEXT,
            'musictheory_answer_rootacc'      => PARAM_TEXT,
            'musictheory_answer_chordquality' => PARAM_TEXT,
        ];
        return $expdata;
    }

    /**
     * Returns whether the complete response.
     *
     * @param array $response The parameter value.
     */
    public function is_complete_response(array $response) {

        if (
            !isset($response['musictheory_answer_rootletter']) ||
                !isset($response['musictheory_answer_rootacc']) ||
                !isset($response['musictheory_answer_chordquality'])
        ) {
            return false;
        }

        return (!empty($response['musictheory_answer_rootletter']) &&
                !empty($response['musictheory_answer_rootacc']) &&
                !empty($response['musictheory_answer_chordquality']));
    }

    /**
     * Returns whether the same response.
     *
     * @param array $prevresponse The parameter value.
     * @param array $newresponse The parameter value.
     */
    public function is_same_response(array $prevresponse, array $newresponse) {
        $samerootletter = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_rootletter'
        );
        $samerootacc = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_rootacc'
        );
        $samechordquality = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_chordquality'
        );
        return ($samerootletter && $samerootacc && $samechordquality);
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        return get_string('validationerror_chordquality_identify', 'qtype_musictheory');
    }

    /**
     * Handles the summarise response operation.
     *
     * @param array $response The parameter value.
     */
    public function summarise_response(array $response) {

        if (
            !isset($response['musictheory_answer_rootletter']) ||
                empty($response['musictheory_answer_rootletter']) ||
                !isset($response['musictheory_answer_rootacc']) ||
                empty($response['musictheory_answer_rootacc']) ||
                !isset($response['musictheory_answer_chordquality']) ||
                empty($response['musictheory_answer_chordquality'])
        ) {
            return '';
        }
        return $this->format_note_name(
            $response['musictheory_answer_rootletter'],
            $response['musictheory_answer_rootacc']
        ) . ' ' .
                $this->format_chord_quality_name($response['musictheory_answer_chordquality']);
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        $qtext = get_string('questiontext_chordquality_identify', 'qtype_musictheory');
        return $qtext . ':';
    }
}

/* *
 * The music theory chord quality random identification question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * The random chord quality identification subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordquality_identify_random extends qtype_musictheory_chordquality_identify {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        if (!$this->apply_random_example('chordquality-identify-random')) {
            $this->musictheory_clef = qtype_musictheory_randomiser::get_random_field($this->musictheory_clef_random);
            $this->musictheory_chordquality = qtype_musictheory_randomiser::get_random_field(
                $this->musictheory_chordquality_random
            );
            $chordroot = qtype_musictheory_randomiser::get_random_chord_root(
                $this->musictheory_chordquality,
                $this->musictheory_avoiddoubleaccidentals
            );
            $this->musictheory_givennoteletter = $chordroot->getLetter();
            $this->musictheory_givennoteaccidental = $chordroot->getAccidental();
        }
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'chordquality-identify');
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_chordquality', $this->musictheory_chordquality);
        $step->set_qt_var('_var_givennoteletter', $this->musictheory_givennoteletter);
        $step->set_qt_var('_var_givennoteaccidental', $this->musictheory_givennoteaccidental);
        $step->set_qt_var('_var_optionsxml', $this->musictheory_optionsxml);
        $this->set_random_attempt_questiontext($step);
        parent::start_attempt($step, $variant);
    }

    /**
     * Handles the apply attempt state operation.
     *
     * @param question_attempt_step $step The parameter value.
     */
    public function apply_attempt_state(question_attempt_step $step) {
        $this->musictheory_clef = $step->get_qt_var('_var_clef');
        $this->musictheory_chordquality = $step->get_qt_var('_var_chordquality');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}

/**
 * A grading strategy that applies the all-or-nothing approach for a chord
 * quality question (ignoring the register).
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_chordqualitywrite_allornothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     */
    public function grade($response, $correctresponse) {

        $fraction = 1;
        $answer = isset($response['answer']) ? (string) $response['answer'] : '';
        $correct = isset($correctresponse['answer']) ? (string) $correctresponse['answer'] : '';
        if ($answer === '' || $correct === '') {
            return [0, question_state::graded_state_for_fraction(0)];
        }
        $resp = explode(',', $answer);
        $corrresp = explode(',', $correct);

        if (count($resp) !== count($corrresp)) {
            return [0, question_state::graded_state_for_fraction(0)];
        }

        $prevnote = null;
        for ($i = 0; $i < count($resp); $i++) {
            $ansltr = substr($resp[$i], 0, 1);
            $ansacc = substr($resp[$i], 1, strlen($resp[$i]) - 2);
            $ansreg = substr($resp[$i], strlen($resp[$i]) - 1, 1);
            $currnote = new Note($ansltr, $ansacc, $ansreg);
            if ($prevnote !== null) {
                if ($currnote->getSizeDifferential($prevnote) > 4) {
                    $fraction = 0;
                    break;
                }
            }
            $prevnote = $currnote;
            $respltr = substr($corrresp[$i], 0, 1);
            $respacc = substr($corrresp[$i], 1, strlen($corrresp[$i]) - 2);

            if ($ansltr !== $respltr || $ansacc !== $respacc) {
                $fraction = 0;
                break;
            }
        }

        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * The music theory aural chord identification question subtype: the student
 * hears a chord and identifies its quality (and root).
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chord_aural_identify extends qtype_musictheory_chordquality_identify {
    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_chord_aural_identify', 'qtype_musictheory');
    }
}

/**
 * The music theory aural chord writing question subtype: the student hears a
 * chord and notates it.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chord_aural_write extends qtype_musictheory_chordquality_write {
    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_chord_aural_write', 'qtype_musictheory');
    }
}
