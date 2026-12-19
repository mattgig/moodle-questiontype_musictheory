<?php
// phpcs:ignoreFile -- Third-party MIT library; upstream formatting is preserved.
/* Copyright (c) 2026

  Permission is hereby granted, free of charge, to any person obtaining a copy
  of this software and associated documentation files (the "Software"), to deal
  in the Software without restriction, including without limitation the rights
  to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
  copies of the Software, and to permit persons to whom the Software is
  furnished to do so, subject to the following conditions:

  The above copyright notice and this permission notice shall be included in
  all copies or substantial portions of the Software.

  THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
  IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
  FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
  AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
  LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
  OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
  THE SOFTWARE. */

/**
 * A small parser for a subset of the ABC notation, used to import rhythm and
 * melody material for the dictation questions. It supports note letters, rests
 * ('z'/'x'), accidentals, octave markers, simple durations and barlines. This
 * is intentionally dependency-free; it can later be replaced by abcjs.
 *
 * @package MusicTheory
 */
class Abc {

    /** @var array Maps a length in beats to our duration token. */
    private static $tokenbybeats = array(
        '4' => 'w',
        '3' => 'h.',
        '2' => 'h',
        '1.5' => 'q.',
        '1' => 'q',
        '0.75' => 'e.',
        '0.5' => 'e',
        '0.25' => 's',
    );

    /**
     * Converts a beat length to a duration token, or null if unsupported.
     *
     * @param float $beats
     * @return string|null
     */
    public static function beats_to_token($beats) {
        $key = rtrim(rtrim(number_format($beats, 4, '.', ''), '0'), '.');
        return isset(self::$tokenbybeats[$key]) ? self::$tokenbybeats[$key] : null;
    }

    /**
     * Parses the ABC header value 'L:1/4' into a number of beats.
     *
     * @param string $value
     * @return float|null
     */
    private static function default_length($value) {
        $value = trim($value);
        if (preg_match('#^(\d+)\s*/\s*(\d+)$#', $value, $m)) {
            return 4.0 * ((int) $m[1]) / ((int) $m[2]);
        }
        if (is_numeric($value)) {
            return 4.0 * (float) $value;
        }
        return null;
    }

    /**
     * Returns the list of ABC body tokens (notes, rests, barlines).
     *
     * @param string $abc The ABC text.
     * @param bool $strict Whether invalid characters should invalidate the result.
     * @return array|null The list of [header, token] pairs, or null in strict mode.
     */
    private static function scan($abc, $strict = false) {
        $defaultbeats = 1.0;
        $body = '';
        foreach (preg_split('/\r\n|\r|\n/', (string) $abc) as $line) {
            $line = preg_replace('/%.*$/', '', $line);
            if (preg_match('/^\s*([A-Za-z]):\s*(\S+)(.*)$/', $line, $m)) {
                if (strtoupper($m[1]) === 'L') {
                    $length = self::default_length($m[2]);
                    if ($length !== null) {
                        $defaultbeats = $length;
                    }
                }
                $body .= ' ' . $m[3];
                continue;
            }
            $body .= ' ' . $line;
        }

        $bodytokens = self::tokenize($body, $strict);
        if ($bodytokens === null) {
            return null;
        }
        $result = array();
        foreach ($bodytokens as $token) {
            $result[] = array($defaultbeats, $token);
        }
        return $result;
    }

