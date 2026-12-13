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
 * Unit test ensuring the extension table fields are all backed up.
 *
 * The question type is backed up by backup_qtype_extrafields_plugin, which
 * reads extra_question_fields(). Any column added to the extension table but
 * forgotten here would be silently dropped from backups and restores, so this
 * test cross-checks the schema against extra_question_fields().
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');
require_once($CFG->dirroot . '/question/type/musictheory/questiontype.php');

/**
 * Unit test ensuring the extension table fields are all backed up.
 *
 * @covers \qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class backup_fields_test extends advanced_testcase {
    /**
     * Every extension table column (except id/questionid) is in extra_question_fields().
     */
    public function test_all_columns_are_backed_up(): void {
        global $CFG;

        $installxml = $CFG->dirroot . '/question/type/musictheory/db/install.xml';
        $xml = simplexml_load_file($installxml);
        $this->assertNotFalse($xml, 'Could not parse db/install.xml');

        $qtype = new \qtype_musictheory();
        $extrafields = $qtype->extra_question_fields();
        $table = array_shift($extrafields);
        $this->assertEquals('qtype_musictheory', $table);

        $columns = [];
        foreach ($xml->TABLES->TABLE->FIELDS->FIELD as $field) {
            $name = (string) $field['NAME'];
            if ($name === 'id' || $name === 'questionid') {
                continue;
            }
            $columns[] = $name;
        }
        $this->assertNotEmpty($columns);

        foreach ($columns as $column) {
            $this->assertContains(
                $column,
                $extrafields,
                "Column $column is in the schema but not in extra_question_fields(), so it would not be backed up."
            );
        }
    }
}
