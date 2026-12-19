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
 * question subtypes related to intervals.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * The music theory interval writing question subtype.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_interval_write extends qtype_musictheory_question implements qtype_musictheory_subtype {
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

        $ltr = $this->musictheory_givennoteletter;
        $acc = $this->musictheory_givennoteaccidental;
        $reg = $this->musictheory_givennoteregister;
        $givennote = new Note($ltr, $acc, $reg);
        $direction = ($this->musictheory_direction == 'above') ? '+' : '-';
        $interval = new Interval($direction, $this->musictheory_quality, $this->musictheory_size);
        $responsenote = $givennote->getNoteFromInterval($interval);

        return ['answer' => (string) $responsenote];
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
        $answermidi = \qtype_musictheory\local\audio::note_name_to_midi($resp['answer']);
        if ($answermidi === null) {
            return [];
        }
        $givenmidi = \qtype_musictheory\local\audio::note_to_midi(
            $this->musictheory_givennoteletter,
            $this->musictheory_givennoteaccidental,
            $this->musictheory_givennoteregister
        );
        if ($givenmidi === null) {
            return [\qtype_musictheory\local\audio::note_event($answermidi)];
        }
        $mode = isset($this->musictheory_intervalplayback) ? (string) $this->musictheory_intervalplayback : 'melodic';
        if ($mode === 'harmonic') {
            return [\qtype_musictheory\local\audio::chord_event([$givenmidi, $answermidi])];
        }
        return [
            \qtype_musictheory\local\audio::note_event($givenmidi, 0.0, 1.0),
            \qtype_musictheory\local\audio::note_event($answermidi, 1.0, 1.0),
        ];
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
        $regex = '/^([A-G](n|\#|b|x|bb)[1-6]){1}$/';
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
        $help = $OUTPUT->help_icon('interval_write_questionastext', 'qtype_musictheory', true);
        return get_string('validationerror_invalidsyntax', 'qtype_musictheory') . $help;
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        $qtext = get_string('questiontext_interval_write_' . $this->musictheory_direction, 'qtype_musictheory');
        $interval = $this->format_interval_name($this->musictheory_quality, $this->musictheory_size);
        return $qtext . ': <b>' . $interval . '</b>';
    }
}

