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
 * theory polyphonic dictation question subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * The music theory polyphonic dictation question subtype: the student hears a
 * polyphonic piece (two or more simultaneous voices) and notates each voice.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_polyphony_write extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_polyphony_allornothing',
            'qtype_musictheory_strategy_polyphony_creditbyevent',
        ];
    }

    /**
     * Returns the raw voice strings (one per line of the stored material).
     *
     * Malformed material still produces at least two editable voices so that
     * the question remains usable and can be repaired.
     *
     * @return string[]
     */
    public function get_voice_bodies() {
        $material = trim((string) $this->musictheory_polyphony);
        if ($material === '') {
            return ['', ''];
        }
        $lines = preg_split('/\r\n|\r|\n/', $material);
        $voices = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '') {
                $voices[] = $line;
            }
        }
        while (count($voices) < 2) {
            $voices[] = '';
        }
        return $voices;
    }

    /**
     * Returns the number of voices to render.
     *
     * @return int The number of voices to render.
     */
    public function get_voice_count() {
        return count($this->get_voice_bodies());
    }

    /**
     * Returns the expected data.
     */
    public function get_expected_data() {
        $data = [];
        for ($i = 0; $i < $this->get_voice_count(); $i++) {
            $data['answer' . $i] = PARAM_TEXT;
        }
        return $data;
    }

    /**
     * Returns the correct response.
     */
    public function get_correct_response() {
        $response = [];
        foreach ($this->get_voice_bodies() as $index => $body) {
            $response['answer' . $index] = $body;
        }
        return $response;
    }

    /**
     * Builds a newline separated body from a response array.
     *
     * @param array $response
     * @return string
     */
    private function response_body(array $response) {
        $lines = [];
        for ($i = 0; $i < $this->get_voice_count(); $i++) {
            $lines[] = isset($response['answer' . $i]) ? (string) $response['answer' . $i] : '';
        }
        return implode("\n", $lines);
    }

    /**
     * Handles the grade response operation.
     *
     * @param array $response The parameter value.
     */
    public function grade_response(array $response) {
        $correctresponse = $this->get_correct_response();
        return $this->gradingstrategy->grade($response, $correctresponse, $this->musictheory_polyphonytimesig);
    }

    /**
     * Returns whether the complete response.
     *
     * @param array $response The parameter value.
     */
    public function is_complete_response(array $response) {
        $timesig = $this->musictheory_polyphonytimesig;
        for ($i = 0; $i < $this->get_voice_count(); $i++) {
            $key = 'answer' . $i;
            if (!isset($response[$key]) || trim((string) $response[$key]) === '') {
                return false;
            }
            if (Melody::parse($timesig, $response[$key]) === null) {
                return false;
            }
        }
        return true;
    }

    /**
     * Returns whether the same response.
     *
     * @param array $prevresponse The parameter value.
     * @param array $newresponse The parameter value.
     */
    public function is_same_response(array $prevresponse, array $newresponse) {
        for ($i = 0; $i < $this->get_voice_count(); $i++) {
            if (
                !question_utils::arrays_same_at_key_missing_is_blank(
                    $prevresponse,
                    $newresponse,
                    'answer' . $i
                )
            ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Handles the summarise response operation.
     *
     * @param array $response The parameter value.
     */
    public function summarise_response(array $response) {
        $parts = [];
        for ($i = 0; $i < $this->get_voice_count(); $i++) {
            $key = 'answer' . $i;
            $value = isset($response[$key]) ? (string) $response[$key] : '';
            $parts[] = str_replace(',', ' ', $value);
        }
        return implode(' | ', $parts);
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        $timesig = $this->musictheory_polyphonytimesig;
        for ($i = 0; $i < $this->get_voice_count(); $i++) {
            $key = 'answer' . $i;
            if (!isset($response[$key]) || trim((string) $response[$key]) === '') {
                return get_string('validationerror_empty', 'qtype_musictheory');
            }
            if (Melody::parse($timesig, $response[$key]) === null) {
                return get_string('validationerror_polyphony_invalidsyntax', 'qtype_musictheory');
            }
        }
        return '';
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_polyphony_write', 'qtype_musictheory');
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        $body = $response !== null ? $this->response_body($response) : (string) $this->musictheory_polyphony;
        $timesig = $this->musictheory_polyphonytimesig;
        $events = [];
        foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $melody = Melody::parse($timesig, $line);
            if ($melody !== null) {
                $events = array_merge($events, $melody->audio_events());
            }
        }
        return $events;
    }

    /**
     * Returns the num parts right.
     *
     * @param array $response The parameter value.
     */
    public function get_num_parts_right(array $response) {
        $timesig = $this->musictheory_polyphonytimesig;
        $correctresponse = $this->get_correct_response();
        $correctvoices = Polyphony::parse_voice_bodies($timesig, array_values($correctresponse));
        $responsebodies = [];
        foreach (array_keys($correctresponse) as $key) {
            $responsebodies[] = isset($response[$key]) ? $response[$key] : '';
        }
        $responsevoices = Polyphony::parse_voice_bodies($timesig, $responsebodies);
        [$matches, $total] = Polyphony::best_matching($correctvoices, $responsevoices);
        return [$matches, $total];
    }
}

/**
 * A grading strategy that awards full credit only when every voice matches.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_polyphony_allornothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     * @param mixed $timesig The parameter value.
     */
    public function grade($response, $correctresponse, $timesig = '4/4') {
        $correctvoices = Polyphony::parse_voice_bodies($timesig, array_values($correctresponse));
        $responsebodies = [];
        foreach (array_keys($correctresponse) as $key) {
            $responsebodies[] = isset($response[$key]) ? $response[$key] : '';
        }
        $responsevoices = Polyphony::parse_voice_bodies($timesig, $responsebodies);
        $fraction = Polyphony::equals_unordered($correctvoices, $responsevoices) ? 1 : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * A grading strategy that awards a partial grade for each correctly notated
 * voice event.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_polyphony_creditbyevent implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     * @param mixed $timesig The parameter value.
     */
    public function grade($response, $correctresponse, $timesig = '4/4') {
        $correctvoices = Polyphony::parse_voice_bodies($timesig, array_values($correctresponse));
        $responsebodies = [];
        foreach (array_keys($correctresponse) as $key) {
            $responsebodies[] = isset($response[$key]) ? $response[$key] : '';
        }
        $responsevoices = Polyphony::parse_voice_bodies($timesig, $responsebodies);
        [$matches, $total] = Polyphony::best_matching($correctvoices, $responsevoices);
        if ($total === 0) {
            $fraction = Polyphony::equals_unordered($correctvoices, $responsevoices) ? 1 : 0;
        } else {
            $fraction = $matches / $total;
        }
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * The music theory random polyphonic dictation subtype: voices are generated
 * when an attempt starts.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_polyphony_write_random extends qtype_musictheory_polyphony_write {
    /**
     * Handles the start attempt operation.
     *
     * @param question_attempt_step $step The parameter value.
     * @param mixed $variant The parameter value.
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        if (!$this->apply_random_example('polyphony-write-random')) {
            $options = \qtype_musictheory\local\composition::options_from_question($this, 'polyphony');
            $this->musictheory_polyphony = \qtype_musictheory\local\composition::generate_polyphony(
                $this->musictheory_polyphonytimesig,
                (int) $this->musictheory_polyphonymeasures,
                $this->musictheory_clef,
                $options
            );
        }
        $step->set_qt_var('_var_polyphony', $this->musictheory_polyphony);
        $this->set_random_attempt_questiontext($step);
        parent::start_attempt($step, $variant);
    }

    /**
     * Handles the apply attempt state operation.
     *
     * @param question_attempt_step $step The parameter value.
     */
    public function apply_attempt_state(question_attempt_step $step) {
        $this->musictheory_polyphony = $step->get_qt_var('_var_polyphony');
        $this->restore_random_attempt_questiontext($step);
        parent::apply_attempt_state($step);
    }
}
