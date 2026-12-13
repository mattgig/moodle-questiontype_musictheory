define([], function() {
'use strict';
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
 * A small ABC notation parser (mirrors lib/MusicTheory/Abc.php) used by the
 * rhythm, melody and chord progression editors to allow (advanced) ABC input.
 *
 * Supports note letters, rests (z/x), accidentals (^ _ =), octave markers
 * (, and '), durations, dots, barlines, tuplets (e.g. (3CDE) and chords
 * (e.g. [CEG]).
 *
 * @module     qtype_musictheory/abc
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const BEATS = {w: 4, h: 2, q: 1, e: 0.5, s: 0.25};
const TOKEN_BY_BEATS = {'4': 'w', '3': 'h.', '2': 'h', '1.5': 'q.', '1': 'q', '0.75': 'e.', '0.5': 'e', '0.25': 's'};

/**
 * Converts a beat length to a duration token, or null if unsupported.
 *
 * @param {Number} beats
 * @return {String|null}
 */
const beatsToToken = (beats) => {
    const key = String(parseFloat(beats.toFixed(4)));
    return Object.prototype.hasOwnProperty.call(TOKEN_BY_BEATS, key) ? TOKEN_BY_BEATS[key] : null;
};

/**
 * Parses an L: header value into beats.
 *
 * @param {String} value
 * @return {Number|null}
 */
const defaultLength = (value) => {
    const m = value.trim().match(/^(\d+)\s*\/\s*(\d+)$/);
    if (m) {
        return 4 * parseInt(m[1], 10) / parseInt(m[2], 10);
    }
    if (!isNaN(parseFloat(value))) {
        return 4 * parseFloat(value);
    }
    return null;
};

/**
 * Splits an ABC body into individual tokens (notes, rests, barlines, tuplet
 * markers and bracketed chords).
 *
 * @param {String} body
 * @return {String[]}
 */
const tokenize = (body) => {
    const tokens = [];
    let i = 0;
    while (i < body.length) {
        const c = body[i];
        if (/\s/.test(c) || '|]{}\n'.indexOf(c) !== -1) {
            i++;
            continue;
        }
        if (c === '"') {
            i++;
            while (i < body.length && body[i] !== '"') {
                i++;
            }
            i++;
            continue;
        }
        if (c === '(') {
            const start = i;
            i++;
            while (i < body.length && (/[0-9]/.test(body[i]) || body[i] === ':')) {
                i++;
            }
            tokens.push(body.substring(start, i));
            continue;
        }
        if (c === '[') {
            const start = i;
            i++;
            while (i < body.length && body[i] !== ']') {
                i++;
            }
            if (i < body.length) {
                i++;
            }
            while (i < body.length && (/[0-9]/.test(body[i]) || body[i] === '/' || body[i] === '.')) {
                i++;
            }
            tokens.push(body.substring(start, i));
            continue;
        }
        const start = i;
        while (i < body.length && '^_='.indexOf(body[i]) !== -1) {
            i++;
        }
        if (i < body.length && /[A-Za-z]/.test(body[i])) {
            i++;
        } else {
            i++;
            continue;
        }
        while (i < body.length && (body[i] === ',' || body[i] === "'")) {
            i++;
        }
        while (i < body.length && (/[0-9]/.test(body[i]) || body[i] === '/' || body[i] === '.')) {
            i++;
        }
        tokens.push(body.substring(start, i));
    }
    return tokens;
};

/**
 * Scans the ABC text returning the default length and the body tokens.
 *
 * @param {String} abc
 * @return {Object}
 */
const scan = (abc) => {
    let defaultBeats = 1;
    let body = '';
    (abc || '').split(/\r\n|\r|\n/).forEach((line) => {
        line = line.replace(/%.*$/, '');
        const header = line.match(/^\s*([A-Za-z]):\s*(\S+)(.*)$/);
        if (header) {
            if (header[1].toUpperCase() === 'L') {
                const length = defaultLength(header[2]);
                if (length !== null) {
                    defaultBeats = length;
                }
            }
            body += ' ' + header[3];
            return;
        }
        body += ' ' + line;
    });
    return {defaultBeats, tokens: tokenize(body)};
};

/**
 * Splits a token into note, multiplier and dotted flag.
 *
 * @param {String} token
 * @return {Object}
 */
const splitDuration = (token) => {
    let dotted = false;
    if (token.indexOf('.') !== -1) {
        dotted = true;
        token = token.replace(/\./g, '');
    }
    const m = token.match(/^(.*?)(\d*)(?:\/(\d*))?$/);
    let note = token;
    let multiplier = 1;
    if (m) {
        note = m[1];
        const num = m[2] !== '' ? parseInt(m[2], 10) : null;
        const hasSlash = token.indexOf('/') !== -1;
        const den = m[3] !== '' ? parseInt(m[3], 10) : 2;
        if (hasSlash) {
            multiplier = (num !== null ? num : 1) / den;
        } else if (num !== null) {
            multiplier = num;
        }
    }
    return {note, multiplier, dotted};
};

/**
 * The default 'in the time of' count for an ABC tuplet prefix.
 *
 * @param {Number} p
 * @return {Number}
 */
const defaultTupletQ = (p) => {
    switch (p) {
        case 2: return 3;
        case 3: return 2;
        case 4: return 3;
        case 6: return 4;
        default: return Math.max(1, p - 1);
    }
};

/**
 * Parses an ABC tuplet marker such as '(3' or '(3:2:2'.
 *
 * @param {String} marker
 * @return {Object|null} {num, den, remaining}
 */
const parseTuplet = (marker) => {
    const parts = marker.substring(1).split(':');
    const p = parts[0] && parts[0] !== '' ? parseInt(parts[0], 10) : 0;
    if (p < 2) {
        return null;
    }
    const q = parts[1] && parts[1] !== '' ? parseInt(parts[1], 10) : defaultTupletQ(p);
    const count = parts[2] && parts[2] !== '' ? parseInt(parts[2], 10) : p;
    if (q < 1 || count < 1) {
        return null;
    }
    return {num: q, den: count, remaining: count};
};

/**
 * Consumes one note from the current tuplet, returning the token suffix.
 *
 * @param {Object} state Holder with a mutable tuplet property.
 * @return {String}
 */
const tupletSuffix = (state) => {
    if (!state.tuplet) {
        return '';
    }
    const suffix = '*' + state.tuplet.num + '/' + state.tuplet.den;
    state.tuplet.remaining--;
    if (state.tuplet.remaining <= 0) {
        state.tuplet = null;
    }
    return suffix;
};

/**
 * Parses an ABC pitch to letter+accidental+register.
 *
 * @param {String} note
 * @return {String|null}
 */
const parsePitch = (note) => {
    let accidental = 'n';
    let octaveShift = 0;
    let letter = null;
    for (let i = 0; i < note.length; i++) {
        const c = note[i];
        if (c === '^') {
            if (note[i + 1] === '^') {
                accidental = 'x';
                i++;
            } else {
                accidental = '#';
            }
        } else if (c === '_') {
            if (note[i + 1] === '_') {
                accidental = 'bb';
                i++;
            } else {
                accidental = 'b';
            }
        } else if (c === '=') {
            accidental = 'n';
        } else if (c === ',') {
            octaveShift--;
        } else if (c === "'") {
            octaveShift++;
        } else if (/[A-Za-z]/.test(c)) {
            letter = c;
        }
    }
    if (letter === null) {
        return null;
    }
    const register = (letter === letter.toUpperCase() ? 4 : 5) + octaveShift;
    return letter.toUpperCase() + accidental + register;
};

/**
 * Converts an ABC string to a rhythm token body.
 *
 * @param {String} abc
 * @return {String}
 */
const toRhythm = (abc) => {
    const {defaultBeats, tokens} = scan(abc);
    const out = [];
    const state = {tuplet: null};
    tokens.forEach((token) => {
        if (token === '') {
            return;
        }
        if (token[0] === '(') {
            state.tuplet = parseTuplet(token);
            return;
        }
        if (token[0] === '[') {
            return;
        }
        const {note, multiplier, dotted} = splitDuration(token);
        if (note === '') {
            return;
        }
        const isRest = note === 'z' || note === 'x';
        if (!isRest && !/^[A-Ga-g]$/.test(note)) {
            return;
        }
        let beats = defaultBeats * multiplier;
        if (dotted) {
            beats *= 1.5;
        }
        const duration = beatsToToken(beats);
        if (duration === null) {
            return;
        }
        const suffix = tupletSuffix(state);
        out.push((isRest ? 'r' : '') + duration + suffix);
    });
    return out.join(',');
};

/**
 * Converts an ABC string to a melody token body.
 *
 * @param {String} abc
 * @return {String}
 */
const toMelody = (abc) => {
    const {defaultBeats, tokens} = scan(abc);
    const out = [];
    const state = {tuplet: null};
    tokens.forEach((token) => {
        if (token === '') {
            return;
        }
        if (token[0] === '(') {
            state.tuplet = parseTuplet(token);
            return;
        }
        if (token[0] === '[') {
            return;
        }
        const {note, multiplier, dotted} = splitDuration(token);
        if (note === '') {
            return;
        }
        let beats = defaultBeats * multiplier;
        if (dotted) {
            beats *= 1.5;
        }
        const duration = beatsToToken(beats);
        if (duration === null) {
            return;
        }
        const suffix = tupletSuffix(state);
        if (note === 'z' || note === 'x') {
            out.push('R:' + duration + suffix);
            return;
        }
        const pitch = parsePitch(note);
        if (pitch !== null) {
            out.push(pitch + ':' + duration + suffix);
        }
    });
    return out.join(',');
};

/**
 * Converts an ABC string to a chord progression token body. Bracketed chords
 * become block chords; a bare note becomes a single-note event.
 *
 * @param {String} abc
 * @return {String}
 */
const toProgression = (abc) => {
    const {defaultBeats, tokens} = scan(abc);
    const out = [];
    const state = {tuplet: null};
    tokens.forEach((token) => {
        if (token === '') {
            return;
        }
        if (token[0] === '(') {
            state.tuplet = parseTuplet(token);
            return;
        }
        if (token[0] === '[') {
            const close = token.indexOf(']');
            if (close === -1) {
                return;
            }
            const inner = token.substring(1, close);
            const {multiplier, dotted} = splitDuration('C' + token.substring(close + 1));
            let beats = defaultBeats * multiplier;
            if (dotted) {
                beats *= 1.5;
            }
            const duration = beatsToToken(beats);
            if (duration === null) {
                return;
            }
            const names = [];
            tokenize(inner).forEach((noteToken) => {
                if (noteToken === '' || noteToken[0] === '(' || noteToken[0] === '[') {
                    return;
                }
                const pitch = parsePitch(noteToken);
                if (pitch !== null) {
                    names.push(pitch);
                }
            });
            if (names.length === 0) {
                return;
            }
            const suffix = tupletSuffix(state);
            out.push(names.join('+') + ':' + duration + suffix);
            return;
        }
        const {note, multiplier, dotted} = splitDuration(token);
        if (note === '') {
            return;
        }
        let beats = defaultBeats * multiplier;
        if (dotted) {
            beats *= 1.5;
        }
        const duration = beatsToToken(beats);
        if (duration === null) {
            return;
        }
        const suffix = tupletSuffix(state);
        if (note === 'z' || note === 'x') {
            out.push('R:' + duration + suffix);
            return;
        }
        const pitch = parsePitch(note);
        if (pitch !== null) {
            out.push(pitch + ':' + duration + suffix);
        }
    });
    return out.join(',');
};

/**
 * Converts a beat length to an ABC duration suffix (with L:1/4 assumed).
 *
 * @param {Number} beats
 * @return {String}
 */
const toAbcLength = (beats) => {
    const map = {'4': '4', '3': '3', '2': '2', '1.5': '3/2', '1': '', '0.75': '3/4', '0.5': '/2', '0.25': '/4'};
    const key = String(parseFloat(beats.toFixed(4)));
    return Object.prototype.hasOwnProperty.call(map, key) ? map[key] : '';
};

/**
 * Converts a pitch to ABC notation (L:1/4 assumed).
 *
 * @param {String} letter
 * @param {String} accidental
 * @param {Number} register
 * @return {String}
 */
const pitchToAbc = (letter, accidental, register) => {
    const accMap = {n: '', '#': '^', b: '_', x: '^^', bb: '__'};
    const up = register <= 4;
    const octave = up ? ','.repeat(Math.max(0, 4 - register)) : "'".repeat(Math.max(0, register - 5));
    const l = up ? letter.toUpperCase() : letter.toLowerCase();
    const prefix = Object.prototype.hasOwnProperty.call(accMap, accidental) ? accMap[accidental] : '=';
    return prefix + l + octave;
};

/**
 * The written (untampered) length of a duration token in beats.
 *
 * @param {String} token
 * @return {Number}
 */
const writtenBeats = (token) => {
    let value = token;
    if (value[0] === 'r') {
        value = value.substring(1);
    }
    const star = value.indexOf('*');
    if (star !== -1) {
        value = value.substring(0, star);
    }
    let dotted = false;
    if (value.slice(-1) === '.') {
        dotted = true;
        value = value.substring(0, value.length - 1);
    }
    const beats = BEATS[value] || 0;
    return dotted ? beats * 1.5 : beats;
};

/**
 * The tuplet ratio of a duration token, or null.
 *
 * @param {String} token
 * @return {Object|null}
 */
const tupletInfo = (token) => {
    let value = token;
    if (value[0] === 'r') {
        value = value.substring(1);
    }
    const star = value.indexOf('*');
    if (star === -1) {
        return null;
    }
    const m = value.substring(star + 1).match(/^(\d+)\/(\d+)$/);
    if (!m) {
        return null;
    }
    return {num: parseInt(m[1], 10), den: parseInt(m[2], 10)};
};

/**
 * Serialises a note event to an ABC note/rest string.
 *
 * @param {Object} event
 * @param {String} length
 * @param {Boolean} isMelody
 * @return {String}
 */
const eventToAbc = (event, length, isMelody) => {
    if (isMelody) {
        if (event.rest) {
            return 'z' + length;
        }
        return pitchToAbc(event.letter, event.accidental, event.register) + length;
    }
    return (event.rest ? 'z' : 'C') + length;
};

/**
 * Serialises events (with duration tokens) to ABC, emitting tuplet markers.
 *
 * @param {Array} events
 * @param {Boolean} isMelody
 * @return {String}
 */
const eventsToAbc = (events, isMelody) => {
    const parts = [];
    let i = 0;
    while (i < events.length) {
        const info = tupletInfo(events[i].duration);
        if (info) {
            const start = i;
            while (i < events.length && tupletInfo(events[i].duration) &&
                    tupletInfo(events[i].duration).den === info.den &&
                    tupletInfo(events[i].duration).num === info.num) {
                i++;
            }
            parts.push('(' + info.den);
            for (let k = start; k < i; k++) {
                parts.push(eventToAbc(events[k], toAbcLength(writtenBeats(events[k].duration)), isMelody));
            }
        } else {
            parts.push(eventToAbc(events[i], toAbcLength(writtenBeats(events[i].duration)), isMelody));
            i++;
        }
    }
    return 'L:1/4 ' + parts.join(' ');
};

/**
 * Serialises melody events to ABC.
 *
 * @param {Array} events Events with {rest, letter, accidental, register, duration}.
 * @return {String}
 */
const melodyEventsToAbc = (events) => eventsToAbc(events, true);

/**
 * Serialises rhythm events to ABC.
 *
 * @param {Array} events Events with {rest, duration}.
 * @return {String}
 */
const rhythmEventsToAbc = (events) => eventsToAbc(events, false);

/**
 * Serialises progression events to ABC.
 *
 * @param {Array} events Events with {rest, notes, duration}.
 * @return {String}
 */
const progressionEventsToAbc = (events) => {
    const parts = [];
    let i = 0;
    const noteAbc = (note) => pitchToAbc(note.letter, note.accidental, note.register);
    const render = (event) => {
        const length = toAbcLength(writtenBeats(event.duration));
        if (event.rest) {
            return 'z' + length;
        }
        if (event.notes.length === 1) {
            return noteAbc(event.notes[0]) + length;
        }
        return '[' + event.notes.map(noteAbc).join('') + ']' + length;
    };
    while (i < events.length) {
        const info = tupletInfo(events[i].duration);
        if (info) {
            const start = i;
            while (i < events.length && tupletInfo(events[i].duration) &&
                    tupletInfo(events[i].duration).den === info.den &&
                    tupletInfo(events[i].duration).num === info.num) {
                i++;
            }
            parts.push('(' + info.den);
            for (let k = start; k < i; k++) {
                parts.push(render(events[k]));
            }
        } else {
            parts.push(render(events[i]));
            i++;
        }
    }
    return 'L:1/4 ' + parts.join(' ');
};

return {
    toRhythm,
    toMelody,
    toProgression,
    beatsToToken,
    melodyEventsToAbc,
    rhythmEventsToAbc,
    progressionEventsToAbc,
};

});
