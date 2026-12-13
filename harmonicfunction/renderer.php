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
 * This defines renderer classes for music theory question subtypes related
 * to harmonic functions.
 *
 * @package    qtype_musictheory
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
// These legacy subtype and grading-strategy classes are loaded as a unit.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

require_once(dirname(dirname(__FILE__)) . '/renderer.php');

/**
 * Renders music theory harmonic function writing questions.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_harmonicfunction_write_renderer extends qtype_musictheory_renderer {
    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $inputname = $qa->get_qt_field_name('answer');
        $question = $qa->get_question();
        $initialinput = $qa->get_last_qt_var('answer');
        if ($options->rightanswer) {
            $correctresponsearray = $question->get_correct_response();
            $correctresponse = $correctresponsearray['answer'];
        } else {
            $correctresponse = null;
        }
        $maxnotes = $question->get_answer_num_notes();

        $keyboardsetting = $this->keyboard_input_setting($question);
        $moduleparams = [
            [
                'inputname'        => $inputname,
                'optionsxml'       => $question->musictheory_optionsxml,
                'readonly'         => $options->readonly,
                'initialinput'     => $initialinput,
                'correctresponse'  => $correctresponse,
                'correctrespstr'   => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                    'maxnotes' => $maxnotes,
                ],
            ],
        ];

        if ($keyboardsetting !== 2) {
            $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);
        }

        $inputattributes = [
            'type'  => 'hidden',
            'name'  => $inputname,
            'value' => $initialinput,
            'id'    => $inputname,
        ];

        $questiontext = $question->format_questiontext($qa);
        $input = html_writer::empty_tag('input', $inputattributes);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $result .= html_writer::tag('div', $input, ['class' => 'ablock']);

        if ($keyboardsetting !== 2) {
            $javascriptdivattr = [
                'id'    => 'musictheory_div_canvas_' . $inputname,
                'class' => 'ablock',
                'data-musictheory-params' => json_encode($moduleparams[0]),
            ];
            $result .= html_writer::start_tag('div', $javascriptdivattr);
            if (!$options->readonly) {
                $result .= $this->output->help_icon('harmonicfunction_write_questionasui', 'qtype_musictheory', '');
            }
            $result .= html_writer::end_tag('div');
        }

        if ($keyboardsetting > 0 && (!$options->readonly || $keyboardsetting === 2)) {
            $result .= $this->pitchpicker_html($qa, $question, [
                'subtype' => 'harmonicfunction-write',
                'mode' => 'set',
                'maxkeys' => $maxnotes,
                'clef' => (string) $question->musictheory_clef,
                'readonly' => !empty($options->readonly),
            ]);
        }

        $result .= $this->audio_controls($qa, $options);

        if ($qa->get_state() == question_state::$invalid) {
            $result .= html_writer::nonempty_tag(
                'div',
                $question->get_validation_error(['answer' => $initialinput]),
                ['class' => 'validationerror']
            );
        }

        return $result;
    }

    /**
     * Handles the correct response operation.
     *
     * @param question_attempt $qa The parameter value.
     */
    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $correctresponsearray = $question->get_correct_response();
        return get_string('correctansweris', 'qtype_musictheory') . ' ' .
                $question->format_note_list($correctresponsearray['answer']);
    }
}

