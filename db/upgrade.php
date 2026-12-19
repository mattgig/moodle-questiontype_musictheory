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
 * Upgrade steps for the music theory question type.
 *
 * @package    qtype_musictheory
 * @copyright  2015 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade code for the music theory question type.
 * @param int $oldversion the version we are upgrading from.
 */
function xmldb_qtype_musictheory_upgrade($oldversion) {
    global $CFG, $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026102400) {
        $table = new xmldb_table('qtype_musictheory');

        // All playback/dictation settings added on top of the original schema.
        // Each field is added only when missing and without relying on the
        // physical column order, so the upgrade is safe to re-run and works
        // from any previous version.
        $fields = [
            new xmldb_field('musictheory_reference', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, ''),
            new xmldb_field('musictheory_replaylimit', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('musictheory_tempo', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '90'),
            new xmldb_field('musictheory_instrument', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'piano'),
            new xmldb_field('musictheory_playanswer', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1'),
            new xmldb_field('musictheory_studentinstrument', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0'),
        ];

        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_plugin_savepoint(true, 2026102400, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026102700) {
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field('musictheory_metronome', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026102700, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026102800) {
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field(
            'musictheory_intervalplayback',
            XMLDB_TYPE_CHAR,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            'melodic'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026102800, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026103300) {
        // Rhythm dictation now grades note onsets, and interval questions honour
        // the melodic/harmonic playback setting. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026103300, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026103400) {
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field('musictheory_showfirstnote', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026103400, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026103500) {
        $table = new xmldb_table('qtype_musictheory');
        // Nullable with no default: an empty/missing value means "all durations".
        // XMLDB rejects CHAR NOT NULL columns whose default is an empty string.
        $field = new xmldb_field('musictheory_alloweddurations', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026103500, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026103600) {
        // New polyphonic dictation subtype. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026103600, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026103700) {
        $table = new xmldb_table('qtype_musictheory');

        // XMLDB requires CHAR NOT NULL columns to have a meaningful default or
        // no default at all. These two fields use "empty" to mean "not set", so
        // make them nullable with no default.
        $reference = new xmldb_field('musictheory_reference', XMLDB_TYPE_CHAR, '10', null, null, null, null);
        if ($dbman->field_exists($table, $reference)) {
            $dbman->change_field_notnull($table, $reference);
            $dbman->change_field_default($table, $reference);
        }

        $alloweddurations = new xmldb_field(
            'musictheory_alloweddurations',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null
        );
        if ($dbman->field_exists($table, $alloweddurations)) {
            $dbman->change_field_notnull($table, $alloweddurations);
            $dbman->change_field_default($table, $alloweddurations);
        }

        upgrade_plugin_savepoint(true, 2026103700, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026103800) {
        // Polyphonic dictation now uses a single shared notation system.
        // No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026103800, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026103900) {
        // Chord progression editor now renders note values (open heads, dots,
        // flags and second offsets) as they are entered. No schema changes.
        upgrade_plugin_savepoint(true, 2026103900, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104000) {
        // Polyphonic dictation grading now matches voices in any order.
        // No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104000, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104100) {
        // Reference notes are now displayed for melody and chord progression
        // dictation instead of being played. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104100, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104200) {
        // Polyphonic questions can now be entered with a graphical editor in
        // the editing form. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104200, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104300) {
        // Reference notes are now drawn inside the melody and chord progression
        // editors. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104300, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104400) {
        // Reference notes are now pre-filled as part of the student answer for
        // melody and chord progression dictation. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104400, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104500) {
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field('shownumcorrect', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026104500, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104600) {
        // Single-note columns now replace an existing note when a different
        // pitch is clicked. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104600, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104700) {
        // Added the score-analysis subtype. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104700, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104800) {
        // Added the score-match subtype. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104800, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026104900) {
        // Improved score-matching brackets, responsiveness and clip shuffling.
        // No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026104900, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105000) {
        // Improved score-matching region selection feedback. No schema changes.
        upgrade_plugin_savepoint(true, 2026105000, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105100) {
        // Score-matching clips can now use selected score regions as audio sources.
        // No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026105100, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105101) {
        // The notation editors now bundle their own music font. Purge the theme
        // and JavaScript caches so the new CSS and AMD builds are picked up.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105101, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105200) {
        // Improved the harmonic-function question form with checkbox options
        // and a generated example. No schema changes are needed.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105200, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105201) {
        // Fixed the Advanced options section so its playback fields are inside
        // the collapsible section. No schema changes are needed.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105201, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105202) {
        // Applied the shared playback-controls layout to the audio controls in
        // student views. No schema changes are needed.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105202, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105203) {
        // Moved grading directly below the task section in the question form.
        // No schema changes are needed.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105203, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105204) {
        // The generated-example preview now renders graphical expected answers.
        // No schema changes are needed.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105204, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105205) {
        // Reworked the legacy notation edit form and calibrated clef sizing
        // and placement for the bundled Noto Music font. No schema changes.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105205, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105206) {
        // Guarded optional form-section lookups in definition_after_data.
        // No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026105206, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105207) {
        // Import reports now show the question name for questions whose text is
        // generated at runtime. No schema changes are needed.
        upgrade_plugin_savepoint(true, 2026105207, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105208) {
        // Responsive answer-card layout for legacy identification questions.
        // No schema changes are needed.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105208, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105300) {
        // Added per-question note naming overrides.
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field(
            'musictheory_notenaming',
            XMLDB_TYPE_CHAR,
            '30',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            'musictheory_alloweddurations'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105300, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105301) {
        // Finalised note naming in previews and combined student note controls.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105301, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105302) {
        // Compact student editor card and prominent playback controls.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105302, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105303) {
        // The note naming column must not declare an empty-string default:
        // XMLDB only allows a meaningful default or none (NULL) for CHAR NOT NULL.
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field(
            'musictheory_notenaming',
            XMLDB_TYPE_CHAR,
            '30',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            'musictheory_alloweddurations'
        );
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_default($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026105303, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105304) {
        // Chord-progression Input and Tool selectors now share one row.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105304, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105305) {
        // Canvas editors support click-to-select, in-place editing and undo/redo.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105305, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105306) {
        // P0 fixes: aural answer exposure, grading of empty responses,
        // rest selection, correct-answer audio gating and legacy re-render.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105306, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105307) {
        // P1/P2: readonly hardening, delegated playback binding, save
        // validation, accessible labels, build tooling and cleanup.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105307, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105308) {
        // Random and edit-time generation for the composition dictation
        // subtypes, with difficulty presets and deterministic validation.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105308, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105309) {
        // Improved soundfont-free synthesis, including clarinet, harpsichord,
        // violin and trumpet profiles and duration-aware envelopes.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105309, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105310) {
        // Preserve duration-token checkbox keys that Moodle's parameter
        // validation would otherwise reject.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105310, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105311) {
        // Timbral differentiation for plucked and bowed instruments, plus a
        // cleaner flute and a smoother, brighter bell.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105311, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105312) {
        // Electric-guitar pickup model, fuller trumpet and a cleaner bell with
        // a smooth natural fade.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105312, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105313) {
        // Compact sampled melodic bank rendered from MuseScore General (MIT),
        // with the existing synthesis retained as a fallback.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105313, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105314) {
        // Repair UTF-8 note-naming labels and refresh cached language strings.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105314, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105315) {
        // Declare composition option properties to avoid dynamic-property
        // deprecation notices on PHP 8.2+.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105315, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105316) {
        // Sample the existing percussion presets and add twenty additional
        // timbrally distinct melodic instrument banks.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105316, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026105317) {
        // Remove selected instrument banks and sort instrument/percussion
        // selectors using the current language collation.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026105317, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120601) {
        // Widen legacy scale-identification answer menus to all four scale
        // types and use current question options for old random attempts.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120601, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120602) {
        // Append the automatic prompt to custom question text for random
        // attempts, including legacy attempts with incomplete stored text.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120602, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120603) {
        // Use spelled-out interval names instead of numeric ordinals.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120603, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120604) {
        // Default random questions to simple notes and non-confusing keys.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120604, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120605) {
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field('musictheory_countin', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120605, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120606) {
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field(
            'musictheory_useembeddedaudio',
            XMLDB_TYPE_INTEGER,
            '4',
            null,
            XMLDB_NOTNULL,
            null,
            '0'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120606, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120607) {
        // Fix random interval identification validation and refresh cached
        // forms/strings.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120607, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120608) {
        // Register live answer playback, repair the time-signature help key
        // and surface allowed-duration validation errors on the group.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120608, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120609) {
        // Preserve headings and other rich text in score analysis/match cards.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120609, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120610) {
        // Coding-standard cleanup; refresh caches after the source changes.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120610, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026120611) {
        // Refresh external-service and AMD caches after metadata fixes.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026120611, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121200) {
        $table = new xmldb_table('qtype_musictheory');
        $field = new xmldb_field(
            'musictheory_keyboardinput',
            XMLDB_TYPE_INTEGER,
            '4',
            null,
            XMLDB_NOTNULL,
            null,
            '0'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121200, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121201) {
        // Refresh keyboard picker assets after the black-key interaction fix.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121201, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121202) {
        // Refresh keyboard picker assets after adding touch/multitouch support.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121202, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121203) {
        // Refresh caches after making the base renderer instantiable.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121203, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121204) {
        // Refresh keyboard picker assets after the responsive layout fix.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121204, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121205) {
        // Refresh theme assets after styling disabled black keys.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121205, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121206) {
        // Refresh playback button and icon assets.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121206, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121207) {
        // Refresh assets after adding polyphonic first-event display support.
        purge_caches(['js' => true]);
        upgrade_plugin_savepoint(true, 2026121207, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121208) {
        // Refresh assets after improving active-voice highlighting.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121208, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121209) {
        // Refresh assets after limiting active-voice emphasis to editing mode.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121209, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121210) {
        // Refresh theme assets after hiding keyboard input controls in review.
        purge_caches(['theme' => true]);
        upgrade_plugin_savepoint(true, 2026121210, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121211) {
        // Refresh assets after the MDL Shield security and robustness fixes.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121211, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121212) {
        // Refresh assets after adding the optional editor piano keyboard.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121212, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121213) {
        // Refresh form language strings after correcting the editor keyboard help identifier.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121213, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121214) {
        // Refresh language strings after adding the editor keyboard help title.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121214, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121215) {
        // Refresh form layout after grouping keyboard settings in Answer requirements.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121215, 'qtype', 'musictheory');
    }

    if ($oldversion < 2026121216) {
        // Refresh language strings and form caches after adding custom random examples.
        purge_caches(['theme' => true, 'js' => true]);
        upgrade_plugin_savepoint(true, 2026121216, 'qtype', 'musictheory');
    }

    return true;
}
