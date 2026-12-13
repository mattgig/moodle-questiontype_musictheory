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
 * Unit tests for the shared composition generator.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use ChordProgression;
use Melody;
use Rhythm;
use advanced_testcase;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

use qtype_musictheory\local\composition;

/**
 * Unit tests for the shared composition generator.
 *
 * @covers \qtype_musictheory\local\composition
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class composition_test extends advanced_testcase {
    /**
     * Preset resolution returns the expected generator keys.
     */
    public function test_resolve_options(): void {
        $beginner = composition::resolve_options('rhythm', 'beginner');
        $advanced = composition::resolve_options('rhythm', 'advanced');
        $this->assertLessThan(count($advanced['durations']), count($beginner['durations']));

        $custom = composition::resolve_options('melody', 'custom', [
            'keymode' => 'GnM',
            'density' => 'dense',
            'rests' => 'many',
        ]);
        $this->assertEquals('GnM', $custom['keymode']);
        $this->assertGreaterThan(0, $custom['restprobability']);
    }

    /**
     * Generated rhythms fill every supported meter exactly.
     */
    public function test_generate_rhythm_meters(): void {
        composition::set_seed(1234);
        foreach (['4/4' => 4.0, '3/4' => 3.0, '2/4' => 2.0, '6/8' => 3.0] as $timesig => $beats) {
            foreach (['beginner', 'intermediate', 'advanced'] as $preset) {
                $options = composition::resolve_options('rhythm', $preset);
                for ($i = 0; $i < 5; $i++) {
                    $body = composition::generate_rhythm($timesig, 1, $options);
                    $rhythm = Rhythm::parse($timesig, $body);
                    $this->assertNotNull($rhythm, "Invalid rhythm for $timesig: $body");
                    $this->assertEqualsWithDelta($beats, $rhythm->get_total_beats(), 0.0001);
                }
            }
        }
    }

    /**
     * Generated rhythms respect the allowed duration constraint.
     */
    public function test_generate_rhythm_allowed_durations(): void {
        composition::set_seed(99);
        $options = composition::resolve_options('rhythm', 'advanced', [
            'alloweddurations' => ['q', 'e'],
        ]);
        for ($i = 0; $i < 10; $i++) {
            $body = composition::generate_rhythm('4/4', 2, $options);
            $rhythm = Rhythm::parse('4/4', $body);
            $this->assertNotNull($rhythm, 'Generated rhythm did not parse: ' . $body);
            foreach ($rhythm->get_tokens() as $token) {
                $duration = (substr($token, 0, 1) === 'r') ? substr($token, 1) : $token;
                $this->assertContains($duration, ['q', 'e'], $token . ' in ' . $body);
            }
        }
    }

    /**
     * Generated melodies parse for major and minor keys.
     */
    public function test_generate_melody_keys(): void {
        composition::set_seed(2026);
        foreach (['CnM', 'GnM', 'F#m', 'Bbm'] as $keymode) {
            $options = composition::resolve_options('melody', 'intermediate', ['keymode' => $keymode]);
            $body = composition::generate_melody('4/4', 2, 'treble', $options);
            $this->assertNotNull(Melody::parse('4/4', $body), "Invalid melody for $keymode: $body");
        }
    }

    /**
     * Generated chord progressions parse.
     */
    public function test_generate_chord_progression(): void {
        composition::set_seed(7);
        foreach (['beginner', 'intermediate', 'advanced'] as $preset) {
            foreach (['CnM', 'EnM', 'F#m'] as $keymode) {
                $options = composition::resolve_options('chordprogression', $preset, [
                    'keymode' => $keymode,
                ]);
                $body = composition::generate_chord_progression('4/4', 4, 'treble', $options);
                $this->assertNotNull(
                    ChordProgression::parse('4/4', $body),
                    "Invalid progression for $preset $keymode: $body"
                );
            }
        }
    }

    /**
     * Extreme time signatures must not make the generator backtrack forever.
     */
    public function test_generate_rhythm_extreme_timesig(): void {
        composition::set_seed(123);
        $body = composition::generate_rhythm('32/1', 1, [
            'durations' => ['q'],
            'restprobability' => 0,
        ]);
        $rhythm = Rhythm::parse('32/1', $body);
        $this->assertNotNull($rhythm);
    }

    /**
     * Generated polyphony has the requested number of valid voices.
     */
    public function test_generate_polyphony(): void {
        composition::set_seed(42);
        foreach ([2, 3, 4] as $voices) {
            $options = composition::resolve_options('polyphony', 'advanced', [
                'keymode' => 'DnM',
                'voices' => $voices,
            ]);
            $body = composition::generate_polyphony('4/4', 2, 'treble', $options);
            $lines = explode("\n", $body);
            $this->assertCount($voices, $lines);
            foreach ($lines as $line) {
                $this->assertNotNull(Melody::parse('4/4', $line), 'Invalid voice: ' . $line);
            }
        }
    }
}
