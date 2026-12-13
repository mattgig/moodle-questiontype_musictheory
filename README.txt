README file for the MUSIC THEORY question type

================================================================================

DESCRIPTION
-----------

This question type is meant for music theory instruction. It currently supports
the following exercises:

1) Note writing: The respondent is asked to enter a given note on the staff.
2) Note identification: The response is asked to identify a give note.
3) Keyboard Input: The respondent is asked to select a given key on the piano keyboard.
4) Key signature writing: The respondent is asked to enter a given key signature.
5) Key signature identification: The respondent is asked to identify a given major
or minor key signature.
6) Interval writing: The respondent is asked to enter a given interval above or
below a given note.
7) Interval identification: The respondent is asked to identify the quality and
size of a given interval.
8) Scale writing: The respondent is asked to enter a given scale.
9) Scale identification: The respondent is asked to identify a given scale.
10) Chord quality writing: Given a chord root and quality (e.g. 'G major', 'D minor'),
the respondent is asked to enter corresponding chord on the staff.
11) Chord quality identification: The respondent is asked to identify the quality
of a given chord (e.g. 'major', 'minor', etc.).
12) Harmonic function writing: The respondent is asked to enter a given harmonic
function in a given key (e.g. 'IV in D minor').
13) Harmonic function identification: The respondent is asked to identify the
harmonic function of a given chord in a given key.

In addition, ear-training variants play the exercise material through the
browser (offline Web Audio synthesis) instead of showing it as notation:

14) Note dictation: The respondent hears a note and notates it.
15) Note identification by ear: The respondent hears a note and identifies it.
16) Chord dictation: The respondent hears a chord and notates it.
17) Chord identification by ear: The respondent hears a chord and identifies it.
18) Rhythm dictation: The respondent hears a rhythm and notates it with a step editor.
19) Melody dictation: The respondent hears a melody and notates it with a note editor.
20) Chord progression dictation: The respondent hears a progression of block chords
(or a monophonic line) and notates it with a chord editor.
21) Polyphonic dictation: The respondent hears two or more simultaneous voices and
notates them together on a single staff, selecting which voice to edit.

22) Score analysis: The teacher pastes a full ABC score, creates one or more
coloured task groups, and marks notes, intervals, chords or rhythmic values.
Students answer dropdown or text questions in controls placed directly under
each mark. Answers are graded per mark, with all-or-nothing or partial credit.
Dropdown choices can optionally be shuffled for students, and the score can be
played back using the plugin's offline audio engine.

23) Score matching: Students hear one or more short clips taken from displayed
ABC material and match them to clearly labelled score regions. Each region is shown
with a letter and a thin coloured bracket above the staff. Clips are shuffled before
they are numbered. Clips, score options, tempo, instruments and per-clip replay limits are configurable. Clip audio can use a
measure range or a selected score region; region clips play exactly the selected
notes/chords with shortened gaps. Grading supports all-or-nothing or partial credit
by clip.

For melody, chord progression and polyphonic dictation, the question can
optionally display the first note (or first chord) in the editor. In polyphonic
dictation, the first event of each voice is pre-filled, so the opening chord is
shown when the voices begin together. This gives students who do not have
absolute pitch a starting reference; the pre-filled event is part of the answer
and can still be edited.

The optional reference note is pre-filled as the first note of the student's
answer for melody dictation (and as the first note of the opening chord for
chord progression dictation), using the correct first note's duration. It is
therefore part of the answer rather than a note before it.

Rhythm and melody dictation questions can restrict the note lengths offered to
students (whole, half, dotted values, eighths, sixteenths and triplets). This
simplifies the editor for beginners. Random rhythm and melody questions generate
material using only the selected lengths, and the selection is validated so that
it can fill the requested measures.

Rhythm, melody, chord progression and polyphony questions accept flexible time
signatures written as numerator/denominator (for example 7/8 or 2/3). Supported
denominators are 1, 2, 3, 4, 6, 8, 12 and 16.

Rhythm, melody and chord progression material can be entered either directly in
the token format or imported from a subset of ABC notation when the question is
saved.

The rhythm, melody, chord progression and polyphony editors share a compact
student card. A prominent Play button and the Graphical/ABC input-mode switch sit
on one row under the instruction, followed by slim duration and accidental
toolbars (icon buttons with tooltips) and a white score area with zoom. Undo,
Redo, Remove last and Clear sit under the score with the meter/beat readout, and
the playback row keeps the tempo and a prominent "My answer" button.

Clicking an existing note, rest or chord selects it without deleting it.
Duration, accidental and Note/Rest controls then edit the selection in place;
clicking a staff pitch inside the selected event replaces a note's pitch or
toggles a chord tone. The selection bar offers Move left/right, Insert
before/after, Delete and Done, and Ctrl+Z / Ctrl+Shift+Z undo and redo edits.
When a question is displayed read-only, the editing tools and selection actions
are hidden.

