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
 * Admin settings for the music theory question type.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('qtypesettings', new admin_externalpage(
    'qtype_musictheory_repair',
    get_string('repairmissingoptions', 'qtype_musictheory'),
    new moodle_url('/question/type/musictheory/repair.php'),
    'moodle/question:config'
));

if ($ADMIN->fulltree) {
    $notenamingoptions = [
        'english' => get_string('notenaming_english', 'qtype_musictheory'),
        'fixeddo_symbols' => get_string('notenaming_fixeddo_symbols', 'qtype_musictheory'),
        'fixeddo_words' => get_string('notenaming_fixeddo_words', 'qtype_musictheory'),
        'german' => get_string('notenaming_german', 'qtype_musictheory'),
    ];
    $settings->add(new admin_setting_configselect(
        'qtype_musictheory/notenamingdefault',
        get_string('notenamingdefault', 'qtype_musictheory'),
        get_string('notenamingdefault_help', 'qtype_musictheory'),
        'english',
        $notenamingoptions
    ));
}
