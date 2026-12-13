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
 * Reconstructs missing music theory question option rows.
 *
 * Old/imported questions can lose their qtype_musictheory row (for example if
 * the plugin table was recreated). This class rebuilds the option rows from data
 * that still exists in the database: attempt state (_var_optionsxml), the
 * question text / attempt question summary, and attempt right answers.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\local;


/**
 * Reconstructs missing music theory question option rows.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class repairer {
    /** @var \qtype_musictheory */
    private $qtype;

    /**
     * Constructor.
     */
    public function __construct() {
        global $CFG;
        require_once($CFG->dirroot . '/question/engine/lib.php');
        require_once($CFG->dirroot . '/question/type/questiontypebase.php');
        require_once($CFG->dirroot . '/question/type/questionbase.php');
        require_once($CFG->dirroot . '/question/type/rendererbase.php');
        require_once($CFG->dirroot . '/question/type/musictheory/question.php');
        require_once($CFG->dirroot . '/question/type/musictheory/questiontype.php');
        $this->qtype = new \qtype_musictheory();
    }

    /**
     * Returns music theory questions that have no qtype_musictheory row.
     *
     * @param int $onlyquestion Restrict to one question id (0 = all).
     * @return array
     */
    public function get_orphans(int $onlyquestion = 0): array {
        global $DB;
        $sql = "SELECT q.id, q.name, q.questiontext
                  FROM {question} q
             LEFT JOIN {qtype_musictheory} m ON m.questionid = q.id
                 WHERE q.qtype = :qtype AND m.id IS NULL";
        $params = ['qtype' => 'musictheory'];
        if ($onlyquestion) {
            $sql .= " AND q.id = :qid";
            $params['qid'] = $onlyquestion;
        }
        $sql .= " ORDER BY q.id";
        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Analyses a question and proposes a reconstruction.
     *
     * @param \stdClass $question
     * @return array {questionid, name, subtype, props, confidence, notes, exactxml}
     */
    public function analyse(\stdClass $question): array {
        $questionid = (int) $question->id;
        $exactxml = self::attempt_value($questionid, '_var_optionsxml');
        $exacttext = self::attempt_value($questionid, '_var_questiontext');
        $summary = self::attempt_summary($questionid);
        $attemptcount = self::attempt_count($questionid);

        $raw = (string) $question->questiontext;
        if (trim($raw) === '' && $exacttext !== null) {
            $raw = $exacttext;
        }
        if (trim($raw) === '' && $summary !== null) {
            $raw = (string) $summary->questionsummary;
        }
        [$plain, $bold] = self::text($raw);

        $subtype = null;
        $props = [];
        $confidence = 'unrecoverable';
        $notes = [];

        if ($exactxml !== null) {
            $name = self::xml_first_child($exactxml);
            if ($name !== null && subtype_registry::exists($name)) {
                $subtype = $name;
                $confidence = 'high';
                $notes[] = get_string('repair_source_attempt', 'qtype_musictheory');
            }
        }

        $contenttext = trim($plain . ' ' . (string) $question->name);
        if ($subtype === null && $contenttext !== '') {
            $inferred = trim($plain) !== '' ? self::infer_subtype($plain) : null;
            if ($inferred !== null) {
                $subtype = $inferred['subtype'];
                $result = self::props_for($subtype, $inferred['key'], $bold);
                $props = $result['props'];
                $confidence = $result['confidence'];
                if ($result['notes'] !== '') {
                    $notes[] = $result['notes'];
                }
            } else {
                // Teacher-written text (e.g. German) that does not use the
                // plugin's generated wording.
                $custom = self::infer_from_content($plain, (string) $question->name);
                if ($custom !== null) {
                    $subtype = $custom['subtype'];
                    $props = $custom['props'];
                    $confidence = $custom['confidence'];
                    if ($custom['notes'] !== '') {
                        $notes[] = $custom['notes'];
                    }
                } else if (trim($plain) !== '') {
                    $inferred = self::infer_from_bold($plain, $bold);
                    if ($inferred !== null) {
                        $subtype = $inferred['subtype'];
                        $result = self::props_for($subtype, $inferred['key'], $bold);
                        $props = $result['props'];
                        $confidence = $result['confidence'];
                        if ($result['notes'] !== '') {
                            $notes[] = $result['notes'];
                        }
                    }
                }
            }
        }

        if ($subtype === null) {
            $notes[] = trim($plain) === ''
                    ? get_string('repair_no_text', 'qtype_musictheory')
                    : get_string('repair_unrecognised_text', 'qtype_musictheory');
        }

        return [
            'questionid' => $questionid,
            'name' => $question->name,
            'subtype' => $subtype,
            'props' => $props,
            'confidence' => $confidence,
            'notes' => $notes,
            'exactxml' => $exactxml,
            'textsnippet' => \core_text::substr($plain, 0, 160),
            'attemptcount' => $attemptcount,
        ];
    }

    /**
     * Writes the reconstructed option row for a question.
     *
     * @param \stdClass $question
     * @param array $analysis The result of {@see analyse()}.
     * @return bool Whether a row was written.
     */
    public function write(\stdClass $question, array $analysis): bool {
        global $DB;
        if (empty($analysis['subtype']) || $analysis['confidence'] === 'unrecoverable') {
            return false;
        }
        if ($DB->record_exists('qtype_musictheory', ['questionid' => $question->id])) {
            return false;
        }
        $row = $this->build_row($analysis['subtype'], $analysis['props'], $analysis['exactxml']);
        $row->questionid = (int) $question->id;
        $DB->insert_record('qtype_musictheory', $row);
        return true;
    }

    /**
     * Builds an option row object.
     *
     * @param string $subtype
     * @param array $props
     * @param string|null $exactxml
     * @return \stdClass
     */
    public function build_row(string $subtype, array $props, ?string $exactxml = null): \stdClass {
        $temp = new \stdClass();
        $this->qtype->set_default_options($temp);
        foreach ($props as $name => $value) {
            $temp->$name = $value;
        }
        $temp->musictheory_musicqtype = $subtype;

        $israndom = (strpos($subtype, 'random') !== false);
        if ($exactxml !== null) {
            $optionsxml = $exactxml;
        } else if ($israndom) {
            $optionsxml = $this->qtype->get_randomoptions_xml($temp, $subtype);
        } else {
            // Aural subtypes reuse the notation base options XML structure.
            $xmltype = subtype_registry::get_xml_type($subtype);
            $optionsxml = $this->qtype->get_options_xml($temp, $xmltype);
        }

        $class = subtype_registry::get_question_class($subtype);
        $dummy = new $class(new \qtype_musictheory_strategy_all_or_nothing());
        $strategies = $dummy->get_supported_grading_strategies();
        $strategy = isset($strategies[0]) ? $strategies[0] : 'qtype_musictheory_strategy_all_or_nothing';

        $row = new \stdClass();
        $row->musictheory_musicqtype = $subtype;
        $row->musictheory_gradingstrategy = $strategy;
        $row->musictheory_optionsxml = $israndom ? null : $optionsxml;
        $row->musictheory_randomoptionsxml = $israndom ? $optionsxml : null;
        $row->musictheory_reference = $temp->musictheory_reference;
        $row->musictheory_replaylimit = $temp->musictheory_replaylimit;
        $row->musictheory_tempo = $temp->musictheory_tempo;
        $row->musictheory_instrument = $temp->musictheory_instrument;
        $row->musictheory_playanswer = $temp->musictheory_playanswer;
        $row->musictheory_studentinstrument = $temp->musictheory_studentinstrument;
        $row->musictheory_metronome = $temp->musictheory_metronome;
        $row->musictheory_intervalplayback = $temp->musictheory_intervalplayback;
        $row->musictheory_notenaming = (string) ($temp->musictheory_notenaming ?? '');
        $row->musictheory_keyboardinput = (int) ($temp->musictheory_keyboardinput ?? 0);
        return $row;
    }

    /**
     * Returns the languages to try when matching generated question text.
     *
     * @return string[]
     */
    private static function langs(): array {
        $langs = array_keys(get_string_manager()->get_list_of_translations());
        $langs[] = current_language();
        $langs[] = 'en';
        return array_values(array_unique(array_filter($langs)));
    }

    /**
     * Returns a plugin string in a specific language.
     *
     * @param string $identifier
     * @param string|null $lang
     * @return string
     */
    private static function lang(string $identifier, ?string $lang = null): string {
        return (string) get_string_manager()->get_string(
            $identifier,
            'qtype_musictheory',
            null,
            $lang === null ? 'en' : $lang
        );
    }

    /**
     * Returns all available (normalised) variants of a plugin string across
     * installed languages.
     *
     * @param string $identifier
     * @return string[]
     */
    private static function lang_variants(string $identifier): array {
        $variants = [];
        foreach (self::langs() as $lang) {
            $value = self::normalise(self::lang($identifier, $lang));
            if ($value !== '') {
                $variants[$value] = true;
            }
        }
        return array_keys($variants);
    }

    /**
     * Normalises HTML/text for comparison.
     *
     * @param string $value
     * @return string
     */
    private static function normalise(string $value): string {
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $value));
    }

    /**
     * Extracts plain text and the first <b>…</b> content.
     *
     * @param string $raw
     * @return array [plain, bold]
     */
    private static function text(string $raw): array {
        $plain = self::normalise($raw);
        $bold = '';
        if (preg_match('/<b>(.*?)<\/b>/is', $raw, $matches)) {
            $bold = self::normalise($matches[1]);
        }
        return [$plain, $bold];
    }

    /**
     * Parses a displayed note ("C", "C♯", "C♯4").
     *
     * @param string $text
     * @return array|null
     */
    private static function note(string $text): ?array {
        $accmap = ['♯' => '#', '♭♭' => 'bb', '♭' => 'b', '♮' => 'n', 'x' => 'x'];
        if (!preg_match('/^([A-G])(♭♭|♯|♭|♮|x)?(\d)?$/u', trim($text), $matches)) {
            return null;
        }
        $symbol = isset($matches[2]) ? $matches[2] : '';
        $accidental = $symbol !== '' && isset($accmap[$symbol]) ? $accmap[$symbol] : 'n';
        $register = isset($matches[3]) && $matches[3] !== '' ? (int) $matches[3] : null;
        return ['letter' => $matches[1], 'accidental' => $accidental, 'register' => $register];
    }

    /**
     * Display string for a key/mode.
     *
     * @param string $keymode The stored key/mode code.
     * @param string $lang The language code.
     * @return string
     */
    private static function key_display(string $keymode, string $lang = 'en'): string {
        $keyindex = str_replace('#', 'sharp', $keymode);
        if (strpos($keyindex, 'M') !== false) {
            $keyindex = str_replace('M', 'major', $keyindex);
        } else {
            $keyindex = str_replace('m', 'minor', $keyindex);
        }
        return self::normalise(self::lang(strtolower($keyindex), $lang));
    }

    /**
     * Maps a displayed key back to a key/mode id.
     *
     * @param string $display
     * @return string|null
     */
    private static function keymode(string $display): ?string {
        $display = \core_text::strtolower(trim($display));
        $majors = ['Cn', 'Gn', 'Dn', 'An', 'En', 'Bn', 'F#', 'C#', 'Fn', 'Bb', 'Eb', 'Ab', 'Db', 'Gb', 'Cb'];
        $minors = ['An', 'En', 'Bn', 'F#', 'C#', 'G#', 'D#', 'A#', 'Dn', 'Gn', 'Cn', 'Fn', 'Bb', 'Eb', 'Ab'];
        foreach (self::langs() as $lang) {
            foreach ($majors as $tonic) {
                if (\core_text::strtolower(self::key_display($tonic . 'M', $lang)) === $display) {
                    return $tonic . 'M';
                }
            }
            foreach ($minors as $tonic) {
                if (\core_text::strtolower(self::key_display($tonic . 'm', $lang)) === $display) {
                    return $tonic . 'm';
                }
            }
        }
        return null;
    }

    /**
     * Maps a displayed scale type to the internal value.
     *
     * @param string $display
     * @return string|null
     */
    private static function scaletype(string $display): ?string {
        $map = [
            'scaletype_major' => 'major',
            'scaletype_natural' => 'natural',
            'scaletype_harmonic' => 'harmonic',
            'scaletype_melodic' => 'melodic',
        ];
        $display = \core_text::strtolower(trim($display));
        foreach ($map as $stringid => $value) {
            foreach (self::lang_variants($stringid) as $label) {
                if (\core_text::strtolower($label) === $display) {
                    return $value;
                }
            }
        }
        return null;
    }

    /**
     * Maps a displayed chord quality to the internal value.
     *
     * @param string $display
     * @return string|null
     */
    private static function chordquality(string $display): ?string {
        $map = [
            'major' => 'major',
            'minor' => 'minor',
            'augmented' => 'augmented',
            'diminished' => 'diminished',
        ];
        $display = \core_text::strtolower(trim($display));
        foreach ($map as $stringid => $value) {
            foreach (self::lang_variants($stringid) as $label) {
                if (\core_text::strtolower($label) === $display) {
                    return $value;
                }
            }
        }
        return null;
    }

    /**
     * Maps a displayed interval name to [quality, size].
     *
     * @param string $display
     * @return array|null
     */
    private static function interval(string $display): ?array {
        $display = \core_text::strtolower(trim($display));
        $qualities = ['maj' => 'M', 'min' => 'm', 'per' => 'P', 'aug' => 'A', 'dim' => 'd'];
        for ($size = 2; $size <= 13; $size++) {
            foreach ($qualities as $prefix => $quality) {
                foreach (self::lang_variants($prefix . $size) as $label) {
                    if (\core_text::strtolower($label) === $display) {
                        return [$quality, (string) $size];
                    }
                }
            }
        }
        return null;
    }

    /**
     * Infers the subtype from the generated question text.
     *
     * @param string $plain
     * @return array|null ['subtype', 'key']
     */
    private static function infer_subtype(string $plain): ?array {
        $keys = [
            'questiontext_note_aural_write' => 'note-aural-write',
            'questiontext_note_aural_identify' => 'note-aural-identify',
            'questiontext_note_write' => 'note-write',
            'questiontext_note_identify' => 'note-identify',
            'questiontext_keyboard_input' => 'keyboard-input',
            'questiontext_keysignature_write' => 'keysignature-write',
            'questiontext_keysignature_identify_major' => 'keysignature-identify',
            'questiontext_keysignature_identify_minor' => 'keysignature-identify',
            'questiontext_interval_write_above' => 'interval-write',
            'questiontext_interval_write_below' => 'interval-write',
            'questiontext_interval_identify' => 'interval-identify',
            'questiontext_scale_write_melodic' => 'scale-write',
            'questiontext_scale_write' => 'scale-write',
            'questiontext_scale_identify' => 'scale-identify',
            'questiontext_chordquality_write' => 'chordquality-write',
            'questiontext_chordquality_identify' => 'chordquality-identify',
            'questiontext_harmonicfunction_write' => 'harmonicfunction-write',
            'questiontext_harmonicfunction_identify' => 'harmonicfunction-identify',
            'questiontext_rhythm_write' => 'rhythm-write',
            'questiontext_melody_write' => 'melody-write',
            'questiontext_polyphony_write' => 'polyphony-write',
            'questiontext_chordprogression_write' => 'chordprogression-write',
        ];
        $plainlower = \core_text::strtolower($plain);
        $best = null;
        $bestlength = 0;
        foreach ($keys as $key => $subtype) {
            foreach (self::lang_variants($key) as $phrase) {
                if (
                    \core_text::strpos($plainlower, \core_text::strtolower($phrase)) !== false &&
                        \core_text::strlen($phrase) > $bestlength
                ) {
                    $best = ['subtype' => $subtype, 'key' => $key];
                    $bestlength = \core_text::strlen($phrase);
                }
            }
        }
        return $best;
    }

    /**
     * Infers the subtype from the <b>…</b> content when the surrounding text
     * could not be matched (e.g. an unknown/removed translation).
     *
     * @param string $plain
     * @param string $bold
     * @return array|null ['subtype', 'key']
     */
    private static function infer_from_bold(string $plain, string $bold): ?array {
        $bold = trim($bold);
        if ($bold === '') {
            return null;
        }
        $text = \core_text::strtolower($plain);

        // Root/tonic plus a quality/scale word.
        if (preg_match('/^([A-G])(♭♭|♯|♭|♮|x)?\s+(.+)$/u', $bold, $matches)) {
            $word = $matches[3];
            $ischord = self::chordquality($word) !== null;
            $isscale = self::scaletype($word) !== null;
            if ($ischord && $isscale) {
                // Ambiguous ("C Major" could be a chord or a scale); use keywords.
                if (preg_match('/(tonleiter|scale|escala|gamme|skala|scala)/u', $text)) {
                    return ['subtype' => 'scale-write', 'key' => ''];
                }
                if (preg_match('/(akkord|dreiklang|chord|accord|acorde|triad)/u', $text)) {
                    return ['subtype' => 'chordquality-write', 'key' => ''];
                }
                return null;
            }
            if ($ischord) {
                return ['subtype' => 'chordquality-write', 'key' => ''];
            }
            if ($isscale) {
                return ['subtype' => 'scale-write', 'key' => ''];
            }
        }

        // Harmonic functions use a key and function separated by a comma.
        if (strpos($bold, ',') !== false) {
            $parts = explode(',', $bold, 2);
            if (self::keymode($parts[0]) !== null) {
                return ['subtype' => 'harmonicfunction-write', 'key' => ''];
            }
        }

        // Key signature name.
        if (self::keymode($bold) !== null) {
            return ['subtype' => 'keysignature-write', 'key' => ''];
        }

        // Interval name.
        if (self::interval($bold) !== null) {
            return ['subtype' => 'interval-write', 'key' => ''];
        }

        // A bare note.
        if (self::note($bold) !== null) {
            return ['subtype' => 'note-write', 'key' => ''];
        }

        return null;
    }

    /**
     * Infers subtype and parameters from teacher-written question text and name
     * (for example German free-text questions), which do not use the plugin's
     * generated wording.
     *
     * @param string $plain
     * @param string $name
     * @return array|null ['subtype','props','confidence','notes']
     */
    private static function infer_from_content(string $plain, string $name): ?array {
        $text = trim($plain . ' ' . $name);
        $lower = \core_text::strtolower($text);
        if ($lower === '') {
            return null;
        }
        $key = self::detect_key($text);
        if ($key === null) {
            return null;
        }
        $clef = self::detect_clef($text);
        $keymode = $key['keymode'];
        $iswrite = (bool) preg_match('/(setz|notier|schreib|bilde|trage|enter|write|notate|place|draw)/u', $lower);
        $isidentify = (bool) preg_match('/(bestimm|benenn|identify|determine|welche|which|nenne|name)/u', $lower);

        // Harmonic function / chord on a scale degree. Checked before the key
        // signature branch because such text also mentions "Tonart".
        if (
            preg_match(
                '/(dreiklang|akkord|stufe|funktion|tonika|dominante|subdominante|triad|chord|degree)/u',
                $lower
            )
        ) {
            $primary = self::detect_function($text);
            $props = [
                'musictheory_clef' => $clef,
                'musictheory_keymode' => $keymode,
                'musictheory_displaykeysignature' => 1,
                'musictheory_hfprimary' => $primary !== null ? $primary : 'I',
                'musictheory_hfinvext' => '',
                'musictheory_hfsecondary' => '',
            ];
            $notes = $primary !== null ? get_string('repair_function_from_text', 'qtype_musictheory')
                    : get_string('repair_function_defaulted', 'qtype_musictheory');
            if ($isidentify && !$iswrite) {
                $props['musictheory_hfidentifyresponsetypes'] = self::hf_types();
                return ['subtype' => 'harmonicfunction-identify', 'props' => $props,
                        'confidence' => $primary !== null ? 'high' : 'tentative', 'notes' => $notes];
            }
            return ['subtype' => 'harmonicfunction-write', 'props' => $props,
                    'confidence' => $primary !== null ? 'high' : 'tentative', 'notes' => $notes];
        }

        // Key signature: explicit "Vorzeichen"/"key signature", or a "Tonart"
        // question with an identify verb.
        $iskeysig = preg_match('/(vorzeichen|key signature|armure|armadura|bezeichnung|kreuze)/u', $lower) ||
                (preg_match('/(tonart|tonality|key)/u', $lower) && $isidentify && !$iswrite);
        if ($iskeysig) {
            $subtype = ($isidentify && !$iswrite) ? 'keysignature-identify' : 'keysignature-write';
            return [
                'subtype' => $subtype,
                'props' => ['musictheory_clef' => $clef, 'musictheory_keymode' => $keymode],
                'confidence' => 'high',
                'notes' => get_string('repair_key_from_text', 'qtype_musictheory'),
            ];
        }

        return null;
    }

    /**
     * Detects a key/mode in teacher-written text (German and English forms).
     *
     * @param string $text
     * @return array|null ['keymode','tonic','mode']
     */
    private static function detect_key(string $text): ?array {
        // German forms such as E-Dur, Es-Dur, Fis-Dur, c-Moll and H-Dur.
        if (preg_match('/\b([A-H](?:is|es|s)?)\s*[- ]\s*(Dur|Moll)\b/iu', $text, $matches)) {
            $tonic = self::german_tonic($matches[1]);
            if ($tonic !== null) {
                $mode = (\core_text::strtolower($matches[2]) === 'dur') ? 'M' : 'm';
                return ['keymode' => $tonic . $mode, 'tonic' => $tonic, 'mode' => $mode];
            }
        }
        // English forms such as D major, E flat minor and F sharp major.
        if (preg_match('/\b([A-G])([#♯b♭]?)\s+(major|minor)\b/iu', $text, $matches)) {
            $acc = 'n';
            if ($matches[2] === '#' || $matches[2] === '♯') {
                $acc = '#';
            } else if ($matches[2] === 'b' || $matches[2] === '♭') {
                $acc = 'b';
            }
            $mode = (\core_text::strtolower($matches[3]) === 'major') ? 'M' : 'm';
            return ['keymode' => $matches[1] . $acc . $mode, 'tonic' => $matches[1] . $acc, 'mode' => $mode];
        }
        return null;
    }

    /**
     * Converts a German tonic name ("Es", "Fis", "H", "B", "c") to letter+accidental.
     *
     * @param string $token
     * @return string|null
     */
    private static function german_tonic(string $token): ?string {
        $token = trim($token);
        if ($token === '') {
            return null;
        }
        $first = strtoupper($token[0]);
        if (!in_array($first, ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'], true)) {
            return null;
        }
        $suffix = \core_text::strtolower(substr($token, 1));
        $letter = ($first === 'H') ? 'B' : $first;
        if ($suffix === '') {
            $acc = ($first === 'B') ? 'b' : 'n';
        } else if ($suffix === 'is') {
            $acc = '#';
        } else if ($suffix === 'es' || $suffix === 's') {
            $acc = 'b';
        } else {
            return null;
        }
        return $letter . $acc;
    }

    /**
     * Detects the clef mentioned in the text (defaults to treble).
     *
     * @param string $text
     * @return string
     */
    private static function detect_clef(string $text): string {
        $lower = \core_text::strtolower($text);
        foreach (['bassschlüssel', 'bass clef', 'bass-schlüssel'] as $needle) {
            if (strpos($lower, $needle) !== false) {
                return 'bass';
            }
        }
        foreach (['altschlüssel', 'alto clef', 'alt-schlüssel'] as $needle) {
            if (strpos($lower, $needle) !== false) {
                return 'alto';
            }
        }
        foreach (['tenorschlüssel', 'tenor clef', 'tenor-schlüssel'] as $needle) {
            if (strpos($lower, $needle) !== false) {
                return 'tenor';
            }
        }
        return 'treble';
    }

    /**
     * Detects a Roman numeral / function name in the text.
     *
     * @param string $text
     * @return string|null
     */
    private static function detect_function(string $text): ?string {
        if (preg_match('/\b(VII|VI|IV|V|III|II|I)\b/u', $text, $matches)) {
            return $matches[1];
        }
        $lower = \core_text::strtolower($text);
        $map = [
            'tonikaparallele' => 'vi',
            'dominantparallele' => 'iii',
            'subdominantparallele' => 'ii',
            'tonika' => 'I',
            'dominante' => 'V',
            'subdominante' => 'IV',
            'mediante' => 'III',
            'submediante' => 'VI',
            'leitton' => 'viio',
            'tonic' => 'I',
            'dominant' => 'V',
            'subdominant' => 'IV',
        ];
        foreach ($map as $word => $value) {
            if (strpos($lower, $word) !== false) {
                return $value;
            }
        }
        return null;
    }

    /**
     * Returns the full list of harmonic function types.
     *
     * @return string[]
     */
    private static function hf_types(): array {
        return [
            'diatonictriad', 'dom7th', 'nondom7th', 'leadingtone7thhalfdim', 'leadingtone7thfullydim',
            'secdomtriad', 'secdom7th', 'secnondomtriad', 'secnondom7th', 'seclttriad', 'seclthalfdim',
            'secltfullydim', 'neapolitan', 'aug6th', 'extendeddom',
        ];
    }

    /**
     * Reconstructs option properties for a subtype.
     *
     * @param string $subtype
     * @param string $key
     * @param string $bold
     * @return array
     */
    private static function props_for(string $subtype, string $key, string $bold): array {
        $props = [];
        $notes = [];

        switch ($subtype) {
            case 'note-write':
            case 'keyboard-input':
                $note = self::note($bold);
                if ($note === null) {
                    return ['props' => [], 'confidence' => 'unrecoverable',
                            'notes' => get_string('repair_note_unparsed', 'qtype_musictheory')];
                }
                $props['musictheory_clef'] = 'treble';
                $props['musictheory_givennoteletter'] = $note['letter'];
                $props['musictheory_givennoteaccidental'] = $note['accidental'];
                $props['musictheory_givennoteregister'] = $note['register'] !== null ? $note['register'] : 4;
                $props['musictheory_includealterations'] = $note['accidental'] !== 'n' ? 1 : 0;
                $props['musictheory_considerregister'] = $note['register'] !== null ? 1 : 0;
                if ($subtype === 'keyboard-input') {
                    $props['musictheory_includestaticnote'] = 0;
                }
                return ['props' => $props, 'confidence' => 'high',
                        'notes' => get_string('repair_note_from_text', 'qtype_musictheory')];

            case 'chordquality-write':
                if (preg_match('/^([A-G])(♭♭|♯|♭|♮|x)?\s+(.+)$/u', $bold, $matches)) {
                    $quality = self::chordquality($matches[3]);
                    $note = self::note($matches[1] . (isset($matches[2]) ? $matches[2] : ''));
                    if ($quality !== null && $note !== null) {
                        $props['musictheory_clef'] = 'treble';
                        $props['musictheory_givennoteletter'] = $note['letter'];
                        $props['musictheory_givennoteaccidental'] = $note['accidental'];
                        $props['musictheory_chordquality'] = $quality;
                        return ['props' => $props, 'confidence' => 'high',
                                'notes' => get_string('repair_chord_from_text', 'qtype_musictheory')];
                    }
                }
                break;

            case 'scale-write':
                if (preg_match('/^([A-G])(♭♭|♯|♭|♮|x)?\s+(.+)$/u', $bold, $matches)) {
                    $scaletype = self::scaletype($matches[3]);
                    $note = self::note($matches[1] . (isset($matches[2]) ? $matches[2] : ''));
                    if ($scaletype !== null && $note !== null) {
                        $props['musictheory_clef'] = 'treble';
                        $props['musictheory_givennoteletter'] = $note['letter'];
                        $props['musictheory_givennoteaccidental'] = $note['accidental'];
                        $props['musictheory_givennoteregister'] = 4;
                        $props['musictheory_scaletype'] = $scaletype;
                        $props['musictheory_displaykeysignature'] = 0;
                        return ['props' => $props, 'confidence' => 'high',
                                'notes' => get_string('repair_scale_from_text', 'qtype_musictheory')];
                    }
                }
                break;

            case 'keysignature-write':
                $keymode = self::keymode($bold);
                if ($keymode !== null) {
                    $props['musictheory_clef'] = 'treble';
                    $props['musictheory_keymode'] = $keymode;
                    return ['props' => $props, 'confidence' => 'high',
                            'notes' => get_string('repair_key_from_text', 'qtype_musictheory')];
                }
                break;

            case 'interval-write':
                $interval = self::interval($bold);
                $props['musictheory_clef'] = 'treble';
                $props['musictheory_direction'] = ($key === 'questiontext_interval_write_below') ? 'below' : 'above';
                $props['musictheory_givennoteletter'] = 'C';
                $props['musictheory_givennoteaccidental'] = 'n';
                $props['musictheory_givennoteregister'] = 4;
                if ($interval !== null) {
                    $props['musictheory_quality'] = $interval[0];
                    $props['musictheory_size'] = $interval[1];
                    $notes[] = get_string('repair_interval_from_text', 'qtype_musictheory');
                } else {
                    $notes[] = get_string('repair_interval_defaulted', 'qtype_musictheory');
                }
                $notes[] = get_string('repair_givennote_defaulted', 'qtype_musictheory');
                return ['props' => $props, 'confidence' => 'tentative', 'notes' => implode('; ', $notes)];

            case 'harmonicfunction-write':
                $parts = explode(',', $bold, 2);
                $keymode = isset($parts[0]) ? self::keymode($parts[0]) : null;
                $props['musictheory_clef'] = 'treble';
                $props['musictheory_keymode'] = $keymode !== null ? $keymode : 'CnM';
                $props['musictheory_hfprimary'] = 'I';
                $props['musictheory_hfinvext'] = '';
                $props['musictheory_hfsecondary'] = '';
                $props['musictheory_displaykeysignature'] = 0;
                $notes[] = $keymode !== null ? get_string('repair_key_from_text', 'qtype_musictheory')
                        : get_string('repair_key_defaulted', 'qtype_musictheory');
                $notes[] = get_string('repair_function_defaulted', 'qtype_musictheory');
                return ['props' => $props, 'confidence' => 'tentative', 'notes' => implode('; ', $notes)];

            case 'note-identify':
            case 'keysignature-identify':
            case 'interval-identify':
            case 'scale-identify':
            case 'chordquality-identify':
            case 'harmonicfunction-identify':
                $props['musictheory_clef'] = 'treble';
                $props['musictheory_givennoteletter'] = 'C';
                $props['musictheory_givennoteaccidental'] = 'n';
                $props['musictheory_givennoteregister'] = 4;
                $props['musictheory_direction'] = 'above';
                $props['musictheory_keymode'] = 'CnM';
                $props['musictheory_quality'] = 'P';
                $props['musictheory_size'] = '5';
                $props['musictheory_scaletype'] = 'major';
                $props['musictheory_chordquality'] = 'major';
                $props['musictheory_hfprimary'] = 'I';
                $props['musictheory_hfinvext'] = '';
                $props['musictheory_hfsecondary'] = '';
                $props['musictheory_displaykeysignature'] = 0;
                $props['musictheory_considerregister'] = 0;
                $props['musictheory_includealterations'] = 0;
                $props['musictheory_possiblescalesinresponse'] = ['major', 'natural', 'harmonic', 'melodic'];
                $props['musictheory_hfidentifyresponsetypes'] = [
                    'diatonictriad', 'dom7th', 'nondom7th', 'leadingtone7thhalfdim', 'leadingtone7thfullydim',
                    'secdomtriad', 'secdom7th', 'secnondomtriad', 'secnondom7th', 'seclttriad', 'seclthalfdim',
                    'secltfullydim', 'neapolitan', 'aug6th', 'extendeddom',
                ];
                return ['props' => $props, 'confidence' => 'tentative',
                        'notes' => get_string('repair_prompt_defaulted', 'qtype_musictheory')];
        }

        return ['props' => [], 'confidence' => 'unrecoverable',
                'notes' => get_string('repair_unrecoverable', 'qtype_musictheory')];
    }

    /**
     * Returns a stored attempt value for a question.
     *
     * @param int $questionid
     * @param string $name
     * @return string|null
     */
    private static function attempt_value(int $questionid, string $name): ?string {
        global $DB;
        $sql = "SELECT d.value
                  FROM {question_attempt_step_data} d
                  JOIN {question_attempt_steps} s ON s.id = d.attemptstepid
                  JOIN {question_attempts} a ON a.id = s.questionattemptid
                 WHERE a.questionid = :qid AND d.name = :name
                       AND d.value IS NOT NULL AND d.value <> ''
              ORDER BY d.id DESC";
        $value = $DB->get_field_sql($sql, ['qid' => $questionid, 'name' => $name]);
        return $value === false ? null : (string) $value;
    }

    /**
     * Returns the latest attempt summary / right answer for a question.
     *
     * @param int $questionid
     * @return \stdClass|null
     */
    private static function attempt_summary(int $questionid): ?\stdClass {
        global $DB;
        $sql = "SELECT questionsummary, rightanswer
                  FROM {question_attempts}
                 WHERE questionid = :qid
              ORDER BY id DESC";
        $record = $DB->get_record_sql($sql, ['qid' => $questionid]);
        return $record === false ? null : $record;
    }

    /**
     * Returns the number of attempts recorded for a question.
     *
     * @param int $questionid
     * @return int
     */
    private static function attempt_count(int $questionid): int {
        global $DB;
        return $DB->count_records('question_attempts', ['questionid' => $questionid]);
    }

    /**
     * Returns the first child element name of an XML string.
     *
     * @param string $xml
     * @return string|null
     */
    private static function xml_first_child(string $xml): ?string {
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
}
