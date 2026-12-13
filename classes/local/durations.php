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
 * The note lengths that the rhythm and melody dictation editors support.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\local;


/**
 * Helper for the allowed note-length setting.
 *
 * Tokens are the same as the duration tokens used by the notation model and
 * the JavaScript editors (without a leading rest marker).
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class durations {
    /**
     * Returns the supported duration tokens mapped to their display labels.
     *
     * @return array
     */
    public static function labels(): array {
        return [
            'w' => get_string('duration_w', 'qtype_musictheory'),
            'h' => get_string('duration_h', 'qtype_musictheory'),
            'h.' => get_string('duration_h_dotted', 'qtype_musictheory'),
            'q' => get_string('duration_q', 'qtype_musictheory'),
            'q.' => get_string('duration_q_dotted', 'qtype_musictheory'),
            'e' => get_string('duration_e', 'qtype_musictheory'),
            'e.' => get_string('duration_e_dotted', 'qtype_musictheory'),
            's' => get_string('duration_s', 'qtype_musictheory'),
            'q*2/3' => get_string('duration_q_triplet', 'qtype_musictheory'),
            'e*2/3' => get_string('duration_e_triplet', 'qtype_musictheory'),
            's*2/3' => get_string('duration_s_triplet', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns short display labels for the supported duration tokens.
     *
     * @return array
     */
    public static function short_labels(): array {
        return [
            'w' => get_string('duration_w_short', 'qtype_musictheory'),
            'h' => get_string('duration_h_short', 'qtype_musictheory'),
            'h.' => get_string('duration_h_dotted_short', 'qtype_musictheory'),
            'q' => get_string('duration_q_short', 'qtype_musictheory'),
            'q.' => get_string('duration_q_dotted_short', 'qtype_musictheory'),
            'e' => get_string('duration_e_short', 'qtype_musictheory'),
            'e.' => get_string('duration_e_dotted_short', 'qtype_musictheory'),
            's' => get_string('duration_s_short', 'qtype_musictheory'),
            'q*2/3' => get_string('duration_q_triplet_short', 'qtype_musictheory'),
            'e*2/3' => get_string('duration_e_triplet_short', 'qtype_musictheory'),
            's*2/3' => get_string('duration_s_triplet_short', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns all supported duration tokens.
     *
     * @return string[]
     */
    public static function all(): array {
        return array_keys(self::labels());
    }

    /**
     * Normalises a stored value (comma separated string or array) to a list of
     * supported duration tokens.
     *
     * An empty value means that all durations are allowed, which keeps older
     * questions (saved before this setting existed) unrestricted.
     *
     * @param mixed $value
     * @return string[]
     */
    public static function normalize($value): array {
        $all = self::all();
        if (is_array($value)) {
            $tokens = $value;
        } else {
            $value = trim((string) $value);
            $tokens = $value === '' ? $all : explode(',', $value);
        }
        $tokens = array_map(static function ($token) {
            return trim((string) $token);
        }, $tokens);
        $tokens = array_values(array_intersect($all, $tokens));
        return empty($tokens) ? $all : $tokens;
    }

    /**
     * Normalises a value to the comma separated storage format.
     *
     * @param mixed $value
     * @return string
     */
    public static function to_storage($value): string {
        return implode(',', self::normalize($value));
    }
}
