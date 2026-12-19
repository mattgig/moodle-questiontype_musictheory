# Teacher guide: Creating music theory questions

The **Music theory** question type provides notation, identification, dictation, keyboard-input, score-analysis and score-matching questions. Questions are created in the normal Moodle question bank.

## Creating a question

1. Open the question bank for a course or category.
2. Choose **Create a new question**.
3. Select **Music theory**.
4. Choose the exercise from the **Music question type** list.
5. Click **Update the music question type** to load the options for that exercise.
6. Complete the task, material, grading and playback settings.
7. Use the generated preview where available, then save the question.

The subtype cannot be changed after the question has been saved. This protects existing attempts and stored answers. If you need a different exercise, create a new question.

## Subtypes

| Group | Subtypes |
| --- | --- |
| Notes | Note writing (fixed/random), note identification (fixed/random), note dictation (listen and write), note identification by ear |
| Keyboard | Keyboard input (fixed/random) |
| Key signatures | Key signature writing (fixed/random), key signature identification (fixed/random) |
| Intervals | Interval writing (fixed/random), interval identification (fixed/random) |
| Scales | Scale writing (fixed/random), scale identification (fixed/random) |
| Chords | Chord quality writing (fixed/random), chord quality identification (fixed/random), chord dictation, chord identification by ear |
| Harmonic function | Harmonic function writing (fixed/random), harmonic function identification (fixed/random) |
| Rhythm | Rhythm dictation (fixed/random) |
| Melody | Melody dictation (fixed/random) |
| Progressions | Chord progression dictation (fixed/random) |
| Polyphony | Polyphonic dictation (fixed/random) |
| Score work | Score analysis, score matching |

Random subtypes generate a new example for each attempt from the options you configure, or from the optional **Custom examples** lines. The selected example stays the same for the whole attempt.

## Common form sections

The form groups options into these sections:

- **Task** – subtype and task description.
- **Grading** – the grading strategy for the exercise.
- **Musical material** – the material or the parameters used to generate it.
- **Student display** – reference note, first-note display and note naming.
- **Answer requirements/options** – what the student must enter.
- **Generate material** – presets and generation settings for the composition dictations.
- **Custom examples** – optional fixed example lines for random subtypes. When empty, normal random generation is used.
- **Example generated question** – a non-saved preview of the material and expected answer.
- **Advanced options** – playback, tempo, instrument and metronome settings.

## Shared display and playback settings

These settings are available on the relevant subtypes:

| Setting | Purpose |
| --- | --- |
| **Note naming** | Overrides the site default. Choices include English, fixed do with symbols, fixed do with words, and German. Stored answers and grading do not change. |
| **Reference note** | A note such as `C4` or `F#4` used to establish the key. On melody questions it is pre-filled as the first note; on chord-progression questions it opens the first chord. |
| **Display the first note (or chord)** | Pre-fills the first note of a melody, the first chord of a chord progression, or the first event of each voice in a polyphonic dictation. The pre-filled event is part of the answer and remains editable. |
| **Replay limit** | Maximum number of times the student can play the question material. `0` means no limit. |
| **Tempo (BPM)** | Playback tempo. |
| **Instrument** | Default playback instrument. Percussion questions use percussion sounds. |
| **Let students choose the instrument** | Adds an instrument selector to the student playback controls. |
| **Let students play their own answer** | Shows a playback control for the student's current answer. |
| **Play a metronome** | Adds a quiet click track for rhythm, melody, chord-progression and polyphony questions. |
| **Play one bar of metronome before starting** | Adds a count-in before the material starts. |
| **Use audio embedded in the question text** | Hides generated prompt playback and lets you embed an MP3 player in the question text instead. Answer playback remains available. |

The **Reference note** and **Display the first note** options are answer aids. If you use the first-note display, remember that the prefilled event is submitted as part of the student's answer.

## Grading strategies

Most questions use **All or nothing**. Some exercises offer partial credit:

| Subtype | Strategies |
| --- | --- |
| Scale writing | All or nothing; partial credit for each correct note |
| Rhythm dictation | All or nothing; partial credit by onset |
| Melody dictation | All or nothing; partial credit by event |
| Chord progression dictation | All or nothing; partial credit by event |
| Polyphonic dictation | All or nothing; partial credit by event |
| Score analysis | All or nothing; partial credit by mark |
| Score matching | All or nothing; partial credit by prompt/clip |

The remaining identification and writing subtypes normally use all-or-nothing grading.

## Note and keyboard questions

### Note writing, identification and dictation

