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
 * Unit tests for the note, key and chord naming helpers.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory\local\note_names;

/**
 * Unit tests for the note, key and chord naming helpers.
 *
 * @covers \qtype_musictheory\local\note_names
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class note_names_test extends advanced_testcase {
    /**
     * The four naming variants are offered and recognised.
     */
    public function test_system_options(): void {
        $options = note_names::system_options();
        $this->assertSame([
            note_names::ENGLISH,
            note_names::FIXEDDO_SYMBOLS,
            note_names::FIXEDDO_WORDS,
            note_names::GERMAN,
        ], array_keys($options));
        foreach (array_keys($options) as $system) {
            $this->assertTrue(note_names::is_valid_system($system));
        }
        $this->assertFalse(note_names::is_valid_system('italian'));
    }

    /**
     * Per-question overrides fall back to the site default.
     */
    public function test_resolve_uses_site_default(): void {
        $this->resetAfterTest();
        set_config('notenamingdefault', 'german', 'qtype_musictheory');
        $this->assertSame(note_names::GERMAN, note_names::get_site_default());
        $this->assertSame(note_names::GERMAN, note_names::resolve(''));
        $this->assertSame(note_names::GERMAN, note_names::resolve(null));
        $this->assertSame(note_names::GERMAN, note_names::resolve('unknown'));
        $this->assertSame(note_names::FIXEDDO_WORDS, note_names::resolve('fixeddo_words'));
    }

    /**
     * English note names use the canonical letters and accidental symbols.
     */
    public function test_format_note_english(): void {
        $this->assertSame('C', note_names::format_note('c', 'n', note_names::ENGLISH));
        $this->assertSame('C♯', note_names::format_note('C', '#', note_names::ENGLISH));
        $this->assertSame('B♭', note_names::format_note('B', 'b', note_names::ENGLISH));
        $this->assertSame('F𝄪', note_names::format_note('F', 'x', note_names::ENGLISH));
        $this->assertSame('E𝄫', note_names::format_note('E', 'bb', note_names::ENGLISH));
        $this->assertSame('G4', note_names::format_note('G', 'n', note_names::ENGLISH, 4, true));
    }

    /**
     * German note names translate H/B and use the German accidental suffixes.
     */
    public function test_format_note_german(): void {
        $this->assertSame('H', note_names::format_note('B', 'n', note_names::GERMAN));
        $this->assertSame('B', note_names::format_note('B', 'b', note_names::GERMAN));
        $this->assertSame('Bes', note_names::format_note('B', 'bb', note_names::GERMAN));
        $this->assertSame('Es', note_names::format_note('E', 'b', note_names::GERMAN));
        $this->assertSame('Eses', note_names::format_note('E', 'bb', note_names::GERMAN));
        $this->assertSame('As', note_names::format_note('A', 'b', note_names::GERMAN));
        $this->assertSame('Des', note_names::format_note('D', 'b', note_names::GERMAN));
        $this->assertSame('Fis', note_names::format_note('F', '#', note_names::GERMAN));
        $this->assertSame('Cisis', note_names::format_note('C', 'x', note_names::GERMAN));
        $this->assertSame('h3', note_names::format_note('B', 'n', note_names::GERMAN, 3, true));
    }

    /**
     * Fixed-do note names use solfege syllables.
     */
    public function test_format_note_fixeddo(): void {
        $do = get_string('solfege_c', 'qtype_musictheory');
        $si = get_string('solfege_b', 'qtype_musictheory');
        $sharp = get_string('notenaming_acc_sharp_word', 'qtype_musictheory');
        $flat = get_string('notenaming_acc_flat_word', 'qtype_musictheory');
        $doublesharp = get_string('notenaming_acc_double_sharp_word', 'qtype_musictheory');
        $doubleflat = get_string('notenaming_acc_double_flat_word', 'qtype_musictheory');

        $this->assertSame($do . '♯', note_names::format_note('C', '#', note_names::FIXEDDO_SYMBOLS));
        $this->assertSame($si . '♭', note_names::format_note('B', 'b', note_names::FIXEDDO_SYMBOLS));
        $this->assertSame($do . ' ' . $sharp, note_names::format_note('C', '#', note_names::FIXEDDO_WORDS));
        $this->assertSame($si . ' ' . $flat, note_names::format_note('B', 'b', note_names::FIXEDDO_WORDS));
        $this->assertSame(
            $do . ' ' . $doublesharp,
            note_names::format_note('C', 'x', note_names::FIXEDDO_WORDS)
        );
        $this->assertSame(
            $do . ' ' . $doubleflat,
            note_names::format_note('C', 'bb', note_names::FIXEDDO_WORDS)
        );
    }

    /**
     * Key names are rendered for every naming system.
     */
    public function test_format_key(): void {
        $this->assertSame('C♯ minor', note_names::format_key('C#m', note_names::ENGLISH));
        $this->assertSame('B♭ major', note_names::format_key('BbM', note_names::ENGLISH));
        $this->assertSame('h-Moll', note_names::format_key('Bnm', note_names::GERMAN));
        $this->assertSame('H-Dur', note_names::format_key('BnM', note_names::GERMAN));
        $this->assertSame('B-Dur', note_names::format_key('BbM', note_names::GERMAN));
        $this->assertSame('fis-Moll', note_names::format_key('F#m', note_names::GERMAN));

        $do = get_string('solfege_c', 'qtype_musictheory');
        $this->assertSame(
            $do . ' ' . get_string('major', 'qtype_musictheory'),
            note_names::format_key('CnM', note_names::FIXEDDO_WORDS)
        );
        $this->assertSame('', note_names::format_key('', note_names::GERMAN));
    }

    /**
     * Scale, chord and interval vocabulary is translated for German while the
     * fixed-do variants keep the (translatable) default terms.
     */
    public function test_vocabulary(): void {
        $this->assertSame('Dur', note_names::format_mode('M', note_names::GERMAN));
        $this->assertSame('Moll', note_names::format_mode('m', note_names::GERMAN));
        $this->assertSame(
            'Harmonisches Moll',
            note_names::format_scaletype('harmonic', note_names::GERMAN)
        );
        $this->assertSame(
            'Natural minor',
            note_names::format_scaletype('natural', note_names::ENGLISH)
        );
        $this->assertSame(
            'vermindert',
            note_names::format_chord_quality('diminished', note_names::GERMAN)
        );
        $this->assertSame(
            'übermäßig',
            note_names::format_chord_quality('augmented', note_names::GERMAN)
        );
        $this->assertSame('groß', note_names::format_interval_quality('M', note_names::GERMAN));
        $this->assertSame('klein', note_names::format_interval_quality('m', note_names::GERMAN));
        $this->assertSame('rein', note_names::format_interval_quality('P', note_names::GERMAN));
        $this->assertSame('Terz', note_names::format_interval_size('3', note_names::GERMAN));
        $this->assertSame('third', note_names::format_interval_size('3', note_names::ENGLISH));
        $this->assertSame('große Terz', note_names::format_interval('M', '3', note_names::GERMAN));
        $this->assertSame('Major third', note_names::format_interval('M', '3', note_names::ENGLISH));
    }

    /**
     * Combined note option maps use canonical values and formatted labels.
     */
    public function test_note_options(): void {
        $options = note_names::note_options(
            ['C', 'B'],
            ['n', '#', 'b'],
            null,
            note_names::GERMAN
        );
        $this->assertArrayHasKey('Cn', $options);
        $this->assertArrayHasKey('C#', $options);
        $this->assertArrayHasKey('Bb', $options);
        $this->assertSame('H', $options['Bn']);
        $this->assertSame('Cis', $options['C#']);
        $this->assertSame('B', $options['Bb']);

        $registered = note_names::note_options(
            ['C'],
            ['n'],
            [3, 4],
            note_names::ENGLISH
        );
        $this->assertSame(['Cn3', 'Cn4'], array_keys($registered));
        $this->assertSame('C4', $registered['Cn4']);
    }
}
