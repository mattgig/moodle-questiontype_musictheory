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
 * question subtypes related to notes/pitch.
 *
 * @package    qtype_musictheory
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * The music theory note writing question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_write extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_note_allornothing',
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
        $params = [];
        $params['considerregister'] = $this->musictheory_considerregister;
        $params['includealterations'] = $this->musictheory_includealterations;

        return $this->gradingstrategy->grade($response, $correctresponse, $params);
    }

    /**
     * Returns the correct response.
     */
    public function get_correct_response() {
        $ltr = $this->musictheory_givennoteletter;
        if ($this->musictheory_includealterations) {
            $acc = $this->musictheory_givennoteaccidental;
        } else {
            $acc = 'n';
        }
        if ($this->musictheory_considerregister) {
            $reg = $this->musictheory_givennoteregister;
        } else {
            $reg = 4;
        }
        if ($this->musictheory_clef === 'grandstaff') {
            if ($reg >= 4) {
                $clef = 'treble';
            } else {
                $clef = 'bass';
            }
        } else {
            $clef = $this->musictheory_clef;
        }
        return ['answer' => $ltr . $acc . $reg . '-' . $clef];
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
        $parts = explode('-', $resp['answer']);
        $midi = \qtype_musictheory\local\audio::note_name_to_midi($parts[0]);
        return $midi === null ? [] : [\qtype_musictheory\local\audio::note_event($midi)];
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
        if (
            $this->musictheory_considerregister &&
                $this->musictheory_includealterations
        ) {
            $regex = '/^([A-G](n|\#|b|x|bb)[1-6]-(treble|bass|alto|tenor)){1}$/';
        } else if ($this->musictheory_considerregister) {
            $regex = '/^([A-G](n|\#|b|x|bb)?[1-6]-(treble|bass|alto|tenor)){1}$/';
        } else if ($this->musictheory_includealterations) {
            $regex = '/^([A-G](n|\#|b|x|bb)[1-6]?-(treble|bass|alto|tenor)){1}$/';
        } else {
            $regex = '/^([A-G](n|\#|b|x|bb)?[1-6]?-(treble|bass|alto|tenor)){1}$/';
        }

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
            $ans = str_replace(' ', '', $response['answer']);
            $ltr = substr($ans, 0, 1);
            $acc = substr($ans, 1, strpos($ans, '-') - 2);
            $reg = substr($ans, strpos($ans, '-') - 1, 1);
            $clef = substr($ans, strpos($ans, '-') + 1);
            $resp = $this->format_note_name(
                $ltr,
                $this->musictheory_includealterations ? $acc : 'n',
                $reg,
                (bool) $this->musictheory_considerregister
            );
            if ($this->musictheory_clef === 'grandstaff') {
                $resp .= '-' . $clef;
            }
            return $resp;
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

        $regex = '/^([A-G](n|\#|b|x|bb)[1-6]-(treble|bass),){1}([A-G](n|\#|b|x|bb)[1-6]-(treble|bass)){1}$/';
        if (preg_match($regex, $response['answer'])) {
            return get_string('validationerror_notewrite_twonotesingrandstaff', 'qtype_musictheory');
        }

        global $OUTPUT;
        $help = $OUTPUT->help_icon('note_write_questionastext', 'qtype_musictheory', true);
        return get_string('validationerror_invalidsyntax', 'qtype_musictheory') . $help;
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        $qtext = get_string('questiontext_note_write', 'qtype_musictheory');
        $givenaccidental = !empty($this->musictheory_givennoteaccidental) ?
                $this->musictheory_givennoteaccidental : 'n';
        $givenletter = !empty($this->musictheory_givennoteletter) ?
                $this->musictheory_givennoteletter : 'C';
        $acc = $this->musictheory_includealterations ? $givenaccidental : 'n';
        $note = $this->format_note_name(
            $givenletter,
            $acc,
            $this->musictheory_givennoteregister,
            (bool) $this->musictheory_considerregister
        );

        return $qtext . ': <b>' . $note . '</b>';
    }
}