    /**
     * Splits an ABC body into individual note/rest tokens. Handles notes without
     * separating spaces (e.g. 'CDEF'), accidentals, octave markers and
     * durations.
     *
     * @param string $body
     * @param bool $strict Whether invalid characters should invalidate the result.
     * @return string[]|null
     */
    private static function tokenize($body, $strict = false) {
        $tokens = array();
        $i = 0;
        $len = strlen($body);
        while ($i < $len) {
            $char = $body[$i];
            if (ctype_space($char) || in_array($char, array('|', ']', '{', '}'), true)) {
                $i++;
                continue;
            }
            if ($char === '"') {
                $i++;
                while ($i < $len && $body[$i] !== '"') {
                    $i++;
                }
                $i++;
                continue;
            }
            if ($char === '(') {
                // Tuplet marker: (p, (p:q or (p:q:r.
                $start = $i;
                $i++;
                while ($i < $len && (ctype_digit($body[$i]) || $body[$i] === ':')) {
                    $i++;
                }
                $tokens[] = substr($body, $start, $i - $start);
                continue;
            }
            if ($char === '[') {
                // Chord: [notes] optionally followed by a duration.
                $start = $i;
                $i++;
                while ($i < $len && $body[$i] !== ']') {
                    $i++;
                }
                if ($i < $len) {
                    $i++;
                }
                while ($i < $len && (ctype_digit($body[$i]) || $body[$i] === '/' || $body[$i] === '.')) {
                    $i++;
                }
                $tokens[] = substr($body, $start, $i - $start);
                continue;
            }
            $start = $i;
            while ($i < $len && in_array($body[$i], array('^', '_', '='), true)) {
                $i++;
            }
            if ($i < $len && ctype_alpha($body[$i])) {
                $i++;
            } else {
                if ($strict) {
                    return null;
                }
                $i++;
                continue;
            }
            while ($i < $len && ($body[$i] === ',' || $body[$i] === "'")) {
                $i++;
            }
            while ($i < $len && (ctype_digit($body[$i]) || $body[$i] === '/' || $body[$i] === '.')) {
                $i++;
            }
            $tokens[] = substr($body, $start, $i - $start);
        }
        return $tokens;
    }

    /**
     * Returns the default 'in the time of' count for an ABC tuplet prefix.
     *
     * @param int $p The number of notes in the tuplet.
     * @return int
     */
    private static function default_tuplet_q($p) {
        switch ($p) {
            case 2:
                return 3;
            case 3:
                return 2;
            case 4:
                return 3;
            case 6:
                return 4;
            default:
                return max(1, $p - 1);
        }
    }

    /**
     * Parses an ABC tuplet marker such as '(3' or '(3:2:2'.
     *
     * @param string $marker
     * @return array|null ['num' => reference count, 'den' => note count, 'remaining' => int].
     */
    private static function parse_tuplet($marker) {
        $parts = explode(':', substr($marker, 1));
        $p = isset($parts[0]) && $parts[0] !== '' ? (int) $parts[0] : 0;
        if ($p < 2) {
            return null;
        }
        $q = isset($parts[1]) && $parts[1] !== '' ? (int) $parts[1] : self::default_tuplet_q($p);
        $count = isset($parts[2]) && $parts[2] !== '' ? (int) $parts[2] : $p;
        if ($q < 1 || $count < 1) {
            return null;
        }
        return array('num' => $q, 'den' => $count, 'remaining' => $count);
    }

    /**
     * Consumes one note from the current tuplet (if any), returning the token
     * suffix to append and advancing the tuplet state.
     *
     * @param array|null $tuplet The current tuplet state (passed by reference).
     * @return string The suffix (e.g. '*2/3'), or an empty string.
     */
    private static function tuplet_suffix(&$tuplet) {
        if ($tuplet === null) {
            return '';
        }
        $suffix = '*' . $tuplet['num'] . '/' . $tuplet['den'];
        $tuplet['remaining']--;
        if ($tuplet['remaining'] <= 0) {
            $tuplet = null;
        }
        return $suffix;
    }

    /**
     * Splits an ABC token into the note/rest part and a duration multiplier.
     *
     * @param string $token
     * @return array [note, multiplier, dotted]
     */
    private static function split_duration($token) {
        $dotted = false;
        if (strpos($token, '.') !== false) {
            $dotted = true;
            $token = str_replace('.', '', $token);
        }
        $multiplier = 1.0;
        if (preg_match('#^(.*?)(\d*)(?:/(\d*))?$#', $token, $m)) {
            $note = $m[1];
            $num = $m[2] !== '' ? (int) $m[2] : null;
            $hasSlash = strpos($token, '/') !== false;
            $den = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 2;
            if ($hasSlash) {
                $multiplier = ($num !== null ? $num : 1) / $den;
            } else if ($num !== null) {
                $multiplier = $num;
            } else {
                $multiplier = 1.0;
            }
            return array($note, $multiplier, $dotted);
        }
        return array($token, 1.0, $dotted);
    }

