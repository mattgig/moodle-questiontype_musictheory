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
 * Unit tests for answer-safe client options XML.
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
require_once($CFG->dirroot . '/question/type/musictheory/renderer.php');
require_once($CFG->dirroot . '/question/type/musictheory/note/renderer.php');
require_once($CFG->dirroot . '/question/type/musictheory/chordquality/renderer.php');

/**
 * Unit tests for answer-safe client options XML.
 *
 * @covers \qtype_musictheory_renderer
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class renderer_security_test extends advanced_testcase {
    /**
     * Invokes the protected XML strip helper.
     *
     * @param string $xml
     * @param string[] $tags
     * @return string
     */
    private function strip(string $xml, array $tags): string {
        $method = new \ReflectionMethod(\qtype_musictheory_renderer::class, 'strip_xml_elements');
        $method->setAccessible(true);
        return $method->invoke(null, $xml, $tags);
    }

    /**
     * Aural note writing must not expose the target note.
     */
    public function test_note_answer_is_removed(): void {
        $xml = '<options><note-write><considerregister>true</considerregister>' .
                '<includealterations>true</includealterations>' .
                '<note><letter>C</letter><accidental>#</accidental><register>4</register></note>' .
                '<clef>treble</clef></note-write></options>';
        $clean = $this->strip($xml, ['note']);
        $this->assertStringNotContainsString('<letter>C</letter>', $clean);
        $this->assertStringNotContainsString('<note>', $clean);
        $this->assertStringContainsString('<clef>treble</clef>', $clean);
        $this->assertStringContainsString('<considerregister>true</considerregister>', $clean);
    }

    /**
     * Aural chord writing must not expose the chord root or quality.
     */
    public function test_chord_answer_is_removed(): void {
        $xml = '<options><chordquality-write><clef>bass</clef>' .
                '<chordroot><letter>E</letter><accidental>b</accidental></chordroot>' .
                '<chordquality>minor</chordquality></chordquality-write></options>';
        $clean = $this->strip($xml, ['chordroot', 'chordquality']);
        $this->assertStringNotContainsString('<chordroot>', $clean);
        $this->assertStringNotContainsString('minor', $clean);
        $this->assertStringContainsString('<clef>bass</clef>', $clean);
    }

    /**
     * The aural write renderers apply the strip to the client payload.
     */
    public function test_aural_write_renderers_strip_answers(): void {
        $notequestion = (object) [
            'musictheory_optionsxml' => '<options><note-write>' .
                '<includealterations>true</includealterations>' .
                '<note><letter>C</letter><accidental>n</accidental><register>4</register></note>' .
                '<clef>treble</clef></note-write></options>',
        ];
        $renderer = (new \ReflectionClass('qtype_musictheory_note_aural_write_renderer'))
                ->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($renderer, 'client_options_xml');
        $method->setAccessible(true);
        $clean = (string) $method->invoke($renderer, $notequestion);
        $this->assertStringNotContainsString('<note>', $clean);
        $this->assertStringContainsString('<clef>treble</clef>', $clean);

        $chordquestion = (object) [
            'musictheory_optionsxml' => '<options><chordquality-write><clef>bass</clef>' .
                '<chordroot><letter>E</letter><accidental>b</accidental></chordroot>' .
                '<chordquality>minor</chordquality></chordquality-write></options>',
        ];
        $renderer = (new \ReflectionClass('qtype_musictheory_chord_aural_write_renderer'))
                ->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($renderer, 'client_options_xml');
        $method->setAccessible(true);
        $clean = (string) $method->invoke($renderer, $chordquestion);
        $this->assertStringNotContainsString('<chordroot>', $clean);
        $this->assertStringNotContainsString('minor', $clean);
        $this->assertStringContainsString('<clef>bass</clef>', $clean);
    }

    /**
     * Invalid XML must produce an empty payload rather than leak the source.
     */
    public function test_invalid_xml_is_empty(): void {
        $this->assertSame('', $this->strip('<options><broken', ['note']));
    }
}
