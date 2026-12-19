# Developer guide: Music theory question type

This guide describes the architecture, data formats, front-end build and extension points for `qtype_musictheory`.

## Requirements

- Moodle 5.2 or 5.3.
- PHP 8.3 or later.
- Moodle's standard question type and question engine APIs.
- JavaScript enabled in the browser.
- For development: a Moodle development checkout, Node.js/npm for the AMD toolchain, and PHPUnit for the test suite.

## Repository map

```text
questiontype.php                 qtype_musictheory (question_type subclass)
edit_musictheory_form.php        Question editing form and subtype dispatch
question.php                     Base question classes, interfaces and helpers
renderer.php                     Base renderer, audio controls, pitch picker helpers
randomisation.php                Random question helpers
repair.php                       Admin repair page
settings.php                     Site administration settings
styles.css                       Plugin styles (Boost/Bootstrap variables)
db/
  install.xml                    qtype_musictheory table
  upgrade.php                    Version savepoints and cache purges
  services.php                   AJAX service for live answer audio
backup/moodle2/                  Backup/restore plugin classes
classes/
  external/get_answer_audio.php  External API for live answer playback
  local/                         Note names, audio, composition, preview,
                                 random examples, subtype registry, repair,
                                 live-audio helpers
  privacy/provider.php           Null privacy provider
lib/MusicTheory/                 PHP music theory library (notes, intervals,
                                 scales, chords, rhythms, progressions, ABC)
note/ keyboard/ keysignature/
interval/ scale/ chordquality/
harmonicfunction/ rhythm/ melody/
chordprogression/ polyphony/
scoreanalysis/ scorematch/       Subtype question/renderer classes
amd/src/                         ES module sources
amd/build/                       Generated AMD, minified files and source maps
tools/build-amd.js               Fallback ESM-to-AMD builder
tests/                           PHPUnit tests
docs/XML/                        Options XML schema and examples
```

## Runtime architecture

### Question type and subtype registry

`qtype_musictheory` extends Moodle's `question_type`. The subtype list and metadata live in `classes/local/subtype_registry.php`:

- the subtype id, for example `interval-write-random`;
- the renderer class;
- the prompt mode (`notation` or `audio`);
- the editing-form method that adds subtype options;
- compatibility metadata such as XML type mappings and keyboard-input support.

The question definition class is derived from the subtype id:

```text
interval-write  -> qtype_musictheory_interval_write
```

`question.php` loads the subtype question/renderer files and defines the shared interfaces:

- `qtype_musictheory_subtype`;
- `qtype_musictheory_question`;
- grading strategy contracts and helper implementations.

### Question lifecycle

1. **Create/edit:** `edit_musictheory_form.php` asks the registry for the editing method and adds the subtype fields. The subtype cannot change after the first save.
2. **Save:** `qtype_musictheory::save_question_options()` stores shared fields in the `qtype_musictheory` table, writes the subtype options XML, and writes random options XML for random variants.
3. **Load:** `get_question_options()` fills missing columns with defaults and recovers the subtype from the options XML when necessary.
4. **Attempt start:** random subtypes generate their material and save attempt variables. Composition variants resolve a preset and generate the material once per attempt.
5. **Render:** the subtype renderer builds the question HTML and configures the appropriate AMD module.
6. **Grade:** the subtype builds a correct response and passes it with the student response to its grading strategy.

### Renderers and AMD modules

`renderer.php` provides shared helpers for:

- prompt and playback controls;
- audio play/stop buttons and their core icons;
- metronome/count-in settings;
- the accessible pitch picker;
- note naming and feedback.

Subtype renderers build the question layout and pass configuration through `data-musictheory-params` attributes. JavaScript reads those attributes during module initialization.

Important front-end modules:

| Module | Purpose |
| --- | --- |
| `pitchpicker.js` | Accessible piano input, keyboard mode, selected-note chips |
| `keyboardpanel.js` | Collapsible piano panel used as an auxiliary input method by the melody, chord-progression and polyphony editors |
| `questionrender.js` | Staff rendering and question/editor bridge |
| `melodyeditor.js`, `rhythmeditor.js`, `chordprogressioneditor.js`, `polyphonyeditor.js` | Graphical notation editors |
| `editorchrome.js` | Shared editor card, playback, mode switch and history UI |
| `notation.js`, `noteevent.js`, `editorselection.js`, `editorhistory.js` | Notation drawing and editor primitives |
| `audio.js` | Offline Web Audio playback engine and sample bank |
| `answerplayer.js` | Live "play my answer" bridge |
| `scoreeditor.js`, `scorequestion.js`, `scorematch.js`, `scorematcheditor.js` | Score analysis and score matching |
| `playbackicon.js` | Shared core play/stop icon markup for JavaScript buttons |

The legacy `musictheoryui.js` and `keyboardui.js` are retained for compatibility. New work should use the first-party modules above.

## Data model

### `qtype_musictheory` table

Each question has one row keyed by `questionid`. `extra_question_fields()` defines the shared columns, including:

- `musictheory_musicqtype`, `musictheory_gradingstrategy`;
- `musictheory_optionsxml`, `musictheory_randomoptionsxml`;
- `musictheory_reference`, `musictheory_replaylimit`, `musictheory_tempo`;
- `musictheory_instrument`, `musictheory_playanswer`, `musictheory_studentinstrument`;
- `musictheory_metronome`, `musictheory_countin`, `musictheory_useembeddedaudio`;
- `musictheory_intervalplayback`, `musictheory_showfirstnote`;
- `musictheory_alloweddurations`, `musictheory_notenaming`, `musictheory_keyboardinput`;
- `shownumcorrect`.

Subtype-specific material is normally stored in the options XML rather than as additional database columns.

### Options XML

`musictheory_optionsxml` contains an `<options>` element whose single child names the subtype. Example:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<options>
  <polyphony-write>
    <clef>treble</clef>
    <timesig>4/4</timesig>
    <measures>1</measures>
    <polyphony>Cn4:q,Dn4:q,En4:q,Fn4:q
Cn4:h,En4:h</polyphony>
  </polyphony-write>
</options>
```

`docs/XML/question_options_schema.xsd` and the example files describe the historical schema. The live registry and `questiontype.php` switch statements are the source of truth; add new XML types in both places and update the schema/examples when practical.

`musictheory_randomoptionsxml` follows the same pattern for random variants. It stores the lists and flags used to generate each new attempt, the random simplification options, and optional custom examples inside `<examples><example>...</example></examples>`.

### Import and export

`qtype_musictheory::import_from_xml()` accepts extra fields as direct children of `<question>` or inside known wrapper elements. It recovers the subtype from the options XML if the export omitted `musictheory_musicqtype`.

Backup and restore use Moodle's `backup_qtype_extrafields_plugin` and `restore_qtype_extrafields_plugin`. The plugin row and question engine attempts are handled by core plus the plugin row.

## Answer formats

Stored answers use canonical English letter/accidental codes regardless of the display note-naming system.

| Subtype family | Typical answer format |
| --- | --- |
| Note writing | `C#4-treble` (letter, accidental, register, clef; grand staff resolves the clef) |
| Note identification | Separate `musictheory_answer_ltr`, `musictheory_answer_acc`, `musictheory_answer_reg` fields |
| Keyboard input | `pitchclass-register`, for example `0-4`; chord or sequence values are comma-separated |
| Staff writing with keyboard | The subtype's normal note token, for example `C#4` or a clef-qualified token |
| Melody / rhythm | Comma-separated event tokens such as `C4:q,D4:q,E4:h`; rests are `R:q` |
| Chord progression | Comma-separated chord events such as `C4+E4+G4:q,F4+A4+C5:h` |
| Polyphony | One melody token list per voice, separated by newlines |
| Scale / chord quality / harmonic function | Comma-separated canonical note tokens |
| Score analysis | Structured task/mark JSON stored in the options XML |
| Score matching | Structured region/option/clip JSON stored in the options XML |

Use the subtype's `get_expected_data()`, `get_correct_response()`, `is_complete_response()`, `summarise_response()` and `get_audio_events()` as the authoritative implementation.

### Note names

Canonical note names are `letter + accidental + register`, with accidentals `n`, `#`, `b`, `x`, `bb`. `classes/local/note_names.php` handles display formatting for English, fixed do and German, including key/scale/chord/interval terminology. Never persist display-localised names.

## Grading

Grading strategies implement `qtype_musictheory_grading_strategy`. Each strategy returns `[fraction, question_state]`.

Current strategies include:

- all-or-nothing;
- partial credit by note/event/onset;
- partial credit by mark for score analysis;
- partial credit by prompt for score matching.

Scale writing, rhythm, melody, chord progression, polyphony, score analysis and score matching expose partial-credit options. Most other subtypes use all-or-nothing grading.

When adding a subtype, implement `grade_response()`, `get_correct_response()`, `is_complete_response()`, `is_same_response()`, `summarise_response()` and, when playback is supported, `get_audio_events()`.

## Random generation and composition

Random subtypes use the subtype question class to generate material in `start_attempt()` and store it in `_var_*` attempt variables. `apply_attempt_state()` restores those variables so the same example is used throughout the attempt.

Before normal generation, each random `start_attempt()` calls `apply_random_example($subtype)`. This delegates to `classes/local/random_examples.php`, which parses the stored `musictheory_randomexamples` lines, skips blank and `#` comment lines, selects one valid line, and sets the same question properties that the generator would set. The existing `_var_*` persistence then works unchanged. Invalid stored lines are ignored at runtime, and the generator is used when no valid example is available. Single-answer subtypes use `key=value` lines; rhythm, melody and chord progression lines also accept the ABC subset through `Abc::to_*()` with strict conversion, normalised to canonical tokens before applying. The same helper maps each subtype to subtype-specific help identifiers and builds context-aware valid examples for the **Insert example** form button.

`classes/local/composition.php` generates rhythm, melody, chord progression and polyphony material from presets or custom options. It exposes deterministic seeding for tests:

