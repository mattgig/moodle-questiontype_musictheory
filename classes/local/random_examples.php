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
 * Custom example handling for random music theory questions.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory\local;


/**
 * Parses, validates and applies teacher-supplied random question examples.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class random_examples {
    /** @var array Maps random subtypes to their example syntax family. */
    private const FAMILIES = [
        'note-write-random' => 'note',
        'note-identify-random' => 'note',
        'keyboard-input-random' => 'keyboard',
        'keysignature-write-random' => 'keysignature',
        'keysignature-identify-random' => 'keysignature',
        'interval-write-random' => 'interval',
        'interval-identify-random' => 'interval',
        'scale-write-random' => 'scale',
        'scale-identify-random' => 'scale',
        'chordquality-write-random' => 'chordquality',
        'chordquality-identify-random' => 'chordquality',
        'harmonicfunction-write-random' => 'harmonicfunction',
        'harmonicfunction-identify-random' => 'harmonicfunction',
        'rhythm-write-random' => 'rhythm',
        'melody-write-random' => 'melody',
        'chordprogression-write-random' => 'chordprogression',
        'polyphony-write-random' => 'polyphony',
    ];

    /** @var array Maps random subtypes to help string keys. */
    private const HELP_KEYS = [
        'note-write-random' => 'note',
        'note-identify-random' => 'note',
        'keyboard-input-random' => 'keyboard',
        'keysignature-write-random' => 'keysignature',
        'keysignature-identify-random' => 'keysignature',
        'interval-write-random' => 'interval',
        'interval-identify-random' => 'interval',
        'scale-write-random' => 'scale',
        'scale-identify-random' => 'scaleidentify',
        'chordquality-write-random' => 'chordquality',
        'chordquality-identify-random' => 'chordquality',
        'harmonicfunction-write-random' => 'harmonicfunction',
        'harmonicfunction-identify-random' => 'harmonicfunctionidentify',
        'rhythm-write-random' => 'rhythm',
        'melody-write-random' => 'melody',
        'chordprogression-write-random' => 'chordprogression',
        'polyphony-write-random' => 'polyphony',
    ];

    /** @var string[] Clefs supported by staff-based questions. */
    private const STANDARD_CLEFS = ['treble', 'bass', 'alto', 'tenor'];

    /** @var string[] Clefs supported by note questions, including grand staff. */
    private const NOTE_CLEFS = ['treble', 'bass', 'alto', 'tenor', 'grandstaff'];

    /** @var string[] Supported scale type identifiers. */
    private const SCALE_TYPES = ['major', 'natural', 'harmonic', 'melodic'];

    /** @var array Chord quality identifiers mapped to chord symbols. */
    private const CHORD_QUALITIES = [
        'major' => 'M',
        'minor' => 'm',
        'augmented' => 'A',
        'diminished' => 'D',
    ];

    /**
     * Returns the non-empty stored lines, preserving comments for editing.
     *
     * @param mixed $raw
     * @return string[]
     */
    public static function stored_lines($raw): array {
        $lines = [];
        foreach (self::lines($raw) as $entry) {
            $lines[] = $entry['text'];
        }
        return $lines;
    }

    /**
     * Returns the selectable example lines, excluding blank and comment lines.
     *
     * @param mixed $raw
     * @return string[]
     */
    public static function example_lines($raw): array {
        $lines = [];
        foreach (self::lines($raw) as $entry) {
            if (!$entry['comment']) {
                $lines[] = $entry['text'];
            }
        }
        return $lines;
    }

    /**
     * Validates every selectable example line in the supplied text.
     *
     * @param string $subtype
     * @param mixed $raw
     * @param object|array $source Form data or a question definition.
     * @return string|null A localised error message, or null when valid.
     */
    public static function validate_text(string $subtype, $raw, $source): ?string {
        foreach (self::lines($raw) as $entry) {
            if ($entry['comment']) {
                continue;
            }
            $error = self::validate_line($subtype, $entry['text'], $source);
            if ($error !== null) {
                return get_string(
                    'validationerror_randomexamples_line',
                    'qtype_musictheory',
                    (object) ['line' => $entry['line'], 'message' => $error]
                );
            }
        }
        return null;
    }

    /**
     * Validates one example line.
     *
     * @param string $subtype
     * @param string $line
     * @param object|array $source Form data or a question definition.
     * @return string|null A localised error message, or null when valid.
     */
    public static function validate_line(string $subtype, string $line, $source): ?string {
        $result = self::normalise_line($subtype, $line, $source);
        return $result['error'];
    }

    /**
     * Returns the help identifier for a random subtype.
     *
     * @param string $subtype The random subtype.
     * @return string The help string identifier.
     */
    public static function help_identifier(string $subtype): string {
        return 'randomexamples_' . (self::HELP_KEYS[$subtype] ?? 'generic');
    }

    /**
     * Builds a valid example line for the current subtype and settings.
     *
     * @param string $subtype The random subtype.
     * @param object|array $source Form data or a question definition.
     * @param string[] $exclude Example lines that are already present.
     * @return string|null A valid example line, or null when none can be built.
     */
    public static function example_for(string $subtype, $source, array $exclude = []): ?string {
        if (!isset(self::FAMILIES[$subtype])) {
            return null;
        }
        $candidates = self::example_candidates($subtype, $source);
        $fallback = null;
        foreach ($candidates as $line) {
            if (self::validate_line($subtype, $line, $source) !== null) {
                continue;
            }
            if ($fallback === null) {
                $fallback = $line;
            }
            if (!in_array($line, $exclude, true)) {
                return $line;
            }
        }
        return $fallback;
    }

    /**
     * Builds candidate example lines for a random subtype.
     *
     * @param string $subtype The random subtype.
     * @param object|array $source Form data or a question definition.
     * @return string[]
     */
    private static function example_candidates(string $subtype, $source): array {
        switch (self::FAMILIES[$subtype]) {
            case 'note':
                return self::note_candidates($source);
            case 'keyboard':
                $note = self::include_alterations($source) ? 'C#4' : 'C4';
                return ['note=' . $note, 'note=C4'];
            case 'keysignature':
                return self::keysignature_candidates($source);
            case 'interval':
                return self::interval_candidates($source);
            case 'scale':
                return self::scale_candidates($subtype, $source);
            case 'chordquality':
                return self::chordquality_candidates($source);
            case 'harmonicfunction':
                return self::harmonicfunction_candidates($subtype, $source);
            case 'rhythm':
                return self::composition_candidates('rhythm', $subtype, $source);
            case 'melody':
                return self::composition_candidates('melody', $subtype, $source);
            case 'chordprogression':
                return self::composition_candidates('chordprogression', $subtype, $source);
            case 'polyphony':
                return self::composition_candidates('polyphony', $subtype, $source);
        }
        return [];
    }

    /**
     * Builds note example candidates.
     *
     * @param object|array $source
     * @return string[]
     */
    private static function note_candidates($source): array {
        $clef = self::first_option($source, 'musictheory_clef_random', self::NOTE_CLEFS, 'treble');
        $note = self::include_alterations($source) ? 'F#3' : 'C4';
        return [
            'clef=' . $clef . ' note=' . $note,
            'clef=treble note=' . $note,
            'clef=treble note=C4',
        ];
    }

    /**
     * Builds key signature example candidates.
     *
     * @param object|array $source
     * @return string[]
     */
    private static function keysignature_candidates($source): array {
        $clef = self::first_option($source, 'musictheory_clef_random', self::STANDARD_CLEFS, 'treble');
        $modes = self::option_list($source, 'musictheory_mode_random', ['M', 'm'], ['M', 'm']);
        $candidates = [];
        foreach ($modes as $mode) {
            $candidates[] = 'clef=' . $clef . ' key=' . ($mode === 'M' ? 'GnM' : 'Anm');
        }
        $candidates[] = 'clef=treble key=GnM';
        return $candidates;
    }

    /**
     * Builds interval example candidates.
     *
     * @param object|array $source
     * @return string[]
     */
    private static function interval_candidates($source): array {
        $clef = self::first_option($source, 'musictheory_clef_random', self::STANDARD_CLEFS, 'treble');
        $direction = self::first_option(
            $source,
            'musictheory_direction_random',
            ['above', 'below'],
            'above'
        );
        $qualities = self::option_list(
            $source,
            'musictheory_quality_random',
            ['M', 'm', 'P', 'A', 'D'],
            ['M', 'm', 'P', 'A', 'D']
        );
        $sizes = self::option_list(
            $source,
            'musictheory_size_random',
            array_map('strval', range(2, 13)),
            array_map('strval', range(2, 13))
        );
        $combo = self::first_interval_combo($qualities, $sizes);
        if ($combo === null) {
            $combo = ['quality' => 'P', 'size' => '5'];
        }
        $given = \qtype_musictheory_randomiser::get_random_interval_givennote(
            $clef,
            $combo['quality'],
            $combo['size'],
            $direction,
            false
        );
        $note = $given->getLetter() . $given->getAccidental() . $given->getRegister();
        $candidates = [sprintf(
            'clef=%s direction=%s quality=%s size=%s note=%s',
            $clef,
            $direction,
            $combo['quality'],
            $combo['size'],
            $note
        )];
        $candidates[] = 'clef=treble direction=above quality=P size=5 note=C4';
        return $candidates;
    }

    /**
     * Builds scale example candidates.
     *
     * @param string $subtype
     * @param object|array $source
     * @return string[]
     */
    private static function scale_candidates(string $subtype, $source): array {
        $clef = self::first_option($source, 'musictheory_clef_random', self::STANDARD_CLEFS, 'treble');
        if ($subtype === 'scale-identify-random') {
            $types = self::option_list(
                $source,
                'musictheory_possiblescalesinresponse',
                self::SCALE_TYPES,
                self::SCALE_TYPES
            );
            if (empty($types)) {
                $types = form_options::normalise_scale_responses(
                    self::value($source, 'musictheory_possiblescalesinresponse', [])
                );
            }
        } else {
            $types = self::option_list($source, 'musictheory_scaletype_random', self::SCALE_TYPES, self::SCALE_TYPES);
        }
        if (empty($types)) {
            $types = ['major'];
        }
        $candidates = [];
        foreach ($types as $scaletype) {
            $mode = $scaletype === 'major' ? 'M' : 'm';
            $tonic = \qtype_musictheory_randomiser::get_random_scale_tonic($mode, $clef, false, $scaletype, false);
            $note = $tonic->getLetter() . $tonic->getAccidental() . $tonic->getRegister();
            $candidates[] = 'clef=' . $clef . ' tonic=' . $note . ' scaletype=' . $scaletype;
        }
        $candidates[] = 'clef=treble tonic=C4 scaletype=major';
        return $candidates;
    }

    /**
     * Builds chord quality example candidates.
     *
     * @param object|array $source
     * @return string[]
     */
    private static function chordquality_candidates($source): array {
        $clef = self::first_option($source, 'musictheory_clef_random', self::STANDARD_CLEFS, 'treble');
        $quality = self::first_option(
            $source,
            'musictheory_chordquality_random',
            array_keys(self::CHORD_QUALITIES),
            'major'
        );
        return [
            'clef=' . $clef . ' root=C quality=' . $quality,
            'clef=treble root=C quality=major',
        ];
    }

    /**
     * Builds harmonic function example candidates.
     *
     * @param string $subtype
     * @param object|array $source
     * @return string[]
     */
    private static function harmonicfunction_candidates(string $subtype, $source): array {
        $clef = self::first_option($source, 'musictheory_clef_random', self::STANDARD_CLEFS, 'treble');
        $modes = self::option_list($source, 'musictheory_mode_random', ['M', 'm'], ['M', 'm']);
        $types = self::option_list(
            $source,
            'musictheory_harmonicfunctiontype_random',
            self::harmonicfunction_types(),
            ['diatonictriad']
        );
        if ($subtype === 'harmonicfunction-identify-random' && empty($types)) {
            return [];
        }
        if (empty($types)) {
            $types = ['diatonictriad'];
        }
        $candidates = [];
        foreach ($types as $type) {
            if (!in_array($type, self::harmonicfunction_types(), true)) {
                continue;
            }
            $generated = \qtype_musictheory_randomiser::get_random_key_and_harmonicfunction(
                $type,
                $modes,
                false,
                false
            );
            $hf = $generated['harmonicfunction'];
            $candidates[] = 'clef=' . $clef . ' key=' . $generated['keymode'] . ' hf=' .
                    $hf['primary'] . $hf['invext'] . $hf['secondary'];
        }
        $candidates[] = 'clef=treble key=CnM hf=I';
        return $candidates;
    }

    /**
     * Returns the supported harmonic function random type identifiers.
     *
     * @return string[]
     */
    private static function harmonicfunction_types(): array {
        return [
            'diatonictriad',
            'dom7th',
            'nondom7th',
            'leadingtone7thhalfdim',
            'leadingtone7thfullydim',
            'secdomtriad',
            'secdom7th',
            'secnondomtriad',
            'secnondom7th',
            'seclttriad',
            'seclthalfdim',
            'secltfullydim',
            'neapolitan',
            'aug6th',
            'extendeddom',
        ];
    }

    /**
     * Builds composition example candidates using the configured generators.
     *
     * @param string $type The composition generator type.
     * @param string $subtype The random subtype.
     * @param object|array $source
     * @return string[]
     */
    private static function composition_candidates(string $type, string $subtype, $source): array {
        $data = is_array($source) ? $source : (array) $source;
        $prefix = 'musictheory_' . $type;
        $timesig = (string) self::value($data, $prefix . 'timesig', '4/4');
        $measures = max(1, (int) self::value($data, $prefix . 'measures', 1));
        $clef = (string) self::value($data, 'musictheory_clef', 'treble');
        $options = composition::options_from_form($data, $type);
        switch ($type) {
            case 'rhythm':
                $material = composition::generate_rhythm($timesig, $measures, $options);
                break;
            case 'melody':
                $material = composition::generate_melody($timesig, $measures, $clef, $options);
                break;
            case 'chordprogression':
                $material = composition::generate_chord_progression($timesig, $measures, $clef, $options);
                break;
            default:
                $material = composition::generate_polyphony($timesig, $measures, $clef, $options);
                $material = str_replace("\n", '|', (string) $material);
                break;
        }
        return $material === null || $material === '' ? [] : [(string) $material];
    }

    /**
     * Returns the first allowed option selected in the source.
     *
     * @param object|array $source
     * @param string $key
     * @param string[] $allowed
     * @param string $default
     * @return string
     */
    private static function first_option($source, string $key, array $allowed, string $default): string {
        foreach (self::list_value($source, $key) as $value) {
            if (in_array($value, $allowed, true)) {
                return $value;
            }
        }
        return $default;
    }

    /**
     * Returns selected options that are present in the allowed list.
     *
     * @param object|array $source
     * @param string $key
     * @param string[] $allowed
     * @param string[] $default
     * @return string[]
     */
    private static function option_list($source, string $key, array $allowed, array $default): array {
        $selected = [];
        foreach (self::list_value($source, $key) as $value) {
            $value = (string) $value;
            if (in_array($value, $allowed, true)) {
                $selected[] = $value;
            }
        }
        return empty($selected) ? $default : $selected;
    }

    /**
     * Returns the first valid quality and size combination.
     *
     * @param string[] $qualities
     * @param string[] $sizes
     * @return array|null
     */
    private static function first_interval_combo(array $qualities, array $sizes): ?array {
        foreach ($qualities as $quality) {
            foreach ($sizes as $size) {
                if (\Interval::valid_interval($quality, (int) $size)) {
                    return ['quality' => $quality, 'size' => (string) $size];
                }
            }
        }
        return null;
    }

    /**
     * Selects a valid example and applies it to the question.
     *
     * @param object $question The random question definition.
     * @param string $subtype The random subtype.
     * @return bool True when an example was applied.
     */
    public static function apply($question, string $subtype): bool {
        $raw = isset($question->musictheory_randomexamples) ? $question->musictheory_randomexamples : '';
        $lines = self::example_lines($raw);
        if (empty($lines)) {
            return false;
        }

        $valid = [];
        foreach ($lines as $line) {
            $result = self::normalise_line($subtype, $line, $question);
            if ($result['error'] === null) {
                $valid[] = $result['properties'];
            }
        }
        if (empty($valid)) {
            return false;
        }

        $properties = \qtype_musictheory_randomiser::get_random_field($valid);
        foreach ($properties as $name => $value) {
            $question->$name = $value;
        }
        return true;
    }

    /**
     * Splits raw text into non-empty numbered lines.
     *
     * @param mixed $raw
     * @return array
     */
    private static function lines($raw): array {
        $result = [];
        $normalised = str_replace(["\r\n", "\r"], "\n", (string) $raw);
        foreach (explode("\n", $normalised) as $index => $line) {
            $text = trim($line);
            if ($text === '') {
                continue;
            }
            $result[] = [
                'line' => $index + 1,
                'text' => $text,
                'comment' => substr($text, 0, 1) === '#',
            ];
        }
        return $result;
    }

    /**
     * Normalises one example line into question properties.
     *
     * @param string $subtype
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_line(string $subtype, string $line, $source): array {
        if (!isset(self::FAMILIES[$subtype])) {
            return self::fail('invalidtype', $subtype);
        }
        switch (self::FAMILIES[$subtype]) {
            case 'note':
                return self::normalise_note($line, $source);
            case 'keyboard':
                return self::normalise_keyboard($line, $source);
            case 'keysignature':
                return self::normalise_keysignature($line);
            case 'interval':
                return self::normalise_interval($line);
            case 'scale':
                return self::normalise_scale($subtype, $line, $source);
            case 'chordquality':
                return self::normalise_chordquality($line);
            case 'harmonicfunction':
                return self::normalise_harmonicfunction($subtype, $line, $source);
            case 'rhythm':
                return self::normalise_rhythm($line, $source);
            case 'melody':
                return self::normalise_melody($line, $source);
            case 'chordprogression':
                return self::normalise_chordprogression($line, $source);
            case 'polyphony':
                return self::normalise_polyphony($line, $source);
        }
        return self::fail('invalidtype', $subtype);
    }

    /**
     * Normalises a note example.
     *
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_note(string $line, $source): array {
        [$fields, $error] = self::parse_key_values($line);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_fields($fields, ['clef', 'note'], []);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_clef($fields['clef'], self::NOTE_CLEFS);
        if ($error !== null) {
            return self::failmessage($error);
        }
        [$note, $error] = self::parse_note($fields['note']);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_note_for_question($note, $fields['note'], $fields['clef'], $source);
        if ($error !== null) {
            return self::failmessage($error);
        }
        return self::ok([
            'musictheory_clef' => $fields['clef'],
            'musictheory_givennoteletter' => $note->getLetter(),
            'musictheory_givennoteaccidental' => $note->getAccidental(),
            'musictheory_givennoteregister' => $note->getRegister(),
        ]);
    }

    /**
     * Normalises a keyboard input example.
     *
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_keyboard(string $line, $source): array {
        [$fields, $error] = self::parse_key_values($line);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_fields($fields, ['note'], []);
        if ($error !== null) {
            return self::failmessage($error);
        }
        [$note, $error] = self::parse_note($fields['note']);
        if ($error !== null) {
            return self::failmessage($error);
        }
        if (!self::include_alterations($source) && $note->getAccidental() !== 'n') {
            return self::fail('alteration', $fields['note']);
        }
        $pitch = $note->getPitchClassKeyboardRegister();
        $midi = ((int) $pitch['register'] + 1) * 12 + (int) $pitch['pitchclass'];
        if ($midi < 21 || $midi > 108) {
            return self::fail('noteoutsidekeyboard', $fields['note']);
        }
        return self::ok([
            'musictheory_givennoteletter' => $note->getLetter(),
            'musictheory_givennoteaccidental' => $note->getAccidental(),
            'musictheory_givennoteregister' => $note->getRegister(),
        ]);
    }

    /**
     * Normalises a key signature example.
     *
     * @param string $line
     * @return array
     */
    private static function normalise_keysignature(string $line): array {
        [$fields, $error] = self::parse_key_values($line);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_fields($fields, ['clef', 'key'], []);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_clef($fields['clef'], self::STANDARD_CLEFS);
        if ($error !== null) {
            return self::failmessage($error);
        }
        [, $error] = self::parse_key_mode($fields['key']);
        if ($error !== null) {
            return self::failmessage($error);
        }
        return self::ok([
            'musictheory_clef' => $fields['clef'],
            'musictheory_keymode' => $fields['key'],
        ]);
    }

    /**
     * Normalises an interval example.
     *
     * @param string $line
     * @return array
     */
    private static function normalise_interval(string $line): array {
        [$fields, $error] = self::parse_key_values($line);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_fields($fields, ['clef', 'direction', 'quality', 'size', 'note'], []);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_clef($fields['clef'], self::STANDARD_CLEFS);
        if ($error !== null) {
            return self::failmessage($error);
        }
        if (!in_array($fields['direction'], ['above', 'below'], true)) {
            return self::fail('invaliddirection', $fields['direction']);
        }
        if (!in_array($fields['quality'], ['M', 'm', 'P', 'A', 'D'], true)) {
            return self::fail('invalidinterval', $fields['quality'] . '/' . $fields['size']);
        }
        if (!preg_match('/^(?:[1-9]|1[0-3])$/', $fields['size'])) {
            return self::fail('invalidinterval', $fields['quality'] . '/' . $fields['size']);
        }
        $size = (int) $fields['size'];
        if (!\Interval::valid_interval($fields['quality'], $size)) {
            return self::fail('invalidinterval', $fields['quality'] . '/' . $fields['size']);
        }
        [$given, $error] = self::parse_note($fields['note']);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $direction = $fields['direction'] === 'above' ? '+' : '-';
        $interval = new \Interval($direction, $fields['quality'], $size);
        $target = $given->getNoteFromInterval($interval);
        if ($target === null) {
            return self::fail('intervalbuild', (object) [
                'interval' => $fields['quality'] . '/' . $fields['size'],
                'direction' => $fields['direction'],
                'note' => $fields['note'],
            ]);
        }
        if (!self::note_fits_clef($fields['clef'], $given) || !self::note_fits_clef($fields['clef'], $target)) {
            return self::fail('intervalstaff', $fields['quality'] . '/' . $fields['size']);
        }
        return self::ok([
            'musictheory_clef' => $fields['clef'],
            'musictheory_direction' => $fields['direction'],
            'musictheory_quality' => $fields['quality'],
            'musictheory_size' => $fields['size'],
            'musictheory_givennoteletter' => $given->getLetter(),
            'musictheory_givennoteaccidental' => $given->getAccidental(),
            'musictheory_givennoteregister' => $given->getRegister(),
        ]);
    }

    /**
     * Normalises a scale example.
     *
     * @param string $subtype
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_scale(string $subtype, string $line, $source): array {
        [$fields, $error] = self::parse_key_values($line);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_fields($fields, ['clef', 'tonic', 'scaletype'], []);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_clef($fields['clef'], self::STANDARD_CLEFS);
        if ($error !== null) {
            return self::failmessage($error);
        }
        if (!in_array($fields['scaletype'], self::SCALE_TYPES, true)) {
            return self::fail('invalidscaletype', $fields['scaletype']);
        }
        [$tonic, $error] = self::parse_note($fields['tonic']);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $mode = $fields['scaletype'] === 'major' ? 'M' : 'm';
        $comparison = new \Note($tonic->getLetter(), $tonic->getAccidental(), 4);
        $validtonic = false;
        foreach (\Tonality::getValidKeys($mode) as $tonality) {
            if ($comparison->equals($tonality->getTonic(), false)) {
                $validtonic = true;
                break;
            }
        }
        if (!$validtonic) {
            return self::fail('scaletonic', $fields['tonic']);
        }
        $top = $tonic->getNoteFromInterval(new \Interval('+', 'P', 8));
        if (
            $top === null ||
                !self::note_fits_clef($fields['clef'], $tonic) ||
                !self::note_fits_clef($fields['clef'], $top)
        ) {
            return self::fail('scalestaff', $fields['tonic']);
        }
        if ($subtype === 'scale-identify-random') {
            $responses = self::list_value($source, 'musictheory_possiblescalesinresponse');
            $responses = form_options::normalise_scale_responses($responses);
            if (!in_array($fields['scaletype'], $responses, true)) {
                return self::fail('scaleresponse', $fields['scaletype']);
            }
        }
        return self::ok([
            'musictheory_clef' => $fields['clef'],
            'musictheory_scaletype' => $fields['scaletype'],
            'musictheory_givennoteletter' => $tonic->getLetter(),
            'musictheory_givennoteaccidental' => $tonic->getAccidental(),
            'musictheory_givennoteregister' => $tonic->getRegister(),
        ]);
    }

    /**
     * Normalises a chord quality example.
     *
     * @param string $line
     * @return array
     */
    private static function normalise_chordquality(string $line): array {
        [$fields, $error] = self::parse_key_values($line);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_fields($fields, ['clef', 'root', 'quality'], []);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_clef($fields['clef'], self::STANDARD_CLEFS);
        if ($error !== null) {
            return self::failmessage($error);
        }
        if (!isset(self::CHORD_QUALITIES[$fields['quality']])) {
            return self::fail('invalidchordquality', $fields['quality']);
        }
        [$pitch, $error] = self::parse_pitch($fields['root']);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $root = new \Note($pitch['letter'], $pitch['accidental'], 4);
        $chord = new \Chord($root, self::CHORD_QUALITIES[$fields['quality']], 0);
        for ($i = 1; $i < $chord->getNumNotes(); $i++) {
            if ($chord->getChordFactor(1 + ($i * 2)) === null) {
                return self::fail('chord', $fields['root'] . ' ' . $fields['quality']);
            }
        }
        return self::ok([
            'musictheory_clef' => $fields['clef'],
            'musictheory_chordquality' => $fields['quality'],
            'musictheory_givennoteletter' => $pitch['letter'],
            'musictheory_givennoteaccidental' => $pitch['accidental'],
        ]);
    }

    /**
     * Normalises a harmonic function example.
     *
     * @param string $subtype
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_harmonicfunction(string $subtype, string $line, $source): array {
        [$fields, $error] = self::parse_key_values($line);
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_fields(
            $fields,
            ['clef', 'key'],
            ['hf', 'hfprimary', 'hfinvext', 'hfsecondary']
        );
        if ($error !== null) {
            return self::failmessage($error);
        }
        $error = self::validate_clef($fields['clef'], self::STANDARD_CLEFS);
        if ($error !== null) {
            return self::failmessage($error);
        }
        [$tonality, $error] = self::parse_key_mode($fields['key']);
        if ($error !== null) {
            return self::failmessage($error);
        }

        $combinedprovided = array_key_exists('hf', $fields);
        $explicitprovided = array_key_exists('hfprimary', $fields) ||
                array_key_exists('hfinvext', $fields) ||
                array_key_exists('hfsecondary', $fields);
        if ($combinedprovided && $explicitprovided) {
            return self::fail('hfconflict');
        }

        if ($combinedprovided) {
            [$parts, $error] = self::parse_harmonicfunction_parts($fields['hf']);
            if ($error !== null) {
                return self::failmessage($error);
            }
        } else {
            if (!array_key_exists('hfprimary', $fields)) {
                return self::failmessage(self::error('missingfield', 'hfprimary'));
            }
            $primary = $fields['hfprimary'];
            $invext = array_key_exists('hfinvext', $fields) ? $fields['hfinvext'] : '';
            $secondary = array_key_exists('hfsecondary', $fields) ? $fields['hfsecondary'] : '';
            if ($invext === 'r') {
                $invext = '';
            }
            if ($secondary === 'none' || $secondary === '') {
                $secondary = '';
            } else if (substr($secondary, 0, 1) !== '/') {
                $secondary = '/' . $secondary;
            }
            $parts = ['primary' => $primary, 'invext' => $invext, 'secondary' => $secondary];
            $combined = $parts['primary'] . $parts['invext'] . $parts['secondary'];
            [$validatedparts, $error] = self::parse_harmonicfunction_parts($combined);
            if ($error !== null) {
                return self::failmessage($error);
            }
            $parts = $validatedparts;
        }

        $combined = $parts['primary'] . $parts['invext'] . $parts['secondary'];
        $function = new \HarmonicFunction($tonality, $combined);
        if (!$function->isSupported()) {
            return self::fail('invalidhf', $combined);
        }
        if ($subtype === 'harmonicfunction-identify-random') {
            $responsetypes = self::list_value($source, 'musictheory_harmonicfunctiontype_random');
            $functiontype = $function->getFunctionType();
            if (empty($responsetypes) || !in_array($functiontype, $responsetypes, true)) {
                return self::fail('hfresponse', $functiontype);
            }
        }

        $invext = $parts['invext'];
        $secondary = $parts['secondary'];
        if ($subtype === 'harmonicfunction-identify-random') {
            $invext = $invext === '' ? 'r' : $invext;
            $secondary = $secondary === '' ? 'none' : $secondary;
        }
        return self::ok([
            'musictheory_clef' => $fields['clef'],
            'musictheory_keymode' => $fields['key'],
            'musictheory_hfprimary' => $parts['primary'],
            'musictheory_hfinvext' => $invext,
            'musictheory_hfsecondary' => $secondary,
        ]);
    }

    /**
     * Normalises a rhythm dictation example, accepting canonical tokens or ABC.
     *
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_rhythm(string $line, $source): array {
        $timesig = (string) self::value($source, 'musictheory_rhythmtimesig', '4/4');
        $measures = max(1, (int) self::value($source, 'musictheory_rhythmmeasures', 1));
        $rhythm = \Rhythm::parse($timesig, $line);
        if ($rhythm === null) {
            $converted = \Abc::to_rhythm($line, true);
            if ($converted !== null) {
                $rhythm = \Rhythm::parse($timesig, $converted);
            }
        }
        if ($rhythm === null) {
            return self::fail('material');
        }
        $durations = [];
        foreach ($rhythm->get_tokens() as $token) {
            $durations[] = substr($token, 0, 1) === 'r' ? substr($token, 1) : $token;
        }
        $disallowed = self::first_disallowed_duration(
            $durations,
            durations::normalize(self::value($source, 'musictheory_alloweddurations', ''))
        );
        if ($disallowed !== null) {
            return self::fail('duration', $disallowed);
        }
        if (!self::beats_match($rhythm->get_total_beats(), $timesig, $measures)) {
            return self::fail('measures', (object) ['measures' => $measures, 'timesig' => $timesig]);
        }
        return self::ok(['musictheory_rhythm' => $rhythm->to_string()]);
    }

    /**
     * Normalises a melody dictation example, accepting canonical tokens or ABC.
     *
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_melody(string $line, $source): array {
        $timesig = (string) self::value($source, 'musictheory_melodytimesig', '4/4');
        $measures = max(1, (int) self::value($source, 'musictheory_melodymeasures', 1));
        $melody = \Melody::parse($timesig, $line);
        if ($melody === null) {
            $converted = \Abc::to_melody($line, true);
            if ($converted !== null) {
                $melody = \Melody::parse($timesig, $converted);
            }
        }
        if ($melody === null) {
            return self::fail('material');
        }
        $durations = [];
        foreach ($melody->get_events() as $event) {
            $durations[] = $event['duration'];
        }
        $disallowed = self::first_disallowed_duration(
            $durations,
            durations::normalize(self::value($source, 'musictheory_alloweddurations', ''))
        );
        if ($disallowed !== null) {
            return self::fail('duration', $disallowed);
        }
        if (!self::beats_match($melody->get_total_beats(), $timesig, $measures)) {
            return self::fail('measures', (object) ['measures' => $measures, 'timesig' => $timesig]);
        }
        return self::ok(['musictheory_melody' => $melody->to_string()]);
    }

    /**
     * Normalises a chord progression example, accepting canonical tokens or ABC.
     *
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_chordprogression(string $line, $source): array {
        $timesig = (string) self::value($source, 'musictheory_chordprogressiontimesig', '4/4');
        $measures = max(1, (int) self::value($source, 'musictheory_chordprogressionmeasures', 1));
        $progression = \ChordProgression::parse($timesig, $line);
        if ($progression === null) {
            $converted = \Abc::to_progression($line, true);
            if ($converted !== null) {
                $progression = \ChordProgression::parse($timesig, $converted);
            }
        }
        if ($progression === null) {
            return self::fail('material');
        }
        if (!self::beats_match($progression->get_total_beats(), $timesig, $measures)) {
            return self::fail('measures', (object) ['measures' => $measures, 'timesig' => $timesig]);
        }
        return self::ok(['musictheory_chordprogression' => $progression->to_string()]);
    }

    /**
     * Normalises a polyphonic dictation example.
     *
     * Voices are separated by "|" so that one example still occupies one line.
     *
     * @param string $line
     * @param object|array $source
     * @return array
     */
    private static function normalise_polyphony(string $line, $source): array {
        $timesig = (string) self::value($source, 'musictheory_polyphonytimesig', '4/4');
        $measures = max(1, (int) self::value($source, 'musictheory_polyphonymeasures', 1));
        $rawvoices = explode('|', $line);
        if (count($rawvoices) < 2) {
            return self::fail('polyphonyvoices');
        }
        if (count($rawvoices) > 8) {
            return self::fail('polyphonytoomany');
        }
        $voices = [];
        foreach ($rawvoices as $index => $voicebody) {
            $voice = \Melody::parse($timesig, trim($voicebody));
            if ($voice === null) {
                return self::fail('polyphonyvoice', $index + 1);
            }
            if (!self::beats_match($voice->get_total_beats(), $timesig, $measures)) {
                return self::fail('measures', (object) ['measures' => $measures, 'timesig' => $timesig]);
            }
            $voices[] = $voice->to_string();
        }
        return self::ok(['musictheory_polyphony' => implode("\n", $voices)]);
    }

    /**
     * Parses space-separated key=value pairs.
     *
     * @param string $line
     * @return array [fields, error|null]
     */
    private static function parse_key_values(string $line): array {
        $tokens = preg_split('/\s+/', trim($line));
        if ($tokens === false || empty($tokens) || $tokens[0] === '') {
            return [[], self::error('format')];
        }
        $fields = [];
        foreach ($tokens as $token) {
            $separator = strpos($token, '=');
            if ($separator === false || $separator === 0) {
                return [[], self::error('format')];
            }
            $key = strtolower(substr($token, 0, $separator));
            $value = substr($token, $separator + 1);
            if (array_key_exists($key, $fields)) {
                return [[], self::error('duplicatekey', $key)];
            }
            $fields[$key] = $value;
        }
        return [$fields, null];
    }

    /**
     * Checks required, optional and unknown keys in a parsed line.
     *
     * @param array $fields
     * @param string[] $required
     * @param string[] $optional
     * @return string|null
     */
    private static function validate_fields(array $fields, array $required, array $optional): ?string {
        $allowed = array_merge($required, $optional);
        foreach (array_keys($fields) as $key) {
            if (!in_array($key, $allowed, true)) {
                return self::error('unknownkey', $key);
            }
        }
        foreach ($required as $key) {
            if (!array_key_exists($key, $fields)) {
                return self::error('missingfield', $key);
            }
        }
        return null;
    }

    /**
     * Validates a clef token.
     *
     * @param string $clef
     * @param string[] $allowed
     * @return string|null
     */
    private static function validate_clef(string $clef, array $allowed): ?string {
        if (!in_array($clef, $allowed, true)) {
            return self::error('invalidclef', $clef);
        }
        return null;
    }

    /**
     * Validates a parsed note against question display and answer settings.
     *
     * @param \Note $note
     * @param string $token
     * @param string $clef
     * @param object|array $source
     * @return string|null
     */
    private static function validate_note_for_question($note, string $token, string $clef, $source): ?string {
        if (!self::include_alterations($source) && $note->getAccidental() !== 'n') {
            return self::error('alteration', $token);
        }
        if (!self::note_fits_clef($clef, $note)) {
            return self::error('noteoutside', $token);
        }
        return null;
    }

    /**
     * Whether a note fits in the staff for the given clef.
     *
     * @param string $clef
     * @param \Note $note
     * @return bool
     */
    private static function note_fits_clef(string $clef, $note): bool {
        if ($clef === 'grandstaff') {
            return (new \Staff('treble'))->noteFitsInStaff($note, 4) ||
                    (new \Staff('bass'))->noteFitsInStaff($note, 4);
        }
        return (new \Staff($clef))->noteFitsInStaff($note, 4);
    }

    /**
     * Parses a full note token such as C4 or F#3.
     *
     * @param string $value
     * @return array [Note|null, error|null]
     */
    private static function parse_note(string $value): array {
        if (!preg_match('/^([A-G])(n|#|b|x|bb)?(\d)$/', $value, $matches)) {
            return [null, self::error('invalidnote', $value)];
        }
        $accidental = isset($matches[2]) && $matches[2] !== '' ? $matches[2] : 'n';
        return [new \Note($matches[1], $accidental, (int) $matches[3]), null];
    }

    /**
     * Parses a pitch without a register, used for chord roots.
     *
     * @param string $value
     * @return array
     */
    private static function parse_pitch(string $value): array {
        if (!preg_match('/^([A-G])(n|#|b|x|bb)?$/', $value, $matches)) {
            return [null, self::error('invalidpitch', $value)];
        }
        $accidental = isset($matches[2]) && $matches[2] !== '' ? $matches[2] : 'n';
        return [['letter' => $matches[1], 'accidental' => $accidental], null];
    }

    /**
     * Parses a key token such as GnM or Bbm into a Tonality.
     *
     * @param string $value
     * @return array [Tonality|null, error|null]
     */
    private static function parse_key_mode(string $value): array {
        if (!preg_match('/^([A-G])(n|#|b)([Mm])$/', $value, $matches)) {
            return [null, self::error('invalidkey', $value)];
        }
        $tonality = new \Tonality(new \Note($matches[1], $matches[2], 4), $matches[3] === 'M');
        if (!$tonality->isValidKey()) {
            return [null, self::error('invalidkey', $value)];
        }
        return [$tonality, null];
    }

    /**
     * Splits a combined harmonic-function token into stored components.
     *
     * @param string $value
     * @return array [parts|null, error|null]
     */
    private static function parse_harmonicfunction_parts(string $value): array {
        $pattern = '/^(?P<rootPrefix>(#|n|bb|b|x)?)(?P<romanNum>' .
                '(N|Gr|It|Fr|iii|III|ii|II|iv|IV|i|I|vii|VII|vi|VI|v|V){1})' .
                '(?P<dimHalfdim>(\\x2B|o|-o)?)(?P<invExt>(64|65|6|7-5b|7|43|42|9|11|13)?)' .
                '(\/(?P<secondaryTonicPrefix>(#|n|bb|b)?)' .
                '(?P<secondaryTonic>(N|Gr|It|Fr|iii|III|ii|II|iv|IV|i|I|vii|VII|vi|VI|v|V){1}))?$/';
        if (!preg_match($pattern, $value, $matches)) {
            return [null, self::error('invalidhf', $value)];
        }
        $primary = ($matches['rootPrefix'] ?? '') . ($matches['romanNum'] ?? '') .
                ($matches['dimHalfdim'] ?? '');
        if ($primary === '') {
            return [null, self::error('invalidhf', $value)];
        }
        $invext = $matches['invExt'] ?? '';
        $secondary = '';
        if (!empty($matches['secondaryTonic'])) {
            $secondary = '/' . ($matches['secondaryTonicPrefix'] ?? '') . $matches['secondaryTonic'];
        }
        return [[
            'primary' => $primary,
            'invext' => $invext,
            'secondary' => $secondary,
        ], null];
    }

    /**
     * Returns the first duration not present in the allowed list.
     *
     * @param string[] $durations
     * @param string[] $allowed
     * @return string|null
     */
    private static function first_disallowed_duration(array $durations, array $allowed): ?string {
        foreach ($durations as $duration) {
            if (!in_array($duration, $allowed, true)) {
                return $duration;
            }
        }
        return null;
    }

    /**
     * Whether the material length matches the configured time signature and measures.
     *
     * @param float $actual
     * @param string $timesig
     * @param int $measures
     * @return bool
     */
    private static function beats_match($actual, string $timesig, int $measures): bool {
        $expected = \qtype_musictheory_randomiser::target_beats($timesig, $measures);
        return abs((float) $actual - $expected) < 0.0001;
    }

    /**
     * Whether alterations are enabled in the source settings.
     *
     * @param object|array $source
     * @return bool
     */
    private static function include_alterations($source): bool {
        return !empty(self::value($source, 'musictheory_includealterations', 0));
    }

    /**
     * Returns a normalised list from form data or a question property.
     *
     * @param object|array $source
     * @param string $key
     * @return array
     */
    private static function list_value($source, string $key): array {
        return form_options::normalise_list(self::value($source, $key, []));
    }

    /**
     * Reads a value from form data or a question property.
     *
     * @param object|array $source
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    private static function value($source, string $key, $default = null) {
        if (is_array($source)) {
            return array_key_exists($key, $source) ? $source[$key] : $default;
        }
        if (is_object($source) && isset($source->$key)) {
            return $source->$key;
        }
        return $default;
    }

    /**
     * Builds a successful normalisation result.
     *
     * @param array $properties
     * @return array
     */
    private static function ok(array $properties): array {
        return ['error' => null, 'properties' => $properties];
    }

    /**
     * Builds a failed normalisation result from an error key.
     *
     * @param string $key
     * @param mixed $data
     * @return array
     */
    private static function fail(string $key, $data = null): array {
        return ['error' => self::error($key, $data), 'properties' => []];
    }

    /**
     * Builds a failed normalisation result from an existing message.
     *
     * @param string $message
     * @return array
     */
    private static function failmessage(string $message): array {
        return ['error' => $message, 'properties' => []];
    }

    /**
     * Returns a localised validation error for random examples.
     *
     * @param string $key
     * @param mixed $data
     * @return string
     */
    private static function error(string $key, $data = null): string {
        return get_string('validationerror_randomexamples_' . $key, 'qtype_musictheory', $data);
    }
}