Choose the clef and the given note. Enable **Include alterations** and **Include register** if those details belong to the task. For dictation, the note is played rather than shown.

### Keyboard input

Keyboard-input questions use the on-screen piano. Configure:

- **Keyboard answer mode** – single note, chord (any order), or sequence (ordered).
- **Answer notes** – for chord or sequence mode, enter the expected notes as a comma-separated list, for example `C4,E4,G4`.
- **Include given note** – optionally place a note on the staff that the student must include in the answer.
- Register and accidental limits.

Random keyboard-input questions currently generate a single-note answer.

### Optional keyboard input on staff questions

For note, interval, scale, chord-quality and harmonic-function writing questions, **Piano keyboard input** offers:

- **Staff only** – the normal staff editor.
- **Student choice** – students can switch between staff and piano.
- **Piano keyboard only** – the staff editor is replaced by the piano.

When the keyboard is optional, students can change the input mode from the toggle above the answer area. The staff and piano stay synchronized.

For **melody**, **chord progression** and **polyphonic** dictation, the same setting adds an auxiliary **Piano keyboard** panel inside the graphical editor:

- **Off** – no piano panel.
- **Student choice** – students can show or hide the panel.
- **Piano keyboard panel open by default** – the panel starts expanded while the graphical editor remains available for reference.

Clicking a key adds a note using the editor's selected duration and accidental. In chord-progression dictation the note is added to the open chord and **New chord** commits it; in polyphonic dictation the note is added to the active voice. The panel is hidden in review.

## Key signatures, intervals, scales, chords and harmonic functions

- **Key signatures:** choose the key or key range. Writing questions ask the student to enter the signature; identification questions ask for the major or minor key.
- **Intervals:** choose direction (above/below), qualities and sizes. **Interval playback** controls whether the interval is played melodically or harmonically.
- **Scales:** choose clef, tonic, scale type and whether the key signature is displayed.
- **Chord quality:** choose the chord root and quality. Chord dictation and ear-identification variants play the chord instead of showing it.
- **Harmonic function:** choose the key and harmonic function. Writing questions ask for the notes of the function; identification questions ask the student to identify it.

Random versions of these subtypes choose a valid example from the selected lists each time an attempt starts. Use the random simplification options to avoid double accidentals and enharmonically confusing keys; both can be disabled for advanced classes.

## Rhythm, melody, chord progression and polyphony

These are the composition/dictation editors.

### Musical material

Enter material directly in the token field, use the graphical editor, or paste ABC notation into the **Import from ABC notation** field where that field is available. The editors also provide an ABC mode. Typical token formats are:

```text
Rhythm:              q,q,h,q
Melody:              C4:q,D4:q,E4:h
Chord progression:   C4+E4+G4:q,F4+A4+C5:q
Polyphony:           one melody token list per line
```

Supported time signatures use numerator/denominator, for example `4/4`, `7/8` or `2/3`. Supported denominators are 1, 2, 3, 4, 6, 8, 12 and 16.

The graphical editor is usually the easiest way to enter material. It provides duration and accidental tools, a score area with zoom, undo/redo, remove-last and clear, and a play-my-answer control.

### Allowed note lengths

Rhythm and melody questions can restrict the note lengths students may use. This simplifies the editor and makes dictation easier for beginners. The selection must be able to fill the requested measures.

### Composition generation

For rhythm, melody, chord progression and polyphony questions, the **Generate material** section can create material using a difficulty preset or custom settings:

- difficulty preset (beginner, intermediate, advanced, custom);
- key;
- rests;
- rhythmic density;
- melodic contour;
- number of voices (polyphony);
- final cadence;
- chord inversions and seventh chords (chord progression).

For fixed questions, **Generate** replaces the material in the answer field. The generation settings themselves are not saved; only the generated material is saved. For random questions, the settings are saved and used for each new attempt.

### Custom examples for random questions

Every random subtype has a **Custom examples** section. Enter one complete example per line:

- blank lines and lines starting with `#` are ignored;
- if at least one valid example line is entered, it replaces normal random generation and the random selection lists are not used to choose the example; keep at least one option selected in each random list so the question remains valid if you clear the examples;
- Moodle chooses one valid line at random when an attempt starts and stores it in the attempt, so the same example is used for the whole attempt;
- fixed settings such as include alterations, staff fit, allowed note lengths, time signature, measures and answer option lists still apply;
- invalid lines are rejected when saving with a message naming the line number;
- if a stored example later becomes invalid, Moodle falls back to normal random generation for that attempt.

