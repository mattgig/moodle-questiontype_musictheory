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
 * Behat step definitions for the music theory question type.
 *
 * @package    qtype_musictheory
 * @category   test
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

use Behat\Gherkin\Node\TableNode;

/**
 * Steps to create music theory questions of a specific subtype.
 *
 * @package    qtype_musictheory
 * @category   test
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_qtype_musictheory extends behat_base {
    /**
     * Adds a music theory question of the given subtype, filling in the given
     * fields of the subtype's editing form.
     *
     * @Given /^I add a music theory "(?P<subtype>[^"]+)" question filling the form with:$/
     * @param string $subtype The music theory subtype id (e.g. 'rhythm-write').
     * @param TableNode $data The fields to set on the question editing form.
     */
    public function i_add_a_music_theory_question(string $subtype, TableNode $data): void {
        // Open the question type chooser and continue with the Music Theory type.
        $this->execute('behat_forms::press_button', get_string('createnewquestion', 'question'));
        $this->execute(
            'behat_forms::i_set_the_field_to',
            [get_string('pluginname', 'qtype_musictheory'), 1]
        );
        $this->execute('behat_general::i_click_on', ['.submitbutton', 'css_element']);

        // Select the subtype. The editing form reloads itself when the subtype
        // changes, revealing that subtype's options.
        $this->execute('behat_forms::i_set_the_field_to', ['id_musictheory_musicqtype', $subtype]);
        $this->getSession()->wait(1000);

        // Fill in the form and save.
        $this->execute('behat_forms::i_set_the_following_fields_to_these_values', $data);
        $this->execute('behat_forms::press_button', 'id_submitbutton');
    }
}