The rhythm, melody and chord progression editors beam eighth and sixteenth notes
following common-practice grouping and support tuplets (and other non-binary
durations) via a '*num/den' suffix on the duration token (for example 'e*2/3' for
a triplet eighth).

Rhythm dictation is graded on note onsets. Because the playback uses short
percussive clicks, the written duration of a note cannot be heard, so each note
is understood to last until the next onset and the final note to the end of the
last measure. Different but equally valid notations of the same heard rhythm
therefore receive the same grade.

Every exercise also offers "play my answer" and "play the correct answer". The
rhythm, melody and chord progression dictation questions can optionally play a
quiet metronome (accenting each downbeat) along with the material to help with
more complicated rhythms; this is enabled per question in the playback settings,
and students can turn it off with a "Metronome" checkbox when it is enabled. A
separate per-question option can play one bar of metronome as a count-in before
the material starts.

Interval questions can play the two notes of an interval either melodically (one
after another) or harmonically (together); the mode is chosen per question, and
the interval identification question also offers a "Play the interval" prompt.

The rhythm, melody and chord progression editors share a common transport
(mode switch, tempo, playback) and expose the musical material as ABC
notation. The ABC input is a fully keyboard-accessible route to entering the
material, and the canvas and status readouts carry ARIA roles and live regions.

When Javascript is enabled, answers are entered and displayed in an HTML5 graphical
user interface, using two separate Javascript components (Music Theory GUI and
Keyboard Input) packaged as AMD modules. The question type requires Javascript;
there is no non-Javascript fallback for answer entry.

Note, key signature, interval, scale, chord quality and harmonic function
writing/identification exercises, together with rhythm, melody, chord progression
and polyphony dictation, can also be configured so that a specific question is
randomly generated upon starting an activity. The randomization can be based on
a set of parameters configured when the question is created or edited. For
example, it is possible to configure an interval writing question so that it
asks for a perfect fifth above a randomly chosen given note. This randomization
process, configured during question creation, alleviates the need to create very
large question banks, and can be particularly useful for interval and
chord/harmonic function questions, given that the number of possible questions
for these exercises is very large. Random exercises avoid double sharps/flats
and enharmonically confusing keys by default; both restrictions can be disabled
per question. Score analysis, score matching and the aural notation variants
currently use fixed material; the four composition dictation subtypes can be
written by hand or generated from a difficulty preset.

The legacy notation edit form now groups options into Task, Grading, Musical
material, Student display, Answer options/requirements, Example generated
question and Advanced options. Multi-select lists are replaced by checkbox
groups with Select all/Clear all, selected-count summaries and task-specific
presets. Random notation questions and harmonic-function questions include a
generated example preview with an expected-answer toggle; graphical write
questions render the expected notes on a staff. The preview uses the same
random generation and notation rendering as the question itself, but it is not
saved. Identification questions use a responsive answer card: the prompt and
labelled answer controls sit side by side at 768px and above, and stack on
narrower screens.

Note names can be displayed in English (C, C-sharp, B-flat), fixed do with
accidental symbols (Do, Do-sharp, Si-flat), fixed do with spelled accidentals
(for example Do plus a sharp or flat word) or German (C, Cis, B, H). The system can be set
site-wide under Site administration > Plugins > Question types > Music theory
and overridden per question. German mode also uses German key names (B-Dur,
h-Moll) and German terms for scale types, chord qualities and interval
qualities. Stored answers, grading, exports and imported ABC tokens always use
the canonical English letter and accidental codes, so switching the display
system never changes existing questions, saved answers or grades. Questions in
the non-English systems use a single combined note picker; English keeps the
separate note-letter and accidental controls.

I made a choice to create a framework where the correctness of a given question
is automatically computed, without having to enter individual answers during
question creation. A framework for adding various grading strategies for each
exercise is also in place, and is currently used for the scale writing exercise
(currently allowing either an "all-or-nothing" grading strategy, or a "partial
grade" approach where each correct note is given partial credit).

This plugin was developed with the hope of creating a music question type that
would support a wide range of music theory exercises, using a single graphical
user interface that is flexible enough to support such exercises. It is hoped
that it will facilitate further development and Moodle server maintenance.

Special thanks to Jay Huber for his very significant contributions to the existing
standalone Moodle music question types (Music Key Signature, Music Interval and
Music Scale), and for inspiring me to develop this new question type.

Many thanks to Ken Graetz, Scott Schradle and colleagues in Winona State
University's TLT and IT departments for their support of my Moodle development
efforts through the maintenance of our institution's Moodle server.

Maintainer: Eric Brisson

===========================================================================

INSTALLATION
------------

Requirements:

1) PHP: this version requires PHP 8.3 or later and has been tested with PHP 8.3
and 8.4.

