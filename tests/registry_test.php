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
 * Unit tests for the subtype registry.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use advanced_testcase;
use qtype_musictheory\local\subtype_registry;

/**
 * Unit tests for the subtype registry.
 *
 * @covers \qtype_musictheory\local\subtype_registry
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registry_test extends advanced_testcase {
    /**
     * The classic subtypes must all be registered.
     */
    public function test_classic_subtypes_registered(): void {
        foreach (
            ['note-write', 'note-identify', 'keyboard-input', 'keyboard-input-random', 'keysignature-write',
                'keysignature-identify', 'interval-write', 'interval-identify', 'scale-write',
                'scale-identify', 'chordquality-write', 'chordquality-identify',
                'harmonicfunction-write', 'harmonicfunction-identify'] as $id
        ) {
            $this->assertTrue(subtype_registry::exists($id), "Missing subtype $id");
        }
    }

    /**
     * Question and renderer class names are derived correctly.
     */
    public function test_class_names(): void {
        $this->assertEquals('qtype_musictheory_note_write', subtype_registry::get_question_class('note-write'));
        $this->assertEquals('qtype_musictheory_note_write_random', subtype_registry::get_question_class('note-write-random'));
        $this->assertEquals(
            'qtype_musictheory_note_write_renderer',
            subtype_registry::get_renderer_class('note-write')
        );
        $this->assertEquals(
            'qtype_musictheory_note_write_renderer',
            subtype_registry::get_renderer_class('note-write-random')
        );
    }

    /**
     * Keyboard support is exposed for the intended writing subtypes.
     */
    public function test_keyboard_input_support(): void {
        $this->assertTrue(subtype_registry::supports_keyboard_input('note-write'));
        $this->assertTrue(subtype_registry::supports_keyboard_input('interval-write-random'));
        $this->assertTrue(subtype_registry::supports_keyboard_input('harmonicfunction-write'));
        $editorsubtypes = [
            'melody-write',
            'melody-write-random',
            'chordprogression-write',
            'chordprogression-write-random',
            'polyphony-write',
            'polyphony-write-random',
        ];
        foreach ($editorsubtypes as $id) {
            $this->assertTrue(subtype_registry::supports_keyboard_input($id), "Missing keyboard support for $id");
        }
        $this->assertFalse(subtype_registry::supports_keyboard_input('note-identify'));
        $this->assertFalse(subtype_registry::supports_keyboard_input('keyboard-input'));
    }

    /**
     * The base id strips a -random suffix.
     */
    public function test_base_id(): void {
        $this->assertEquals('scale-identify', subtype_registry::get_base_id('scale-identify-random'));
        $this->assertEquals('note-write', subtype_registry::get_base_id('note-write'));
    }

    /**
     * Existing subtypes use the notation prompt; the planned aural ones use audio.
     */
    public function test_prompt_types(): void {
        $this->assertEquals(subtype_registry::PROMPT_NOTATION, subtype_registry::get_prompt_type('note-write'));
        $this->assertEquals(subtype_registry::PROMPT_AUDIO, subtype_registry::get_prompt_type('note-aural-identify'));
        $this->assertEquals(subtype_registry::PROMPT_AUDIO, subtype_registry::get_prompt_type('chordprogression-write'));
    }

    /**
     * Unknown subtypes throw.
     */
    public function test_unknown_subtype_throws(): void {
        $this->expectException(\coding_exception::class);
        subtype_registry::get('does-not-exist');
    }

    /**
     * A null/empty subtype is reported as non-existent instead of throwing.
     */
    public function test_exists_accepts_null(): void {
        $this->assertFalse(subtype_registry::exists(null));
        $this->assertFalse(subtype_registry::exists(''));
    }

    /**
     * Every registered subtype resolves to an existing question and renderer
     * class.
     */
    public function test_registered_classes_exist(): void {
        global $CFG;
        require_once($CFG->dirroot . '/question/engine/lib.php');
        require_once($CFG->dirroot . '/question/type/questionbase.php');
        require_once($CFG->dirroot . '/question/type/rendererbase.php');
        require_once($CFG->dirroot . '/question/type/musictheory/question.php');

        foreach (subtype_registry::all() as $id => $descriptor) {
            $renderer = subtype_registry::get_renderer_class($id);
            $question = subtype_registry::get_question_class($id);
            $this->assertTrue(class_exists($renderer), "Missing renderer $renderer for subtype $id");
            $this->assertTrue(class_exists($question), "Missing question class $question for subtype $id");
            $this->assertArrayHasKey('prompt', $descriptor, "Missing prompt for subtype $id");
            $this->assertArrayHasKey('editmethod', $descriptor, "Missing editmethod for subtype $id");
        }
    }
}
