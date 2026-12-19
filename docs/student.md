# Student guide: Music theory questions

This guide explains how to answer the music theory questions used in your Moodle course. The questions are designed to work with a mouse, touch screen or keyboard.

Music theory questions need JavaScript and, for listening questions, working audio on your device. If a button does not respond, check that your browser has not blocked audio for the site.

## Before you answer

- Use **Save** or **Submit** in the usual Moodle way. Your answer is stored in the question's answer field.
- You can often play the question material, your own answer, or the correct answer. Your teacher decides which of these controls are available.
- If a **Replay limit** is shown, you have a limited number of listens. The remaining listens are handled by the question.
- Some questions show a **Reference note** (for example C4). This is a starting pitch to help you establish the key.
- Some dictation questions show the **first note or chord**. It is part of the answer, so you can keep or edit it.

## Common controls

| Control | What it does |
| --- | --- |
| **Play** | Plays the question material. Listening questions use this instead of showing notation. |
| **Play my answer** | Plays the answer you have entered. |
| **Play the correct answer** | Plays the expected answer, if your teacher allows it. |
| **Stop** | Stops playback. |
| **Tempo** | Changes the playback speed where available. |
| **Instrument** | Lets you choose the playback sound when the question allows it. |
| **Metronome** | Adds a quiet click track when the question supports it. |
| **Graphical / ABC** | Switches a notation editor between the graphical editor and an ABC text editor. |
| **Undo / Redo** | Reverses or repeats your last edit. |
| **Remove last / Clear** | Removes the last event or clears the current editor. |

## Entering notes on a staff

Writing questions use a notation editor for the answer. Identification questions show the notation in the question and ask you to choose the answer from the controls provided.

For writing questions:

1. Choose the clef and answer controls shown by the question.
2. Choose a note length and accidental from the toolbar.
3. Click the staff at the pitch you want. A note is added to the answer.
4. Click an existing note to select it. You can then change its duration or accidental, or click another staff pitch to change its pitch.
5. Use the selection controls to move, insert or delete an event.

You can also use the keyboard:

- `Ctrl+Z` undoes an edit.
- `Ctrl+Shift+Z` redoes an edit.
- The canvas can receive focus, and the editor exposes the current selection and status to screen readers.

The **ABC** mode is an advanced text route for entering material. Use it only if you are comfortable with ABC notation.

## Using the piano keyboard

Some questions can be answered with an on-screen piano.

- Click or tap a key to select it. Click it again to remove it.
- In chord or sequence questions, select all required notes.
- Use **Octave -** and **Octave +** to move the visible range.
- Use **Labels** to show note names on the keys.
- Use **Sound** to turn key-press audio on or off.
- Use the sharp/flat spelling control to change how black keys are named.
- Use **Undo** and **Clear** to correct your answer.

In melody, chord progression and polyphonic dictation, your teacher may enable an optional **Piano keyboard** panel in the editor. Clicking a key adds a note using the currently selected duration. In chord-progression dictation it adds the note to the open chord; in polyphonic dictation it adds the note to the active voice. Black keys use the currently selected sharp or flat accidental. The panel is hidden when the question is reviewed.

The piano can also be used with the computer keyboard:

| Keys | Effect |
| --- | --- |
| `A W S E D F T G Y H U J K` | Play the chromatic notes starting from the current octave |
| `Z` / `X` | Move down / up one octave |
| Arrow keys | Move focus between keys |
| `Home` / `End` | Move focus to the first / last visible key |
| `Enter` / `Space` | Select or deselect the focused key |

Black keys are disabled when the question does not allow accidentals. In that case the black keys appear grey and a notice explains why.

When you review a finished question, the keyboard is shown as a compact read-only summary of your selected notes rather than as an input keyboard.

## Question types

### Note writing

The question gives you a clef and a note to enter. The note may include an accidental and a register. Enter the note on the staff, or use the piano if it is available.

