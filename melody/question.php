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
 * This file defines the question and grading strategy classes for the music
 * theory melody dictation question subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * The music theory melody dictation question subtype: the student hears a
 * melody and notates it.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_melody_write extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_melody_allornothing',
            'qtype_musictheory_strategy_melody_creditbynote',
        ];
    }

    /**
     * Returns the expected data.
     */
    public function get_expected_data() {
        return ['answer' => PARAM_TEXT];
    }

    /**
     * Handles the grade response operation.
     *
     * @param array $response The parameter value.
     */
    public function grade_response(array $response) {
        $correctresponse = $this->get_correct_response();
        return $this->gradingstrategy->grade($response, $correctresponse, $this->musictheory_melodytimesig);
    }

    /**
     * Returns the correct response.
     */
    public function get_correct_response() {
        return ['answer' => $this->musictheory_melody];
    }

    /**
     * Returns whether the complete response.
     *
     * @param array $response The parameter value.
     */
    public function is_complete_response(array $response) {
        if (!isset($response['answer']) || trim((string) $response['answer']) === '') {
            return false;
        }
        return Melody::parse($this->musictheory_melodytimesig, $response['answer']) !== null;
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
        return str_replace(',', ' ', $response['answer']);
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        if (empty($response['answer'])) {
            return get_string('validationerror_empty', 'qtype_musictheory');
        }
        if (Melody::parse($this->musictheory_melodytimesig, $response['answer']) === null) {
            return get_string('validationerror_melody_invalidsyntax', 'qtype_musictheory');
        }
        return '';
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_melody_write', 'qtype_musictheory');
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        $body = $response !== null && isset($response['answer']) ? $response['answer'] : $this->musictheory_melody;
        $melody = Melody::parse($this->musictheory_melodytimesig, $body);
        if ($melody === null) {
            return [];
        }
        return $melody->audio_events();
    }

    /**
     * Returns the num parts right.
     *
     * @param array $response The parameter value.
     */
    public function get_num_parts_right(array $response) {
        $correct = Melody::parse($this->musictheory_melodytimesig, $this->musictheory_melody);
        if ($correct === null) {
            return [0, 0];
        }
        $resp = Melody::parse($this->musictheory_melodytimesig, $response['answer'] ?? '');
        if ($resp === null) {
            return [0, count($correct->get_events())];
        }
        return [$resp->count_matching_events($correct), count($correct->get_events())];
    }
}

/**
 * A grading strategy that awards full credit only when the response matches the
 * correct melody exactly.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_melody_allornothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     * @param mixed $timesig The parameter value.
     */
    public function grade($response, $correctresponse, $timesig = '4/4') {
        $resp = Melody::parse($timesig, $response['answer'] ?? '');
        $corr = Melody::parse($timesig, $correctresponse['answer'] ?? '');
        $fraction = ($resp !== null && $corr !== null && $resp->equals($corr)) ? 1 : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * A grading strategy that awards a partial grade for each correctly placed
 * melodic event.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_melody_creditbynote implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     * @param mixed $timesig The parameter value.
     */
    public function grade($response, $correctresponse, $timesig = '4/4') {
        $resp = Melody::parse($timesig, $response['answer'] ?? '');
        $corr = Melody::parse($timesig, $correctresponse['answer'] ?? '');
        if ($resp === null || $corr === null) {
            return [0, question_state::graded_state_for_fraction(0)];
        }
        $total = max(count($resp->get_events()), count($corr->get_events()));
        $fraction = $total > 0 ? $resp->count_matching_events($corr) / $total : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * The music theory random melody dictation question subtype: a melody is
 * generated when an attempt starts.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_melody_write_random extends qtype_musictheory_melody_write {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        if (!$this->apply_random_example('melody-write-random')) {
            $options = \qtype_musictheory\local\composition::options_from_question($this, 'melody');
            $this->musictheory_melody = \qtype_musictheory\local\composition::generate_melody(
                $this->musictheory_melodytimesig,
                (int) $this->musictheory_melodymeasures,
                $this->musictheory_clef,
                $options
            );
        }
        $step->set_qt_var('_var_melody', $this->musictheory_melody);
        $this->set_random_attempt_questiontext($step);
        parent::start_attempt($step, $variant);
    }

    /**
     * Handles the apply attempt state operation.
     *
     * @param question_attempt_step $step The parameter value.
     */
    public function apply_attempt_state(question_attempt_step $step) {
        $this->musictheory_melody = $step->get_qt_var('_var_melody');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}
