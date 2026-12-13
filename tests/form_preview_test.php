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
 * Unit tests for the question-edit preview builder.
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
require_once($CFG->dirroot . '/question/type/musictheory/question.php');
require_once($CFG->dirroot . '/question/type/musictheory/questiontype.php');

/**
 * Unit tests for the question-edit preview builder.
 *
 * @covers \qtype_musictheory\local\form_preview
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class form_preview_test extends advanced_testcase {
    /**
     * Checkbox values are normalised back to a plain list.
     */
    public function test_checkbox_values_normalisation(): void {
        $values = \qtype_musictheory\local\form_options::checkbox_values([
            'musictheory_clef_random' => [
                'treble' => 'treble',
                'bass' => '',
                'alto' => 'alto',
                'tenor' => '0',
            ],
        ], 'musictheory_clef_random');
        $this->assertSame(['treble', 'alto'], $values);
    }

    /**
     * Numeric-keyed checkbox groups normalise to their music-token values.
     */
    public function test_checkbox_values_with_numeric_keys(): void {
        $values = \qtype_musictheory\local\form_options::checkbox_values([
            'musictheory_alloweddurations' => [
                0 => 'h.',
                1 => '',
                2 => 'q*2/3',
            ],
        ], 'musictheory_alloweddurations');
        $this->assertSame(['h.', 'q*2/3'], $values);
    }

    /**
     * Random harmonic-function writing previews produce usable data.
     */
    public function test_random_write_preview(): void {
        $data = [
            'musictheory_musicqtype' => 'harmonicfunction-write-random',
            'musictheory_clef_random' => ['treble' => 'treble', 'bass' => 'bass'],
            'musictheory_mode_random' => ['M' => 'M', 'm' => 'm'],
            'musictheory_harmonicfunctiontype_random' => ['diatonictriad' => 'diatonictriad'],
            'musictheory_displaykeysignature' => 1,
        ];
        $preview = \qtype_musictheory\local\form_preview::build('harmonicfunction-write-random', $data);
        $this->assertArrayNotHasKey('error', $preview);
        $this->assertNotSame('', $preview['questiontext']);
        $this->assertStringContainsString('<clef>', $preview['optionsxml']);
        $this->assertStringContainsString('<key>', $preview['optionsxml']);
        $this->assertStringContainsString('<harmonicfunction>', $preview['optionsxml']);
        $this->assertSame('', $preview['initialinput']);
        $this->assertNotSame('', $preview['summary']);
        $this->assertNotSame('', $preview['correctanswer']);
        $this->assertSame($preview['correctanswer'], $preview['correctresponse']);
    }

    /**
     * Random harmonic-function identification previews render the prompt chord.
     */
    public function test_random_identify_preview(): void {
        $data = [
            'musictheory_musicqtype' => 'harmonicfunction-identify-random',
            'musictheory_clef_random' => ['treble' => 'treble'],
            'musictheory_mode_random' => ['M' => 'M'],
            'musictheory_harmonicfunctiontype_random' => ['diatonictriad' => 'diatonictriad'],
            'musictheory_displaykeysignature' => 0,
        ];
        $preview = \qtype_musictheory\local\form_preview::build('harmonicfunction-identify-random', $data);
        $this->assertArrayNotHasKey('error', $preview);
        $this->assertNotSame('', $preview['initialinput']);
        $this->assertStringContainsString('<harmonicfunction-responsetypes>', $preview['optionsxml']);
        $this->assertNotSame('', $preview['correctanswer']);
        $this->assertNull($preview['correctresponse']);
    }

    /**
     * Fixed harmonic-function writing previews use the selected material.
     */
    public function test_fixed_write_preview(): void {
        $data = [
            'musictheory_musicqtype' => 'harmonicfunction-write',
            'musictheory_clef' => 'bass',
            'musictheory_keymode' => 'F#m',
            'musictheory_displaykeysignature' => 1,
            'musictheory_hfprimary' => 'V',
            'musictheory_hfinvext' => '7',
            'musictheory_hfsecondary' => 'none',
        ];
        $preview = \qtype_musictheory\local\form_preview::build('harmonicfunction-write', $data);
        $this->assertArrayNotHasKey('error', $preview);
        $this->assertStringContainsString('<clef>bass</clef>', $preview['optionsxml']);
        $this->assertStringContainsString('<key>F#m</key>', $preview['optionsxml']);
        $this->assertSame('', $preview['initialinput']);
        $this->assertNotSame('', $preview['correctanswer']);
        $this->assertSame($preview['correctanswer'], $preview['correctresponse']);
    }

    /**
     * Fixed harmonic-function identification previews render the chord prompt.
     */
    public function test_fixed_identify_preview(): void {
        $data = [
            'musictheory_musicqtype' => 'harmonicfunction-identify',
            'musictheory_clef' => 'treble',
            'musictheory_keymode' => 'CnM',
            'musictheory_displaykeysignature' => 1,
            'musictheory_hfprimary' => 'V',
            'musictheory_hfinvext' => '7',
            'musictheory_hfsecondary' => 'none',
            'musictheory_hfidentifyresponsetypes' => [
                'diatonictriad' => 'diatonictriad',
                'dom7th' => 'dom7th',
            ],
        ];
        $preview = \qtype_musictheory\local\form_preview::build('harmonicfunction-identify', $data);
        $this->assertArrayNotHasKey('error', $preview);
        $this->assertNotSame('', $preview['initialinput']);
        $this->assertStringContainsString('<harmonicfunction-responsetypes>', $preview['optionsxml']);
        $this->assertNotSame('', $preview['correctanswer']);
        $this->assertNull($preview['correctresponse']);
    }

    /**
     * Legacy fixed note writing previews render the expected note.
     */
    public function test_legacy_note_write_preview(): void {
        $preview = \qtype_musictheory\local\form_preview::build('note-write', [
            'musictheory_musicqtype' => 'note-write',
            'musictheory_clef' => 'treble',
            'musictheory_includealterations' => 1,
            'musictheory_considerregister' => 1,
            'musictheory_givennoteletter' => 'C',
            'musictheory_givennoteaccidental' => '#',
            'musictheory_givennoteregister' => 5,
        ]);
        $this->assertArrayNotHasKey('error', $preview);
        $this->assertSame('', $preview['initialinput']);
        $this->assertNotSame('', $preview['correctresponse']);
        $this->assertStringContainsString('<clef>treble</clef>', $preview['optionsxml']);
    }

    /**
     * Legacy key-signature identification previews render the signature prompt.
     */
    public function test_legacy_keysignature_identify_preview(): void {
        $preview = \qtype_musictheory\local\form_preview::build('keysignature-identify', [
            'musictheory_musicqtype' => 'keysignature-identify',
            'musictheory_clef' => 'treble',
            'musictheory_keymode' => 'GnM',
        ]);
        $this->assertArrayNotHasKey('error', $preview);
        $this->assertNotSame('', $preview['initialinput']);
        $this->assertNotSame('', $preview['correctanswer']);
        $this->assertNull($preview['correctresponse']);
    }

    /**
     * Legacy random interval previews produce a generated example.
     */
    public function test_legacy_interval_random_preview(): void {
        $preview = \qtype_musictheory\local\form_preview::build('interval-write-random', [
            'musictheory_musicqtype' => 'interval-write-random',
            'musictheory_clef_random' => ['treble' => 'treble'],
            'musictheory_direction_random' => ['above' => 'above'],
            'musictheory_quality_random' => ['M' => 'M', 'P' => 'P'],
            'musictheory_size_random' => ['3' => '3', '5' => '5'],
        ]);
        $this->assertArrayNotHasKey('error', $preview);
        $this->assertSame('', $preview['initialinput']);
        $this->assertNotSame('', $preview['correctresponse']);
        $this->assertNotSame('', $preview['questiontext']);
    }

    /**
     * Missing material produces an actionable preview error.
     */
    public function test_preview_reports_missing_material(): void {
        $preview = \qtype_musictheory\local\form_preview::build('harmonicfunction-write-random', [
            'musictheory_musicqtype' => 'harmonicfunction-write-random',
            'musictheory_clef_random' => ['treble' => ''],
            'musictheory_mode_random' => ['M' => ''],
            'musictheory_harmonicfunctiontype_random' => ['diatonictriad' => ''],
        ]);
        $this->assertArrayHasKey('error', $preview);
    }
}