/**
 * Renders music theory harmonic function identification questions.
 *
 * @copyright  2014 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_harmonicfunction_identify_renderer extends qtype_musictheory_renderer {
    /**
     * Returns a client-side options XML with the graded function removed.
     *
     * @param mixed $question
     * @return string
     */
    protected function client_options_xml($question): string {
        return self::strip_xml_elements(
            parent::client_options_xml($question),
            ['harmonicfunction', 'harmonicfunction-responsetypes']
        );
    }

    /**
     * Handles the formulation and controls operation.
     *
     * @param question_attempt $qa The parameter value.
     * @param question_display_options $options The parameter value.
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $system = $this->note_naming_system($question);
        $hfprimaryselectid = $qa->get_qt_field_name('musictheory_answer_hfprimary');
        $hfinvextselectid = $qa->get_qt_field_name('musictheory_answer_hfinvext');

        $currhfinvext = $qa->get_last_qt_var('musictheory_answer_hfinvext');
        $currhfprimary = $qa->get_last_qt_var('musictheory_answer_hfprimary');
        $currhfsecondary = $qa->get_last_qt_var('musictheory_answer_hfsecondary');

        if ($question->hftypesinresponsehavesectonic()) {
            $hfsecondaryselectid = $qa->get_qt_field_name('musictheory_answer_hfsecondary');
        }

        $corrresp = $question->get_correct_response();
        $invext = ($corrresp['musictheory_answer_hfinvext'] === 'r') ? '' :
                $corrresp['musictheory_answer_hfinvext'];
        $corrrespstr = $corrresp['musictheory_answer_hfprimary'] . $invext;

        if ($question->hftypesinresponsehavesectonic()) {
            $hfsecondary = ($corrresp['musictheory_answer_hfsecondary'] === 'none') ? '' :
                    $corrresp['musictheory_answer_hfsecondary'];
            $corrrespstr .= $hfsecondary;
        }
        $ltr = substr($question->musictheory_keymode, 0, 1);
        $acc = substr($question->musictheory_keymode, 1, 1);
        $tonic = new Note($ltr, $acc, 4);
        $ismajor = (substr($question->musictheory_keymode, 2, 1) === 'M');
        $tonality = new Tonality($tonic, $ismajor);
        switch ($question->musictheory_clef) {
            case 'treble':
                $reg = 4;
                break;
            case 'alto':
            case 'tenor':
                $reg = 3;
                break;
            case 'bass':
                $reg = 2;
                break;
        }
        $hf = new HarmonicFunction($tonality, $corrrespstr, $reg);
        $initialinput = (string) $hf;

        $moduleparams = [
            [
                'inputname'        => $hfprimaryselectid,
                'optionsxml'       => $this->client_options_xml($question),
                'readonly'         => true,
                'initialinput'     => $initialinput,
                'correctresponse'  => null,
                'correctrespstr'   => get_string('correctansweris', 'qtype_musictheory'),
                'additionalparams' => [
                ],
            ],
        ];

        $this->page->requires->js_call_amd('qtype_musictheory/questionrender', 'init', [$moduleparams[0]['inputname']]);

        $selectoptions = $this->get_response_options($question->musictheory_hfidentifyresponsetypes);

        $selectoptionshfprimary = $selectoptions['hfprimary'];

        $hfprimaryselectattributes = [
            'name' => $hfprimaryselectid,
            'id'   => $hfprimaryselectid,
        ];

        $selectoptionsinvext = $selectoptions['hfinvext'];

        $hfinvextselectattributes = [
            'name' => $hfinvextselectid,
            'id'   => $hfinvextselectid,
        ];

        if ($question->hftypesinresponsehavesectonic()) {
            $selectoptionshfsecondary = $selectoptions['hfsecondary'];

            $hfsecondaryselectattributes = [
                'name' => $hfsecondaryselectid,
                'id'   => $hfsecondaryselectid,
            ];
        }

        if ($options->readonly) {
            $hfprimaryselectattributes['disabled'] = 'true';
            $hfinvextselectattributes['disabled'] = 'true';
            if ($question->hftypesinresponsehavesectonic()) {
                $hfsecondaryselectattributes['disabled'] = 'true';
            }
        }

        $questiontext = $question->format_questiontext($qa);
        $result = html_writer::tag('div', $questiontext, ['class' => 'qtext']);

        $javascriptdivattr = [
            'id'    => 'musictheory_div_canvas_' . $hfprimaryselectid,
            'class' => 'ablock',
            'data-musictheory-params' => json_encode($moduleparams[0]),
        ];
        $prompt = html_writer::tag('div', '', $javascriptdivattr);

        $key = \qtype_musictheory\local\note_names::format_key($question->musictheory_keymode, $system);

        $fields = $this->answer_caption('<b>' . get_string('keymode', 'qtype_musictheory') . ':</b> ' . $key);
        $fields .= $this->answer_field(
            get_string('answer_function', 'qtype_musictheory'),
            html_writer::select(
                $selectoptionshfprimary,
                $hfprimaryselectid,
                $currhfprimary,
                true,
                $hfprimaryselectattributes
            ),
            $hfprimaryselectid
        );
        $fields .= $this->answer_field(
            get_string('answer_invext', 'qtype_musictheory'),
            html_writer::select(
                $selectoptionsinvext,
                $hfinvextselectid,
                $currhfinvext,
                true,
                $hfinvextselectattributes
            ),
            $hfinvextselectid
        );
        if ($question->hftypesinresponsehavesectonic()) {
            $fields .= $this->answer_field(
                get_string('answer_secondarytonic', 'qtype_musictheory'),
                html_writer::select(
                    $selectoptionshfsecondary,
                    $hfsecondaryselectid,
                    $currhfsecondary,
                    true,
                    $hfsecondaryselectattributes
                ),
                $hfsecondaryselectid
            );
        }
        $result .= $this->answer_card($prompt, $fields);

        $result .= $this->audio_controls($qa, $options);

        if ($qa->get_state() == question_state::$invalid) {
            $currentinvext = $qa->get_last_qt_var('musictheory_answer_invext');
            $currenthfprimary = $qa->get_last_qt_var('musictheory_answer_hfprimary');
            $currenthfsecondary = $qa->get_last_qt_var('musictheory_answer_hfsecondary');
            $answerarray = [
                'musictheory_answer_invext'    => $currentinvext,
                'musictheory_answer_hfprimary' => $currenthfprimary,
            ];
            if ($question->hftypesinresponsehavesectonic()) {
                $answerarray['musictheory_answer_hfsecondary'] = $currenthfsecondary;
            }
            $result .= html_writer::nonempty_tag(
                'div',
                $question->get_validation_error($answerarray),
                ['class' => 'validationerror']
            );
        }

        return $result;
    }

    /**
     * Handles the correct response operation.
     *
     * @param question_attempt $qa The parameter value.
     */
    public function correct_response(question_attempt $qa) {
        $question = $qa->get_question();
        $correctresponsearray = $question->get_correct_response();
        $invext = ($correctresponsearray['musictheory_answer_hfinvext'] === 'r') ?
                '' :
                $correctresponsearray['musictheory_answer_hfinvext'];
        $harmonicfunction = $correctresponsearray['musictheory_answer_hfprimary'] . $invext;
        if ($question->hftypesinresponsehavesectonic()) {
            $hfsecondary = ($correctresponsearray['musictheory_answer_hfsecondary'] === 'none') ?
                    '' :
                    $correctresponsearray['musictheory_answer_hfsecondary'];
            $harmonicfunction .= $hfsecondary;
        }
        $harmonicfunction = str_replace('-o', '&#248;', $harmonicfunction);
        return get_string('correctansweris', 'qtype_musictheory') . ' <b>' . $harmonicfunction . '</b>';
    }

    /**
     * Returns the possible dropdown menu options given the harmonic function
     * types selected for display in the question options.
     *
     * @param array $hftypes The harmonic function types to display as possible
     * answers.
     * @return array An array with three incides ('hfprimary', 'hfinvext', 'hfsecondary'),
     * each pointing to an array of dropdown menu options.
     */
    private function get_response_options($hftypes) {

        $hfprimary = [];
        $hfinvext = [];
        $hfsecondary = [];
        foreach ($hftypes as $type) {
            switch ($type) {
                case 'diatonictriad':
                    $hfprimary['100_I'] = 'I';
                    $hfprimary['150_i'] = 'i';
                    $hfprimary['200_ii'] = 'ii';
                    $hfprimary['250_iio'] = 'iio';
                    $hfprimary['300_III'] = 'III';
                    $hfprimary['350_iii'] = 'iii';
                    $hfprimary['375_III+'] = 'III+';
                    $hfprimary['400_IV'] = 'IV';
                    $hfprimary['400_iv'] = 'iv';
                    $hfprimary['500_V'] = 'V';
                    $hfprimary['550_v'] = 'v';
                    $hfprimary['600_VI'] = 'VI';
                    $hfprimary['650_vi'] = 'vi';
                    $hfprimary['675_vio'] = 'vio';
                    $hfprimary['700_VII'] = 'VII';
                    $hfprimary['750_viio'] = 'viio';
                    $hfinvext['10_r'] = get_string('rootposition', 'qtype_musictheory');
                    $hfinvext['20_6'] = '6';
                    $hfinvext['30_64'] = '6/4';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    break;
                case 'dom7th':
                    $hfprimary['500_V'] = 'V';
                    $hfinvext['40_7'] = '7';
                    $hfinvext['50_65'] = '6/5';
                    $hfinvext['60_43'] = '4/3';
                    $hfinvext['70_42'] = '4/2';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    break;
                case 'nondom7th':
                    $hfprimary['100_I'] = 'I';
                    $hfprimary['150_i'] = 'i';
                    $hfprimary['200_ii'] = 'ii';
                    $hfprimary['275_ii-o'] = 'ii&#248;';
                    $hfprimary['300_III'] = 'III';
                    $hfprimary['350_iii'] = 'iii';
                    $hfprimary['400_IV'] = 'IV';
                    $hfprimary['400_iv'] = 'iv';
                    $hfprimary['600_VI'] = 'VI';
                    $hfprimary['650_vi'] = 'vi';
                    $hfprimary['680_vi-o'] = 'vi&#248;';
                    $hfinvext['40_7'] = '7';
                    $hfinvext['50_65'] = '6/5';
                    $hfinvext['60_43'] = '4/3';
                    $hfinvext['70_42'] = '4/2';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    break;
                case 'leadingtone7thhalfdim':
                    $hfprimary['775_vii-o'] = 'vii&#248;';
                    $hfinvext['40_7'] = '7';
                    $hfinvext['50_65'] = '6/5';
                    $hfinvext['60_43'] = '4/3';
                    $hfinvext['70_42'] = '4/2';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    break;
                case 'leadingtone7thfullydim':
                    $hfprimary['750_viio'] = 'viio';
                    $hfinvext['40_7'] = '7';
                    $hfinvext['50_65'] = '6/5';
                    $hfinvext['60_43'] = '4/3';
                    $hfinvext['70_42'] = '4/2';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    break;
                case 'secdomtriad':
                    $hfprimary['500_V'] = 'V';
                    $hfinvext['10_r'] = get_string('rootposition', 'qtype_musictheory');
                    $hfinvext['20_6'] = '6';
                    $hfinvext['30_64'] = '6/4';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    $hfsecondary['200_/ii'] = '/ii';
                    $hfsecondary['300_/III'] = '/III';
                    $hfsecondary['350_/iii'] = '/iii';
                    $hfsecondary['400_/IV'] = '/IV';
                    $hfsecondary['400_/iv'] = '/iv';
                    $hfsecondary['500_/V'] = '/V';
                    $hfsecondary['600_/VI'] = '/VI';
                    $hfsecondary['650_/vi'] = '/vi';
                    $hfsecondary['700_/VII'] = '/VII';
                    break;
                case 'secdom7th':
                    $hfprimary['500_V'] = 'V';
                    $hfinvext['40_7'] = '7';
                    $hfinvext['50_65'] = '6/5';
                    $hfinvext['60_43'] = '4/3';
                    $hfinvext['70_42'] = '4/2';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    $hfsecondary['200_/ii'] = '/ii';
                    $hfsecondary['300_/III'] = '/III';
                    $hfsecondary['350_/iii'] = '/iii';
                    $hfsecondary['400_/IV'] = '/IV';
                    $hfsecondary['400_/iv'] = '/iv';
                    $hfsecondary['500_/V'] = '/V';
                    $hfsecondary['600_/VI'] = '/VI';
                    $hfsecondary['650_/vi'] = '/vi';
                    $hfsecondary['700_/VII'] = '/VII';
                    break;
                case 'secnondomtriad':
                    $hfprimary['200_ii'] = 'ii';
                    $hfprimary['250_iio'] = 'iio';
                    $hfprimary['300_III'] = 'III';
                    $hfprimary['350_iii'] = 'iii';
                    $hfprimary['400_IV'] = 'IV';
                    $hfprimary['400_iv'] = 'iv';
                    $hfprimary['600_VI'] = 'VI';
                    $hfprimary['650_vi'] = 'vi';
                    $hfprimary['675_vio'] = 'vio';
                    $hfinvext['10_r'] = get_string('rootposition', 'qtype_musictheory');
                    $hfinvext['20_6'] = '6';
                    $hfinvext['30_64'] = '6/4';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    $hfsecondary['200_/ii'] = '/ii';
                    $hfsecondary['300_/III'] = '/III';
                    $hfsecondary['350_/iii'] = '/iii';
                    $hfsecondary['400_/IV'] = '/IV';
                    $hfsecondary['400_/iv'] = '/iv';
                    $hfsecondary['500_/V'] = '/V';
                    $hfsecondary['600_/VI'] = '/VI';
                    $hfsecondary['650_/vi'] = '/vi';
                    $hfsecondary['700_/VII'] = '/VII';
                    break;
                case 'secnondom7th':
                    $hfprimary['200_ii'] = 'ii';
                    $hfprimary['275_ii-o'] = 'ii&#248;';
                    $hfprimary['300_III'] = 'III';
                    $hfprimary['350_iii'] = 'iii';
                    $hfprimary['400_IV'] = 'IV';
                    $hfprimary['400_iv'] = 'iv';
                    $hfprimary['600_VI'] = 'VI';
                    $hfprimary['650_vi'] = 'vi';
                    $hfprimary['680_vi-o'] = 'vi&#248;';
                    $hfinvext['40_7'] = '7';
                    $hfinvext['50_65'] = '6/5';
                    $hfinvext['60_43'] = '4/3';
                    $hfinvext['70_42'] = '4/2';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    $hfsecondary['200_/ii'] = '/ii';
                    $hfsecondary['300_/III'] = '/III';
                    $hfsecondary['350_/iii'] = '/iii';
                    $hfsecondary['400_/IV'] = '/IV';
                    $hfsecondary['400_/iv'] = '/iv';
                    $hfsecondary['500_/V'] = '/V';
                    $hfsecondary['600_/VI'] = '/VI';
                    $hfsecondary['650_/vi'] = '/vi';
                    $hfsecondary['700_/VII'] = '/VII';
                    break;
                case 'seclttriad':
                    $hfprimary['750_viio'] = 'viio';
                    $hfinvext['10_r'] = get_string('rootposition', 'qtype_musictheory');
                    $hfinvext['20_6'] = '6';
                    $hfinvext['30_64'] = '6/4';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    $hfsecondary['200_/ii'] = '/ii';
                    $hfsecondary['300_/III'] = '/III';
                    $hfsecondary['350_/iii'] = '/iii';
                    $hfsecondary['400_/IV'] = '/IV';
                    $hfsecondary['400_/iv'] = '/iv';
                    $hfsecondary['500_/V'] = '/V';
                    $hfsecondary['600_/VI'] = '/VI';
                    $hfsecondary['650_/vi'] = '/vi';
                    $hfsecondary['700_/VII'] = '/VII';
                    break;
                case 'seclthalfdim':
                    $hfprimary['775_vii-o'] = 'vii&#248;';
                    $hfinvext['40_7'] = '7';
                    $hfinvext['50_65'] = '6/5';
                    $hfinvext['60_43'] = '4/3';
                    $hfinvext['70_42'] = '4/2';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    $hfsecondary['200_/ii'] = '/ii';
                    $hfsecondary['300_/III'] = '/III';
                    $hfsecondary['350_/iii'] = '/iii';
                    $hfsecondary['400_/IV'] = '/IV';
                    $hfsecondary['400_/iv'] = '/iv';
                    $hfsecondary['500_/V'] = '/V';
                    $hfsecondary['600_/VI'] = '/VI';
                    $hfsecondary['650_/vi'] = '/vi';
                    $hfsecondary['700_/VII'] = '/VII';
                    break;
                case 'secltfullydim':
                    $hfprimary['750_viio'] = 'viio';
                    $hfinvext['40_7'] = '7';
                    $hfinvext['50_65'] = '6/5';
                    $hfinvext['60_43'] = '4/3';
                    $hfinvext['70_42'] = '4/2';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    $hfsecondary['200_/ii'] = '/ii';
                    $hfsecondary['300_/III'] = '/III';
                    $hfsecondary['350_/iii'] = '/iii';
                    $hfsecondary['400_/IV'] = '/IV';
                    $hfsecondary['400_/iv'] = '/iv';
                    $hfsecondary['500_/V'] = '/V';
                    $hfsecondary['600_/VI'] = '/VI';
                    $hfsecondary['650_/vi'] = '/vi';
                    $hfsecondary['700_/VII'] = '/VII';
                    break;
                case 'neapolitan':
                    $hfprimary['280_N'] = 'N';
                    $hfinvext['10_r'] = get_string('rootposition', 'qtype_musictheory');
                    $hfinvext['20_6'] = '6';
                    $hfinvext['30_64'] = '6/4';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    break;
                case 'aug6th':
                    $hfprimary['800_Gr'] = get_string('aug6thgr', 'qtype_musictheory');
                    $hfprimary['800_It'] = get_string('aug6thit', 'qtype_musictheory');
                    $hfprimary['800_Fr'] = get_string('aug6thfr', 'qtype_musictheory');
                    $hfinvext['10_r'] = get_string('rootposition', 'qtype_musictheory');
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    break;
                case 'extendeddom':
                    $hfprimary['500_V'] = 'V';
                    $hfinvext['80_9'] = '9';
                    $hfinvext['85_11'] = '11';
                    $hfinvext['90_13'] = '13';
                    $hfsecondary['100_none'] = get_string('nosectonic', 'qtype_musictheory');
                    break;
            }
        }

        $hfprimary2 = [];
        $hfprimary2[''] = get_string('selectanoption', 'qtype_musictheory');
        $hfinvext2 = [];
        $hfinvext2[''] = get_string('selectanoption', 'qtype_musictheory');
        $hfsecondary2 = [];
        $hfsecondary2[''] = get_string('selectanoption', 'qtype_musictheory');

        ksort($hfprimary);
        foreach ($hfprimary as $key => $value) {
            $hfprimary2[substr($key, 4)] = $value;
        }

        ksort($hfinvext);
        foreach ($hfinvext as $key => $value) {
            $hfinvext2[substr($key, 3)] = $value;
        }

        ksort($hfsecondary);
        foreach ($hfsecondary as $key => $value) {
            $hfsecondary2[substr($key, 4)] = $value;
        }

        return [
            'hfprimary'   => $hfprimary2,
            'hfinvext'    => $hfinvext2,
            'hfsecondary' => $hfsecondary2,
        ];
    }
}