    /**
     * Converts an ABC string to a rhythm token body (e.g. 'q,q,h').
     *
     * @param string $abc
     * @param bool $strict Whether unsupported tokens should invalidate the result.
     * @return string|null Null when nothing could be parsed.
     */
    public static function to_rhythm($abc, $strict = false) {
        $tokens = array();
        $tuplet = null;
        $scanned = self::scan($abc, $strict);
        if ($scanned === null) {
            return null;
        }
        foreach ($scanned as [$defaultbeats, $part]) {
            if ($part === '' || strpos($part, '|') !== false) {
                continue;
            }
            if ($part[0] === '(') {
                $tuplet = self::parse_tuplet($part);
                if ($strict && $tuplet === null) {
                    return null;
                }
                continue;
            }
            if ($part[0] === '[') {
                if ($strict) {
                    return null;
                }
                continue;
            }
            list($note, $multiplier, $dotted) = self::split_duration($part);
            if ($note === '') {
                continue;
            }
            $isrest = ($note === 'z' || $note === 'x');
            if (!preg_match('/^[A-Ga-g]$/', $note) && !$isrest) {
                if ($strict) {
                    return null;
                }
                continue;
            }
            $beats = $defaultbeats * $multiplier;
            if ($dotted) {
                $beats *= 1.5;
            }
            $token = self::beats_to_token($beats);
            if ($token === null) {
                if ($strict) {
                    return null;
                }
                continue;
            }
            $suffix = self::tuplet_suffix($tuplet);
            $tokens[] = ($isrest ? 'r' : '') . $token . $suffix;
        }
        return $tokens ? implode(',', $tokens) : null;
    }

    /**
     * Converts an ABC string to a melody token body (e.g. 'C4:q,R:q').
     *
     * @param string $abc
     * @param bool $strict Whether unsupported tokens should invalidate the result.
     * @return string|null Null when nothing could be parsed.
     */
    public static function to_melody($abc, $strict = false) {
        $tokens = array();
        $tuplet = null;
        $scanned = self::scan($abc, $strict);
        if ($scanned === null) {
            return null;
        }
        foreach ($scanned as [$defaultbeats, $part]) {
            if ($part === '' || strpos($part, '|') !== false) {
                continue;
            }
            if ($part[0] === '(') {
                $tuplet = self::parse_tuplet($part);
                if ($strict && $tuplet === null) {
                    return null;
                }
                continue;
            }
            if ($part[0] === '[') {
                if ($strict) {
                    return null;
                }
                continue;
            }
            list($note, $multiplier, $dotted) = self::split_duration($part);
            if ($note === '') {
                continue;
            }
            $beats = $defaultbeats * $multiplier;
            if ($dotted) {
                $beats *= 1.5;
            }
            $duration = self::beats_to_token($beats);
            if ($duration === null) {
                if ($strict) {
                    return null;
                }
                continue;
            }
            $suffix = self::tuplet_suffix($tuplet);
            if ($note === 'z' || $note === 'x') {
                $tokens[] = 'R:' . $duration . $suffix;
                continue;
            }
            $pitch = self::parse_pitch($note);
            if ($pitch === null) {
                if ($strict) {
                    return null;
                }
                continue;
            }
            $tokens[] = $pitch . ':' . $duration . $suffix;
        }
        return $tokens ? implode(',', $tokens) : null;
    }

