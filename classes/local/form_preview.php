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
 * Builds non-persistent example questions for the editing form.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\local;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../question.php');

/**
 * Builds non-persistent example questions for the editing form.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class form_preview {
    /** @var array Harmonic-function subtypes supported by this preview builder. */
    private const HARMONIC_SUBTYPES = [
        'harmonicfunction-write',
        'harmonicfunction-write-random',
        'harmonicfunction-identify',
        'harmonicfunction-identify-random',
    ];

    /** @var array Legacy notation subtypes supported by this preview builder. */
    private const LEGACY_SUBTYPES = [
        'note-write',
        'note-write-random',
        'note-identify',
        'note-identify-random',
        'keysignature-write',
        'keysignature-write-random',
        'keysignature-identify',
        'keysignature-identify-random',
        'interval-write',
        'interval-write-random',
        'interval-identify',
        'interval-identify-random',
        'scale-write',
        'scale-write-random',
        'scale-identify',
        'scale-identify-random',
        'chordquality-write',
        'chordquality-write-random',
        'chordquality-identify',
        'chordquality-identify-random',
    ];

    /**
     * Whether the given subtype has a generated-example preview.
     *
     * @param string $subtype
     * @return bool
     */
    public static function supports(string $subtype): bool {
        return in_array($subtype, self::HARMONIC_SUBTYPES, true) ||
                in_array($subtype, self::LEGACY_SUBTYPES, true);
    }

    /**
     * Builds preview data from submitted form values.
     *
     * @param string $subtype
     * @param array $data
     * @return array
     */
    public static function build(string $subtype, array $data): array {
        if (in_array($subtype, self::LEGACY_SUBTYPES, true)) {
            return self::build_legacy($subtype, $data);
        }
        if (!in_array($subtype, self::HARMONIC_SUBTYPES, true)) {
            return ['error' => get_string('preview_error', 'qtype_musictheory')];
        }

        $identify = (strpos($subtype, 'harmonicfunction-identify') === 0);
        $random = (substr($subtype, -7) === '-random');
        $strategyclass = $identify ?
                'qtype_musictheory_strategy_harmonicfunctionid_allornothing' :
                'qtype_musictheory_strategy_harmonicfunctionwrite_allornothing';
        $strategy = new $strategyclass();
        $class = subtype_registry::get_question_class($subtype);
        $question = new $class($strategy);
        $question->qtype = \question_bank::get_qtype('musictheory');
        $question->musictheory_musicqtype = $subtype;
        $question->musictheory_gradingstrategy = $strategyclass;
        $question->musictheory_displaykeysignature =
                !empty($data['musictheory_displaykeysignature']) ? 1 : 0;

        $question->musictheory_notenaming = (string) ($data['musictheory_notenaming'] ?? '');

        if ($random) {
            $question->musictheory_clef_random =
                    form_options::checkbox_values($data, 'musictheory_clef_random');
            $question->musictheory_mode_random =
                    form_options::checkbox_values($data, 'musictheory_mode_random');
            $question->musictheory_harmonicfunctiontype_random =
                    form_options::checkbox_values($data, 'musictheory_harmonicfunctiontype_random');
            if (
                empty($question->musictheory_clef_random) ||
                    empty($question->musictheory_mode_random) ||
                    empty($question->musictheory_harmonicfunctiontype_random)
            ) {
                return ['error' => get_string('preview_unavailable', 'qtype_musictheory')];
            }
            try {
                $question->generate_material();
            } catch (\Throwable $e) {
                return ['error' => get_string('preview_error', 'qtype_musictheory')];
            }
            $xmltype = $identify ? 'harmonicfunction-identify' : 'harmonicfunction-write';
        } else {
            $question->musictheory_clef = (string) ($data['musictheory_clef'] ?? '');
            $question->musictheory_keymode = (string) ($data['musictheory_keymode'] ?? '');
            $question->musictheory_hfprimary = (string) ($data['musictheory_hfprimary'] ?? '');
            $question->musictheory_hfinvext = (string) ($data['musictheory_hfinvext'] ?? '');
            $question->musictheory_hfsecondary = (string) ($data['musictheory_hfsecondary'] ?? '');
            if (
                $question->musictheory_clef === '' || $question->musictheory_keymode === '' ||
                    $question->musictheory_hfprimary === ''
            ) {
                return ['error' => get_string('preview_unavailable', 'qtype_musictheory')];
            }
            if ($identify) {
                $question->musictheory_hfidentifyresponsetypes =
                        form_options::checkbox_values($data, 'musictheory_hfidentifyresponsetypes');
                if (empty($question->musictheory_hfidentifyresponsetypes)) {
                    return ['error' => get_string('preview_unavailable', 'qtype_musictheory')];
                }
            }
            $xmltype = $identify ? 'harmonicfunction-identify' : 'harmonicfunction-write';
        }

        try {
            $question->musictheory_optionsxml = $question->qtype->get_options_xml($question, $xmltype);
            $questiontext = $question->get_question_text();
            $correctresponse = $question->get_correct_response();
            $initialinput = $identify ? self::identify_prompt($question, $correctresponse) : '';
            $correctanswer = $identify ?
                    $question->summarise_response($correctresponse) :
                    (string) ($correctresponse['answer'] ?? '');
            $correctanswer = html_entity_decode($correctanswer, ENT_QUOTES, 'UTF-8');
            $graphicalanswer = $identify ? null : (string) ($correctresponse['answer'] ?? '');
            $summary = self::summary($question);
        } catch (\Throwable $e) {
            return ['error' => get_string('preview_error', 'qtype_musictheory')];
        }

        return [
            'inputname' => 'musictheory_preview_answer',
            'questiontext' => $questiontext,
            'optionsxml' => $question->musictheory_optionsxml,
            'initialinput' => $initialinput,
            'summary' => $summary,
            'correctanswer' => $correctanswer,
            'correctresponse' => $graphicalanswer,
        ];
    }

    /**
     * Builds preview data for a legacy notation subtype.
     *
     * @param string $subtype
     * @param array $data
     * @return array
     */
    private static function build_legacy(string $subtype, array $data): array {
        $identify = (strpos($subtype, '-identify') !== false);
        $random = (substr($subtype, -7) === '-random');
        $strategy = new \qtype_musictheory_strategy_all_or_nothing();
        $class = subtype_registry::get_question_class($subtype);
        $question = new $class($strategy);
        $question->qtype = \question_bank::get_qtype('musictheory');

        foreach ($data as $key => $value) {
            if (strpos($key, 'musictheory_') !== 0) {
                continue;
            }
            if (is_array($value)) {
                $value = form_options::normalise_list($value);
            }
            $question->$key = $value;
        }
        $question->musictheory_musicqtype = $subtype;

        try {
            if ($random) {
                $step = new \question_attempt_step();
                $question->start_attempt($step, 1);
            } else {
                $xmltype = subtype_registry::get_xml_type($subtype);
                $question->musictheory_optionsxml =
                        $question->qtype->get_options_xml($question, $xmltype);
                $question->questiontext = $question->get_question_text();
            }
            if (empty($question->questiontext)) {
                $question->questiontext = $question->get_question_text();
            }
            if (empty($question->musictheory_optionsxml)) {
                $base = preg_replace('/-random$/', '', $subtype);
                $xmltype = subtype_registry::get_xml_type($base);
                $question->musictheory_optionsxml =
                        $question->qtype->get_options_xml($question, $xmltype);
            }

            $correctresponse = $question->get_correct_response();
            $initialinput = $identify ?
                    self::legacy_initial_input($subtype, $question, $correctresponse) : '';
            $correctanswer = self::legacy_correct_text($question, $correctresponse, $identify);
            $graphicalanswer = $identify ? null : (string) ($correctresponse['answer'] ?? '');
            $additionalparams = [];
            if (
                in_array($subtype, [
                    'scale-identify',
                    'scale-identify-random',
                    'chordquality-write',
                    'chordquality-write-random',
                    'chordquality-identify',
                    'chordquality-identify-random',
                ], true) && method_exists($question, 'get_answer_num_notes')
            ) {
                $additionalparams['maxnotes'] = $question->get_answer_num_notes();
            }
        } catch (\Throwable $e) {
            return ['error' => get_string('preview_error', 'qtype_musictheory')];
        }

        return [
            'inputname' => 'musictheory_preview_answer',
            'questiontext' => $question->questiontext,
            'optionsxml' => $question->musictheory_optionsxml,
            'initialinput' => $initialinput,
            'summary' => '',
            'correctanswer' => $correctanswer,
            'correctresponse' => $graphicalanswer,
            'additionalparams' => $additionalparams,
        ];
    }

    /**
     * Returns the notation shown as the prompt for an identification subtype.
     *
     * @param string $subtype
     * @param object $question
     * @param array $correctresponse
     * @return string
     */
    private static function legacy_initial_input(string $subtype, $question, array $correctresponse): string {
        $base = preg_replace('/-random$/', '', $subtype);
        if ($base === 'note-identify') {
            return (string) $question->musictheory_givennoteletter .
                    (string) $question->musictheory_givennoteaccidental .
                    (string) $question->musictheory_givennoteregister;
        }
        if ($base === 'keysignature-identify') {
            $tonic = new \Note(
                substr($question->musictheory_keymode, 0, 1),
                substr($question->musictheory_keymode, 1, 1),
                4
            );
            $ismajor = (substr($question->musictheory_keymode, 2, 1) === 'M');
            $keysign = new \KeySignature($tonic, $ismajor, $question->musictheory_clef);
            return (string) $keysign;
        }
        if ($base === 'scale-identify') {
            $tonic = new \Note(
                $question->musictheory_givennoteletter,
                !empty($question->musictheory_givennoteaccidental) ?
                        $question->musictheory_givennoteaccidental : 'n',
                $question->musictheory_givennoteregister
            );
            switch ($question->musictheory_scaletype) {
                case 'natural':
                    $scale = new \NaturalMinorScale($tonic);
                    break;
                case 'harmonic':
                    $scale = new \HarmonicMinorScale($tonic);
                    break;
                case 'melodic':
                    $scale = new \MelodicMinorScale($tonic);
                    break;
                default:
                    $scale = new \MajorScale($tonic);
            }
            return (string) $scale;
        }
        if ($base === 'chordquality-identify') {
            switch ($question->musictheory_chordquality) {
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
            $reg = 4;
            switch ($question->musictheory_clef) {
                case 'alto':
                case 'tenor':
                    $reg = 3;
                    break;
                case 'bass':
                    $reg = 2;
                    break;
            }
            $root = new \Note(
                $question->musictheory_givennoteletter,
                !empty($question->musictheory_givennoteaccidental) ?
                        $question->musictheory_givennoteaccidental : 'n',
                $reg
            );
            $chord = new \Chord($root, $quality, 0);
            return (string) $chord;
        }
        return (string) ($correctresponse['answer'] ?? '');
    }

    /**
     * Returns a text representation of the expected answer.
     *
     * @param object $question
     * @param array $correctresponse
     * @param bool $identify
     * @return string
     */
    private static function legacy_correct_text($question, array $correctresponse, bool $identify): string {
        if ($identify && method_exists($question, 'summarise_response')) {
            $summary = $question->summarise_response($correctresponse);
            if ($summary !== null && $summary !== '') {
                return html_entity_decode((string) $summary, ENT_QUOTES, 'UTF-8');
            }
        }
        return (string) ($correctresponse['answer'] ?? '');
    }

    /**
     * Builds the notation prompt for harmonic-function identification.
     *
     * @param object $question
     * @param array $correctresponse
     * @return string
     */
    private static function identify_prompt($question, array $correctresponse): string {
        $invext = ($correctresponse['musictheory_answer_hfinvext'] === 'r') ? '' :
                $correctresponse['musictheory_answer_hfinvext'];
        $secondary = ($correctresponse['musictheory_answer_hfsecondary'] ?? 'none') === 'none' ? '' :
                $correctresponse['musictheory_answer_hfsecondary'];
        $tonic = new \Note(
            substr($question->musictheory_keymode, 0, 1),
            substr($question->musictheory_keymode, 1, 1),
            4
        );
        $ismajor = (substr($question->musictheory_keymode, 2, 1) === 'M');
        $tonality = new \Tonality($tonic, $ismajor);
        $reg = 4;
        switch ($question->musictheory_clef) {
            case 'alto':
            case 'tenor':
                $reg = 3;
                break;
            case 'bass':
                $reg = 2;
                break;
        }
        $harmonicfunction = new \HarmonicFunction(
            $tonality,
            $correctresponse['musictheory_answer_hfprimary'] . $invext . $secondary,
            $reg
        );
        return (string) $harmonicfunction;
    }

    /**
     * Builds the "Example uses" summary.
     *
     * @param object $question
     * @return string
     */
    private static function summary($question): string {
        $parts = [
            get_string($question->musictheory_clef, 'qtype_musictheory'),
            self::key_label($question->musictheory_keymode, $question->get_note_naming_system()),
            self::function_label($question),
        ];
        return get_string('preview_uses', 'qtype_musictheory', implode(" \u{00B7} ", $parts));
    }

    /**
     * Returns a display label for a stored key/mode code.
     *
     * @param string $keymode
     * @param string $system
     * @return string
     */
    private static function key_label(string $keymode, string $system = note_names::ENGLISH): string {
        return note_names::format_key($keymode, $system);
    }

    /**
     * Returns a display label for the generated harmonic function.
     *
     * @param object $question
     * @return string
     */
    private static function function_label($question): string {
        $invext = ($question->musictheory_hfinvext === 'r') ? '' : $question->musictheory_hfinvext;
        $secondary = ($question->musictheory_hfsecondary === 'none') ? '' : $question->musictheory_hfsecondary;
        $harmonicfunction = $question->musictheory_hfprimary . $invext . $secondary;
        if (in_array($harmonicfunction, ['Gr', 'It', 'Fr'], true)) {
            return get_string('aug6th' . strtolower($harmonicfunction), 'qtype_musictheory');
        }
        return str_replace('-o', "\u{00F8}", $harmonicfunction);
    }
}
