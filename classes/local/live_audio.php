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
 * Helpers for live answer playback.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\local;


/**
 * Helpers for live answer playback.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class live_audio {
    /**
     * Returns the checksum that authorises live playback for an attempt.
     *
     * @param int $qubaid Question usage id.
     * @param int $questionid Question id.
     * @param int $qaid Question attempt id.
     * @param int $slot Slot number.
     * @return string
     */
    public static function checksum(int $qubaid, int $questionid, int $qaid, int $slot): string {
        global $USER;
        $secret = isset($USER->secret) ? (string) $USER->secret : '';
        return md5('qtype_musictheory_' . $qubaid . '_' . $secret . '_' . $questionid . '_' . $qaid . '_' . $slot);
    }
}
