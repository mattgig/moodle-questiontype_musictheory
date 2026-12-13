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
 * Unit tests for the music theory question repair tool.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory\local\repairer;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');
require_once($CFG->dirroot . '/question/type/musictheory/questiontype.php');
require_once($CFG->dirroot . '/question/type/musictheory/classes/local/repairer.php');

/**
 * Unit tests for the music theory question repair tool.
 *
 * @covers \qtype_musictheory\local\repairer
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class repairer_test extends advanced_testcase {
    /**
     * Reconstructed rows fill the not-null option fields.
     */
    public function test_build_row_includes_required_fields(): void {
        $repairer = new repairer();
        $row = $repairer->build_row('note-write', []);

        $this->assertTrue(property_exists($row, 'musictheory_notenaming'));
        $this->assertSame('', $row->musictheory_notenaming);
        $this->assertTrue(property_exists($row, 'musictheory_keyboardinput'));
        $this->assertSame(0, $row->musictheory_keyboardinput);
    }
}
