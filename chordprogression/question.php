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
 * theory chord progression dictation question subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * The music theory chord progression dictation question subtype: the student
 * hears a progression of block chords (or a single line) and notates it.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordprogression_write extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_chordprogression_allornothing',
            'qtype_musictheory_strategy_chordprogression_creditbyevent',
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
        return $this->gradingstrategy->grade($response, $correctresponse, $this->musictheory_chordprogressiontimesig);
    }

    /**
     * Returns the correct response.
     */
    public function get_correct_response() {
        return ['answer' => $this->musictheory_chordprogression];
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
        return ChordProgression::parse($this->musictheory_chordprogressiontimesig, $response['answer']) !== null;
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
        return str_replace([',', '+'], [' | ', ' '], $response['answer']);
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
        if (ChordProgression::parse($this->musictheory_chordprogressiontimesig, $response['answer']) === null) {
            return get_string('validationerror_chordprogression_invalidsyntax', 'qtype_musictheory');
        }
        return '';
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_chordprogression_write', 'qtype_musictheory');
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        $body = $response !== null && isset($response['answer']) ? $response['answer'] : $this->musictheory_chordprogression;
        $progression = ChordProgression::parse($this->musictheory_chordprogressiontimesig, $body);
        if ($progression === null) {
            return [];
        }
        return $progression->audio_events();
    }

    /**
     * Returns the num parts right.
     *
     * @param array $response The parameter value.
     */
    public function get_num_parts_right(array $response) {
        $correct = ChordProgression::parse($this->musictheory_chordprogressiontimesig, $this->musictheory_chordprogression);
        if ($correct === null) {
            return [0, 0];
        }
        $resp = ChordProgression::parse($this->musictheory_chordprogressiontimesig, $response['answer'] ?? '');
        if ($resp === null) {
            return [0, count($correct->get_events())];
        }
        return [$resp->count_matching_events($correct), count($correct->get_events())];
    }
}

/**
 * A grading strategy that awards full credit only when the response matches the
 * correct progression exactly.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_chordprogression_allornothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     * @param mixed $timesig The parameter value.
     */
    public function grade($response, $correctresponse, $timesig = '4/4') {
        $resp = ChordProgression::parse($timesig, $response['answer'] ?? '');
        $corr = ChordProgression::parse($timesig, $correctresponse['answer'] ?? '');
        $fraction = ($resp !== null && $corr !== null && $resp->equals($corr)) ? 1 : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * A grading strategy that awards a partial grade for each correctly placed
 * chord (or single note) event.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_chordprogression_creditbyevent implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     * @param mixed $timesig The parameter value.
     */
    public function grade($response, $correctresponse, $timesig = '4/4') {
        $resp = ChordProgression::parse($timesig, $response['answer'] ?? '');
        $corr = ChordProgression::parse($timesig, $correctresponse['answer'] ?? '');
        if ($resp === null || $corr === null) {
            return [0, question_state::graded_state_for_fraction(0)];
        }
        $total = max(count($resp->get_events()), count($corr->get_events()));
        $fraction = $total > 0 ? $resp->count_matching_events($corr) / $total : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * The music theory random chord progression dictation subtype: a progression
 * is generated when an attempt starts.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_chordprogression_write_random extends qtype_musictheory_chordprogression_write {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        if (!$this->apply_random_example('chordprogression-write-random')) {
            $options = \qtype_musictheory\local\composition::options_from_question($this, 'chordprogression');
            $this->musictheory_chordprogression = \qtype_musictheory\local\composition::generate_chord_progression(
                $this->musictheory_chordprogressiontimesig,
                (int) $this->musictheory_chordprogressionmeasures,
                $this->musictheory_clef,
                $options
            );
        }
        $step->set_qt_var('_var_chordprogression', $this->musictheory_chordprogression);
        $this->set_random_attempt_questiontext($step);
        parent::start_attempt($step, $variant);
    }

    /**
     * Handles the apply attempt state operation.
     *
     * @param question_attempt_step $step The parameter value.
     */
    public function apply_attempt_state(question_attempt_step $step) {
        $this->musictheory_chordprogression = $step->get_qt_var('_var_chordprogression');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}
