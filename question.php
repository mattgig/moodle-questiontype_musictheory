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
 * Base question definition classes for music theory questions.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// Public API parameter names retain camelCase for compatibility.
// phpcs:disable moodle.NamingConventions.ValidVariableName.VariableNameLowerCase
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses
// Public question properties mirror persisted question/XML field names.
// phpcs:disable moodle.NamingConventions.ValidVariableName.MemberNameUnderscore

require_once(__DIR__ . '/lib/MusicTheory/MusicTheory.php');

require_once(__DIR__ . '/randomisation.php');

require_once(__DIR__ . '/note/renderer.php');
require_once(__DIR__ . '/keyboard/renderer.php');
require_once(__DIR__ . '/keysignature/renderer.php');
require_once(__DIR__ . '/interval/renderer.php');
require_once(__DIR__ . '/scale/renderer.php');
require_once(__DIR__ . '/harmonicfunction/renderer.php');
require_once(__DIR__ . '/chordquality/renderer.php');
require_once(__DIR__ . '/rhythm/renderer.php');
require_once(__DIR__ . '/melody/renderer.php');
require_once(__DIR__ . '/polyphony/renderer.php');
require_once(__DIR__ . '/chordprogression/renderer.php');
require_once(__DIR__ . '/scoreanalysis/renderer.php');
require_once(__DIR__ . '/scorematch/renderer.php');

/**
 * Interface that a music theory question subtype must implement.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface qtype_musictheory_subtype {
    /**
     * Returns a list of {@see qtype_musictheory_question_grading_strategy}
     * that a music theory question subtype would support.
     *
     * These will be displayed in the edit form when the subtype is selected.
     *
     * @return array An array of strings provising the class name for each
     * strategy.
     */
    public function get_supported_grading_strategies();

    /**
     * Used by music theory subtypes to display automatically generated
     * question text based on the question options.
     *
     * @return string
     */
    public function get_question_text();
}

