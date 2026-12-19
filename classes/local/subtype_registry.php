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
 * Registry of music theory question subtypes.
 *
 * This is the single source of truth for the set of supported subtypes and
 * the metadata that the question type, question definition and editing form
 * need in order to dispatch to the right classes. Adding a new subtype should
 * only require adding one entry here (plus its question/renderer/options
 * implementation).
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\local;


/**
 * Registry of music theory question subtypes.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subtype_registry {
    /** The prompt is shown as music notation on the staff. */
    public const PROMPT_NOTATION = 'notation';

    /** The prompt is played as audio (ear training). */
    public const PROMPT_AUDIO = 'audio';

    /**
     * Subtype descriptors, keyed by subtype id.
     *
     * Each descriptor supports:
     * - renderer: the renderer class name (must exist in the plugin).
     * - prompt: one of the PROMPT_* constants.
     * - editmethod: the method on qtype_musictheory_edit_form that adds the
     *   subtype specific form elements.
     *
     * The question definition class is derived from the subtype id as
     * 'qtype_musictheory_' . str_replace('-', '_', $id).
     *
     * @var array
     */
    private const SUBTYPES = [
        'note-write' => [
            'renderer' => 'qtype_musictheory_note_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_note_write_options',
        ],
        'note-write-random' => [
            'renderer' => 'qtype_musictheory_note_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_note_write_random_options',
        ],
        'note-identify' => [
            'renderer' => 'qtype_musictheory_note_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_note_identification_options',
        ],
        'note-identify-random' => [
            'renderer' => 'qtype_musictheory_note_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_note_write_random_options',
        ],
        'note-aural-identify' => [
            'renderer' => 'qtype_musictheory_note_aural_identify_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_note_aural_identify_options',
        ],
        'note-aural-write' => [
            'renderer' => 'qtype_musictheory_note_aural_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_note_aural_write_options',
        ],
        'keyboard-input' => [
            'renderer' => 'qtype_musictheory_keyboard_input_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_keyboard_input_options',
        ],
        'keyboard-input-random' => [
            'renderer' => 'qtype_musictheory_keyboard_input_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_keyboard_input_random_options',
        ],
        'keysignature-write' => [
            'renderer' => 'qtype_musictheory_keysignature_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_keysignature_write_options',
        ],
        'keysignature-write-random' => [
            'renderer' => 'qtype_musictheory_keysignature_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_keysignature_write_identify_random_options',
        ],
        'keysignature-identify' => [
            'renderer' => 'qtype_musictheory_keysignature_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_keysignature_identify_options',
        ],
        'keysignature-identify-random' => [
            'renderer' => 'qtype_musictheory_keysignature_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_keysignature_write_identify_random_options',
        ],
        'interval-write' => [
            'renderer' => 'qtype_musictheory_interval_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_interval_write_options',
        ],
        'interval-write-random' => [
            'renderer' => 'qtype_musictheory_interval_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_interval_write_random_options',
        ],
        'interval-identify' => [
            'renderer' => 'qtype_musictheory_interval_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_interval_identify_options',
        ],
        'interval-identify-random' => [
            'renderer' => 'qtype_musictheory_interval_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_interval_identify_random_options',
        ],
        'scale-write' => [
            'renderer' => 'qtype_musictheory_scale_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_scale_write_options',
        ],
        'scale-write-random' => [
            'renderer' => 'qtype_musictheory_scale_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_scale_write_random_options',
        ],
        'scale-identify' => [
            'renderer' => 'qtype_musictheory_scale_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_scale_id_options',
        ],
        'scale-identify-random' => [
            'renderer' => 'qtype_musictheory_scale_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_scale_id_random_options',
        ],
        'chordquality-write' => [
            'renderer' => 'qtype_musictheory_chordquality_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_chordquality_write_options',
        ],
        'chordquality-write-random' => [
            'renderer' => 'qtype_musictheory_chordquality_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_chordquality_write_identify_random_options',
        ],
        'chordquality-identify' => [
            'renderer' => 'qtype_musictheory_chordquality_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_chordquality_identify_options',
        ],
        'chordquality-identify-random' => [
            'renderer' => 'qtype_musictheory_chordquality_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_chordquality_write_identify_random_options',
        ],
        'chord-aural-identify' => [
            'renderer' => 'qtype_musictheory_chord_aural_identify_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_chord_aural_identify_options',
        ],
        'chord-aural-write' => [
            'renderer' => 'qtype_musictheory_chord_aural_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_chord_aural_write_options',
        ],
        'harmonicfunction-write' => [
            'renderer' => 'qtype_musictheory_harmonicfunction_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_harmonicfunction_write_options',
        ],
        'harmonicfunction-write-random' => [
            'renderer' => 'qtype_musictheory_harmonicfunction_write_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_harmonicfunction_write_identify_random_options',
        ],
        'harmonicfunction-identify' => [
            'renderer' => 'qtype_musictheory_harmonicfunction_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_harmonicfunction_identify_options',
        ],
        'harmonicfunction-identify-random' => [
            'renderer' => 'qtype_musictheory_harmonicfunction_identify_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_harmonicfunction_write_identify_random_options',
        ],
        'rhythm-write' => [
            'renderer' => 'qtype_musictheory_rhythm_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_rhythm_write_options',
        ],
        'rhythm-write-random' => [
            'renderer' => 'qtype_musictheory_rhythm_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_rhythm_write_random_options',
        ],
        'melody-write' => [
            'renderer' => 'qtype_musictheory_melody_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_melody_write_options',
        ],
        'melody-write-random' => [
            'renderer' => 'qtype_musictheory_melody_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_melody_write_random_options',
        ],
        'chordprogression-write' => [
            'renderer' => 'qtype_musictheory_chordprogression_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_chordprogression_write_options',
        ],
        'chordprogression-write-random' => [
            'renderer' => 'qtype_musictheory_chordprogression_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_chordprogression_write_random_options',
        ],
        'polyphony-write' => [
            'renderer' => 'qtype_musictheory_polyphony_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_polyphony_write_options',
        ],
        'polyphony-write-random' => [
            'renderer' => 'qtype_musictheory_polyphony_write_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_polyphony_write_random_options',
        ],
        'score-analysis' => [
            'renderer' => 'qtype_musictheory_score_analysis_renderer',
            'prompt' => self::PROMPT_NOTATION,
            'editmethod' => 'add_score_analysis_options',
        ],
        'score-match' => [
            'renderer' => 'qtype_musictheory_score_match_renderer',
            'prompt' => self::PROMPT_AUDIO,
            'editmethod' => 'add_score_match_options',
        ],
    ];

    /**
     * Returns all subtype descriptors.
     *
     * @return array
     */
    public static function all(): array {
        return self::SUBTYPES;
    }

    /**
     * Returns all registered subtype ids.
     *
     * @return string[]
     */
    public static function ids(): array {
        return array_keys(self::SUBTYPES);
    }

    /**
     * Whether the given subtype id is registered.
     *
     * @param string|null $id
     * @return bool
     */
    public static function exists(?string $id): bool {
        return $id !== null && $id !== '' && isset(self::SUBTYPES[$id]);
    }

    /**
     * Returns the descriptor for a subtype id.
     *
     * @param string|null $id
     * @return array
     */
    public static function get(?string $id): array {
        if (!self::exists($id)) {
            throw new \coding_exception('Unknown music theory subtype: ' . (string) $id);
        }
        return self::SUBTYPES[$id];
    }

    /**
     * Returns the question definition class name for a subtype id.
     *
     * @param string $id
     * @return string
     */
    public static function get_question_class(string $id): string {
        return 'qtype_musictheory_' . str_replace('-', '_', $id);
    }

    /**
     * Returns the renderer class name for a subtype id.
     *
     * @param string $id
     * @return string
     */
    public static function get_renderer_class(string $id): string {
        return self::get($id)['renderer'];
    }

    /**
     * Returns the prompt type for a subtype id.
     *
     * @param string $id
     * @return string
     */
    public static function get_prompt_type(string $id): string {
        return self::get($id)['prompt'];
    }

    /**
     * Returns the edit form method name for a subtype id.
     *
     * @param string $id
     * @return string
     */
    public static function get_edit_method(string $id): string {
        return self::get($id)['editmethod'];
    }

    /**
     * Returns the non-random base id for a subtype id (strips a '-random' suffix).
     *
     * @param string $id
     * @return string
     */
    public static function get_base_id(string $id): string {
        return preg_replace('/-random$/', '', $id);
    }

    /**
     * Whether the subtype supports optional piano keyboard answer input.
     *
     * @param string $id
     * @return bool
     */
    public static function supports_keyboard_input(string $id): bool {
        return in_array($id, [
            'note-write',
            'note-write-random',
            'note-aural-write',
            'melody-write',
            'melody-write-random',
            'chordprogression-write',
            'chordprogression-write-random',
            'polyphony-write',
            'polyphony-write-random',
            'interval-write',
            'interval-write-random',
            'scale-write',
            'scale-write-random',
            'chordquality-write',
            'chordquality-write-random',
            'chord-aural-write',
            'harmonicfunction-write',
            'harmonicfunction-write-random',
        ], true);
    }

    /**
     * Returns the subtype id whose options XML structure should be used for a
     * subtype. Aural subtypes reuse the options XML of their notation base so
     * that the existing serializers, parsers and the JavaScript converter keep
     * working unchanged.
     *
     * @param string $id
     * @return string
     */
    public static function get_xml_type(string $id): string {
        $map = [
            'note-aural-write' => 'note-write',
            'note-aural-identify' => 'note-identify',
            'chord-aural-write' => 'chordquality-write',
            'chord-aural-identify' => 'chordquality-identify',
        ];
        return $map[$id] ?? $id;
    }
}