The help icon beside **Custom examples (one per line)** shows only the fields, constraints and examples for the current question subtype. **Insert example** adds a valid example line for the current subtype and current form settings; if the field already contains examples the new line is appended, and repeated clicks add other valid examples when available. Single-answer subtypes use space-separated `key=value` pairs:

```text
Note:                clef=treble note=F#3
Keyboard input:      note=C#4
Key signature:       clef=treble key=GnM
Interval:            clef=treble direction=above quality=P size=5 note=C4
Scale:               clef=treble tonic=C4 scaletype=major
Chord quality:       clef=treble root=Eb quality=minor
Harmonic function:   clef=treble key=CnM hf=V7/ii
```

Harmonic functions also accept the separate fields `hfprimary=`, `hfinvext=` and `hfsecondary=`.

Rhythm, melody and chord progression lines accept either canonical tokens or the supported ABC notation subset used by the fixed-question ABC import:

```text
Rhythm:              q,q,q,q
Rhythm (ABC):        L:1/4 C D E z
Melody:              C4:q,D4:q,E4:q,F4:q
Melody (ABC):        L:1/4 C D E z
Chord progression:   C4+E4+G4:q,F4+A4+C5:q,G4+B4+D5:q,C4+E4+G4:q
Progression (ABC):   [CEG] [DFA] [EGB] [CEG]
Polyphony:           C4:q,D4:q,E4:q,F4:q|C4:h,E4:h
```

Polyphonic examples separate voices with `|` so each example remains one line, and use the canonical melody token format for each voice. Examples must fill the configured time signature and measures; rhythm and melody examples must use allowed note lengths. For one-line ABC examples, put at most one leading `L:` header and write accidentals explicitly.

### Polyphonic dictation

Students choose a voice and notate all voices on one staff. While answering, the current voice is highlighted and the other voices are dimmed. If **Display the first note** is enabled, the first event of every voice is prefilled. The prefilled events are part of the answer.

The grading strategies compare the submitted voices to the correct voices and can match voices regardless of their order.

## Score analysis

Score analysis questions display a full ABC score with interactive marks.

1. Paste the complete ABC score and render it.
2. Create one or more **task groups**. Each group has a prompt, colour and answer settings.
3. Click notes, intervals, chords or rhythmic values in the score to create marks. In interval mode, click two notes.
4. For each mark, choose the correct answer and, for dropdown tasks, the answer choices.
5. Choose whether dropdown choices are shuffled for students.
6. Optionally use audio embedded in the question text.

Students answer directly under each mark. Grading is either all-or-nothing or partial credit by mark. The score can be played back with the plugin's offline audio engine.

## Score matching

Score matching questions can use either:

- **One score: match clips to regions** – students match audio clips to labelled regions of one displayed score.
- **Several scores: choose the matching excerpt** – students choose which score option matches each clip.

For each audio clip, choose the source and the correct target. A clip can use a measure range or a selected score region. Region clips play exactly the selected notes/chords with shortened gaps. Clips can be shuffled, and you can set a replay limit. Grading is all-or-nothing or partial credit by prompt.

## Student view and review

During an attempt, students see the editable notation or keyboard controls, playback controls, and the display aids you enabled. The active voice in polyphonic dictation is emphasized with a coloured header, an **Editing Voice** tag, a highlighted score and dimmed notes in the other voices.

In review after submission, the question is read-only:

- editing toolbars and selection actions are hidden;
- the piano keyboard input is replaced by a compact note summary;
- active-voice highlighting is removed;
- the submitted answer, feedback and correct answer (when allowed) are shown.

## Validation and preview

Use the **Example generated question** section to check random or generated material before saving. The preview is not saved and does not create an attempt.

Common validation messages:

- a required note list, key, quality, size or scale type is missing;
- the selected note lengths cannot fill the requested measures;
- the time signature is invalid;
- the polyphony has too many voices or invalid syntax;
- a chord-progression or score mark cannot be located in the edited material;
- the keyboard answer mode or note list is invalid;
- a custom random example has invalid fields, values, duration, measure length or ABC syntax.

Fix the highlighted field and save again.

## Suggested workflow

1. Start with a fixed example and check the preview.
2. Use a moderate tempo and a clear instrument.
3. Add a reference note or first-note display only when students need a starting pitch.
4. Restrict note lengths for beginners.
5. Use a replay limit only when listening practice should be deliberate.
6. Test the question as a student, including on a narrow screen if students use phones or tablets.
7. Review a completed attempt to confirm that feedback and the correct answer look right.
