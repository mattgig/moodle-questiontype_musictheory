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
 * Shared notation helpers for the rhythm, melody and chord progression editors.
 *
 * This module centralises the duration grammar (including dots and tuplets),
 * pitch maths and the grouping logic used to draw beamed groups and tuplet
 * brackets, so that all three editors stay consistent.
 *
 * Duration tokens are a note value letter ('w', 'h', 'q', 'e', 's'), an optional
 * trailing dot, and an optional tuplet suffix '*num/den' that scales the written
 * value by num/den. For example 'e*2/3' is a triplet eighth and 'q*3/2' is a
 * duplet quarter. Rhythm tokens may carry a leading 'r' (rest).
 *
 * @module     qtype_musictheory/notation
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Duration letters mapped to their length in quarter-note beats. */
export const BEATS = {w: 4, h: 2, q: 1, e: 0.5, s: 0.25};

/** Diatonic note letters, in order. */
export const DIA = ['C', 'D', 'E', 'F', 'G', 'A', 'B'];

/** Lowest staff line (letter + register) for each clef. */
export const BOTTOM_LINE = {treble: 'E4', bass: 'G2', alto: 'F3', tenor: 'D3'};

const PITCH_CLASSES = {C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11};
const ACCIDENTAL_OFFSETS = {n: 0, '#': 1, b: -1, x: 2, bb: -2};

/**
 * Strips a leading rest marker and returns the bare duration text.
 *
 * @param {String} token
 * @return {String}
 */
const bareDuration = (token) => (token && token[0] === 'r' ? token.substring(1) : token);

/**
 * Returns the tuplet ratio embedded in a duration token, or null.
 *
 * @param {String} token
 * @return {Object|null} {num, den} meaning the written value is scaled by num/den.
 */
export const tupletInfo = (token) => {
    const value = bareDuration(token);
    if (!value) {
        return null;
    }
    const star = value.indexOf('*');
    if (star === -1) {
        return null;
    }
    const matched = value.substring(star + 1).match(/^(\d+)\/(\d+)$/);
    if (!matched) {
        return null;
    }
    const num = parseInt(matched[1], 10);
    const den = parseInt(matched[2], 10);
    if (num < 1 || den < 1) {
        return null;
    }
    return {num: num, den: den};
};

/**
 * The number shown over a tuplet group (its ratio denominator), or null.
 *
 * @param {String} token
 * @return {Number|null}
 */
export const tupletLabel = (token) => {
    const tuplet = tupletInfo(token);
    return tuplet ? tuplet.den : null;
};

/**
 * Converts a duration token to a length in quarter-note beats.
 *
 * @param {String} token A duration token, optionally with a leading 'r'.
 * @return {Number} Length in beats (0 when invalid).
 */
export const durationBeats = (token) => {
    let value = bareDuration(token);
    if (!value) {
        return 0;
    }
    let factor = 1;
    const tuplet = tupletInfo(value);
    if (tuplet) {
        factor = tuplet.num / tuplet.den;
        value = value.substring(0, value.indexOf('*'));
    }
    let dotted = false;
    if (value.slice(-1) === '.') {
        dotted = true;
        value = value.substring(0, value.length - 1);
    }
    const beats = BEATS[value] || 0;
    return dotted ? beats * 1.5 * factor : beats * factor;
};

/**
 * Returns the vertical hit area for a rest glyph.
 *
 * @param {String} token Duration token.
 * @param {Number} staffBottom Bottom staff line y coordinate.
 * @param {Number} lineSpacing Distance between staff lines.
 * @return {Object} {top, bottom}
 */
export const restHitBand = (token, staffBottom, lineSpacing = 10) => {
    const base = String(token || 'q').charAt(0);
    if (base === 'w') {
        return {top: staffBottom - 4 * lineSpacing + 2, bottom: staffBottom - 4 * lineSpacing + 10};
    }
    if (base === 'h') {
        return {top: staffBottom - 3 * lineSpacing, bottom: staffBottom - 3 * lineSpacing + 8};
    }
    if (base === 'q') {
        return {top: staffBottom - 3.5 * lineSpacing, bottom: staffBottom - 0.5 * lineSpacing};
    }
    return {top: staffBottom - 2 * lineSpacing, bottom: staffBottom - 0.5 * lineSpacing};
};

/**
 * Splits a duration token into its parts.
 *
 * @param {String} token
 * @return {Object} {base, dotted, tuplet}
 */
