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
 * Random question generators for music theory questions.
 *
 * @package    qtype_musictheory
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/*
 * Static class taking care of generating valid random options
 * for music theory question subtypes.
 *
 * @copyright  2013 Eric Brisson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Random value generation helpers for music theory questions.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_musictheory_randomiser {
    /**
     * Given an array of options, randomly returns one array value
     *
     * @param array $possibleoptions The options to randomly select from.
     * @return object The randomly selected array value.
     */
    public static function get_random_field($possibleoptions) {
        return $possibleoptions[rand(0, count($possibleoptions) - 1)];
    }

    /**
     * Returns a random key.
     *
     * @param array $possiblemodes The possible modes to choose from.
     * @param bool $includeemptykeysignature Indicates whether the keys with
     * empty key signatures should be considered.
     * @param bool $avoidconfusingkeys Whether to avoid confusing keys.
     * @return string The randomly selected key.
     */
    public static function get_random_key(
        $possiblemodes,
        $includeemptykeysignature,
        $avoidconfusingkeys = true
    ) {
        $modeid = rand(0, count($possiblemodes) - 1);
        $mode = $possiblemodes[$modeid];
        $possiblekeys = Tonality::getValidKeys($mode);
        if (!$includeemptykeysignature) {
            array_shift($possiblekeys);
        }
        if ($avoidconfusingkeys) {
            $confusing = ['CbM', 'C#M', 'Abm', 'A#m'];
            $filtered = [];
            foreach ($possiblekeys as $possiblekey) {
                $possibletonic = substr((string) $possiblekey->getTonic(), 0, 2);
                $possiblemode = $possiblekey->isMajor() ? 'M' : 'm';
                if (!in_array($possibletonic . $possiblemode, $confusing, true)) {
                    $filtered[] = $possiblekey;
                }
            }
            if (!empty($filtered)) {
                $possiblekeys = $filtered;
            }
        }
        $key = $possiblekeys[rand(0, count($possiblekeys) - 1)];
        $tonic = substr((string) $key->getTonic(), 0, 2);
        $modestr = ($key->isMajor()) ? 'M' : 'm';
        return $tonic . $modestr;
    }

    /**
     * Returns a given note for interval questions.
     *
     * @param string $clef The clef to work with - used to determine the
     * given note's register, to ensure that a randomly chosen interval
     * fits in the staff.
     * @param string $quality The interval's quality
     * @param string $size The interval's quality
     * @param string $direction The direction to work with - used to determine
     * the given note's register, to ensure that a randomly chosen interval
     * fits in the staff.
     * @param bool $avoiddoubleaccidentals Whether to avoid double accidentals.
     * @return string The randomly selected key.
     */
    public static function get_random_interval_givennote(
        $clef,
        $quality,
        $size,
        $direction,
        $avoiddoubleaccidentals = true
    ) {
        if ($direction == 'above') {
            switch ($clef) {
                case 'treble':
                    $reg = 4;
                    break;
                case 'bass':
                    $reg = 2;
                    break;
                case 'alto':
                case 'tenor':
                    $reg = 3;
                    break;
                default:
                    $reg = 4;
            }
        } else {
            switch ($clef) {
                case 'treble':
                    $reg = 5;
                    break;
                case 'bass':
                    $reg = 3;
                    break;
                case 'alto':
                case 'tenor':
                    $reg = 4;
                    break;
                default:
                    $reg = 4;
            }
        }

        $possiblegivennotes = ['Cn', 'Gn', 'Dn', 'An', 'En', 'Bn', 'F#', 'C#',
            'Fn', 'Bb', 'Eb', 'Ab', 'Db', 'Gb', 'Cb'];
        // Remove cases when the inverval doesn't exist above the given note.
        switch ($quality . $size . '-' . $direction) {
            case 'A2-below':
            case 'D7-above':
            case 'A9-below':
                $possiblegivennotes = array_slice($possiblegivennotes, 0, 14);
                break;
            case 'D3-above':
            case 'A6-below':
            case 'D10-above':
            case 'A13-below':
                $possiblegivennotes = array_slice($possiblegivennotes, 0, 13);
                break;
            case 'A3-below':
            case 'D6-above':
            case 'A10-below':
            case 'D13-above':
                $possiblegivennotes = array_slice($possiblegivennotes, 0, 12);
                break;
            case 'D2-above':
            case 'A7-below':
            case 'D9-above':
                $possiblegivennotes = array_slice($possiblegivennotes, 0, 11);
                break;
        }

        if ($avoiddoubleaccidentals) {
            $interval = new Interval($direction === 'above' ? '+' : '-', $quality, $size);
            $filterednotes = [];
            foreach ($possiblegivennotes as $givennotename) {
                $candidate = new Note(substr($givennotename, 0, 1), substr($givennotename, 1, 1), $reg);
                $target = $candidate->getNoteFromInterval($interval);
                if (!in_array($target->getAccidental(), ['x', 'bb'], true)) {
                    $filterednotes[] = $givennotename;
                }
            }
            if (!empty($filterednotes)) {
                $possiblegivennotes = $filterednotes;
            }
        }

        $givennotename = self::get_random_field($possiblegivennotes);
        $givennote = new Note(substr($givennotename, 0, 1), substr($givennotename, 1, 1), $reg);

        return $givennote;
    }

    /**
     * Returns a random interval.
     *
     * @param array $possiblequalities The possible interval qualities to
     * choose from.
     * @param array $possiblesizes The possible interval sizes to
     * choose from.
     * @return array The randomly selected interval, with two keys,
     * 'quality' and 'size'.
     */
    public static function get_random_interval($possiblequalities, $possiblesizes) {
        $validcombos = [];

        foreach ($possiblequalities as $quality) {
            foreach ($possiblesizes as $size) {
                if (Interval::valid_interval($quality, $size)) {
                    $combo = [
                        'quality' => $quality,
                        'size'    => $size,
                    ];
                    array_push($validcombos, $combo);
                }
            }
        }
        return self::get_random_field($validcombos);
    }

    /**
     * Whether a harmonic function is supported without double accidentals.
     *
     * @param array $hf
     * @param string $keymode
     * @return boolean
     */
    private static function harmonicfunction_avoids_double($hf, $keymode) {
        $key = new Tonality(
            new Note(substr($keymode, 0, 1), substr($keymode, 1, 1), 4),
            substr($keymode, 2, 1) === 'M'
        );
        $function = $hf['primary'] . $hf['invext'] . $hf['secondary'];
        $harmonicfunction = new HarmonicFunction($key, $function, 4);
        if (!$harmonicfunction->isSupported()) {
            return false;
        }
        foreach ($harmonicfunction->getChordFactors() as $factor) {
            if ($factor === null || in_array($factor->getAccidental(), ['x', 'bb'], true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Returns a compatible random harmonic function and key.
     *
     * @param string $hftype
     * @param array $possiblemodes
     * @param boolean $avoidconfusingkeys
     * @param boolean $avoiddoubleaccidentals
     * @return array
     */
    public static function get_random_key_and_harmonicfunction(
        $hftype,
        $possiblemodes,
        $avoidconfusingkeys = true,
        $avoiddoubleaccidentals = true
    ) {
        $last = null;
        for ($attempt = 0; $attempt < 300; $attempt++) {
            $keymode = self::get_random_key($possiblemodes, false, $avoidconfusingkeys);
            $harmonicfunction = self::get_random_harmonicfunction($hftype, $keymode);
            $last = ['keymode' => $keymode, 'harmonicfunction' => $harmonicfunction];
            if (
                !$avoiddoubleaccidentals ||
                    self::harmonicfunction_avoids_double($harmonicfunction, $keymode)
            ) {
                return $last;
            }
        }
        return $last;
    }

    /**
     * Returns a random chord root that does not require double accidentals.
     *
     * @param string $quality The chord quality.
     * @param boolean $avoiddoubleaccidentals Whether to filter roots.
     * @return Note
     */
    public static function get_random_chord_root($quality, $avoiddoubleaccidentals = true) {
        $types = [
            'major' => 'M',
            'minor' => 'm',
            'augmented' => 'A',
            'diminished' => 'D',
        ];
        $type = isset($types[$quality]) ? $types[$quality] : 'M';
        $roots = [];
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $letter) {
            foreach (['n', '#', 'b'] as $accidental) {
                $root = new Note($letter, $accidental, 4);
                if ($avoiddoubleaccidentals) {
                    $chord = new Chord($root, $type, 0);
                    $valid = true;
                    foreach ($chord->getChordFactors() as $factor) {
                        if ($factor === null || in_array($factor->getAccidental(), ['x', 'bb'], true)) {
                            $valid = false;
                            break;
                        }
                    }
                    if (!$valid) {
                        continue;
                    }
                }
                $roots[] = $root;
            }
        }
        if (empty($roots)) {
            return new Note('C', 'n', 4);
        }
        return self::get_random_field($roots);
    }

    /**
     * Returns a random scale tonic.
     *
     * @param string $mode The mode of the scale.
     * @param string $clef The clef that will be used to display the
     * scale.
     * @param bool $avoidconfusingkeys Whether to avoid confusing keys.
     * @param string|null $scaletype The scale type, or null for any.
     * @param bool $avoiddoubleaccidentals Whether to avoid double accidentals.
     * @return Note The randomly selected tonic.
     */
    public static function get_random_scale_tonic(
        $mode,
        $clef,
        $avoidconfusingkeys = true,
        $scaletype = null,
        $avoiddoubleaccidentals = true
    ) {
        switch ($clef) {
            case 'treble':
                $reg = 4;
                break;
            case 'bass':
                $reg = 2;
                break;
            case 'alto':
            case 'tenor':
                $reg = 3;
                break;
        }

        $tonic = self::get_random_tonic($mode, $avoidconfusingkeys, $scaletype, $avoiddoubleaccidentals);
        $givennote = new Note($tonic->getLetter(), $tonic->getAccidental(), $reg);
        return $givennote;
    }

    /**
     * Given a mode, returns a randomly selected tonic in that mode.
     *
     * @param string $mode The given mode to choose the tonic from.
     * @param bool $avoidconfusingkeys Whether to avoid confusing keys.
     * @param string|null $scaletype The scale type, or null for any.
     * @param bool $avoiddoubleaccidentals Whether to avoid double accidentals.
     * @return Note The randomly selected tonic.
     */
    private static function get_random_tonic(
        $mode,
        $avoidconfusingkeys = true,
        $scaletype = null,
        $avoiddoubleaccidentals = true
    ) {
        $tonics = Tonality::getValidKeys($mode);
        if ($avoidconfusingkeys) {
            $confusing = ['CbM', 'C#M', 'Abm', 'A#m'];
            $filtered = [];
            foreach ($tonics as $tonality) {
                $tonic = $tonality->getTonic();
                $code = substr((string) $tonic, 0, 2) . ($tonality->isMajor() ? 'M' : 'm');
                if (!in_array($code, $confusing, true)) {
                    $filtered[] = $tonality;
                }
            }
            if (!empty($filtered)) {
                $tonics = $filtered;
            }
        }
        if ($scaletype !== null && $avoiddoubleaccidentals) {
            $filtered = [];
            foreach ($tonics as $tonality) {
                if (!self::scale_has_double_accidentals($tonality->getTonic(), $scaletype)) {
                    $filtered[] = $tonality;
                }
            }
            if (!empty($filtered)) {
                $tonics = $filtered;
            }
        }
        $rand = rand(0, count($tonics) - 1);
        return $tonics[$rand]->getTonic();
    }

    /**
     * Whether a scale built on a tonic contains double accidentals.
     *
     * @param Note $tonic
     * @param string $scaletype
     * @return boolean
     */
    private static function scale_has_double_accidentals($tonic, $scaletype) {
        switch ($scaletype) {
            case 'natural':
                $scale = new NaturalMinorScale($tonic);
                break;
            case 'harmonic':
                $scale = new HarmonicMinorScale($tonic);
                break;
            case 'melodic':
                $scale = new MelodicMinorScale($tonic);
                break;
            default:
                $scale = new MajorScale($tonic);
        }
        foreach ($scale->getScaleDegrees() as $note) {
            if (in_array($note->getAccidental(), ['x', 'bb'], true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns a randomly selected letter name.
     *
     * @return String The randomly selected letter name.
     */
    public static function get_random_letter_name() {
        $ltrs = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        return self::get_random_field($ltrs);
    }

    /**
     * Returns a randomly selected accidental.
     *
     * @param bool $includedoubleaccidentals Whether to include double accidentals.
     * @return string The randomly selected accidental.
     */
    public static function get_random_accidental($includedoubleaccidentals = true) {
        if ($includedoubleaccidentals) {
            $accs = ['n', '#', 'b', 'x', 'bb'];
        } else {
            $accs = ['n', '#', 'b'];
        }
        return self::get_random_field($accs);
    }

    /**
     * Returns a randomly selected register whose notes would fit in the
     * given clef.
     *
     * @param string $clef The clef to be used.
     * @param string $ltr The note letter.
     * @return string The randomly selected register.
     */
    public static function get_random_register($clef, $ltr) {
        switch ($clef) {
            case 'treble':
                $regs = ($ltr === 'B') ? [3, 4, 5] : [3, 4, 5, 6];
                break;
            case 'bass':
                $regs = ($ltr === 'C' || $ltr === 'D') ? [2, 3, 4] : [1, 2, 3, 4];
                break;
            case 'alto':
                $regs = ($ltr === 'C') ? [3, 4, 5] : [2, 3, 4, 5];
                break;
            case 'tenor':
                $regs = ($ltr === 'A' || $ltr === 'B') ? [2, 3, 4] : [2, 3, 4, 5];
                break;
            case 'grandstaff':
                switch ($ltr) {
                    case 'B':
                        $regs = [2, 3, 4, 5];
                        break;
                    case 'C':
                    case 'D':
                        $regs = [2, 3, 4, 5, 6];
                        break;
                    default:
                        $regs = [1, 2, 3, 4, 5, 6];
                }
        }
        if (!isset($regs)) {
            $regs = [3, 4, 5];
        }
        return self::get_random_field($regs);
    }

    /**
     * Returns a randomly selected harmonic function.
     *
     * @param string $hftype The type of harmonic function to return.
     * @param string $keymode The key and mode.
     * @return array An array with three indices ('hfprimary', 'hfinvext' and
     * 'hfsecondary') describing the randomly generated harmonic function.
     */
    public static function get_random_harmonicfunction($hftype, $keymode) {
        $hf = [];
        $mode = substr($keymode, 2, 1);
        $key = substr($keymode, 0, 2);

        switch ($hftype) {
            case 'diatonictriad':
                if ($mode === 'M') {
                    $possprimary = ['I', 'ii', 'iii', 'IV', 'V', 'vi', 'viio'];
                } else {
                    $possprimary = ['i', 'iio', 'III', 'III+', 'iv', 'V', 'VI', 'vio', 'VII', 'viio'];
                }
                $hf['primary'] = self::get_random_field($possprimary);
                $hf['invext'] = self::get_random_field(['', '6', '64']);
                $hf['secondary'] = '';
                break;
            case 'dom7th':
                $hf['primary'] = 'V';
                $hf['invext'] = self::get_random_field(['7', '65', '43', '42']);
                $hf['secondary'] = '';
                break;
            case 'nondom7th':
                if ($mode === 'M') {
                    $possprimary = ['I', 'ii', 'iii', 'IV', 'vi'];
                } else {
                    $possprimary = ['i', 'ii-o', 'III', 'iv', 'VI', 'vi-o'];
                }
                $hf['primary'] = self::get_random_field($possprimary);
                $hf['invext'] = self::get_random_field(['7', '65', '43', '42']);
                $hf['secondary'] = '';
                break;
            case 'leadingtone7thhalfdim':
                $hf['primary'] = 'vii-o';
                $hf['invext'] = self::get_random_field(['7', '65', '43', '42']);
                $hf['secondary'] = '';
                break;
            case 'leadingtone7thfullydim':
                $hf['primary'] = 'viio';
                $hf['invext'] = self::get_random_field(['7', '65', '43', '42']);
                $hf['secondary'] = '';
                break;
            case 'secdomtriad':
                if ($mode === 'M') {
                    $posssecondary = ['/ii', '/iii', '/IV', '/V', '/vi'];
                } else {
                    $posssecondary = ['/III', '/iv', '/V', '/VI', '/VII'];
                }
                $hf['primary'] = 'V';
                $hf['invext'] = self::get_random_field(['', '6', '64']);
                $hf['secondary'] = self::get_random_field($posssecondary);
                break;
            case 'secdom7th':
                if ($mode === 'M') {
                    $posssecondary = ['/ii', '/iii', '/IV', '/V', '/vi'];
                } else {
                    $posssecondary = ['/III', '/iv', '/V', '/VI', '/VII'];
                }
                $hf['primary'] = 'V';
                $hf['invext'] = self::get_random_field(['7', '65', '43', '42']);
                $hf['secondary'] = self::get_random_field($posssecondary);
                break;
            case 'secnondomtriad':
                if ($mode === 'M') {
                    $posssecondary = ['/ii', '/iii', '/IV', '/V', '/vi'];
                } else {
                    $posssecondary = ['/III', '/iv', '/V', '/VI', '/VII'];
                }
                $hf['invext'] = self::get_random_field(['', '6', '64']);
                $hf['secondary'] = self::get_random_field($posssecondary);
                switch ($hf['secondary']) {
                    case '/ii':
                    case '/iii':
                    case '/iv':
                    case '/vi':
                        $possprimary = ['iio', 'III', 'iv', 'VI', 'viio', 'VII'];
                        break;
                    default:
                        $possprimary = ['ii', 'iii', 'IV', 'vi'];
                        break;
                }
                $hf['primary'] = self::get_random_field($possprimary);
                break;
            case 'secnondom7th':
                if ($mode === 'M') {
                    $posssecondary = ['/ii', '/iii', '/IV', '/V', '/vi'];
                } else {
                    $posssecondary = ['/III', '/iv', '/V', '/VI', '/VII'];
                }
                $hf['invext'] = self::get_random_field(['7', '65', '43', '42']);
                $hf['secondary'] = self::get_random_field($posssecondary);
                switch ($hf['secondary']) {
                    case '/ii':
                    case '/iii':
                    case '/iv':
                    case '/vi':
                        $possprimary = ['ii-o', 'III', 'iv', 'VI', 'vi-o', 'VII'];
                        break;
                    default:
                        $possprimary = ['ii', 'iii', 'IV', 'vi'];
                        break;
                }
                $hf['primary'] = self::get_random_field($possprimary);
                break;
            case 'seclttriad':
                if ($mode === 'M') {
                    $posssecondary = ['/ii', '/iii', '/IV', '/V', '/vi'];
                } else {
                    $posssecondary = ['/III', '/iv', '/V', '/VI', '/VII'];
                }
                $hf['primary'] = 'viio';
                $hf['invext'] = self::get_random_field(['', '6', '64']);
                $hf['secondary'] = self::get_random_field($posssecondary);
                break;
            case 'seclthalfdim':
                if ($mode === 'M') {
                    $posssecondary = ['/ii', '/iii', '/IV', '/V', '/vi'];
                } else {
                    $posssecondary = ['/III', '/iv', '/V', '/VI', '/VII'];
                }
                $hf['primary'] = 'vii-o';
                $hf['invext'] = self::get_random_field(['7', '65', '43', '42']);
                $hf['secondary'] = self::get_random_field($posssecondary);
                break;
            case 'secltfullydim':
                if ($mode === 'M') {
                    $posssecondary = ['/ii', '/iii', '/IV', '/V', '/vi'];
                } else {
                    $posssecondary = ['/III', '/iv', '/V', '/VI', '/VII'];
                }
                $hf['primary'] = 'viio';
                $hf['invext'] = self::get_random_field(['7', '65', '43', '42']);
                $hf['secondary'] = self::get_random_field($posssecondary);
                break;
            case 'neapolitan':
                $hf['primary'] = 'N';
                $hf['invext'] = '6';
                $hf['secondary'] = '';
                break;
            case 'aug6th':
                $hf['primary'] = self::get_random_field(['Gr', 'Fr', 'It']);
                $hf['invext'] = '';
                $hf['secondary'] = '';
                break;
            case 'extendeddom':
                $hf['primary'] = 'V';
                $hf['invext'] = self::get_random_field(['9', '11', '13']);
                $hf['secondary'] = '';
                break;
            default:
                $hf['primary'] = 'I';
                $hf['invext'] = '';
                $hf['secondary'] = '';
                break;
        }
        return $hf;
    }

    /**
     * Returns the number of quarter-note beats for a time signature and a
     * number of measures.
     *
     * @param string $timesig The time signature (e.g. '4/4').
     * @param int $measures The number of measures.
     * @return float
     */
    public static function target_beats($timesig, $measures) {
        $parts = explode('/', (string) $timesig);
        $num = isset($parts[0]) ? (int) $parts[0] : 4;
        $den = isset($parts[1]) && (int) $parts[1] > 0 ? (int) $parts[1] : 4;
        return $num * (4 / $den) * max(1, (int) $measures);
    }

    /**
     * Whether every token in a pattern uses an allowed duration.
     *
     * @param array $pattern
     * @param string[] $allowed
     * @return bool
     */
    private static function pattern_uses_allowed(array $pattern, array $allowed): bool {
        foreach ($pattern as $token) {
            $duration = (substr($token, 0, 1) === 'r') ? substr($token, 1) : $token;
            if (!in_array($duration, $allowed, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Builds every sequence of allowed durations that fills the given length.
     *
     * Lengths are handled in twelfths of a quarter-note beat so that dots and
     * triplets are represented exactly. The number of events and patterns is
     * bounded to keep the result manageable.
     *
     * @param float $length Length in quarter-note beats.
     * @param string[] $allowed Allowed duration tokens.
     * @param int $remainingevents Maximum number of events in a pattern.
     * @return array
     */
    private static function compose_patterns(float $length, array $allowed, int $remainingevents): array {
        $target = (int) round($length * 12);
        return self::compose_patterns_twelfths($target, $allowed, $remainingevents);
    }

    /**
     * Recursive worker for {@see compose_patterns()}.
     *
     * @param int $remaining Remaining length in twelfths.
     * @param string[] $allowed
     * @param int $remainingevents
     * @return array
     */
    private static function compose_patterns_twelfths(int $remaining, array $allowed, int $remainingevents): array {
        if ($remaining === 0) {
            return [[]];
        }
        if ($remaining < 0 || $remainingevents <= 0) {
            return [];
        }
        $patterns = [];
        foreach ($allowed as $token) {
            $beats = \Rhythm::token_beats($token);
            if ($beats === null) {
                continue;
            }
            $value = (int) round($beats * 12);
            if ($value <= 0 || $value > $remaining) {
                continue;
            }
            foreach (self::compose_patterns_twelfths($remaining - $value, $allowed, $remainingevents - 1) as $sub) {
                array_unshift($sub, $token);
                $patterns[] = $sub;
                if (count($patterns) >= 120) {
                    return $patterns;
                }
            }
        }
        return $patterns;
    }

    /**
     * Returns the beat-level subdivision patterns available for a time signature
     * and a set of allowed durations.
     *
     * Each pattern fills exactly one beat (one quarter note in simple meters,
     * one dotted quarter in compound meters) and is expressed as a list of
     * rhythm tokens (e.g. 'e', 'q.', 're'). This keeps generated rhythms
     * metrically aligned and readable, which is what makes them useful as
     * dictation material.
     *
     * @param string $timesig The time signature.
     * @param string[]|null $alloweddurations The allowed durations (null = all).
     * @return array
     */
    private static function get_random_rhythm_patterns($timesig, $alloweddurations = null) {
        $allowed = \qtype_musictheory\local\durations::normalize($alloweddurations);
        $parts = explode('/', (string) $timesig);
        $num = isset($parts[0]) ? (int) $parts[0] : 4;
        $den = isset($parts[1]) && (int) $parts[1] > 0 ? (int) $parts[1] : 4;
        if ($den === 8 && $num > 3 && $num % 3 === 0) {
            // Compound meter: patterns fill one dotted-quarter beat (3 eighths).
            $patterns = [
                ['e', 'e', 'e'],
                ['q', 'e'],
                ['e', 'q'],
                ['e', 're', 'e'],
                ['re', 'q'],
                ['q', 're'],
            ];
            $beatlength = 1.5;
        } else {
            // Simple meter: patterns fill one quarter-note beat.
            $patterns = [
                ['q'],
                ['e', 'e'],
                ['e.', 's'],
                ['s', 'e.'],
                ['e', 're'],
                ['re', 'e'],
                ['s', 's', 's', 's'],
            ];
            $beatlength = 1.0;
        }

        $filtered = [];
        foreach ($patterns as $pattern) {
            if (self::pattern_uses_allowed($pattern, $allowed)) {
                $filtered[] = $pattern;
            }
        }
        if (!empty($filtered)) {
            return $filtered;
        }

        // The hand-written patterns use durations that are not all allowed, so
        // build suitable patterns from the allowed durations instead.
        $generated = self::compose_patterns($beatlength, $allowed, 12);
        $withrests = [];
        foreach ($generated as $pattern) {
            $withrests[] = $pattern;
            if (count($pattern) > 1) {
                foreach ($pattern as $index => $token) {
                    $variant = $pattern;
                    $variant[$index] = 'r' . $variant[$index];
                    $withrests[] = $variant;
                }
            }
        }
        return $withrests;
    }

    /**
     * Generates a random rhythm that fills the given number of measures.
     *
     * The rhythm is built one beat at a time from metrically aligned patterns,
     * so it always fills the requested measures exactly. When a set of allowed
     * durations is supplied, only those durations are used.
     *
     * @param string $timesig The time signature.
     * @param int $measures The number of measures.
     * @param string[]|string|null $alloweddurations The allowed durations (null = all).
     * @return string A comma separated rhythm token list.
     */
    public static function get_random_rhythm($timesig, $measures, $alloweddurations = null) {
        $options = \qtype_musictheory\local\composition::resolve_options('rhythm', 'intermediate', [
            'alloweddurations' => $alloweddurations,
        ]);
        return \qtype_musictheory\local\composition::generate_rhythm($timesig, (int) $measures, $options);
    }

    /**
     * Fills one measure with allowed durations, optionally turning some events
     * into rests.
     *
     * @param float $length Measure length in quarter-note beats.
     * @param string[] $allowed Allowed duration tokens.
     * @return string[]|null
     */
    private static function fill_measure(float $length, array $allowed): ?array {
        $target = (int) round($length * 12);
        $tokens = self::fill_twelfths($target, $allowed, 64);
        if ($tokens === null) {
            return null;
        }
        $rests = 0;
        foreach ($tokens as $index => $token) {
            if (count($tokens) > 1 && rand(0, 3) === 0) {
                $tokens[$index] = 'r' . $token;
                $rests++;
            }
        }
        if ($rests === count($tokens)) {
            $tokens[0] = substr($tokens[0], 1);
        }
        return $tokens;
    }

    /**
     * Recursively fills a length (in twelfths of a quarter note).
     *
     * @param int $remaining
     * @param string[] $allowed
     * @param int $remainingevents
     * @return string[]|null
     */
    private static function fill_twelfths(int $remaining, array $allowed, int $remainingevents): ?array {
        if ($remaining === 0) {
            return [];
        }
        if ($remaining < 0 || $remainingevents <= 0) {
            return null;
        }
        $choices = [];
        foreach ($allowed as $token) {
            $beats = \Rhythm::token_beats($token);
            if ($beats === null) {
                continue;
            }
            $value = (int) round($beats * 12);
            if ($value > 0 && $value <= $remaining) {
                $choices[] = [$token, $value];
            }
        }
        if (empty($choices)) {
            return null;
        }
        shuffle($choices);
        // Prefer longer values so the generated rhythm stays simple.
        usort($choices, static function ($a, $b) {
            return $b[1] <=> $a[1];
        });
        foreach ($choices as $choice) {
            $sub = self::fill_twelfths($remaining - $choice[1], $allowed, $remainingevents - 1);
            if ($sub !== null) {
                array_unshift($sub, $choice[0]);
                return $sub;
            }
        }
        return null;
    }

    /**
     * Generates a random melody that fills the given number of measures, using
     * pitches suitable for the given clef.
     *
     * @param string $timesig The time signature.
     * @param int $measures The number of measures.
     * @param string $clef The clef ('treble', 'bass', 'alto', 'tenor').
     * @param string[]|string|null $alloweddurations The allowed durations (null = all).
     * @return string A comma separated melody token list.
     */
    public static function get_random_melody($timesig, $measures, $clef = 'treble', $alloweddurations = null) {
        $options = \qtype_musictheory\local\composition::resolve_options('melody', 'intermediate', [
            'alloweddurations' => $alloweddurations,
        ]);
        return \qtype_musictheory\local\composition::generate_melody($timesig, (int) $measures, $clef, $options);
    }
}