/**
 * Represents a musictheory question.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class qtype_musictheory_question extends question_graded_automatically {
    /** @var qtype_musictheory_grading_strategy The strategy used for grading this question. */
    public $gradingstrategy;

    /** @var string The music theory question subtype (e.g. 'note-write'). */
    public $musictheory_musicqtype;

    /** @var string The grading strategy class name stored with the question. */
    public $musictheory_gradingstrategy;

    /** @var string|null The XML blob holding the subtype options. */
    public $musictheory_optionsxml;

    /** @var string|null The XML blob holding the random subtype options. */
    public $musictheory_randomoptionsxml;

    /** @var string The clef ('treble', 'bass', 'alto', 'tenor', 'grandstaff'). */
    public $musictheory_clef;

    /** @var string The key and mode (e.g. 'GnM'). */
    public $musictheory_keymode;

    /** @var int Whether the key signature should be displayed. */
    public $musictheory_displaykeysignature;

    /** @var int Whether the register is considered. */
    public $musictheory_considerregister;

    /** @var int Whether alterations are considered. */
    public $musictheory_includealterations;

    /** @var int Whether a static note is included (keyboard input). */
    public $musictheory_includestaticnote;

    /** @var string The interval direction ('above' or 'below'). */
    public $musictheory_direction;

    /** @var string The given note letter. */
    public $musictheory_givennoteletter;

    /** @var string The given note accidental. */
    public $musictheory_givennoteaccidental;

    /** @var int|string The given note register. */
    public $musictheory_givennoteregister;

    /** @var string The static note letter (keyboard input). */
    public $musictheory_staticnoteletter;

    /** @var string The static note accidental (keyboard input). */
    public $musictheory_staticnoteaccidental;

    /** @var int|string The static note register (keyboard input). */
    public $musictheory_staticnoteregister;

    /** @var string Keyboard answer mode ('single', 'chord' or 'sequence'). */
    public $musictheory_keyboardmode;

    /** @var string Canonical note list used by multi-note keyboard questions. */
    public $musictheory_keyboardnotes;

    /** @var int Optional keyboard input setting for staff writing questions. */
    public $musictheory_keyboardinput;

    /** @var string The interval quality. */
    public $musictheory_quality;

    /** @var string The interval size. */
    public $musictheory_size;

    /** @var string The scale type. */
    public $musictheory_scaletype;

    /** @var string The chord quality. */
    public $musictheory_chordquality;

    /** @var string The harmonic function primary symbol. */
    public $musictheory_hfprimary;

    /** @var string The harmonic function inversion/extension. */
    public $musictheory_hfinvext;

    /** @var string The harmonic function secondary symbol. */
    public $musictheory_hfsecondary;

    /** @var string A reference note played before the material (e.g. 'C4'), or '' for none. */
    public $musictheory_reference;

    /** @var int The maximum number of times the prompt may be replayed (0 = unlimited). */
    public $musictheory_replaylimit;

    /** @var int The playback tempo in beats per minute. */
    public $musictheory_tempo;

    /** @var string The playback instrument preset. */
    public $musictheory_instrument;

    /** @var int Whether students may play back their own answer (1 = yes). */
    public $musictheory_playanswer;

    /** @var int Whether students may choose the playback instrument (1 = yes). */
    public $musictheory_studentinstrument;

    /** @var int Whether a quiet metronome is played along with rhythm/melody/progression material (1 = yes). */
    public $musictheory_metronome;

    /** @var int Whether one bar of metronome is played before the material (1 = yes). */
    public $musictheory_countin;

    /** @var int Whether generated prompt playback is replaced by audio in the question text. */
    public $musictheory_useembeddedaudio;

    /** @var string How intervals are played back: 'melodic' (one after another) or 'harmonic' (together). */
    public $musictheory_intervalplayback;

    /** @var int Whether the first note (or chord) is displayed in pitch dictation (1 = yes). */
    public $musictheory_showfirstnote;

    /** @var string Comma separated duration tokens students may use (empty = all). */
    public $musictheory_alloweddurations;

    /** @var string Note naming override (empty = site default). */
    public $musictheory_notenaming;

    /** @var string Composition difficulty preset. */
    public $musictheory_compositionpreset;

    /** @var string Composition key/mode. */
    public $musictheory_compositionkeymode;

    /** @var string Composition rest policy. */
    public $musictheory_compositionrests;

    /** @var string Composition rhythmic density. */
    public $musictheory_compositiondensity;

    /** @var string Composition melodic contour. */
    public $musictheory_compositioncontour;

    /** @var int|string Composition voice count. */
    public $musictheory_compositionvoices;

    /** @var string Composition cadence target. */
    public $musictheory_compositioncadence;

    /** @var int|string Whether generated chords use inversions. */
    public $musictheory_compositioninversions;

    /** @var int|string Whether generated chords include sevenths. */
    public $musictheory_compositionsevenths;

    /** @var int Whether random questions avoid double accidentals. */
    public $musictheory_avoiddoubleaccidentals;

    /** @var int Whether random questions avoid confusing enharmonic keys. */
    public $musictheory_avoidconfusingkeys;

    /** @var string One example per line for random questions (empty = generate randomly). */
    public $musictheory_randomexamples = '';

    /**
     * Applies a custom random example to this question, if one is configured.
     *
     * @param string $subtype The random subtype identifier.
     * @return bool True when an example was applied.
     */
    protected function apply_random_example(string $subtype): bool {
        return \qtype_musictheory\local\random_examples::apply($this, $subtype);
    }

    /**
     * Builds a random attempt's question text from custom text plus the
     * automatically generated prompt.
     *
     * Custom text is preserved and the generated prompt is appended. This also
     * repairs legacy attempts whose stored text contains only one of the two.
     *
     * @return string
     */
    protected function random_attempt_questiontext(): string {
        $automatic = (string) $this->get_question_text();
        $custom = (string) $this->questiontext;
        if (trim($custom) === '') {
            return $automatic;
        }
        if ($automatic === '' || strpos($custom, $automatic) !== false) {
            return $custom;
        }
        return $custom . '<p>' . $automatic . '</p>';
    }

    /**
     * Sets and stores the question text for a random attempt.
     *
     * @param question_attempt_step $step
     */
    protected function set_random_attempt_questiontext(question_attempt_step $step): void {
        $this->questiontext = $this->random_attempt_questiontext();
        $step->set_qt_var('_var_questiontext', $this->questiontext);
    }

    /**
     * Rebuilds the question text for a random attempt.
     *
     * The current question definition is authoritative so legacy attempts gain
     * text that was missing when they were created.
     *
     * @param question_attempt_step $step
     */
    protected function restore_random_attempt_questiontext(question_attempt_step $step): void {
        $this->questiontext = $this->random_attempt_questiontext();
    }

    /**
     * Returns the duration tokens students are allowed to use.
     *
     * An empty stored value means all supported durations.
     *
     * @return string[]
     */
    public function get_allowed_durations() {
        return \qtype_musictheory\local\durations::normalize(
            isset($this->musictheory_alloweddurations) ? $this->musictheory_alloweddurations : ''
        );
    }

    /**
     * Returns the effective note naming system for this question.
     *
     * @return string
     */
    public function get_note_naming_system(): string {
        return \qtype_musictheory\local\note_names::resolve(
            isset($this->musictheory_notenaming) ? (string) $this->musictheory_notenaming : ''
        );
    }

    /**
     * Formats a note name for display.
     *
     * @param string $letter
     * @param string $accidental
     * @param int|string|null $register
     * @param bool $includeRegister
     * @return string
     */
    public function format_note_name(
        string $letter,
        string $accidental,
        $register = null,
        bool $includeRegister = false
    ): string {
        return \qtype_musictheory\local\note_names::format_note(
            $letter,
            $accidental,
            $this->get_note_naming_system(),
            $register,
            $includeRegister
        );
    }

    /**
     * Formats a comma-separated list of canonical note tokens.
     *
     * @param string $list
     * @return string
     */
    public function format_note_list(string $list): string {
        $system = $this->get_note_naming_system();
        $parts = [];
        foreach (explode(',', $list) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            if (
                preg_match(
                    '/^([A-G])(n|#|b|x|bb)?(\d)?(?:-(treble|bass|alto|tenor))?$/i',
                    $token,
                    $matches
                )
            ) {
                $note = \qtype_musictheory\local\note_names::format_note(
                    strtoupper($matches[1]),
                    $matches[2] ?? 'n',
                    $system,
                    $matches[3] ?? null,
                    isset($matches[3]) && $matches[3] !== ''
                );
                if (!empty($matches[4])) {
                    $note .= '-' . $matches[4];
                }
                $parts[] = $note;
            } else {
                $parts[] = $token;
            }
        }
        return implode(', ', $parts);
    }

    /**
     * Formats a key name for display.
     *
     * @param string $keymode
     * @return string
     */
    public function format_key_name(string $keymode): string {
        return \qtype_musictheory\local\note_names::format_key($keymode, $this->get_note_naming_system());
    }

    /**
     * Formats a chord quality for display.
     *
     * @param string $quality
     * @return string
     */
    public function format_chord_quality_name(string $quality): string {
        return \qtype_musictheory\local\note_names::format_chord_quality(
            $quality,
            $this->get_note_naming_system()
        );
    }

    /**
     * Formats a scale type for display.
     *
     * @param string $scaletype
     * @return string
     */
    public function format_scale_type_name(string $scaletype): string {
        return \qtype_musictheory\local\note_names::format_scaletype(
            $scaletype,
            $this->get_note_naming_system()
        );
    }

    /**
     * Formats an interval quality for display.
     *
     * @param string $quality
     * @return string
     */
    public function format_interval_quality_name(string $quality): string {
        return \qtype_musictheory\local\note_names::format_interval_quality(
            $quality,
            $this->get_note_naming_system()
        );
    }

    /**
     * Formats an interval size for display.
     *
     * @param int|string $size
     * @return string
     */
    public function format_interval_size_name($size): string {
        return \qtype_musictheory\local\note_names::format_interval_size(
            $size,
            $this->get_note_naming_system()
        );
    }

    /**
     * Formats a complete interval name for display.
     *
     * @param string $quality
     * @param int|string $size
     * @return string
     */
    public function format_interval_name($quality, $size): string {
        return \qtype_musictheory\local\note_names::format_interval(
            $quality,
            $size,
            $this->get_note_naming_system()
        );
    }

    /** @var string Raw ABC source for a score-analysis question. */
    public $musictheory_scoreabc;

    /** @var array Decoded task and mark definitions for a score-analysis question. */
    public $musictheory_scoretasks;

    /** @var array Decoded score-matching configuration. */
    public $musictheory_scorematch;

    /** @var string Form-only score matching ABC field. */
    public $musictheory_scorematchabc;

    /** @var string Form-only score matching JSON field. */
    public $musictheory_scorematchdata;

    /** @var string Form-only score matching mode field. */
    public $musictheory_scorematchmode;

    /** @var string The correct rhythm (comma separated duration/rest tokens). */
    public $musictheory_rhythm;

    /** @var string The time signature used for rhythm questions (e.g. '4/4'). */
    public $musictheory_rhythmtimesig;

    /** @var int The number of measures used for rhythm questions. */
    public $musictheory_rhythmmeasures;

    /** @var string The correct melody (comma separated pitch:duration tokens). */
    public $musictheory_melody;

    /** @var string The time signature used for melody questions (e.g. '4/4'). */
    public $musictheory_melodytimesig;

    /** @var int The number of measures used for melody questions. */
    public $musictheory_melodymeasures;

    /** @var string The polyphonic material (one melody token list per line). */
    public $musictheory_polyphony;

    /** @var string The time signature used for polyphony questions (e.g. '4/4'). */
    public $musictheory_polyphonytimesig;

    /** @var int The number of measures used for polyphony questions. */
    public $musictheory_polyphonymeasures;

    /** @var string The correct chord progression (comma separated chord tokens). */
    public $musictheory_chordprogression;

    /** @var string The time signature used for chord progression questions (e.g. '4/4'). */
    public $musictheory_chordprogressiontimesig;

    /** @var int The number of measures used for chord progression questions. */
    public $musictheory_chordprogressionmeasures;

    /** @var array The scale types available as a response (scale identification). */
    public $musictheory_possiblescalesinresponse;

    /** @var array The harmonic function types available as a response. */
    public $musictheory_hfidentifyresponsetypes;

    /** @var array The randomly selectable clefs. */
    public $musictheory_clef_random;

    /** @var array The randomly selectable modes. */
    public $musictheory_mode_random;

    /** @var array The randomly selectable directions. */
    public $musictheory_direction_random;

    /** @var array The randomly selectable interval qualities. */
    public $musictheory_quality_random;

    /** @var array The randomly selectable interval sizes. */
    public $musictheory_size_random;

    /** @var array The randomly selectable scale types. */
    public $musictheory_scaletype_random;

    /** @var array The randomly selectable chord qualities. */
    public $musictheory_chordquality_random;

    /** @var array The randomly selectable harmonic function types. */
    public $musictheory_harmonicfunctiontype_random;

    /**
     * Initialises the instance.
     *
     * @param mixed $gradingstrategy The parameter value.
     */
    public function __construct($gradingstrategy) {
        $this->gradingstrategy = $gradingstrategy;
        parent::__construct();
    }

    /**
     * Returns the renderer.
     *
     * @param moodle_page $page The parameter value.
     */
    public function get_renderer(moodle_page $page) {
        $subtype = isset($this->musictheory_musicqtype) ? (string) $this->musictheory_musicqtype : '';
        if (\qtype_musictheory\local\subtype_registry::exists($subtype)) {
            $class = \qtype_musictheory\local\subtype_registry::get_renderer_class($subtype);
            return new $class($page, null);
        }
        return parent::get_renderer($page);
    }

    /**
     * Returns audio events representing the given response, or the correct
     * response when no response is supplied. Subtypes that support audio
     * playback override this method.
     *
     * @param array|null $response
     * @return array Audio events as understood by \qtype_musictheory\local\audio.
     */
    public function get_audio_events($response = null) {
        return [];
    }
}

