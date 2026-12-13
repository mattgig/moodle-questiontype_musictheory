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
 * Admin page that repairs music theory questions whose option row is missing.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
require_capability('moodle/question:config', context_system::instance());

$url = new moodle_url('/question/type/musictheory/repair.php');
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('repairmissingoptions', 'qtype_musictheory'));
$PAGE->set_heading(get_string('repairmissingoptions', 'qtype_musictheory'));

$action = optional_param('action', '', PARAM_ALPHA);
$includetentative = optional_param('include_tentative', 0, PARAM_BOOL);

$repairer = new \qtype_musictheory\local\repairer();
$orphans = $repairer->get_orphans();

$analyses = [];
$written = 0;
$applying = false;

if ($action === 'apply') {
    require_sesskey();
    $applying = true;
    foreach ($orphans as $orphan) {
        $analysis = $repairer->analyse($orphan);
        if (
            $analysis['confidence'] === 'high' ||
                ($includetentative && $analysis['confidence'] === 'tentative')
        ) {
            if ($repairer->write($orphan, $analysis)) {
                $written++;
                $analysis['written'] = true;
            }
        }
        $analyses[$orphan->id] = $analysis;
    }
    if ($written > 0) {
        purge_caches();
    }
} else if ($action === 'preview') {
    foreach ($orphans as $orphan) {
        $analyses[$orphan->id] = $repairer->analyse($orphan);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('repairmissingoptions', 'qtype_musictheory'));
echo html_writer::tag('p', get_string('repairmissingoptions_intro', 'qtype_musictheory'));

if (!$orphans) {
    echo $OUTPUT->notification(get_string('repairnothing', 'qtype_musictheory'), 'notifysuccess');
    echo $OUTPUT->footer();
    exit;
}

if ($analyses) {
    $confidencelabels = [
        'high' => get_string('repair_confidence_high', 'qtype_musictheory'),
        'tentative' => get_string('repair_confidence_tentative', 'qtype_musictheory'),
        'unrecoverable' => get_string('repair_confidence_unrecoverable', 'qtype_musictheory'),
    ];
    $table = new html_table();
    $table->head = [
        get_string('repair_col_id', 'qtype_musictheory'),
        get_string('repair_col_name', 'qtype_musictheory'),
        get_string('repair_col_text', 'qtype_musictheory'),
        get_string('repair_col_attempts', 'qtype_musictheory'),
        get_string('repair_col_subtype', 'qtype_musictheory'),
        get_string('repair_col_confidence', 'qtype_musictheory'),
        get_string('repair_col_notes', 'qtype_musictheory'),
        get_string('repair_col_status', 'qtype_musictheory'),
    ];
    $table->attributes['class'] = 'generaltable';
    foreach ($analyses as $analysis) {
        if (!empty($analysis['written'])) {
            $status = get_string('repair_status_written', 'qtype_musictheory');
        } else if ($applying) {
            $status = get_string('repair_status_skipped', 'qtype_musictheory');
        } else {
            $status = get_string('repair_status_none', 'qtype_musictheory');
        }
        $table->data[] = [
            $analysis['questionid'],
            s($analysis['name']),
            $analysis['textsnippet'] !== '' ? s($analysis['textsnippet']) : '-',
            (int) $analysis['attemptcount'],
            $analysis['subtype'] !== null ? s($analysis['subtype']) : '',
            isset($confidencelabels[$analysis['confidence']]) ? $confidencelabels[$analysis['confidence']] : '',
            s(implode('; ', $analysis['notes'])),
            $status,
        ];
    }
    echo html_writer::table($table);
    if ($applying) {
        echo $OUTPUT->notification(
            get_string('repairwritten', 'qtype_musictheory', $written),
            $written > 0 ? 'notifysuccess' : 'notifyproblem'
        );
    }
}

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out_omit_querystring()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::tag('p', html_writer::checkbox(
    'include_tentative',
    1,
    $includetentative,
    get_string('repairincludetentative', 'qtype_musictheory')
));
echo html_writer::tag(
    'button',
    get_string('repairdryrun', 'qtype_musictheory'),
    ['type' => 'submit', 'name' => 'action', 'value' => 'preview', 'class' => 'btn btn-secondary']
);
echo ' ';
echo html_writer::tag(
    'button',
    get_string('repairapply', 'qtype_musictheory'),
    ['type' => 'submit', 'name' => 'action', 'value' => 'apply', 'class' => 'btn btn-primary']
);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
