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
 * Unit tests for custom examples on random music theory questions.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory\local\random_examples;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');
require_once($CFG->dirroot . '/question/type/musictheory/questiontype.php');

/**
 * Unit tests for custom examples on random music theory questions.
 *
 * @covers \qtype_musictheory\local\random_examples
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class random_examples_test extends advanced_testcase {
    /**
     * Structured examples validate and apply the expected properties.
     */
    public function test_structured_examples_apply(): void {
        $cases = [
            [
                'note-write-random',
                'clef=treble note=F#3',
                ['musictheory_includealterations' => 1],
                'musictheory_givennoteletter',
                'F',
            ],
            [
                'keyboard-input-random',
                'note=C#4',
                ['musictheory_includealterations' => 1],
                'musictheory_givennoteaccidental',
                '#',
            ],
            [
                'keysignature-write-random',
                'clef=treble key=GnM',
                [],
                'musictheory_keymode',
                'GnM',
            ],
            [
                'interval-write-random',
                'clef=treble direction=above quality=P size=5 note=C4',
                [],
                'musictheory_quality',
                'P',
            ],
            [
                'scale-write-random',
                'clef=treble tonic=C4 scaletype=major',
                [],
                'musictheory_scaletype',
                'major',
            ],
            [
                'chordquality-write-random',
                'clef=treble root=Eb quality=minor',
                [],
                'musictheory_chordquality',
                'minor',
            ],
            [
                'harmonicfunction-write-random',
                'clef=treble key=CnM hf=V7/ii',
                [],
                'musictheory_hfsecondary',
                '/ii',
            ],
            [
                'harmonicfunction-identify-random',
                'clef=treble key=CnM hf=I',
                ['musictheory_harmonicfunctiontype_random' => ['diatonictriad']],
                'musictheory_hfinvext',
                'r',
            ],
        ];
        foreach ($cases as [$subtype, $line, $settings, $property, $expected]) {
            $question = (object) ([
                'musictheory_musicqtype' => $subtype,
                'musictheory_randomexamples' => $line,
            ] + $settings);
            $this->assertTrue(random_examples::apply($question, $subtype), $subtype . ': ' . $line);
            $this->assertEquals($expected, (string) $question->$property, $subtype . ': ' . $property);
        }
    }

    /**
     * Invalid structured examples are rejected with a localised message.
     */
    public function test_structured_examples_reject_invalid_values(): void {
        $cases = [
            ['note-write-random', 'clef=treble note=C#4', ['musictheory_includealterations' => 0]],
            ['keyboard-input-random', 'note=C0', []],
            ['keysignature-write-random', 'clef=treble key=G#M', []],
            ['interval-write-random', 'clef=treble direction=above quality=M size=5 note=C4', []],
            ['scale-identify-random', 'clef=treble tonic=C4 scaletype=major', [
                'musictheory_possiblescalesinresponse' => ['natural', 'harmonic', 'melodic'],
            ]],
            ['chordquality-write-random', 'clef=treble root=H quality=minor', []],
            ['harmonicfunction-write-random', 'clef=treble key=CnM hf=Z7', []],
            ['harmonicfunction-write-random', 'clef=treble key=CnM hf=V7 hfprimary=V', []],
            ['harmonicfunction-identify-random', 'clef=treble key=CnM hf=V7', [
                'musictheory_harmonicfunctiontype_random' => ['diatonictriad'],
            ]],
        ];
        foreach ($cases as [$subtype, $line, $settings]) {
            $source = (object) (['musictheory_musicqtype' => $subtype] + $settings);
            $this->assertNotNull(
                random_examples::validate_line($subtype, $line, $source),
                $subtype . ' should reject ' . $line
            );
        }
    }

    /**
     * Composition examples accept canonical tokens and the ABC subset.
     */
    public function test_composition_examples_accept_abc_and_tokens(): void {
        $rhythm = (object) [
            'musictheory_rhythmtimesig' => '4/4',
            'musictheory_rhythmmeasures' => 1,
            'musictheory_alloweddurations' => '',
        ];
        $this->assertNull(random_examples::validate_line('rhythm-write-random', 'q,q,q,q', $rhythm));
        $this->assertNull(random_examples::validate_line('rhythm-write-random', 'L:1/4 C D E z', $rhythm));

        $melody = (object) [
            'musictheory_melodytimesig' => '4/4',
            'musictheory_melodymeasures' => 1,
            'musictheory_alloweddurations' => '',
        ];
        $this->assertNull(
            random_examples::validate_line('melody-write-random', 'C4:q,D4:q,E4:q,F4:q', $melody)
        );
        $this->assertNull(random_examples::validate_line('melody-write-random', 'L:1/4 C D E z', $melody));

        $progression = (object) [
            'musictheory_chordprogressiontimesig' => '4/4',
            'musictheory_chordprogressionmeasures' => 1,
        ];
        $this->assertNull(
            random_examples::validate_line(
                'chordprogression-write-random',
                'C4+E4+G4:q,F4+A4+C5:q,G4+B4+D5:q,C4+E4+G4:q',
                $progression
            )
        );
        $this->assertNull(
            random_examples::validate_line(
                'chordprogression-write-random',
                '[CEG] [DFA] [EGB] [CEG]',
                $progression
            )
        );
    }

    /**
     * Polyphonic examples use "|" between voices and validate each voice length.
     */
    public function test_polyphony_examples(): void {
        $source = (object) [
            'musictheory_polyphonytimesig' => '4/4',
            'musictheory_polyphonymeasures' => 1,
        ];
        $line = 'C4:q,D4:q,E4:q,F4:q|C4:h,E4:h';
        $question = (object) [
            'musictheory_musicqtype' => 'polyphony-write-random',
            'musictheory_randomexamples' => $line,
            'musictheory_polyphonytimesig' => '4/4',
            'musictheory_polyphonymeasures' => 1,
        ];
        $this->assertTrue(random_examples::apply($question, 'polyphony-write-random'));
        $this->assertEquals("Cn4:q,Dn4:q,En4:q,Fn4:q\nCn4:h,En4:h", $question->musictheory_polyphony);
        $this->assertNotNull(random_examples::validate_line('polyphony-write-random', 'C4:q,D4:q,E4:q,F4:q', $source));
        $this->assertNotNull(
            random_examples::validate_line('polyphony-write-random', 'C4:q,D4:q,E4:q,F4:q|C4:q', $source)
        );
    }

    /**
     * Invalid lines are reported with their source line number.
     */
    public function test_comments_blank_lines_and_error_line_numbers(): void {
        $source = (object) [
            'musictheory_rhythmtimesig' => '4/4',
            'musictheory_rhythmmeasures' => 1,
            'musictheory_alloweddurations' => '',
        ];
        $text = "# valid comment, not an example\n\nq,q,q,q\nq,h,h\n";
        $error = random_examples::validate_text('rhythm-write-random', $text, $source);
        $this->assertNotNull($error);
        $this->assertStringContainsString('4', $error);
    }

    /**
     * Runtime application skips comments and invalid lines and falls back safely.
     */
    public function test_apply_skips_invalid_and_falls_back(): void {
        $question = (object) [
            'musictheory_musicqtype' => 'rhythm-write-random',
            'musictheory_randomexamples' => "# comment\nq,q,q,q\nbad\nq,h,q",
            'musictheory_rhythmtimesig' => '4/4',
            'musictheory_rhythmmeasures' => 1,
            'musictheory_alloweddurations' => '',
        ];
        $this->assertTrue(random_examples::apply($question, 'rhythm-write-random'));
        $this->assertContains($question->musictheory_rhythm, ['q,q,q,q', 'q,h,q']);

        $question->musictheory_randomexamples = 'not a rhythm';
        $this->assertFalse(random_examples::apply($question, 'rhythm-write-random'));
        $question->musictheory_randomexamples = '';
        $this->assertFalse(random_examples::apply($question, 'rhythm-write-random'));
    }

    /**
     * Stored lines preserve comments for editing while example selection skips them.
     */
    public function test_stored_and_selectable_lines(): void {
        $raw = "# note\nq,h\n\nq,q";
        $this->assertSame(['# note', 'q,h', 'q,q'], random_examples::stored_lines($raw));
        $this->assertSame(['q,h', 'q,q'], random_examples::example_lines($raw));
    }

    /**
     * Every random subtype maps to existing subtype-specific help strings.
     */
    public function test_help_identifiers_have_strings(): void {
        $subtypes = [
            'note-write-random',
            'note-identify-random',
            'keyboard-input-random',
            'keysignature-write-random',
            'keysignature-identify-random',
            'interval-write-random',
            'interval-identify-random',
            'scale-write-random',
            'scale-identify-random',
            'chordquality-write-random',
            'chordquality-identify-random',
            'harmonicfunction-write-random',
            'harmonicfunction-identify-random',
            'rhythm-write-random',
            'melody-write-random',
            'chordprogression-write-random',
            'polyphony-write-random',
        ];
        $manager = get_string_manager();
        foreach ($subtypes as $subtype) {
            $identifier = random_examples::help_identifier($subtype);
            $this->assertNotEquals('randomexamples_generic', $identifier, $subtype);
            $this->assertTrue($manager->string_exists($identifier, 'qtype_musictheory'), $identifier);
            $this->assertTrue($manager->string_exists($identifier . '_help', 'qtype_musictheory'), $identifier);
        }
        $this->assertTrue($manager->string_exists('randomexamples_insert', 'qtype_musictheory'));
    }

    /**
     * Insert example helper produces a valid line for every random subtype.
     */
    public function test_example_for_all_random_subtypes(): void {
        $cases = [
            'note-write-random' => [
                'musictheory_clef_random' => ['treble'],
                'musictheory_includealterations' => 1,
            ],
            'note-identify-random' => [
                'musictheory_clef_random' => ['bass'],
                'musictheory_includealterations' => 0,
            ],
            'keyboard-input-random' => ['musictheory_includealterations' => 0],
            'keysignature-write-random' => [
                'musictheory_clef_random' => ['treble'],
                'musictheory_mode_random' => ['M'],
            ],
            'keysignature-identify-random' => [
                'musictheory_clef_random' => ['bass'],
                'musictheory_mode_random' => ['m'],
            ],
            'interval-write-random' => [
                'musictheory_clef_random' => ['treble'],
                'musictheory_direction_random' => ['below'],
                'musictheory_quality_random' => ['P'],
                'musictheory_size_random' => ['5'],
            ],
            'interval-identify-random' => [
                'musictheory_clef_random' => ['bass'],
                'musictheory_quality_random' => ['M', 'm'],
                'musictheory_size_random' => ['3', '2'],
            ],
            'scale-write-random' => [
                'musictheory_clef_random' => ['treble'],
                'musictheory_scaletype_random' => ['natural'],
            ],
            'scale-identify-random' => [
                'musictheory_clef_random' => ['treble'],
                'musictheory_scaletype_random' => ['harmonic'],
                'musictheory_possiblescalesinresponse' => ['major', 'natural', 'harmonic'],
            ],
            'chordquality-write-random' => [
                'musictheory_clef_random' => ['bass'],
                'musictheory_chordquality_random' => ['diminished'],
            ],
            'chordquality-identify-random' => [
                'musictheory_clef_random' => ['treble'],
                'musictheory_chordquality_random' => ['augmented'],
            ],
            'harmonicfunction-write-random' => [
                'musictheory_clef_random' => ['treble'],
                'musictheory_mode_random' => ['M'],
                'musictheory_harmonicfunctiontype_random' => ['dom7th'],
            ],
            'harmonicfunction-identify-random' => [
                'musictheory_clef_random' => ['treble'],
                'musictheory_mode_random' => ['M'],
                'musictheory_harmonicfunctiontype_random' => ['diatonictriad'],
            ],
            'rhythm-write-random' => [
                'musictheory_rhythmtimesig' => '3/4',
                'musictheory_rhythmmeasures' => 2,
                'musictheory_alloweddurations' => ['q', 'e'],
                'musictheory_compositionpreset' => 'beginner',
            ],
            'melody-write-random' => [
                'musictheory_clef' => 'treble',
                'musictheory_melodytimesig' => '4/4',
                'musictheory_melodymeasures' => 1,
                'musictheory_alloweddurations' => ['q', 'e'],
                'musictheory_compositionpreset' => 'beginner',
            ],
            'chordprogression-write-random' => [
                'musictheory_clef' => 'treble',
                'musictheory_chordprogressiontimesig' => '4/4',
                'musictheory_chordprogressionmeasures' => 2,
                'musictheory_compositionpreset' => 'beginner',
            ],
            'polyphony-write-random' => [
                'musictheory_clef' => 'treble',
                'musictheory_polyphonytimesig' => '4/4',
                'musictheory_polyphonymeasures' => 1,
                'musictheory_compositionpreset' => 'beginner',
                'musictheory_compositionvoices' => 2,
            ],
        ];
        foreach ($cases as $subtype => $settings) {
            $line = random_examples::example_for($subtype, $settings);
            $this->assertNotNull($line, $subtype);
            $this->assertNull(
                random_examples::validate_line($subtype, $line, $settings),
                $subtype . ': ' . $line
            );
        }
    }
}
