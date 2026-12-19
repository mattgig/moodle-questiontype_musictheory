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
 * question subtypes related to scales.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * The music theory scale writing question subtype.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_scale_write extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_all_or_nothing',
            'qtype_musictheory_strategy_scale_creditbynote',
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
        $tonic = new Note($ltr, $acc, $reg);
        $scale = null;
        switch ($this->musictheory_scaletype) {
            case 'natural':
                $scale = new NaturalMinorScale($tonic);
                break;
            case 'harmonic':
                $scale = new HarmonicMinorScale($tonic);
                break;
            case 'melodic':
                $scale = new MelodicMinorScale($tonic);
                break;
            default:
                $scale = new MajorScale($tonic);
        }

        return ['answer' => (string) $scale];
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
        return \qtype_musictheory\local\audio::events_from_note_list($resp['answer'], false);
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
        if ($this->musictheory_scaletype == 'melodic') {
            $regex = '/^([A-G](n|\#|b|x|bb)[1-6],){14}([A-G](n|\#|b|x|bb)[1-6]){1}$/';
        } else {
            $regex = '/^([A-G](n|\#|b|x|bb)[1-6],){7}([A-G](n|\#|b|x|bb)[1-6]){1}$/';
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
            return $this->format_note_list(str_replace(' ', '', $response['answer']));
        }
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        if ($this->musictheory_scaletype == 'melodic') {
            $incompleteregex = '/^(([A-G](n|\#|b|x|bb)[1-6])?,?){0,15}$/';
            $incompleteregex2 = '/^(([A-G](n|\#|b|x|bb)[1-6]),){0,13}([A-G](n|\#|b|x|bb)[1-6]){1}$/';
        } else {
            $incompleteregex = '/^(([A-G](n|\#|b|x|bb)[1-6])?,?){0,8}$/';
            $incompleteregex2 = '/^(([A-G](n|\#|b|x|bb)[1-6]),){0,6}([A-G](n|\#|b|x|bb)[1-6]){1}$/';
        }

        if (empty($response['answer'])) {
            return get_string('validationerror_empty', 'qtype_musictheory');
        } else if (preg_match('/\s/', $response['answer'])) {
            return get_string('validationerror_whitespace', 'qtype_musictheory');
        } else if (
            preg_match($incompleteregex, $response['answer']) ||
                preg_match($incompleteregex2, $response['answer'])
        ) {
            $stringkey = ($this->musictheory_scaletype == 'melodic') ?
                    'validationerror_scale_incomplete_melodic' :
                    'validationerror_scale_incomplete';
            return get_string($stringkey, 'qtype_musictheory');
        }
        global $OUTPUT;
        $help = $OUTPUT->help_icon('scale_write_questionastext', 'qtype_musictheory', true);
        return get_string('validationerror_invalidsyntax', 'qtype_musictheory') . $help;
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        if ($this->musictheory_scaletype == 'melodic') {
            $qtext = get_string('questiontext_scale_write_melodic', 'qtype_musictheory');
        } else {
            $qtext = get_string('questiontext_scale_write', 'qtype_musictheory');
        }
        $scale = $this->format_note_name(
            $this->musictheory_givennoteletter,
            $this->musictheory_givennoteaccidental
        ) .
                ' ' . $this->format_scale_type_name($this->musictheory_scaletype);
        return $qtext . ': <b>' . $scale . '</b>';
    }
}

