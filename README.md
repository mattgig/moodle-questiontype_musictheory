# Music theory question type

A Moodle question type for music theory notation, identification, dictation,
keyboard input and score-based exercises.

**Current release:** 2.9.16  
**Moodle:** 5.2 and 5.3  
**PHP:** 8.3 or later

This README is an overview. Detailed instructions are split into audience
guides under [`docs/`](docs):

| Audience | Guide | Main topics |
| --- | --- | --- |
| Students | [Student guide](docs/student.md) | Answering questions, notation and piano entry, review, accessibility |
| Teachers | [Teacher guide](docs/teacher.md) | Creating questions, subtype settings, playback, grading and random generation |
| Administrators | [Administrator guide](docs/admin.md) | Installation, site settings, repair, privacy, backups and troubleshooting |
| Developers | [Developer guide](docs/developer.md) | Architecture, data formats, grading, AMD build, audio, testing and extension points |

## Features

- Note, key-signature, interval, scale, chord-quality and harmonic-function
  writing and identification.
- Note and chord dictation and identification by ear.
- Rhythm, melody, chord-progression and polyphonic dictation with graphical
  editors and ABC input.
- Keyboard-input questions with single-note, chord and ordered-sequence modes.
- Optional piano input for note, interval, scale, chord-quality and
  harmonic-function writing questions.
- Score analysis with teacher-defined marks and score matching with audio clips.
- Random question variants, composition generation from difficulty presets, and
  optional per-line custom examples with ABC support for dictation material.
- Offline Web Audio playback, locally shipped instrument and percussion samples,
  metronome, count-in, tempo and instrument controls.
- Flexible time signatures, allowed note lengths, reference notes, first-note
  display and four note-naming systems.
- Accessible first-party piano picker and notation editors.
- Backup/restore support, XML import/export and a repair tool for missing option
  rows.

## Documentation map

Use these links when you need a specific procedure or reference:

### For students

- [Common controls](docs/student.md#common-controls)
- [Entering notes on a staff](docs/student.md#entering-notes-on-a-staff)
- [Using the piano keyboard](docs/student.md#using-the-piano-keyboard)
- [Question types](docs/student.md#question-types)
- [Reviewing your answers](docs/student.md#reviewing-your-answers)
- [Accessibility](docs/student.md#accessibility)
- [Troubleshooting](docs/student.md#troubleshooting)

### For teachers

- [Creating a question](docs/teacher.md#creating-a-question)
- [Question subtypes](docs/teacher.md#subtypes)
- [Common form sections](docs/teacher.md#common-form-sections)
- [Shared display and playback settings](docs/teacher.md#shared-display-and-playback-settings)
- [Grading strategies](docs/teacher.md#grading-strategies)
- [Keyboard input](docs/teacher.md#keyboard-input)
- [Optional keyboard input on staff questions](docs/teacher.md#optional-keyboard-input-on-staff-questions)
- [Rhythm, melody, chord progression and polyphony](docs/teacher.md#rhythm-melody-chord-progression-and-polyphony)
- [Composition generation](docs/teacher.md#composition-generation)
- [Custom examples for random questions](docs/teacher.md#custom-examples-for-random-questions)
- [Score analysis](docs/teacher.md#score-analysis)
- [Score matching](docs/teacher.md#score-matching)
- [Student view and review](docs/teacher.md#student-view-and-review)
- [Suggested workflow](docs/teacher.md#suggested-workflow)

### For administrators

- [Requirements](docs/admin.md#requirements)
- [Installation](docs/admin.md#installation)
- [Site settings](docs/admin.md#site-settings)
- [Repair missing question options](docs/admin.md#repair-missing-question-options)
- [Command-line repair](docs/admin.md#command-line-repair)
- [Permissions and capabilities](docs/admin.md#permissions-and-capabilities)
- [Data storage and privacy](docs/admin.md#data-storage-and-privacy)
- [Playback, audio and browser support](docs/admin.md#playback-audio-and-browser-support)
- [Upgrades and caches](docs/admin.md#upgrades-and-caches)
- [Troubleshooting](docs/admin.md#troubleshooting)
- [Backup and restore checklist](docs/admin.md#backup-and-restore-checklist)

### For developers

- [Repository map](docs/developer.md#repository-map)
- [Runtime architecture](docs/developer.md#runtime-architecture)
- [Data model](docs/developer.md#data-model)
- [Options XML](docs/developer.md#options-xml)
- [Answer formats](docs/developer.md#answer-formats)
- [Grading](docs/developer.md#grading)
- [Random generation and composition](docs/developer.md#random-generation-and-composition)
- [Front-end build](docs/developer.md#front-end-build)
- [Audio](docs/developer.md#audio)
- [ABC and score rendering](docs/developer.md#abc-and-score-rendering)
- [Accessibility](docs/developer.md#accessibility)
- [Testing and static checks](docs/developer.md#testing-and-static-checks)
- [Versioning and upgrades](docs/developer.md#versioning-and-upgrades)

## Requirements

- Moodle 5.2 or 5.3.
- PHP 8.3 or later (tested with PHP 8.3 and 8.4).
- JavaScript enabled in the browser.
- Audio output for listening questions.
- A database supported by Moodle.

The plugin does not contact external services. Playback is generated locally in
the browser with the offline Web Audio engine and locally shipped samples.

## Installation

1. Copy the `musictheory` directory to:
   - Moodle 5.x: `[moodleroot]/public/question/type/musictheory`
   - Older layouts: `[moodleroot]/question/type/musictheory`
2. Log in as an administrator and open **Site administration > Notifications**.
3. Run the database upgrade when prompted.
4. Purge caches if the new question type or front-end assets do not appear.

Full installation, site settings, repair and maintenance instructions are in the
[Administrator guide](docs/admin.md#installation).

## Quick development notes

- Read the [Developer guide](docs/developer.md) before changing the subtype
  registry, options XML, grading classes or AMD modules.
- Prefer Moodle's normal `grunt amd` build from the Moodle root. The plugin also
  includes `tools/build-amd.js` as a fallback for environments without a Moodle
  root.
- Edit `amd/src`, not `amd/build`. Rebuild and minify affected modules, and keep
  the source maps.
- Run the plugin tests and the Moodle codechecker after code changes.

See [Front-end build](docs/developer.md#front-end-build) and
[Testing and static checks](docs/developer.md#testing-and-static-checks) for
details.

## License and third-party components

The plugin is released under the GNU GPL, version 3 or later. See [LICENSE](LICENSE).
Third-party components and their licenses are listed in
[thirdpartylibs.xml](thirdpartylibs.xml) and described in the
[Developer guide](docs/developer.md#third-party-components).

## Original documentation

[README.txt](README.txt) contains the original full feature notes, historical
context and acknowledgements.