### Note identification

Read the note on the staff and choose its letter (and accidental/register if required).

### Note dictation and identification by ear

The note is played instead of shown. Enter or identify the note you hear. Use the playback controls as often as the question allows.

### Keyboard input

Select the requested key or keys on the piano. Depending on the question, the answer may be:

- one note;
- a chord, where the order does not matter;
- a sequence, where the order does matter.

If a given note is already selected, you normally do not need to enter it again.

### Key signature writing and identification

For writing, choose the key signature requested by the question. For identification, read the key signature and choose the major or minor key.

### Interval writing and identification

For writing, enter the second note above or below the given note. For identification, choose the interval quality and size. Intervals may be played melodically (one note after another) or harmonically (together).

### Scale writing and identification

For writing, enter the requested scale from its tonic. For identification, choose the scale type shown. The tonic, clef and key signature are shown as required by the question.

### Chord quality writing and identification

For writing, enter the chord requested by its root and quality. For identification, choose the chord quality. Chord dictation by ear plays the chord instead of showing it.

### Harmonic function writing and identification

For writing, enter the notes of the requested harmonic function in the given key. For identification, choose the harmonic function of the chord shown or played.

### Rhythm dictation

Listen to the rhythm and enter it with the step editor. Rhythm questions are graded on note onsets, so different valid ways of writing the same heard rhythm receive the same credit.

### Melody dictation

Listen to the melody and enter it with the melody editor. The question may restrict the note lengths you can use and may show the first note as a starting reference.

### Chord progression dictation

Listen to a progression of block chords or a single line and enter it with the chord editor. The question may show the first chord. Use **New chord** to finish the current chord before starting the next one.

### Polyphonic dictation

Listen to two or more simultaneous voices and enter them on one staff.

- Use the **Voice** selector to choose the voice you are editing.
- While you are answering, the current voice is shown with an **Editing Voice** tag, a coloured header, and a highlighted score. Other voices are dimmed.
- The dotted line at the end of the active voice shows where the next event will be added.
- If your teacher enabled it, the first event of each voice is already filled in.
- Playback mixes all voices together.

In review, the active-voice highlighting is removed so that all voices are shown equally.

### Score analysis

The question shows a full score. Each coloured task group contains marks with a prompt. Answer each mark using the dropdown or text box shown under it. Dropdown choices may be shuffled.

### Score matching

Listen to the numbered clips and match each one to the correct score region or score option. Clips may be shuffled before they are numbered. Use the playback control for each clip and check the replay limit if one is shown.

## Reviewing your answers

When an attempt is reviewed, answered questions are shown read-only:

- editing toolbars and selection actions are hidden;
- keyboard input controls are hidden and only a note summary remains;
- active-voice highlighting is removed;
- your submitted answer, any feedback, and the correct answer (if your teacher allows it) are shown.

If a question looks blank in review, it may be because no answer was saved or because the question uses an embedded audio recording in the question text. Check with your teacher if you think an answer was lost.

## Accessibility

The editors and piano keyboard support keyboard focus and screen-reader labels. The notation canvases and keyboard groups expose their purpose, and status messages such as the selected notes or the current voice are announced through live regions.

If a control is difficult to reach with a keyboard, try tabbing to the editor or piano group first, then use the arrow keys and `Enter`/`Space` as described above.

## Troubleshooting

- **No sound:** check your device volume, the browser's audio permission for the site, and the **Sound** control on the piano. Some questions use synthesized playback and do not download audio files.
- **A key is grey:** accidentals may be disabled for the question, or the key is a given note that is already part of the answer.
- **I cannot switch between staff and piano:** the teacher may have set the question to one input method only.
- **Playback stops immediately:** check whether a replay limit has been reached or whether another player on the page is active.
- **My answer is not accepted:** check the required number of notes, the clef, the octave/register, and whether the question requires ordered or unordered notes.
