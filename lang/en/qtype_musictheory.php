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
 * Language strings for the music theory question type.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['abcimport'] = 'Import from ABC notation';
$string['abcimport_help'] = 'Optionally paste ABC notation here. It is converted to the token
 format above when the question is saved (for example: "L:1/4 C D E2 z2"). Supported: note
 letters, rests (z/x), accidentals (^, _, =), octave markers (, and \'), durations, dots,
 barlines, tuplets (for example "(3CDE") and, for chord progressions, chords (for example
 "[CEG]").';
$string['abmajor'] = 'A&#9837; major';
$string['abminor'] = 'A&#9837; minor';
$string['acc_b'] = '&#9837;';
$string['acc_bb'] = '&#9837;&#9837;';
$string['acc_doubleflat'] = 'Double flat';
$string['acc_doublesharp'] = 'Double sharp';
$string['acc_flat_name'] = 'Flat';
$string['acc_n'] = '&#9838;';
$string['acc_natural'] = 'Natural';
$string['acc_sharp'] = '&#9839;';
$string['acc_sharp_name'] = 'Sharp';
$string['acc_x'] = 'x';
$string['accidentals'] = 'Accidentals';
$string['active'] = 'Active';
$string['alloweddurations'] = 'Allowed note lengths';
$string['alloweddurations_help'] = 'Select the note lengths students may use in the editor. Restricting the choices makes the rhythm or melody easier to recognise and enter for beginners. For random questions the generated material uses only the selected lengths; the selection must be able to fill one beat of the chosen time signature.';
$string['alto'] = 'Alto';
$string['anmajor'] = 'A major';
$string['anminor'] = 'A minor';
$string['answer'] = 'Answer';
$string['answer_function'] = 'Function';
$string['answer_invext'] = 'Inversion / extension';
$string['answer_quality'] = 'Quality';
$string['answer_register'] = 'Register';
$string['answer_rootnote'] = 'Root note';
$string['answer_secondarytonic'] = 'Secondary tonic';
$string['answer_size'] = 'Size';
$string['answerlbl'] = 'Answer';
$string['asharpminor'] = 'A&#9839; minor';
$string['aug6thfr'] = 'French Augmented 6th';
$string['aug6thgr'] = 'German Augmented 6th';
$string['aug6thit'] = 'Italian Augmented 6th';
$string['augmented'] = 'Augmented';
$string['avoidconfusingkeys'] = 'Avoid enharmonically confused keys';
$string['avoidconfusingkeys_help'] = 'Random questions will not use unusual keys such as C-flat major, C-sharp major, A-flat minor or A-sharp minor.';
$string['avoiddoubleaccidentals'] = 'Avoid double sharps and double flats';
$string['avoiddoubleaccidentals_help'] = 'Random questions will not require notes with double sharps or double flats.';
$string['bass'] = 'Bass';
$string['bbmajor'] = 'B&#9837; major';
$string['bbminor'] = 'B&#9837; minor';
$string['beats'] = 'beats';
$string['bnmajor'] = 'B major';
$string['bnminor'] = 'B minor';
$string['bpm'] = 'BPM';
$string['cadence_dominant'] = 'Dominant';
$string['cadence_tonic'] = 'Tonic';
$string['cbmajor'] = 'C&#9837; major';
$string['checkbox_clearall'] = 'Clear all';
$string['checkbox_selectall'] = 'Select all';
$string['checkbox_selectedcount'] = '{$a} selected';
$string['chordprogressionanswer'] = 'Chord progression';
$string['chordprogressionanswer_help'] = 'The correct chord progression, entered as a comma
 separated list of events. Each chord is a set of notes joined by "+" followed by ":" and a
 duration, for example "C4+E4+G4:q". A single note (for a monophonic line) is written as
 "C4:q". A rest is "R:" plus the duration, for example "R:q". Durations: w, h, q, e, s with an
 optional dot and an optional tuplet suffix "*num/den" (for example "C4+E4+G4:e*2/3").';
$string['chordprogressionmeasures'] = 'Number of measures';
$string['chordprogressiontimesig'] = 'Time signature';
$string['chordquality'] = 'Chord quality';
$string['chordquality-random'] = 'Chord qualities to include';
$string['chordquality-random_help'] = 'Select one or more chord qualities. Each time a new question attempt starts, Moodle chooses a chord quality from this list.';
$string['chordquality_write_questionastext'] = 'Chord quality answer entry';
$string['chordquality_write_questionastext_help'] = '<p>Enter a comma-separated list of notes,
  without spaces, using the following syntax:</p><p>[Uppercase letter name][Accidental
  ("n" = natural, "#" = sharp, "b" = flat, "x" = double-sharp, "bb" = double-flat)]4, ... </p>
 <p>Random example: <b>answer=>Cn4,En4,G#4</b></p>';
$string['chordquality_write_questionasui'] = 'Harmonic function answer entry';
$string['chordquality_write_questionasui_help'] = '<p>Enter notes by clicking on the staff, after selecting
 the type of accidental in the right-hand toolbar. To delete a note, click on it again.</p>';
$string['chordroot'] = 'Chord root';
$string['clef'] = 'Clef';
$string['clef-random'] = 'Clefs to include';
$string['clef-random_help'] = 'Select one or more clefs. Each time a new question attempt starts, Moodle chooses one clef from this list. The choice stays the same for that attempt.';
$string['cnmajor'] = 'C major';
$string['cnminor'] = 'C minor';
$string['compositioncadence'] = 'Final cadence';
$string['compositioncontour'] = 'Melodic contour';
$string['compositiondensity'] = 'Rhythmic density';
$string['compositioninversions'] = 'Use chord inversions';
$string['compositionkey'] = 'Key for generated material';
$string['compositionrests'] = 'Rests in generated material';
$string['compositionsevenths'] = 'Include seventh chords';
$string['compositionvoices'] = 'Number of voices';
$string['considerregister'] = 'Include register';
$string['considerregister_help'] = "Indicates whether the note's register is to be
 included as part of the question.";
$string['contour_arch'] = 'Arch';
$string['contour_falling'] = 'Falling';
$string['contour_preset'] = 'Use preset';
$string['contour_random'] = 'Random';
$string['contour_rising'] = 'Rising';
$string['contour_wave'] = 'Wave';
$string['correct'] = 'Correct';
$string['correctansweris'] = 'The correct answer is:';
$string['correctansweris_morethanone'] = 'One possible correct answer is:';
$string['countin'] = 'Play one bar of metronome before starting';
$string['countin_help'] = 'If enabled, one bar of metronome clicks is played before the dictation material starts. Compound meters are counted in dotted-quarter beats.';
$string['csharpmajor'] = 'C&#9839; major';
$string['csharpminor'] = 'C&#9839; minor';
$string['dbmajor'] = 'D&#9837; major';
$string['density_dense'] = 'Dense';
$string['density_medium'] = 'Medium';
$string['density_preset'] = 'Use preset';
$string['density_sparse'] = 'Sparse';
$string['difficultypreset'] = 'Difficulty preset';
$string['difficultypreset_advanced'] = 'Advanced';
$string['difficultypreset_beginner'] = 'Beginner';
$string['difficultypreset_custom'] = 'Custom';
$string['difficultypreset_intermediate'] = 'Intermediate';
$string['diminished'] = 'Diminished';
$string['dirasc'] = 'Above the given note';
$string['dirdesc'] = 'Below the given note';
$string['direction'] = 'Direction';
$string['direction-random'] = 'Directions to include';
$string['direction-random_help'] = 'Select one or more directions. Each time a new question attempt starts, Moodle chooses a direction from this list.';
$string['displaykeysignature'] = 'Show key signature on staff';
$string['displaykeysignature_help'] = 'Draws the key signature on the staff. It does not add the key name to the question text.';
$string['dnmajor'] = 'D major';
$string['dnminor'] = 'D minor';
$string['dsharpminor'] = 'D&#9839; minor';
$string['duration_e'] = 'Eighth note (1/8)';
$string['duration_e_dotted'] = 'Dotted eighth note (1/8.)';
$string['duration_e_dotted_short'] = 'Dotted eighth';
$string['duration_e_short'] = 'Eighth';
$string['duration_e_triplet'] = 'Eighth-note triplet (1/3 of a quarter note)';
$string['duration_e_triplet_short'] = 'Eighth triplet';
$string['duration_h'] = 'Half note (1/2)';
$string['duration_h_dotted'] = 'Dotted half note (1/2.)';
$string['duration_h_dotted_short'] = 'Dotted half';
$string['duration_h_short'] = 'Half';
$string['duration_q'] = 'Quarter note (1/4)';
$string['duration_q_dotted'] = 'Dotted quarter note (1/4.)';
$string['duration_q_dotted_short'] = 'Dotted quarter';
$string['duration_q_short'] = 'Quarter';
$string['duration_q_triplet'] = 'Quarter-note triplet (1/3 of a half note)';
$string['duration_q_triplet_short'] = 'Quarter triplet';
$string['duration_s'] = 'Sixteenth note (1/16)';
$string['duration_s_short'] = 'Sixteenth';
$string['duration_s_triplet'] = 'Sixteenth-note triplet (1/3 of an eighth note)';
$string['duration_s_triplet_short'] = 'Sixteenth triplet';
$string['duration_w'] = 'Whole note (1/1)';
$string['duration_w_short'] = 'Whole';
$string['ebmajor'] = 'E&#9837; major';
$string['ebminor'] = 'E&#9837; minor';
$string['editingvoice'] = 'Editing {$a}';
$string['editor_abc'] = 'ABC (advanced)';
$string['editor_abchint'] = 'Enter the material in ABC notation, e.g. L:1/4 C D E F.';
$string['editor_addnote'] = 'Add note';
$string['editor_addvoice'] = 'Add voice';
$string['editor_canvas'] = 'Notation editor';
$string['editor_chordselected'] = 'Chord';
$string['editor_clear'] = 'Clear';
$string['editor_clearvoice'] = 'Clear voice';
$string['editor_controls'] = 'Editor controls';
$string['editor_deleteselected'] = 'Delete';
$string['editor_doneselect'] = 'Done';
$string['editor_erasenote'] = 'Erase note';
$string['editor_graphical'] = 'Graphical';
$string['editor_hint_add'] = 'Click the staff to add notes to the open chord.';
$string['editor_hint_commit'] = '- click "New chord" to commit it.';
$string['editor_hint_erase'] = 'Erase mode: click a note to remove it.';
$string['editor_hint_open'] = 'Open chord:';
$string['editor_hint_rest'] = 'Rest mode: click the staff to add a rest.';
$string['editor_hint_select'] = 'Selected chord: click notes to toggle them, or use the buttons below.';
$string['editor_input'] = 'Input';
$string['editor_inputmode'] = 'Input mode';
$string['editor_insertafter'] = 'Insert after';
$string['editor_insertbefore'] = 'Insert before';
$string['editor_moveleft'] = 'Move left';
$string['editor_moveright'] = 'Move right';
$string['editor_newchord'] = 'New chord';
$string['editor_note'] = 'Note';
$string['editor_redo'] = 'Redo';
$string['editor_remove_last'] = 'Remove last';
$string['editor_removevoice'] = 'Remove voice';
$string['editor_rest'] = 'Rest';
$string['editor_selected'] = 'Selected';
$string['editor_selectioncontrols'] = 'Selection';
$string['editor_togglerest'] = 'Toggle rest';
$string['editor_tool'] = 'Tool';
$string['editor_undo'] = 'Undo';
$string['emptykeysignature'] = 'Empty key signature';
$string['enmajor'] = 'E major';
$string['enminor'] = 'E minor';
$string['fixedquestion_explanation'] = 'This question always uses the settings below.';
$string['fnmajor'] = 'F major';
$string['fnminor'] = 'F minor';
$string['fsharpmajor'] = 'F&#9839; major';
$string['fsharpminor'] = 'F&#9839; minor';
$string['gbmajor'] = 'G&#9837; major';
$string['generate'] = 'Generate';
$string['generate_intro'] = 'Configure the difficulty and musical options used to generate material for each attempt.';
$string['generate_intro_fixed'] = 'Generate material to replace the current answer. These settings are not saved with the question; only the generated material is saved.';
$string['generate_overwrite'] = 'Replace the current material with generated material?';
$string['givennoteelementgroup'] = 'Given note';
$string['gnmajor'] = 'G major';
$string['gnminor'] = 'G minor';
$string['grading_allornothing_short'] = 'Full marks only when the answer is completely correct.';
$string['grandstaff'] = 'Grand Staff';
$string['gsharpminor'] = 'G&#9839; minor';
$string['harmonicfunction_write_questionastext'] = 'Harmonic function answer entry';
$string['harmonicfunction_write_questionastext_help'] = '<p>Enter a comma-separated list of notes,
  without spaces, using the following syntax:</p><p>[Uppercase letter name][Accidental
  ("n" = natural, "#" = sharp, "b" = flat, "x" = double-sharp, "bb" = double-flat)]4, ... </p>
 <p>Random example: <b>answer=>Cn4,En4,G#4</b></p>';
$string['harmonicfunction_write_questionasui'] = 'Harmonic function answer entry';
$string['harmonicfunction_write_questionasui_help'] = '<p>Enter notes by clicking on the staff, after selecting
 the type of accidental in the right-hand toolbar. To delete a note, click on it again.</p>';
$string['harmonicfunctiontype-random'] = 'Harmonic function categories to include';
$string['harmonicfunctiontype-random_help'] = 'Select one or more categories. Each time a new question attempt starts, Moodle chooses a category from this list. These categories are also used to populate the student answer menu.';
$string['hfidentifyresponsetypes'] = 'Harmonic function categories in answer menu';
$string['hfidentifyresponsetypes_help'] = 'All harmonic function categories the student can choose from. The category of the correct answer (the harmonic function selected above) must be included, otherwise the question cannot be graded. All categories are selected by default; deselect the ones you do not want to offer.';
$string['hftype_aug6th'] = 'Augmented 6th';
$string['hftype_diatonictriad'] = 'Diatonic triad';
$string['hftype_dom7th'] = 'Dominant seventh';
$string['hftype_extendeddom'] = 'Extended dominant (9, 11 or 13)';
$string['hftype_leadingtone7thfullydim'] = 'Leading tone seventh (fully diminished)';
$string['hftype_leadingtone7thhalfdim'] = 'Leading tone seventh (half diminished)';
$string['hftype_neapolitan'] = 'Neapolitan';
$string['hftype_nondom7th'] = 'Nondominant seventh';
$string['hftype_secdom7th'] = 'Secondary dominant (seventh)';
$string['hftype_secdomtriad'] = 'Secondary dominant (triad)';
$string['hftype_secltfullydim'] = 'Secondary leading tone 7th (fully diminished)';
$string['hftype_seclthalfdim'] = 'Secondary leading tone 7th (half diminished)';
$string['hftype_seclttriad'] = 'Secondary leading tone (triad)';
$string['hftype_secnondom7th'] = 'Secondary nondominant (seventh)';
$string['hftype_secnondomtriad'] = 'Secondary nondominant (triad)';
$string['includealterations'] = 'Include alterations';
$string['includealterations_help'] = 'Indicates whether accidentals are to be
 included as part of the question.';
$string['includestaticnote'] = 'Include given note';
$string['incorrect'] = 'Incorrect';
$string['inputmode_keyboard'] = 'Piano';
$string['inputmode_staff'] = 'Staff';
$string['instrument'] = 'Instrument';
$string['instrument_accordion'] = 'Accordion';
$string['instrument_altosax'] = 'Alto saxophone';
$string['instrument_banjo'] = 'Banjo';
$string['instrument_bells'] = 'Bells';
$string['instrument_cello'] = 'Cello';
$string['instrument_choir'] = 'Choir aahs';
$string['instrument_clarinet'] = 'Clarinet';
$string['instrument_epiano'] = 'Electric piano';
$string['instrument_flute'] = 'Flute';
$string['instrument_guitar'] = 'Guitar';
$string['instrument_harmonica'] = 'Harmonica';
$string['instrument_harp'] = 'Harp';
$string['instrument_harpsichord'] = 'Harpsichord';
$string['instrument_marimba'] = 'Marimba';
$string['instrument_oboe'] = 'Oboe';
$string['instrument_organ'] = 'Organ';
$string['instrument_piano'] = 'Piano';
$string['instrument_piccolo'] = 'Piccolo';
$string['instrument_sitar'] = 'Sitar';
$string['instrument_steeldrum'] = 'Steel drum';
$string['instrument_strings'] = 'Strings';
$string['instrument_trombone'] = 'Trombone';
$string['instrument_trumpet'] = 'Trumpet';
$string['instrument_tuba'] = 'Tuba';
$string['instrument_violin'] = 'Violin';
$string['instrument_xylophone'] = 'Xylophone';
$string['interval_write_questionastext'] = 'Interval answer entry';
$string['interval_write_questionastext_help'] = '<p>Enter the response note, without spaces, using
 the following syntax:</p><p>[Uppercase letter name] [Accidental ("n" = natural, "#" = sharp,
 "b" = flat, "x" = double-sharp, "bb" = double-flat)] [Register (a digit between 1 and 6, following
 the scientific pitch notation)]</p><p>Examples:
 </p><ul><li><b>Gn5</b></li><li><b>A#4</b></li><li><b>Ebb3</b></li></ul>';
$string['interval_write_questionasui'] = 'Interval answer entry';
$string['interval_write_questionasui_help'] = '<p>Enter the note by clicking on the staff, after
 selecting the type of accidental in the right-hand toolbar. To delete the note, click on it again.</p>';
$string['intervalplayback'] = 'Interval playback';
$string['intervalplayback_harmonic'] = 'Harmonic (together)';
$string['intervalplayback_help'] = 'How the two notes of an interval are played back: <b>Melodic</b>
 plays them one after another; <b>Harmonic</b> plays them together.';
$string['intervalplayback_melodic'] = 'Melodic (one after another)';
$string['inversions_preset'] = 'Use preset';
$string['keyboard_clear'] = 'Clear';
$string['keyboard_group'] = 'Piano keyboard';
$string['keyboard_input_questionasui'] = 'Keyboard input answer entry';
$string['keyboard_input_questionasui_help'] = '<p>Use the piano keyboard to select notes. Arrow keys navigate the keys, QWERTY shortcuts play notes, and the octave, labels and sound controls can be changed at any time. Select a note again to remove it.</p>';
$string['keyboard_labels'] = 'Labels';
$string['keyboard_limit'] = 'Maximum number of notes reached.';
$string['keyboard_noaccidentals'] = 'Accidentals are disabled for this question.';
$string['keyboard_noneselected'] = 'No note selected.';
$string['keyboard_octavedown'] = 'Lower octave';
$string['keyboard_octaveup'] = 'Higher octave';
$string['keyboard_remove_note'] = 'Remove note';
$string['keyboard_sound'] = 'Sound';
$string['keyboard_spelling'] = 'Toggle sharp and flat spelling';
$string['keyboard_undo'] = 'Undo';
$string['keyboardinput'] = 'Piano keyboard input';
$string['keyboardinput_editor'] = 'Piano keyboard panel';
$string['keyboardinput_editor_default'] = 'Piano keyboard panel open by default';
$string['keyboardinput_editor_help'] = 'Adds an auxiliary piano keyboard to the dictation editor. Clicking a key adds a note using the editor\'s selected duration and accidental. The graphical editor remains available for reference.';
$string['keyboardinput_editor_off'] = 'Off';
$string['keyboardinput_editor_optional'] = 'Student choice (show/hide piano)';
$string['keyboardinput_help'] = 'Allow students to answer using an on-screen piano keyboard instead of the staff editor. "Student choice" lets students switch between both input methods.';
$string['keyboardinput_off'] = 'Staff only';
$string['keyboardinput_only'] = 'Piano keyboard only';
$string['keyboardinput_optional'] = 'Student choice (staff or piano)';
$string['keyboardmode'] = 'Keyboard answer mode';
$string['keyboardmode_chord'] = 'Chord (any order)';
$string['keyboardmode_help'] = 'Single selects one note. Chord accepts a set of notes in any order. Sequence accepts notes in the order entered.';
$string['keyboardmode_sequence'] = 'Sequence (ordered)';
$string['keyboardmode_single'] = 'Single note';
$string['keyboardnotes'] = 'Answer notes';
$string['keyboardnotes_help'] = 'For chord or sequence mode, enter a comma-separated list of canonical notes, for example C4,E4,G4.';
$string['keyboardpanel'] = 'Piano keyboard';
$string['keyboardpanel_hint'] = 'Click a key to add a note using the selected duration.';
$string['keymode'] = 'Key';
$string['keysignature_write_questionastext'] = 'Key signature answer entry';
$string['keysignature_write_questionastext_help'] = '<p>Enter a comma-separated list of accidentals
 (between 1 and 7 of them), without spaces, using the following syntax:</p><p>[Uppercase letter name]
 [Accidental ("#" = sharp, "b" = flat)] [Register (a digit between 2 and 5, following the scientific
 pitch notation)], ... </p><p>Example: <b>A#4,F#4,G#4</b></p>';
$string['keysignature_write_questionasui'] = 'Key signature answer entry';
$string['keysignature_write_questionasui_help'] = '<p>Enter accidentals by clicking on the staff,
 after selecting the type of accidental in the right-hand toolbar. To delete an accidental, click on
 it again.</p>';
$string['lbl_harmonicfunction'] = 'Harmonic function';
$string['major'] = 'Major';
$string['melodyanswer'] = 'Melody';
$string['melodyanswer_help'] = 'The correct melody, entered as a comma separated list of
 events. Each event is a pitch followed by ":" and a duration. A pitch is a letter, an
 accidental (n, #, b, x, bb) and a register, for example "C4:q" or "F#5:e.". A rest is written
 as "R:" plus the duration, for example "R:q". Durations: w, h, q, e, s with an optional dot.
 A tuplet suffix "*num/den" scales the written value by num/den, so "C4:e*2/3" is a triplet eighth.';
$string['melodymeasures'] = 'Number of measures';
$string['melodytimesig'] = 'Time signature';
$string['metronome'] = 'Play a metronome';
$string['metronome_help'] = 'If enabled, a quiet metronome click is played along with the
 exercise material, accenting the first beat of each measure. This is available for the
 rhythm, melody and chord progression dictation questions, which have a time signature, and
 helps with more complicated rhythms.';
$string['metronome_toggle'] = 'Metronome';
$string['minor'] = 'Minor';
$string['mode-random'] = 'Modes to include';
$string['mode-random_help'] = 'Select one or more modes. Each time a new question attempt starts, Moodle chooses a mode from this list. The choice stays the same for that attempt.';
$string['musicqtype'] = 'Music question type';
$string['musictheory_gradingstrategy'] = 'Grading strategy';
$string['musictheory_gradingstrategy_chordprogression-write'] = 'Grading strategy';
$string['musictheory_gradingstrategy_chordprogression-write_help'] = '<p>The grading strategy
 specifies how the chord progression dictation question will be graded.</p>
 <p><b>All or nothing</b>: The full progression must match exactly.</p>
 <p><b>Partial credit by event</b>: Partial credit is awarded for each event whose chord (or
 note) and duration match.</p>
';
$string['musictheory_gradingstrategy_melody-write'] = 'Grading strategy';
$string['musictheory_gradingstrategy_melody-write_help'] = '<p>The grading strategy specifies how
 the melody dictation question will be graded.</p>
 <p><b>All or nothing</b>: The full melody must match exactly (pitch and rhythm).</p>
 <p><b>Partial credit by event</b>: Partial credit is awarded for each melodic event that
 matches in both pitch and duration.</p>
 ';
$string['musictheory_gradingstrategy_polyphony-write'] = 'Grading strategy';
$string['musictheory_gradingstrategy_polyphony-write_help'] = '<p>The grading strategy specifies
 how the polyphonic dictation question will be graded.</p>
 <p><b>All or nothing</b>: Every voice must match exactly (pitch and rhythm).</p>
 <p><b>Partial credit by event</b>: Partial credit is awarded for each voice event that matches
 in both pitch and duration, across all voices.</p>
 ';
$string['musictheory_gradingstrategy_rhythm-write'] = 'Grading strategy';
$string['musictheory_gradingstrategy_rhythm-write_help'] = '<p>The grading strategy specifies how
 the rhythm dictation question will be graded.</p>
 <p>Rhythm dictation is graded on <b>note onsets</b>: the moment at which each note begins.
 The audio plays short percussive clicks, so the written duration of a note cannot be heard.
 Each note is understood to last until the next onset, and the final note until the end of the
 last measure. This means that different but equally valid notations of the same heard rhythm
 (for example a half note or two tied quarters) receive the same grade.</p>
 <p><b>All or nothing</b>: Every note must begin at the correct onset.</p>
 <p><b>Partial credit by onset</b>: Partial credit is awarded for each note that begins at a
 correct onset.</p>
';
$string['musictheory_gradingstrategy_scale-write'] = 'Grading strategy';
$string['musictheory_gradingstrategy_scale-write_help'] = '<p>The grading strategy specifies how
 the question will be graded.</p>
 <p><b>All or nothing</b>: The response is compared to the correct answer. If the response
 is correct, full marks are given. If the answer is incorrect, a mark of zero is given.</p>
 <p><b>Partial credit for each correct note</b>:
 A grading strategy that divides the grade evenly by the number of scale notes the user has
 to enter, and awards partial grade for each correct note.</p>
';
$string['musictheory_gradingstrategy_score-analysis'] = 'Grading strategy';
$string['musictheory_gradingstrategy_score-analysis_help'] = '<p>The grading strategy specifies how score-analysis questions are graded.</p><p><b>All or nothing</b>: every mark must be correct.</p><p><b>Partial credit by mark</b>: credit is awarded for each correct mark.</p>';
$string['musictheory_gradingstrategy_score-match'] = 'Grading strategy';
$string['musictheory_gradingstrategy_score-match_help'] = '<p>Choose how score-matching questions are graded.</p><p><b>All or nothing</b>: every clip must be matched correctly.</p><p><b>Partial credit by prompt</b>: credit is awarded for each correctly matched clip.</p>';
$string['musictheory_intervalelementgroup'] = 'Interval';
$string['musictheory_intervalelementgroup_help'] = 'Indicates the type of interval.';
$string['musictheory_intervalelementgroup_random'] = 'Intervals to include';
$string['nosectonic'] = '[No secondary tonic]';
$string['note_duration'] = 'Note duration';
$string['note_write_questionastext'] = 'Note answer entry';
$string['note_write_questionastext_help'] = '<p>Enter the response note, without spaces, using
 the following syntax:</p><p>[Uppercase letter name] [Accidental ("n" = natural, "#" = sharp,
 "b" = flat, "x" = double-sharp, "bb" = double-flat)] [Register (a digit between 1 and 6, following
 the scientific pitch notation)]</p><p>Examples:
 </p><ul><li><b>Gn5</b></li><li><b>A#4</b></li><li><b>Ebb3</b></li></ul>';
$string['note_write_questionasui'] = 'Note answer entry';
$string['note_write_questionasui_help'] = '<p>Enter the note by clicking on the staff, after
 selecting the type of accidental in the right-hand toolbar. To delete the note, click on it again.</p>';
$string['notea'] = 'A';
$string['noteb'] = 'B';
$string['notec'] = 'C';
$string['noted'] = 'D';
$string['notee'] = 'E';
$string['notef'] = 'F';
$string['noteg'] = 'G';
$string['notelbl'] = 'Note';
$string['notenaming'] = 'Note naming';
$string['notenaming_acc_double_flat_word'] = 'double bémol';
$string['notenaming_acc_double_sharp_word'] = 'double dièse';
$string['notenaming_acc_flat_word'] = 'bémol';
$string['notenaming_acc_sharp_word'] = 'dièse';
$string['notenaming_english'] = 'English (C, C♯, B♭)';
$string['notenaming_fixeddo_symbols'] = 'Fixed do, symbols (Do, Do♯, Si♭)';
$string['notenaming_fixeddo_words'] = 'Fixed do, words (Do, Do dièse, Si bémol)';
$string['notenaming_german'] = 'German (C, Cis, B, H)';
$string['notenaming_help'] = 'Choose how note, key and chord names are displayed. The stored answers and grading do not change.';
$string['notenaming_sitedefault'] = 'Use site default ({$a})';
$string['notenamingdefault'] = 'Default note naming';
$string['notenamingdefault_help'] = 'Default naming system for music theory questions that do not override it.';
$string['percussion_clap'] = 'Clap';
$string['percussion_clave'] = 'Clave';
$string['percussion_cowbell'] = 'Cowbell';
$string['percussion_hihat'] = 'Hi-hat';
$string['percussion_kick'] = 'Bass drum';
$string['percussion_snare'] = 'Snare drum';
$string['percussion_tom'] = 'Tom';
$string['percussion_woodblock'] = 'Woodblock';
$string['perfect'] = 'Perfect';
$string['playanswer'] = 'Let students play their own answer';
$string['playanswer_help'] = 'If enabled, students can play back the answer they have entered.
 In the rhythm, melody and chord progression editors this is available while they are
 answering; for the other question types it is offered once an answer has been submitted.
 If disabled, the "play my answer" control is never shown.';
$string['playaudio'] = 'Play';
$string['playbacksettings'] = 'Playback settings';
$string['playchord'] = 'Play the chord';
$string['playcorrectanswer'] = 'Play the correct answer';
$string['playinterval'] = 'Play the interval';
$string['playmelody'] = 'Play the melody';
$string['playmyanswer'] = 'Play my answer';
$string['playpolyphony'] = 'Play the polyphony';
$string['playprogression'] = 'Play the progression';
$string['playquestion'] = 'Play the note';
$string['playrhythm'] = 'Play the rhythm';
$string['pluginname'] = 'Music Theory';
$string['pluginname_help'] = 'This question type enables the creation of several types of music
 theory exercises using a graphical user interface.';
$string['pluginname_link'] = 'question/type/musictheory';
$string['pluginnameadding'] = 'Adding a music theory question';
$string['pluginnameediting'] = 'Editing a music theory question';
$string['pluginnamesummary'] = 'Enables the creation of several types of music theory exercises.';
$string['polyphonyanswer'] = 'Polyphonic material';
$string['polyphonyanswer_help'] = 'Enter one voice per line. Each voice uses the melody format: a
 comma separated list of events, where each event is a pitch followed by ":" and a duration, for
 example "Cn4:q,Dn4:q,En4:h". Rests are written as "R:" plus the duration, for example "R:q".
 Durations: w, h, q, e, s with an optional dot and an optional tuplet suffix "*num/den". At least
 two voices are required. Voices may have different rhythms and lengths.';
$string['polyphonymeasures'] = 'Number of measures';
$string['polyphonytimesig'] = 'Time signature';
$string['polyphonyvoice'] = 'Voice {$a}';
$string['possiblescalesinresponse'] = 'Scale types in answer menu';
$string['possiblescalesinresponse_help'] = 'Scale types the student can choose from. The generated scale type must be included in this list.';
$string['preset_neapolitanaug6'] = 'Neapolitan / augmented 6th';
$string['preset_secondary'] = 'Secondary functions';
$string['preset_sevenths'] = 'Seventh chords';
$string['preset_triads'] = 'Triads';
$string['preview_error'] = 'Could not generate an example from these settings.';
$string['preview_generate'] = 'Generate example';
$string['preview_generateanother'] = 'Generate another example';
$string['preview_hideanswer'] = 'Hide expected answer';
$string['preview_intro'] = 'Generate an example to check the material and the expected answer. The preview is not saved.';
$string['preview_showanswer'] = 'Show expected answer';
$string['preview_unavailable'] = 'Select at least one option in each required list, then generate an example.';
$string['preview_uses'] = 'Example uses: {$a}';
$string['privacy:metadata'] = 'The Music Theory question type plugin does not store any personal data.';
$string['qtype_chord-aural-identify'] = 'Chord identification by ear';
$string['qtype_chord-aural-write'] = 'Chord dictation (listen and write)';
$string['qtype_chordprogression-write'] = 'Chord progression dictation (listen and write)';
$string['qtype_chordprogression-write-random'] = 'Chord progression dictation (random)';
$string['qtype_chordquality-identify'] = 'Chord quality identification';
$string['qtype_chordquality-identify-random'] = 'Chord quality identification (random)';
$string['qtype_chordquality-write'] = 'Chord quality writing';
$string['qtype_chordquality-write-random'] = 'Chord quality writing (random)';
$string['qtype_harmonicfunction-identify'] = 'Harmonic function identification';
$string['qtype_harmonicfunction-identify-random'] = 'Harmonic function identification (random)';
$string['qtype_harmonicfunction-write'] = 'Harmonic function writing';
$string['qtype_harmonicfunction-write-random'] = 'Harmonic function writing (random)';
$string['qtype_interval-identify'] = 'Interval identification';
$string['qtype_interval-identify-random'] = 'Interval identification (random)';
$string['qtype_interval-write'] = 'Interval writing';
$string['qtype_interval-write-random'] = 'Interval writing (random)';
$string['qtype_keyboard-input'] = 'Keyboard Input';
$string['qtype_keyboard-input-random'] = 'Keyboard Input (random)';
$string['qtype_keysignature-identify'] = 'Key signature identification';
$string['qtype_keysignature-identify-random'] = 'Key signature identification (random)';
$string['qtype_keysignature-write'] = 'Key signature writing';
$string['qtype_keysignature-write-random'] = 'Key signature writing (random)';
$string['qtype_melody-write'] = 'Melody dictation (listen and write)';
$string['qtype_melody-write-random'] = 'Melody dictation (random)';
$string['qtype_musictheory_strategy_all_or_nothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_chordprogression_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_chordprogression_creditbyevent'] = 'Partial credit by event';
$string['qtype_musictheory_strategy_chordqualitywrite_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_harmonicfunctionid_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_harmonicfunctionwrite_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_keyboard_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_melody_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_melody_creditbynote'] = 'Partial credit by event';
$string['qtype_musictheory_strategy_note_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_polyphony_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_polyphony_creditbyevent'] = 'Partial credit by event';
$string['qtype_musictheory_strategy_rhythm_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_rhythm_creditbynote'] = 'Partial credit by onset';
$string['qtype_musictheory_strategy_scale_creditbynote'] = 'Partial credit for each correct note';
$string['qtype_musictheory_strategy_scoreanalysis_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_scoreanalysis_creditbymark'] = 'Partial credit by mark';
$string['qtype_musictheory_strategy_scorematch_allornothing'] = 'All or nothing';
$string['qtype_musictheory_strategy_scorematch_creditbyprompt'] = 'Partial credit by prompt';
$string['qtype_note-aural-identify'] = 'Note identification by ear';
$string['qtype_note-aural-write'] = 'Note dictation (listen and write)';
$string['qtype_note-identify'] = 'Note identification';
$string['qtype_note-identify-random'] = 'Note identification (random)';
$string['qtype_note-write'] = 'Note writing';
$string['qtype_note-write-random'] = 'Note writing (random)';
$string['qtype_polyphony-write'] = 'Polyphonic dictation (listen and write)';
$string['qtype_polyphony-write-random'] = 'Polyphonic dictation (random)';
$string['qtype_rhythm-write'] = 'Rhythm dictation (listen and write)';
$string['qtype_rhythm-write-random'] = 'Rhythm dictation (random)';
$string['qtype_scale-identify'] = 'Scale identification';
$string['qtype_scale-identify-random'] = 'Scale identification (random)';
$string['qtype_scale-write'] = 'Scale writing';
$string['qtype_scale-write-random'] = 'Scale writing (random)';
$string['qtype_score-analysis'] = 'Score analysis';
$string['qtype_score-match'] = 'Score matching';
$string['quality-random'] = 'Interval qualities to include';
$string['quality-random_help'] = 'Select one or more interval qualities. Each time a new question attempt starts, Moodle chooses a valid quality and size combination from the selected lists.';
$string['qualityaug'] = 'Augmented';
$string['qualitydim'] = 'Diminished';
$string['qualitymaj'] = 'Major';
$string['qualitymin'] = 'Minor';
$string['qualityper'] = 'Perfect';
$string['questionoptions'] = 'Question options';
$string['questiontext'] = 'Question text';
$string['questiontext_chord_aural_identify'] = 'Listen and identify the root and quality of the chord';
$string['questiontext_chord_aural_write'] = 'Listen and notate the chord';
$string['questiontext_chordprogression_write'] = 'Listen and notate the chord progression';
$string['questiontext_chordquality_identify'] = 'Identify the root and quality of the following chord';
$string['questiontext_chordquality_write'] = 'Enter the following chord';
$string['questiontext_harmonicfunction_identify'] = 'Identify the following harmonic function';
$string['questiontext_harmonicfunction_write'] = 'Enter the following harmonic function';
$string['questiontext_help'] = "This field isn't required. If left empty, a question text
 appropriate for the given music question type will be automatically displayed within
 activities. If you do enter text in this field, it will replace the automatically
 generated question text.";
$string['questiontext_interval_identify'] = 'Identify the following interval';
$string['questiontext_interval_write_above'] = 'Enter the following interval <b>above</b> the given note';
$string['questiontext_interval_write_below'] = 'Enter the following interval <b>below</b> the given note';
$string['questiontext_keyboard_input'] = 'Enter the following note on the keyboard';
$string['questiontext_keyboard_input_notes'] = 'Enter the following notes on the keyboard';
$string['questiontext_keysignature_identify_major'] = 'Determine the major key represented by the
 following key signature';
$string['questiontext_keysignature_identify_minor'] = 'Determine the minor key represented by the
 following key signature';
$string['questiontext_keysignature_write'] = 'Enter the following key signature';
$string['questiontext_melody_write'] = 'Listen and notate the melody';
$string['questiontext_note_aural_identify'] = 'Listen and identify the note';
$string['questiontext_note_aural_write'] = 'Listen and notate the note';
$string['questiontext_note_identify'] = 'Identify the following note';
$string['questiontext_note_write'] = 'Enter the following note';
$string['questiontext_polyphony_write'] = 'Listen and notate all voices of the polyphony';
$string['questiontext_rhythm_write'] = 'Listen and notate the rhythm';
$string['questiontext_scale_identify'] = 'Identify the following scale';
$string['questiontext_scale_write'] = 'Write the following scale in ascending direction';
$string['questiontext_scale_write_melodic'] = 'Write the following scale in both ascending and
     descending directions';
$string['questiontext_score_analysis'] = 'Analyse the marked passages in the score.';
$string['questiontext_score_match'] = 'Match each audio clip to the correct part of the score.';
$string['randomexamples'] = 'Custom examples (one per line)';
$string['randomexamples_chordprogression'] = 'Custom examples for chord progression dictation';
$string['randomexamples_chordprogression_help'] = '<p>Enter one chord progression example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use canonical tokens or the supported ABC notation subset, for example <code>C4+E4+G4:q,F4+A4+C5:q,G4+B4+D5:q,C4+E4+G4:q</code> or <code>[CEG] [DFA] [EGB] [CEG]</code>. Join chord notes with <code>+</code>, separate events with commas and follow a chord or <code>R</code> rest with <code>:</code> and a duration. Each chord must contain at least one note. The progression must fill the configured time signature and number of measures.</p><p>ABC notation uses note letters, rests (<code>z</code>/<code>x</code>), accidentals (<code>^</code>, <code>_</code>, <code>=</code>), octave markers (<code>,</code> and <code>\'</code>), durations, dots, barlines, tuplets and bracketed chords (<code>[CEG]</code>). Uppercase letters start at C4 and lowercase letters at C5; bars are ignored for length checks. For a one-line ABC example, put at most one leading <code>L:</code> header and write accidentals explicitly.</p>';
$string['randomexamples_chordquality'] = 'Custom examples for chord quality questions';
$string['randomexamples_chordquality_help'] = '<p>Enter one chord example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use space-separated <code>key=value</code> pairs with the fields <code>clef</code>, <code>root</code> and <code>quality</code>, for example <code>clef=treble root=Eb quality=minor</code>. Clefs: treble, bass, alto or tenor. The root has no register and uses an optional accidental: <code>n</code> (natural), <code>#</code> (sharp), <code>b</code> (flat), <code>x</code> (double sharp) or <code>bb</code> (double flat). Qualities: major, minor, augmented or diminished. The chord must be buildable on the root.</p>';
$string['randomexamples_generic'] = 'Custom examples';
$string['randomexamples_generic_help'] = '<p>Enter one complete example per line. Blank lines and lines starting with <code>#</code> are ignored. Leave the field empty to use normal random generation. When valid examples are entered, one is chosen at random for each attempt and kept for the whole attempt.</p>';
$string['randomexamples_harmonicfunction'] = 'Custom examples for harmonic function writing';
$string['randomexamples_harmonicfunction_help'] = '<p>Enter one harmonic function example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use space-separated <code>key=value</code> pairs with <code>clef</code>, <code>key</code> and <code>hf</code>, for example <code>clef=treble key=CnM hf=V7/ii</code>. The key is a tonic letter, accidental (<code>n</code>, <code>#</code> or <code>b</code>) and mode (<code>M</code> or <code>m</code>), for example CnM or Anm. The combined <code>hf</code> value is a primary Roman numeral, optional inversion or extension and optional <code>/</code> secondary tonic (for example I, V7, ii6, V65/V or Gr). Root position has no inversion suffix and no secondary tonic has no slash.</p><p>You can also use the separate fields <code>hfprimary</code>, <code>hfinvext</code> and <code>hfsecondary</code>; use <code>r</code> or empty for root position and <code>none</code> or empty for no secondary tonic. The function must be supported in the chosen key.</p>';
$string['randomexamples_harmonicfunctionidentify'] = 'Custom examples for harmonic function identification';
$string['randomexamples_harmonicfunctionidentify_help'] = '<p>Enter one harmonic function example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use space-separated <code>key=value</code> pairs with <code>clef</code>, <code>key</code> and <code>hf</code>, for example <code>clef=treble key=CnM hf=V7/ii</code>. The key is a tonic letter, accidental (<code>n</code>, <code>#</code> or <code>b</code>) and mode (<code>M</code> or <code>m</code>). The combined <code>hf</code> value is a primary Roman numeral, optional inversion or extension and optional <code>/</code> secondary tonic (for example I, V7, ii6, V65/V or Gr). Root position has no inversion suffix and no secondary tonic has no slash.</p><p>You can also use the separate fields <code>hfprimary</code>, <code>hfinvext</code> and <code>hfsecondary</code>; use <code>r</code> or empty for root position and <code>none</code> or empty for no secondary tonic. For identification, the function type must be among the selected random harmonic-function types, because those types are also used for the answer menu.</p>';
$string['randomexamples_insert'] = 'Insert example';
$string['randomexamples_interval'] = 'Custom examples for interval questions';
$string['randomexamples_interval_help'] = '<p>Enter one interval example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use space-separated <code>key=value</code> pairs with <code>clef</code>, <code>direction</code>, <code>quality</code>, <code>size</code> and <code>note</code>, for example <code>clef=treble direction=above quality=P size=5 note=C4</code>. Clefs: treble, bass, alto or tenor. Direction is above or below; quality is M, m, P, A or D; size is 1 to 13. The note uses a letter, optional accidental (<code>n</code>, <code>#</code>, <code>b</code>, <code>x</code> or <code>bb</code>) and register, for example F#3. The interval must exist on the given note and both notes must fit in the staff.</p>';
$string['randomexamples_keyboard'] = 'Custom examples for keyboard input questions';
$string['randomexamples_keyboard_help'] = '<p>Enter one note example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use <code>note=...</code>, for example <code>note=C#4</code>. No clef is used. The note uses a letter, optional accidental (<code>n</code>, <code>#</code>, <code>b</code>, <code>x</code> or <code>bb</code>) and register, and must lie inside the supported piano keyboard range. If <strong>Include alterations</strong> is disabled, the note must be natural.</p>';
$string['randomexamples_keysignature'] = 'Custom examples for key signature questions';
$string['randomexamples_keysignature_help'] = '<p>Enter one key signature example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use space-separated <code>key=value</code> pairs with <code>clef</code> and <code>key</code>, for example <code>clef=treble key=GnM</code>. Clefs: treble, bass, alto or tenor. Write the key as a tonic letter, accidental (<code>n</code>, <code>#</code> or <code>b</code>) and mode (<code>M</code> or <code>m</code>), for example CnM, F#M, Anm or Bbm. The key must be valid.</p>';
$string['randomexamples_melody'] = 'Custom examples for melody dictation';
$string['randomexamples_melody_help'] = '<p>Enter one melody example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use canonical melody tokens or the supported ABC notation subset, for example <code>C4:q,D4:q,E4:q,F4:q</code> or <code>L:1/4 C D E z</code>. A canonical event is a note or <code>R</code> for a rest, followed by <code>:</code> and a duration; durations are w, h, q, e, s with optional dots and tuplet suffixes. The melody must fill the configured time signature and number of measures and use only allowed note lengths.</p><p>ABC notation uses note letters, rests (<code>z</code>/<code>x</code>), accidentals (<code>^</code>, <code>_</code>, <code>=</code>), octave markers (<code>,</code> and <code>\'</code>), durations, dots, barlines and tuplets. Uppercase letters start at C4 and lowercase letters at C5; bars are ignored for length checks. For a one-line ABC example, put at most one leading <code>L:</code> header and write accidentals explicitly.</p>';
$string['randomexamples_note'] = 'Custom examples for note questions';
$string['randomexamples_note_help'] = '<p>Enter one note example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use space-separated <code>key=value</code> pairs with <code>clef</code> and <code>note</code>, for example <code>clef=treble note=F#3</code>. Clefs: treble, bass, alto, tenor or grand staff (<code>clef=grandstaff</code>). The note uses a letter, optional accidental (<code>n</code>, <code>#</code>, <code>b</code>, <code>x</code> or <code>bb</code>) and register, and must fit in the chosen clef. If <strong>Include alterations</strong> is disabled, the note must be natural; the register is still required when register is not graded.</p>';
$string['randomexamples_polyphony'] = 'Custom examples for polyphonic dictation';
$string['randomexamples_polyphony_help'] = '<p>Enter one polyphonic example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Write each voice using canonical melody tokens and separate voices with <code>|</code> so the whole example stays on one line, for example <code>C4:q,D4:q,E4:q,F4:q|C4:h,E4:h</code>. Two to eight voices are supported. Each voice must fill the configured time signature and number of measures. ABC notation is not accepted for polyphonic examples; use canonical melody tokens such as <code>C4:q</code> and rests such as <code>R:q</code>.</p>';
$string['randomexamples_rhythm'] = 'Custom examples for rhythm dictation';
$string['randomexamples_rhythm_help'] = '<p>Enter one rhythm example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use canonical rhythm tokens or the supported ABC notation subset, for example <code>q,q,q,q</code> or <code>L:1/4 C D E z</code>. Canonical tokens are duration values w, h, q, e, s with optional dots and tuplet suffixes; prefix a token with <code>r</code> for a rest. The rhythm must fill the configured time signature and number of measures and use only allowed note lengths.</p><p>ABC notation uses note letters, rests (<code>z</code>/<code>x</code>), durations, dots, barlines and tuplets. Bars are ignored for length checks. For a one-line ABC example, put at most one leading <code>L:</code> header.</p>';
$string['randomexamples_scale'] = 'Custom examples for scale writing';
$string['randomexamples_scale_help'] = '<p>Enter one scale example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use space-separated <code>key=value</code> pairs with <code>clef</code>, <code>tonic</code> and <code>scaletype</code>, for example <code>clef=treble tonic=C4 scaletype=major</code>. Clefs: treble, bass, alto or tenor. Scale types: major, natural, harmonic or melodic. The tonic uses a letter, optional accidental and register, must be valid for the scale type, and both the tonic and the top note of the scale must fit in the staff.</p>';
$string['randomexamples_scaleidentify'] = 'Custom examples for scale identification';
$string['randomexamples_scaleidentify_help'] = '<p>Enter one scale example per line. Blank lines and lines starting with <code>#</code> are ignored. If at least one valid line is entered, one line is chosen at random for each attempt and kept for the whole attempt; normal random generation and the selection lists are not used to choose it, but keep at least one option selected in each list in case you clear this field. Invalid lines are rejected when saving, and stored invalid examples fall back to normal generation.</p><p>Use space-separated <code>key=value</code> pairs with <code>clef</code>, <code>tonic</code> and <code>scaletype</code>, for example <code>clef=treble tonic=C4 scaletype=major</code>. Clefs: treble, bass, alto or tenor. Scale types: major, natural, harmonic or melodic. The tonic uses a letter, optional accidental and register; the tonic and top note must fit in the staff, and the tonic must be valid for the scale type. For identification, the scale type must also be one of the possible scale responses selected in Answer options.</p>';
$string['randomquestion_explanation'] = 'Moodle generates a new example from the options below each time a new question attempt starts. The generated example stays the same for that attempt.';
$string['reference'] = 'Reference note';
$string['reference_help'] = 'A single note (for example "C4" or "F#4") used to establish the key.
 For melody dictation it is pre-filled as the first note of the student answer, using the duration
 of the correct first note. For chord progression dictation it is pre-filled as the first note of
 the opening chord, so the student only has to add the remaining chord tones. The correct material
 should therefore contain this note at the start. For other question types it is played before the
 material. Leave empty for no reference note.';
$string['repair_chord_from_text'] = 'chord from question text';
$string['repair_col_attempts'] = 'Attempts';
$string['repair_col_confidence'] = 'Confidence';
$string['repair_col_id'] = 'Question id';
$string['repair_col_name'] = 'Name';
$string['repair_col_notes'] = 'Recovered / defaulted';
$string['repair_col_status'] = 'Result';
$string['repair_col_subtype'] = 'Subtype';
$string['repair_col_text'] = 'Stored question text';
$string['repair_confidence_high'] = 'High';
$string['repair_confidence_tentative'] = 'Tentative';
$string['repair_confidence_unrecoverable'] = 'Unrecoverable';
$string['repair_function_defaulted'] = 'harmonic function defaulted';
$string['repair_function_from_text'] = 'key and harmonic function from question text';
$string['repair_givennote_defaulted'] = 'given note defaulted (not in text)';
$string['repair_interval_defaulted'] = 'interval defaulted';
$string['repair_interval_from_text'] = 'interval from question text';
$string['repair_key_defaulted'] = 'key defaulted';
$string['repair_key_from_text'] = 'key from question text';
$string['repair_no_text'] = 'no stored question text or attempt data';
$string['repair_note_from_text'] = 'note from question text';
$string['repair_note_unparsed'] = 'could not parse the note';
$string['repair_nothingwritten'] = 'Nothing was written (dry run).';
$string['repair_prompt_defaulted'] = 'prompt parameters defaulted (not in text)';
$string['repair_scale_from_text'] = 'scale from question text';
$string['repair_source_attempt'] = 'exact options XML from attempt state';
$string['repair_status_none'] = 'Not written';
$string['repair_status_skipped'] = 'Skipped';
$string['repair_status_written'] = 'Repaired';
$string['repair_unrecognised_text'] = 'question text found but subtype could not be inferred';
$string['repair_unrecoverable'] = 'no usable question text or attempt data';
$string['repairapply'] = 'Repair high-confidence questions';
$string['repairdryrun'] = 'Preview';
$string['repairincludetentative'] = 'Also include low-confidence reconstructions';
$string['repairmissingoptions'] = 'Music theory – repair missing question options';
$string['repairmissingoptions_intro'] = 'Some music theory questions have no stored option row (for example questions imported from an older version, or after the plugin table was recreated). This tool tries to rebuild them from data that still exists in the database (question text or attempt data). The "Stored question text" and "Attempts" columns show what is available: if both are empty, the original material is not in the database and the question can only be restored by re-importing the original XML file (Question bank → Import). Review the preview before applying: low-confidence reconstructions use defaults for the prompt.';
$string['repairnothing'] = 'No music theory questions are missing their option row.';
$string['repairwritten'] = 'Repair complete: {$a} option row(s) written.';
$string['replaylimit'] = 'Replay limit';
$string['replaylimit_help'] = 'The maximum number of times the exercise material may be
 replayed in an attempt. Use 0 for unlimited replays.';
$string['rests_many'] = 'Many rests';
$string['rests_none'] = 'No rests';
$string['rests_preset'] = 'Use preset';
$string['rests_some'] = 'Some rests';
$string['rhythmanswer'] = 'Rhythm';
$string['rhythmanswer_help'] = 'The correct rhythm, entered as a comma separated list of duration
 tokens: w (whole), h (half), q (quarter), e (eighth), s (sixteenth), an optional trailing dot for
 dotted values, and an "r" prefix for rests. A tuplet suffix "*num/den" scales the written value by
 num/den, so "e*2/3" is a triplet eighth and "q*3/2" is a duplet quarter. For example "q,q.,re,h".
 Student answers are graded on note onsets only: each note is understood to last until the next
 onset and the final note to the end of the last measure, so the exact durations and rests used do
 not affect the grade.';
$string['rhythmmeasures'] = 'Number of measures';
$string['rhythmtimesig'] = 'Time signature';
$string['rootposition'] = '[root]';
$string['scale_write_questionastext'] = 'Scale answer entry';
$string['scale_write_questionastext_help'] = '<p>Enter a comma-separated list of notes, including
 the specified tonic, without spaces, using the following syntax:</p><p>[Uppercase letter name]
 [Accidental ("n" = natural, "#" = sharp, "b" = flat, "x" = double-sharp, "bb" = double-flat)]
 [Register (a digit between 2 and 6, following the scientific pitch notation)], ... </p>
 <p>Random example: <b>Tonic = An4 answer=>An4,Bb4,C#5,D#5,E#5,F#5,G#5,An5</b></p>';
$string['scale_write_questionasui'] = 'Scale answer entry';
$string['scale_write_questionasui_help'] = '<p>Enter notes by clicking on the staff, after selecting
 the type of accidental in the right-hand toolbar. To delete a note, click on it again.</p>
 <p>Note that accidentals carry over to subsequent notes.</p>';
$string['scaletype'] = 'Scale type';
$string['scaletype-random'] = 'Scale types to include';
$string['scaletype-random_help'] = 'Select one or more scale types. Each time a new question attempt starts, Moodle chooses a scale type from this list.';
$string['scaletype_harmonic'] = 'Harmonic minor';
$string['scaletype_major'] = 'Major';
$string['scaletype_melodic'] = 'Melodic minor';
$string['scaletype_natural'] = 'Natural minor';
$string['score'] = 'Musical score';
$string['score_abc_error'] = 'The ABC score could not be rendered. Check the notation.';
$string['score_add_task'] = 'Add task group';
$string['score_answer'] = 'Answer';
$string['score_answer_select'] = 'Dropdown';
$string['score_answer_text'] = 'Text';
$string['score_clear_marks'] = 'Clear marks';
$string['score_editor_instructions'] = 'Paste ABC, render the score, add task groups, then click notes to mark them. In interval mode, click two notes.';
$string['score_interval_second'] = 'Click the second note to finish the interval.';
$string['score_mark_correct'] = 'Correct answer';
$string['score_mark_delete'] = 'Delete mark';
$string['score_mark_mode'] = 'Mark notes';
$string['score_mark_unresolved'] = 'This mark could not be located in the score.';
$string['score_marks'] = 'Marks';
$string['score_mode_chord'] = 'Chord';
$string['score_mode_interval'] = 'Interval';
$string['score_mode_note'] = 'Note';
$string['score_mode_rhythm'] = 'Rhythm';
$string['score_no_tasks'] = 'Add a task group, then click notes in the score to create marks.';
$string['score_play'] = 'Play score';
$string['score_remove_task'] = 'Remove task group';
$string['score_render'] = 'Render score';
$string['score_render_required'] = 'Click "Render score" to apply the ABC changes.';
$string['score_stop'] = 'Stop';
$string['score_task_answer_type'] = 'Answer type';
$string['score_task_choices'] = 'Answer choices (one per line)';
$string['score_task_colour'] = 'Colour';
$string['score_task_default'] = 'Task';
$string['score_task_groups'] = 'Task groups';
$string['score_task_kind'] = 'Mark type';
$string['score_task_prompt'] = 'Task prompt';
$string['score_task_shuffle'] = 'Shuffle answers for students';
$string['score_unresolved'] = 'Some marks could not be located in the edited ABC. Re-mark or delete them before saving.';
$string['scoreabc'] = 'ABC score';
$string['scoreabc_help'] = 'Paste the complete ABC notation for the score. Full ABC is rendered by abcjs, including grand staff, voices, key and time signatures, chords, beams and slurs.';
$string['scorematch_addclip'] = 'Add audio clip';
$string['scorematch_addoption'] = 'Add score option';
$string['scorematch_addregion'] = 'Add region';
$string['scorematch_audio'] = 'Audio source';
$string['scorematch_audiomode'] = 'Audio source';
$string['scorematch_audiomode_measure'] = 'Measure range';
$string['scorematch_audiomode_region'] = 'Score region';
$string['scorematch_audioregion'] = 'Region';
$string['scorematch_clear'] = 'Clear';
$string['scorematch_clip'] = 'Clip';
$string['scorematch_clipn'] = 'Clip {$a}';
$string['scorematch_clips'] = 'Audio clips';
$string['scorematch_correcttargets'] = 'Correct targets';
$string['scorematch_dropclips'] = 'Drop clips here';
$string['scorematch_drophere'] = 'Drop here';
$string['scorematch_editor_instructions'] = 'Render the score, define regions or options, then add audio clips and choose their correct targets.';
$string['scorematch_finishregion'] = 'Finish region';
$string['scorematch_from'] = 'From measure';
$string['scorematch_label'] = 'Label';
$string['scorematch_matched'] = 'matched';
$string['scorematch_matchedto'] = 'Matched to {$a}';
$string['scorematch_noregions'] = 'Add a region first.';
$string['scorematch_optionabc'] = 'Score option ABC';
$string['scorematch_options'] = 'Score options';
$string['scorematch_pendingregion'] = 'Click notes/chords to add or remove them, then click Finish region.';
$string['scorematch_play'] = 'Play';
$string['scorematch_played'] = 'Played';
$string['scorematch_regionmeasure'] = 'Measure region';
$string['scorematch_regions'] = 'Score regions';
$string['scorematch_regiontargets'] = 'Note/chord region';
$string['scorematch_replaylimit'] = 'Replay limit';
$string['scorematch_selected'] = 'Selected';
$string['scorematch_shuffleoptions'] = 'Shuffle score options';
$string['scorematch_shuffleprompts'] = 'Shuffle clip order';
$string['scorematch_stop'] = 'Stop';
$string['scorematch_to'] = 'To measure';
$string['scorematch_unassigned'] = 'Unassigned';
$string['scorematchabc'] = 'Displayed score (ABC)';
$string['scorematchabc_help'] = 'Paste the full ABC score shown to students. Audio is always derived from this displayed material.';
$string['scorematchmode'] = 'Matching mode';
$string['scorematchmode_options'] = 'Several scores: choose the matching excerpt';
$string['scorematchmode_single'] = 'One score: match clips to regions';
$string['section_advanced'] = 'Advanced options';
$string['section_answeroptions'] = 'Answer options';
$string['section_answerrequirements'] = 'Answer requirements';
$string['section_display'] = 'Student display';
$string['section_generate'] = 'Generate material';
$string['section_grading'] = 'Grading';
$string['section_material'] = 'Musical material';
$string['section_preview'] = 'Example generated question';
$string['section_randomexamples'] = 'Custom examples';
$string['section_randomoptions'] = 'Random options';
$string['section_task'] = 'Task';
$string['selectakey'] = 'Select a key';
$string['selectanoption'] = 'Select';
$string['selectaquality'] = 'Select a quality';
$string['selectasize'] = 'Select a size';
$string['showfirstnote'] = 'Display the first note (or chord)';
$string['showfirstnote_help'] = 'If enabled, the first note of a melody dictation, the first chord of a chord progression dictation, or the first event of each voice in a polyphonic dictation is pre-filled in the editor. This gives students who do not have absolute pitch a starting reference. The pre-filled event is part of the answer and can still be edited.';
$string['size-random'] = 'Interval sizes to include';
$string['size-random_help'] = 'Select one or more interval sizes. Each time a new question attempt starts, Moodle chooses a valid quality and size combination from the selected lists.';
$string['size10'] = 'tenth';
$string['size11'] = 'eleventh';
$string['size12'] = 'twelfth';
$string['size13'] = 'thirteenth';
$string['size2'] = 'second';
$string['size3'] = 'third';
$string['size4'] = 'fourth';
$string['size5'] = 'fifth';
$string['size6'] = 'sixth';
$string['size7'] = 'seventh';
$string['size8'] = 'octave';
$string['size9'] = 'ninth';
$string['solfege_a'] = 'La';
$string['solfege_b'] = 'Si';
$string['solfege_c'] = 'Do';
$string['solfege_d'] = 'Re';
$string['solfege_e'] = 'Mi';
$string['solfege_f'] = 'Fa';
$string['solfege_g'] = 'Sol';
$string['studentinstrument'] = 'Let students choose the instrument';
$string['studentinstrument_help'] = 'If enabled, students can pick the playback instrument for
 this question. Otherwise the instrument configured below is used.';
$string['tempo'] = 'Tempo (BPM)';
$string['tenor'] = 'Tenor';
$string['timesig'] = 'Time signature';
$string['timesig_help'] = 'Enter a time signature as numerator/denominator, for example 4/4, 7/8 or 2/3. Supported denominators are 1, 2, 3, 4, 6, 8, 12 and 16.';
$string['tonic'] = 'Tonic';
$string['treble'] = 'Treble';
$string['updatemusicqtype'] = 'Update options';
$string['useembeddedaudio'] = 'Use audio embedded in the question text';
$string['useembeddedaudio_help'] = 'If enabled, generated question prompt playback is hidden. Insert an MP3 player into the question text with the editor so students hear that recording instead. Answer playback remains available.';
$string['validation_alloweddurationsrequired'] = 'Select at least one allowed note length.';
$string['validation_chordqualityrandomrequired'] = 'Select at least one chord quality.';
$string['validation_clefrandomrequired'] = 'Select at least one clef.';
$string['validation_directionrandomrequired'] = 'Select at least one direction.';
$string['validation_harmonicfunctionnotsupported'] = 'This harmonic function is not supported or is invalid.';
$string['validation_harmonicfunctiontypenotselected'] = 'The function type for the specified harmonic function must be selected.';
$string['validation_harmonicfunctiontyperequired'] = 'Select at least one harmonic function category.';
$string['validation_hfidentifyresponsetypesrequired'] = 'Select at least one harmonic function category for the answer menu.';
$string['validation_interval_novalidcombo'] = 'The selected possible qualities and sizes do not
 produce at least one valid interval.';
$string['validation_intervaloutsidestaff'] = "The given note's register produces an interval that
 doesn't fit within the staff in the given clef.";
$string['validation_invalidchordquality'] = 'This type of chord cannot be built on the specified root.';
$string['validation_invalidinterval_above'] = 'This interval cannot be written above the given note.';
$string['validation_invalidinterval_below'] = 'This interval cannot be written below the given note.';
$string['validation_moderandomrequired'] = 'Select at least one mode.';
$string['validation_noteoutsidekeyboard'] = 'This note is outside the range of the piano keyboard.';
$string['validation_noteoutsidestaff'] = "This note's register doesn't fit within the staff
 in the specified clef.";
$string['validation_possiblescalesrequired'] = 'Select at least one scale type for the answer menu.';
$string['validation_possiblescaletypenotselected'] = 'The scale type for the specified type of scale must be selected.';
$string['validation_possiblescaletypesnotselected_random'] = 'The possible scale types in the response
 must include all possible scale types in the question.';
$string['validation_qualitymismatch'] = 'This combination of interval size and quality is invalid.';
$string['validation_qualityrandomrequired'] = 'Select at least one interval quality.';
$string['validation_samestaticandgivennote'] = 'The given note and the answer cannot correspond to the same key on the keyboard.';
$string['validation_scale_invalidtonic'] = 'Invalid tonic for the specified type of scale.';
$string['validation_scaleoutsidestaff'] = "The given tonic's register produces a scale that doesn't
 fit within the staff in the given clef.";
$string['validation_scaletyperandomrequired'] = 'Select at least one scale type.';
$string['validation_sizerandomrequired'] = 'Select at least one interval size.';
$string['validationerror_abc_invalid'] = 'The ABC notation could not be parsed.';
$string['validationerror_chordprogression_invalidsyntax'] = 'Invalid chord progression. Use the
 editor to build the progression.';
$string['validationerror_chordquality_identify'] = 'Incomplete answer. The letter, accidental and chord quality must be selected.';
$string['validationerror_compositionkeymode'] = 'Please choose a valid key.';
$string['validationerror_compositionmeasures'] = 'The number of measures must be between 1 and 8.';
$string['validationerror_compositionpreset'] = 'Please choose a valid difficulty preset.';
$string['validationerror_compositionvoices'] = 'Please choose between two and four voices.';
$string['validationerror_durationscannotfill'] = 'The selected note lengths cannot fill the requested measures in the chosen time signature. Add or remove lengths so that the measures can be completed.';
$string['validationerror_durationsnotallowed'] = 'The material uses note lengths that are not in the allowed list. Either change the material or add the missing note lengths to the allowed list.';
$string['validationerror_empty'] = 'No answer was provided.';
$string['validationerror_harmonicfunction_identify'] = 'Incomplete answer. All dropdown menus must be selected.';
$string['validationerror_interval_identify'] = 'Incomplete answer. Both the quality and the size
 must be selected.';
$string['validationerror_invalidsyntax'] = 'Invalid answer syntax.';
$string['validationerror_keyboard_note_count'] = 'Enter exactly {$a} note(s).';
$string['validationerror_keyboardmode'] = 'Select a valid keyboard answer mode.';
$string['validationerror_keyboardnotes_duplicate'] = 'The chord answer cannot contain duplicate keys.';
$string['validationerror_keyboardnotes_empty'] = 'Enter at least one answer note.';
$string['validationerror_keyboardnotes_invalid'] = 'Answer notes must use canonical names such as C4, F#4 or Bb3.';
$string['validationerror_keyboardnotes_range'] = 'One or more answer notes are outside the piano keyboard range.';
$string['validationerror_melody_invalidsyntax'] = 'Invalid melody. Use the editor to build the melody.';
$string['validationerror_missing_subtype'] = 'The question subtype is missing, so the question options cannot be saved.';
$string['validationerror_note_identify'] = 'Incomplete answer. The letter name, accidental
 and register must be selected.';
$string['validationerror_note_identify_ltr_acc'] = 'Incomplete answer. Both the letter name and accidental
 must be selected.';
$string['validationerror_note_identify_ltr_reg'] = 'Incomplete answer. Both the letter name and register
 must be selected.';
$string['validationerror_notewrite_twonotesingrandstaff'] = 'Two notes were entered. Please enter only one note.';
$string['validationerror_polyphony_invalidsyntax'] = 'Invalid polyphonic material. Enter at least
 two valid voices, one per line, using the melody format.';
$string['validationerror_polyphony_toomanyvoices'] = 'Too many voices. A maximum of eight voices is supported.';
$string['validationerror_randomexamples_alteration'] = 'The note "{$a}" has an alteration, but Include alterations is disabled for this question. Use a natural note or enable alterations.';
$string['validationerror_randomexamples_chord'] = 'The chord "{$a}" cannot be built on that root.';
$string['validationerror_randomexamples_duplicatekey'] = 'The field "{$a}" appears more than once.';
$string['validationerror_randomexamples_duration'] = 'The material uses the note length "{$a}", which is not in the allowed note lengths.';
$string['validationerror_randomexamples_format'] = 'Use space-separated key=value pairs, for example: clef=treble note=F#3. See the Custom examples help for the fields for this question type.';
$string['validationerror_randomexamples_hfconflict'] = 'Use either hf=... or hfprimary/hfinvext/hfsecondary, not both.';
$string['validationerror_randomexamples_hfresponse'] = 'The harmonic function type "{$a}" is not among the selected harmonic-function types.';
$string['validationerror_randomexamples_intervalbuild'] = 'The interval {$a->interval} cannot be built {$a->direction} {$a->note}.';
$string['validationerror_randomexamples_intervalstaff'] = 'The interval {$a} does not fit in the selected clef staff.';
$string['validationerror_randomexamples_invalidchordquality'] = 'Invalid chord quality "{$a}". Use major, minor, augmented or diminished.';
$string['validationerror_randomexamples_invalidclef'] = 'Invalid clef "{$a}". Use treble, bass, alto, tenor or grand staff where supported.';
$string['validationerror_randomexamples_invaliddirection'] = 'Invalid direction "{$a}". Use above or below.';
$string['validationerror_randomexamples_invalidhf'] = 'Invalid harmonic function "{$a}". Use a supported Roman-numeral function such as I, V7, ii6, V65/V or Gr.';
$string['validationerror_randomexamples_invalidinterval'] = 'Invalid interval "{$a}". Use a valid quality (M, m, P, A or D) and size (1 to 13).';
$string['validationerror_randomexamples_invalidkey'] = 'Invalid key "{$a}". Use a tonic letter, accidental (n, # or b) and mode (M or m), for example GnM or Bbm.';
$string['validationerror_randomexamples_invalidnote'] = 'Invalid note "{$a}". Use a letter, optional accidental (n, #, b, x or bb) and register, for example F#3.';
$string['validationerror_randomexamples_invalidpitch'] = 'Invalid pitch "{$a}". Use a letter and optional accidental (n, #, b, x or bb), for example Eb.';
$string['validationerror_randomexamples_invalidscaletype'] = 'Invalid scale type "{$a}". Use major, natural, harmonic or melodic.';
$string['validationerror_randomexamples_invalidtype'] = 'Custom examples are not supported for the question subtype "{$a}".';
$string['validationerror_randomexamples_line'] = 'Line {$a->line}: {$a->message}';
$string['validationerror_randomexamples_material'] = 'The material could not be parsed. Use canonical tokens or the supported ABC notation; see the Custom examples help.';
$string['validationerror_randomexamples_measures'] = 'The material must fill {$a->measures} measure(s) of {$a->timesig}.';
$string['validationerror_randomexamples_missingfield'] = 'Missing required field "{$a}".';
$string['validationerror_randomexamples_noteoutside'] = 'The note "{$a}" does not fit in the selected clef staff.';
$string['validationerror_randomexamples_noteoutsidekeyboard'] = 'The note "{$a}" is outside the supported piano keyboard range.';
$string['validationerror_randomexamples_polyphonytoomany'] = 'A polyphonic example can contain at most eight voices.';
$string['validationerror_randomexamples_polyphonyvoice'] = 'Voice {$a} could not be parsed. Use canonical melody tokens in every voice.';
$string['validationerror_randomexamples_polyphonyvoices'] = 'A polyphonic example needs at least two voices separated by "|".';
$string['validationerror_randomexamples_scaleresponse'] = 'The scale type "{$a}" is not one of the possible scale responses.';
$string['validationerror_randomexamples_scalestaff'] = 'The scale built on "{$a}" does not fit in the selected clef staff.';
$string['validationerror_randomexamples_scaletonic'] = 'The tonic "{$a}" is not valid for the selected scale type.';
$string['validationerror_randomexamples_unknownkey'] = 'Unknown field "{$a}".';
$string['validationerror_rhythm_invalidsyntax'] = 'Invalid rhythm. Use the editor to build the rhythm.';
$string['validationerror_scale_identify'] = 'Incomplete answer. All dropdown menus must be selected.';
$string['validationerror_scale_incomplete'] = 'Incomplete answer. A total of 8 notes is required,
 including the given tonic.';
$string['validationerror_scale_incomplete_melodic'] = 'Incomplete answer. A total of 15 notes is
 required, including the given tonic.';
$string['validationerror_scoreabc_empty'] = 'Please provide an ABC score.';
$string['validationerror_scoreabc_invalid'] = 'The ABC score could not be rendered. Please correct it and render it again.';
$string['validationerror_scoreanalysis_invalid'] = 'The answer data is invalid.';
$string['validationerror_scoreanalysis_missing'] = 'Please answer every mark: {$a}.';
$string['validationerror_scoremark_choice'] = 'A correct answer is not one of the dropdown choices.';
$string['validationerror_scoremark_correct'] = 'Every mark needs a correct answer.';
$string['validationerror_scoremark_invalid'] = 'One or more marks are missing a target.';
$string['validationerror_scorematch_audio'] = 'Every clip needs a valid audio source.';
$string['validationerror_scorematch_correct'] = 'Every clip needs at least one correct target.';
$string['validationerror_scorematch_duplicate'] = 'Each region or score option can be used only once.';
$string['validationerror_scorematch_duplicateid'] = 'The score-matching data contains duplicate IDs.';
$string['validationerror_scorematch_invalid'] = 'The score-matching data is invalid. Please re-render and try again.';
$string['validationerror_scorematch_missing'] = 'Please match every clip: {$a}.';
$string['validationerror_scorematch_mode'] = 'Please choose a valid matching mode.';
$string['validationerror_scorematch_options'] = 'Please add at least two score options.';
$string['validationerror_scorematch_prompts'] = 'Please add at least one audio clip.';
$string['validationerror_scorematch_range'] = 'Every measure region needs a valid measure range.';
$string['validationerror_scorematch_regions'] = 'Please add at least one score region.';
$string['validationerror_scorematch_targets'] = 'Every note/chord region needs at least one target.';
$string['validationerror_scoretask_answertype'] = 'Every task group needs a valid answer type.';
$string['validationerror_scoretask_choices'] = 'Dropdown tasks need at least one answer choice.';
$string['validationerror_scoretask_colour'] = 'Every task group needs a valid colour.';
$string['validationerror_scoretask_marks'] = 'Every task group needs at least one mark.';
$string['validationerror_scoretask_prompt'] = 'Every task group needs a prompt.';
$string['validationerror_scoretasks_empty'] = 'Please add at least one task group with one mark.';
$string['validationerror_scoretasks_invalid'] = 'The task data is invalid. Please re-render the score and try again.';
$string['validationerror_timesig_invalid'] = 'Enter a valid time signature as numerator/denominator. Supported denominators are 1, 2, 3, 4, 6, 8, 12 and 16.';
$string['validationerror_whitespace'] = 'Invalid answer syntax: remove all spaces from your answer.';
$string['voice'] = 'Voice';
$string['zoom'] = 'Zoom';
$string['zoomreset'] = 'Reset';