require_once(__DIR__ . '/note/question.php');
require_once(__DIR__ . '/keyboard/question.php');
require_once(__DIR__ . '/keysignature/question.php');
require_once(__DIR__ . '/interval/question.php');
require_once(__DIR__ . '/scale/question.php');
require_once(__DIR__ . '/chordquality/question.php');
require_once(__DIR__ . '/harmonicfunction/question.php');
require_once(__DIR__ . '/rhythm/question.php');
require_once(__DIR__ . '/melody/question.php');
require_once(__DIR__ . '/polyphony/question.php');
require_once(__DIR__ . '/chordprogression/question.php');
require_once(__DIR__ . '/scoreanalysis/question.php');
require_once(__DIR__ . '/scorematch/question.php');

/**
 * This interface defines the methods that a class must implement if it is to
 * be used a strategy to grade a music theory question subtype and provide
 * grade scheme information.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface qtype_musictheory_grading_strategy {
    /**
     * Returns an array that provides the grade fraction and associated
     * question state for a given response.
     *
     * @param array $response The response.
     * @param array $correctresponse The correct response.
     * @return array The fraction and question state.
     */
    public function grade($response, $correctresponse);
}

/**
 * A grading strategy that simply checks whether a given response is identical to
 * the correct response. If so, full grade is given to the response - otherwise, a grade
 * of zero is assigned.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_strategy_all_or_nothing implements qtype_musictheory_grading_strategy {
    /**
     * Handles the grade operation.
     *
     * @param mixed $response The parameter value.
     * @param mixed $correctresponse The parameter value.
     */
    public function grade($response, $correctresponse) {

        $fraction = 1;
        $checked = 0;
        foreach ($correctresponse as $key => $expected) {
            if (strpos($key, '_var_') !== false) {
                continue;
            }
            $checked++;
            if (!array_key_exists($key, $response) || $response[$key] !== $expected) {
                $fraction = 0;
                break;
            }
        }
        if ($checked === 0) {
            $fraction = 0;
        }
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}