```php
\qtype_musictheory\local\composition::set_seed(42);
$body = \qtype_musictheory\local\composition::generate_polyphony('4/4', 2, 'treble', $options);
```

The form has a non-saved preview path implemented by `classes/local/form_preview.php`. Preview code must not mutate saved question state.

## Front-end build

Prefer Moodle's Grunt build from the Moodle root:

```bash
grunt amd
```

The plugin also ships `tools/build-amd.js` for environments without a Moodle root. It converts the plugin's ES module syntax to AMD:

```bash
node tools/build-amd.js melodyeditor polyphonyeditor scorequestion
```

Then minify the generated build files with terser, producing matching `.min.js` and `.min.js.map` files. The shipped build directory must contain:

- the readable AMD file, for example `amd/build/melodyeditor.js`;
- the minified file, `melodyeditor.min.js`;
- the source map, `melodyeditor.min.js.map`.

Do not edit `amd/build` by hand. Edit `amd/src`, rebuild and verify the generated dependencies. When adding an import, rebuild every module that depends on it.

The vendored `abcjs.js` is a UMD library. Use Moodle's normal build/copy process for it; the fallback ES-module builder is intended for the plugin's own modules.

## Audio

`amd/src/audio.js` is self-contained and uses the Web Audio API. It:

- exposes a small event API (`{midi, onset, duration, velocity}`);
- synthesises instruments when needed;
- uses a local sample bank for melodic and percussion presets when available;
- includes a master compressor/limiter for dense chords;
- never contacts external services.

Live "play my answer" uses the AJAX service `qtype_musictheory_get_answer_audio`, declared in `db/services.php`. The request is authorised with a per-attempt checksum from `classes/local/live_audio.php`; the external function validates the user context, slot, attempt and checksum before returning audio events.

## ABC and score rendering

- `lib/MusicTheory/Abc.php` parses the small ABC subset used by the rhythm, melody and chord-progression importers and by custom random examples. The conversion methods accept a strict flag that rejects unsupported tokens instead of skipping them.
- `amd/src/abc.js` supports the editor's ABC mode.
- `amd/src/abcjs.js` is the vendored abcjs library used for full score rendering in score analysis and score matching.
- Score task/mark data and score-match regions/clips are stored as JSON inside the options XML.

## Accessibility

The first-party editors and picker are designed for keyboard and screen-reader use:

- canvas editors use ARIA roles, keyboard focus and live status regions;
- the pitch picker uses DOM buttons, roving tabindex, arrow-key navigation, QWERTY shortcuts, labels and live selected-note status;
- read-only review removes input controls and emphasis that only makes sense while answering;
- text alternatives and labels are provided from language strings.

Preserve these behaviours when changing the editors. Test with keyboard-only navigation and with the browser's accessibility tree.

## Testing and static checks

Run the plugin's PHPUnit tests from the Moodle root, following your Moodle version's PHPUnit setup. Tests are in `tests/` and use the `qtype_musictheory` namespace.

Useful checks during development (adjust paths for your Moodle layout):

```bash
php -l path/to/changed.php
vendor/bin/phpunit path/to/moodle/public/question/type/musictheory/tests
```

For JavaScript and CSS, use the Moodle development configuration:

```bash
npx eslint amd/src/yourmodule.js
npx stylelint styles.css
```

The plugin's code is expected to pass Moodle codechecker with no errors or warnings. Legacy multiple-class files and public compatibility properties carry documented `phpcs` disables; do not add new blanket disables.

Headless browser harnesses are useful for editor and picker changes. Verify at least:

- the editable and read-only states;
- mouse, touch and keyboard input;
- responsive keyboard octave counts;
- source maps and rebuilt minified files;
- no new JavaScript errors.

## Versioning and upgrades

- Update `$plugin->version` and `$plugin->release` in `version.php`.
- Add an upgrade savepoint in `db/upgrade.php` when database rows or assets need refreshing.
- Purge JavaScript/theme caches with `purge_caches()` when front-end assets change.
- Keep `db/install.xml` and upgrade steps consistent.
- Never rewrite an existing savepoint; add a new one.

## Privacy, security and compatibility

- The privacy provider is a `null_provider`; the plugin does not store personal user data.
- The repair page requires `moodle/question:config` and a session key for writes.
- The live audio service validates the checksum, context and question attempt before returning data.
- Escape all material rendered into HTML/XML. Keep XML generated with `htmlspecialchars(..., ENT_QUOTES | ENT_XML1, 'UTF-8')`.
- Preserve canonical stored answer formats so existing questions, imports and grades continue to work.
- Keep the legacy compatibility modules unless a migration is explicitly planned.

## Third-party components

See `thirdpartylibs.xml` and `LICENSE` for authoritative details. The main components are:

- Music Theory GUI and Keyboard Input (MIT);
- the PHP Music Theory library (MIT);
- abcjs (MIT);
- MuseScore General Lite samples (MIT);
- Noto Music font (SIL OFL 1.1).
