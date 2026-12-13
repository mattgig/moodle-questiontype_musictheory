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
 * External function that returns audio events for a student response.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/engine/lib.php');

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_musictheory\local\live_audio;

/**
 * External function that returns audio events for a student response.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_answer_audio extends external_api {
    /**
     * Returns the function parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'qubaid' => new external_value(PARAM_INT, 'The question usage id.'),
            'questionid' => new external_value(PARAM_INT, 'The question id.'),
            'qaid' => new external_value(PARAM_INT, 'The question attempt id.'),
            'slot' => new external_value(PARAM_INT, 'The slot within the usage.'),
            'checksum' => new external_value(PARAM_ALPHANUM, 'The live playback checksum.'),
            'response' => new external_multiple_structure(
                new external_single_structure([
                    'name' => new external_value(PARAM_TEXT, 'Response field name.'),
                    'value' => new external_value(PARAM_RAW, 'Response field value.'),
                ])
            ),
        ]);
    }

    /**
     * Returns audio events for the supplied response.
     *
     * @param int $qubaid Question usage id.
     * @param int $questionid Question id.
     * @param int $qaid Question attempt id.
     * @param int $slot Slot number.
     * @param string $checksum Live playback checksum.
     * @param array $response Response field name/value pairs.
     * @return array
     */
    public static function execute($qubaid, $questionid, $qaid, $slot, $checksum, $response) {
        $params = self::validate_parameters(self::execute_parameters(), [
            'qubaid' => $qubaid,
            'questionid' => $questionid,
            'qaid' => $qaid,
            'slot' => $slot,
            'checksum' => $checksum,
            'response' => $response,
        ]);

        $expected = live_audio::checksum($params['qubaid'], $params['questionid'], $params['qaid'], $params['slot']);
        if (!hash_equals($expected, (string) $params['checksum'])) {
            throw new \invalid_parameter_exception('Invalid live playback checksum.');
        }

        $quba = \question_engine::load_questions_usage_by_activity($params['qubaid']);
        self::validate_context($quba->get_owning_context());

        if (!in_array($params['slot'], $quba->get_slots(), true)) {
            throw new \invalid_parameter_exception('Invalid question slot.');
        }

        $qa = $quba->get_question_attempt($params['slot']);
        if (
            (int) $qa->get_database_id() !== $params['qaid'] ||
                (int) $qa->get_question_id() !== $params['questionid']
        ) {
            throw new \invalid_parameter_exception('Invalid question attempt.');
        }

        $question = $qa->get_question();
        if (!method_exists($question, 'get_audio_events')) {
            return ['eventsjson' => '[]'];
        }

        $allowed = method_exists($question, 'get_expected_data') ? $question->get_expected_data() : [];
        $studentresponse = [];
        foreach ($params['response'] as $pair) {
            if (isset($allowed[$pair['name']]) && is_scalar($pair['value'])) {
                $studentresponse[$pair['name']] = (string) $pair['value'];
            }
        }

        $events = $question->get_audio_events($studentresponse);
        $json = json_encode($events);
        return ['eventsjson' => $json === false ? '[]' : $json];
    }

    /**
     * Returns the function result description.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'eventsjson' => new external_value(PARAM_RAW, 'The audio events as JSON.'),
        ]);
    }
}
