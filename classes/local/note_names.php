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
 * Display helpers for note, key and chord naming systems.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
// Public API parameter names retain camelCase for compatibility.
// phpcs:disable moodle.NamingConventions.ValidVariableName.VariableNameLowerCase


namespace qtype_musictheory\local;


/**
 * Display helpers for note, key and chord naming systems.
 *
 * Stored answers remain canonical English letter/accidental codes.
 *
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class note_names {
    /** English note naming. */
    public const ENGLISH = 'english';

    /** Fixed-do naming with accidental symbols. */
    public const FIXEDDO_SYMBOLS = 'fixeddo_symbols';

    /** Fixed-do naming with accidental words. */
    public const FIXEDDO_WORDS = 'fixeddo_words';

    /** German note naming. */
    public const GERMAN = 'german';

    /** @var string[] All valid naming systems. */
    private const SYSTEMS = [
        self::ENGLISH,
        self::FIXEDDO_SYMBOLS,
        self::FIXEDDO_WORDS,
        self::GERMAN,
    ];

    /** @var string[] Accidental symbols. */
    private const ACCIDENTAL_SYMBOLS = [
        'n' => '',
        '#' => '♯',
        'b' => '♭',
        'x' => '𝄪',
        'bb' => '𝄫',
    ];

    /** @var string[] German natural note names. */
    private const GERMAN_NATURALS = [
        'C' => 'C',
        'D' => 'D',
        'E' => 'E',
        'F' => 'F',
        'G' => 'G',
        'A' => 'A',
        'B' => 'H',
    ];

    /**
     * Returns the site-wide default naming system.
     *
     * @return string
     */
    public static function get_site_default(): string {
        $system = (string) get_config('qtype_musictheory', 'notenamingdefault');
        return self::is_valid_system($system) ? $system : self::ENGLISH;
    }

    /**
     * Resolves a per-question override, falling back to the site default.
     *
     * @param string|null $override
     * @return string
     */
    public static function resolve(?string $override): string {
        $override = trim((string) $override);
        return self::is_valid_system($override) ? $override : self::get_site_default();
    }

    /**
     * Whether a value is a valid naming system.
     *
     * @param string $system
     * @return bool
     */
    public static function is_valid_system(string $system): bool {
        return in_array($system, self::SYSTEMS, true);
    }

    /**
     * Returns the labels for the naming-system selector.
     *
     * @return array
     */
    public static function system_options(): array {
        return [
            self::ENGLISH => get_string('notenaming_english', 'qtype_musictheory'),
            self::FIXEDDO_SYMBOLS => get_string('notenaming_fixeddo_symbols', 'qtype_musictheory'),
            self::FIXEDDO_WORDS => get_string('notenaming_fixeddo_words', 'qtype_musictheory'),
            self::GERMAN => get_string('notenaming_german', 'qtype_musictheory'),
        ];
    }

    /**
     * Formats a complete note name.
     *
     * @param string $letter
     * @param string $accidental
     * @param string $system
     * @param int|string|null $register
     * @param bool $includeRegister
     * @return string
     */
    public static function format_note(
        string $letter,
        string $accidental,
        string $system,
        $register = null,
        bool $includeRegister = false
    ): string {
        $letter = strtoupper(substr($letter, 0, 1));
        $accidental = $accidental !== '' ? $accidental : 'n';
        $system = self::resolve($system);

        if ($system === self::GERMAN) {
            $name = self::german_note($letter, $accidental);
            return $includeRegister && $register !== null ? $name . $register : $name;
        }

        if ($system === self::FIXEDDO_SYMBOLS || $system === self::FIXEDDO_WORDS) {
            $name = get_string('solfege_' . strtolower($letter), 'qtype_musictheory');
            if ($system === self::FIXEDDO_WORDS) {
                $word = self::accidental_word($accidental);
                if ($word !== '') {
                    $name .= ' ' . $word;
                }
                return $includeRegister && $register !== null ? $name . ' ' . $register : $name;
            }
            $name .= self::ACCIDENTAL_SYMBOLS[$accidental] ?? '';
            return $includeRegister && $register !== null ? $name . $register : $name;
        }

        $name = $letter . (self::ACCIDENTAL_SYMBOLS[$accidental] ?? '');
        return $includeRegister && $register !== null ? $name . $register : $name;
    }

    /**
     * Formats a key/mode code such as CnM or F#m.
     *
     * @param string $keymode
     * @param string $system
     * @return string
     */
    public static function format_key(string $keymode, string $system): string {
        $keymode = trim($keymode);
        if ($keymode === '') {
            return '';
        }
        $letter = strtoupper(substr($keymode, 0, 1));
        $accidental = substr($keymode, 1, 1);
        $mode = substr($keymode, 2, 1);
        $major = ($mode === 'M');
        $system = self::resolve($system);

        if ($system === self::GERMAN) {
            $name = self::german_note($letter, $accidental);
            if ($major) {
                return $name . '-Dur';
            }
            return strtolower(substr($name, 0, 1)) . substr($name, 1) . '-Moll';
        }

        $name = self::format_note($letter, $accidental, $system);
        if ($system === self::FIXEDDO_SYMBOLS || $system === self::FIXEDDO_WORDS) {
            return $name . ' ' . get_string($major ? 'major' : 'minor', 'qtype_musictheory');
        }
        return $name . ' ' . ($major ? 'major' : 'minor');
    }

    /**
     * Formats a major/minor mode.
     *
     * @param string $mode M or m.
     * @param string $system
     * @return string
     */
    public static function format_mode(string $mode, string $system): string {
        $system = self::resolve($system);
        $major = ($mode === 'M');
        if ($system === self::GERMAN) {
            return $major ? 'Dur' : 'Moll';
        }
        if ($system === self::ENGLISH) {
            return $major ? 'Major' : 'Minor';
        }
        return get_string($major ? 'major' : 'minor', 'qtype_musictheory');
    }

    /**
     * Formats a scale type.
     *
     * @param string $scaletype
     * @param string $system
     * @return string
     */
    public static function format_scaletype(string $scaletype, string $system): string {
        $system = self::resolve($system);
        if ($system === self::GERMAN) {
            $terms = [
                'major' => 'Dur',
                'natural' => 'Natürliches Moll',
                'harmonic' => 'Harmonisches Moll',
                'melodic' => 'Melodisches Moll',
            ];
            return $terms[$scaletype] ?? $scaletype;
        }
        if ($system === self::ENGLISH) {
            $terms = [
                'major' => 'Major',
                'natural' => 'Natural minor',
                'harmonic' => 'Harmonic minor',
                'melodic' => 'Melodic minor',
            ];
            return $terms[$scaletype] ?? $scaletype;
        }
        return get_string('scaletype_' . $scaletype, 'qtype_musictheory');
    }

    /**
     * Formats a chord quality.
     *
     * @param string $quality
     * @param string $system
     * @return string
     */
    public static function format_chord_quality(string $quality, string $system): string {
        $system = self::resolve($system);
        if ($system === self::GERMAN) {
            $terms = [
                'major' => 'Dur',
                'minor' => 'Moll',
                'augmented' => 'übermäßig',
                'diminished' => 'vermindert',
            ];
            return $terms[$quality] ?? $quality;
        }
        if ($system === self::ENGLISH) {
            $terms = [
                'major' => 'Major',
                'minor' => 'Minor',
                'augmented' => 'Augmented',
                'diminished' => 'Diminished',
            ];
            return $terms[$quality] ?? $quality;
        }
        return get_string($quality, 'qtype_musictheory');
    }

    /**
     * Formats an interval quality.
     *
     * @param string $quality
     * @param string $system
     * @return string
     */
    public static function format_interval_quality(string $quality, string $system): string {
        $system = self::resolve($system);
        if ($system === self::GERMAN) {
            $terms = [
                'D' => 'vermindert',
                'm' => 'klein',
                'M' => 'groß',
                'P' => 'rein',
                'A' => 'übermäßig',
            ];
            return $terms[$quality] ?? $quality;
        }
        if ($system === self::ENGLISH) {
            $terms = [
                'D' => 'Diminished',
                'm' => 'Minor',
                'M' => 'Major',
                'P' => 'Perfect',
                'A' => 'Augmented',
            ];
            return $terms[$quality] ?? $quality;
        }
        $key = [
            'D' => 'qualitydim',
            'm' => 'qualitymin',
            'M' => 'qualitymaj',
            'P' => 'qualityper',
            'A' => 'qualityaug',
        ];
        return isset($key[$quality]) ? get_string($key[$quality], 'qtype_musictheory') : $quality;
    }

    /**
     * Formats an interval size.
     *
     * @param int|string $size
     * @param string $system
     * @return string
     */
    public static function format_interval_size($size, string $system): string {
        $system = self::resolve($system);
        if ($system === self::GERMAN) {
            $terms = [
                2 => 'Sekunde', 3 => 'Terz', 4 => 'Quarte', 5 => 'Quinte', 6 => 'Sexte',
                7 => 'Septime', 8 => 'Oktave', 9 => 'None', 10 => 'Dezime', 11 => 'Undezime',
                12 => 'Duodezime', 13 => 'Tredezime',
            ];
            return $terms[(int) $size] ?? (string) $size;
        }
        if ($system === self::ENGLISH) {
            $terms = [
                2 => 'second', 3 => 'third', 4 => 'fourth', 5 => 'fifth', 6 => 'sixth',
                7 => 'seventh', 8 => 'octave', 9 => 'ninth', 10 => 'tenth', 11 => 'eleventh',
                12 => 'twelfth', 13 => 'thirteenth',
            ];
            return $terms[(int) $size] ?? (string) $size;
        }
        return get_string('size' . (int) $size, 'qtype_musictheory');
    }

    /**
     * Formats a complete interval name with the appropriate quality grammar.
     *
     * @param string $quality
     * @param int|string $size
     * @param string $system
     * @return string
     */
    public static function format_interval($quality, $size, string $system): string {
        $system = self::resolve($system);
        $qualityname = self::format_interval_quality((string) $quality, $system);
        if ($system === self::GERMAN) {
            $inflected = [
                'D' => 'verminderte',
                'm' => 'kleine',
                'M' => 'große',
                'P' => 'reine',
                'A' => 'übermäßige',
            ];
            $qualityname = $inflected[$quality] ?? $qualityname;
        }
        return $qualityname . ' ' . self::format_interval_size($size, $system);
    }

    /**
     * Builds note option labels for combined note selects.
     *
     * Values are canonical letter+accidental(+register) tokens.
     *
     * @param string[] $letters
     * @param string[] $accidentals
     * @param int[]|null $registers
     * @param string $system
     * @return array
     */
    public static function note_options(
        array $letters,
        array $accidentals,
        ?array $registers,
        string $system
    ): array {
        $options = [];
        foreach ($letters as $letter) {
            foreach ($accidentals as $accidental) {
                if ($registers === null) {
                    $value = $letter . $accidental;
                    $options[$value] = self::format_note($letter, $accidental, $system);
                } else {
                    foreach ($registers as $register) {
                        $value = $letter . $accidental . $register;
                        $options[$value] = self::format_note($letter, $accidental, $system, $register, true);
                    }
                }
            }
        }
        return $options;
    }

    /**
     * Returns a display label for an accidental word.
     *
     * @param string $accidental
     * @return string
     */
    private static function accidental_word(string $accidental): string {
        $keys = [
            '#' => 'notenaming_acc_sharp_word',
            'b' => 'notenaming_acc_flat_word',
            'x' => 'notenaming_acc_double_sharp_word',
            'bb' => 'notenaming_acc_double_flat_word',
        ];
        return isset($keys[$accidental]) ? get_string($keys[$accidental], 'qtype_musictheory') : '';
    }

    /**
     * Returns the German name for a letter/accidental pair.
     *
     * @param string $letter
     * @param string $accidental
     * @return string
     */
    private static function german_note(string $letter, string $accidental): string {
        $letter = strtoupper(substr($letter, 0, 1));
        if ($accidental === 'n' || $accidental === '') {
            return self::GERMAN_NATURALS[$letter] ?? $letter;
        }
        if ($accidental === '#') {
            return (self::GERMAN_NATURALS[$letter] ?? $letter) . 'is';
        }
        if ($accidental === 'x') {
            return (self::GERMAN_NATURALS[$letter] ?? $letter) . 'isis';
        }
        if ($accidental === 'b') {
            if ($letter === 'B') {
                return 'B';
            }
            if ($letter === 'E') {
                return 'Es';
            }
            if ($letter === 'A') {
                return 'As';
            }
            return $letter . 'es';
        }
        if ($accidental === 'bb') {
            if ($letter === 'B') {
                return 'Bes';
            }
            if ($letter === 'E') {
                return 'Eses';
            }
            if ($letter === 'A') {
                return 'Asas';
            }
            return $letter . 'eses';
        }
        return self::GERMAN_NATURALS[$letter] ?? $letter;
    }
}