export const parseDuration = (token) => {
    let value = bareDuration(token);
    const tuplet = tupletInfo(value);
    if (tuplet) {
        value = value.substring(0, value.indexOf('*'));
    }
    let dotted = false;
    if (value.slice(-1) === '.') {
        dotted = true;
        value = value.substring(0, value.length - 1);
    }
    return {base: value, dotted: dotted, tuplet: tuplet};
};

/**
 * Converts a pitch to a MIDI number.
 *
 * @param {String} letter
 * @param {String} accidental
 * @param {Number} register
 * @return {Number}
 */
export const pitchToMidi = (letter, accidental, register) =>
    (register + 1) * 12 + PITCH_CLASSES[letter] + (ACCIDENTAL_OFFSETS[accidental] || 0);

/**
 * Converts a note name such as 'C#4' or 'Dbb5' to a MIDI number.
 *
 * @param {String} name
 * @return {Number|null}
 */
export const noteNameToMidi = (name) => {
    const match = (name || '').trim().match(/^([A-G])(n|#|b|x|bb)?(\d)$/);
    if (!match) {
        return null;
    }
    const accidental = match[2] && match[2] !== '' ? match[2] : 'n';
    return pitchToMidi(match[1], accidental, parseInt(match[3], 10));
};

const MIDI_SHARP_NAMES = [
    ['C', 'n'], ['C', '#'], ['D', 'n'], ['D', '#'], ['E', 'n'], ['F', 'n'],
    ['F', '#'], ['G', 'n'], ['G', '#'], ['A', 'n'], ['A', '#'], ['B', 'n'],
];
const MIDI_FLAT_NAMES = [
    ['C', 'n'], ['D', 'b'], ['D', 'n'], ['E', 'b'], ['E', 'n'], ['F', 'n'],
    ['G', 'b'], ['G', 'n'], ['A', 'b'], ['A', 'n'], ['B', 'b'], ['B', 'n'],
];

/**
 * Converts a MIDI note number to a canonical pitch object.
 *
 * @param {Number} midi
 * @param {String} preferredAccidental 'b' for flats, otherwise sharps.
 * @return {Object} {letter, accidental, register}
 */
export const midiToNote = (midi, preferredAccidental = '#') => {
    const value = Math.round(Number(midi));
    const pc = ((value % 12) + 12) % 12;
    const register = Math.floor(value / 12) - 1;
    const names = preferredAccidental === 'b' ? MIDI_FLAT_NAMES : MIDI_SHARP_NAMES;
    return {
        letter: names[pc][0],
        accidental: names[pc][1],
        register: register,
    };
};

/**
 * Diatonic index for a letter and register (C0 = 0).
 *
 * @param {String} letter
 * @param {Number} register
 * @return {Number}
 */
export const diaIndex = (letter, register) => register * 7 + DIA.indexOf(letter);

/**
 * Converts a diatonic index back to a letter and register.
 *
 * @param {Number} index
 * @return {Object}
 */
export const fromDiaIndex = (index) => ({
    letter: DIA[((index % 7) + 7) % 7],
    register: Math.floor(index / 7),
});

/**
 * Parses a letter+register string such as 'E4'.
 *
 * @param {String} value
 * @return {Object}
 */
export const parsePosition = (value) => ({letter: value[0], register: parseInt(value.substring(1), 10)});

/**
 * Number of quarter-note beats in one measure of the given time signature.
 *
 * @param {String} timesig
 * @return {Number}
 */
export const beatsPerMeasure = (timesig) => {
    const parts = (timesig || '4/4').split('/');
    const numerator = parseInt(parts[0], 10) || 4;
    const denominator = parseInt(parts[1], 10) || 4;
    return numerator * (4 / denominator);
};

/**
 * Target number of beats for a time signature and number of measures.
 *
 * @param {String} timesig
 * @param {Number} measures
 * @return {Number}
 */
export const targetBeats = (timesig, measures) => beatsPerMeasure(timesig) * (measures || 1);

/**
 * Whether the meter is compound (denominator 8 with a numerator divisible by 3).
 *
 * @param {String} timesig
 * @return {Boolean}
 */
const isCompound = (timesig) => {
    const parts = (timesig || '4/4').split('/');
    const numerator = parseInt(parts[0], 10) || 4;
    const denominator = parseInt(parts[1], 10) || 4;
    return denominator === 8 && numerator > 3 && numerator % 3 === 0;
};

/**
 * Returns the beam grouping length (in beats) for a time signature. Simple
 * meters group per quarter-note beat; compound meters group per dotted quarter.
 *
 * @param {String} timesig
 * @return {Number}
 */
export const beamGroupBeats = (timesig) => (isCompound(timesig) ? 1.5 : 1.0);

/**
 * Identifies the runs of consecutive eighth/sixteenth notes that should be
 * beamed together within the same beat group. Rests and longer values break a
 * group.
 *
 * @param {Array} events Events with {duration, rest}.
 * @param {String} timesig
 * @return {Array} An array of groups, each an array of event indices.
 */
export const beamGroups = (events, timesig) => {
    const groupLen = beamGroupBeats(timesig);
    const groups = [];
    let current = [];
    let currentGroup = null;
    let cursor = 0;
    events.forEach((event, index) => {
        const beats = durationBeats(event.duration);
        const groupIndex = Math.floor((cursor + 1e-9) / groupLen);
        const {base} = parseDuration(event.duration);
        const beamable = !event.rest && (base === 'e' || base === 's');
        if (beamable && groupIndex === currentGroup) {
            current.push(index);
        } else {
            if (current.length > 1) {
                groups.push(current);
            }
            if (beamable) {
                current = [index];
                currentGroup = groupIndex;
            } else {
                current = [];
                currentGroup = null;
            }
        }
        cursor += beats;
    });
    if (current.length > 1) {
        groups.push(current);
    }
    return groups;
};

/**
 * Identifies runs of consecutive events that share the same tuplet ratio.
 *
 * @param {Array} events Events with {duration}.
 * @return {Array} An array of {indices, label, num, den} objects.
 */
export const tupletGroups = (events) => {
    const groups = [];
    let current = [];
    let currentInfo = null;
    events.forEach((event, index) => {
        const info = tupletInfo(event.duration);
        const key = info ? info.num + '/' + info.den : null;
        if (info && currentInfo && key === currentInfo.key) {
            current.push(index);
        } else {
            if (currentInfo && current.length) {
                groups.push({indices: current, label: currentInfo.den, num: currentInfo.num, den: currentInfo.den});
            }
            if (info) {
                current = [index];
                currentInfo = {key: key, num: info.num, den: info.den};
            } else {
                current = [];
                currentInfo = null;
            }
        }
    });
    if (currentInfo && current.length) {
        groups.push({indices: current, label: currentInfo.den, num: currentInfo.num, den: currentInfo.den});
    }
    return groups;
};

/** Unicode clef glyphs (used instead of a full notation library). */
export const CLEF_GLYPHS = {
    treble: '\u{1D11E}',
    bass: '\u{1D122}',
    alto: '\u{1D121}',
    tenor: '\u{1D121}',
};

/** Unicode accidental glyphs. */
export const ACCIDENTAL_GLYPHS = {
    n: '\u266E',
    '#': '\u266F',
    b: '\u266D',
    x: '\u{1D12A}',
    bb: '\u{1D12B}',
};

/** Bundled music font family, declared in styles.css. */
export const MUSIC_FONT_FAMILY = 'MusicTheoryNotation';

/** Font stack used for clefs and accidentals. */
const MUSIC_FONT = '"MusicTheoryNotation", "Bravura", "Noto Music", "Segoe UI Symbol", "Apple Symbols", serif';

/**
 * Per-clef rendering metrics for the bundled Noto Music glyphs.
 *
 * Noto Music uses a 1000-unit em. The glyphs have very different heights, so
 * the clef font size and baseline are calibrated separately instead of using
 * one shared text baseline.
 */
const CLEF_RENDERING = {
    treble: {scale: 0.64, baseline: 0.468},
    bass: {scale: 1.0, baseline: 0.500},
    alto: {scale: 0.95, baseline: 0.501},
    tenor: {scale: 0.95, baseline: 0.501},
};

/** Sample glyphs used to force the bundled font to load. */
const MUSIC_FONT_SAMPLE = '\u{1D11E}\u{1D122}\u{1D121}\u266D\u266E\u266F\u{1D12A}\u{1D12B}';

let musicFontReady = null;

/**
 * Resolves once the bundled music font has loaded, or immediately when the
 * browser cannot load web fonts.
 *
 * @return {Promise<void>}
 */
export const whenMusicFontReady = () => {
    if (musicFontReady) {
        return musicFontReady;
    }
    if (typeof document === 'undefined' || !document.fonts || !document.fonts.load) {
        musicFontReady = Promise.resolve();
        return musicFontReady;
    }
    musicFontReady = document.fonts.load('16px "' + MUSIC_FONT_FAMILY + '"', MUSIC_FONT_SAMPLE)
        .catch(() => undefined)
        .then(() => document.fonts.ready)
        .catch(() => undefined);
    return musicFontReady;
};

/**
 * Draws a clef glyph.
 *
 * @param {CanvasRenderingContext2D} ctx
 * @param {String} clef
 * @param {Number} x Horizontal centre.
 * @param {Number} y Vertical centre.
 * @param {Number} size Font size in pixels.
 */
export const drawClef = (ctx, clef, x, y, size) => {
    const glyph = CLEF_GLYPHS[clef] || CLEF_GLYPHS.treble;
    const rendering = CLEF_RENDERING[clef] || CLEF_RENDERING.treble;
    const fontsize = size * rendering.scale;
    const baseline = y + fontsize * rendering.baseline;
    ctx.save();
    ctx.fillStyle = '#000';
    ctx.font = fontsize + 'px ' + MUSIC_FONT;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'alphabetic';
    ctx.fillText(glyph, x, baseline);
    ctx.restore();
};

/**
 * Draws an accidental glyph to the left of a note head.
 *
 * @param {CanvasRenderingContext2D} ctx
 * @param {String} accidental
 * @param {Number} x Right edge of the glyph (just left of the note head).
 * @param {Number} y Vertical centre.
 * @param {Number} size Font size in pixels.
 * @param {String} color Fill colour.
 */
export const drawAccidental = (ctx, accidental, x, y, size, color = '#000') => {
    const glyph = ACCIDENTAL_GLYPHS[accidental];
    if (!glyph) {
        return;
    }
    ctx.save();
    ctx.fillStyle = color;
    ctx.font = size + 'px ' + MUSIC_FONT;
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';
    ctx.fillText(glyph, x, y);
    ctx.restore();
};

/**
 * Creates a button.
 *
 * @param {String} label
 * @param {String} className
 * @param {Function} handler
 * @return {HTMLButtonElement}
 */
export const makeButton = (label, className, handler) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = className;
    button.textContent = label;
    button.addEventListener('click', handler);
    return button;
};

/**
 * Converts a pointer/touch event to base (unscaled) canvas coordinates.
 *
 * The editors draw in base units but render the canvas through a transform
 * (`renderScale = zoom x devicePixelRatio`), so the on-screen position must be
 * divided by that scale to recover the coordinates used for hit testing.
 *
 * @param {HTMLCanvasElement} canvas
 * @param {Event} event
 * @param {Number} renderScale The scale applied to the drawing context.
 * @return {Object} {x, y} in base drawing units.
 */
export const canvasPoint = (canvas, event, renderScale) => {
    const rect = canvas.getBoundingClientRect();
    const scale = renderScale || 1;
    const clientX = event.clientX !== undefined ? event.clientX : (event.touches && event.touches[0].clientX);
    const clientY = event.clientY !== undefined ? event.clientY : (event.touches && event.touches[0].clientY);
    return {
        x: ((clientX - rect.left) * (canvas.width / rect.width)) / scale,
        y: ((clientY - rect.top) * (canvas.height / rect.height)) / scale,
    };
};

/**
 * Draws a note value as a note symbol (head, stem, flags and dot).
 *
 * @param {CanvasRenderingContext2D} ctx
 * @param {Number} x Horizontal centre of the note head.
 * @param {Number} y Vertical centre of the note head.
 * @param {String} token Duration token, e.g. 'q', 'e.', 'w'.
 */
export const drawNoteIcon = (ctx, x, y, token) => {
    const {base} = parseDuration(token);
    const open = base === 'w' || base === 'h';
    ctx.beginPath();
    ctx.ellipse(x, y, 5, 3.8, -0.35, 0, 2 * Math.PI);
    if (open) {
        ctx.fillStyle = '#fff';
        ctx.fill();
        ctx.strokeStyle = '#000';
        ctx.stroke();
    } else {
        ctx.fillStyle = '#000';
        ctx.fill();
    }
    if (token.indexOf('.') !== -1) {
        ctx.fillStyle = '#000';
        ctx.beginPath();
        ctx.arc(x + 10, y, 1.6, 0, 2 * Math.PI);
        ctx.fill();
    }
    if (base === 'w') {
        return;
    }
    const sx = x + 4.3;
    ctx.strokeStyle = '#000';
    ctx.lineWidth = 1.3;
    ctx.beginPath();
    ctx.moveTo(sx, y);
    ctx.lineTo(sx, y - 22);
    ctx.stroke();
    const flags = base === 'e' ? 1 : (base === 's' ? 2 : 0);
    for (let f = 0; f < flags; f++) {
        const oy = y - 22 + f * 6;
        ctx.beginPath();
        ctx.moveTo(sx, oy);
        ctx.quadraticCurveTo(sx + 8, oy + 4, sx, oy + 11);
        ctx.stroke();
    }
};

/**
 * Draws a rest value as a rest symbol (with a short staff line for context).
 *
 * @param {CanvasRenderingContext2D} ctx
 * @param {Number} x Horizontal centre of the rest.
 * @param {Number} y Vertical centre of the rest.
 * @param {String} token Duration token, e.g. 'q', 'e.', 'w'.
 */
export const drawRestIcon = (ctx, x, y, token) => {
    const {base} = parseDuration(token);
    ctx.strokeStyle = '#000';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(x - 9, y - 8);
    ctx.lineTo(x + 9, y - 8);
    ctx.stroke();
    ctx.fillStyle = '#000';
    if (base === 'w') {
        ctx.fillRect(x - 6, y - 8, 12, 4);
    } else if (base === 'h') {
        ctx.fillRect(x - 6, y - 12, 12, 4);
    } else if (base === 'q') {
        ctx.beginPath();
        ctx.moveTo(x - 3, y - 16);
        ctx.lineTo(x + 3, y - 6);
        ctx.lineTo(x - 3, y + 4);
        ctx.lineTo(x + 3, y + 14);
        ctx.stroke();
    } else {
        const tails = base === 's' ? 2 : 1;
        ctx.beginPath();
        ctx.arc(x + 3, y - 1, 2, 0, 2 * Math.PI);
        ctx.fill();
        for (let t = 0; t < tails; t++) {
            ctx.beginPath();
            ctx.moveTo(x + 3, y - 1 - t * 6);
            ctx.quadraticCurveTo(x + 9, y - 7 - t * 6, x + 4, y - 13 - t * 6);
            ctx.stroke();
        }
    }
    if (token.indexOf('.') !== -1) {
        ctx.beginPath();
        ctx.arc(x + 9, y + 2, 1.6, 0, 2 * Math.PI);
        ctx.fill();
    }
};

/**
 * Builds a note- or rest-symbol icon for a duration token.
 *
 * @param {String} token
 * @param {Boolean} isRest
 * @return {HTMLCanvasElement}
 */
export const makeDurationIcon = (token, isRest) => {
    const ratio = window.devicePixelRatio || 1;
    const width = 26;
    const height = 34;
    const icon = document.createElement('canvas');
    icon.className = 'musictheory-noteicon';
    icon.width = width * ratio;
    icon.height = height * ratio;
    icon.style.width = width + 'px';
    icon.style.height = height + 'px';
    icon.style.display = 'block';
    icon.setAttribute('aria-hidden', 'true');
    const ctx = icon.getContext('2d');
    ctx.scale(ratio, ratio);
    if (isRest) {
        drawRestIcon(ctx, 10, 20, token);
    } else {
        drawNoteIcon(ctx, 9, 26, token);
    }

    // Non-binary durations (tuplets) look like their base value, so mark them
    // with the group size and a bracket to make them visually distinct.
    const tuplet = tupletInfo(token);
    if (tuplet) {
        ctx.fillStyle = '#0d6efd';
        ctx.font = 'bold 11px sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(String(tuplet.den), 20, 7);
        ctx.strokeStyle = '#0d6efd';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(15, 13);
        ctx.lineTo(25, 13);
        ctx.stroke();
    }
    return icon;
};

export default {
    BEATS,
    DIA,
    BOTTOM_LINE,
    tupletInfo,
    tupletLabel,
    durationBeats,
    restHitBand,
    parseDuration,
    pitchToMidi,
    noteNameToMidi,
    midiToNote,
    diaIndex,
    fromDiaIndex,
    parsePosition,
    beatsPerMeasure,
    targetBeats,
    beamGroupBeats,
    beamGroups,
    tupletGroups,
    makeButton,
    canvasPoint,
    drawNoteIcon,
    drawRestIcon,
    makeDurationIcon,
    MUSIC_FONT_FAMILY,
    whenMusicFontReady,
    CLEF_GLYPHS,
    ACCIDENTAL_GLYPHS,
    drawClef,
    drawAccidental,
};