/**
 * The music theory random note writing question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_write_random extends qtype_musictheory_note_write {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        if (!$this->apply_random_example('note-write-random')) {
            $this->musictheory_clef = qtype_musictheory_randomiser::get_random_field($this->musictheory_clef_random);
            $this->musictheory_givennoteletter = qtype_musictheory_randomiser::get_random_letter_name();
            $this->musictheory_givennoteaccidental = qtype_musictheory_randomiser::get_random_accidental(
                !$this->musictheory_avoiddoubleaccidentals
            );
            $this->musictheory_givennoteregister = qtype_musictheory_randomiser::get_random_register(
                $this->musictheory_clef,
                $this->musictheory_givennoteletter
            );
        }
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'note-write');
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_considerregister', $this->musictheory_considerregister);
        $step->set_qt_var('_var_includealterations', $this->musictheory_includealterations);
        $step->set_qt_var('_var_givennoteletter', $this->musictheory_givennoteletter);
        $step->set_qt_var('_var_givennoteaccidental', $this->musictheory_givennoteaccidental);
        $step->set_qt_var('_var_givennoteregister', $this->musictheory_givennoteregister);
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
        $this->musictheory_considerregister = $step->get_qt_var('_var_considerregister');
        $this->musictheory_includealterations = $step->get_qt_var('_var_includealterations');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}

/*
 * The music theory note identification question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * The music theory note identification question subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_identify extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_all_or_nothing',
        ];
    }

    /**
     * Returns the expected data.
     */
    public function get_expected_data() {
        $expdata = [];
        $expdata['musictheory_answer_ltr'] = PARAM_TEXT;

        if ($this->musictheory_includealterations) {
            $expdata['musictheory_answer_acc'] = PARAM_TEXT;
        }
        if ($this->musictheory_considerregister) {
            $expdata['musictheory_answer_reg'] = PARAM_TEXT;
        }

        return $expdata;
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
        $resp = [];
        $resp['musictheory_answer_ltr'] = $this->musictheory_givennoteletter;

        if ($this->musictheory_includealterations) {
            $resp['musictheory_answer_acc'] = $this->musictheory_givennoteaccidental;
        }
        if ($this->musictheory_considerregister) {
            $resp['musictheory_answer_reg'] = $this->musictheory_givennoteregister;
        }
        return $resp;
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        $resp = $response !== null ? $response : $this->get_correct_response();
        if (empty($resp['musictheory_answer_ltr'])) {
            return [];
        }
        $midi = \qtype_musictheory\local\audio::note_to_midi(
            $resp['musictheory_answer_ltr'],
            !empty($resp['musictheory_answer_acc']) ? $resp['musictheory_answer_acc'] : 'n',
            !empty($resp['musictheory_answer_reg']) ? $resp['musictheory_answer_reg'] : 4
        );
        return $midi === null ? [] : [\qtype_musictheory\local\audio::note_event($midi)];
    }

    /**
     * Returns the num parts right.
     *
     * @param array $response The parameter value.
     */
    public function get_num_parts_right(array $response) {
        $correct = $this->get_correct_response();
        $parts = 0;
        $total = 0;

        $total++;
        if (($response['musictheory_answer_ltr'] ?? null) === ($correct['musictheory_answer_ltr'] ?? null)) {
            $parts++;
        }
        if ($this->musictheory_includealterations) {
            $total++;
            if (($response['musictheory_answer_acc'] ?? null) === ($correct['musictheory_answer_acc'] ?? null)) {
                $parts++;
            }
        }
        if ($this->musictheory_considerregister) {
            $total++;
            if (($response['musictheory_answer_reg'] ?? null) === ($correct['musictheory_answer_reg'] ?? null)) {
                $parts++;
            }
        }
        return [$parts, $total];
    }

    /**
     * Returns whether the complete response.
     *
     * @param array $response The parameter value.
     */
    public function is_complete_response(array $response) {

        if (!isset($response['musictheory_answer_ltr'])) {
            return false;
        }
        if ($this->musictheory_includealterations) {
            if (!isset($response['musictheory_answer_acc'])) {
                return false;
            }
        }
        if ($this->musictheory_considerregister) {
            if (!isset($response['musictheory_answer_reg'])) {
                return false;
            }
        }

        if (
            $this->musictheory_considerregister &&
                $this->musictheory_includealterations
        ) {
            return (!empty($response['musictheory_answer_ltr']) &&
                    !empty($response['musictheory_answer_acc']) &&
                    !empty($response['musictheory_answer_reg']));
        } else if ($this->musictheory_includealterations) {
            return (!empty($response['musictheory_answer_ltr']) &&
                    !empty($response['musictheory_answer_acc']));
        } else if ($this->musictheory_considerregister) {
            return (!empty($response['musictheory_answer_ltr']) &&
                    !empty($response['musictheory_answer_reg']));
        } else {
            return (!empty($response['musictheory_answer_ltr']));
        }
    }

    /**
     * Returns whether the same response.
     *
     * @param array $prevresponse The parameter value.
     * @param array $newresponse The parameter value.
     */
    public function is_same_response(array $prevresponse, array $newresponse) {

        $sameltr = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_ltr'
        );

        $sameacc = true;
        if ($this->musictheory_includealterations) {
            $sameacc = question_utils::arrays_same_at_key_missing_is_blank(
                $prevresponse,
                $newresponse,
                'musictheory_answer_acc'
            );
        }

        $samereg = true;
        if ($this->musictheory_considerregister) {
            $samereg = question_utils::arrays_same_at_key_missing_is_blank(
                $prevresponse,
                $newresponse,
                'musictheory_answer_reg'
            );
        }

        return ($sameltr && $sameacc && $samereg);
    }

    /**
     * Handles the summarise response operation.
     *
     * @param array $response The parameter value.
     */
    public function summarise_response(array $response) {
        if (
            !isset($response['musictheory_answer_ltr']) ||
                empty($response['musictheory_answer_ltr'])
        ) {
            return '';
        }

        if ($this->musictheory_includealterations) {
            if (
                !isset($response['musictheory_answer_acc']) ||
                    empty($response['musictheory_answer_acc'])
            ) {
                return '';
            }
        }

        if ($this->musictheory_considerregister) {
            if (
                !isset($response['musictheory_answer_reg']) ||
                    empty($response['musictheory_answer_reg'])
            ) {
                return '';
            }
        }

        return $this->format_note_name(
            $response['musictheory_answer_ltr'],
            $this->musictheory_includealterations ? $response['musictheory_answer_acc'] : 'n',
            $response['musictheory_answer_reg'] ?? null,
            (bool) $this->musictheory_considerregister
        );
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        if (
            $this->musictheory_considerregister &&
                $this->musictheory_includealterations
        ) {
            return get_string('validationerror_note_identify', 'qtype_musictheory');
        } else if ($this->musictheory_includealterations) {
            return get_string('validationerror_note_identify_ltr_acc', 'qtype_musictheory');
        } else if ($this->musictheory_considerregister) {
            return get_string('validationerror_note_identify_ltr_reg', 'qtype_musictheory');
        } else {
            return get_string('validationerror_empty', 'qtype_musictheory');
        }
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        $qtext = get_string('questiontext_note_identify', 'qtype_musictheory');
        return $qtext . ':';
    }
}

