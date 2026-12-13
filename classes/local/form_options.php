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
 * Helpers for normalising multi-value form fields.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\local;


/**
 * Helpers for normalising multi-value form fields.
 *
 * Checkbox groups submit an associative array (option key => option value),
 * while the question definition and XML serialisers expect a plain list.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class form_options {
    /**
     * Converts a checkbox-group value or a stored list into a plain list.
     *
     * @param mixed $value
     * @return array
     */
    public static function normalise_list($value): array {
        if (!is_array($value)) {
            if ($value === null || $value === '' || $value === '0' || $value === 0) {
                return [];
            }
            return [(string) $value];
        }

        $result = [];
        foreach ($value as $key => $item) {
            if (is_int($key)) {
                $candidate = $item;
            } else {
                if ($item === null || $item === '' || $item === '0' || $item === 0 || $item === false) {
                    continue;
                }
                $candidate = $key;
            }

            if ($candidate === null || $candidate === '' || $candidate === '0' || $candidate === 0) {
                continue;
            }
            $result[] = (string) $candidate;
        }

        return array_values(array_unique($result));
    }

    /**
     * Returns the selected values for a checkbox field in submitted form data.
     *
     * @param array $data
     * @param string $field
     * @return array
     */
    public static function checkbox_values(array $data, string $field): array {
        return self::normalise_list($data[$field] ?? []);
    }

    /**
     * Normalises the possible scale types used by scale identification.
     *
     * Legacy questions stored only the correct scale type, or no list at all.
     * Such questions are widened to all four supported scale types; explicit
     * three- or four-item selections are preserved.
     *
     * @param mixed $value
     * @return string[]
     */
    public static function normalise_scale_responses($value): array {
        $valid = ['major', 'natural', 'harmonic', 'melodic'];
        $types = array_values(array_intersect($valid, self::normalise_list($value)));
        return count($types) < 2 ? $valid : $types;
    }
}