    /**
     * Converts an ABC string to a chord progression token body (e.g.
     * 'C4+E4+G4:q,F4+A4+C5:h'). Bracketed chords become block chords; a bare
     * note becomes a single-note event; 'z'/'x' become rests.
     *
     * @param string $abc
     * @param bool $strict Whether unsupported tokens should invalidate the result.
     * @return string|null Null when nothing could be parsed.
     */
    public static function to_progression($abc, $strict = false) {
        $tokens = array();
        $tuplet = null;
        $scanned = self::scan($abc, $strict);
        if ($scanned === null) {
            return null;
        }
        foreach ($scanned as [$defaultbeats, $part]) {
            if ($part === '' || strpos($part, '|') !== false) {
                continue;
            }
            if ($part[0] === '(') {
                $tuplet = self::parse_tuplet($part);
                if ($strict && $tuplet === null) {
                    return null;
                }
                continue;
            }
            if ($part[0] === '[') {
                $close = strpos($part, ']');
                if ($close === false) {
                    if ($strict) {
                        return null;
                    }
                    continue;
                }
                $inner = substr($part, 1, $close - 1);
                list(, $multiplier, $dotted) = self::split_duration('C' . substr($part, $close + 1));
                $beats = $defaultbeats * $multiplier;
                if ($dotted) {
                    $beats *= 1.5;
                }
                $duration = self::beats_to_token($beats);
                if ($duration === null) {
                    if ($strict) {
                        return null;
                    }
                    continue;
                }
                $innertokens = self::tokenize($inner, $strict);
                if ($innertokens === null) {
                    return null;
                }
                $names = array();
                foreach ($innertokens as $notetoken) {
                    if ($notetoken === '' || $notetoken[0] === '(' || $notetoken[0] === '[') {
                        continue;
                    }
                    $pitch = self::parse_pitch($notetoken);
                    if ($pitch !== null) {
                        $names[] = $pitch;
                    } else if ($strict) {
                        return null;
                    }
                }
                if (empty($names)) {
                    if ($strict) {
                        return null;
                    }
                    continue;
                }
                $suffix = self::tuplet_suffix($tuplet);
                $tokens[] = implode('+', $names) . ':' . $duration . $suffix;
                continue;
            }
            list($note, $multiplier, $dotted) = self::split_duration($part);
            if ($note === '') {
                continue;
            }
            $beats = $defaultbeats * $multiplier;
            if ($dotted) {
                $beats *= 1.5;
            }
            $duration = self::beats_to_token($beats);
            if ($duration === null) {
                if ($strict) {
                    return null;
                }
                continue;
            }
            $suffix = self::tuplet_suffix($tuplet);
            if ($note === 'z' || $note === 'x') {
                $tokens[] = 'R:' . $duration . $suffix;
                continue;
            }
            $pitch = self::parse_pitch($note);
            if ($pitch === null) {
                if ($strict) {
                    return null;
                }
                continue;
            }
            $tokens[] = $pitch . ':' . $duration . $suffix;
        }
        return $tokens ? implode(',', $tokens) : null;
    }

    /**
     * Parses an ABC pitch into our 'letter+accidental+register' form.
     *
     * @param string $note
     * @return string|null
     */
    private static function parse_pitch($note) {
        $accidental = 'n';
        $octaveshift = 0;
        $letter = null;

        $i = 0;
        $len = strlen($note);
        while ($i < $len) {
            $char = $note[$i];
            if ($char === '^') {
                if ($i + 1 < $len && $note[$i + 1] === '^') {
                    $accidental = 'x';
                    $i++;
                } else {
                    $accidental = '#';
                }
            } else if ($char === '_') {
                if ($i + 1 < $len && $note[$i + 1] === '_') {
                    $accidental = 'bb';
                    $i++;
                } else {
                    $accidental = 'b';
                }
            } else if ($char === '=') {
                $accidental = 'n';
            } else if ($char === ',') {
                $octaveshift--;
            } else if ($char === "'") {
                $octaveshift++;
            } else if (ctype_alpha($char)) {
                $letter = $char;
            }
            $i++;
        }
        if ($letter === null) {
            return null;
        }
        $register = (ctype_upper($letter) ? 4 : 5) + $octaveshift;
        return strtoupper($letter) . $accidental . $register;
    }
}
