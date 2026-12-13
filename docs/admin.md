# Administrator guide: Music theory question type

This guide covers installation, site settings, repair, maintenance and troubleshooting for the `qtype_musictheory` plugin.

## Requirements

- Moodle 5.2 or 5.3.
- PHP 8.3 or later (tested with PHP 8.3 and 8.4).
- JavaScript enabled in the student browser.
- Audio output for listening questions.
- A database supported by Moodle.

The plugin does not contact external services. Playback is generated in the browser with the offline Web Audio engine. A local sample bank ships with the plugin and is used where available.

## Installation

1. Copy the `musictheory` directory to your Moodle question type directory:
   - Moodle 5.x: `[moodleroot]/public/question/type/musictheory`
   - Older layouts: `[moodleroot]/question/type/musictheory`
2. Log in as an administrator and open **Site administration > Notifications**.
3. Run the database upgrade when prompted.
4. Purge caches if the site does not refresh the new question type automatically.

From the command line, after copying the plugin:

```bash
php admin/cli/upgrade.php
php admin/cli/purge_caches.php
```

Use the paths appropriate for your Moodle layout.

## Site settings

The plugin adds these administration pages:

### Default note naming

**Site administration > Plugins > Question types > Music theory**

The site default controls how note, key and chord names are displayed when a question does not override the setting. Options are:

- English (`C`, `C#`, `Bb`);
- fixed do with symbols (`Do`, `Do#`, `Sib`);
- fixed do with words (`Do dièse`, `Si bémol`);
- German (`C`, `Cis`, `B`, `H`).

This setting affects display only. Stored answers, grading, exports and imported ABC remain in canonical English letter/accidental form, so changing the default does not alter existing questions or results.

### Repair missing question options

**Site administration > Plugins > Question types > Music theory - repair missing question options**

Use this tool when old or imported questions show errors such as “Failed to load question options”. It finds music theory questions that have no row in the `qtype_musictheory` options table and attempts to reconstruct the row from:

- the stored question text;
- the options XML saved in question attempts;
- safe defaults when the original material cannot be recovered.

Workflow:

1. Click **Preview** to review the proposed subtype, recovered fields and defaults.
2. Check the confidence level for each question.
3. Click **Repair high-confidence questions** to write only high-confidence reconstructions.
4. Tick **Also include low-confidence reconstructions** only after reviewing the tentative rows.

Low-confidence rows use defaults for parts of the prompt and should be reviewed by a teacher before students use the question. If neither the question text nor attempt data contains the material, the original content can only be restored by re-importing the original question XML.

## Command-line repair

The same repair is available from the command line:

```bash
php public/question/type/musictheory/cli/repair_missing_options.php
```

Common options:

```text
--apply               Write the reconstructed option rows. Default is a dry run.
--include-tentative   Also write low-confidence reconstructions.
-q, --questionid=N    Process only one question id.
-h, --help            Show command help.
```

Adjust the script path for your Moodle layout. Run a dry run first, review the output, then use `--apply`.

## Permissions and capabilities

The plugin does not define custom capabilities. It uses Moodle's standard question capabilities:

- Teachers need the normal question-bank capabilities to create, edit, preview and use music theory questions.
- The repair page requires `moodle/question:config` at the system level.
- The CLI repair script requires shell access to the server.
- Students need the normal quiz/question attempt capabilities.

## Data storage and privacy

Each music theory question has a row in the `qtype_musictheory` table. It stores:

- the subtype and grading strategy;
- the subtype options XML and, for random questions, the random options XML;
- playback, display and answer-requirement settings;
- the optional note-naming override and keyboard-input setting.

Student responses and attempt history are stored by Moodle's core question engine, not in a separate plugin table.

The plugin declares a null privacy provider and does not store personal user data. Local browser preferences for the piano picker (key labels, sound preference, octave mode) are stored in the browser's `localStorage` and are not sent to the server.

Backups and restores use the plugin's `backup/moodle2` classes together with core question backup. Back up the database and Moodle data directory before large imports, restores or upgrades.

## Playback, audio and browser support

- Playback uses the browser's Web Audio API. The browser may require a user gesture (the Play button) before audio starts.
- The plugin ships a local sample bank for melodic instruments and percussion. If a sample cannot be used, the engine can fall back to synthesis.
- No external soundfont, CDN or third-party audio service is required.
- If playback is silent, check the browser console, the site's JavaScript delivery, the device volume and the browser's autoplay/audio permissions.

## Upgrades and caches

The plugin has upgrade savepoints for its database and asset changes. After upgrading:

1. Run the Moodle upgrade.
2. Purge caches if CSS, JavaScript or play-button icons do not refresh.
3. Check a sample question of each type you use.
4. If a site theme overrides question styles, verify that the theme still provides Bootstrap-compatible button and form styles.

No scheduled tasks or cron jobs are required for normal operation.

## Troubleshooting

### “Failed to load question options”

The question has no row in `qtype_musictheory`. Run the repair tool, using **Preview** first. If the material cannot be recovered, re-import the original question XML.

### A question opens but the editor is missing

- Check that JavaScript is enabled and that the current theme or a local plugin is not breaking Moodle's AMD loader.
- Purge JavaScript and theme caches.
- Check the browser console and Moodle debugging output.
- Test with a standard theme such as Boost.

### No audio

- Press the Play button again after the page has loaded.
- Check the browser's audio permission for the site.
- Check the device volume and any muted tab.
- Confirm that the browser supports the Web Audio API.
- If the question uses embedded audio, verify the media file is present in the question text.

### Play/stop icons appear blank

The icons use Moodle core `t/play` and `t/stop` images through CSS masks. Purge theme caches and verify that core icons are present in the Moodle `pix/t` directory. A theme that removes core icon assets or overrides the button CSS can affect this display.

### The keyboard is missing in review

This is expected. During review, keyboard input is replaced by a compact read-only note summary. The full keyboard is an answering tool and is not displayed after submission.

### The active voice is not highlighted in review

This is also expected. Active-voice emphasis is limited to editing and answering. In review, all voices are displayed equally.

### A student cannot switch between staff and piano

The teacher may have set **Piano keyboard input** to **Staff only** or **Piano keyboard only**. Changing that setting affects future displays of the question.

### A generated random question looks too hard or too easy

Open the question settings and review the difficulty preset and custom generation options. For fixed composition questions, use **Generate** to replace the material; the generation settings are not saved with the question, so regenerate and save the material you want.

## Logs and diagnostics

For an issue that is not resolved by a cache purge:

1. Enable Moodle debugging for the site (temporarily).
2. Reproduce the problem as a student.
3. Check the browser console for JavaScript errors.
4. Check the web server and Moodle logs.
5. Check whether the same question works in a standard theme and with other plugins temporarily disabled.
6. Record the plugin version from **Site administration > Plugins > Plugins overview**.

The plugin version and release are also in `version.php`.

## Backup and restore checklist

Before upgrading or moving the site:

- back up the Moodle database;
- back up the Moodle data directory (uploaded media and embedded files);
- confirm that question bank exports are available for critical questions;
- test restore on a development copy;
- after restoring, check the repair page for orphaned question options.