/**
 * The music theory random scale writing question subtype.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_scale_write_random extends qtype_musictheory_scale_write {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {

        if (!$this->apply_random_example('scale-write-random')) {
            $this->musictheory_clef = qtype_musictheory_randomiser::get_random_field($this->musictheory_clef_random);
            $this->musictheory_scaletype = qtype_musictheory_randomiser::get_random_field(
                $this->musictheory_scaletype_random
            );
            $mode = ($this->musictheory_scaletype == 'major') ? 'M' : 'm';
            $givennote = qtype_musictheory_randomiser::get_random_scale_tonic(
                $mode,
                $this->musictheory_clef,
                $this->musictheory_avoidconfusingkeys,
                $this->musictheory_scaletype,
                $this->musictheory_avoiddoubleaccidentals
            );
            $this->musictheory_givennoteletter = $givennote->getLetter();
            $this->musictheory_givennoteaccidental = $givennote->getAccidental();
            $this->musictheory_givennoteregister = $givennote->getRegister();
        }
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'scale-write');
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_scaletype', $this->musictheory_scaletype);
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
        $this->musictheory_scaletype = $step->get_qt_var('_var_scaletype');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}

/**
 * A grading strategy that divides the grade evenly by the number of scale notes the user has
 * to enter, and awards partial grade for each correct note.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_scale_creditbynote implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     */
    public function grade($response, $correctresponse) {

        $fraction = 0;

        $answer = isset($response['answer']) ? (string) $response['answer'] : '';
        $correct = isset($correctresponse['answer']) ? (string) $correctresponse['answer'] : '';
        $respnotes = $answer === '' ? [] : explode(',', $answer);
        $ansnotes = $correct === '' ? [] : explode(',', $correct);
        if (count($ansnotes) <= 1) {
            return [0, question_state::graded_state_for_fraction(0)];
        }

        $notepartialfraction = 1 / (count($ansnotes) - 1);

        $limit = min(count($respnotes), count($ansnotes));
        for ($i = 1; $i < $limit; $i++) {
            if ($respnotes[$i] === $ansnotes[$i]) {
                $fraction += $notepartialfraction;
            }
        }
        $fraction = min(1, $fraction);

        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * The music theory scale identification question subtype.
 *
 * @copyright  2015 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_scale_identify extends qtype_musictheory_question implements qtype_musictheory_subtype {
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
        return [
            'musictheory_answer_tonicletter' => PARAM_TEXT,
            'musictheory_answer_tonicacc'    => PARAM_TEXT,
            'musictheory_answer_scaletype'   => PARAM_TEXT,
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
            'musictheory_answer_tonicletter' => $this->musictheory_givennoteletter,
            'musictheory_answer_tonicacc'    => $this->musictheory_givennoteaccidental,
            'musictheory_answer_scaletype'   => $this->musictheory_scaletype,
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
        if (empty($resp['musictheory_answer_tonicletter']) || empty($resp['musictheory_answer_scaletype'])) {
            return [];
        }
        $tonic = new Note(
            $resp['musictheory_answer_tonicletter'],
            !empty($resp['musictheory_answer_tonicacc']) ? $resp['musictheory_answer_tonicacc'] : 'n',
            $this->musictheory_givennoteregister
        );
        switch ($resp['musictheory_answer_scaletype']) {
            case 'natural':
                $scale = new NaturalMinorScale($tonic);
                break;
            case 'harmonic':
                $scale = new HarmonicMinorScale($tonic);
                break;
            case 'melodic':
                $scale = new MelodicMinorScale($tonic);
                break;
            default:
                $scale = new MajorScale($tonic);
        }
        return \qtype_musictheory\local\audio::events_from_note_list((string) $scale, false);
    }

    /**
     * Returns the num parts right.
     *
     * @param array $response The parameter value.
     */
    public function get_num_parts_right(array $response) {
        $correct = $this->get_correct_response();
        $parts = 0;
        if (($response['musictheory_answer_tonicletter'] ?? null) === ($correct['musictheory_answer_tonicletter'] ?? null)) {
            $parts++;
        }
        if (($response['musictheory_answer_tonicacc'] ?? null) === ($correct['musictheory_answer_tonicacc'] ?? null)) {
            $parts++;
        }
        if (($response['musictheory_answer_scaletype'] ?? null) === ($correct['musictheory_answer_scaletype'] ?? null)) {
            $parts++;
        }
        return [$parts, 3];
    }

    /**
     * Returns whether the complete response.
     *
     * @param array $response The parameter value.
     */
    public function is_complete_response(array $response) {
        if (
            !isset($response['musictheory_answer_tonicletter']) ||
                !isset($response['musictheory_answer_tonicacc']) ||
                !isset($response['musictheory_answer_scaletype'])
        ) {
            return false;
        }
        return (!empty($response['musictheory_answer_tonicletter']) &&
                !empty($response['musictheory_answer_tonicacc']) &&
                !empty($response['musictheory_answer_scaletype']));
    }

    /**
     * Returns whether the same response.
     *
     * @param array $prevresponse The parameter value.
     * @param array $newresponse The parameter value.
     */
    public function is_same_response(array $prevresponse, array $newresponse) {
        $sametonicletter = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_tonicletter'
        );
        $sametonicacc = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_tonicacc'
        );
        $samescaletype = question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'musictheory_answer_scaletype'
        );
        return ($sametonicletter && $sametonicacc && $samescaletype);
    }

    /**
     * Handles the summarise response operation.
     *
     * @param array $response The parameter value.
     */
    public function summarise_response(array $response) {

        if (
            !isset($response['musictheory_answer_tonicletter']) ||
                !isset($response['musictheory_answer_tonicacc']) ||
                !isset($response['musictheory_answer_scaletype']) ||
                empty($response['musictheory_answer_tonicletter']) ||
                empty($response['musictheory_answer_tonicacc']) ||
                empty($response['musictheory_answer_scaletype'])
        ) {
            return '';
        }

        return $this->format_note_name(
            $response['musictheory_answer_tonicletter'],
            $response['musictheory_answer_tonicacc']
        ) . ' ' .
                $this->format_scale_type_name($response['musictheory_answer_scaletype']);
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        return get_string('validationerror_scale_identify', 'qtype_musictheory');
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        $qtext = get_string('questiontext_scale_identify', 'qtype_musictheory');
        return $qtext . ':';
    }
}

