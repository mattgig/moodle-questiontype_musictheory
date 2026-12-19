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
 * Question type implementation for music theory questions.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/question.php');

/**
 * The musictheory question type.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory extends question_type {
    /**
     * Handles the extra question fields operation.
     */
    public function extra_question_fields() {
        return [
            'qtype_musictheory',
            'musictheory_musicqtype',
            'musictheory_gradingstrategy',
            'musictheory_optionsxml',
            'musictheory_randomoptionsxml',
            'musictheory_reference',
            'musictheory_replaylimit',
            'musictheory_tempo',
            'musictheory_instrument',
            'musictheory_playanswer',
            'musictheory_studentinstrument',
            'musictheory_metronome',
            'musictheory_countin',
            'musictheory_useembeddedaudio',
            'musictheory_intervalplayback',
            'musictheory_showfirstnote',
            'musictheory_alloweddurations',
            'musictheory_notenaming',
            'musictheory_keyboardinput',
            'shownumcorrect',
        ];
    }

    /**
     * Loads the question options, filling in sensible defaults when the option
     * row or newer columns are missing (old imports, pre-upgrade sites).
     *
     * @param object $question The question data loaded from the database.
     * @return bool
     */
    public function get_question_options($question) {
        global $DB;

        $hasoptions = isset($question->id) &&
                $DB->record_exists('qtype_musictheory', ['questionid' => $question->id]);
        if ($hasoptions) {
            $result = parent::get_question_options($question);
        } else {
            // The option row is missing (old import, recreated table, etc.). Build
            // an empty options object and load hints ourselves so we avoid core's
            // "Failed to load question options" debug output and can fill
            // coherent defaults below.
            $question->options = new \stdClass();
            $question->options->answers = [];
            $question->hints = isset($question->id)
                    ? $DB->get_records('question_hints', ['questionid' => $question->id], 'id ASC')
                    : [];
            $result = true;
        }

        if (!isset($question->options) || !is_object($question->options)) {
            $question->options = new \stdClass();
        }

        // Ensure every extra field exists: core's initialise_question_instance()
        // copies them unconditionally.
        $defaults = new \stdClass();
        $this->set_default_options($defaults);
        foreach (get_object_vars($defaults) as $name => $value) {
            if ($name === 'musictheory_musicqtype' || $name === 'musictheory_gradingstrategy') {
                continue;
            }
            if (!isset($question->options->$name)) {
                $question->options->$name = $value;
            }
        }
        if (!isset($question->options->musictheory_optionsxml)) {
            $question->options->musictheory_optionsxml = '';
        }
        if (!isset($question->options->musictheory_randomoptionsxml)) {
            $question->options->musictheory_randomoptionsxml = '';
        }

        $subtype = isset($question->options->musictheory_musicqtype) ?
                trim((string) $question->options->musictheory_musicqtype) : '';
        if (!\qtype_musictheory\local\subtype_registry::exists($subtype)) {
            $inferred = $this->infer_subtype_from_options($question->options);
            $subtype = $inferred !== null ? $inferred : 'note-write';
        }
        $question->options->musictheory_musicqtype = $subtype;

        // Ensure every extra field exists on the options object so the base
        // initialise_question_instance() does not emit undefined-property warnings.
        if (!isset($question->options->musictheory_gradingstrategy)) {
            $question->options->musictheory_gradingstrategy = '';
        }
        if (!isset($question->options->answers)) {
            $question->options->answers = [];
        }

        return $result;
    }

    /**
     * Fills missing question option fields with sensible defaults.
     *
     * @param object $question
     * @return void
     */
    private function apply_default_options($question) {
        $defaults = new \stdClass();
        $this->set_default_options($defaults);
        foreach (get_object_vars($defaults) as $name => $value) {
            if ($name === 'musictheory_musicqtype' || $name === 'musictheory_gradingstrategy') {
                continue;
            }
            if (!isset($question->$name)) {
                $question->$name = $value;
            }
        }
        $listfields = [
            'musictheory_clef_random',
            'musictheory_mode_random',
            'musictheory_direction_random',
            'musictheory_quality_random',
            'musictheory_size_random',
            'musictheory_scaletype_random',
            'musictheory_chordquality_random',
            'musictheory_harmonicfunctiontype_random',
            'musictheory_hfidentifyresponsetypes',
            'musictheory_possiblescalesinresponse',
        ];
        foreach ($listfields as $field) {
            if (!isset($question->$field)) {
                $question->$field = [];
            }
        }
        if (!isset($question->musictheory_optionsxml)) {
            $question->musictheory_optionsxml = '';
        }
        if (!isset($question->musictheory_randomoptionsxml)) {
            $question->musictheory_randomoptionsxml = '';
        }
    }

    /**
     * Handles the make question instance operation.
     *
     * @param mixed $questiondata The parameter value.
     */
    protected function make_question_instance($questiondata) {
        question_bank::load_question_definition_classes($this->name());

        if (!isset($questiondata->options) || !is_object($questiondata->options)) {
            $questiondata->options = new \stdClass();
        }
        $options = $questiondata->options;

        $subtype = isset($options->musictheory_musicqtype) ?
                trim((string) $options->musictheory_musicqtype) : '';
        if (!\qtype_musictheory\local\subtype_registry::exists($subtype)) {
            $inferred = $this->infer_subtype_from_options($options);
            if ($inferred !== null) {
                $subtype = $inferred;
                debugging('qtype_musictheory: inferred subtype "' . $subtype . '" for question ' .
                        (isset($questiondata->id) ? $questiondata->id : '?'), DEBUG_DEVELOPER);
            }
        }
        if (!\qtype_musictheory\local\subtype_registry::exists($subtype)) {
            // Never fatal: an old/imported question may have lost its option row.
            // Fall back to a coherent default so the question bank and quiz pages
            // remain usable (the question can then be repaired or deleted).
            $subtype = 'note-write';
            debugging('qtype_musictheory: question ' . (isset($questiondata->id) ? $questiondata->id : '?') .
                    ' has no valid subtype; using default options.', DEBUG_DEVELOPER);
        }
        // Fill any missing option fields (for example rows created before the
        // newer playback columns existed, or an empty options object) so the
        // base initialise_question_instance() does not read undefined fields.
        $defaults = new \stdClass();
        $this->set_default_options($defaults);
        foreach (get_object_vars($defaults) as $name => $value) {
            if ($name === 'musictheory_musicqtype' || $name === 'musictheory_gradingstrategy') {
                continue;
            }
            if (!isset($options->$name)) {
                $options->$name = $value;
            }
        }
        $options->musictheory_musicqtype = $subtype;

        $class = \qtype_musictheory\local\subtype_registry::get_question_class($subtype);

        $dummy = new $class(new qtype_musictheory_strategy_all_or_nothing());
        $strategies = $dummy->get_supported_grading_strategies();
        $gradingstrategyname = isset($options->musictheory_gradingstrategy) ?
                trim((string) $options->musictheory_gradingstrategy) : '';
        if (!in_array($gradingstrategyname, $strategies, true)) {
            $gradingstrategyname = isset($strategies[0]) ? $strategies[0]
                    : 'qtype_musictheory_strategy_all_or_nothing';
        }
        $gradingstrategy = new $gradingstrategyname();
        return new $class($gradingstrategy);
    }

    /**
     * Infers a subtype id from a stored options/random-options XML blob.
     *
     * The root child element of those blobs is the subtype id (e.g.
     * <options><note-write>...</note-write></options>).
     *
     * @param object $options The options object (may hold the XML fields).
     * @return string|null
     */
    private function infer_subtype_from_options($options): ?string {
        foreach (['musictheory_randomoptionsxml', 'musictheory_optionsxml'] as $field) {
            if (!empty($options->$field)) {
                $name = $this->xml_first_child_name((string) $options->$field);
                if ($name !== null && \qtype_musictheory\local\subtype_registry::exists($name)) {
                    return $name;
                }
            }
        }
        return null;
    }

    /**
     * Returns the name of the first child element of an XML string.
     *
     * @param string $xml
     * @return string|null
     */
    private function xml_first_child_name(string $xml): ?string {
        if (trim($xml) === '') {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($doc === false) {
            return null;
        }
        $children = $doc->children();
        return isset($children[0]) ? $children[0]->getName() : null;
    }

    /**
     * Sets the default options.
     *
     * @param mixed $question The parameter value.
     */
    public function set_default_options($question) {
        $question->musictheory_musicqtype = 'note-write';
        $question->musictheory_gradingstrategy = 'qtype_musictheory_strategy_note_allornothing';
        $question->musictheory_clef = 'treble';
        $question->musictheory_keymode = 'GnM';
        $question->musictheory_displaykeysignature = '0';
        $question->musictheory_considerregister = '0';
        $question->musictheory_includealterations = '0';
        $question->musictheory_direction = 'above';
        $question->musictheory_givennoteletter = 'C';
        $question->musictheory_givennoteaccidental = 'n';
        $question->musictheory_givennoteregister = '4';
        $question->musictheory_staticnoteletter = 'C';
        $question->musictheory_staticnoteaccidental = 'n';
        $question->musictheory_staticnoteregister = '4';
        $question->musictheory_keyboardmode = 'single';
        $question->musictheory_keyboardnotes = '';
        $question->musictheory_keyboardinput = 0;
        $question->musictheory_quality = 'P';
        $question->musictheory_size = '5';
        $question->musictheory_scaletype = 'major';
        $question->musictheory_chordquality = 'major';
        $question->musictheory_hfprimary = 'I';
        $question->musictheory_hfinvext = '';
        $question->musictheory_hfsecondary = '';
        $question->musictheory_reference = '';
        $question->musictheory_replaylimit = 0;
        $question->musictheory_tempo = 90;
        $question->musictheory_instrument = 'piano';
        $question->musictheory_playanswer = 1;
        $question->musictheory_studentinstrument = 0;
        $question->musictheory_metronome = 0;
        $question->musictheory_countin = 0;
        $question->musictheory_useembeddedaudio = 0;
        $question->musictheory_intervalplayback = 'melodic';
        $question->musictheory_showfirstnote = 0;
        $question->musictheory_alloweddurations = '';
        $question->musictheory_notenaming = '';
        $question->musictheory_compositionpreset = 'intermediate';
        $question->musictheory_compositionkeymode = 'CnM';
        $question->musictheory_compositionrests = '';
        $question->musictheory_compositiondensity = '';
        $question->musictheory_compositioncontour = '';
        $question->musictheory_compositionvoices = 2;
        $question->musictheory_compositioncadence = 'tonic';
        $question->musictheory_compositioninversions = '';
        $question->musictheory_compositionsevenths = '';
        $question->musictheory_avoiddoubleaccidentals = 1;
        $question->musictheory_avoidconfusingkeys = 1;
        $question->musictheory_randomexamples = '';
        $question->shownumcorrect = 0;
        $question->musictheory_rhythm = 'q,q,q,q';
        $question->musictheory_rhythmtimesig = '4/4';
        $question->musictheory_rhythmmeasures = 1;
        $question->musictheory_melody = 'C4:q,D4:q,E4:q,F4:q';
        $question->musictheory_melodytimesig = '4/4';
        $question->musictheory_melodymeasures = 1;
        $question->musictheory_polyphony = "Cn4:q,Dn4:q,En4:q,Fn4:q\nCn4:h,En4:h";
        $question->musictheory_polyphonytimesig = '4/4';
        $question->musictheory_polyphonymeasures = 1;
        $question->musictheory_chordprogression = 'C4+E4+G4:q,F4+A4+C5:q,G4+B4+D5:q,C4+E4+G4:q';
        $question->musictheory_chordprogressiontimesig = '4/4';
        $question->musictheory_chordprogressionmeasures = 1;
        $question->musictheory_scoreabc = '';
        $question->musictheory_scoretasks = [];
        $question->musictheory_scorematch = [];
        $question->musictheory_scorematchabc = '';
        $question->musictheory_scorematchdata = '';
        $question->musictheory_scorematchmode = 'single-score';
    }

    /**
     * Handles the initialise question instance operation.
     *
     * @param question_definition $question The parameter value.
     * @param mixed $questiondata The parameter value.
     */
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $this->initialise_options_from_xml($question);
        $this->initialise_random_options_from_xml($question);

        // Fill any subtype-specific field that is still unset after parsing the
        // options XML. This covers questions whose option row (or XML) is
        // missing, and older XML lacking newer fields, so rendering and text
        // generation never read null values. Non-null values are never changed.
        $defaults = new \stdClass();
        $this->set_default_options($defaults);
        foreach (get_object_vars($defaults) as $name => $value) {
            if (property_exists($question, $name) && !isset($question->$name)) {
                $question->$name = $value;
            }
        }

        /* The generated question text for random sybtypes is set in
           [random_question_class]->start_attempt(). */
        $subtype = isset($question->musictheory_musicqtype) ? (string) $question->musictheory_musicqtype : '';
        if (strpos($subtype, 'random') === false) {
            if (empty($question->questiontext)) {
                $question->questiontext = '<p>' . $question->get_question_text() . '</p>';
            }
        }
    }

    /**
     * Parses additional music subtype options stored in the
     * question's musictheory_optionsxml database field, and sets them as options
     * to the question. Given that the options for various subtypes are variable,
     * storing the additional options as XML in the database allows a greater
     * amount of option flexibility. Also, changes of options in future versions
     * will not necessitate altering the structure of the options database table.
     *
     * @param question_definition $question The question definition whose options
     * are to be set.
     * @return question_definition The question definition passed as argument to the
     * method, after the additional options have been added.
     */
    public function initialise_options_from_xml($question) {
        $xml = trim((string) ($question->musictheory_optionsxml ?? ''));
        if ($xml === '') {
            return $question;
        }

        $options = $this->parse_options_xml($xml);
        if ($options === null) {
            return $question;
        }

        $typename = $options->getName();
        if (
            (!isset($question->musictheory_musicqtype) || $question->musictheory_musicqtype === '')
                && \qtype_musictheory\local\subtype_registry::exists($typename)
        ) {
            $question->musictheory_musicqtype = $typename;
        }

        switch ($options->getName()) {
            case 'note-write':
            case 'note-identify':
                $considerreg = (((string) $options->considerregister) == 'true') ? 1 : 0;
                $question->musictheory_considerregister = $considerreg;
                $includealterations = (((string) $options->includealterations) == 'true') ? 1 : 0;
                $question->musictheory_includealterations = $includealterations;
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_givennoteletter = (string) $options->note[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->note[0]->accidental;
                $question->musictheory_givennoteregister = (string) $options->note[0]->register;
                break;
            case 'keyboard-input':
                $includestaticnote = (((string) $options->includestaticnote) == 'true') ? 1 : 0;
                $question->musictheory_includestaticnote = $includestaticnote;
                if ($includestaticnote) {
                    $question->musictheory_staticnoteletter = (string) $options->staticnote[0]->letter;
                    $question->musictheory_staticnoteaccidental = (string) $options->staticnote[0]->accidental;
                    $question->musictheory_staticnoteregister = (string) $options->staticnote[0]->register;
                }
                $considerreg = (((string) $options->considerregister) == 'true') ? 1 : 0;
                $question->musictheory_considerregister = $considerreg;
                $question->musictheory_givennoteletter = (string) $options->note[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->note[0]->accidental;
                $question->musictheory_givennoteregister = (string) $options->note[0]->register;
                $question->musictheory_keyboardmode = isset($options->keyboardmode) ?
                        (string) $options->keyboardmode : 'single';
                if (!in_array($question->musictheory_keyboardmode, ['single', 'chord', 'sequence'], true)) {
                    $question->musictheory_keyboardmode = 'single';
                }
                $question->musictheory_keyboardnotes = isset($options->keyboardnotes) ?
                        (string) $options->keyboardnotes : '';
                break;
            case 'keysignature-write':
            case 'keysignature-identify':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_keymode = (string) $options->key;
                break;
            case 'interval-write':
            case 'interval-identify':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_givennoteletter = (string) $options->givennote[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->givennote[0]->accidental;
                $question->musictheory_givennoteregister = (string) $options->givennote[0]->register;
                $question->musictheory_direction = (string) $options->direction;
                $question->musictheory_quality = (string) $options->quality;
                $question->musictheory_size = (string) $options->size;
                break;
            case 'scale-identify':
                $question->musictheory_possiblescalesinresponse = [];
                $possiblescales = 'possiblescalesinresponse';
                foreach ($options->$possiblescales->children() as $scaletype) {
                    array_push($question->musictheory_possiblescalesinresponse, (string) $scaletype);
                }
                $question->musictheory_possiblescalesinresponse =
                        \qtype_musictheory\local\form_options::normalise_scale_responses(
                            $question->musictheory_possiblescalesinresponse
                        );
                // Fall through.
            case 'scale-write':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_givennoteletter = (string) $options->tonic[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->tonic[0]->accidental;
                $question->musictheory_givennoteregister = (string) $options->tonic[0]->register;
                $displayks = (((string) $options->displaykeysignature) == 'true') ? 1 : 0;
                $question->musictheory_displaykeysignature = $displayks;
                $question->musictheory_scaletype = (string) $options->scaletype;
                break;
            case 'chordquality-write':
            case 'chordquality-identify':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_givennoteletter = (string) $options->chordroot[0]->letter;
                $question->musictheory_givennoteaccidental = (string) $options->chordroot[0]->accidental;
                $question->musictheory_chordquality = (string) $options->chordquality;
                break;
            case 'harmonicfunction-identify':
                $question->musictheory_hfidentifyresponsetypes = [];
                $hfresponsetypes = 'harmonicfunction-responsetypes';
                foreach ($options->$hfresponsetypes->children() as $hf) {
                    array_push($question->musictheory_hfidentifyresponsetypes, (string) $hf);
                }
                // Fall through.
            case 'harmonicfunction-write':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_keymode = (string) $options->key;
                $displayks = (((string) $options->displaykeysignature) == 'true') ? 1 : 0;
                $question->musictheory_displaykeysignature = $displayks;
                $question->musictheory_hfprimary = (string) $options->harmonicfunction[0]->hfprimary;
                $question->musictheory_hfinvext = (string) $options->harmonicfunction[0]->hfinvext;
                $question->musictheory_hfsecondary = (string) $options->harmonicfunction[0]->hfsecondary;
                break;
            case 'rhythm-write':
                $question->musictheory_rhythmtimesig = (string) $options->timesig;
                $question->musictheory_rhythmmeasures = (int) $options->measures;
                $question->musictheory_rhythm = (string) $options->rhythm;
                break;
            case 'melody-write':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_melodytimesig = (string) $options->timesig;
                $question->musictheory_melodymeasures = (int) $options->measures;
                $question->musictheory_melody = (string) $options->melody;
                break;
            case 'polyphony-write':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_polyphonytimesig = (string) $options->timesig;
                $question->musictheory_polyphonymeasures = (int) $options->measures;
                $question->musictheory_polyphony = (string) $options->polyphony;
                break;
            case 'chordprogression-write':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_chordprogressiontimesig = (string) $options->timesig;
                $question->musictheory_chordprogressionmeasures = (int) $options->measures;
                $question->musictheory_chordprogression = (string) $options->chordprogression;
                break;
            case 'score-analysis':
                $question->musictheory_scoreabc = (string) $options->abc;
                $decodedtasks = json_decode((string) $options->tasks, true);
                $question->musictheory_scoretasks = is_array($decodedtasks) ? $decodedtasks : [];
                break;
            case 'score-match':
                $decodedmatch = json_decode((string) $options->scorematch, true);
                $question->musictheory_scorematch = is_array($decodedmatch) ? $decodedmatch : [];
                break;
        }

        return $question;
    }

    /**
     * Parses additional random music subtype options stored in the
     * question's musictheory_randomoptionsxml database field, and sets them
     * as options to the question.
     *
     * @param question_definition $question The question definition whose options
     * are to be set.
     * @return question_definition The question definition passed as argument to the
     * method, after the additional options have been added.
     */
    public function initialise_random_options_from_xml($question) {
        $xml = trim((string) ($question->musictheory_randomoptionsxml ?? ''));
        if ($xml === '') {
            return $question;
        }

        $options = $this->parse_options_xml($xml);
        if ($options === null) {
            return $question;
        }

        $typename = $options->getName();
        if (
            (!isset($question->musictheory_musicqtype) || $question->musictheory_musicqtype === '')
                && \qtype_musictheory\local\subtype_registry::exists($typename)
        ) {
            $question->musictheory_musicqtype = $typename;
        }

        switch ($options->getName()) {
            case 'keyboard-input-random':
                $question->musictheory_considerregister =
                        (((string) $options->considerregister) == 'true') ? 1 : 0;
                $question->musictheory_includealterations =
                        (((string) $options->includealterations) == 'true') ? 1 : 0;
                break;
            // Fall through.
            case 'note-write-random':
            case 'note-identify-random':
                $question->musictheory_clef_random = [];
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $considerreg = (((string) $options->considerregister) == 'true') ? 1 : 0;
                $question->musictheory_considerregister = $considerreg;
                $includealterations = (((string) $options->includealterations) == 'true') ? 1 : 0;
                $question->musictheory_includealterations = $includealterations;
                break;
            case 'keysignature-write-random':
            case 'keysignature-identify-random':
                $question->musictheory_clef_random = [];
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_mode_random = [];
                $moderandom = 'mode-random';
                foreach ($options->$moderandom->children() as $mode) {
                    array_push($question->musictheory_mode_random, (string) $mode);
                }
                break;
            case 'interval-write-random':
                $question->musictheory_direction_random = [];
                $directionrandom = 'direction-random';
                foreach ($options->$directionrandom->children() as $direction) {
                    array_push($question->musictheory_direction_random, (string) $direction);
                }
                // Fall through.
            case 'interval-identify-random':
                $question->musictheory_clef_random = [];
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_quality_random = [];
                $qualityrandom = 'quality-random';
                foreach ($options->$qualityrandom->children() as $quality) {
                    array_push($question->musictheory_quality_random, (string) $quality);
                }
                $question->musictheory_size_random = [];
                $sizerandom = 'size-random';
                foreach ($options->$sizerandom->children() as $size) {
                    array_push($question->musictheory_size_random, (string) $size);
                }
                break;
            case 'scale-identify-random':
                $question->musictheory_possiblescalesinresponse = [];
                $possiblescales = 'possiblescalesinresponse';
                foreach ($options->$possiblescales->children() as $scaletype) {
                    array_push($question->musictheory_possiblescalesinresponse, (string) $scaletype);
                }
                $question->musictheory_possiblescalesinresponse =
                        \qtype_musictheory\local\form_options::normalise_scale_responses(
                            $question->musictheory_possiblescalesinresponse
                        );
                // Fall through.
            case 'scale-write-random':
                $displayks = (((string) $options->displaykeysignature) == 'true') ? 1 : 0;
                $question->musictheory_displaykeysignature = $displayks;
                $question->musictheory_clef_random = [];
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_scaletype_random = [];
                $scaletyperandom = 'scaletype-random';
                foreach ($options->$scaletyperandom->children() as $scaletype) {
                    array_push($question->musictheory_scaletype_random, (string) $scaletype);
                }
                break;
            case 'chordquality-write-random':
            case 'chordquality-identify-random':
                $question->musictheory_clef_random = [];
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_chordquality_random = [];
                $chordqualityrandom = 'chordquality-random';
                foreach ($options->$chordqualityrandom->children() as $chordquality) {
                    array_push($question->musictheory_chordquality_random, (string) $chordquality);
                }
                break;
            case 'harmonicfunction-write-random':
            case 'harmonicfunction-identify-random':
                $question->musictheory_clef_random = [];
                $clefrandom = 'clef-random';
                foreach ($options->$clefrandom->children() as $clef) {
                    array_push($question->musictheory_clef_random, (string) $clef);
                }
                $question->musictheory_mode_random = [];
                $moderandom = 'mode-random';
                foreach ($options->$moderandom->children() as $mode) {
                    array_push($question->musictheory_mode_random, (string) $mode);
                }
                $displayks = (((string) $options->displaykeysignature) == 'true') ? 1 : 0;
                $question->musictheory_displaykeysignature = $displayks;
                $question->musictheory_harmonicfunctiontype_random = [];
                $harmonicfunctionrandom = 'harmonicfunction-random';
                foreach ($options->$harmonicfunctionrandom->children() as $hf) {
                    array_push($question->musictheory_harmonicfunctiontype_random, (string) $hf);
                }
                break;
            case 'rhythm-write-random':
                $question->musictheory_rhythmtimesig = (string) $options->timesig;
                $question->musictheory_rhythmmeasures = (int) $options->measures;
                $this->initialise_composition_fields($question, $options);
                break;
            case 'melody-write-random':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_melodytimesig = (string) $options->timesig;
                $question->musictheory_melodymeasures = (int) $options->measures;
                $this->initialise_composition_fields($question, $options);
                break;
            case 'chordprogression-write-random':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_chordprogressiontimesig = (string) $options->timesig;
                $question->musictheory_chordprogressionmeasures = (int) $options->measures;
                $this->initialise_composition_fields($question, $options);
                break;
            case 'polyphony-write-random':
                $question->musictheory_clef = (string) $options->clef;
                $question->musictheory_polyphonytimesig = (string) $options->timesig;
                $question->musictheory_polyphonymeasures = (int) $options->measures;
                $this->initialise_composition_fields($question, $options);
                break;
        }

        $question->musictheory_randomexamples = '';
        if (isset($options->examples)) {
            $examples = [];
            foreach ($options->examples->children() as $example) {
                $exampletext = trim((string) $example);
                if ($exampletext !== '') {
                    $examples[] = $exampletext;
                }
            }
            $question->musictheory_randomexamples = implode("\n", $examples);
        }

        $this->initialise_random_simplification_options($question, $options);
        return $question;
    }

    /**
     * Copies random simplification flags from random options XML.
     *
     * Missing flags default to enabled for backward compatibility.
     *
     * @param question_definition $question
     * @param SimpleXMLElement $options
     */
    private function initialise_random_simplification_options($question, $options) {
        $question->musictheory_avoiddoubleaccidentals =
                (!isset($options->avoiddoubleaccidentals) ||
                (string) $options->avoiddoubleaccidentals !== 'false') ? 1 : 0;
        $question->musictheory_avoidconfusingkeys =
                (!isset($options->avoidconfusingkeys) ||
                (string) $options->avoidconfusingkeys !== 'false') ? 1 : 0;
    }

    /**
     * Copies shared composition generation fields from random options XML.
     *
     * @param question_definition $question
     * @param SimpleXMLElement $options
     */
    private function initialise_composition_fields($question, $options) {
        $fields = [
            'compositionpreset' => 'musictheory_compositionpreset',
            'compositionkeymode' => 'musictheory_compositionkeymode',
            'compositionrests' => 'musictheory_compositionrests',
            'compositiondensity' => 'musictheory_compositiondensity',
            'compositioncontour' => 'musictheory_compositioncontour',
            'compositionvoices' => 'musictheory_compositionvoices',
            'compositioncadence' => 'musictheory_compositioncadence',
            'compositioninversions' => 'musictheory_compositioninversions',
            'compositionsevenths' => 'musictheory_compositionsevenths',
        ];
        foreach ($fields as $xmlname => $property) {
            if (isset($options->$xmlname)) {
                $question->$property = (string) $options->$xmlname;
            }
        }
    }

    /**
     * Parses an options XML string and returns the first child element holding
     * the subtype options.
     *
     * @param string $xml The options XML.
     * @return SimpleXMLElement|null The options element, or null if invalid.
     */
    private function parse_options_xml($xml) {
        $saveerrors = libxml_use_internal_errors(true);
        try {
            $optionsxml = new SimpleXMLElement($xml);
        } catch (\Throwable $e) {
            libxml_clear_errors();
            libxml_use_internal_errors($saveerrors);
            return null;
        }
        libxml_clear_errors();
        libxml_use_internal_errors($saveerrors);

        $children = $optionsxml->children();
        if (!isset($children[0])) {
            return null;
        }
        return $children[0];
    }

    /**
     * Saves the question options.
     *
     * @param mixed $question The parameter value.
     */
    public function save_question_options($question) {
        global $DB;

        // Make sure we always store a valid subtype. Older imports may not have
        // carried musictheory_musicqtype, in which case it can be recovered from
        // the options XML. If it cannot be recovered, refuse to save rather than
        // writing a question row with no usable option data.
        $subtype = isset($question->musictheory_musicqtype) ?
                trim((string) $question->musictheory_musicqtype) : '';
        if (!\qtype_musictheory\local\subtype_registry::exists($subtype)) {
            foreach (['musictheory_randomoptionsxml', 'musictheory_optionsxml'] as $field) {
                if (!empty($question->$field)) {
                    $name = $this->xml_first_child_name((string) $question->$field);
                    if ($name !== null && \qtype_musictheory\local\subtype_registry::exists($name)) {
                        $subtype = $name;
                        break;
                    }
                }
            }
        }
        if (!\qtype_musictheory\local\subtype_registry::exists($subtype)) {
            $result = new \stdClass();
            $result->error = get_string('validationerror_missing_subtype', 'qtype_musictheory');
            return $result;
        }
        $question->musictheory_musicqtype = $subtype;
        $this->apply_default_options($question);

        // The importer temporarily places the question name in questiontext so
        // the import progress report is not blank. Restore the empty value now
        // that the report has been displayed.
        if (!empty($question->musictheory_importemptyquestiontext)) {
            $question->questiontext = '';
            if (!empty($question->id)) {
                $DB->set_field('question', 'questiontext', '', ['id' => $question->id]);
            }
            unset($question->musictheory_importemptyquestiontext);
        }

        // Checkbox groups submit associative arrays with empty entries. Convert
        // every multi-value option field back to the plain list expected by the
        // XML serialisers.
        foreach (
            [
            'musictheory_clef_random',
            'musictheory_mode_random',
            'musictheory_direction_random',
            'musictheory_quality_random',
            'musictheory_size_random',
            'musictheory_scaletype_random',
            'musictheory_chordquality_random',
            'musictheory_harmonicfunctiontype_random',
            'musictheory_hfidentifyresponsetypes',
            'musictheory_possiblescalesinresponse',
            ] as $field
        ) {
            if (isset($question->$field)) {
                $question->$field = \qtype_musictheory\local\form_options::normalise_list($question->$field);
            }
        }

        $extraquestionfields = $this->extra_question_fields();

        if (is_array($extraquestionfields)) {
            $questionextensiontable = array_shift($extraquestionfields);

            $function = 'update_record';
            $questionidcolname = $this->questionid_column_name();
            $options = $DB->get_record($questionextensiontable, [$questionidcolname => $question->id]);
            if (!$options) {
                $function = 'insert_record';
                $options = new stdClass();
                $options->$questionidcolname = $question->id;
            }

            $options->musictheory_musicqtype = $subtype;
            $xmltype = \qtype_musictheory\local\subtype_registry::get_xml_type($subtype);

            if ($xmltype === 'rhythm-write' && !empty($question->musictheory_rhythm_abc)) {
                $converted = Abc::to_rhythm($question->musictheory_rhythm_abc);
                if ($converted !== null) {
                    $question->musictheory_rhythm = $converted;
                }
            }
            if ($xmltype === 'melody-write' && !empty($question->musictheory_melody_abc)) {
                $converted = Abc::to_melody($question->musictheory_melody_abc);
                if ($converted !== null) {
                    $question->musictheory_melody = $converted;
                }
            }
            if ($xmltype === 'chordprogression-write' && !empty($question->musictheory_chordprogression_abc)) {
                $converted = Abc::to_progression($question->musictheory_chordprogression_abc);
                if ($converted !== null) {
                    $question->musictheory_chordprogression = $converted;
                }
            }
            // The random variants do not have a fixed material field in the form;
            // provide a safe placeholder (the material is generated per attempt).
            if ($xmltype === 'rhythm-write' && !isset($question->musictheory_rhythm)) {
                $question->musictheory_rhythm = '';
            }
            if ($xmltype === 'melody-write' && !isset($question->musictheory_melody)) {
                $question->musictheory_melody = '';
            }
            if ($xmltype === 'chordprogression-write' && !isset($question->musictheory_chordprogression)) {
                $question->musictheory_chordprogression = '';
            }
            if ($xmltype === 'polyphony-write' && !isset($question->musictheory_polyphony)) {
                $question->musictheory_polyphony = '';
            }

            if (strpos($subtype, 'random') !== false) {
                $options->musictheory_randomoptionsxml = $this->get_randomoptions_xml($question, $subtype);
                $options->musictheory_optionsxml = null;
            } else {
                $options->musictheory_optionsxml = $this->get_options_xml($question, $xmltype);
                $options->musictheory_randomoptionsxml = null;
            }
            $class = \qtype_musictheory\local\subtype_registry::get_question_class($subtype);
            $dummy = new $class(new qtype_musictheory_strategy_all_or_nothing());
            $supported = $dummy->get_supported_grading_strategies();
            $strategy = isset($question->musictheory_gradingstrategy) ?
                    trim((string) $question->musictheory_gradingstrategy) : '';
            if (!class_exists($strategy) || !in_array($strategy, $supported, true)) {
                $strategy = isset($supported[0]) ? $supported[0] : 'qtype_musictheory_strategy_all_or_nothing';
            }
            $options->musictheory_gradingstrategy = $strategy;
            $options->musictheory_reference = isset($question->musictheory_reference) ?
                    $question->musictheory_reference : '';
            $options->musictheory_replaylimit = isset($question->musictheory_replaylimit) ?
                    (int) $question->musictheory_replaylimit : 0;
            $options->musictheory_tempo = isset($question->musictheory_tempo) ?
                    (int) $question->musictheory_tempo : 90;
            $options->musictheory_instrument = isset($question->musictheory_instrument) ?
                    $question->musictheory_instrument : 'piano';
            $options->musictheory_playanswer = isset($question->musictheory_playanswer) ?
                    (int) $question->musictheory_playanswer : 1;
            $options->musictheory_studentinstrument = isset($question->musictheory_studentinstrument) ?
                    (int) $question->musictheory_studentinstrument : 0;
            $options->musictheory_metronome = isset($question->musictheory_metronome) ?
                    (int) $question->musictheory_metronome : 0;
            $options->musictheory_countin = isset($question->musictheory_countin) ?
                    (int) $question->musictheory_countin : 0;
            $options->musictheory_useembeddedaudio = isset($question->musictheory_useembeddedaudio) ?
                    (int) $question->musictheory_useembeddedaudio : 0;
            $intervalplayback = isset($question->musictheory_intervalplayback) ?
                    (string) $question->musictheory_intervalplayback : 'melodic';
            $options->musictheory_intervalplayback =
                    in_array($intervalplayback, ['melodic', 'harmonic'], true) ? $intervalplayback : 'melodic';
            $options->musictheory_showfirstnote = isset($question->musictheory_showfirstnote) ?
                    (int) $question->musictheory_showfirstnote : 0;
            $options->musictheory_alloweddurations = \qtype_musictheory\local\durations::to_storage(
                isset($question->musictheory_alloweddurations) ? $question->musictheory_alloweddurations : ''
            );
            $notenaming = isset($question->musictheory_notenaming) ?
                    trim((string) $question->musictheory_notenaming) : '';
            $options->musictheory_notenaming =
                    \qtype_musictheory\local\note_names::is_valid_system($notenaming) ? $notenaming : '';
            $options->musictheory_keyboardinput = isset($question->musictheory_keyboardinput) ?
                    (int) $question->musictheory_keyboardinput : 0;
            $options->shownumcorrect = isset($question->shownumcorrect) ? (int) $question->shownumcorrect : 0;
            $DB->{$function}($questionextensiontable, $options);
        }

        $this->save_hints($question, true);
    }

    /**
     * Escapes a value for inclusion as XML element text.
     *
     * @param mixed $value The value to escape.
     * @return string The escaped value.
     */
    private function xml_escape($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /**
     * Creates the XML string needed to store the question options
     * in the database's musictheory_optionsxml field.
     *
     * @param question_definition $question The question whose options
     * are to be stored.
     * @param string $musicqtype The music theory question subtype.
     * @return string The question options as XML.
     */
    public function get_options_xml($question, $musicqtype) {
        $e = function ($value) {
            return $this->xml_escape($value);
        };
        $outxml = '<?xml version="1.0" encoding="UTF-8"?>';

        $outxml .= '<options>';
        $outxml .= '<' . $musicqtype . '>';

        switch ($musicqtype) {
            // Fall through.
            case 'note-write':
                $considerreg = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerreg . '</considerregister>';
                $includealterations = ($question->musictheory_includealterations == 1) ? 'true' : 'false';
                $outxml .= '<includealterations>' . $includealterations . '</includealterations>';
                $outxml .= '<note>';
                $outxml .= '<letter>' . $e($question->musictheory_givennoteletter) . '</letter>';
                $outxml .= '<accidental>' . $e($question->musictheory_givennoteaccidental) . '</accidental>';
                $outxml .= '<register>' . $e($question->musictheory_givennoteregister) . '</register>';
                $outxml .= '</note>';
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                break;
            case 'note-identify':
                $considerreg = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerreg . '</considerregister>';
                $includealterations = ($question->musictheory_includealterations == 1) ? 'true' : 'false';
                $outxml .= '<includealterations>' . $includealterations . '</includealterations>';
                $outxml .= '<note>';
                $outxml .= '<letter>' . $e($question->musictheory_givennoteletter) . '</letter>';
                if ($question->musictheory_includealterations == 1) {
                    $outxml .= '<accidental>' . $e($question->musictheory_givennoteaccidental) . '</accidental>';
                } else {
                    $outxml .= '<accidental>n</accidental>';
                }
                $outxml .= '<register>' . $e($question->musictheory_givennoteregister) . '</register>';
                $outxml .= '</note>';
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                break;
            case 'keyboard-input':
                $includestaticnote = ($question->musictheory_includestaticnote == 1) ? 'true' : 'false';
                $outxml .= '<includestaticnote>' . $includestaticnote . '</includestaticnote>';
                if ($question->musictheory_includestaticnote == 1) {
                    $outxml .= '<staticnote>';
                    $outxml .= '<letter>' . $e($question->musictheory_staticnoteletter) . '</letter>';
                    $outxml .= '<accidental>' . $e($question->musictheory_staticnoteaccidental) . '</accidental>';
                    $outxml .= '<register>' . $e($question->musictheory_staticnoteregister) . '</register>';
                    $outxml .= '</staticnote>';
                }
                $considerreg = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerreg . '</considerregister>';
                $outxml .= '<note>';
                $outxml .= '<letter>' . $e($question->musictheory_givennoteletter) . '</letter>';
                $outxml .= '<accidental>' . $e($question->musictheory_givennoteaccidental) . '</accidental>';
                $outxml .= '<register>' . $e($question->musictheory_givennoteregister) . '</register>';
                $outxml .= '</note>';
                $keyboardmode = isset($question->musictheory_keyboardmode) ?
                        (string) $question->musictheory_keyboardmode : 'single';
                $outxml .= '<keyboardmode>' . $e($keyboardmode) . '</keyboardmode>';
                $outxml .= '<keyboardnotes>' . $e($question->musictheory_keyboardnotes ?? '') . '</keyboardnotes>';
                break;
            case 'keysignature-write':
            case 'keysignature-identify':
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                $outxml .= '<key>' . $e($question->musictheory_keymode) . '</key>';
                break;
            case 'interval-write':
            case 'interval-identify':
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                $outxml .= '<givennote>';
                $outxml .= '<letter>' . $e($question->musictheory_givennoteletter) . '</letter>';
                $outxml .= '<accidental>' . $e($question->musictheory_givennoteaccidental) . '</accidental>';
                $outxml .= '<register>' . $e($question->musictheory_givennoteregister) . '</register>';
                $outxml .= '</givennote>';
                $outxml .= '<direction>' . $e($question->musictheory_direction) . '</direction>';
                $outxml .= '<size>' . $e($question->musictheory_size) . '</size>';
                $outxml .= '<quality>' . $e($question->musictheory_quality) . '</quality>';
                break;
            case 'scale-identify':
                $outxml .= '<possiblescalesinresponse>';
                foreach ($question->musictheory_possiblescalesinresponse as $scaletype) {
                    $outxml .= '<possiblescaletype>' . $e($scaletype) . '</possiblescaletype>';
                }
                $outxml .= '</possiblescalesinresponse>';
                // Fall through.
            case 'scale-write':
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                $outxml .= '<tonic>';
                $outxml .= '<letter>' . $e($question->musictheory_givennoteletter) . '</letter>';
                $outxml .= '<accidental>' . $e($question->musictheory_givennoteaccidental) . '</accidental>';
                $outxml .= '<register>' . $e($question->musictheory_givennoteregister) . '</register>';
                $outxml .= '</tonic>';
                $displayks = ($question->musictheory_displaykeysignature == 1) ? 'true' : 'false';
                $outxml .= '<displaykeysignature>' . $displayks . '</displaykeysignature>';
                $outxml .= '<scaletype>' . $e($question->musictheory_scaletype) . '</scaletype>';
                break;
            case 'chordquality-write':
            case 'chordquality-identify':
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                $outxml .= '<chordroot>';
                $outxml .= '<letter>' . $e($question->musictheory_givennoteletter) . '</letter>';
                $outxml .= '<accidental>' . $e($question->musictheory_givennoteaccidental) . '</accidental>';
                $outxml .= '</chordroot>';
                $outxml .= '<chordquality>' . $e($question->musictheory_chordquality) . '</chordquality>';
                break;
            case 'harmonicfunction-identify':
                $outxml .= '<harmonicfunction-responsetypes>';
                foreach ($question->musictheory_hfidentifyresponsetypes as $hftype) {
                    $outxml .= '<harmonicfunctiontype>' . $e($hftype) . '</harmonicfunctiontype>';
                }
                $outxml .= '</harmonicfunction-responsetypes>';
                // Fall through.
            case 'harmonicfunction-write':
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                $outxml .= '<key>' . $e($question->musictheory_keymode) . '</key>';
                $displayks = ($question->musictheory_displaykeysignature == 1) ? 'true' : 'false';
                $outxml .= '<displaykeysignature>' . $displayks . '</displaykeysignature>';
                $outxml .= '<harmonicfunction>';
                $outxml .= '<hfprimary>' . $e($question->musictheory_hfprimary) . '</hfprimary>';
                $outxml .= '<hfinvext>' . $e($question->musictheory_hfinvext) . '</hfinvext>';
                $outxml .= '<hfsecondary>' . $e($question->musictheory_hfsecondary) . '</hfsecondary>';
                $outxml .= '</harmonicfunction>';
                break;
            case 'rhythm-write':
                $outxml .= '<timesig>' . $e($question->musictheory_rhythmtimesig) . '</timesig>';
                $outxml .= '<measures>' . $e($question->musictheory_rhythmmeasures) . '</measures>';
                $outxml .= '<rhythm>' . $e($question->musictheory_rhythm) . '</rhythm>';
                break;
            case 'melody-write':
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                $outxml .= '<timesig>' . $e($question->musictheory_melodytimesig) . '</timesig>';
                $outxml .= '<measures>' . $e($question->musictheory_melodymeasures) . '</measures>';
                $outxml .= '<melody>' . $e($question->musictheory_melody) . '</melody>';
                break;
            case 'polyphony-write':
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                $outxml .= '<timesig>' . $e($question->musictheory_polyphonytimesig) . '</timesig>';
                $outxml .= '<measures>' . $e($question->musictheory_polyphonymeasures) . '</measures>';
                $outxml .= '<polyphony>' . $e($question->musictheory_polyphony) . '</polyphony>';
                break;
            case 'chordprogression-write':
                $outxml .= '<clef>' . $e($question->musictheory_clef) . '</clef>';
                $outxml .= '<timesig>' . $e($question->musictheory_chordprogressiontimesig) . '</timesig>';
                $outxml .= '<measures>' . $e($question->musictheory_chordprogressionmeasures) . '</measures>';
                $outxml .= '<chordprogression>' . $e($question->musictheory_chordprogression) . '</chordprogression>';
                break;
            case 'score-analysis':
                $tasks = $question->musictheory_scoretasks ?? [];
                if (is_array($tasks) || is_object($tasks)) {
                    $tasks = json_encode($tasks);
                }
                $outxml .= '<abc>' . $e($question->musictheory_scoreabc ?? '') . '</abc>';
                $outxml .= '<tasks>' . $e($tasks) . '</tasks>';
                break;
            case 'score-match':
                $scorematch = $question->musictheory_scorematchdata ?? '';
                if ($scorematch === '' || $scorematch === null) {
                    $scorematch = $question->musictheory_scorematch ?? [];
                }
                if (is_string($scorematch)) {
                    $decodedmatch = json_decode($scorematch, true);
                    $scorematch = is_array($decodedmatch) ? $decodedmatch : [];
                }
                if (is_array($scorematch) || is_object($scorematch)) {
                    $scorematch = json_encode($scorematch);
                }
                $outxml .= '<scorematch>' . $e($scorematch) . '</scorematch>';
                break;
        }

        $outxml .= '</' . $musicqtype . '>';
        $outxml .= '</options>';

        return $outxml;
    }

    /**
     * Creates the XML string needed to store the random question options
     * in the database's musictheory_randomoptionsxml field.
     *
     * @param question_definition $question The question whose options
     * are to be stored.
     * @param string $musicqtype The music theory random question subtype.
     * @return string The question options as XML.
     */
    public function get_randomoptions_xml($question, $musicqtype) {
        $outxml = '<?xml version="1.0" encoding="UTF-8"?>';

        $outxml .= '<options>';
        $outxml .= '<' . $musicqtype . '>';

        switch ($musicqtype) {
            case 'keyboard-input-random':
                $includealterations = ($question->musictheory_includealterations == 1) ? 'true' : 'false';
                $outxml .= '<includealterations>' . $includealterations . '</includealterations>';
                $considerregister = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerregister . '</considerregister>';
                break;
            // Fall through.
            case 'note-write-random':
            case 'note-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $this->xml_escape($clef) . '</clef>';
                }
                $outxml .= '</clef-random>';
                $considerreg = ($question->musictheory_considerregister == 1) ? 'true' : 'false';
                $outxml .= '<considerregister>' . $considerreg . '</considerregister>';
                $includealterations = ($question->musictheory_includealterations == 1) ? 'true' : 'false';
                $outxml .= '<includealterations>' . $includealterations . '</includealterations>';
                break;
            case 'keysignature-write-random':
            case 'keysignature-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $this->xml_escape($clef) . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<mode-random>';
                foreach ($question->musictheory_mode_random as $mode) {
                    $outxml .= '<mode>' . $this->xml_escape($mode) . '</mode>';
                }
                $outxml .= '</mode-random>';
                break;
            case 'interval-write-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $this->xml_escape($clef) . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<direction-random>';
                foreach ($question->musictheory_direction_random as $direction) {
                    $outxml .= '<direction>' . $this->xml_escape($direction) . '</direction>';
                }
                $outxml .= '</direction-random>';
                $outxml .= '<quality-random>';
                foreach ($question->musictheory_quality_random as $quality) {
                    $outxml .= '<quality>' . $this->xml_escape($quality) . '</quality>';
                }
                $outxml .= '</quality-random>';
                $outxml .= '<size-random>';
                foreach ($question->musictheory_size_random as $size) {
                    $outxml .= '<size>' . $this->xml_escape($size) . '</size>';
                }
                $outxml .= '</size-random>';
                break;
            case 'interval-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $this->xml_escape($clef) . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<quality-random>';
                foreach ($question->musictheory_quality_random as $quality) {
                    $outxml .= '<quality>' . $this->xml_escape($quality) . '</quality>';
                }
                $outxml .= '</quality-random>';
                $outxml .= '<size-random>';
                foreach ($question->musictheory_size_random as $size) {
                    $outxml .= '<size>' . $this->xml_escape($size) . '</size>';
                }
                $outxml .= '</size-random>';
                break;
            case 'scale-identify-random':
                $outxml .= '<possiblescalesinresponse>';
                foreach ($question->musictheory_possiblescalesinresponse as $scaletype) {
                    $outxml .= '<possiblescaletype>' . $this->xml_escape($scaletype) . '</possiblescaletype>';
                }
                $outxml .= '</possiblescalesinresponse>';
                // Fall through.
            case 'scale-write-random':
                $displayks = ($question->musictheory_displaykeysignature == 1) ? 'true' : 'false';
                $outxml .= '<displaykeysignature>' . $displayks . '</displaykeysignature>';
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $this->xml_escape($clef) . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<scaletype-random>';
                foreach ($question->musictheory_scaletype_random as $scaletype) {
                    $outxml .= '<scaletype>' . $this->xml_escape($scaletype) . '</scaletype>';
                }
                $outxml .= '</scaletype-random>';
                break;
            case 'chordquality-write-random':
            case 'chordquality-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $this->xml_escape($clef) . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<chordquality-random>';
                foreach ($question->musictheory_chordquality_random as $chordquality) {
                    $outxml .= '<chordquality>' . $this->xml_escape($chordquality) . '</chordquality>';
                }
                $outxml .= '</chordquality-random>';
                break;
            case 'harmonicfunction-write-random':
            case 'harmonicfunction-identify-random':
                $outxml .= '<clef-random>';
                foreach ($question->musictheory_clef_random as $clef) {
                    $outxml .= '<clef>' . $this->xml_escape($clef) . '</clef>';
                }
                $outxml .= '</clef-random>';
                $outxml .= '<mode-random>';
                foreach ($question->musictheory_mode_random as $mode) {
                    $outxml .= '<mode>' . $this->xml_escape($mode) . '</mode>';
                }
                $outxml .= '</mode-random>';
                $displayks = ($question->musictheory_displaykeysignature == 1) ? 'true' : 'false';
                $outxml .= '<displaykeysignature>' . $displayks . '</displaykeysignature>';
                $outxml .= '<harmonicfunction-random>';
                foreach ($question->musictheory_harmonicfunctiontype_random as $hftype) {
                    $outxml .= '<harmonicfunctiontype>' . $this->xml_escape($hftype) . '</harmonicfunctiontype>';
                }
                $outxml .= '</harmonicfunction-random>';
                break;
            case 'rhythm-write-random':
                $outxml .= '<timesig>' . $this->xml_escape($question->musictheory_rhythmtimesig) . '</timesig>';
                $outxml .= '<measures>' . (int) $question->musictheory_rhythmmeasures . '</measures>';
                $outxml .= $this->get_composition_options_xml($question);
                break;
            case 'melody-write-random':
                $outxml .= '<clef>' . $this->xml_escape($question->musictheory_clef) . '</clef>';
                $outxml .= '<timesig>' . $this->xml_escape($question->musictheory_melodytimesig) . '</timesig>';
                $outxml .= '<measures>' . (int) $question->musictheory_melodymeasures . '</measures>';
                $outxml .= $this->get_composition_options_xml($question);
                break;
            case 'chordprogression-write-random':
                $outxml .= '<clef>' . $this->xml_escape($question->musictheory_clef) . '</clef>';
                $outxml .= '<timesig>' . $this->xml_escape($question->musictheory_chordprogressiontimesig) .
                        '</timesig>';
                $outxml .= '<measures>' . (int) $question->musictheory_chordprogressionmeasures . '</measures>';
                $outxml .= $this->get_composition_options_xml($question);
                break;
            case 'polyphony-write-random':
                $outxml .= '<clef>' . $this->xml_escape($question->musictheory_clef) . '</clef>';
                $outxml .= '<timesig>' . $this->xml_escape($question->musictheory_polyphonytimesig) . '</timesig>';
                $outxml .= '<measures>' . (int) $question->musictheory_polyphonymeasures . '</measures>';
                $outxml .= $this->get_composition_options_xml($question);
                break;
        }

        $outxml .= $this->get_random_simplification_options_xml($question);
        $outxml .= $this->get_random_examples_xml($question);
        $outxml .= '</' . $musicqtype . '>';
        $outxml .= '</options>';

        return $outxml;
    }

    /**
     * Builds the random custom examples XML element.
     *
     * @param question_definition $question
     * @return string
     */
    private function get_random_examples_xml($question) {
        $raw = isset($question->musictheory_randomexamples) ? $question->musictheory_randomexamples : '';
        $outxml = '<examples>';
        foreach (\qtype_musictheory\local\random_examples::stored_lines($raw) as $line) {
            $outxml .= '<example>' . $this->xml_escape($line) . '</example>';
        }
        $outxml .= '</examples>';
        return $outxml;
    }

    /**
     * Builds shared random simplification option XML elements.
     *
     * @param question_definition $question
     * @return string
     */
    private function get_random_simplification_options_xml($question) {
        $avoiddouble = (!isset($question->musictheory_avoiddoubleaccidentals) ||
                !empty($question->musictheory_avoiddoubleaccidentals)) ? 'true' : 'false';
        $avoidkeys = (!isset($question->musictheory_avoidconfusingkeys) ||
                !empty($question->musictheory_avoidconfusingkeys)) ? 'true' : 'false';
        return '<avoiddoubleaccidentals>' . $avoiddouble . '</avoiddoubleaccidentals>' .
                '<avoidconfusingkeys>' . $avoidkeys . '</avoidconfusingkeys>';
    }

    /**
     * Builds the shared composition option XML elements.
     *
     * @param question_definition $question
     * @return string
     */
    private function get_composition_options_xml($question) {
        $fields = [
            'compositionpreset' => 'musictheory_compositionpreset',
            'compositionkeymode' => 'musictheory_compositionkeymode',
            'compositionrests' => 'musictheory_compositionrests',
            'compositiondensity' => 'musictheory_compositiondensity',
            'compositioncontour' => 'musictheory_compositioncontour',
            'compositionvoices' => 'musictheory_compositionvoices',
            'compositioncadence' => 'musictheory_compositioncadence',
            'compositioninversions' => 'musictheory_compositioninversions',
            'compositionsevenths' => 'musictheory_compositionsevenths',
        ];
        $xml = '';
        foreach ($fields as $xmlname => $property) {
            $value = isset($question->$property) ? (string) $question->$property : '';
            $xml .= '<' . $xmlname . '>' . $this->xml_escape($value) . '</' . $xmlname . '>';
        }
        return $xml;
    }

    /**
     * Handles the import from xml operation.
     *
     * @param mixed $data The parameter value.
     * @param mixed $question The parameter value.
     * @param qformat_xml $format The parameter value.
     * @param mixed $extra The parameter value.
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        $questiontype = $data['@']['type'];
        if ($questiontype != $this->name()) {
            return false;
        }

        $extraquestionfields = $this->extra_question_fields();
        if (!is_array($extraquestionfields)) {
            return false;
        }

        // Omit table name.
        array_shift($extraquestionfields);
        $qo = $format->import_headers($data);
        $qo->qtype = $questiontype;

        // The extra fields may be direct children of <question> or wrapped in a
        // container element, depending on the Moodle/plugin version that
        // produced the file. Accept all known layouts.
        $wrappers = [null, 'qtype_musictheory', 'plugin_qtype_musictheory_question', 'musictheory'];
        foreach ($extraquestionfields as $field) {
            $value = '';
            foreach ($wrappers as $wrapper) {
                $path = $wrapper === null
                        ? ['#', $field, 0, '#']
                        : ['#', $wrapper, 0, '#', $field, 0, '#'];
                $candidate = $format->getpath($data, $path, null);
                if ($candidate !== null) {
                    $value = $candidate;
                    break;
                }
            }
            $qo->$field = $value;
        }

        // Recover the subtype from the options XML when the export omitted it.
        if (empty($qo->musictheory_musicqtype)) {
            foreach (['musictheory_randomoptionsxml', 'musictheory_optionsxml'] as $field) {
                if (!empty($qo->$field)) {
                    $name = $this->xml_first_child_name((string) $qo->$field);
                    if ($name !== null && \qtype_musictheory\local\subtype_registry::exists($name)) {
                        $qo->musictheory_musicqtype = $name;
                        break;
                    }
                }
            }
        }

        $this->initialise_options_from_xml($qo);
        $this->initialise_random_options_from_xml($qo);
        $this->apply_default_options($qo);

        // The import progress report displays the question text, not the
        // question name. Musictheory questions often leave the question text
        // empty because it is generated from the options at runtime, which made
        // the report show blank entries. Use the name for the report and clear
        // it again in save_question_options() so the generated text stays live.
        if (trim((string) ($qo->questiontext ?? '')) === '') {
            $qo->questiontext = (string) ($qo->name ?? '');
            $qo->musictheory_importemptyquestiontext = 1;
        }

        return $qo;
    }
}
