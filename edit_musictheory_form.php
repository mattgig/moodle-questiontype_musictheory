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
 * Editing form for music theory questions.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

require_once(__DIR__ . '/question.php');

/**
 * Musictheory question editing form definition.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_edit_form extends question_edit_form {
    /** @var string The subtype currently being edited. */
    private $currentsubtype = '';

    /**
     * Handles the definition inner operation.
     *
     * @param mixed $mform The parameter value.
     */
    protected function definition_inner($mform) {

        global $PAGE;

        $PAGE->requires->js_call_amd('qtype_musictheory/editform', 'init');
        $PAGE->requires->js_call_amd('qtype_musictheory/notenaming', 'init');

        /*  Removes the required rule for the question text.
            This overrides the private variables _rules and _required in the PEAR
            Quickform library ([moodle]\lib\pear\HTML\QuickForm.php). It isn't ideal,
            but it is likely to require less plugin upgrades than overriding definition()
            in edit_question_form. */
        if (isset($mform->_rules['questiontext'])) {
            unset($mform->_rules['questiontext']);
        }
        if (isset($mform->_required)) {
            $mform->_required = array_diff($mform->_required, ['questiontext']);
        }

        $mform->addElement('header', 'hdrquestionoptions', get_string('section_task', 'qtype_musictheory'));

        $mform->setExpanded('hdrquestionoptions');

        if (!isset($this->question->options)) {
            $selectoptionsqtype = [
                'note-write'                       => get_string('qtype_note-write', 'qtype_musictheory'),
                'note-write-random'                => get_string('qtype_note-write-random', 'qtype_musictheory'),
                'note-identify'                    => get_string('qtype_note-identify', 'qtype_musictheory'),
                'note-identify-random'             => get_string('qtype_note-identify-random', 'qtype_musictheory'),
                'note-aural-write'                 => get_string('qtype_note-aural-write', 'qtype_musictheory'),
                'note-aural-identify'              => get_string('qtype_note-aural-identify', 'qtype_musictheory'),
                'keyboard-input'                   => get_string('qtype_keyboard-input', 'qtype_musictheory'),
                'keyboard-input-random'            => get_string('qtype_keyboard-input-random', 'qtype_musictheory'),
                'keysignature-write'               => get_string('qtype_keysignature-write', 'qtype_musictheory'),
                'keysignature-write-random'        => get_string('qtype_keysignature-write-random', 'qtype_musictheory'),
                'keysignature-identify'            => get_string('qtype_keysignature-identify', 'qtype_musictheory'),
                'keysignature-identify-random'     => get_string('qtype_keysignature-identify-random', 'qtype_musictheory'),
                'interval-write'                   => get_string('qtype_interval-write', 'qtype_musictheory'),
                'interval-write-random'            => get_string('qtype_interval-write-random', 'qtype_musictheory'),
                'interval-identify'                => get_string('qtype_interval-identify', 'qtype_musictheory'),
                'interval-identify-random'         => get_string('qtype_interval-identify-random', 'qtype_musictheory'),
                'scale-write'                      => get_string('qtype_scale-write', 'qtype_musictheory'),
                'scale-write-random'               => get_string('qtype_scale-write-random', 'qtype_musictheory'),
                'scale-identify'                   => get_string('qtype_scale-identify', 'qtype_musictheory'),
                'scale-identify-random'            => get_string('qtype_scale-identify-random', 'qtype_musictheory'),
                'chordquality-write'               => get_string('qtype_chordquality-write', 'qtype_musictheory'),
                'chordquality-write-random'        => get_string('qtype_chordquality-write-random', 'qtype_musictheory'),
                'chordquality-identify'            => get_string('qtype_chordquality-identify', 'qtype_musictheory'),
                'chordquality-identify-random'     => get_string('qtype_chordquality-identify-random', 'qtype_musictheory'),
                'chord-aural-write'                => get_string('qtype_chord-aural-write', 'qtype_musictheory'),
                'chord-aural-identify'             => get_string('qtype_chord-aural-identify', 'qtype_musictheory'),
                'harmonicfunction-write'           => get_string('qtype_harmonicfunction-write', 'qtype_musictheory'),
                'harmonicfunction-write-random'    => get_string('qtype_harmonicfunction-write-random', 'qtype_musictheory'),
                'harmonicfunction-identify'        => get_string('qtype_harmonicfunction-identify', 'qtype_musictheory'),
                'harmonicfunction-identify-random' => get_string('qtype_harmonicfunction-identify-random', 'qtype_musictheory'),
                'rhythm-write'                     => get_string('qtype_rhythm-write', 'qtype_musictheory'),
                'rhythm-write-random'              => get_string('qtype_rhythm-write-random', 'qtype_musictheory'),
                'melody-write'                     => get_string('qtype_melody-write', 'qtype_musictheory'),
                'melody-write-random'              => get_string('qtype_melody-write-random', 'qtype_musictheory'),
                'chordprogression-write'           => get_string('qtype_chordprogression-write', 'qtype_musictheory'),
                'chordprogression-write-random'    => get_string(
                    'qtype_chordprogression-write-random',
                    'qtype_musictheory'
                ),
                'polyphony-write'                  => get_string('qtype_polyphony-write', 'qtype_musictheory'),
                'polyphony-write-random'           => get_string('qtype_polyphony-write-random', 'qtype_musictheory'),
                'score-analysis'                   => get_string('qtype_score-analysis', 'qtype_musictheory'),
                'score-match'                      => get_string('qtype_score-match', 'qtype_musictheory'),
            ];

            $musicqtypeselect = $mform->createElement('select', 'musictheory_musicqtype', '', $selectoptionsqtype);

            $btnmusicqtype = 'musictheory_updatemusicqtype';
            $btnqtypestring = get_string('updatemusicqtype', 'qtype_musictheory');
            $mform->registerNoSubmitButton($btnmusicqtype);
            $btnupdateqtype = $mform->createElement('submit', $btnmusicqtype, $btnqtypestring);

            $musicqtypearray = [];
            $musicqtypearray[] = & $musicqtypeselect;
            $musicqtypearray[] = & $btnupdateqtype;
            $typelabel = get_string('musicqtype', 'qtype_musictheory');
            $mform->addGroup($musicqtypearray, 'musictheory_musicqtypeelementgroup', $typelabel, [' '], false);
            $mform->addRule('musictheory_musicqtypeelementgroup', null, 'required', null, 'client');
        } else {
            // Disable the music question type option during an existing question edit, to avoid
            // existing question attempts behaving unexpectedly.
            $text = get_string('qtype_' . $this->question->options->musictheory_musicqtype, 'qtype_musictheory');
            $label = get_string('musicqtype', 'qtype_musictheory');
            $mform->addElement('static', 'staticelement_musicqtype', $label, $text);
            $musicqtype = $this->question->options->musictheory_musicqtype;
            $mform->addElement('hidden', 'musictheory_musicqtype', $musicqtype, 'qtype_musictheory');
            $mform->setType('musictheory_musicqtype', PARAM_TEXT);
        }

        $currentmusicqtype = optional_param('musictheory_musicqtype', '', PARAM_TEXT);
        if ($currentmusicqtype == '') {
            if (isset($this->question->options->musictheory_musicqtype)) {
                $currentmusicqtype = $this->question->options->musictheory_musicqtype;
            } else {
                $currentmusicqtype = 'note-write';
            }
        }

        $randomquestion = (strpos($currentmusicqtype, '-random') !== false);
        $taskdescription = $randomquestion ?
                get_string('randomquestion_explanation', 'qtype_musictheory') :
                get_string('fixedquestion_explanation', 'qtype_musictheory');
        $mform->addElement('static', 'musictheory_taskdescription', '', $taskdescription);

        $notenamingoptions = [
            '' => get_string(
                'notenaming_sitedefault',
                'qtype_musictheory',
                \qtype_musictheory\local\note_names::system_options()[\qtype_musictheory\local\note_names::get_site_default()]
            ),
        ] + \qtype_musictheory\local\note_names::system_options();
        $mform->addElement(
            'select',
            'musictheory_notenaming',
            get_string('notenaming', 'qtype_musictheory'),
            $notenamingoptions,
            [
                    'data-musictheory-site-default' =>
                            \qtype_musictheory\local\note_names::get_site_default(),
            ]
        );
        $mform->setDefault('musictheory_notenaming', '');
        $mform->addHelpButton('musictheory_notenaming', 'notenaming', 'qtype_musictheory');

        if (!\qtype_musictheory\local\subtype_registry::exists($currentmusicqtype)) {
            $currentmusicqtype = 'note-write';
        }
        $this->currentsubtype = $currentmusicqtype;
        $randomquestion = (strpos($currentmusicqtype, '-random') !== false);
        $st = new qtype_musictheory_strategy_all_or_nothing();
        $class = \qtype_musictheory\local\subtype_registry::get_question_class($currentmusicqtype);
        $qu = new $class($st);
        $supportedgradingstrategies = $qu->get_supported_grading_strategies();
        $selectoptionsgradingstrategy = [];
        foreach ($supportedgradingstrategies as $strategyid) {
            $selectoptionsgradingstrategy[$strategyid] = get_string($strategyid, 'qtype_musictheory');
        }

        $mform->addElement('header', 'hdrgrading', get_string('section_grading', 'qtype_musictheory'));
        $strlbl = get_string('musictheory_gradingstrategy', 'qtype_musictheory');
        if (count($selectoptionsgradingstrategy) > 1) {
            $mform->addElement('select', 'musictheory_gradingstrategy', $strlbl, $selectoptionsgradingstrategy);
            $mform->addRule('musictheory_gradingstrategy', null, 'required', null, 'client');
            $helplbl = 'musictheory_gradingstrategy_' . $currentmusicqtype;
            if (strpos($helplbl, '-random') !== false) {
                $helplbl = substr($helplbl, 0, strlen($helplbl) - 7);
            }
            $mform->addHelpButton('musictheory_gradingstrategy', $helplbl, 'qtype_musictheory');
        } else {
            $strategyid = reset($supportedgradingstrategies);
            $mform->addElement(
                'static',
                'musictheory_gradingstrategy_static',
                $strlbl,
                get_string('grading_allornothing_short', 'qtype_musictheory')
            );
            $mform->addElement('hidden', 'musictheory_gradingstrategy', $strategyid);
            $mform->setType('musictheory_gradingstrategy', PARAM_TEXT);
        }

        if (\qtype_musictheory\local\subtype_registry::exists($currentmusicqtype)) {
            $editmethod = \qtype_musictheory\local\subtype_registry::get_edit_method($currentmusicqtype);
        } else {
            $editmethod = 'add_keysignature_write_options';
        }
        if (!method_exists($this, $editmethod)) {
            $editmethod = 'add_keysignature_write_options';
        }
        $this->$editmethod($mform);
        if ($randomquestion) {
            $this->add_random_examples_option($mform);
        }
        if (\qtype_musictheory\local\form_preview::supports($currentmusicqtype)) {
            $this->add_preview_options($mform);
        }

        $withmetronome = (strpos($currentmusicqtype, 'rhythm') !== false ||
                strpos($currentmusicqtype, 'melody') !== false ||
                strpos($currentmusicqtype, 'chordprogression') !== false ||
                strpos($currentmusicqtype, 'polyphony') !== false);
        if ($currentmusicqtype !== 'score-analysis') {
            $mform->addElement('header', 'hdradvanced', get_string('section_advanced', 'qtype_musictheory'));
            $mform->setExpanded('hdradvanced', false);
            $this->add_audio_options($mform, strpos($currentmusicqtype, 'rhythm') !== false, $withmetronome);
        }

        $this->add_interactive_settings(true, true);
    }

    /**
     * Adds form options for the note writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_note_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef', true);
        $this->add_note_option($mform, 'givennote', get_string('notelbl', 'qtype_musictheory'), true, true);
        $this->add_includealterations_option($mform);
        $this->add_considerregister_option($mform);
        $mform->disabledIf('musictheory_givennoteaccidental', 'musictheory_includealterations', 'notchecked');
        $mform->disabledIf('musictheory_givennoteregister', 'musictheory_considerregister', 'notchecked');
        $this->add_keyboard_input_option($mform);
    }

    /**
     * Adds form options for the note identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_note_identification_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef', true);
        $this->add_note_option($mform, 'givennote', get_string('notelbl', 'qtype_musictheory'), true, true);
        $this->add_includealterations_option($mform);
        $this->add_considerregister_option($mform);
        $mform->disabledIf('musictheory_givennoteaccidental', 'musictheory_includealterations', 'notchecked');
    }

    /**
     * Adds form options for the random note writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_note_write_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random', true);
        $this->add_includealterations_option($mform);
        $this->add_considerregister_option($mform);
        if ($this->currentsubtype === 'note-write-random') {
            $this->add_keyboard_input_option($mform);
        }
        $this->add_random_simplification_options($mform);
    }

    /**
     * Adds form options for the aural note writing subtype (listen and notate).
     *
     * @param object $mform the form being built.
     */
    private function add_note_aural_write_options($mform) {
        $this->add_note_write_options($mform);
    }

    /**
     * Adds form options for the aural note identification subtype (listen and identify).
     *
     * @param object $mform the form being built.
     */
    private function add_note_aural_identify_options($mform) {
        $this->add_note_identification_options($mform);
    }

    /**
     * Adds the optional piano keyboard input setting.
     *
     * @param object $mform The form being built.
     * @param bool $editorpiano Whether the setting configures an auxiliary editor panel.
     */
    private function add_keyboard_input_option($mform, bool $editorpiano = false) {
        $this->add_section_header($mform, 'hdranswerrequirements', 'section_answerrequirements');
        $options = $editorpiano ? [
                '0' => get_string('keyboardinput_editor_off', 'qtype_musictheory'),
                '1' => get_string('keyboardinput_editor_optional', 'qtype_musictheory'),
                '2' => get_string('keyboardinput_editor_default', 'qtype_musictheory'),
        ] : [
                '0' => get_string('keyboardinput_off', 'qtype_musictheory'),
                '1' => get_string('keyboardinput_optional', 'qtype_musictheory'),
                '2' => get_string('keyboardinput_only', 'qtype_musictheory'),
        ];
        $mform->addElement(
            'select',
            'musictheory_keyboardinput',
            get_string('keyboardinput', 'qtype_musictheory'),
            $options
        );
        $mform->setType('musictheory_keyboardinput', PARAM_INT);
        $mform->setDefault('musictheory_keyboardinput', 0);
        $mform->addHelpButton(
            'musictheory_keyboardinput',
            $editorpiano ? 'keyboardinput_editor' : 'keyboardinput',
            'qtype_musictheory'
        );
    }

    /**
     * Adds the shared audio/playback options (reference note, replay limit,
     * tempo and instrument) under the current form section.
     *
     * @param object $mform the form being built.
     * @param bool $percussion Whether this is a percussion question.
     * @param bool $metronomesupported Whether metronome options are supported.
     */
    private function add_audio_options($mform, $percussion = false, $metronomesupported = false) {
        $mform->addElement(
            'text',
            'musictheory_reference',
            get_string('reference', 'qtype_musictheory'),
            ['size' => 6]
        );
        $mform->setType('musictheory_reference', PARAM_TEXT);
        $mform->addHelpButton('musictheory_reference', 'reference', 'qtype_musictheory');

        $mform->addElement(
            'text',
            'musictheory_replaylimit',
            get_string('replaylimit', 'qtype_musictheory'),
            ['size' => 4]
        );
        $mform->setType('musictheory_replaylimit', PARAM_INT);
        $mform->setDefault('musictheory_replaylimit', 0);
        $mform->addHelpButton('musictheory_replaylimit', 'replaylimit', 'qtype_musictheory');

        $mform->addElement('text', 'musictheory_tempo', get_string('tempo', 'qtype_musictheory'), ['size' => 4]);
        $mform->setType('musictheory_tempo', PARAM_INT);
        $mform->setDefault('musictheory_tempo', 90);

        if ($percussion) {
            $selectoptionsinstrument = [
                'woodblock' => get_string('percussion_woodblock', 'qtype_musictheory'),
                'clave'     => get_string('percussion_clave', 'qtype_musictheory'),
                'cowbell'   => get_string('percussion_cowbell', 'qtype_musictheory'),
                'snare'     => get_string('percussion_snare', 'qtype_musictheory'),
                'hihat'     => get_string('percussion_hihat', 'qtype_musictheory'),
                'kick'      => get_string('percussion_kick', 'qtype_musictheory'),
                'tom'       => get_string('percussion_tom', 'qtype_musictheory'),
                'clap'      => get_string('percussion_clap', 'qtype_musictheory'),
            ];
            $defaultinstrument = 'woodblock';
        } else {
            $selectoptionsinstrument = [
                'piano'       => get_string('instrument_piano', 'qtype_musictheory'),
                'epiano'      => get_string('instrument_epiano', 'qtype_musictheory'),
                'organ'       => get_string('instrument_organ', 'qtype_musictheory'),
                'clarinet'    => get_string('instrument_clarinet', 'qtype_musictheory'),
                'guitar'      => get_string('instrument_guitar', 'qtype_musictheory'),
                'harpsichord' => get_string('instrument_harpsichord', 'qtype_musictheory'),
                'marimba'     => get_string('instrument_marimba', 'qtype_musictheory'),
                'strings'     => get_string('instrument_strings', 'qtype_musictheory'),
                'violin'      => get_string('instrument_violin', 'qtype_musictheory'),
                'flute'       => get_string('instrument_flute', 'qtype_musictheory'),
                'cello'       => get_string('instrument_cello', 'qtype_musictheory'),
                'trumpet'     => get_string('instrument_trumpet', 'qtype_musictheory'),
                'harp'        => get_string('instrument_harp', 'qtype_musictheory'),
                'bells'       => get_string('instrument_bells', 'qtype_musictheory'),
                'xylophone'   => get_string('instrument_xylophone', 'qtype_musictheory'),
                'steeldrum'   => get_string('instrument_steeldrum', 'qtype_musictheory'),
                'banjo'       => get_string('instrument_banjo', 'qtype_musictheory'),
                'sitar'       => get_string('instrument_sitar', 'qtype_musictheory'),
                'accordion'   => get_string('instrument_accordion', 'qtype_musictheory'),
                'harmonica'   => get_string('instrument_harmonica', 'qtype_musictheory'),
                'oboe'        => get_string('instrument_oboe', 'qtype_musictheory'),
                'altosax'     => get_string('instrument_altosax', 'qtype_musictheory'),
                'trombone'    => get_string('instrument_trombone', 'qtype_musictheory'),
                'tuba'        => get_string('instrument_tuba', 'qtype_musictheory'),
                'choir'       => get_string('instrument_choir', 'qtype_musictheory'),
                'piccolo'     => get_string('instrument_piccolo', 'qtype_musictheory'),
            ];
            $defaultinstrument = 'piano';
        }
        \core_collator::asort($selectoptionsinstrument, \core_collator::SORT_NATURAL);
        $mform->addElement(
            'select',
            'musictheory_instrument',
            get_string('instrument', 'qtype_musictheory'),
            $selectoptionsinstrument
        );
        $mform->setType('musictheory_instrument', PARAM_ALPHA);
        $mform->setDefault('musictheory_instrument', $defaultinstrument);

        $mform->addElement('advcheckbox', 'musictheory_playanswer', get_string('playanswer', 'qtype_musictheory'));
        $mform->setDefault('musictheory_playanswer', 1);
        $mform->addHelpButton('musictheory_playanswer', 'playanswer', 'qtype_musictheory');

        $mform->addElement(
            'advcheckbox',
            'musictheory_studentinstrument',
            get_string('studentinstrument', 'qtype_musictheory')
        );
        $mform->setDefault('musictheory_studentinstrument', 0);
        $mform->addHelpButton('musictheory_studentinstrument', 'studentinstrument', 'qtype_musictheory');

        if ($metronomesupported) {
            $mform->addElement('advcheckbox', 'musictheory_metronome', get_string('metronome', 'qtype_musictheory'));
            $mform->setDefault('musictheory_metronome', 0);
            $mform->addHelpButton('musictheory_metronome', 'metronome', 'qtype_musictheory');
            $mform->addElement('advcheckbox', 'musictheory_countin', get_string('countin', 'qtype_musictheory'));
            $mform->setDefault('musictheory_countin', 0);
            $mform->addHelpButton('musictheory_countin', 'countin', 'qtype_musictheory');
            $mform->addElement(
                'advcheckbox',
                'musictheory_useembeddedaudio',
                get_string('useembeddedaudio', 'qtype_musictheory')
            );
            $mform->setDefault('musictheory_useembeddedaudio', 0);
            $mform->addHelpButton(
                'musictheory_useembeddedaudio',
                'useembeddedaudio',
                'qtype_musictheory'
            );
        }
    }

    /**
     * Adds form options for the keyboard input subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keyboard_input_options($mform) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $lbl = get_string('includestaticnote', 'qtype_musictheory');
        $mform->addElement('advcheckbox', 'musictheory_includestaticnote', $lbl);
        $this->add_note_option(
            $mform,
            'staticnote',
            get_string('givennoteelementgroup', 'qtype_musictheory'),
            false,
            true,
            true,
            [0, 8]
        );
        $mform->disabledIf('musictheory_staticnoteelementgroup', 'musictheory_includestaticnote', 'notchecked');

        $this->add_note_option($mform, 'givennote', get_string('answerlbl', 'qtype_musictheory'), true, true, true, [0, 8]);
        $this->add_considerregister_option($mform);
        $mform->disabledIf('musictheory_givennoteregister', 'musictheory_considerregister', 'notchecked');

        $mform->addElement(
            'select',
            'musictheory_keyboardmode',
            get_string('keyboardmode', 'qtype_musictheory'),
            [
                    'single' => get_string('keyboardmode_single', 'qtype_musictheory'),
                    'chord' => get_string('keyboardmode_chord', 'qtype_musictheory'),
                    'sequence' => get_string('keyboardmode_sequence', 'qtype_musictheory'),
            ]
        );
        $mform->setType('musictheory_keyboardmode', PARAM_ALPHA);
        $mform->setDefault('musictheory_keyboardmode', 'single');
        $mform->addHelpButton('musictheory_keyboardmode', 'keyboardmode', 'qtype_musictheory');

        $mform->addElement(
            'text',
            'musictheory_keyboardnotes',
            get_string('keyboardnotes', 'qtype_musictheory'),
            ['size' => 40]
        );
        $mform->setType('musictheory_keyboardnotes', PARAM_TEXT);
        $mform->addHelpButton('musictheory_keyboardnotes', 'keyboardnotes', 'qtype_musictheory');
    }

    /**
     * Adds form options for the random keyboard input subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keyboard_input_random_options($mform) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $this->add_includealterations_option($mform);
        $this->add_considerregister_option($mform);
        $this->add_random_simplification_options($mform);
    }

    /**
     * Adds form options for the key signature writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keysignature_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_key_option($mform, false);
    }

    /**
     * Adds form options for the random key signature writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keysignature_write_identify_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_mode_option($mform, 'musictheory_mode_random', true, 'mode-random');
        $this->add_random_simplification_options($mform);
    }

    /**
     * Adds form options for the key signature identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_keysignature_identify_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_key_option($mform, true);
    }

    /**
     * Adds form options for the interval writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_interval_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_direction_option($mform, 'musictheory_direction', false, 'direction');
        $this->add_note_option($mform, 'givennote', get_string('givennoteelementgroup', 'qtype_musictheory'), true, true);
        $questionfields = [
            'size'    => 'musictheory_size',
            'quality' => 'musictheory_quality',
        ];
        $labelkey = 'musictheory_intervalelementgroup';
        $this->add_quality_size_option($mform, $questionfields, false, $labelkey);
        $this->add_keyboard_input_option($mform);
        $this->add_interval_playback_option($mform);
    }

    /**
     * Adds form options for the random interval writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_interval_write_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_direction_option($mform, 'musictheory_direction_random', true, 'direction-random');
        $questionfields = [
            'size'    => 'musictheory_size_random',
            'quality' => 'musictheory_quality_random',
        ];
        $labelkey = 'musictheory_intervalelementgroup_random';
        $this->add_quality_size_option($mform, $questionfields, true, $labelkey);
        $this->add_keyboard_input_option($mform);
        $this->add_interval_playback_option($mform);
        $this->add_random_simplification_options($mform);
    }

    /**
     * Adds form options for the interval identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_interval_identify_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_direction_option($mform, 'musictheory_direction', false, 'direction');
        $this->add_note_option($mform, 'givennote', get_string('givennoteelementgroup', 'qtype_musictheory'), true, true);
        $questionfields = [
            'size'    => 'musictheory_size',
            'quality' => 'musictheory_quality',
        ];
        $labelkey = 'musictheory_intervalelementgroup';
        $this->add_quality_size_option($mform, $questionfields, false, $labelkey);
        $this->add_interval_playback_option($mform);
    }

    /**
     * Adds form options for the random interval identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_interval_identify_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $questionfields = [
            'size'    => 'musictheory_size_random',
            'quality' => 'musictheory_quality_random',
        ];
        $labelkey = 'musictheory_intervalelementgroup_random';
        $this->add_quality_size_option($mform, $questionfields, true, $labelkey);
        $this->add_interval_playback_option($mform);
        $this->add_random_simplification_options($mform);
    }

    /**
     * Adds the interval playback mode option (melodic vs harmonic).
     *
     * @param object $mform The form being built.
     */
    private function add_interval_playback_option($mform) {
        $this->add_section_header($mform, 'hdrdisplay', 'section_display');
        $options = [
            'melodic'  => get_string('intervalplayback_melodic', 'qtype_musictheory'),
            'harmonic' => get_string('intervalplayback_harmonic', 'qtype_musictheory'),
        ];
        $mform->addElement(
            'select',
            'musictheory_intervalplayback',
            get_string('intervalplayback', 'qtype_musictheory'),
            $options
        );
        $mform->setDefault('musictheory_intervalplayback', 'melodic');
        $mform->addHelpButton('musictheory_intervalplayback', 'intervalplayback', 'qtype_musictheory');
    }

    /**
     * Adds the option to display the first note (or chord) of the material.
     *
     * This helps students who do not have absolute pitch to establish the
     * starting pitch of a melody, chord progression, or polyphonic dictation.
     *
     * @param object $mform The form being built.
     */
    private function add_showfirstnote_option($mform) {
        $this->add_section_header($mform, 'hdrdisplay', 'section_display');
        $mform->addElement(
            'advcheckbox',
            'musictheory_showfirstnote',
            get_string('showfirstnote', 'qtype_musictheory')
        );
        $mform->setDefault('musictheory_showfirstnote', 0);
        $mform->addHelpButton('musictheory_showfirstnote', 'showfirstnote', 'qtype_musictheory');
    }

    /**
     * Adds the option that restricts the note lengths students may use.
     *
     * @param object $mform The form being built.
     */
    private function add_allowed_durations_option($mform) {
        $this->add_section_header($mform, 'hdranswerrequirements', 'section_answerrequirements');
        $options = \qtype_musictheory\local\durations::labels();
        $this->add_checkbox_option_group(
            $mform,
            'musictheory_alloweddurations',
            'alloweddurations',
            $options,
            array_keys($options),
            'alloweddurations'
        );
    }

    /**
     * Adds form options for the scale writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_scale_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_note_option($mform, 'givennote', get_string('tonic', 'qtype_musictheory'), true, false);
        $this->add_scaletype_option($mform, 'musictheory_scaletype', false, 'scaletype');
        if ($this->currentsubtype === 'scale-write') {
            $this->add_keyboard_input_option($mform);
        }
        $this->add_includekeysignature_option($mform);
    }

    /**
     * Adds form options for the random scale writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_scale_write_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_scaletype_option($mform, 'musictheory_scaletype_random', true, 'scaletype-random');
        if ($this->currentsubtype === 'scale-write-random') {
            $this->add_keyboard_input_option($mform);
        }
        $this->add_includekeysignature_option($mform);
        $this->add_random_simplification_options($mform);
    }

    /**
     * Adds form options for the scale identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_scale_id_options($mform) {
        $this->add_scale_write_options($mform);
        $this->add_section_header($mform, 'hdransweroptions', 'section_answeroptions');
        $this->add_scaletype_option($mform, 'musictheory_possiblescalesinresponse', true, 'possiblescalesinresponse');
    }

    /**
     * Adds form options for the scale identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_scale_id_random_options($mform) {
        $this->add_scale_write_random_options($mform);
        $this->add_section_header($mform, 'hdransweroptions', 'section_answeroptions');
        $this->add_scaletype_option($mform, 'musictheory_possiblescalesinresponse', true, 'possiblescalesinresponse');
    }

    /**
     * Adds form options for the chord quality writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_chordquality_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_note_option($mform, 'givennote', get_string('chordroot', 'qtype_musictheory'), true, false, false);
        $this->add_chordquality_option($mform, 'musictheory_chordquality', false, 'chordquality');
        $this->add_keyboard_input_option($mform);
    }

    /**
     * Adds form options for the chord quality identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_chordquality_identify_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_note_option($mform, 'givennote', get_string('chordroot', 'qtype_musictheory'), true, false, true);
        $this->add_chordquality_option($mform, 'musictheory_chordquality', false, 'chordquality');
    }

    /**
     * Adds form options for the random chord quality writing subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_chordquality_write_identify_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef_random', true, 'clef-random');
        $this->add_chordquality_option($mform, 'musictheory_chordquality_random', true, 'chordquality-random');
        if ($this->currentsubtype === 'chordquality-write-random') {
            $this->add_keyboard_input_option($mform);
        }
        $this->add_random_simplification_options($mform);
    }

    /**
     * Adds form options for the aural chord writing subtype (listen and notate).
     *
     * @param object $mform the form being built.
     */
    private function add_chord_aural_write_options($mform) {
        $this->add_chordquality_write_options($mform);
    }

    /**
     * Adds form options for the aural chord identification subtype (listen and identify).
     *
     * @param object $mform the form being built.
     */
    private function add_chord_aural_identify_options($mform) {
        $this->add_chordquality_identify_options($mform);
    }

    /**
     * Adds form options for the rhythm dictation subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_rhythm_write_options($mform) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $this->add_timesig_option($mform, 'musictheory_rhythmtimesig', 'rhythmtimesig');

        $mform->addElement(
            'text',
            'musictheory_rhythmmeasures',
            get_string('rhythmmeasures', 'qtype_musictheory'),
            ['size' => 3]
        );
        $mform->setType('musictheory_rhythmmeasures', PARAM_INT);
        $mform->setDefault('musictheory_rhythmmeasures', 1);
        $this->add_allowed_durations_option($mform);

        $mform->addElement(
            'text',
            'musictheory_rhythm',
            get_string('rhythmanswer', 'qtype_musictheory'),
            ['size' => 40]
        );
        $mform->setType('musictheory_rhythm', PARAM_TEXT);
        $mform->addHelpButton('musictheory_rhythm', 'rhythmanswer', 'qtype_musictheory');

        $mform->addElement(
            'textarea',
            'musictheory_rhythm_abc',
            get_string('abcimport', 'qtype_musictheory'),
            ['rows' => 3, 'cols' => 40]
        );
        $mform->setType('musictheory_rhythm_abc', PARAM_RAW);
        $mform->addHelpButton('musictheory_rhythm_abc', 'abcimport', 'qtype_musictheory');

        $this->add_graphical_editor(
            $mform,
            'rhythmeditor',
            'id_musictheory_rhythm',
            'musictheory_rhythm_graphical',
            'id_musictheory_rhythmtimesig',
            'id_musictheory_rhythmmeasures',
            null
        );
        $this->add_composition_generation_options($mform, 'rhythm');
        $this->add_generation_button($mform, 'rhythm', 'id_musictheory_rhythm');
    }

    /**
     * Adds form options for the melody dictation subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_melody_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');

        $this->add_timesig_option($mform, 'musictheory_melodytimesig', 'melodytimesig');

        $mform->addElement(
            'text',
            'musictheory_melodymeasures',
            get_string('melodymeasures', 'qtype_musictheory'),
            ['size' => 3]
        );
        $mform->setType('musictheory_melodymeasures', PARAM_INT);
        $mform->setDefault('musictheory_melodymeasures', 1);
        $this->add_showfirstnote_option($mform);
        $this->add_allowed_durations_option($mform);
        $this->add_keyboard_input_option($mform, true);

        $mform->addElement(
            'text',
            'musictheory_melody',
            get_string('melodyanswer', 'qtype_musictheory'),
            ['size' => 50]
        );
        $mform->setType('musictheory_melody', PARAM_TEXT);
        $mform->addHelpButton('musictheory_melody', 'melodyanswer', 'qtype_musictheory');

        $mform->addElement(
            'textarea',
            'musictheory_melody_abc',
            get_string('abcimport', 'qtype_musictheory'),
            ['rows' => 3, 'cols' => 50]
        );
        $mform->setType('musictheory_melody_abc', PARAM_RAW);
        $mform->addHelpButton('musictheory_melody_abc', 'abcimport', 'qtype_musictheory');

        $clef = isset($this->question->musictheory_clef) ? $this->question->musictheory_clef : 'treble';
        $this->add_graphical_editor(
            $mform,
            'melodyeditor',
            'id_musictheory_melody',
            'musictheory_melody_graphical',
            'id_musictheory_melodytimesig',
            'id_musictheory_melodymeasures',
            $clef
        );
        $this->add_composition_generation_options($mform, 'melody');
        $this->add_generation_button($mform, 'melody', 'id_musictheory_melody');
    }

    /**
     * Adds an optional graphical editor that writes into an existing text field.
     *
     * @param object $mform the form being built.
     * @param string $editormodule The editor AMD module name (rhythmeditor/melodyeditor).
     * @param string $inputid The id of the text field the editor writes to.
     * @param string $containerid The id of the container the editor renders into.
     * @param string $timesigid The id of the time signature field.
     * @param string $measuresid The id of the measures field.
     * @param string|null $clef The clef (melody editor only).
     */
    private function add_graphical_editor(
        $mform,
        $editormodule,
        $inputid,
        $containerid,
        $timesigid,
        $measuresid,
        $clef
    ) {
        global $PAGE;

        $params = [
            'inputname' => $inputid,
            'containerid' => $containerid,
            'timesig' => '4/4',
            'measures' => 1,
            'timesigid' => $timesigid,
            'measuresid' => $measuresid,
            'playanswer' => 1,
            'tempo' => 90,
            'instrument' => 'piano',
            'instrumentselectid' => 'id_musictheory_instrument',
            'strbeats' => get_string('beats', 'qtype_musictheory'),
            'strbpm' => get_string('bpm', 'qtype_musictheory'),
            'strgraphical' => get_string('editor_graphical', 'qtype_musictheory'),
            'strabc' => get_string('editor_abc', 'qtype_musictheory'),
            'strabchint' => get_string('editor_abchint', 'qtype_musictheory'),
            'strplayanswer' => get_string('playmyanswer', 'qtype_musictheory'),
            'compact' => true,
            'durationlabels' => \qtype_musictheory\local\durations::short_labels(),
            'accidentallabels' => [
                'n' => get_string('acc_natural', 'qtype_musictheory'),
                '#' => get_string('acc_sharp_name', 'qtype_musictheory'),
                'b' => get_string('acc_flat_name', 'qtype_musictheory'),
                'x' => get_string('acc_doublesharp', 'qtype_musictheory'),
                'bb' => get_string('acc_doubleflat', 'qtype_musictheory'),
            ],
            'strscore' => get_string('score', 'qtype_musictheory'),
            'strplayback' => get_string('playbacksettings', 'qtype_musictheory'),
            'strzoom' => get_string('zoom', 'qtype_musictheory'),
            'strzoomreset' => get_string('zoomreset', 'qtype_musictheory'),
            'strduration' => get_string('note_duration', 'qtype_musictheory'),
            'straccidentals' => get_string('accidentals', 'qtype_musictheory'),
            'stractive' => get_string('active', 'qtype_musictheory'),
        ];
        if ($clef !== null) {
            $params['clef'] = $clef;
        }

        $mform->addElement('html', '<div id="' . $containerid . '" class="ablock musictheory-' .
                $editormodule . '" data-musictheory-params="' .
                htmlspecialchars(json_encode($params), ENT_QUOTES, 'UTF-8') . '"></div>');

        if ($editormodule === 'rhythmeditor') {
            $PAGE->requires->js_call_amd('qtype_musictheory/rhythmeditor', 'init', [$containerid]);
        } else if ($editormodule === 'melodyeditor') {
            $PAGE->requires->js_call_amd('qtype_musictheory/melodyeditor', 'init', [$containerid]);
        } else if ($editormodule === 'chordprogressioneditor') {
            $PAGE->requires->js_call_amd('qtype_musictheory/chordprogressioneditor', 'init', [$containerid]);
        }
    }

    /**
     * Adds the generation settings shared by fixed and random composition
     * subtypes.
     *
     * @param object $mform The form being built.
     * @param string $type The generator type.
     * @param boolean $forrandom Whether the settings are saved for random attempts.
     */
    private function add_composition_generation_options($mform, $type, $forrandom = false) {
        $this->add_section_header($mform, 'hdrgenerate', 'section_generate');
        $mform->setExpanded('hdrgenerate', false);
        $mform->addElement(
            'static',
            'musictheory_generate_intro',
            '',
            get_string($forrandom ? 'generate_intro' : 'generate_intro_fixed', 'qtype_musictheory')
        );

        $presets = [
            'beginner' => get_string('difficultypreset_beginner', 'qtype_musictheory'),
            'intermediate' => get_string('difficultypreset_intermediate', 'qtype_musictheory'),
            'advanced' => get_string('difficultypreset_advanced', 'qtype_musictheory'),
            'custom' => get_string('difficultypreset_custom', 'qtype_musictheory'),
        ];
        $mform->addElement(
            'select',
            'musictheory_compositionpreset',
            get_string('difficultypreset', 'qtype_musictheory'),
            $presets
        );
        $mform->setDefault('musictheory_compositionpreset', 'intermediate');

        if (in_array($type, ['melody', 'chordprogression', 'polyphony'], true)) {
            $mform->addElement(
                'select',
                'musictheory_compositionkeymode',
                get_string('compositionkey', 'qtype_musictheory'),
                $this->key_options(true)
            );
            $mform->setDefault('musictheory_compositionkeymode', 'CnM');
        }

        if (in_array($type, ['rhythm', 'melody', 'chordprogression', 'polyphony'], true)) {
            $mform->addElement(
                'select',
                'musictheory_compositionrests',
                get_string('compositionrests', 'qtype_musictheory'),
                [
                        '' => get_string('rests_preset', 'qtype_musictheory'),
                        'none' => get_string('rests_none', 'qtype_musictheory'),
                        'some' => get_string('rests_some', 'qtype_musictheory'),
                        'many' => get_string('rests_many', 'qtype_musictheory'),
                ],
                ['class' => 'musictheory-composition-custom']
            );
        }

        if (in_array($type, ['rhythm', 'melody'], true)) {
            $mform->addElement(
                'select',
                'musictheory_compositiondensity',
                get_string('compositiondensity', 'qtype_musictheory'),
                [
                        '' => get_string('density_preset', 'qtype_musictheory'),
                        'sparse' => get_string('density_sparse', 'qtype_musictheory'),
                        'medium' => get_string('density_medium', 'qtype_musictheory'),
                        'dense' => get_string('density_dense', 'qtype_musictheory'),
                ],
                ['class' => 'musictheory-composition-custom']
            );
        }

        if (in_array($type, ['melody', 'polyphony'], true)) {
            $mform->addElement(
                'select',
                'musictheory_compositioncontour',
                get_string('compositioncontour', 'qtype_musictheory'),
                [
                        '' => get_string('contour_preset', 'qtype_musictheory'),
                        'random' => get_string('contour_random', 'qtype_musictheory'),
                        'rising' => get_string('contour_rising', 'qtype_musictheory'),
                        'falling' => get_string('contour_falling', 'qtype_musictheory'),
                        'arch' => get_string('contour_arch', 'qtype_musictheory'),
                        'wave' => get_string('contour_wave', 'qtype_musictheory'),
                ],
                ['class' => 'musictheory-composition-custom']
            );
        }

        if ($type === 'polyphony') {
            $mform->addElement(
                'select',
                'musictheory_compositionvoices',
                get_string('compositionvoices', 'qtype_musictheory'),
                [
                        2 => '2', 3 => '3', 4 => '4',
                ],
                ['class' => 'musictheory-composition-custom']
            );
            $mform->setDefault('musictheory_compositionvoices', 2);
        }

        if (in_array($type, ['melody', 'chordprogression', 'polyphony'], true)) {
            $mform->addElement(
                'select',
                'musictheory_compositioncadence',
                get_string('compositioncadence', 'qtype_musictheory'),
                [
                        'tonic' => get_string('cadence_tonic', 'qtype_musictheory'),
                        'dominant' => get_string('cadence_dominant', 'qtype_musictheory'),
                ],
                ['class' => 'musictheory-composition-custom']
            );
            $mform->setDefault('musictheory_compositioncadence', 'tonic');
        }

        if ($type === 'chordprogression') {
            $yesno = [
                '' => get_string('inversions_preset', 'qtype_musictheory'),
                '1' => get_string('yes', 'moodle'),
                '0' => get_string('no', 'moodle'),
            ];
            $mform->addElement(
                'select',
                'musictheory_compositioninversions',
                get_string('compositioninversions', 'qtype_musictheory'),
                $yesno,
                ['class' => 'musictheory-composition-custom']
            );
            $mform->addElement(
                'select',
                'musictheory_compositionsevenths',
                get_string('compositionsevenths', 'qtype_musictheory'),
                $yesno,
                ['class' => 'musictheory-composition-custom']
            );
        }
    }

    /**
     * Adds a generate button for a fixed composition material field.
     *
     * @param object $mform The form being built.
     * @param string $type The generator type.
     * @param string $targetid The id of the text field to fill.
     */
    private function add_generation_button($mform, $type, $targetid) {
        $buttonname = 'musictheory_generate_' . $type;
        $mform->addElement('submit', $buttonname, get_string('generate', 'qtype_musictheory'), [
            'class' => 'musictheory-generate-btn',
            'data-musictheory-target' => $targetid,
            'data-musictheory-confirm' => get_string('generate_overwrite', 'qtype_musictheory'),
        ]);
        $mform->registerNoSubmitButton($buttonname);
    }

    /**
     * Adds the optional custom examples field for random subtypes.
     *
     * @param object $mform The form being built.
     */
    private function add_random_examples_option($mform) {
        $this->add_section_header($mform, 'hdrrandomexamples', 'section_randomexamples');
        $mform->setExpanded('hdrrandomexamples', true);
        $mform->addElement(
            'textarea',
            'musictheory_randomexamples',
            get_string('randomexamples', 'qtype_musictheory'),
            ['rows' => 6, 'cols' => 80]
        );
        $mform->setType('musictheory_randomexamples', PARAM_RAW);
        $helpid = \qtype_musictheory\local\random_examples::help_identifier($this->currentsubtype);
        $mform->addHelpButton('musictheory_randomexamples', $helpid, 'qtype_musictheory');
        $mform->addElement(
            'submit',
            'musictheory_randomexamples_insert',
            get_string('randomexamples_insert', 'qtype_musictheory')
        );
        $mform->registerNoSubmitButton('musictheory_randomexamples_insert');
    }

    /**
     * Adds options that keep randomly generated notes and keys simple.
     *
     * @param object $mform The form being built.
     */
    private function add_random_simplification_options($mform) {
        $this->add_section_header($mform, 'hdrrandomoptions', 'section_randomoptions');
        $mform->setExpanded('hdrrandomoptions', false);
        $mform->addElement(
            'advcheckbox',
            'musictheory_avoiddoubleaccidentals',
            get_string('avoiddoubleaccidentals', 'qtype_musictheory')
        );
        $mform->setDefault('musictheory_avoiddoubleaccidentals', 1);
        $mform->addHelpButton(
            'musictheory_avoiddoubleaccidentals',
            'avoiddoubleaccidentals',
            'qtype_musictheory'
        );
        $mform->addElement(
            'advcheckbox',
            'musictheory_avoidconfusingkeys',
            get_string('avoidconfusingkeys', 'qtype_musictheory')
        );
        $mform->setDefault('musictheory_avoidconfusingkeys', 1);
        $mform->addHelpButton(
            'musictheory_avoidconfusingkeys',
            'avoidconfusingkeys',
            'qtype_musictheory'
        );
    }

    /**
     * Adds form options for the random rhythm dictation subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_rhythm_write_random_options($mform) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $this->add_timesig_option($mform, 'musictheory_rhythmtimesig', 'rhythmtimesig');

        $mform->addElement(
            'text',
            'musictheory_rhythmmeasures',
            get_string('rhythmmeasures', 'qtype_musictheory'),
            ['size' => 3]
        );
        $mform->setType('musictheory_rhythmmeasures', PARAM_INT);
        $mform->setDefault('musictheory_rhythmmeasures', 1);
        $this->add_allowed_durations_option($mform);
        $this->add_composition_generation_options($mform, 'rhythm', true);
    }

    /**
     * Adds form options for the random melody dictation subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_melody_write_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');

        $this->add_timesig_option($mform, 'musictheory_melodytimesig', 'melodytimesig');

        $mform->addElement(
            'text',
            'musictheory_melodymeasures',
            get_string('melodymeasures', 'qtype_musictheory'),
            ['size' => 3]
        );
        $mform->setType('musictheory_melodymeasures', PARAM_INT);
        $mform->setDefault('musictheory_melodymeasures', 1);
        $this->add_showfirstnote_option($mform);
        $this->add_allowed_durations_option($mform);
        $this->add_keyboard_input_option($mform, true);
        $this->add_composition_generation_options($mform, 'melody', true);
    }

    /**
     * Adds form options for the chord progression dictation subtype.
     *
     * @param object $mform The form being built.
     */
    private function add_chordprogression_write_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');

        $this->add_timesig_option($mform, 'musictheory_chordprogressiontimesig', 'chordprogressiontimesig');

        $mform->addElement(
            'text',
            'musictheory_chordprogressionmeasures',
            get_string('chordprogressionmeasures', 'qtype_musictheory'),
            ['size' => 3]
        );
        $mform->setType('musictheory_chordprogressionmeasures', PARAM_INT);
        $mform->setDefault('musictheory_chordprogressionmeasures', 1);
        $this->add_showfirstnote_option($mform);

        $mform->addElement(
            'text',
            'musictheory_chordprogression',
            get_string('chordprogressionanswer', 'qtype_musictheory'),
            ['size' => 60]
        );
        $mform->setType('musictheory_chordprogression', PARAM_TEXT);
        $mform->addHelpButton('musictheory_chordprogression', 'chordprogressionanswer', 'qtype_musictheory');

        $mform->addElement(
            'textarea',
            'musictheory_chordprogression_abc',
            get_string('abcimport', 'qtype_musictheory'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('musictheory_chordprogression_abc', PARAM_RAW);
        $mform->addHelpButton('musictheory_chordprogression_abc', 'abcimport', 'qtype_musictheory');

        $clef = isset($this->question->musictheory_clef) ? $this->question->musictheory_clef : 'treble';
        $this->add_graphical_editor(
            $mform,
            'chordprogressioneditor',
            'id_musictheory_chordprogression',
            'musictheory_chordprogression_graphical',
            'id_musictheory_chordprogressiontimesig',
            'id_musictheory_chordprogressionmeasures',
            $clef
        );
        $this->add_keyboard_input_option($mform, true);
        $this->add_composition_generation_options($mform, 'chordprogression');
        $this->add_generation_button($mform, 'chordprogression', 'id_musictheory_chordprogression');
    }

    /**
     * Adds form options for the random chord progression dictation subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_chordprogression_write_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $this->add_timesig_option($mform, 'musictheory_chordprogressiontimesig', 'chordprogressiontimesig');

        $mform->addElement(
            'text',
            'musictheory_chordprogressionmeasures',
            get_string('chordprogressionmeasures', 'qtype_musictheory'),
            ['size' => 3]
        );
        $mform->setType('musictheory_chordprogressionmeasures', PARAM_INT);
        $mform->setDefault('musictheory_chordprogressionmeasures', 4);
        $this->add_keyboard_input_option($mform, true);
        $this->add_composition_generation_options($mform, 'chordprogression', true);
    }

    /**
     * Adds form options for the polyphonic dictation subtype.
     *
     * @param object $mform The form being built.
     */
    private function add_polyphony_write_options($mform) {
        global $PAGE;

        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_timesig_option($mform, 'musictheory_polyphonytimesig', 'polyphonytimesig');

        $mform->addElement(
            'text',
            'musictheory_polyphonymeasures',
            get_string('polyphonymeasures', 'qtype_musictheory'),
            ['size' => 3]
        );
        $mform->setType('musictheory_polyphonymeasures', PARAM_INT);
        $mform->setDefault('musictheory_polyphonymeasures', 1);
        $this->add_showfirstnote_option($mform);

        $mform->addElement(
            'textarea',
            'musictheory_polyphony',
            get_string('polyphonyanswer', 'qtype_musictheory'),
            ['rows' => 6, 'cols' => 60]
        );
        $mform->setType('musictheory_polyphony', PARAM_RAW);
        $mform->addRule('musictheory_polyphony', null, 'required', null, 'client');
        $mform->addHelpButton('musictheory_polyphony', 'polyphonyanswer', 'qtype_musictheory');

        // Alternative graphical entry. The editor reads the textarea above and
        // writes the combined voices back into it.
        $graphicalid = 'musictheory_polyphony_graphical';
        $clef = isset($this->question->musictheory_clef) ? $this->question->musictheory_clef : 'treble';
        $params = [
            'containerid' => $graphicalid,
            'outputid' => 'id_musictheory_polyphony',
            'managevoices' => true,
            'timesig' => '4/4',
            'measures' => 1,
            'clef' => $clef,
            'timesigid' => 'id_musictheory_polyphonytimesig',
            'measuresid' => 'id_musictheory_polyphonymeasures',
            'playanswer' => 1,
            'metronome' => 0,
            'beatspermeasure' => 4,
            'metronometoggleid' => null,
            'reference' => '',
            'tempo' => 90,
            'instrument' => 'piano',
            'instrumentselectid' => 'id_musictheory_instrument',
            'temposliderid' => 'musictheory_polyphonytempo_graphical',
            'alloweddurations' => \qtype_musictheory\local\durations::all(),
            'compact' => true,
            'durationlabels' => \qtype_musictheory\local\durations::short_labels(),
            'accidentallabels' => [
                'n' => get_string('acc_natural', 'qtype_musictheory'),
                '#' => get_string('acc_sharp_name', 'qtype_musictheory'),
                'b' => get_string('acc_flat_name', 'qtype_musictheory'),
                'x' => get_string('acc_doublesharp', 'qtype_musictheory'),
                'bb' => get_string('acc_doubleflat', 'qtype_musictheory'),
            ],
            'strvoice' => get_string('voice', 'qtype_musictheory'),
            'strvoiceediting' => get_string('editingvoice', 'qtype_musictheory'),
            'strclearvoice' => get_string('editor_clearvoice', 'qtype_musictheory'),
            'straddvoice' => get_string('editor_addvoice', 'qtype_musictheory'),
            'strremovevoice' => get_string('editor_removevoice', 'qtype_musictheory'),
            'stractive' => get_string('active', 'qtype_musictheory'),
            'strscore' => get_string('score', 'qtype_musictheory'),
            'strplayback' => get_string('playbacksettings', 'qtype_musictheory'),
            'strzoom' => get_string('zoom', 'qtype_musictheory'),
            'strzoomreset' => get_string('zoomreset', 'qtype_musictheory'),
            'strduration' => get_string('note_duration', 'qtype_musictheory'),
            'straccidentals' => get_string('accidentals', 'qtype_musictheory'),
            'strtempo' => get_string('tempo', 'qtype_musictheory'),
            'strbeats' => get_string('beats', 'qtype_musictheory'),
            'strbpm' => get_string('bpm', 'qtype_musictheory'),
            'strgraphical' => get_string('editor_graphical', 'qtype_musictheory'),
            'strabc' => get_string('editor_abc', 'qtype_musictheory'),
            'strabchint' => get_string('editor_abchint', 'qtype_musictheory'),
            'strplayanswer' => get_string('playmyanswer', 'qtype_musictheory'),
            'strinput' => get_string('editor_input', 'qtype_musictheory'),
            'strnote' => get_string('editor_note', 'qtype_musictheory'),
            'strrest' => get_string('editor_rest', 'qtype_musictheory'),
            'strremove' => get_string('editor_remove_last', 'qtype_musictheory'),
            'streditorcontrols' => get_string('editor_controls', 'qtype_musictheory'),
            'strcanvas' => get_string('editor_canvas', 'qtype_musictheory'),
        ];
        $mform->addElement('html', '<div id="' . $graphicalid .
                '" class="ablock musictheory-polyphonyeditor" data-musictheory-params="' .
                htmlspecialchars(json_encode($params), ENT_QUOTES, 'UTF-8') . '"></div>');
        $PAGE->requires->js_call_amd('qtype_musictheory/polyphonyeditor', 'init', [$graphicalid]);
        $this->add_keyboard_input_option($mform, true);
        $this->add_composition_generation_options($mform, 'polyphony');
        $this->add_generation_button($mform, 'polyphony', 'id_musictheory_polyphony');
    }

    /**
     * Adds form options for the random polyphonic dictation subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_polyphony_write_random_options($mform) {
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $this->add_timesig_option($mform, 'musictheory_polyphonytimesig', 'polyphonytimesig');

        $mform->addElement(
            'text',
            'musictheory_polyphonymeasures',
            get_string('polyphonymeasures', 'qtype_musictheory'),
            ['size' => 3]
        );
        $mform->setType('musictheory_polyphonymeasures', PARAM_INT);
        $mform->setDefault('musictheory_polyphonymeasures', 2);
        $this->add_showfirstnote_option($mform);
        $this->add_keyboard_input_option($mform, true);
        $this->add_composition_generation_options($mform, 'polyphony', true);
    }

    /**
     * Adds form options for the score analysis subtype.
     *
     * The teacher pastes ABC and uses the score editor to create coloured task
     * groups and marks. The task/mark JSON is kept in a hidden field and saved
     * inside the options XML, so no database schema change is required.
     *
     * @param object $mform The form being built.
     */
    private function add_score_analysis_options($mform) {
        global $PAGE;

        $mform->addElement(
            'textarea',
            'musictheory_scoreabc',
            get_string('scoreabc', 'qtype_musictheory'),
            ['rows' => 8, 'cols' => 80, 'class' => 'musictheory-score-abc']
        );
        $mform->setType('musictheory_scoreabc', PARAM_RAW);
        $mform->addRule('musictheory_scoreabc', null, 'required', null, 'client');
        $mform->addHelpButton('musictheory_scoreabc', 'scoreabc', 'qtype_musictheory');
        $mform->addElement(
            'advcheckbox',
            'musictheory_useembeddedaudio',
            get_string('useembeddedaudio', 'qtype_musictheory')
        );
        $mform->setDefault('musictheory_useembeddedaudio', 0);
        $mform->addHelpButton(
            'musictheory_useembeddedaudio',
            'useembeddedaudio',
            'qtype_musictheory'
        );

        $mform->addElement('hidden', 'musictheory_scoretasks', '', ['id' => 'id_musictheory_scoretasks']);
        $mform->setType('musictheory_scoretasks', PARAM_RAW);

        $mform->addElement('hidden', 'musictheory_scoreabcvalid', '0', ['id' => 'id_musictheory_scoreabcvalid']);
        $mform->setType('musictheory_scoreabcvalid', PARAM_INT);

        $containerid = 'musictheory_scoreeditor';
        $params = [
            'containerid' => $containerid,
            'abcfieldid' => 'id_musictheory_scoreabc',
            'tasksfieldid' => 'id_musictheory_scoretasks',
            'abcvalidfieldid' => 'id_musictheory_scoreabcvalid',
            'compact' => true,
            'strscore' => get_string('score', 'qtype_musictheory'),
            'strtasks' => get_string('score_task_groups', 'qtype_musictheory'),
            'straddtask' => get_string('score_add_task', 'qtype_musictheory'),
            'strremovetask' => get_string('score_remove_task', 'qtype_musictheory'),
            'strtaskprompt' => get_string('score_task_prompt', 'qtype_musictheory'),
            'strtaskdefault' => get_string('score_task_default', 'qtype_musictheory'),
            'strtaskcolour' => get_string('score_task_colour', 'qtype_musictheory'),
            'strtaskkind' => get_string('score_task_kind', 'qtype_musictheory'),
            'stranswertype' => get_string('score_task_answer_type', 'qtype_musictheory'),
            'strshuffle' => get_string('score_task_shuffle', 'qtype_musictheory'),
            'strchoices' => get_string('score_task_choices', 'qtype_musictheory'),
            'strmarks' => get_string('score_marks', 'qtype_musictheory'),
            'strmarkcorrect' => get_string('score_mark_correct', 'qtype_musictheory'),
            'strmarkdelete' => get_string('score_mark_delete', 'qtype_musictheory'),
            'strmode' => get_string('score_mark_mode', 'qtype_musictheory'),
            'strmodenote' => get_string('score_mode_note', 'qtype_musictheory'),
            'strmodeinterval' => get_string('score_mode_interval', 'qtype_musictheory'),
            'strmodechord' => get_string('score_mode_chord', 'qtype_musictheory'),
            'strmoderhythm' => get_string('score_mode_rhythm', 'qtype_musictheory'),
            'strrender' => get_string('score_render', 'qtype_musictheory'),
            'strplayscore' => get_string('score_play', 'qtype_musictheory'),
            'strstopscore' => get_string('score_stop', 'qtype_musictheory'),
            'strrenderrequired' => get_string('score_render_required', 'qtype_musictheory'),
            'strunresolved' => get_string('score_unresolved', 'qtype_musictheory'),
            'strintervalsecond' => get_string('score_interval_second', 'qtype_musictheory'),
            'strnotasks' => get_string('score_no_tasks', 'qtype_musictheory'),
            'stranswerselect' => get_string('score_answer_select', 'qtype_musictheory'),
            'stranswertext' => get_string('score_answer_text', 'qtype_musictheory'),
            'strclearmarks' => get_string('score_clear_marks', 'qtype_musictheory'),
            'strinstructions' => get_string('score_editor_instructions', 'qtype_musictheory'),
            'strabcerror' => get_string('score_abc_error', 'qtype_musictheory'),
        ];

        $mform->addElement('html', '<div id="' . $containerid .
                '" class="ablock musictheory-scoreeditor" data-musictheory-params="' .
                htmlspecialchars(json_encode($params), ENT_QUOTES, 'UTF-8') . '"></div>');
        $PAGE->requires->js_call_amd('qtype_musictheory/scoreeditor', 'init', [$containerid]);
    }

    /**
     * Adds form options for the score matching subtype.
     *
     * @param object $mform The form being built.
     */
    private function add_score_match_options($mform) {
        global $PAGE;

        $modes = [
            'single-score' => get_string('scorematchmode_single', 'qtype_musictheory'),
            'score-options' => get_string('scorematchmode_options', 'qtype_musictheory'),
        ];
        $mform->addElement(
            'select',
            'musictheory_scorematchmode',
            get_string('scorematchmode', 'qtype_musictheory'),
            $modes
        );
        $mform->setDefault('musictheory_scorematchmode', 'single-score');

        $mform->addElement(
            'textarea',
            'musictheory_scorematchabc',
            get_string('scorematchabc', 'qtype_musictheory'),
            ['rows' => 8, 'cols' => 80, 'class' => 'musictheory-score-abc']
        );
        $mform->setType('musictheory_scorematchabc', PARAM_RAW);
        $mform->addHelpButton('musictheory_scorematchabc', 'scorematchabc', 'qtype_musictheory');

        $mform->addElement(
            'hidden',
            'musictheory_scorematchdata',
            '',
            ['id' => 'id_musictheory_scorematchdata']
        );
        $mform->setType('musictheory_scorematchdata', PARAM_RAW);

        $containerid = 'musictheory_scorematcheditor';
        $params = [
            'containerid' => $containerid,
            'modefieldid' => 'id_musictheory_scorematchmode',
            'abcfieldid' => 'id_musictheory_scorematchabc',
            'datafieldid' => 'id_musictheory_scorematchdata',
            'strinstructions' => get_string('scorematch_editor_instructions', 'qtype_musictheory'),
            'strscore' => get_string('score', 'qtype_musictheory'),
            'strregions' => get_string('scorematch_regions', 'qtype_musictheory'),
            'straddregion' => get_string('scorematch_addregion', 'qtype_musictheory'),
            'strregionmeasure' => get_string('scorematch_regionmeasure', 'qtype_musictheory'),
            'strregiontargets' => get_string('scorematch_regiontargets', 'qtype_musictheory'),
            'strfrom' => get_string('scorematch_from', 'qtype_musictheory'),
            'strto' => get_string('scorematch_to', 'qtype_musictheory'),
            'strlabel' => get_string('scorematch_label', 'qtype_musictheory'),
            'strdelete' => get_string('delete'),
            'strprompts' => get_string('scorematch_clips', 'qtype_musictheory'),
            'straddprompt' => get_string('scorematch_addclip', 'qtype_musictheory'),
            'strclip' => get_string('scorematch_clip', 'qtype_musictheory'),
            'straudio' => get_string('scorematch_audio', 'qtype_musictheory'),
            'strsourcemode' => get_string('scorematch_audiomode', 'qtype_musictheory'),
            'strsourcemeasure' => get_string('scorematch_audiomode_measure', 'qtype_musictheory'),
            'strsourceregion' => get_string('scorematch_audiomode_region', 'qtype_musictheory'),
            'strregion' => get_string('scorematch_audioregion', 'qtype_musictheory'),
            'strcorrecttargets' => get_string('scorematch_correcttargets', 'qtype_musictheory'),
            'strplay' => get_string('scorematch_play', 'qtype_musictheory'),
            'strstop' => get_string('scorematch_stop', 'qtype_musictheory'),
            'strrender' => get_string('score_render', 'qtype_musictheory'),
            'strshuffleprompts' => get_string('scorematch_shuffleprompts', 'qtype_musictheory'),
            'strshuffleoptions' => get_string('scorematch_shuffleoptions', 'qtype_musictheory'),
            'stroptions' => get_string('scorematch_options', 'qtype_musictheory'),
            'straddoption' => get_string('scorematch_addoption', 'qtype_musictheory'),
            'stroptionabc' => get_string('scorematch_optionabc', 'qtype_musictheory'),
            'strpendingregion' => get_string('scorematch_pendingregion', 'qtype_musictheory'),
            'strfinishregion' => get_string('scorematch_finishregion', 'qtype_musictheory'),
            'strcancel' => get_string('cancel'),
            'strnotasks' => get_string('scorematch_noregions', 'qtype_musictheory'),
            'strabcerror' => get_string('score_abc_error', 'qtype_musictheory'),
        ];

        $mform->addElement('html', '<div id="' . $containerid .
                '" class="ablock musictheory-scorematcheditor" data-musictheory-params="' .
                htmlspecialchars(json_encode($params), ENT_QUOTES, 'UTF-8') . '"></div>');
        $PAGE->requires->js_call_amd('qtype_musictheory/scorematcheditor', 'init', [$containerid]);
    }

    /**
     * Adds a section header only once.
     *
     * @param object $mform The form being built.
     * @param string $id Header id.
     * @param string $stringkey Header label string key.
     */
    private function add_section_header($mform, $id, $stringkey) {
        if (!$mform->elementExists($id)) {
            $mform->addElement('header', $id, get_string($stringkey, 'qtype_musictheory'));
        }
    }

    /**
     * Adds a flexible numerator/denominator time-signature option.
     *
     * @param object $mform The form being built.
     * @param string $field The form field name.
     * @param string $labelkey The language string key for the label.
     */
    private function add_timesig_option($mform, $field, $labelkey) {
        $mform->addElement(
            'text',
            $field,
            get_string($labelkey, 'qtype_musictheory'),
            ['size' => 6]
        );
        $mform->setType($field, PARAM_TEXT);
        $mform->setDefault($field, '4/4');
        $mform->addHelpButton($field, 'timesig', 'qtype_musictheory');
    }

    /**
     * Resolves the note naming system currently selected in the form.
     *
     * @return string
     */
    private function current_note_naming_system(): string {
        $override = optional_param('musictheory_notenaming', null, PARAM_TEXT);
        if ($override === null) {
            if (isset($this->question->musictheory_notenaming)) {
                $override = (string) $this->question->musictheory_notenaming;
            } else if (isset($this->question->options->musictheory_notenaming)) {
                $override = (string) $this->question->options->musictheory_notenaming;
            } else {
                $override = '';
            }
        }
        return \qtype_musictheory\local\note_names::resolve($override);
    }

    /**
     * Adds a checkbox group for a multi-value option list.
     *
     * @param object $mform The form being built.
     * @param string $questionfield Base field name.
     * @param string $labelkey Label string key.
     * @param array $options Option value => label.
     * @param array $defaults Values selected for a new question.
     * @param string|null $helpkey Help string key.
     * @param array $presets Preset label key => values.
     */
    private function add_checkbox_option_group(
        $mform,
        $questionfield,
        $labelkey,
        $options,
        $defaults = [],
        $helpkey = null,
        $presets = []
    ) {
        $actions = [];
        if (count($options) > 3) {
            $actions[] = html_writer::tag('button', get_string('checkbox_selectall', 'qtype_musictheory'), [
                'type' => 'button',
                'class' => 'btn btn-link btn-sm',
                'data-musictheory-checkbox-field' => $questionfield,
                'data-musictheory-checkbox-action' => 'all',
            ]);
            $actions[] = html_writer::tag('button', get_string('checkbox_clearall', 'qtype_musictheory'), [
                'type' => 'button',
                'class' => 'btn btn-link btn-sm',
                'data-musictheory-checkbox-field' => $questionfield,
                'data-musictheory-checkbox-action' => 'none',
            ]);
        }
        foreach ($presets as $presetkey => $values) {
            $actions[] = html_writer::tag('button', get_string($presetkey, 'qtype_musictheory'), [
                'type' => 'button',
                'class' => 'btn btn-outline-secondary btn-sm',
                'data-musictheory-checkbox-field' => $questionfield,
                'data-musictheory-checkbox-action' => 'set',
                'data-musictheory-checkbox-values' => implode(',', $values),
            ]);
        }
        if (!empty($actions)) {
            $mform->addElement('html', html_writer::div(
                implode(' ', $actions),
                'musictheory-checkbox-actions'
            ));
        }

        $elements = [];
        $index = 0;
        foreach ($options as $value => $label) {
            $elementname = $questionfield . '[' . $index . ']';
            $element = $mform->createElement('advcheckbox', $elementname, '', $label, null, ['', $value]);
            $elements[] = $element;
            $index++;
        }
        $mform->addGroup(
            $elements,
            $questionfield . '_group',
            get_string($labelkey, 'qtype_musictheory'),
            [' '],
            false
        );
        $index = 0;
        foreach ($options as $value => $label) {
            $mform->setDefault(
                $questionfield . '[' . $index . ']',
                in_array($value, $defaults, true) ? $value : ''
            );
            $index++;
        }
        if ($helpkey !== null) {
            $mform->addHelpButton($questionfield . '_group', $helpkey, 'qtype_musictheory');
        }
        $mform->addElement('html', html_writer::div('', 'musictheory-checkbox-summary', [
            'id' => 'id_' . $questionfield . '_summary',
            'data-musictheory-checkbox-summary' => $questionfield,
            'data-musictheory-checkbox-template' => get_string('checkbox_selectedcount', 'qtype_musictheory'),
            'aria-live' => 'polite',
        ]));
    }

    /**
     * Returns the clef options used by harmonic-function questions.
     *
     * @return array
     */
    private function harmonicfunction_clef_options() {
        return [
            'treble' => get_string('treble', 'qtype_musictheory'),
            'bass' => get_string('bass', 'qtype_musictheory'),
            'alto' => get_string('alto', 'qtype_musictheory'),
            'tenor' => get_string('tenor', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns the mode options used by harmonic-function questions.
     *
     * @return array
     */
    private function harmonicfunction_mode_options() {
        return [
            'M' => get_string('major', 'qtype_musictheory'),
            'm' => get_string('minor', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns the clef options used by legacy random questions.
     *
     * @return array
     */
    private function random_clef_options() {
        return [
            'treble' => get_string('treble', 'qtype_musictheory'),
            'bass' => get_string('bass', 'qtype_musictheory'),
            'alto' => get_string('alto', 'qtype_musictheory'),
            'tenor' => get_string('tenor', 'qtype_musictheory'),
            'grandstaff' => get_string('grandstaff', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns the direction options used by random interval questions.
     *
     * @return array
     */
    private function random_direction_options() {
        return [
            'above' => get_string('dirasc', 'qtype_musictheory'),
            'below' => get_string('dirdesc', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns the interval quality options used by random interval questions.
     *
     * @return array
     */
    private function random_quality_options() {
        return [
            'D' => get_string('qualitydim', 'qtype_musictheory'),
            'm' => get_string('qualitymin', 'qtype_musictheory'),
            'M' => get_string('qualitymaj', 'qtype_musictheory'),
            'P' => get_string('qualityper', 'qtype_musictheory'),
            'A' => get_string('qualityaug', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns the interval size options used by random interval questions.
     *
     * @return array
     */
    private function random_size_options() {
        $options = [];
        for ($size = 2; $size <= 13; $size++) {
            $options[(string) $size] = get_string('size' . $size, 'qtype_musictheory');
        }
        return $options;
    }

    /**
     * Returns the scale type options.
     *
     * @return array
     */
    private function scaletype_options() {
        return [
            'major' => get_string('scaletype_major', 'qtype_musictheory'),
            'natural' => get_string('scaletype_natural', 'qtype_musictheory'),
            'harmonic' => get_string('scaletype_harmonic', 'qtype_musictheory'),
            'melodic' => get_string('scaletype_melodic', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns the chord quality options.
     *
     * @return array
     */
    private function chordquality_options() {
        return [
            'major' => get_string('major', 'qtype_musictheory'),
            'minor' => get_string('minor', 'qtype_musictheory'),
            'augmented' => get_string('augmented', 'qtype_musictheory'),
            'diminished' => get_string('diminished', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns the harmonic-function category options.
     *
     * @return array
     */
    private function harmonicfunctiontype_options() {
        return [
            'diatonictriad'          => get_string('hftype_diatonictriad', 'qtype_musictheory'),
            'dom7th'                 => get_string('hftype_dom7th', 'qtype_musictheory'),
            'nondom7th'              => get_string('hftype_nondom7th', 'qtype_musictheory'),
            'leadingtone7thhalfdim'  => get_string('hftype_leadingtone7thhalfdim', 'qtype_musictheory'),
            'leadingtone7thfullydim' => get_string('hftype_leadingtone7thfullydim', 'qtype_musictheory'),
            'secdomtriad'            => get_string('hftype_secdomtriad', 'qtype_musictheory'),
            'secdom7th'              => get_string('hftype_secdom7th', 'qtype_musictheory'),
            'secnondomtriad'         => get_string('hftype_secnondomtriad', 'qtype_musictheory'),
            'secnondom7th'           => get_string('hftype_secnondom7th', 'qtype_musictheory'),
            'seclttriad'             => get_string('hftype_seclttriad', 'qtype_musictheory'),
            'seclthalfdim'           => get_string('hftype_seclthalfdim', 'qtype_musictheory'),
            'secltfullydim'          => get_string('hftype_secltfullydim', 'qtype_musictheory'),
            'neapolitan'             => get_string('hftype_neapolitan', 'qtype_musictheory'),
            'aug6th'                 => get_string('hftype_aug6th', 'qtype_musictheory'),
            'extendeddom'            => get_string('hftype_extendeddom', 'qtype_musictheory'),
        ];
    }

    /**
     * Returns the category presets.
     *
     * @return array
     */
    private function harmonicfunction_category_presets() {
        return [
            'preset_triads' => ['diatonictriad', 'secdomtriad', 'secnondomtriad', 'seclttriad'],
            'preset_sevenths' => ['dom7th', 'nondom7th', 'leadingtone7thhalfdim',
                    'leadingtone7thfullydim', 'secdom7th', 'secnondom7th', 'seclthalfdim',
                    'secltfullydim', 'extendeddom'],
            'preset_secondary' => ['secdomtriad', 'secdom7th', 'secnondomtriad',
                    'secnondom7th', 'seclttriad', 'seclthalfdim', 'secltfullydim'],
            'preset_neapolitanaug6' => ['neapolitan', 'aug6th'],
        ];
    }

    /**
     * Adds the generated-example section.
     *
     * @param object $mform The form being built.
     */
    private function add_preview_options($mform) {
        $mform->addElement('header', 'hdrpreview', get_string('section_preview', 'qtype_musictheory'));
        $mform->addElement(
            'static',
            'musictheory_preview',
            '',
            get_string('preview_intro', 'qtype_musictheory')
        );
        $mform->addElement(
            'submit',
            'musictheory_generateexample',
            get_string('preview_generate', 'qtype_musictheory')
        );
        $mform->registerNoSubmitButton('musictheory_generateexample');
    }

    /**
     * Returns submitted checkbox-group values from the Moodle parameter API.
     *
     * Checkbox elements use numeric names (for example field[0]) and keep the
     * music token as their value, so the parameter API can handle the group
     * safely without inspecting $_POST directly.
     *
     * @param string $field The form field name.
     * @return array|null The values, or null when not submitted.
     */
    private function submitted_checkbox_values(string $field): ?array {
        $values = optional_param_array($field, null, PARAM_RAW);
        return is_array($values) ? $values : null;
    }

    /**
     * Updates checkbox defaults and builds the requested example.
     */
    public function definition_after_data() {
        parent::definition_after_data();

        global $PAGE;

        $mform = $this->_form;
        $submitted = $this->get_submitted_data();
        $subtype = '';
        if ($submitted !== null && isset($submitted->musictheory_musicqtype)) {
            $subtype = (string) $submitted->musictheory_musicqtype;
        } else if (isset($this->question->options->musictheory_musicqtype)) {
            $subtype = (string) $this->question->options->musictheory_musicqtype;
        } else if (isset($this->question->musictheory_musicqtype)) {
            $subtype = (string) $this->question->musictheory_musicqtype;
        } else {
            $subtype = optional_param('musictheory_musicqtype', '', PARAM_TEXT);
        }

        $checkboxfields = [
            'musictheory_clef_random' => $this->random_clef_options(),
            'musictheory_mode_random' => $this->harmonicfunction_mode_options(),
            'musictheory_direction_random' => $this->random_direction_options(),
            'musictheory_quality_random' => $this->random_quality_options(),
            'musictheory_size_random' => $this->random_size_options(),
            'musictheory_scaletype_random' => $this->scaletype_options(),
            'musictheory_possiblescalesinresponse' => $this->scaletype_options(),
            'musictheory_chordquality_random' => $this->chordquality_options(),
            'musictheory_harmonicfunctiontype_random' => $this->harmonicfunctiontype_options(),
            'musictheory_hfidentifyresponsetypes' => $this->harmonicfunctiontype_options(),
            'musictheory_alloweddurations' => \qtype_musictheory\local\durations::labels(),
        ];
        $defaults = [
            'musictheory_clef_random' => ['treble', 'bass'],
            'musictheory_mode_random' => array_keys($this->harmonicfunction_mode_options()),
            'musictheory_direction_random' => array_keys($this->random_direction_options()),
            'musictheory_quality_random' => array_keys($this->random_quality_options()),
            'musictheory_size_random' => array_keys($this->random_size_options()),
            'musictheory_scaletype_random' => array_keys($this->scaletype_options()),
            'musictheory_possiblescalesinresponse' => array_keys($this->scaletype_options()),
            'musictheory_chordquality_random' => array_keys($this->chordquality_options()),
            'musictheory_harmonicfunctiontype_random' => array_keys($this->harmonicfunctiontype_options()),
            'musictheory_hfidentifyresponsetypes' => array_keys($this->harmonicfunctiontype_options()),
            'musictheory_alloweddurations' => array_keys(\qtype_musictheory\local\durations::labels()),
        ];
        $postcheckbox = [];
        foreach ($checkboxfields as $field => $options) {
            $posted = $this->submitted_checkbox_values($field);
            if ($posted !== null) {
                $postcheckbox[$field] = $posted;
            }
        }

        $submitteddata = $submitted !== null ? (array) $submitted : [];
        if (
            optional_param('musictheory_randomexamples_insert', 0, PARAM_RAW) &&
                $submitted !== null &&
                strpos($subtype, '-random') !== false &&
                $mform->elementExists('musictheory_randomexamples')
        ) {
            $insertdata = $submitteddata;
            foreach ($postcheckbox as $field => $values) {
                $insertdata[$field] = $values;
            }
            $existingraw = isset($submitteddata['musictheory_randomexamples']) ?
                    (string) $submitteddata['musictheory_randomexamples'] : '';
            $existinglines = \qtype_musictheory\local\random_examples::example_lines($existingraw);
            $example = \qtype_musictheory\local\random_examples::example_for(
                $subtype,
                $insertdata,
                $existinglines
            );
            if ($example !== null) {
                $newvalue = trim($existingraw) === '' ? $example : rtrim($existingraw) . "\n" . $example;
                $mform->getElement('musictheory_randomexamples')->setValue($newvalue);
            }
        }
        foreach ($checkboxfields as $field => $options) {
            if (
                $submitted !== null &&
                    (array_key_exists($field, $submitteddata) || array_key_exists($field, $postcheckbox))
            ) {
                $selected = \qtype_musictheory\local\form_options::normalise_list(
                    $postcheckbox[$field] ?? $submitteddata[$field]
                );
            } else if (isset($this->question->$field)) {
                $selected = $field === 'musictheory_alloweddurations' ?
                        \qtype_musictheory\local\durations::normalize($this->question->$field) :
                        \qtype_musictheory\local\form_options::normalise_list($this->question->$field);
            } else {
                $selected = $defaults[$field];
            }
            if (!$mform->elementExists($field . '_group')) {
                continue;
            }
            $group = $mform->getElement($field . '_group');
            $groupelements = [];
            $groupelementlist = $group->getElements();
            foreach ($groupelementlist as $element) {
                $groupelements[$element->getName()] = $element;
            }
            $index = 0;
            foreach ($options as $value => $label) {
                $elementname = $field . '[' . $index . ']';
                if (isset($groupelements[$elementname])) {
                    $groupelements[$elementname]->setValue(
                        in_array((string) $value, array_map('strval', $selected), true) ? $value : ''
                    );
                }
                $index++;
            }
        }

        $generators = [
            'rhythm' => ['field' => 'musictheory_rhythm', 'timesig' => 'musictheory_rhythmtimesig',
                'measures' => 'musictheory_rhythmmeasures', 'clef' => null],
            'melody' => ['field' => 'musictheory_melody', 'timesig' => 'musictheory_melodytimesig',
                'measures' => 'musictheory_melodymeasures', 'clef' => 'musictheory_clef'],
            'chordprogression' => ['field' => 'musictheory_chordprogression',
                'timesig' => 'musictheory_chordprogressiontimesig',
                'measures' => 'musictheory_chordprogressionmeasures', 'clef' => 'musictheory_clef'],
            'polyphony' => ['field' => 'musictheory_polyphony', 'timesig' => 'musictheory_polyphonytimesig',
                'measures' => 'musictheory_polyphonymeasures', 'clef' => 'musictheory_clef'],
        ];
        foreach ($generators as $type => $config) {
            if (
                !optional_param('musictheory_generate_' . $type, 0, PARAM_RAW) ||
                    $subtype !== $type . '-write'
            ) {
                continue;
            }
            $options = \qtype_musictheory\local\composition::options_from_form($submitteddata, $type);
            $timesig = (string) ($submitteddata[$config['timesig']] ?? '4/4');
            $measures = max(1, (int) ($submitteddata[$config['measures']] ?? 1));
            $clef = $config['clef'] === null ? 'treble' : (string) ($submitteddata[$config['clef']] ?? 'treble');
            switch ($type) {
                case 'rhythm':
                    $material = \qtype_musictheory\local\composition::generate_rhythm(
                        $timesig,
                        $measures,
                        $options
                    );
                    break;
                case 'melody':
                    $material = \qtype_musictheory\local\composition::generate_melody(
                        $timesig,
                        $measures,
                        $clef,
                        $options
                    );
                    break;
                case 'chordprogression':
                    $material = \qtype_musictheory\local\composition::generate_chord_progression(
                        $timesig,
                        $measures,
                        $clef,
                        $options
                    );
                    break;
                default:
                    $material = \qtype_musictheory\local\composition::generate_polyphony(
                        $timesig,
                        $measures,
                        $clef,
                        $options
                    );
            }
            if ($material !== null && $mform->elementExists($config['field'])) {
                $mform->getElement($config['field'])->setValue($material);
            }
        }

        $generate = optional_param('musictheory_generateexample', 0, PARAM_RAW);
        if (
            !$generate || $submitted === null ||
                !\qtype_musictheory\local\form_preview::supports($subtype)
        ) {
            return;
        }

        $previewdata = (array) $submitted;
        foreach ($postcheckbox as $field => $values) {
            $previewdata[$field] = $values;
        }
        if (
            !$mform->elementExists('musictheory_preview') ||
                !$mform->elementExists('musictheory_generateexample')
        ) {
            return;
        }
        $previewelement = $mform->getElement('musictheory_preview');
        $buttonelement = $mform->getElement('musictheory_generateexample');

        $preview = \qtype_musictheory\local\form_preview::build($subtype, $previewdata);
        if (!empty($preview['error'])) {
            $previewelement->setValue($preview['error']);
            return;
        }

        $previewelement->setValue($this->render_preview_html($preview));
        $buttonelement->setValue(get_string('preview_generateanother', 'qtype_musictheory'));
        $PAGE->requires->js_call_amd(
            'qtype_musictheory/questionrender',
            'init',
            [$preview['inputname']]
        );
    }

    /**
     * Renders the preview markup.
     *
     * @param array $preview
     * @return string
     */
    private function render_preview_html(array $preview): string {
        $inputname = $preview['inputname'];
        $params = [
            'inputname' => $inputname,
            'optionsxml' => $preview['optionsxml'],
            'readonly' => true,
            'initialinput' => $preview['initialinput'],
            'correctresponse' => $preview['correctresponse'],
            'correctrespstr' => '',
            'additionalparams' => $preview['additionalparams'] ?? [],
        ];
        $answerid = $inputname . '_expected';

        $html = html_writer::start_div('musictheory-form-preview');
        $html .= html_writer::tag('div', $preview['questiontext'], [
            'class' => 'qtext musictheory-form-preview-question',
        ]);
        $html .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'id' => $inputname,
            'value' => $preview['initialinput'],
        ]);
        $html .= html_writer::div('', 'ablock', [
            'id' => 'musictheory_div_canvas_' . $inputname,
            'data-musictheory-params' => json_encode($params),
        ]);
        if (!empty($preview['summary'])) {
            $html .= html_writer::tag('p', s($preview['summary']), [
                'class' => 'musictheory-form-preview-summary',
            ]);
        }
        $html .= html_writer::start_div('musictheory-form-preview-answer', [
            'id' => $answerid,
            'hidden' => 'hidden',
        ]);
        $html .= html_writer::div(get_string('correctansweris', 'qtype_musictheory') . ' ' .
                s($preview['correctanswer']), 'musictheory-form-preview-answer-text');
        if (!empty($preview['correctresponse'])) {
            $html .= html_writer::div('', 'musictheory-form-preview-answer-notation', [
                'id' => 'musictheory_correctanswerdiv_' . $inputname,
            ]);
        }
        $html .= html_writer::end_div();
        $html .= html_writer::tag('button', get_string('preview_showanswer', 'qtype_musictheory'), [
            'type' => 'button',
            'class' => 'btn btn-outline-secondary btn-sm',
            'data-musictheory-preview-toggle' => $answerid,
            'data-musictheory-preview-show' => get_string('preview_showanswer', 'qtype_musictheory'),
            'data-musictheory-preview-hide' => get_string('preview_hideanswer', 'qtype_musictheory'),
        ]);
        $html .= html_writer::end_div();
        return $html;
    }

    /**
     * Adds form options for the harmonic function writing subtype.
     *
     * @param object $mform The form being built.
     */
    private function add_harmonicfunction_write_options($mform) {
        $mform->addElement('header', 'hdrmaterial', get_string('section_material', 'qtype_musictheory'));
        $this->add_clef_option($mform, 'musictheory_clef', false, 'clef');
        $this->add_key_option($mform, true);
        $this->add_harmonicfunction_option($mform, get_string('lbl_harmonicfunction', 'qtype_musictheory'));
        if ($this->currentsubtype === 'harmonicfunction-write') {
            $this->add_keyboard_input_option($mform);
        }
        $mform->addElement('header', 'hdrdisplay', get_string('section_display', 'qtype_musictheory'));
        $this->add_includekeysignature_option($mform);
    }

    /**
     * Adds form options for the random harmonic function writing/ID subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_harmonicfunction_write_identify_random_options($mform) {
        $mform->addElement('header', 'hdrmaterial', get_string('section_material', 'qtype_musictheory'));
        $this->add_checkbox_option_group(
            $mform,
            'musictheory_clef_random',
            'clef-random',
            $this->harmonicfunction_clef_options(),
            ['treble', 'bass'],
            'clef-random'
        );
        $this->add_checkbox_option_group(
            $mform,
            'musictheory_mode_random',
            'mode-random',
            $this->harmonicfunction_mode_options(),
            ['M', 'm'],
            'mode-random'
        );
        $this->add_checkbox_option_group(
            $mform,
            'musictheory_harmonicfunctiontype_random',
            'harmonicfunctiontype-random',
            $this->harmonicfunctiontype_options(),
            array_keys($this->harmonicfunctiontype_options()),
            'harmonicfunctiontype-random',
            $this->harmonicfunction_category_presets()
        );
        if ($this->currentsubtype === 'harmonicfunction-write-random') {
            $this->add_keyboard_input_option($mform);
        }
        $mform->addElement('header', 'hdrdisplay', get_string('section_display', 'qtype_musictheory'));
        $this->add_includekeysignature_option($mform);
        $this->add_random_simplification_options($mform);
    }

    /**
     * Adds form options for the harmonic function identification subtype.
     *
     * @param object $mform the form being built.
     */
    private function add_harmonicfunction_identify_options($mform) {
        $this->add_harmonicfunction_write_options($mform);
        $mform->addElement('header', 'hdransweroptions', get_string('section_answeroptions', 'qtype_musictheory'));
        $this->add_checkbox_option_group(
            $mform,
            'musictheory_hfidentifyresponsetypes',
            'hfidentifyresponsetypes',
            $this->harmonicfunctiontype_options(),
            array_keys($this->harmonicfunctiontype_options()),
            'hfidentifyresponsetypes'
        );
    }

    /**
     * Adds a checkbox to the form indicating whether the register should
     * be taken into account in a note question.
     *
     * @param object $mform The form being built.
     */
    private function add_considerregister_option($mform) {
        $this->add_section_header($mform, 'hdranswerrequirements', 'section_answerrequirements');
        $lbl = get_string('considerregister', 'qtype_musictheory');
        $mform->addElement('advcheckbox', 'musictheory_considerregister', $lbl);
        $mform->addHelpButton('musictheory_considerregister', 'considerregister', 'qtype_musictheory');
    }

    /**
     * Adds a checkbox to the form indicating whether the note alterations should
     * be taken into account in a note question.
     *
     * @param object $mform The form being built.
     */
    private function add_includealterations_option($mform) {
        $this->add_section_header($mform, 'hdranswerrequirements', 'section_answerrequirements');
        $lbl = get_string('includealterations', 'qtype_musictheory');
        $mform->addElement('advcheckbox', 'musictheory_includealterations', $lbl);
        $mform->addHelpButton('musictheory_includealterations', 'includealterations', 'qtype_musictheory');
    }

    /**
     * Adds a clef option to the form.
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for clef in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     * @param boolean $includegrandstaff Indicates whether a grand staff option
     * should be included in the list of clef options.
     */
    private function add_clef_option($mform, $questionfield, $multiselect, $labelkey, $includegrandstaff = false) {

        $selectoptionsclef = [
            'treble' => get_string('treble', 'qtype_musictheory'),
            'bass'   => get_string('bass', 'qtype_musictheory'),
            'alto'   => get_string('alto', 'qtype_musictheory'),
            'tenor'  => get_string('tenor', 'qtype_musictheory'),
        ];
        if ($includegrandstaff) {
            $selectoptionsclef['grandstaff'] = get_string('grandstaff', 'qtype_musictheory');
            $optionsize = 5;
        } else {
            $optionsize = 4;
        }

        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        if ($multiselect) {
            $this->add_checkbox_option_group(
                $mform,
                $questionfield,
                $labelkey,
                $selectoptionsclef,
                ['treble', 'bass'],
                'clef-random'
            );
            return;
        }

        $lbl = get_string($labelkey, 'qtype_musictheory');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsclef);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a key option the form.
     *
     * @param object $mform The form being built.
     * @param boolean $includeemptykeysignatures Indicates whether the options
     * should include keys that have empty key signatures.
     */
    private function add_key_option($mform, $includeemptykeysignatures) {
        $selectoptionskey = $this->key_options($includeemptykeysignatures);
        $lbl = get_string('keymode', 'qtype_musictheory');
        $mform->addElement('select', 'musictheory_keymode', $lbl, $selectoptionskey);
        $mform->addRule('musictheory_keymode', null, 'required', null, 'client');
    }

    /**
     * Returns the key options used by the key and composition forms.
     *
     * @param boolean $includeemptykeysignatures
     * @return array
     */
    private function key_options($includeemptykeysignatures) {
        if ($includeemptykeysignatures) {
            $selectoptionskey = [
                'CnM' => get_string('cnmajor', 'qtype_musictheory'),
            ];
        } else {
            $selectoptionskey = [];
        }

        $selectoptionskey += [
            'GnM' => get_string('gnmajor', 'qtype_musictheory'),
            'DnM' => get_string('dnmajor', 'qtype_musictheory'),
            'AnM' => get_string('anmajor', 'qtype_musictheory'),
            'EnM' => get_string('enmajor', 'qtype_musictheory'),
            'BnM' => get_string('bnmajor', 'qtype_musictheory'),
            'F#M' => get_string('fsharpmajor', 'qtype_musictheory'),
            'C#M' => get_string('csharpmajor', 'qtype_musictheory'),
            'FnM' => get_string('fnmajor', 'qtype_musictheory'),
            'BbM' => get_string('bbmajor', 'qtype_musictheory'),
            'EbM' => get_string('ebmajor', 'qtype_musictheory'),
            'AbM' => get_string('abmajor', 'qtype_musictheory'),
            'DbM' => get_string('dbmajor', 'qtype_musictheory'),
            'GbM' => get_string('gbmajor', 'qtype_musictheory'),
            'CbM' => get_string('cbmajor', 'qtype_musictheory'),
        ];

        if ($includeemptykeysignatures) {
            $selectoptionskey += [
                'Anm' => get_string('anminor', 'qtype_musictheory'),
            ];
        }

        $selectoptionskey += [
            'Enm' => get_string('enminor', 'qtype_musictheory'),
            'Bnm' => get_string('bnminor', 'qtype_musictheory'),
            'F#m' => get_string('fsharpminor', 'qtype_musictheory'),
            'C#m' => get_string('csharpminor', 'qtype_musictheory'),
            'G#m' => get_string('gsharpminor', 'qtype_musictheory'),
            'D#m' => get_string('dsharpminor', 'qtype_musictheory'),
            'A#m' => get_string('asharpminor', 'qtype_musictheory'),
            'Dnm' => get_string('dnminor', 'qtype_musictheory'),
            'Gnm' => get_string('gnminor', 'qtype_musictheory'),
            'Cnm' => get_string('cnminor', 'qtype_musictheory'),
            'Fnm' => get_string('fnminor', 'qtype_musictheory'),
            'Bbm' => get_string('bbminor', 'qtype_musictheory'),
            'Ebm' => get_string('ebminor', 'qtype_musictheory'),
            'Abm' => get_string('abminor', 'qtype_musictheory'),
        ];

        $system = $this->current_note_naming_system();
        foreach ($selectoptionskey as $key => $unused) {
            $selectoptionskey[$key] = \qtype_musictheory\local\note_names::format_key($key, $system);
        }
        return $selectoptionskey;
    }

    /**
     * Adds a mode option to the form.
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for mode in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_mode_option($mform, $questionfield, $multiselect, $labelkey) {

        $system = $this->current_note_naming_system();
        $selectoptionsclef = [
            'M' => \qtype_musictheory\local\note_names::format_mode('M', $system),
            'm' => \qtype_musictheory\local\note_names::format_mode('m', $system),
        ];

        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        if ($multiselect) {
            $this->add_checkbox_option_group(
                $mform,
                $questionfield,
                $labelkey,
                $selectoptionsclef,
                ['M', 'm'],
                'mode-random'
            );
            return;
        }

        $lbl = get_string($labelkey, 'qtype_musictheory');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsclef);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a checkbox to the form indicating whether the key signature
     * should be displayed.
     *
     * @param object $mform The form being built.
     */
    private function add_includekeysignature_option($mform) {
        $this->add_section_header($mform, 'hdrdisplay', 'section_display');
        $lbl = get_string('displaykeysignature', 'qtype_musictheory');
        $mform->addElement('advcheckbox', 'musictheory_displaykeysignature', $lbl);
        $mform->addHelpButton('musictheory_displaykeysignature', 'displaykeysignature', 'qtype_musictheory');
    }

    /**
     * Adds a direction option (i.e. above or below a given note).
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for direction in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_direction_option($mform, $questionfield, $multiselect, $labelkey) {
        $selectoptionsdirection = [
            'above' => get_string('dirasc', 'qtype_musictheory'),
            'below' => get_string('dirdesc', 'qtype_musictheory'),
        ];

        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        if ($multiselect) {
            $this->add_checkbox_option_group(
                $mform,
                $questionfield,
                $labelkey,
                $selectoptionsdirection,
                ['above', 'below'],
                'direction-random'
            );
            return;
        }

        $lbl = get_string($labelkey, 'qtype_musictheory');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsdirection);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a give note option to the form.
     *
     * @param object $mform The form being built.
     * @param string $elemname The option field base name.
     * @param string $label The string to display as option label.
     * @param bool $required Whether the note is required.
     * @param bool $includedoubleaccidentals Indicates whether the accidental
     * portion should include double-sharps and double-flats.
     * @param bool $includeregister Indicates whether the note option
     * should include the register.
     * @param array $reglimits Provides the register boundaries (lowest, highest)
     * that should be displayed in the register portion.
     */
    private function add_note_option(
        $mform,
        $elemname,
        $label,
        $required,
        $includedoubleaccidentals,
        $includeregister = true,
        $reglimits = [2, 6]
    ) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $system = $this->current_note_naming_system();
        $letterfield = 'musictheory_' . $elemname . 'letter';
        $accidentalfield = 'musictheory_' . $elemname . 'accidental';
        $registerfield = 'musictheory_' . $elemname . 'register';
        $combinedfield = 'musictheory_' . $elemname . 'note';

        $letters = ['C', 'D', 'E', 'F', 'G', 'A', 'B'];
        $accidentals = ['n', '#', 'b'];
        if ($includedoubleaccidentals) {
            $accidentals[] = 'x';
            $accidentals[] = 'bb';
        }
        $noteoptions = \qtype_musictheory\local\note_names::note_options($letters, $accidentals, null, $system);
        $labelmap = [];
        foreach ($noteoptions as $value => $unusedlabel) {
            $letter = substr($value, 0, 1);
            $accidental = substr($value, 1);
            $labelmap[$value] = [];
            foreach (array_keys(\qtype_musictheory\local\note_names::system_options()) as $namingsystem) {
                $labelmap[$value][$namingsystem] =
                        \qtype_musictheory\local\note_names::format_note($letter, $accidental, $namingsystem);
            }
        }

        $currentletter = isset($this->question->$letterfield) ? (string) $this->question->$letterfield : 'C';
        $currentaccidental = isset($this->question->$accidentalfield) ? (string) $this->question->$accidentalfield : 'n';
        $currentvalue = $currentletter . $currentaccidental;

        $mform->addElement('hidden', $letterfield, $currentletter);
        $mform->setType($letterfield, PARAM_ALPHA);
        $mform->addElement('hidden', $accidentalfield, $currentaccidental);
        $mform->setType($accidentalfield, PARAM_TEXT);

        $givennotenote = $mform->createElement('select', $combinedfield, '', $noteoptions, [
            'data-musictheory-note-select' => '1',
            'data-letter-field' => $letterfield,
            'data-accidental-field' => $accidentalfield,
            'data-system' => $system,
            'data-musictheory-note-labels' => json_encode($labelmap),
        ]);
        $givennotenote->setValue($currentvalue);

        $givennotearray = [];
        $givennotearray[] = & $givennotenote;
        if ($includeregister) {
            for ($i = $reglimits[0]; $i <= $reglimits[1]; $i++) {
                $selectoptionsregister[$i] = $i;
            }
            $currentregister = isset($this->question->$registerfield) ? $this->question->$registerfield : $reglimits[0];
            $givennoteregister = $mform->createElement('select', $registerfield, '', $selectoptionsregister);
            $givennoteregister->setValue($currentregister);
            $givennotearray[] = & $givennoteregister;
        }

        $mform->addGroup($givennotearray, 'musictheory_' . $elemname . 'elementgroup', $label, [' '], false);
        if ($required) {
            $mform->addRule('musictheory_' . $elemname . 'elementgroup', null, 'required', null, 'client');
        }
    }

    /**
     * Adds an interval quality and size option to the form.
     *
     * @param object $mform The form being built.
     * @param array $questionfields The field names for quality and size in the
     * question object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_quality_size_option($mform, $questionfields, $multiselect, $labelkey) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $system = $this->current_note_naming_system();
        $selectoptionsquality = [];
        foreach (['D', 'm', 'M', 'P', 'A'] as $quality) {
            $selectoptionsquality[$quality] =
                    \qtype_musictheory\local\note_names::format_interval_quality($quality, $system);
        }

        $selectoptionssize = [];
        for ($size = 2; $size <= 13; $size++) {
            $selectoptionssize[(string) $size] =
                    \qtype_musictheory\local\note_names::format_interval_size($size, $system);
        }

        if (strpos($questionfields['size'], 'random') === false) {
            $elemquality = $mform->createElement('select', $questionfields['quality'], '', $selectoptionsquality);
            $elemsize = $mform->createElement('select', $questionfields['size'], '', $selectoptionssize);
            $intervalarray = [];
            $intervalarray[] = & $elemquality;
            $intervalarray[] = & $elemsize;
            $mform->addGroup($intervalarray, $labelkey, get_string($labelkey, 'qtype_musictheory'), [' '], false);
            $mform->addRule($labelkey, null, 'required', null, 'client');
        } else {
            $this->add_checkbox_option_group(
                $mform,
                $questionfields['quality'],
                'quality-random',
                $selectoptionsquality,
                array_keys($selectoptionsquality),
                'quality-random'
            );
            $this->add_checkbox_option_group(
                $mform,
                $questionfields['size'],
                'size-random',
                $selectoptionssize,
                array_keys($selectoptionssize),
                'size-random'
            );
        }
    }

    /**
     * Adds a scale type option to the form
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for scale type in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_scaletype_option($mform, $questionfield, $multiselect, $labelkey) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $system = $this->current_note_naming_system();
        $selectoptionsscaletype = [];
        foreach (['major', 'natural', 'harmonic', 'melodic'] as $scaletype) {
            $selectoptionsscaletype[$scaletype] =
                    \qtype_musictheory\local\note_names::format_scaletype($scaletype, $system);
        }

        if ($multiselect) {
            $helpkey = ($labelkey === 'possiblescalesinresponse') ?
                    'possiblescalesinresponse' : 'scaletype-random';
            $this->add_checkbox_option_group(
                $mform,
                $questionfield,
                $labelkey,
                $selectoptionsscaletype,
                array_keys($selectoptionsscaletype),
                $helpkey
            );
            return;
        }

        $lbl = get_string($labelkey, 'qtype_musictheory');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsscaletype);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a chord quality option to the form
     *
     * @param object $mform The form being built.
     * @param string $questionfield The field name for chord quality type in the question
     * object.
     * @param boolean $multiselect Indicates whether a multiselect element should
     * be added.
     * @param string $labelkey The key to use for the option label.
     */
    private function add_chordquality_option($mform, $questionfield, $multiselect, $labelkey) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $system = $this->current_note_naming_system();
        $selectoptionsquality = [];
        foreach (['major', 'minor', 'augmented', 'diminished'] as $quality) {
            $selectoptionsquality[$quality] =
                    \qtype_musictheory\local\note_names::format_chord_quality($quality, $system);
        }

        if ($multiselect) {
            $this->add_checkbox_option_group(
                $mform,
                $questionfield,
                $labelkey,
                $selectoptionsquality,
                array_keys($selectoptionsquality),
                'chordquality-random'
            );
            return;
        }

        $lbl = get_string($labelkey, 'qtype_musictheory');
        $mform->addElement('select', $questionfield, $lbl, $selectoptionsquality);
        $mform->addRule($questionfield, null, 'required', null, 'client');
    }

    /**
     * Adds a harmonicfunction option to the form.
     *
     * @param object $mform The form being built.
     * @param string $label The string to display as option label.
     */
    private function add_harmonicfunction_option($mform, $label) {
        $this->add_section_header($mform, 'hdrmaterial', 'section_material');
        $selectoptionshfprimary = [
            'I'     => 'I',
            'i'     => 'i',
            'ii'    => 'ii',
            'iio'   => 'iio',
            'ii-o'  => 'ii&#248;',
            'N'     => 'N',
            'iii'   => 'iii',
            'III'   => 'III',
            'III+'  => 'III+',
            'IV'    => 'IV',
            'iv'    => 'iv',
            'V'     => 'V',
            'v'     => 'v',
            'vi'    => 'vi',
            'VI'    => 'VI',
            'vio'   => 'vio',
            'vi-o'  => 'vi&#248;',
            'viio'  => 'viio',
            'vii-o' => 'vii&#248;',
            'VII'   => 'VII',
            'Gr'    => get_string('aug6thgr', 'qtype_musictheory'),
            'Fr'    => get_string('aug6thfr', 'qtype_musictheory'),
            'It'    => get_string('aug6thit', 'qtype_musictheory'),
        ];

        $hfprimary = $mform->createElement('select', 'musictheory_hfprimary', '', $selectoptionshfprimary);

        $selectoptionshfinvext = [
            'r'  => get_string('rootposition', 'qtype_musictheory'),
            '6'  => '6',
            '64' => '6/4',
            '7'  => '7',
            '65' => '6/5',
            '43' => '4/3',
            '42' => '4/2',
            '9'  => '9',
            '11' => '11',
            '13' => '13',
        ];

        $hfinvext = $mform->createElement('select', 'musictheory_hfinvext', '', $selectoptionshfinvext);

        $selectoptionshfsecondary = [
            'none' => get_string('nosectonic', 'qtype_musictheory'),
            '/ii'  => '/ii',
            '/iii' => '/iii',
            '/III' => '/III',
            '/IV'  => '/IV',
            '/iv'  => '/iv',
            '/V'   => '/V',
            '/VI'  => '/VI',
            '/vi'  => '/vi',
            '/VII' => '/VII',
        ];
        $hfsecondary = $mform->createElement('select', 'musictheory_hfsecondary', '', $selectoptionshfsecondary);
        $hfarray = [];
        $hfarray[] = & $hfprimary;
        $hfarray[] = & $hfinvext;
        $hfarray[] = & $hfsecondary;
        $mform->addGroup($hfarray, 'musictheory_hfelementgroup', $label, [' '], false);
        $mform->addRule('musictheory_hfelementgroup', null, 'required', null, 'client');
    }

    /**
     * Handles the validation operation.
     *
     * @param mixed $data The parameter value.
     * @param mixed $files The parameter value.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (count($errors) > 0) {
            return $errors;
        }
        $errors += qtype_musictheory_validation::validate_form_options($data);
        $errors += qtype_musictheory_validation::validate_random_examples($data);
        return $errors;
    }

    /**
     * Handles the data preprocessing operation.
     *
     * @param mixed $question The parameter value.
     */
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);

        // The allowed-durations field is stored as a comma separated string but
        // is edited with a multiple select, which expects an array. A null value
        // (the database default) means all durations are allowed.
        if (
            property_exists($question, 'musictheory_alloweddurations') &&
                !is_array($question->musictheory_alloweddurations)
        ) {
            $question->musictheory_alloweddurations = \qtype_musictheory\local\durations::normalize(
                $question->musictheory_alloweddurations
            );
        }

        $qtype = question_bank::get_qtype($question->qtype);
        $qtype->initialise_options_from_xml($question);
        $qtype->initialise_random_options_from_xml($question);

        // The task editor stores JSON in a hidden field; the question object used
        // by runtime code keeps the decoded array.
        if (isset($question->musictheory_scoretasks) && is_array($question->musictheory_scoretasks)) {
            $question->musictheory_scoretasks = json_encode($question->musictheory_scoretasks);
        }
        if (isset($question->musictheory_scorematch) && is_array($question->musictheory_scorematch)) {
            $question->musictheory_scorematchmode = $question->musictheory_scorematch['mode'] ?? 'single-score';
            $question->musictheory_scorematchabc = $question->musictheory_scorematch['score'] ?? '';
            $question->musictheory_scorematchdata = json_encode($question->musictheory_scorematch);
        }
        $question = $this->data_preprocessing_answers($question);
        $question = $this->data_preprocessing_hints($question, true, true);

        return $question;
    }

    /**
     * Handles the qtype operation.
     */
    public function qtype() {

        return 'musictheory';
    }
}

/**
 * Static helper class for music theory subtype form validation.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_validation {
    /**
     * Validates music theory edit form options.
     *
     * Router the data to a subtype-specific validation function.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_form_options($data) {
        switch ($data['musictheory_musicqtype']) {
            case 'note-write':
            case 'note-identify':
            case 'note-aural-write':
            case 'note-aural-identify':
                return self::validate_note_options($data);
            case 'note-write-random':
            case 'note-identify-random':
                return self::validate_note_random_options($data);
            case 'keysignature-write-random':
            case 'keysignature-identify-random':
                return self::validate_keysignature_random_options($data);
            case 'keyboard-input':
                return self::validate_keyboard_input_options($data);
            case 'keyboard-input-random':
                return [];
            case 'interval-write':
            case 'interval-identify':
                return self::validate_interval_write_options($data);
            case 'interval-write-random':
                return self::validate_interval_write_random_options($data);
            case 'interval-identify-random':
                return self::validate_interval_identify_random_options($data);
            case 'scale-write':
            case 'scale-identify':
                return self::validate_scale_options($data);
            case 'scale-write-random':
                return self::validate_scale_write_random_options($data);
            case 'scale-identify-random':
                return self::validate_scale_id_random_options($data);
            case 'chordquality-write':
            case 'chordquality-identify':
            case 'chord-aural-write':
            case 'chord-aural-identify':
                return self::validate_chordquality_options($data);
            case 'chordquality-write-random':
            case 'chordquality-identify-random':
                return self::validate_chordquality_random_options($data);
            case 'harmonicfunction-write':
            case 'harmonicfunction-identify':
                return self::validate_harmonicfunction_options($data);
            case 'harmonicfunction-write-random':
            case 'harmonicfunction-identify-random':
                return self::validate_harmonicfunction_random_options($data);
            case 'rhythm-write':
                return self::validate_rhythm_options($data);
            case 'rhythm-write-random':
                return self::validate_rhythm_random_options($data);
            case 'melody-write':
                return self::validate_melody_options($data);
            case 'melody-write-random':
                return self::validate_melody_random_options($data);
            case 'chordprogression-write':
                return self::validate_chordprogression_options($data);
            case 'chordprogression-write-random':
                return self::validate_composition_random_options($data);
            case 'polyphony-write':
                return self::validate_polyphony_options($data);
            case 'polyphony-write-random':
                return self::validate_composition_random_options($data);
            case 'score-analysis':
                return self::validate_score_analysis_options($data);
            case 'score-match':
                return self::validate_score_match_options($data);
        }
        return [];
    }

    /**
     * Validates custom example lines for random music theory questions.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_random_examples($data) {
        $subtype = isset($data['musictheory_musicqtype']) ?
                (string) $data['musictheory_musicqtype'] : '';
        if (strpos($subtype, '-random') === false) {
            return [];
        }
        $raw = isset($data['musictheory_randomexamples']) ?
                (string) $data['musictheory_randomexamples'] : '';
        if (trim($raw) === '') {
            return [];
        }
        $error = \qtype_musictheory\local\random_examples::validate_text($subtype, $raw, $data);
        if ($error === null) {
            return [];
        }
        return ['musictheory_randomexamples' => $error];
    }

    /**
     * Validates score matching form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_score_match_options($data) {
        $errors = [];
        $raw = (string) ($data['musictheory_scorematchdata'] ?? '');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $errors['musictheory_scorematchdata'] = get_string(
                'validationerror_scorematch_invalid',
                'qtype_musictheory'
            );
            return $errors;
        }
        $mode = (string) ($decoded['mode'] ?? 'single-score');
        if (!in_array($mode, ['single-score', 'score-options'], true)) {
            $errors['musictheory_scorematchdata'] = get_string(
                'validationerror_scorematch_mode',
                'qtype_musictheory'
            );
            return $errors;
        }
        $prompts = isset($decoded['prompts']) && is_array($decoded['prompts']) ? $decoded['prompts'] : [];
        if (count($prompts) === 0) {
            $errors['musictheory_scorematchdata'] = get_string(
                'validationerror_scorematch_prompts',
                'qtype_musictheory'
            );
            return $errors;
        }

        $targetids = [];
        if ($mode === 'single-score') {
            $score = trim((string) ($decoded['score'] ?? $data['musictheory_scorematchabc'] ?? ''));
            if ($score === '') {
                $errors['musictheory_scorematchabc'] = get_string(
                    'validationerror_scoreabc_empty',
                    'qtype_musictheory'
                );
            }
            $regions = isset($decoded['regions']) && is_array($decoded['regions']) ? $decoded['regions'] : [];
            if (count($regions) === 0) {
                $errors['musictheory_scorematchdata'] = get_string(
                    'validationerror_scorematch_regions',
                    'qtype_musictheory'
                );
                return $errors;
            }
            foreach ($regions as $region) {
                if (!is_array($region) || empty($region['id'])) {
                    $errors['musictheory_scorematchdata'] = get_string(
                        'validationerror_scorematch_invalid',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
                $id = (string) $region['id'];
                if (isset($targetids[$id])) {
                    $errors['musictheory_scorematchdata'] = get_string(
                        'validationerror_scorematch_duplicateid',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
                $targetids[$id] = true;
                $type = (string) ($region['type'] ?? 'measure');
                if ($type === 'measure') {
                    $from = (int) ($region['fromMeasure'] ?? 0);
                    $to = (int) ($region['toMeasure'] ?? 0);
                    if ($from < 1 || $to < $from) {
                        $errors['musictheory_scorematchdata'] = get_string(
                            'validationerror_scorematch_range',
                            'qtype_musictheory'
                        );
                        return $errors;
                    }
                } else if (empty($region['targets']) || !is_array($region['targets'])) {
                    $errors['musictheory_scorematchdata'] = get_string(
                        'validationerror_scorematch_targets',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
            }
        } else {
            $options = isset($decoded['options']) && is_array($decoded['options']) ? $decoded['options'] : [];
            if (count($options) < 2) {
                $errors['musictheory_scorematchdata'] = get_string(
                    'validationerror_scorematch_options',
                    'qtype_musictheory'
                );
                return $errors;
            }
            foreach ($options as $option) {
                if (!is_array($option) || empty($option['id']) || trim((string) ($option['abc'] ?? '')) === '') {
                    $errors['musictheory_scorematchdata'] = get_string(
                        'validationerror_scorematch_invalid',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
                $id = (string) $option['id'];
                if (isset($targetids[$id])) {
                    $errors['musictheory_scorematchdata'] = get_string(
                        'validationerror_scorematch_duplicateid',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
                $targetids[$id] = true;
            }
        }

        $promptids = [];
        foreach ($prompts as $prompt) {
            if (!is_array($prompt) || empty($prompt['id'])) {
                $errors['musictheory_scorematchdata'] = get_string(
                    'validationerror_scorematch_invalid',
                    'qtype_musictheory'
                );
                return $errors;
            }
            $promptid = (string) $prompt['id'];
            if (isset($promptids[$promptid])) {
                $errors['musictheory_scorematchdata'] = get_string(
                    'validationerror_scorematch_duplicateid',
                    'qtype_musictheory'
                );
                return $errors;
            }
            $promptids[$promptid] = true;
            $audio = isset($prompt['audio']) && is_array($prompt['audio']) ? $prompt['audio'] : [];
            if ($mode === 'single-score') {
                $audiomode = (string) ($audio['mode'] ?? 'measure');
                if ($audiomode === 'region') {
                    $regionid = (string) ($audio['regionId'] ?? '');
                    if ($regionid === '' || !isset($targetids[$regionid])) {
                        $errors['musictheory_scorematchdata'] = get_string(
                            'validationerror_scorematch_audio',
                            'qtype_musictheory'
                        );
                        return $errors;
                    }
                } else if ($audiomode === 'measure') {
                    $from = (int) ($audio['fromMeasure'] ?? 0);
                    $to = (int) ($audio['toMeasure'] ?? 0);
                    if ($from < 1 || $to < $from) {
                        $errors['musictheory_scorematchdata'] = get_string(
                            'validationerror_scorematch_audio',
                            'qtype_musictheory'
                        );
                        return $errors;
                    }
                } else {
                    $errors['musictheory_scorematchdata'] = get_string(
                        'validationerror_scorematch_audio',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
            } else {
                $audioid = (string) ($audio['optionId'] ?? '');
                if ($audioid === '' || !isset($targetids[$audioid])) {
                    $errors['musictheory_scorematchdata'] = get_string(
                        'validationerror_scorematch_audio',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
            }
            if (empty($prompt['audioEvents']) || !is_array($prompt['audioEvents'])) {
                $errors['musictheory_scorematchdata'] = get_string(
                    'validationerror_scorematch_audio',
                    'qtype_musictheory'
                );
                return $errors;
            }
            $correct = isset($prompt['correct']) && is_array($prompt['correct'])
                    ? array_map('strval', $prompt['correct']) : [];
            if (count($correct) === 0) {
                $errors['musictheory_scorematchdata'] = get_string(
                    'validationerror_scorematch_correct',
                    'qtype_musictheory'
                );
                return $errors;
            }
            foreach ($correct as $id) {
                if (!isset($targetids[$id])) {
                    $errors['musictheory_scorematchdata'] = get_string(
                        'validationerror_scorematch_correct',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
            }
        }

        return $errors;
    }
    /**
     * Validates score analysis form options.
     *
     * Full ABC syntax is validated by abcjs in the browser. Here we validate
     * the server-side structure so malformed task/mark data is never stored.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_score_analysis_options($data) {
        $errors = [];
        if (empty(trim((string) ($data['musictheory_scoreabc'] ?? '')))) {
            $errors['musictheory_scoreabc'] = get_string('validationerror_scoreabc_empty', 'qtype_musictheory');
            return $errors;
        }
        if ((string) ($data['musictheory_scoreabcvalid'] ?? '0') !== '1') {
            $errors['musictheory_scoreabc'] = get_string('validationerror_scoreabc_invalid', 'qtype_musictheory');
            return $errors;
        }

        $raw = (string) ($data['musictheory_scoretasks'] ?? '');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['tasks']) || !is_array($decoded['tasks'])) {
            $errors['musictheory_scoretasks'] = get_string('validationerror_scoretasks_invalid', 'qtype_musictheory');
            return $errors;
        }
        if (count($decoded['tasks']) === 0) {
            $errors['musictheory_scoretasks'] = get_string('validationerror_scoretasks_empty', 'qtype_musictheory');
            return $errors;
        }

        $taskcount = 0;
        $markcount = 0;
        foreach ($decoded['tasks'] as $task) {
            $taskcount++;
            if (!is_array($task)) {
                $errors['musictheory_scoretasks'] = get_string('validationerror_scoretasks_invalid', 'qtype_musictheory');
                return $errors;
            }
            $prompt = trim((string) ($task['prompt'] ?? ''));
            if ($prompt === '') {
                $errors['musictheory_scoretasks'] = get_string('validationerror_scoretask_prompt', 'qtype_musictheory');
                return $errors;
            }
            $colour = (string) ($task['color'] ?? '');
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $colour)) {
                $errors['musictheory_scoretasks'] = get_string('validationerror_scoretask_colour', 'qtype_musictheory');
                return $errors;
            }
            $answertype = (string) ($task['answerType'] ?? 'select');
            if (!in_array($answertype, ['select', 'text'], true)) {
                $errors['musictheory_scoretasks'] = get_string('validationerror_scoretask_answertype', 'qtype_musictheory');
                return $errors;
            }
            $choices = isset($task['choices']) && is_array($task['choices']) ? $task['choices'] : [];
            if ($answertype === 'select' && count($choices) === 0) {
                $errors['musictheory_scoretasks'] = get_string('validationerror_scoretask_choices', 'qtype_musictheory');
                return $errors;
            }
            $marks = isset($task['marks']) && is_array($task['marks']) ? $task['marks'] : [];
            if (count($marks) === 0) {
                $errors['musictheory_scoretasks'] = get_string('validationerror_scoretask_marks', 'qtype_musictheory');
                return $errors;
            }
            foreach ($marks as $mark) {
                $markcount++;
                if (!is_array($mark) || empty($mark['id']) || empty($mark['targets'])) {
                    $errors['musictheory_scoretasks'] = get_string('validationerror_scoremark_invalid', 'qtype_musictheory');
                    return $errors;
                }
                $correct = isset($mark['correct']) ? (array) $mark['correct'] : [];
                $correct = array_values(array_filter(array_map('trim', array_map('strval', $correct)), function ($value) {
                    return $value !== '';
                }));
                if (count($correct) === 0) {
                    $errors['musictheory_scoretasks'] = get_string('validationerror_scoremark_correct', 'qtype_musictheory');
                    return $errors;
                }
                if ($answertype === 'select') {
                    $choicevalues = array_map('strval', $choices);
                    foreach ($correct as $value) {
                        if (!in_array($value, $choicevalues, true)) {
                            $errors['musictheory_scoretasks'] = get_string(
                                'validationerror_scoremark_choice',
                                'qtype_musictheory'
                            );
                            return $errors;
                        }
                    }
                }
            }
        }

        if ($taskcount === 0 || $markcount === 0) {
            $errors['musictheory_scoretasks'] = get_string('validationerror_scoretasks_empty', 'qtype_musictheory');
        }
        return $errors;
    }

    /**
     * Validates that required checkbox groups contain at least one value.
     *
     * @param array $data The form data.
     * @param array $fields Field name => validation string key.
     * @return array The validation errors.
     */
    private static function validate_required_checkbox_groups($data, $fields) {
        $errors = [];
        foreach ($fields as $field => $stringkey) {
            if (empty(\qtype_musictheory\local\form_options::checkbox_values($data, $field))) {
                $errors[$field . '_group'] = get_string($stringkey, 'qtype_musictheory');
            }
        }
        return $errors;
    }

    /**
     * Validates random note form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_note_random_options($data) {
        return self::validate_required_checkbox_groups($data, [
            'musictheory_clef_random' => 'validation_clefrandomrequired',
        ]);
    }

    /**
     * Validates random key signature form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_keysignature_random_options($data) {
        return self::validate_required_checkbox_groups($data, [
            'musictheory_clef_random' => 'validation_clefrandomrequired',
            'musictheory_mode_random' => 'validation_moderandomrequired',
        ]);
    }

    /**
     * Validates random scale writing form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_scale_write_random_options($data) {
        return self::validate_required_checkbox_groups($data, [
            'musictheory_clef_random' => 'validation_clefrandomrequired',
            'musictheory_scaletype_random' => 'validation_scaletyperandomrequired',
        ]);
    }

    /**
     * Validates random chord quality form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_chordquality_random_options($data) {
        return self::validate_required_checkbox_groups($data, [
            'musictheory_clef_random' => 'validation_clefrandomrequired',
            'musictheory_chordquality_random' => 'validation_chordqualityrandomrequired',
        ]);
    }

    /**
     * Validates interval writing form options.
     *
     * It makes sure that a given interval exists and that it can be built
     * on the requested given note. It also checks that the interval would
     * fit in the staff in the requested clef.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_note_options($data) {
        $errors = [];

        $ltr = $data['musictheory_givennoteletter'];
        $acc = $data['musictheory_givennoteaccidental'];
        $reg = $data['musictheory_givennoteregister'];
        $note = new Note($ltr, $acc, $reg);

        if ($data['musictheory_clef'] === 'grandstaff') {
            $staff1 = new Staff('treble');
            $staff2 = new Staff('bass');
            if (!$staff1->noteFitsInStaff($note, 4) && !$staff2->noteFitsInStaff($note, 4)) {
                $errors['musictheory_givennoteelementgroup'] = get_string('validation_noteoutsidestaff', 'qtype_musictheory');
            }
        } else {
            $staff = new Staff($data['musictheory_clef']);
            if (!$staff->noteFitsInStaff($note, 4)) {
                $errors['musictheory_givennoteelementgroup'] = get_string('validation_noteoutsidestaff', 'qtype_musictheory');
            }
        }

        return $errors;
    }

    /**
     * Validates keyboard input form options.
     *
     * It makes sure that the provided keys are within the keyboard boundaries.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_keyboard_input_options($data) {
        $errors = [];
        $mode = isset($data['musictheory_keyboardmode']) ? (string) $data['musictheory_keyboardmode'] : 'single';
        if (!in_array($mode, ['single', 'chord', 'sequence'], true)) {
            $errors['musictheory_keyboardmode'] = get_string('validationerror_keyboardmode', 'qtype_musictheory');
            return $errors;
        }
        if ($mode !== 'single') {
            $raw = trim((string) ($data['musictheory_keyboardnotes'] ?? ''));
            $notes = $raw === '' ? [] : array_values(array_filter(array_map('trim', explode(',', $raw))));
            if (count($notes) < 1) {
                $errors['musictheory_keyboardnotes'] = get_string(
                    'validationerror_keyboardnotes_empty',
                    'qtype_musictheory'
                );
                return $errors;
            }
            $seen = [];
            foreach ($notes as $note) {
                if (!preg_match('/^([A-G])(n|#|b|x|bb)?(\d)$/', $note, $matches)) {
                    $errors['musictheory_keyboardnotes'] = get_string(
                        'validationerror_keyboardnotes_invalid',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
                $noteobject = new Note($matches[1], $matches[2] !== '' ? $matches[2] : 'n', (int) $matches[3]);
                $pcreg = $noteobject->getPitchClassKeyboardRegister();
                $midi = ((int) $pcreg['register'] + 1) * 12 + (int) $pcreg['pitchclass'];
                if ($midi < 21 || $midi > 108) {
                    $errors['musictheory_keyboardnotes'] = get_string(
                        'validationerror_keyboardnotes_range',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
                if ($mode === 'chord' && isset($seen[$midi])) {
                    $errors['musictheory_keyboardnotes'] = get_string(
                        'validationerror_keyboardnotes_duplicate',
                        'qtype_musictheory'
                    );
                    return $errors;
                }
                $seen[$midi] = true;
            }
            return $errors;
        }

        $ansltr = $data['musictheory_givennoteletter'];
        $ansacc = $data['musictheory_givennoteaccidental'];
        if ($data['musictheory_considerregister'] === "1") {
            $ansreg = $data['musictheory_givennoteregister'];
        } else {
            $ansreg = 4;
        }
        $answernote = new Note($ansltr, $ansacc, $ansreg);
        $answernotepckr = $answernote->getPitchClassKeyboardRegister();
        $answernotepc = $answernotepckr['pitchclass'];
        $answernotereg = $answernotepckr['register'];
        if (
            $answernotereg === 8 && $answernotepc > 0 ||
                $answernotereg === 0 && $answernotepc < 9
        ) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_noteoutsidekeyboard', 'qtype_musictheory');
        }

        if ($data['musictheory_includestaticnote'] === "1") {
            $staticltr = $data['musictheory_staticnoteletter'];
            $staticacc = $data['musictheory_staticnoteaccidental'];
            $staticreg = $data['musictheory_staticnoteregister'];
            $staticnote = new Note($staticltr, $staticacc, $staticreg);
            $staticnotepckr = $staticnote->getPitchClassKeyboardRegister();
            $staticnotepc = $staticnotepckr['pitchclass'];
            $staticnotereg = $staticnotepckr['register'];
            if (
                $staticnotereg === 8 && $staticnotepc > 0 ||
                    $staticnotereg === 0 && $staticnotepc < 9
            ) {
                $errors['musictheory_staticnoteelementgroup'] = get_string('validation_noteoutsidekeyboard', 'qtype_musictheory');
            }

            if (
                $data['musictheory_considerregister'] === "1" &&
                    $answernotepc === $staticnotepc &&
                    $answernotereg === $staticnotereg
            ) {
                $errors['musictheory_staticnoteelementgroup'] = get_string(
                    'validation_samestaticandgivennote',
                    'qtype_musictheory'
                );
            }
        }

        return $errors;
    }

    /**
     * Validates interval writing form options.
     *
     * It makes sure that a given interval exists and that it can be built
     * on the requested given note. It also checks that the interval would
     * fit in the staff in the requested clef.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_interval_write_options($data) {
        $errors = [];

        if (!Interval::valid_interval($data['musictheory_quality'], $data['musictheory_size'])) {
            $errors['musictheory_intervalelementgroup'] = get_string('validation_qualitymismatch', 'qtype_musictheory');
            return $errors;
        }

        $direction = ($data['musictheory_direction'] == 'above') ? '+' : '-';
        $interval = new Interval($direction, $data['musictheory_quality'], $data['musictheory_size']);
        $ltr = $data['musictheory_givennoteletter'];
        $acc = $data['musictheory_givennoteaccidental'];
        $reg = $data['musictheory_givennoteregister'];
        $givennote = new Note($ltr, $acc, $reg);

        $response = $givennote->getNoteFromInterval($interval);
        if ($response == null) {
            if ($data['musictheory_direction'] == 'above') {
                $errors['musictheory_intervalelementgroup'] = get_string('validation_invalidinterval_above', 'qtype_musictheory');
            } else {
                $errors['musictheory_intervalelementgroup'] = get_string('validation_invalidinterval_below', 'qtype_musictheory');
            }
        }

        if (count($errors) > 0) {
            return $errors;
        }

        $staff = new Staff($data['musictheory_clef']);
        if (!$staff->noteFitsInStaff($response, 4)) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_intervaloutsidestaff', 'qtype_musictheory');
        }

        return $errors;
    }

    /**
     * Validates random interval writing form options.
     *
     * It makes sure that at least one combination of possible interval
     * qualities and sizes yields a valid (existing) type of interval.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_interval_write_random_options($data) {
        $errors = self::validate_required_checkbox_groups($data, [
            'musictheory_clef_random' => 'validation_clefrandomrequired',
            'musictheory_direction_random' => 'validation_directionrandomrequired',
            'musictheory_quality_random' => 'validation_qualityrandomrequired',
            'musictheory_size_random' => 'validation_sizerandomrequired',
        ]);
        if (count($errors) > 0) {
            return $errors;
        }

        $qualities = \qtype_musictheory\local\form_options::checkbox_values($data, 'musictheory_quality_random');
        $sizes = \qtype_musictheory\local\form_options::checkbox_values($data, 'musictheory_size_random');
        $atleastonevalidcombo = false;
        foreach ($qualities as $quality) {
            foreach ($sizes as $size) {
                if (Interval::valid_interval($quality, $size)) {
                    $atleastonevalidcombo = true;
                }
            }
        }

        if (!$atleastonevalidcombo) {
            $errors['musictheory_quality_random_group'] =
                    get_string('validation_interval_novalidcombo', 'qtype_musictheory');
        }

        return $errors;
    }

    /**
     * Validates random interval identification form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_interval_identify_random_options($data) {
        $errors = self::validate_required_checkbox_groups($data, [
            'musictheory_clef_random' => 'validation_clefrandomrequired',
            'musictheory_quality_random' => 'validation_qualityrandomrequired',
            'musictheory_size_random' => 'validation_sizerandomrequired',
        ]);
        if (count($errors) > 0) {
            return $errors;
        }

        $qualities = \qtype_musictheory\local\form_options::checkbox_values($data, 'musictheory_quality_random');
        $sizes = \qtype_musictheory\local\form_options::checkbox_values($data, 'musictheory_size_random');
        $atleastonevalidcombo = false;
        foreach ($qualities as $quality) {
            foreach ($sizes as $size) {
                if (Interval::valid_interval($quality, $size)) {
                    $atleastonevalidcombo = true;
                }
            }
        }
        if (!$atleastonevalidcombo) {
            $errors['musictheory_quality_random_group'] =
                    get_string('validation_interval_novalidcombo', 'qtype_musictheory');
        }
        return $errors;
    }

    /**
     * Validates scale form options.
     *
     * It makes sure that the requested scale can be written in the requested
     * key and mode. It also makes sure that the scale fits in the staff in the
     * requested clef. Finally, for scale identification, it makes sure that the
     * scale type selected for identification is included in the list of possible
     * responses.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_scale_options($data) {
        $errors = [];

        $comptonic = new Note($data['musictheory_givennoteletter'], $data['musictheory_givennoteaccidental'], 4);
        $mode = ($data['musictheory_scaletype'] == 'major') ? 'M' : 'm';
        $validkeys = Tonality::getValidKeys($mode);
        $isvalidtonic = false;
        foreach ($validkeys as $key) {
            if ($comptonic->equals($key->getTonic(), false)) {
                $isvalidtonic = true;
                break;
            }
        }
        if (!$isvalidtonic) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_scale_invalidtonic', 'qtype_musictheory');
        }
        $ltr = $data['musictheory_givennoteletter'];
        $acc = $data['musictheory_givennoteaccidental'];
        $reg = $data['musictheory_givennoteregister'];
        $tonic = new Note($ltr, $acc, $reg);
        $staff = new Staff($data['musictheory_clef']);
        $scaletopnote = $tonic->getNoteFromInterval(new Interval('+', 'P', 8));
        if (!$staff->noteFitsInStaff($tonic, 4) || !$staff->noteFitsInStaff($scaletopnote, 4)) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_scaleoutsidestaff', 'qtype_musictheory');
        }

        $scaletypeselected = false;
        if ($data['musictheory_musicqtype'] === 'scale-identify') {
            $responsetypes = \qtype_musictheory\local\form_options::checkbox_values(
                $data,
                'musictheory_possiblescalesinresponse'
            );
            foreach ($responsetypes as $scaletype) {
                if ($scaletype === $data['musictheory_scaletype']) {
                    $scaletypeselected = true;
                }
            }
            if (!$scaletypeselected) {
                $errors['musictheory_possiblescalesinresponse_group'] =
                        get_string('validation_possiblescaletypenotselected', 'qtype_musictheory');
            }
        }

        return $errors;
    }

    /**
     * Validates random scale identification form options.
     *
     * It makes sure that all possible scale types selected in the question
     * are included in the list of possible responses.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_scale_id_random_options($data) {

        $errors = self::validate_required_checkbox_groups($data, [
            'musictheory_clef_random' => 'validation_clefrandomrequired',
            'musictheory_scaletype_random' => 'validation_scaletyperandomrequired',
            'musictheory_possiblescalesinresponse' => 'validation_possiblescalesrequired',
        ]);
        if (count($errors) > 0) {
            return $errors;
        }

        $generatedtypes = \qtype_musictheory\local\form_options::checkbox_values(
            $data,
            'musictheory_scaletype_random'
        );
        $responsetypes = \qtype_musictheory\local\form_options::checkbox_values(
            $data,
            'musictheory_possiblescalesinresponse'
        );
        $allscaletypesinresponselist = true;
        foreach ($generatedtypes as $scaletype) {
            if (!in_array($scaletype, $responsetypes, true)) {
                $allscaletypesinresponselist = false;
                break;
            }
        }
        if (!$allscaletypesinresponselist) {
            $errors['musictheory_possiblescalesinresponse_group'] =
                    get_string('validation_possiblescaletypesnotselected_random', 'qtype_musictheory');
        }

        return $errors;
    }

    /**
     * Validates chord quality form options.
     *
     * It makes sure that a given chord quality exists on the given root and is supported.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_chordquality_options($data) {
        $errors = [];

        switch ($data['musictheory_chordquality']) {
            case 'major':
                $quality = 'M';
                break;
            case 'minor':
                $quality = 'm';
                break;
            case 'diminished':
                $quality = 'D';
                break;
            case 'augmented':
                $quality = 'A';
                break;
            default:
                $quality = 'M';
        }
        $root = new Note($data['musictheory_givennoteletter'], $data['musictheory_givennoteaccidental']);
        $chord = new Chord($root, $quality, 0);

        $chordinvalid = false;
        for ($i = 1; $i < $chord->getNumNotes(); $i++) {
            if ($chord->getChordFactor(1 + ($i * 2)) === null) {
                $chordinvalid = true;
                break;
            }
        }

        if ($chordinvalid) {
            $errors['musictheory_givennoteelementgroup'] = get_string('validation_invalidchordquality', 'qtype_musictheory');
        }

        return $errors;
    }

    /**
     * Validates harmonic function form options.
     *
     * It makes sure that a given harmonic function exists and is supported.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_harmonicfunction_options($data) {
        $errors = [];

        $hfprimary = $data['musictheory_hfprimary'];
        $hfinvext = ($data['musictheory_hfinvext'] === 'r') ? '' : $data['musictheory_hfinvext'];
        $hfsecondary = ($data['musictheory_hfsecondary'] === 'none') ? '' : $data['musictheory_hfsecondary'];
        $tonicltr = substr($data['musictheory_keymode'], 0, 1);
        $tonicacc = substr($data['musictheory_keymode'], 1, 1);
        $tonic = new Note($tonicltr, $tonicacc, 4);
        $ismajor = (substr($data['musictheory_keymode'], 2, 1) === 'M');
        $tonality = new Tonality($tonic, $ismajor);

        $hf = new HarmonicFunction($tonality, $hfprimary . $hfinvext . $hfsecondary);
        $validfunction = $hf->isSupported();
        if (!$validfunction) {
            $errors['musictheory_hfelementgroup'] = get_string('validation_harmonicfunctionnotsupported', 'qtype_musictheory');
        }

        if ($validfunction && $data['musictheory_musicqtype'] === 'harmonicfunction-identify') {
            $hftype = $hf->getFunctionType();
            $responsetypes = \qtype_musictheory\local\form_options::checkbox_values(
                $data,
                'musictheory_hfidentifyresponsetypes'
            );
            if (empty($responsetypes)) {
                $errors['musictheory_hfidentifyresponsetypes_group'] =
                        get_string('validation_hfidentifyresponsetypesrequired', 'qtype_musictheory');
            } else {
                $functionselected = false;
                foreach ($responsetypes as $responsetype) {
                    if ($hftype === $responsetype) {
                        $functionselected = true;
                    }
                }
                if (!$functionselected) {
                    $errors['musictheory_hfidentifyresponsetypes_group'] =
                            get_string('validation_harmonicfunctiontypenotselected', 'qtype_musictheory');
                }
            }
        }

        return $errors;
    }

    /**
     * Validates random harmonic function form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_harmonicfunction_random_options($data) {
        $errors = [];
        $fields = [
            'musictheory_clef_random' => 'validation_clefrandomrequired',
            'musictheory_mode_random' => 'validation_moderandomrequired',
            'musictheory_harmonicfunctiontype_random' => 'validation_harmonicfunctiontyperequired',
        ];
        foreach ($fields as $field => $stringkey) {
            if (empty(\qtype_musictheory\local\form_options::checkbox_values($data, $field))) {
                $errors[$field . '_group'] = get_string($stringkey, 'qtype_musictheory');
            }
        }
        return $errors;
    }

    /**
     * Validates rhythm dictation form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    /**
     * Validates a flexible time signature.
     *
     * @param string $timesig
     * @return boolean
     */
    private static function valid_timesig($timesig): bool {
        $timesig = trim((string) $timesig);
        if (!preg_match('/^(\d+)\/(\d+)$/', $timesig, $matches)) {
            return false;
        }
        $num = (int) $matches[1];
        $den = (int) $matches[2];
        return $num >= 1 && $num <= 32 && in_array($den, [1, 2, 3, 4, 6, 8, 12, 16], true);
    }

    /**
     * Adds a time-signature validation error when required.
     *
     * @param array $errors
     * @param array $data
     * @param string $field
     */
    private static function validate_timesig_field(array &$errors, array $data, string $field) {
        $timesig = isset($data[$field]) ? (string) $data[$field] : '4/4';
        if (!self::valid_timesig($timesig)) {
            $errors[$field] = get_string('validationerror_timesig_invalid', 'qtype_musictheory');
        }
    }
    /**
     * Validates the rhythm options.
     *
     * @param mixed $data The parameter value.
     */
    public static function validate_rhythm_options($data) {
        $errors = self::validate_allowed_durations_selection($data);
        if (count($errors) > 0) {
            return $errors;
        }
        self::validate_timesig_field($errors, $data, 'musictheory_rhythmtimesig');
        $allowed = self::allowed_durations($data);
        $tokens = [];
        $abc = isset($data['musictheory_rhythm_abc']) ? trim($data['musictheory_rhythm_abc']) : '';
        if ($abc !== '') {
            $converted = Abc::to_rhythm($abc);
            if ($converted === null) {
                $errors['musictheory_rhythm_abc'] = get_string('validationerror_abc_invalid', 'qtype_musictheory');
                return $errors;
            }
            $tokens = explode(',', $converted);
        } else {
            $timesig = isset($data['musictheory_rhythmtimesig']) ? $data['musictheory_rhythmtimesig'] : '4/4';
            $body = isset($data['musictheory_rhythm']) ? $data['musictheory_rhythm'] : '';
            if (Rhythm::parse($timesig, $body) === null) {
                $errors['musictheory_rhythm'] = get_string('validationerror_rhythm_invalidsyntax', 'qtype_musictheory');
                return $errors;
            }
            $tokens = explode(',', $body);
        }
        if (!self::tokens_use_allowed($tokens, $allowed)) {
            $errors['musictheory_alloweddurations_group'] = get_string(
                'validationerror_durationsnotallowed',
                'qtype_musictheory'
            );
        }
        return $errors;
    }

    /**
     * Validates random rhythm dictation form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_rhythm_random_options($data) {
        $errors = self::validate_allowed_durations_selection($data);
        if (count($errors) > 0) {
            return $errors;
        }
        self::validate_timesig_field($errors, $data, 'musictheory_rhythmtimesig');
        $timesig = isset($data['musictheory_rhythmtimesig']) ? $data['musictheory_rhythmtimesig'] : '4/4';
        if (!self::can_fill_measure($timesig, self::allowed_durations($data))) {
            $errors['musictheory_alloweddurations_group'] = get_string(
                'validationerror_durationscannotfill',
                'qtype_musictheory'
            );
        }
        return $errors;
    }

    /**
     * Validates melody dictation form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_melody_options($data) {
        $errors = self::validate_allowed_durations_selection($data);
        if (count($errors) > 0) {
            return $errors;
        }
        self::validate_timesig_field($errors, $data, 'musictheory_melodytimesig');
        $allowed = self::allowed_durations($data);
        $tokens = [];
        $abc = isset($data['musictheory_melody_abc']) ? trim($data['musictheory_melody_abc']) : '';
        if ($abc !== '') {
            $converted = Abc::to_melody($abc);
            if ($converted === null) {
                $errors['musictheory_melody_abc'] = get_string('validationerror_abc_invalid', 'qtype_musictheory');
                return $errors;
            }
            $tokens = explode(',', $converted);
        } else {
            $timesig = isset($data['musictheory_melodytimesig']) ? $data['musictheory_melodytimesig'] : '4/4';
            $body = isset($data['musictheory_melody']) ? $data['musictheory_melody'] : '';
            if (Melody::parse($timesig, $body) === null) {
                $errors['musictheory_melody'] = get_string('validationerror_melody_invalidsyntax', 'qtype_musictheory');
                return $errors;
            }
            $tokens = explode(',', $body);
        }
        if (!self::tokens_use_allowed($tokens, $allowed)) {
            $errors['musictheory_alloweddurations_group'] = get_string(
                'validationerror_durationsnotallowed',
                'qtype_musictheory'
            );
        }
        return $errors;
    }

    /**
     * Validates random melody dictation form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_melody_random_options($data) {
        $errors = self::validate_allowed_durations_selection($data);
        if (count($errors) > 0) {
            return $errors;
        }
        self::validate_timesig_field($errors, $data, 'musictheory_melodytimesig');
        $timesig = isset($data['musictheory_melodytimesig']) ? $data['musictheory_melodytimesig'] : '4/4';
        if (!self::can_fill_measure($timesig, self::allowed_durations($data))) {
            $errors['musictheory_alloweddurations_group'] = get_string(
                'validationerror_durationscannotfill',
                'qtype_musictheory'
            );
        }
        return $errors;
    }

    /**
     * Validates that at least one allowed note length is selected.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    private static function validate_allowed_durations_selection($data) {
        $raw = $data['musictheory_alloweddurations'] ?? null;
        if (
            is_array($raw) &&
                empty(\qtype_musictheory\local\form_options::normalise_list($raw))
        ) {
            return [
                'musictheory_alloweddurations_group' =>
                        get_string('validation_alloweddurationsrequired', 'qtype_musictheory'),
            ];
        }
        return [];
    }

    /**
     * Returns the allowed durations from the submitted form data.
     *
     * @param array $data
     * @return string[]
     */
    private static function allowed_durations($data) {
        return \qtype_musictheory\local\durations::normalize(
            isset($data['musictheory_alloweddurations']) ? $data['musictheory_alloweddurations'] : []
        );
    }

    /**
     * Whether every duration in the given material tokens is allowed.
     *
     * @param string[] $tokens Rhythm or melody tokens.
     * @param string[] $allowed
     * @return bool
     */
    private static function tokens_use_allowed(array $tokens, array $allowed): bool {
        foreach ($tokens as $token) {
            $duration = trim((string) $token);
            if ($duration === '') {
                continue;
            }
            if ($duration[0] === 'r') {
                $duration = substr($duration, 1);
            }
            $colon = strrpos($duration, ':');
            if ($colon !== false) {
                $duration = substr($duration, $colon + 1);
            }
            if (!in_array($duration, $allowed, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether the allowed durations can fill one measure of the time signature.
     *
     * The random generator fills each measure independently, so checking one
     * measure is sufficient. Lengths are compared in twelfths of a quarter note
     * so that dotted values and tuplets are handled exactly.
     *
     * @param string $timesig
     * @param string[] $allowed
     * @return bool
     */
    private static function can_fill_measure($timesig, array $allowed): bool {
        $target = (int) round(qtype_musictheory_randomiser::target_beats($timesig, 1) * 12);

        $coins = [];
        foreach ($allowed as $token) {
            $beats = Rhythm::token_beats($token);
            if ($beats === null) {
                continue;
            }
            $value = (int) round($beats * 12);
            if ($value > 0) {
                $coins[$value] = true;
            }
        }

        $reachable = array_fill(0, $target + 1, false);
        $reachable[0] = true;
        for ($i = 1; $i <= $target; $i++) {
            foreach ($coins as $coin => $unused) {
                if ($coin <= $i && $reachable[$i - $coin]) {
                    $reachable[$i] = true;
                    break;
                }
            }
        }
        return $reachable[$target];
    }

    /**
     * Validates chord progression dictation form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_chordprogression_options($data) {
        $errors = [];
        self::validate_timesig_field($errors, $data, 'musictheory_chordprogressiontimesig');
        $abc = isset($data['musictheory_chordprogression_abc']) ? trim($data['musictheory_chordprogression_abc']) : '';
        if ($abc !== '') {
            if (Abc::to_progression($abc) === null) {
                $errors['musictheory_chordprogression_abc'] = get_string('validationerror_abc_invalid', 'qtype_musictheory');
            }
            return $errors;
        }
        $timesig = isset($data['musictheory_chordprogressiontimesig']) ? $data['musictheory_chordprogressiontimesig'] : '4/4';
        $body = isset($data['musictheory_chordprogression']) ? $data['musictheory_chordprogression'] : '';
        if (ChordProgression::parse($timesig, $body) === null) {
            $errors['musictheory_chordprogression'] = get_string(
                'validationerror_chordprogression_invalidsyntax',
                'qtype_musictheory'
            );
        }
        return $errors;
    }

    /**
     * Validates polyphonic dictation form options.
     *
     * @param array $data The form data.
     * @return array The validation errors.
     */
    public static function validate_polyphony_options($data) {
        $errors = [];
        self::validate_timesig_field($errors, $data, 'musictheory_polyphonytimesig');
        $timesig = isset($data['musictheory_polyphonytimesig']) ? $data['musictheory_polyphonytimesig'] : '4/4';
        $body = isset($data['musictheory_polyphony']) ? $data['musictheory_polyphony'] : '';
        $polyphony = Polyphony::parse($timesig, $body);
        if ($polyphony === null) {
            $errors['musictheory_polyphony'] = get_string(
                'validationerror_polyphony_invalidsyntax',
                'qtype_musictheory'
            );
        } else if ($polyphony->get_voice_count() > 8) {
            $errors['musictheory_polyphony'] = get_string(
                'validationerror_polyphony_toomanyvoices',
                'qtype_musictheory'
            );
        }
        return $errors;
    }

    /**
     * Validates shared composition options for random generation subtypes.
     *
     * @param array $data
     * @return array
     */
    public static function validate_composition_random_options($data) {
        $errors = [];
        $preset = (string) ($data['musictheory_compositionpreset'] ?? '');
        if (!in_array($preset, ['beginner', 'intermediate', 'advanced', 'custom'], true)) {
            $errors['musictheory_compositionpreset'] = get_string(
                'validationerror_compositionpreset',
                'qtype_musictheory'
            );
        }
        $keymode = (string) ($data['musictheory_compositionkeymode'] ?? '');
        if ($keymode !== '' && !preg_match('/^[A-G](n|#|b)?[Mm]$/', $keymode)) {
            $errors['musictheory_compositionkeymode'] = get_string(
                'validationerror_compositionkeymode',
                'qtype_musictheory'
            );
        }
        $voices = (int) ($data['musictheory_compositionvoices'] ?? 0);
        if ($voices !== 0 && ($voices < 2 || $voices > 4)) {
            $errors['musictheory_compositionvoices'] = get_string(
                'validationerror_compositionvoices',
                'qtype_musictheory'
            );
        }
        $subtype = (string) ($data['musictheory_musicqtype'] ?? '');
        $measuresfield = null;
        if ($subtype === 'chordprogression-write-random') {
            $measuresfield = 'musictheory_chordprogressionmeasures';
            self::validate_timesig_field($errors, $data, 'musictheory_chordprogressiontimesig');
        } else if ($subtype === 'polyphony-write-random') {
            $measuresfield = 'musictheory_polyphonymeasures';
            self::validate_timesig_field($errors, $data, 'musictheory_polyphonytimesig');
        }
        if ($measuresfield !== null) {
            $measures = (int) ($data[$measuresfield] ?? 0);
            if ($measures < 1 || $measures > 8) {
                $errors[$measuresfield] = get_string(
                    'validationerror_compositionmeasures',
                    'qtype_musictheory'
                );
            }
        }
        return $errors;
    }
}