/**
 * The music theory random scale identification question subtype.
 *
 * @copyright  2015 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_scale_identify_random extends qtype_musictheory_scale_identify {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {

        if (!$this->apply_random_example('scale-identify-random')) {
            $this->musictheory_clef = qtype_musictheory_randomiser::get_random_field($this->musictheory_clef_random);
            $this->musictheory_scaletype = qtype_musictheory_randomiser::get_random_field(
                $this->musictheory_scaletype_random
            );
            $mode = ($this->musictheory_scaletype == 'major') ? 'M' : 'm';
            $givennote = qtype_musictheory_randomiser::get_random_scale_tonic(
                $mode,
                $this->musictheory_clef,
                $this->musictheory_avoidconfusingkeys,
                $this->musictheory_scaletype,
                $this->musictheory_avoiddoubleaccidentals
            );
            $this->musictheory_givennoteletter = $givennote->getLetter();
            $this->musictheory_givennoteaccidental = $givennote->getAccidental();
            $this->musictheory_givennoteregister = $givennote->getRegister();
        }
        $this->musictheory_optionsxml = $this->qtype->get_options_xml($this, 'scale-identify');
        $step->set_qt_var('_var_clef', $this->musictheory_clef);
        $step->set_qt_var('_var_scaletype', $this->musictheory_scaletype);
        $step->set_qt_var('_var_givennoteletter', $this->musictheory_givennoteletter);
        $step->set_qt_var('_var_givennoteaccidental', $this->musictheory_givennoteaccidental);
        $step->set_qt_var('_var_givennoteregister', $this->musictheory_givennoteregister);
        $step->set_qt_var('_var_possiblescalesinresponse', json_encode($this->musictheory_possiblescalesinresponse));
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
        $this->musictheory_scaletype = $step->get_qt_var('_var_scaletype');
        $this->musictheory_givennoteletter = $step->get_qt_var('_var_givennoteletter');
        $this->musictheory_givennoteaccidental = $step->get_qt_var('_var_givennoteaccidental');
        $this->musictheory_givennoteregister = $step->get_qt_var('_var_givennoteregister');
        $this->musictheory_possiblescalesinresponse =
                \qtype_musictheory\local\form_options::normalise_scale_responses(
                    $this->musictheory_possiblescalesinresponse ?? []
                );
        $this->musictheory_optionsxml = $step->get_qt_var('_var_optionsxml');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}
