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
 * CLI wrapper for the music theory question option repairer.
 *
 * The same functionality is available in the web UI at
 * Site administration → Plugins → Question types → Music theory.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState
define('CLI_SCRIPT', true);

// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

if (PHP_SAPI !== 'cli') {
    exit(1);
}

[$options, $unrecognised] = cli_get_params(
    [
        'help' => false,
        'apply' => false,
        'include-tentative' => false,
        'questionid' => 0,
    ],
    [
        'h' => 'help',
        'q' => 'questionid',
    ]
);

if ($unrecognised) {
    cli_error('Unrecognised option(s): ' . implode(' ', $unrecognised));
}

if ($options['help']) {
    echo "Repairs music theory questions that have no qtype_musictheory option row.\n\n";
    echo "Options:\n";
    echo "  --apply               Write the reconstructed option rows (default is a dry-run).\n";
    echo "  --include-tentative   Also write low-confidence reconstructions.\n";
    echo "  -q, --questionid=N    Only process one question id.\n";
    echo "  -h, --help            Show this help.\n";
    exit(0);
}

$apply = !empty($options['apply']);
$includetentative = !empty($options['include-tentative']);
$onlyquestion = (int) $options['questionid'];

$repairer = new \qtype_musictheory\local\repairer();
$orphans = $repairer->get_orphans($onlyquestion);

if (!$orphans) {
    cli_writeln(get_string('repairnothing', 'qtype_musictheory'));
    exit(0);
}

cli_heading(get_string('repairmissingoptions', 'qtype_musictheory') . ' (' . count($orphans) . ')');
if (!$apply) {
    cli_writeln(get_string('repairdryrun', 'qtype_musictheory') . ' — ' . get_string('repair_nothingwritten', 'qtype_musictheory'));
}
cli_writeln('');

$stats = ['high' => 0, 'tentative' => 0, 'unrecoverable' => 0, 'written' => 0];

foreach ($orphans as $orphan) {
    $analysis = $repairer->analyse($orphan);
    $confidence = $analysis['confidence'];

    if ($confidence === 'unrecoverable') {
        $stats['unrecoverable']++;
        cli_writeln(sprintf(
            '[%d] %s: %s',
            $orphan->id,
            $orphan->name,
            get_string('repair_confidence_unrecoverable', 'qtype_musictheory')
        ));
        continue;
    }

    $stats[$confidence]++;
    $line = sprintf('[%d] %s: %s (%s)', $orphan->id, $orphan->name, $analysis['subtype'], $confidence);
    if (!empty($analysis['notes'])) {
        $line .= ' - ' . implode('; ', $analysis['notes']);
    }
    cli_writeln($line);

    if ($apply && ($confidence === 'high' || $includetentative)) {
        if ($repairer->write($orphan, $analysis)) {
            $stats['written']++;
            cli_writeln('    -> ' . get_string('repair_status_written', 'qtype_musictheory'));
        }
    } else if ($apply) {
        cli_writeln('    -> ' . get_string('repair_status_skipped', 'qtype_musictheory'));
    }
}

cli_writeln('');
cli_heading('Summary');
cli_writeln('High confidence: ' . $stats['high']);
cli_writeln('Tentative:       ' . $stats['tentative']);
cli_writeln('Unrecoverable:   ' . $stats['unrecoverable']);
if ($apply) {
    cli_writeln(get_string('repairwritten', 'qtype_musictheory', $stats['written']));
    if ($stats['written'] > 0) {
        purge_caches();
    }
} else {
    cli_writeln(get_string('repair_nothingwritten', 'qtype_musictheory'));
}