2) Moodle: this version supports Moodle 5.2 and 5.3 (LTS).

3) Javascript is required for the graphical answer entry interface.

How to install:

1) Copy the 'musictheory' folder into the following folder:
   - Moodle 5.x: [moodleroot]/public/question/type
   - Moodle 4.x and earlier: [moodleroot]/question/type
2) Load the "Notifications" page on the Moodle home page - this will create
   the database tables used by the question type.

Repairing old or imported questions:

If questions were imported from an older version and their option rows are
missing (the question bank shows errors like "Failed to load question options"),
use the repair tool. No command line is required:

  Site administration -> Plugins -> Question types
  -> "Music theory - repair missing question options"

Click "Preview" first to see, for every affected question, the subtype it could
recover and what had to be defaulted. Then click "Repair high-confidence
questions". Tick "Also include low-confidence reconstructions" if you want to
write the tentative ones too (they use defaults for the prompt and should be
reviewed).

If you do have command-line access, the same tool is available at:

  php question/type/musictheory/cli/repair_missing_options.php

(--apply to write, --include-tentative for tentative rows). Exact material can
only be recovered where it still exists in the database (question text or
attempt state); otherwise re-import the original XML file.

Development / build notes:

1) The AMD modules under amd/build are generated from amd/src. Prefer the
   Moodle build toolchain (npm + grunt) from the Moodle root after running
   "npm install" there. In environments without a Moodle root, use
   "node tools/build-amd.js <module> [module...]" from the plugin root and
   minify the generated files with terser. The shipped .min.js files are
   minified bundles with source maps.
2) The offline audio engine (amd/src/audio.js) uses a compact sample bank
   rendered from MuseScore_General_Lite (MIT) for the melodic presets and falls
   back to the original in-browser synthesis if a sample bank cannot be loaded.
   No external services are contacted. The engine still provides additive/FM
   partials, Karplus-Strong plucked strings, filtered bowed/brass/reed models
   and duration-aware envelopes for playback and percussion. Melodic presets
   are piano, electric piano, organ, clarinet, guitar, harpsichord, marimba,
   strings, violin, flute, cello, trumpet, harp, bells, xylophone, steel drum,
   banjo, sitar, accordion, harmonica, oboe, alto saxophone, trombone, tuba,
   choir aahs and piccolo. The percussion presets are sampled from the same
   GM kit: woodblock, clave, cowbell, snare, hi-hat, bass drum, tom and clap.
   Sample licensing details are in amd/src/samples/README.txt.
3) Score analysis uses a vendored abcjs build (amd/src/abcjs.js, MIT) to
   render full ABC scores, including grand staff, voices and key/time
   signatures. The build transform copies this UMD file unchanged into
   amd/build. The rhythm, melody and chord-progression dictation importers
   still use the small in-house parser (lib/MusicTheory/Abc.php), and all audio
   is synthesised by the Web Audio engine (amd/src/audio.js).

--------------------------------------------------------------------------------

KEYBOARD INPUT
--------------

The keyboard input question uses an accessible first-party piano picker
(amd/src/pitchpicker.js). It supports mouse, touch, QWERTY shortcuts, optional
note labels, optional key-press audio and octave controls. The legacy canvas
keyboard (amd/src/keyboardui.js) is retained for compatibility only.

Teachers can enable an optional piano input mode on note, interval, scale,
chord-quality and harmonic-function writing questions. The setting can be off,
student choice (staff or piano), or piano only. Keyboard-input questions can
also use single-note, chord (order-insensitive) or ordered-sequence answers.

================================================================================

LICENSE
-------

This plugin is released under the GNU GPL License, v3 or later.

It also includes five separate utilities:

1) Music Theory GUI (amd/src/musictheoryui.js): An HTML5
component for displaying or interacting with music theory examples and exercises.
It was created by Eric Brisson and its source code is available under the MIT
License.

2) Keyboard Input (amd/src/keyboardui.js):
An HTML5 component for displaying or interacting with a piano keyboard. It was
created by Eric Brisson and its source code is available under the MIT License.

3) Music Theory PHP Library (lib/MusicTheory): A PHP library which
may be useful for any application dealing with music theoretical concepts. It
was created by Eric Brisson and its source code is available under the MIT
License.

4) abcjs (amd/src/abcjs.js): A JavaScript library for rendering ABC notation.
It is available under the MIT License. See amd/src/abcjs.LICENSE.

5) Noto Music (fonts/NotoMusic-Regular.woff2): A music-symbol font used by the
notation editors for clefs and accidentals. Copyright 2022 The Noto Project
Authors (https://github.com/notofonts/music). It is available under the SIL
Open Font License, Version 1.1. See fonts/OFL.txt.