/**
 * The music theory random note identification question subtype.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_identify_random extends qtype_musictheory_note_identify {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        if (!$this->apply_random_example('note-identify-random')) {
            $this->musictheory_clef = qtype_musictheory_randomiser::get_random_field($this->musictheory_clef_random);
            $this->musictheory_givennoteletter = qtype_musictheory_randomiser::get_random_letter_name();
            if ($this->musictheory_includealterations) {
                $this->musictheory_givennoteaccidental = qtype_musictheory_randomiser::get_random_accidental(
                    !$this->musictheory_avoiddoubleaccidentals
                );
            } else {
                $this->musictheory_givennoteaccidental = 'n';
            }
            $this->musictheory_givennoteregister = qtype_musictheory_randomiser::get_random_register(
                $this->musictheory_clef,
                $this->musictheory_givennoteletter
            );
        }
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'note-identify');
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_considerregister', $this->musictheory_considerregister);
        $step->set_qt_var('_var_includealterations', $this->musictheory_includealterations);
        $step->set_qt_var('_var_givennoteletter', $this->musictheory_givennoteletter);
        $step->set_qt_var('_var_givennoteaccidental', $this->musictheory_givennoteaccidental);
        $step->set_qt_var('_var_givennoteregister', $this->musictheory_givennoteregister);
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
        $this->musictheory_considerregister = $step->get_qt_var('_var_considerregister');
        $this->musictheory_includealterations = $step->get_qt_var('_var_includealterations');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}

/**
 * A grading strategy that applies the all-or-nothing approach for a note
 * question, considering the alterations and the register as appropriate.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_note_allornothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     * @param mixed $params The parameter value.
     */
    public function grade($response, $correctresponse, $params = null) {

        $fraction = 1;
        $checked = 0;
        foreach ($correctresponse as $key => $correct) {
            if (strpos($key, '_var_') !== false) {
                continue;
            }
            $checked++;
            $answer = isset($response[$key]) ? (string) $response[$key] : '';
            $correct = (string) $correct;
            $answerpos = strpos($answer, '-');
            $correctpos = strpos($correct, '-');
            if ($answer === '' || $correct === '' || $answerpos === false || $correctpos === false) {
                $fraction = 0;
                break;
            }
            $ansltr = substr($answer, 0, 1);
            $ansacc = substr($answer, 1, $answerpos - 2);
            $ansreg = substr($answer, $answerpos - 1, 1);
            $respltr = substr($correct, 0, 1);
            $respacc = substr($correct, 1, $correctpos - 2);
            $respreg = substr($correct, $correctpos - 1, 1);

            $ans = $ansltr;
            $resp = $respltr;
            if (!empty($params['includealterations'])) {
                $ans .= $ansacc;
                $resp .= $respacc;
            }
            if (!empty($params['considerregister'])) {
                $ans .= $ansreg;
                $resp .= $respreg;
            }
            if ($ans !== $resp) {
                $fraction = 0;
                break;
            }
        }
        if ($checked === 0) {
            $fraction = 0;
        }
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * The music theory aural note identification question subtype: the student
 * hears a note and identifies it.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_aural_identify extends qtype_musictheory_note_identify {
    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_note_aural_identify', 'qtype_musictheory');
    }
}

/**
 * The music theory aural note writing question subtype: the student hears a
 * note and notates it.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_note_aural_write extends qtype_musictheory_note_write {
    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_note_aural_write', 'qtype_musictheory');
    }
}