/**
 * The music theory random interval writing question subtype.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_interval_write_random extends qtype_musictheory_interval_write {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {

        if (!$this->apply_random_example('interval-write-random')) {
            $this->musictheory_clef = qtype_musictheory_randomiser::get_random_field($this->musictheory_clef_random);
            $this->musictheory_direction = qtype_musictheory_randomiser::get_random_field(
                $this->musictheory_direction_random
            );
            $randinterval = qtype_musictheory_randomiser::get_random_interval(
                $this->musictheory_quality_random,
                $this->musictheory_size_random
            );
            $this->musictheory_size = $randinterval['size'];
            $this->musictheory_quality = $randinterval['quality'];
            $givennote = qtype_musictheory_randomiser::get_random_interval_givennote(
                $this->musictheory_clef,
                $this->musictheory_quality,
                $this->musictheory_size,
                $this->musictheory_direction,
                $this->musictheory_avoiddoubleaccidentals
            );
            $this->musictheory_givennoteletter = $givennote->getLetter();
            $this->musictheory_givennoteaccidental = $givennote->getAccidental();
            $this->musictheory_givennoteregister = $givennote->getRegister();
        }
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'interval-write');
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_direction', $this->musictheory_direction);
        $step->set_qt_var('_var_quality', $this->musictheory_quality);
        $step->set_qt_var('_var_size', $this->musictheory_size);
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
        $this->musictheory_direction = $step->get_qt_var('_var_direction');
        $this->musictheory_quality = $step->get_qt_var('_var_quality');
        $this->musictheory_size = $step->get_qt_var('_var_size');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}

/**
 * The music theory interval identification question subtype.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_interval_identify extends qtype_musictheory_question implements qtype_musictheory_subtype {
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
        return [
            'musictheory_answer_quality' => $this->musictheory_quality,
            'musictheory_answer_size'    => $this->musictheory_size,
        ];
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        $resp = $response !== null ? $response : $this->get_correct_response();
        if (empty($resp['musictheory_answer_quality']) || empty($resp['musictheory_answer_size'])) {
            return [];
        }
        $given = new Note(
            $this->musictheory_givennoteletter,
            $this->musictheory_givennoteaccidental,
            $this->musictheory_givennoteregister
        );
        $direction = ($this->musictheory_direction == 'above') ? '+' : '-';
        $interval = new Interval($direction, $resp['musictheory_answer_quality'], $resp['musictheory_answer_size']);
        $intervalnote = $given->getNoteFromInterval($interval);
        $mode = isset($this->musictheory_intervalplayback) ? (string) $this->musictheory_intervalplayback : 'melodic';
        return \qtype_musictheory\local\audio::interval_events(
            [(string) $given, (string) $intervalnote],
            $mode,
            1.0
        );
    }

    /**
     * Returns the num parts right.
     *
     * @param array $response The parameter value.
     */
    public function get_num_parts_right(array $response) {
        $correct = $this->get_correct_response();
        $parts = 0;
        if (($response['musictheory_answer_quality'] ?? null) === ($correct['musictheory_answer_quality'] ?? null)) {
            $parts++;
        }
        if (($response['musictheory_answer_size'] ?? null) === ($correct['musictheory_answer_size'] ?? null)) {
            $parts++;
        }
        return [$parts, 2];
    }

    /**
     * Returns the expected data.
     */
    public function get_expected_data() {
        return [
            'musictheory_answer_quality' => PARAM_TEXT,
            'musictheory_answer_size'    => PARAM_TEXT,
        ];
    }

    /**
     * Returns whether the complete response.
     *
     * @param array $response The parameter value.
     */
    public function is_complete_response(array $response) {
        if (
            !isset($response['musictheory_answer_quality']) ||
                !isset($response['musictheory_answer_size'])
        ) {
            return false;
        }
        return (!empty($response['musictheory_answer_quality']) &&
                !empty($response['musictheory_answer_size']));
    }

    /**
     * Returns whether the same response.
     *
     * @param array $prevresponse The parameter value.
     * @param array $newresponse The parameter value.
     */
    public function is_same_response(array $prevresponse, array $newresponse) {
        $samequality = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_quality'
        );
        $samesize = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_size'
        );
        return ($samequality && $samesize);
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        return get_string('validationerror_interval_identify', 'qtype_musictheory');
    }

    /**
     * Handles the summarise response operation.
     *
     * @param array $response The parameter value.
     */
    public function summarise_response(array $response) {
        if (
            !isset($response['musictheory_answer_quality']) ||
                !isset($response['musictheory_answer_size']) ||
                empty($response['musictheory_answer_quality']) ||
                empty($response['musictheory_answer_size'])
        ) {
            return '';
        }
        return $this->format_interval_name(
            $response['musictheory_answer_quality'],
            $response['musictheory_answer_size']
        );
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        $qtext = get_string('questiontext_interval_identify', 'qtype_musictheory');
        return $qtext . ':';
    }
}

/**
 * The music theory interval random identification question subtype.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_interval_identify_random extends qtype_musictheory_interval_identify {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {

        if (!$this->apply_random_example('interval-identify-random')) {
            $this->musictheory_clef = qtype_musictheory_randomiser::get_random_field($this->musictheory_clef_random);
            $this->musictheory_direction = qtype_musictheory_randomiser::get_random_field(['above', 'below']);
            $randinterval = qtype_musictheory_randomiser::get_random_interval(
                $this->musictheory_quality_random,
                $this->musictheory_size_random
            );
            $this->musictheory_size = $randinterval['size'];
            $this->musictheory_quality = $randinterval['quality'];
            $givennote = qtype_musictheory_randomiser::get_random_interval_givennote(
                $this->musictheory_clef,
                $this->musictheory_quality,
                $this->musictheory_size,
                $this->musictheory_direction,
                $this->musictheory_avoiddoubleaccidentals
            );
            $this->musictheory_givennoteletter = $givennote->getLetter();
            $this->musictheory_givennoteaccidental = $givennote->getAccidental();
            $this->musictheory_givennoteregister = $givennote->getRegister();
        }
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'interval-identify');
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_direction', $this->musictheory_direction);
        $step->set_qt_var('_var_quality', $this->musictheory_quality);
        $step->set_qt_var('_var_size', $this->musictheory_size);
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
        $this->musictheory_direction = $step->get_qt_var('_var_direction');
        $this->musictheory_quality = $step->get_qt_var('_var_quality');
        $this->musictheory_size = $step->get_qt_var('_var_size');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}
