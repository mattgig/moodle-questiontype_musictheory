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
require_once($CFG->dirroot . '/question/type/musictheory/interval/renderer.php');
require_once($CFG->dirroot . '/question/type/musictheory/keysignature/renderer.php');
require_once($CFG->dirroot . '/question/type/musictheory/scale/renderer.php');
require_once($CFG->dirroot . '/question/type/musictheory/harmonicfunction/renderer.php');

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
     * Invokes a renderer's client options XML method.
     *
     * @param string $rendererclass
     * @param object $question
     * @return string
     */
    private function client_xml(string $rendererclass, object $question): string {
        $renderer = (new \ReflectionClass($rendererclass))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($renderer, 'client_options_xml');
        $method->setAccessible(true);
        return (string) $method->invoke($renderer, $question);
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
     * Identify renderers must not send their graded answer to the browser.
     */
    public function test_identify_renderers_strip_answers(): void {
        $interval = (object) [
            'musictheory_optionsxml' => '<options><interval-identify><clef>treble</clef>' .
                '<givennote><letter>C</letter><accidental>n</accidental><register>4</register></givennote>' .
                '<direction>above</direction><size>6</size><quality>m</quality>' .
                '</interval-identify></options>',
        ];
        $clean = $this->client_xml('qtype_musictheory_interval_identify_renderer', $interval);
        $this->assertStringNotContainsString('<direction>', $clean);
        $this->assertStringNotContainsString('<size>', $clean);
        $this->assertStringNotContainsString('<quality>', $clean);
        $this->assertStringContainsString('<letter>C</letter>', $clean);

        $chord = (object) [
            'musictheory_optionsxml' => '<options><chordquality-identify><clef>bass</clef>' .
                '<chordroot><letter>E</letter><accidental>b</accidental></chordroot>' .
                '<chordquality>minor</chordquality></chordquality-identify></options>',
        ];
        $clean = $this->client_xml('qtype_musictheory_chordquality_identify_renderer', $chord);
        $this->assertStringNotContainsString('<chordroot>', $clean);
        $this->assertStringNotContainsString('<chordquality>', $clean);
        $this->assertStringContainsString('<clef>bass</clef>', $clean);

        $key = (object) [
            'musictheory_optionsxml' => '<options><keysignature-identify><clef>treble</clef>' .
                '<key>GnM</key></keysignature-identify></options>',
        ];
        $clean = $this->client_xml('qtype_musictheory_keysignature_identify_renderer', $key);
        $this->assertStringNotContainsString('<key>', $clean);
        $this->assertStringContainsString('<clef>treble</clef>', $clean);

        $harmonic = (object) [
            'musictheory_optionsxml' => '<options><harmonicfunction-identify><clef>treble</clef>' .
                '<key>CnM</key><displaykeysignature>true</displaykeysignature>' .
                '<harmonicfunction-responsetypes><harmonicfunctiontype>diatonictriad</harmonicfunctiontype>' .
                '</harmonicfunction-responsetypes>' .
                '<harmonicfunction><hfprimary>V</hfprimary><hfinvext>r</hfinvext>' .
                '<hfsecondary>none</hfsecondary></harmonicfunction></harmonicfunction-identify></options>',
        ];
        $clean = $this->client_xml('qtype_musictheory_harmonicfunction_identify_renderer', $harmonic);
        $this->assertStringNotContainsString('<harmonicfunction>', $clean);
        $this->assertStringNotContainsString('<hfprimary>', $clean);
        $this->assertStringContainsString('<key>CnM</key>', $clean);
        $this->assertStringContainsString('<clef>treble</clef>', $clean);

        $scale = (object) [
            'musictheory_optionsxml' => '<options><scale-identify><clef>treble</clef>' .
                '<tonic><letter>D</letter><accidental>n</accidental><register>4</register></tonic>' .
                '<displaykeysignature>true</displaykeysignature><scaletype>major</scaletype>' .
                '<possiblescalesinresponse><possiblescaletype>major</possiblescaletype>' .
                '</possiblescalesinresponse></scale-identify></options>',
        ];
        $clean = $this->client_xml('qtype_musictheory_scale_identify_renderer', $scale);
        $this->assertStringNotContainsString('<tonic>', $clean);
        $this->assertStringNotContainsString('<scaletype>', $clean);
        $this->assertStringNotContainsString('<possiblescalesinresponse>', $clean);
        $this->assertStringContainsString('<clef>treble</clef>', $clean);
        $this->assertStringContainsString('<displaykeysignature>true</displaykeysignature>', $clean);
    }

    /**
     * Invalid XML must produce an empty payload rather than leak the source.
     */
    public function test_invalid_xml_is_empty(): void {
        $this->assertSame('', $this->strip('<options><broken', ['note']));
    }
}
