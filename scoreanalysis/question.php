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
 * Score analysis question subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * A score-analysis question: students answer questions about marked elements of
 * an ABC score.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_score_analysis extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_scoreanalysis_allornothing',
            'qtype_musictheory_strategy_scoreanalysis_creditbymark',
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
        return $this->gradingstrategy->grade($response, ['answer' => $this->get_correct_answer_map()]);
    }

    /**
     * Returns the student-facing correct response.
     *
     * Moodle's preview "Fill in the correct answer" feature submits this array,
     * so the answer must be a JSON string in the same format that
     * scorequestion.js sends. Use {@see get_correct_answer_map()} for grading.
     *
     * @return array
     */
    public function get_correct_response() {
        $answers = [];
        foreach ($this->get_correct_answer_map() as $markid => $accepted) {
            $answers[$markid] = $accepted[0] ?? '';
        }
        return ['answer' => json_encode($answers)];
    }

    /**
     * Returns the accepted-answer lists keyed by mark id.
     *
     * @return array
     */
    public function get_correct_answer_map(): array {
        $answers = [];
        foreach ($this->get_flat_marks() as $mark) {
            $answers[$mark['id']] = self::normalise_correct_answers($mark['mark']['correct'] ?? []);
        }
        return $answers;
    }

    /**
     * Returns whether the complete response.
     *
     * @param array $response The parameter value.
     */
    public function is_complete_response(array $response) {
        $answers = self::decode_answers($response['answer'] ?? '');
        foreach ($this->get_flat_marks() as $mark) {
            if (!isset($answers[$mark['id']]) || trim((string) $answers[$mark['id']]) === '') {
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
        $prev = self::decode_answers($prevresponse['answer'] ?? '');
        $new = self::decode_answers($newresponse['answer'] ?? '');
        ksort($prev);
        ksort($new);
        return $prev === $new;
    }

    /**
     * Handles the summarise response operation.
     *
     * @param array $response The parameter value.
     */
    public function summarise_response(array $response) {
        $answers = self::decode_answers($response['answer'] ?? '');
        $parts = [];
        foreach ($this->get_flat_marks() as $mark) {
            if (isset($answers[$mark['id']]) && trim((string) $answers[$mark['id']]) !== '') {
                $parts[] = $mark['label'] . ': ' . $answers[$mark['id']];
            }
        }
        return $parts ? implode('; ', $parts) : null;
    }

    /**
     * Returns the validation error.
     *
     * @param array $response The parameter value.
     */
    public function get_validation_error(array $response) {
        $raw = $response['answer'] ?? '';
        if (trim((string) $raw) === '') {
            return get_string('validationerror_empty', 'qtype_musictheory');
        }
        $answers = self::decode_answers($raw);
        if (!is_array($answers)) {
            return get_string('validationerror_scoreanalysis_invalid', 'qtype_musictheory');
        }
        $missing = [];
        foreach ($this->get_flat_marks() as $mark) {
            if (!isset($answers[$mark['id']]) || trim((string) $answers[$mark['id']]) === '') {
                $missing[] = $mark['label'];
            }
        }
        if ($missing) {
            return get_string(
                'validationerror_scoreanalysis_missing',
                'qtype_musictheory',
                implode(', ', $missing)
            );
        }
        return '';
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_score_analysis', 'qtype_musictheory');
    }

    /**
     * Returns the audio events.
     *
     * @param mixed $response The parameter value.
     */
    public function get_audio_events($response = null) {
        return [];
    }

    /**
     * Returns the num parts right.
     *
     * @param array $response The parameter value.
     */
    public function get_num_parts_right(array $response) {
        $answers = self::decode_answers($response['answer'] ?? '');
        return self::count_correct_answers($answers, $this->get_correct_answer_map());
    }

    /**
     * Returns the stored task list as an array of task arrays.
     *
     * @return array
     */
    public function get_tasks(): array {
        $raw = $this->musictheory_scoretasks ?? [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
        } else {
            $decoded = $raw;
        }
        if (!is_array($decoded)) {
            return [];
        }
        if (isset($decoded['tasks']) && is_array($decoded['tasks'])) {
            return array_values($decoded['tasks']);
        }
        return array_values($decoded);
    }

    /**
     * Returns a flat list of marks with task information and display labels.
     *
     * @return array
     */
    public function get_flat_marks(): array {
        $marks = [];
        foreach ($this->get_tasks() as $taskindex => $task) {
            if (!is_array($task)) {
                continue;
            }
            $taskmarks = isset($task['marks']) && is_array($task['marks']) ? array_values($task['marks']) : [];
            foreach ($taskmarks as $markindex => $mark) {
                if (!is_array($mark) || empty($mark['id'])) {
                    continue;
                }
                $marks[] = [
                    'id' => (string) $mark['id'],
                    'label' => ($taskindex + 1) . '.' . ($markindex + 1),
                    'taskindex' => $taskindex,
                    'markindex' => $markindex,
                    'task' => $task,
                    'mark' => $mark,
                ];
            }
        }
        return $marks;
    }

    /**
     * Returns tasks in a form suitable for the student renderer.
     *
     * @param bool $includecorrect Whether to include correct answers (review only).
     * @return array
     */
    public function get_render_tasks(bool $includecorrect = false): array {
        $tasks = [];
        foreach ($this->get_tasks() as $taskindex => $task) {
            if (!is_array($task)) {
                continue;
            }
            $marks = [];
            $taskmarks = isset($task['marks']) && is_array($task['marks']) ? array_values($task['marks']) : [];
            foreach ($taskmarks as $markindex => $mark) {
                if (!is_array($mark) || empty($mark['id'])) {
                    continue;
                }
                $out = [
                    'id' => (string) $mark['id'],
                    'label' => ($taskindex + 1) . '.' . ($markindex + 1),
                    'targets' => isset($mark['targets']) && is_array($mark['targets']) ? $mark['targets'] : [],
                ];
                if ($includecorrect) {
                    $out['correct'] = self::normalise_correct_answers($mark['correct'] ?? []);
                }
                $marks[] = $out;
            }
            $tasks[] = [
                'id' => (string) ($task['id'] ?? ('task' . ($taskindex + 1))),
                'prompt' => (string) ($task['prompt'] ?? ''),
                'color' => (string) ($task['color'] ?? '#f5a3b8'),
                'answerType' => (string) ($task['answerType'] ?? 'select'),
                'shuffle' => !empty($task['shuffle']),
                'choices' => isset($task['choices']) && is_array($task['choices']) ? array_values($task['choices']) : [],
                'targetKind' => (string) ($task['targetKind'] ?? 'note'),
                'marks' => $marks,
            ];
        }
        return $tasks;
    }

    /**
     * Decodes a student answer JSON string into a mark-id => answer map.
     *
     * @param mixed $raw
     * @return array
     */
    public static function decode_answers($raw): array {
        if (is_array($raw)) {
            $answers = $raw;
        } else {
            $decoded = json_decode((string) $raw, true);
            $answers = is_array($decoded) ? $decoded : [];
        }
        $result = [];
        foreach ($answers as $key => $value) {
            if (is_scalar($value)) {
                $result[(string) $key] = (string) $value;
            }
        }
        return $result;
    }

    /**
     * Normalises one or more accepted answers into an array of strings.
     *
     * @param mixed $answers
     * @return array
     */
    public static function normalise_correct_answers($answers): array {
        if (!is_array($answers)) {
            $answers = [$answers];
        }
        $result = [];
        foreach ($answers as $answer) {
            if (is_scalar($answer) && trim((string) $answer) !== '') {
                $result[] = (string) $answer;
            }
        }
        return $result;
    }

    /**
     * Counts correct answers against a mark-id => accepted-answer-list map.
     *
     * @param array $given
     * @param array $correct
     * @return array [correct, total]
     */
    public static function count_correct_answers(array $given, array $correct): array {
        $matches = 0;
        $total = 0;
        foreach ($correct as $markid => $accepted) {
            $total++;
            $value = $given[$markid] ?? '';
            if (self::answer_matches($value, self::normalise_correct_answers($accepted))) {
                $matches++;
            }
        }
        return [$matches, $total];
    }

    /**
     * Whether a student answer matches one of the accepted answers.
     *
     * @param string $value
     * @param array $accepted
     * @return bool
     */
    public static function answer_matches(string $value, array $accepted): bool {
        $normalised = self::normalise_answer($value);
        foreach ($accepted as $candidate) {
            if ($normalised === self::normalise_answer((string) $candidate)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Normalises a textual answer for comparison.
     *
     * @param string $value
     * @return string
     */
    public static function normalise_answer(string $value): string {
        $value = trim($value);
        $value = (string) preg_replace('/\s+/u', ' ', $value);
        $value = str_replace(
            ["\xE2\x80\x93", "\xE2\x80\x94", "\xE2\x88\x92", "\xE2\x80\x99", "\xE2\x80\x98",
                    "\xE2\x80\x9C", "\xE2\x80\x9D"],
            ['-', '-', '-', "'", "'", '"', '"'],
            $value
        );
        return \core_text::strtolower($value);
    }
}

/**
 * All-or-nothing grading for score-analysis questions.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_scoreanalysis_allornothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     */
    public function grade($response, $correctresponse) {
        $given = qtype_musictheory_score_analysis::decode_answers($response['answer'] ?? '');
        $correct = $correctresponse['answer'] ?? [];
        [$matches, $total] = qtype_musictheory_score_analysis::count_correct_answers($given, $correct);
        $fraction = ($total > 0 && $matches === $total) ? 1 : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * Partial-credit-by-mark grading for score-analysis questions.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_scoreanalysis_creditbymark implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     */
    public function grade($response, $correctresponse) {
        $given = qtype_musictheory_score_analysis::decode_answers($response['answer'] ?? '');
        $correct = $correctresponse['answer'] ?? [];
        [$matches, $total] = qtype_musictheory_score_analysis::count_correct_answers($given, $correct);
        $fraction = $total > 0 ? $matches / $total : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}
