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
 * Score matching question subtype.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * A score-matching question: students match heard clips to displayed score
 * regions or displayed score excerpts.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_score_match extends qtype_musictheory_question implements qtype_musictheory_subtype {
    /**
     * Returns the supported grading strategies.
     */
    public function get_supported_grading_strategies() {
        return [
            'qtype_musictheory_strategy_scorematch_allornothing',
            'qtype_musictheory_strategy_scorematch_creditbyprompt',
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
     * Returns the correct response.
     */
    public function get_correct_response() {
        $map = $this->get_correct_answer_map();
        uasort($map, function ($a, $b) {
            return count($a) <=> count($b);
        });
        $answers = [];
        $used = [];
        foreach ($map as $promptid => $accepted) {
            $choice = '';
            foreach ($accepted as $candidate) {
                if (!isset($used[$candidate])) {
                    $choice = $candidate;
                    break;
                }
            }
            if ($choice === '' && $accepted) {
                $choice = $accepted[0];
            }
            $answers[$promptid] = $choice;
            if ($choice !== '') {
                $used[$choice] = true;
            }
        }
        return ['answer' => json_encode($answers)];
    }

    /**
     * Returns accepted target ids keyed by prompt id.
     *
     * @return array
     */
    public function get_correct_answer_map(): array {
        $answers = [];
        foreach ($this->get_prompts() as $prompt) {
            $correct = isset($prompt['correct']) && is_array($prompt['correct'])
                    ? array_values(array_filter(array_map('strval', $prompt['correct']), function ($value) {
                        return trim($value) !== '';
                    }))
                    : [];
            $answers[(string) $prompt['id']] = $correct;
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
        $used = [];
        foreach ($this->get_prompts() as $prompt) {
            $id = (string) $prompt['id'];
            if (!isset($answers[$id]) || trim((string) $answers[$id]) === '') {
                return false;
            }
            if (isset($used[$answers[$id]])) {
                return false;
            }
            $used[$answers[$id]] = true;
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
        foreach ($this->get_prompts() as $prompt) {
            $id = (string) $prompt['id'];
            if (isset($answers[$id]) && trim((string) $answers[$id]) !== '') {
                $parts[] = $this->get_prompt_label($prompt) . ': ' . $this->get_target_label($answers[$id]);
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
        $missing = [];
        $used = [];
        $duplicate = false;
        foreach ($this->get_prompts() as $prompt) {
            $id = (string) $prompt['id'];
            if (!isset($answers[$id]) || trim((string) $answers[$id]) === '') {
                $missing[] = $this->get_prompt_label($prompt);
                continue;
            }
            if (isset($used[$answers[$id]])) {
                $duplicate = true;
            }
            $used[$answers[$id]] = true;
        }
        if ($missing) {
            return get_string(
                'validationerror_scorematch_missing',
                'qtype_musictheory',
                implode(', ', $missing)
            );
        }
        if ($duplicate) {
            return get_string('validationerror_scorematch_duplicate', 'qtype_musictheory');
        }
        return '';
    }

    /**
     * Returns the question text.
     */
    public function get_question_text() {
        return get_string('questiontext_score_match', 'qtype_musictheory');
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
     * Returns the normalised configuration array.
     *
     * @return array
     */
    public function get_data(): array {
        $raw = $this->musictheory_scorematch ?? [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
        } else {
            $decoded = $raw;
        }
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Returns the display mode.
     *
     * @return string
     */
    public function get_mode(): string {
        $mode = $this->get_data()['mode'] ?? 'single-score';
        return $mode === 'score-options' ? 'score-options' : 'single-score';
    }

    /**
     * Returns the displayed score ABC.
     *
     * @return string
     */
    public function get_score_abc(): string {
        return (string) ($this->get_data()['score'] ?? '');
    }

    /**
     * Returns the configured regions.
     *
     * @return array
     */
    public function get_regions(): array {
        $regions = $this->get_data()['regions'] ?? [];
        return is_array($regions) ? array_values($regions) : [];
    }

    /**
     * Returns the configured score options.
     *
     * @return array
     */
    public function get_options(): array {
        $options = $this->get_data()['options'] ?? [];
        return is_array($options) ? array_values($options) : [];
    }

    /**
     * Returns the configured prompts.
     *
     * @return array
     */
    public function get_prompts(): array {
        $prompts = $this->get_data()['prompts'] ?? [];
        if (!is_array($prompts)) {
            return [];
        }
        $result = [];
        foreach (array_values($prompts) as $index => $prompt) {
            if (!is_array($prompt)) {
                continue;
            }
            $prompt['id'] = (string) ($prompt['id'] ?? ('prompt' . ($index + 1)));
            $prompt['label'] = (string) ($prompt['label'] ?? get_string(
                'scorematch_clipn',
                'qtype_musictheory',
                $index + 1
            ));
            $prompt['correct'] = isset($prompt['correct']) && is_array($prompt['correct'])
                    ? array_values($prompt['correct']) : [];
            $result[] = $prompt;
        }
        return $result;
    }

    /**
     * Returns a prompt label.
     *
     * @param array $prompt
     * @return string
     */
    public function get_prompt_label(array $prompt): string {
        return (string) ($prompt['label'] ?? get_string('scorematch_clip', 'qtype_musictheory'));
    }

    /**
     * Returns the label of a region or option id.
     *
     * @param string $id
     * @return string
     */
    public function get_target_label(string $id): string {
        foreach ($this->get_regions() as $region) {
            if (isset($region['id']) && (string) $region['id'] === $id) {
                return (string) ($region['label'] ?? $id);
            }
        }
        foreach ($this->get_options() as $option) {
            if (isset($option['id']) && (string) $option['id'] === $id) {
                return (string) ($option['label'] ?? $id);
            }
        }
        return $id;
    }

    /**
     * Returns student/review render data.
     *
     * @param bool $includecorrect
     * @return array
     */
    public function get_render_data(bool $includecorrect = false): array {
        $data = $this->get_data();
        $regions = [];
        foreach ($this->get_regions() as $index => $region) {
            if (!is_array($region)) {
                continue;
            }
            $regions[] = [
                'id' => (string) ($region['id'] ?? ('region' . ($index + 1))),
                'label' => (string) ($region['label'] ?? self::label_for_index($index)),
                'type' => (string) ($region['type'] ?? 'measure'),
                'fromMeasure' => isset($region['fromMeasure']) ? (int) $region['fromMeasure'] : null,
                'toMeasure' => isset($region['toMeasure']) ? (int) $region['toMeasure'] : null,
                'targets' => isset($region['targets']) && is_array($region['targets']) ? $region['targets'] : [],
            ];
        }

        $options = [];
        foreach ($this->get_options() as $index => $option) {
            if (!is_array($option)) {
                continue;
            }
            $options[] = [
                'id' => (string) ($option['id'] ?? ('option' . ($index + 1))),
                'label' => (string) ($option['label'] ?? self::label_for_index($index)),
                'abc' => (string) ($option['abc'] ?? ''),
            ];
        }

        $prompts = [];
        foreach ($this->get_prompts() as $index => $prompt) {
            $out = [
                'id' => (string) $prompt['id'],
                'label' => $this->get_prompt_label($prompt),
                'audioEvents' => isset($prompt['audioEvents']) && is_array($prompt['audioEvents'])
                        ? array_values($prompt['audioEvents']) : [],
            ];
            if ($includecorrect) {
                $out['correct'] = array_map('strval', $prompt['correct']);
            }
            $prompts[] = $out;
        }

        return [
            'mode' => $this->get_mode(),
            'score' => $this->get_score_abc(),
            'regions' => $regions,
            'options' => $options,
            'prompts' => $prompts,
            'shufflePrompts' => !empty($data['shufflePromptsExplicit'])
                    ? !empty($data['shufflePrompts']) : true,
            'shuffleOptions' => !empty($data['shuffleOptionsExplicit'])
                    ? !empty($data['shuffleOptions']) : true,
        ];
    }

    /**
     * Generates a stable label for an index.
     *
     * @param int $index
     * @return string
     */
    public static function label_for_index(int $index): string {
        $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        return $index < strlen($letters) ? $letters[$index] : ('R' . ($index + 1));
    }

    /**
     * Decodes a student answer JSON string.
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
     * Counts correct prompt assignments.
     *
     * @param array $given
     * @param array $correct
     * @return array [correct, total]
     */
    public static function count_correct_answers(array $given, array $correct): array {
        $matches = 0;
        $total = 0;
        foreach ($correct as $promptid => $accepted) {
            $total++;
            $value = $given[$promptid] ?? '';
            if (in_array($value, array_map('strval', (array) $accepted), true)) {
                $matches++;
            }
        }
        return [$matches, $total];
    }
}

/**
 * All-or-nothing score matching.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_scorematch_allornothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     */
    public function grade($response, $correctresponse) {
        $given = qtype_musictheory_score_match::decode_answers($response['answer'] ?? '');
        [$matches, $total] = qtype_musictheory_score_match::count_correct_answers(
            $given,
            $correctresponse['answer'] ?? []
        );
        $fraction = ($total > 0 && $matches === $total) ? 1 : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}

/**
 * Partial-credit-by-prompt score matching.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_scorematch_creditbyprompt implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     */
    public function grade($response, $correctresponse) {
        $given = qtype_musictheory_score_match::decode_answers($response['answer'] ?? '');
        [$matches, $total] = qtype_musictheory_score_match::count_correct_answers(
            $given,
            $correctresponse['answer'] ?? []
        );
        $fraction = $total > 0 ? $matches / $total : 0;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}
