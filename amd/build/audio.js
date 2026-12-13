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
 * Offline Web Audio playback for the music theory question type.
 *
 * The engine is intentionally self-contained (no external soundfonts or CDN
 * requests) and synthesises all material. It exposes a small API that the
 * question renderers use to play prompts, the correct answer and the
 * student's own answer.
 *
 * Events are described as objects: {midi: int|int[], onset: beats, duration:
 * beats, velocity?: number}. Onsets and durations are expressed in beats and
 * converted to seconds using the requested tempo.
 *
 * @module     qtype_musictheory/audio
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

let context = null;
let groups = [];
let masterBus = null;

/**
 * Returns (and lazily creates) the shared audio context.
 *
 * @return {AudioContext}
 */
const ensureContext = () => {
    if (!context) {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        context = new AudioContextClass();
    }
    return context;
};

/**
 * Returns a shared compressor placed between the per-playback gain and the
 * output. It gives the summed voices of a chord headroom so that dense chords
 * (where several notes sound at once) do not clip and distort.
 *
 * @param {AudioContext} ctx
 * @return {DynamicsCompressorNode}
 */
const ensureMasterBus = (ctx) => {
    if (!masterBus) {
        masterBus = ctx.createDynamicsCompressor();
        masterBus.threshold.value = -10;
        masterBus.knee.value = 12;
        masterBus.ratio.value = 8;
        masterBus.attack.value = 0.003;
        masterBus.release.value = 0.25;

        const limiter = ctx.createWaveShaper();
        limiter.curve = limiterCurve();
        limiter.oversample = '2x';
        masterBus.connect(limiter);
        limiter.connect(ctx.destination);
    }
    return masterBus;
};

/**
 * Builds a transparent soft limiter curve. Values below the threshold pass
 * unchanged; peaks are rounded off smoothly so transients never exceed unity.
 *
 * @return {Float32Array}
 */
const limiterCurve = () => {
    if (limiterCurve.cache) {
        return limiterCurve.cache;
    }
    const points = 8192;
    const threshold = 0.9;
    const curve = new Float32Array(points);
    for (let i = 0; i < points; i++) {
        const x = (i / (points - 1)) * 2 - 1;
        const sign = x < 0 ? -1 : 1;
        const magnitude = Math.abs(x);
        if (magnitude <= threshold) {
            curve[i] = x;
        } else {
            const excess = (magnitude - threshold) / (1 - threshold);
            curve[i] = sign * (threshold + (1 - threshold) * Math.tanh(excess));
        }
    }
    limiterCurve.cache = curve;
    return curve;
};

/**
 * Converts a MIDI note number to a frequency in Hz.
 *
 * @param {Number} midi
 * @return {Number}
 */
const midiToFrequency = (midi) => 440 * Math.pow(2, (midi - 69) / 12);

/**
 * Instrument definitions.
 *
 * Additive instruments list their partials in `osc`; every partial is a sine or
 * shaped oscillator with an optional `decay` (higher partials fade faster, which
 * is what makes struck/plucked strings sound natural). `fm` adds a decaying
 * frequency modulator for tine/bell timbres, `vibrato` an LFO on the pitch,
 * `noise` a short filtered burst for breath/hammer transients and `filter.env`
 * sweeps the low-pass so sustained notes open up. `kind: 'pluck'` switches to a
 * Karplus-Strong string model (see {@link pluckBuffer}).
 *
 * @type {Object}
 */
const INSTRUMENTS = {
    piano: {
        attack: 0.003, release: 0.24, sustain: 0.72,
        filter: {type: 'lowpass', frequency: 6000, q: 0.4,
            env: {from: 7600, to: 1900, time: 0.85, settle: 1200, settleTime: 0.7}},
        body: {type: 'peaking', frequency: 220, q: 0.9, gain: 4},
        noise: {gain: 0.12, type: 'bandpass', frequency: 3200, q: 0.8, duration: 0.018},
        osc: [
            {ratio: 1, type: 'sine', gain: 1.0, decay: 4.0, detune: -1.5},
            {ratio: 1.002, type: 'sine', gain: 0.35, decay: 3.6, detune: 1.5},
            {ratio: 2.003, type: 'sine', gain: 0.45, decay: 2.4},
            {ratio: 3.009, type: 'sine', gain: 0.22, decay: 1.6},
            {ratio: 4.023, type: 'sine', gain: 0.12, decay: 1.1},
            {ratio: 5.045, type: 'sine', gain: 0.07, decay: 0.8},
            {ratio: 6.075, type: 'sine', gain: 0.04, decay: 0.6},
            {ratio: 8.0, type: 'sine', gain: 0.025, decay: 0.45},
        ],
    },
    epiano: {
        attack: 0.005, release: 0.38, sustain: 0.62,
        fm: {ratio: 12, index: 1.4, decay: 0.55},
        filter: {type: 'lowpass', frequency: 4200, q: 0.35},
        body: {type: 'peaking', frequency: 190, q: 1.0, gain: 3},
        noise: {gain: 0.05, type: 'bandpass', frequency: 1800, q: 0.7, duration: 0.012},
        osc: [
            {ratio: 1, type: 'sine', gain: 1.0, decay: 3.4},
            {ratio: 2, type: 'sine', gain: 0.12, decay: 1.4},
            {ratio: 3.01, type: 'sine', gain: 0.05, decay: 0.9},
        ],
    },
    organ: {
        attack: 0.006, release: 0.08, sustain: 1,
        vibrato: {rate: 6.4, depth: 3.5, delay: 0.05},
        filter: {type: 'lowpass', frequency: 6500, q: 0.25},
        body: {type: 'peaking', frequency: 400, q: 0.7, gain: 2},
        noise: {gain: 0.025, type: 'bandpass', frequency: 1200, q: 0.8, duration: 0.012},
        osc: [
            {ratio: 1, type: 'sine', gain: 1.0},
            {ratio: 1, type: 'sine', gain: 0.35, detune: 4},
            {ratio: 1, type: 'sine', gain: 0.35, detune: -4},
            {ratio: 2, type: 'sine', gain: 0.45},
            {ratio: 3, type: 'sine', gain: 0.28},
            {ratio: 4, type: 'sine', gain: 0.2},
            {ratio: 6, type: 'sine', gain: 0.12},
            {ratio: 8, type: 'sine', gain: 0.08},
            {ratio: 16, type: 'sine', gain: 0.04},
        ],
    },
    guitar: {
        kind: 'pluck', decay: 5.2, damp: 0.32, brightness: 0.82, release: 0.2, attack: 0.003,
        body: [
            {type: 'peaking', frequency: 2400, q: 1.2, gain: 6},
            {type: 'peaking', frequency: 900, q: 0.9, gain: 3},
            {type: 'highshelf', frequency: 4000, gain: 2},
            {type: 'lowpass', frequency: 6000, q: 0.7},
        ],
        pickNoise: {gain: 0.06, type: 'bandpass', frequency: 4500, q: 1.0, duration: 0.01},
        pickPosition: 0.12, pluckLayers: [{ratio: 2, gain: 0.1}], level: 1.5,
    },
    marimba: {
        attack: 0.002, release: 0.12, sustain: 0.18,
        filter: {type: 'lowpass', frequency: 3800, q: 0.4, env: {to: 1800, time: 0.35}},
        body: {type: 'peaking', frequency: 600, q: 1.2, gain: 4},
        noise: {gain: 0.08, type: 'bandpass', frequency: 2500, q: 0.8, duration: 0.012},
        osc: [
            {ratio: 1, type: 'sine', gain: 1.0, decay: 0.8},
            {ratio: 3.98, type: 'sine', gain: 0.35, decay: 0.3},
            {ratio: 9.9, type: 'sine', gain: 0.12, decay: 0.15},
            {ratio: 16, type: 'sine', gain: 0.05, decay: 0.1},
        ],
    },
    strings: {
        attack: 0.22, release: 0.4, sustain: 0.9,
        vibrato: {rate: 4.6, depth: 6, delay: 0.35},
        filter: {type: 'lowpass', frequency: 2200, q: 0.6,
            env: {from: 900, to: 2800, time: 0.7, settle: 1800, settleTime: 0.6}},
        body: [
            {type: 'peaking', frequency: 300, q: 0.6, gain: 3},
            {type: 'peaking', frequency: 1100, q: 0.7, gain: 2},
        ],
        breath: {gain: 0.02, type: 'bandpass', frequency: 1500, q: 0.6, attack: 0.12},
        osc: [
            {ratio: 1, type: 'sawtooth', gain: 0.5, detune: -12},
            {ratio: 1, type: 'sawtooth', gain: 0.5, detune: 12},
            {ratio: 1, type: 'sawtooth', gain: 0.35, detune: 0},
            {ratio: 1, type: 'sawtooth', gain: 0.25, detune: -5},
            {ratio: 1, type: 'sawtooth', gain: 0.25, detune: 5},
            {ratio: 2, type: 'sine', gain: 0.08, detune: 4},
        ],
    },
    flute: {
        attack: 0.055, release: 0.25, sustain: 0.95,
        vibrato: {rate: 5.0, depth: 7, delay: 0.3},
        filter: {type: 'lowpass', frequency: 7000, q: 0.2},
        body: {type: 'peaking', frequency: 1000, q: 0.5, gain: 1},
        noise: {gain: 0.03, type: 'bandpass', frequency: 5000, q: 0.8, duration: 0.03},
        breath: {gain: 0.008, type: 'bandpass', frequency: 2500, q: 0.5, attack: 0.03, release: 0.08},
        osc: [
            {ratio: 1, type: 'sine', gain: 1.0},
            {ratio: 2, type: 'sine', gain: 0.18},
            {ratio: 3, type: 'sine', gain: 0.06},
            {ratio: 4, type: 'sine', gain: 0.02},
        ],
    },
    clarinet: {
        attack: 0.025, release: 0.16, sustain: 0.9,
        vibrato: {rate: 5.4, depth: 4, delay: 0.35},
        filter: {type: 'lowpass', frequency: 2800, q: 0.6,
            env: {from: 1600, to: 3000, time: 0.08, settle: 2400, settleTime: 0.18}},
        body: {type: 'peaking', frequency: 700, q: 1.2, gain: 4},
        noise: {gain: 0.04, type: 'bandpass', frequency: 1400, q: 0.9, duration: 0.025},
        breath: {gain: 0.012, type: 'lowpass', frequency: 1800, q: 0.5, attack: 0.03},
        osc: [
            {ratio: 1, type: 'sine', gain: 1.0},
            {ratio: 3, type: 'sine', gain: 0.35},
            {ratio: 5, type: 'sine', gain: 0.16},
            {ratio: 7, type: 'sine', gain: 0.08},
            {ratio: 9, type: 'sine', gain: 0.04},
            {ratio: 2, type: 'sine', gain: 0.04},
        ],
    },
    cello: {
        attack: 0.09, release: 0.3, sustain: 0.9,
        vibrato: {rate: 4.5, depth: 7, delay: 0.3},
        filter: {type: 'lowpass', frequency: 1500, q: 0.7,
            env: {from: 700, to: 2100, time: 0.5, settle: 1400, settleTime: 0.55}},
        body: [
            {type: 'peaking', frequency: 160, q: 1.0, gain: 6},
            {type: 'peaking', frequency: 600, q: 0.8, gain: 3},
        ],
        noise: {gain: 0.025, type: 'bandpass', frequency: 600, q: 0.8, duration: 0.06},
        breath: {gain: 0.015, type: 'bandpass', frequency: 700, q: 0.6, attack: 0.06},
        osc: [
            {ratio: 1, type: 'sawtooth', gain: 0.65, detune: -6},
            {ratio: 1, type: 'sawtooth', gain: 0.55, detune: 6},
            {ratio: 1, type: 'sawtooth', gain: 0.35, detune: 0},
            {ratio: 0.5, type: 'sine', gain: 0.25},
            {ratio: 2, type: 'sine', gain: 0.15},
        ],
    },
    violin: {
        attack: 0.08, release: 0.2, sustain: 0.9,
        vibrato: {rate: 5.8, depth: 10, delay: 0.15},
        filter: {type: 'lowpass', frequency: 3800, q: 0.9,
            env: {from: 1800, to: 5200, time: 0.2, settle: 3600, settleTime: 0.3}},
        body: [
            {type: 'peaking', frequency: 1000, q: 1.2, gain: 5},
            {type: 'peaking', frequency: 2600, q: 1.1, gain: 4},
        ],
        noise: {gain: 0.04, type: 'bandpass', frequency: 2400, q: 0.8, duration: 0.04},
        breath: {gain: 0.015, type: 'bandpass', frequency: 3000, q: 0.6, attack: 0.08},
        osc: [
            {ratio: 1, type: 'sawtooth', gain: 0.55, detune: -3},
            {ratio: 1, type: 'sawtooth', gain: 0.55, detune: 3},
            {ratio: 1, type: 'sawtooth', gain: 0.4, detune: 0},
            {ratio: 2, type: 'sine', gain: 0.15},
            {ratio: 3, type: 'sine', gain: 0.08},
            {ratio: 4, type: 'sine', gain: 0.04},
        ],
    },
    trumpet: {
        attack: 0.04, release: 0.2, sustain: 0.92, level: 1.15,
        vibrato: {rate: 5.2, depth: 6, delay: 0.35},
        filter: {type: 'lowpass', frequency: 3600, q: 0.8,
            env: {from: 700, to: 5000, time: 0.15, settle: 2800, settleTime: 0.35}},
        body: [
            {type: 'peaking', frequency: 300, q: 0.8, gain: 4},
            {type: 'peaking', frequency: 1200, q: 1.1, gain: 5},
            {type: 'highshelf', frequency: 5000, gain: 2},
        ],
        noise: {gain: 0.04, type: 'bandpass', frequency: 900, q: 0.9, duration: 0.03},
        breath: {gain: 0.012, type: 'bandpass', frequency: 1600, q: 0.7, attack: 0.02},
        osc: [
            {ratio: 1, type: 'sawtooth', gain: 0.5, detune: -4},
            {ratio: 1, type: 'sawtooth', gain: 0.5, detune: 4},
            {ratio: 1, type: 'sawtooth', gain: 0.35, detune: 0},
            {ratio: 2, type: 'sawtooth', gain: 0.22},
            {ratio: 3, type: 'sawtooth', gain: 0.12},
            {ratio: 4, type: 'sawtooth', gain: 0.06},
            {ratio: 0.5, type: 'sine', gain: 0.18},
        ],
    },
    harp: {
        kind: 'pluck', decay: 7.2, damp: 0.4, brightness: 0.3, release: 0.34, attack: 0.03,
        body: [
            {type: 'peaking', frequency: 260, q: 0.8, gain: 3},
            {type: 'peaking', frequency: 500, q: 0.7, gain: 2},
            {type: 'highshelf', frequency: 1000, gain: -16},
        ],
        pickNoise: {gain: 0.005, type: 'bandpass', frequency: 2800, q: 0.7, duration: 0.008},
        pickPosition: 0.28, level: 1.4,
    },
    harpsichord: {
        kind: 'pluck', decay: 1.9, damp: 0.26, brightness: 0.98, release: 0.08, attack: 0.0015,
        body: [
            {type: 'peaking', frequency: 520, q: 1.0, gain: 1},
            {type: 'peaking', frequency: 3000, q: 1.2, gain: 2},
            {type: 'highshelf', frequency: 2600, gain: 2},
        ],
        pickNoise: {gain: 0.16, type: 'bandpass', frequency: 6000, q: 1.0, duration: 0.008},
        pickPosition: 0.12, fixedVelocity: 0.65, level: 1.0,
        pluckLayers: [{ratio: 2, gain: 0.38}, {ratio: 4, gain: 0.14}],
    },
    bells: {
        attack: 0.002, release: 1.5, releaseFactor: 0.7, sustain: 0.06,
        filter: {type: 'lowpass', frequency: 10000, q: 0.1},
        osc: [
            {ratio: 0.5, type: 'sine', gain: 0.18, decay: 6.5},
            {ratio: 1, type: 'sine', gain: 0.9, decay: 5.5},
            {ratio: 2.0, type: 'sine', gain: 0.26, decay: 4.0},
            {ratio: 2.4, type: 'sine', gain: 0.18, decay: 3.5},
            {ratio: 2.76, type: 'sine', gain: 0.15, decay: 3.2},
            {ratio: 3.0, type: 'sine', gain: 0.1, decay: 3.0},
            {ratio: 4.2, type: 'sine', gain: 0.07, decay: 2.2},
            {ratio: 5.4, type: 'sine', gain: 0.08, decay: 1.8},
            {ratio: 7.1, type: 'sine', gain: 0.03, decay: 1.1},
            {ratio: 8.9, type: 'sine', gain: 0.04, decay: 1.0},
            {ratio: 10.9, type: 'sine', gain: 0.02, decay: 0.7},
        ],
    },
};

/**
 * Returns the profile for the requested instrument (falls back to piano).
 *
 * @param {String} instrument
 * @return {Object}
 */
const instrumentProfile = (instrument) => INSTRUMENTS[instrument] || INSTRUMENTS.piano;

/** Instruments that use the compact MuseScore General sample bank. */
const SAMPLE_INSTRUMENTS = [
    'piano', 'epiano', 'organ', 'clarinet', 'guitar', 'harpsichord', 'marimba',
    'strings', 'violin', 'flute', 'cello', 'trumpet', 'harp', 'bells',
    'xylophone', 'steeldrum', 'banjo', 'sitar', 'accordion', 'harmonica', 'oboe',
    'altosax', 'trombone', 'tuba', 'choir', 'piccolo',
];

let sampleManifestPromise = null;
const sampleBankPromises = {};
let playbackGeneration = 0;

/**
 * Returns the base URL for the sample bank.
 *
 * @param {Object} options
 * @return {String}
 */
const sampleBaseUrl = (options = {}) => {
    if (options.samplebase) {
        return options.samplebase.replace(/\/?$/, '/');
    }
    const wwwroot = window.M && window.M.cfg && window.M.cfg.wwwroot ? window.M.cfg.wwwroot : '';
    return wwwroot.replace(/\/$/, '') + '/question/type/musictheory/amd/src/samples/';
};

/**
 * Loads and caches the sample manifest.
 *
 * @param {Object} options
 * @return {Promise<Object|null>}
 */
const loadSampleManifest = (options = {}) => {
    if (!sampleManifestPromise) {
        sampleManifestPromise = fetch(sampleBaseUrl(options) + 'manifest.json')
            .then((response) => {
                if (!response.ok) {
                    throw new Error('Sample manifest unavailable');
                }
                return response.json();
            })
            .catch(() => {
                sampleManifestPromise = null;
                return null;
            });
    }
    return sampleManifestPromise;
};

/**
 * Decodes an audio file into an AudioBuffer.
 *
 * @param {AudioContext} ctx
 * @param {ArrayBuffer} data
 * @return {Promise<AudioBuffer>}
 */
const decodeAudio = (ctx, data) => new Promise((resolve, reject) => {
    ctx.decodeAudioData(data, resolve, reject);
});

/**
 * Loads and caches a sampled instrument bank.
 *
 * @param {AudioContext} ctx
 * @param {String} instrument
 * @param {Object} options
 * @return {Promise<Object|null>}
 */
const loadSampleBank = (ctx, instrument, options = {}) => {
    if (sampleBankPromises[instrument]) {
        return sampleBankPromises[instrument];
    }
    sampleBankPromises[instrument] = (async() => {
        const manifest = await loadSampleManifest(options);
        let entry = null;
        if (manifest) {
            if (instrument === 'percussion') {
                entry = manifest.percussion;
            } else if (manifest.samples) {
                entry = manifest.samples[instrument];
            }
        }
        if (!entry) {
            throw new Error('Sample bank unavailable');
        }
        const response = await fetch(sampleBaseUrl(options) + entry.file);
        if (!response.ok) {
            throw new Error('Sample bank unavailable');
        }
        const buffer = await decodeAudio(ctx, await response.arrayBuffer());
        return Object.assign({}, entry, {buffer});
    })().catch(() => {
        delete sampleBankPromises[instrument];
        return null;
    });
    return sampleBankPromises[instrument];
};

/**
 * Schedules one sampled note.
 *
 * @param {AudioContext} ctx
 * @param {AudioNode} destination
 * @param {Number} midi
 * @param {Number} start
 * @param {Number} end
 * @param {Object} bank
 * @param {Number} velocity
 * @return {Object[]}
 */
const scheduleSampleNote = (ctx, destination, midi, start, end, bank, velocity) => {
    let sample = bank.samples[0];
    let distance = Infinity;
    bank.samples.forEach((candidate) => {
        const candidateDistance = Math.abs(midi - candidate.root);
        if (candidateDistance < distance) {
            sample = candidate;
            distance = candidateDistance;
        }
    });

    const source = ctx.createBufferSource();
    source.buffer = bank.buffer;
    source.playbackRate.value = Math.pow(2, (midi - sample.root) / 12);
    if (bank.loop && sample.loopStart !== null && sample.loopEnd !== null) {
        source.loop = true;
        source.loopStart = sample.offset + sample.loopStart;
        source.loopEnd = sample.offset + sample.loopEnd;
    }

    const gain = ctx.createGain();
    const duration = Math.max(0.02, end - start);
    const peak = Math.max(0.02, Math.min(1, velocity * (bank.level || 1)));
    const attack = Math.min(bank.attack || 0.006, Math.max(0.003, duration * 0.35));
    const release = Math.min(bank.release || 0.2,
            Math.max(0.02, duration * (bank.releaseFactor || 0.35)));
    gain.gain.setValueAtTime(0.0001, start);
    gain.gain.exponentialRampToValueAtTime(peak, start + attack);
    gain.gain.setValueAtTime(peak, Math.max(start + attack, end - release));
    gain.gain.exponentialRampToValueAtTime(0.0001, end);
    source.connect(gain);
    gain.connect(destination);
    source.start(start, sample.offset);
    source.stop(end + 0.05);
    return [{osc: source, gain}];
};

/**
 * Schedules one sampled percussion hit.
 *
 * @param {AudioContext} ctx
 * @param {AudioNode} destination
 * @param {String} instrument
 * @param {Number} start
 * @param {Number} velocity
 * @param {Object} bank
 * @return {Object[]|null}
 */
const scheduleSamplePercussion = (ctx, destination, instrument, start, velocity, bank) => {
    const hit = bank.hits ? bank.hits[instrument] : null;
    if (!hit) {
        return null;
    }
    const source = ctx.createBufferSource();
    source.buffer = bank.buffer;
    const gain = ctx.createGain();
    const peak = Math.max(0.02, Math.min(1,
            velocity * (bank.level || 1) * (hit.level || 1)));
    const fadeStart = Math.max(start, start + hit.duration - 0.01);
    gain.gain.setValueAtTime(peak, start);
    gain.gain.setValueAtTime(peak, fadeStart);
    gain.gain.linearRampToValueAtTime(0.0001, start + hit.duration);
    source.connect(gain);
    gain.connect(destination);
    source.start(start, hit.offset);
    source.stop(start + hit.duration + 0.01);
    return [{osc: source, gain}];
};

/** Cache of generated Karplus-Strong buffers, keyed by pitch and profile. */
const pluckCache = {};

/**
 * Synthesises a plucked-string tone with the Karplus-Strong algorithm.
 *
 * A short burst of filtered noise is fed through a delay line whose feedback is
 * a gentle low-pass; the averaging both damps the high partials (the string
 * gets mellower as it rings) and sets the decay time. The resulting buffer is
 * already at the requested pitch, so it is played back at rate 1.
 *
 * @param {AudioContext} ctx
 * @param {Number} frequency
 * @param {Object} profile
 * @return {AudioBuffer}
 */
const pluckBuffer = (ctx, frequency, profile) => {
    const damp = profile.damp === null || profile.damp === undefined ? 0.5 : profile.damp;
    const brightness = profile.brightness === null || profile.brightness === undefined ? 0.6 : profile.brightness;
    const decaySeconds = profile.decay || 3;
    const pickPosition = profile.pickPosition === null || profile.pickPosition === undefined ?
            0.2 : Math.max(0.05, Math.min(0.5, profile.pickPosition));
    const key = Math.round(frequency) + ':' + damp + ':' + brightness + ':' + decaySeconds + ':' + pickPosition;
    if (pluckCache[key] && pluckCache[key].sampleRate === ctx.sampleRate) {
        return pluckCache[key];
    }

    const sampleRate = ctx.sampleRate;
    const period = Math.max(2, Math.round(sampleRate / frequency));
    const length = Math.ceil(sampleRate * Math.min(8, decaySeconds + 1));
    const buffer = ctx.createBuffer(1, length, sampleRate);
    const data = buffer.getChannelData(0);
    const ring = new Float32Array(period);
    const excitation = new Float32Array(period);

    // Excitation: low-passed white noise; more brightness keeps more high end.
    let filtered = 0;
    for (let i = 0; i < period; i++) {
        const white = Math.random() * 2 - 1;
        filtered = filtered * (1 - brightness) + white * brightness;
        excitation[i] = white * (1 - brightness) + filtered * brightness;
    }

    // A comb-like pick position removes the partials that would have a node at
    // the plucking point, which is what gives plucked strings their character.
    const pickDelay = Math.max(1, Math.round(period * pickPosition));
    for (let i = 0; i < period; i++) {
        ring[i] = excitation[i] - excitation[(i - pickDelay + period) % period];
    }

    // Feedback coefficient chosen so the string reaches -60 dB after decaySeconds.
    const feedback = Math.pow(0.001, 1 / (frequency * decaySeconds));
    for (let i = 0; i < length; i++) {
        const index = i % period;
        const current = ring[index];
        const next = ring[(index + 1) % period];
        data[i] = current;
        ring[index] = (current * (1 - damp) + next * damp) * feedback;
    }

    // Normalise the generated string so chords and bright plectrum attacks do
    // not rely on the compressor to catch every transient.
    let maximum = 0;
    for (let i = 0; i < length; i++) {
        maximum = Math.max(maximum, Math.abs(data[i]));
    }
    if (maximum > 0.001) {
        const scale = 1.0 / maximum;
        for (let i = 0; i < length; i++) {
            data[i] *= scale;
        }
    }

    pluckCache[key] = buffer;
    return buffer;
};

/**
 * Plays a buffered plucked-string note.
 *
 * @param {AudioContext} ctx
 * @param {AudioNode} destination
 * @param {Number} midi
 * @param {Number} start
 * @param {Number} end
 * @param {Object} profile
 * @param {Number} velocity
 * @return {Object[]}
 */
const schedulePluck = (ctx, destination, midi, start, end, profile, velocity) => {
    const frequency = midiToFrequency(midi);
    const duration = Math.max(0.02, end - start);
    const source = ctx.createBufferSource();
    source.buffer = pluckBuffer(ctx, frequency, profile);
    const gain = ctx.createGain();
    const nodes = [];
    const scaledVelocity = profile.fixedVelocity === undefined ? velocity : profile.fixedVelocity;
    const peak = Math.max(0.02, Math.min(1, scaledVelocity * (profile.level || 1)));
    const attack = Math.min(profile.attack || 0.006, Math.max(0.002, duration * 0.2));
    const release = Math.min(profile.release || 0.12, Math.max(0.025, duration * 0.35));

    let sink = gain;
    gain.gain.setValueAtTime(0.0001, start);
    gain.gain.exponentialRampToValueAtTime(peak, start + attack);
    gain.gain.setValueAtTime(peak, Math.max(start + attack, end - release));
    gain.gain.exponentialRampToValueAtTime(0.0001, end);
    gain.connect(destination);
    if (profile.body) {
        const bodies = Array.isArray(profile.body) ? profile.body : [profile.body];
        for (let index = bodies.length - 1; index >= 0; index--) {
            const spec = bodies[index];
            const body = ctx.createBiquadFilter();
            body.type = spec.type || 'peaking';
            body.frequency.value = spec.frequency || 400;
            body.Q.value = spec.q || 1;
            body.gain.value = spec.gain || 0;
            body.connect(sink);
            sink = body;
        }
    }
    source.connect(sink);
    source.start(start);
    source.stop(end + 0.05);
    nodes.push({osc: source, gain});

    (profile.pluckLayers || []).forEach((layer) => {
        const layerSource = ctx.createBufferSource();
        layerSource.buffer = pluckBuffer(ctx, frequency * (layer.ratio || 2), profile);
        if (layer.detune) {
            layerSource.detune.value = layer.detune;
        }
        const layerGain = ctx.createGain();
        layerGain.gain.value = peak * (layer.gain || 0.2);
        layerSource.connect(layerGain);
        layerGain.connect(sink);
        layerSource.start(start);
        layerSource.stop(end + 0.05);
        nodes.push({osc: layerSource, gain: layerGain});
    });

    if (profile.pickNoise) {
        const pickSource = ctx.createBufferSource();
        pickSource.buffer = noiseBuffer(ctx);
        const pickFilter = ctx.createBiquadFilter();
        pickFilter.type = profile.pickNoise.type || 'bandpass';
        pickFilter.frequency.value = profile.pickNoise.frequency || 3000;
        pickFilter.Q.value = profile.pickNoise.q || 0.8;
        const pickGain = ctx.createGain();
        const amount = peak * (profile.pickNoise.gain || 0.05);
        const pickDuration = Math.min(profile.pickNoise.duration || 0.02, duration);
        pickGain.gain.setValueAtTime(amount, start);
        pickGain.gain.exponentialRampToValueAtTime(0.0001, start + pickDuration);
        pickSource.connect(pickFilter);
        pickFilter.connect(pickGain);
        pickGain.connect(gain);
        pickSource.start(start);
        pickSource.stop(start + pickDuration + 0.02);
        nodes.push({osc: pickSource, gain: pickGain});
    }

    return nodes;
};

/**
 * Schedules a single melodic note.
 *
 * Additive/FM instruments build one oscillator per partial with an optional
 * per-partial decay, routed through a shared (optionally swept) low-pass; an
 * on/off envelope follows the written duration. Optional vibrato, a filtered
 * noise transient and a decaying frequency modulator complete the timbre.
 *
 * @param {AudioContext} ctx
 * @param {AudioNode} destination
 * @param {Number} midi
 * @param {Number} start
 * @param {Number} end
 * @param {Object} profile
 * @param {Number} velocity
 * @return {Object[]}
 */
const scheduleNote = (ctx, destination, midi, start, end, profile, velocity) => {
    if (profile.kind === 'pluck') {
        return schedulePluck(ctx, destination, midi, start, end, profile, velocity);
    }

    const frequency = midiToFrequency(midi);
    const duration = Math.max(0.02, end - start);
    const peak = Math.max(0.02, Math.min(1, velocity * (profile.level || 1)));
    const attack = Math.min(profile.attack || 0.01, Math.max(0.003, duration * 0.35));
    const release = Math.min(profile.release || 0.2, Math.max(0.02, duration * (profile.releaseFactor || 0.35)));
    const sustain = profile.sustain === null || profile.sustain === undefined ? 0.8 : profile.sustain;

    // Normalise the additive partials so their gains sum to one. Without this a
    // single note already exceeds unity (the partials summed to ~2-3) and a
    // chord clips badly.
    const partialSum = profile.osc.reduce((sum, spec) => sum + (spec.gain || 0), 0) || 1;

    let sink = destination;
    if (profile.body) {
        const bodies = Array.isArray(profile.body) ? profile.body : [profile.body];
        for (let index = bodies.length - 1; index >= 0; index--) {
            const spec = bodies[index];
            const body = ctx.createBiquadFilter();
            body.type = spec.type || 'peaking';
            body.frequency.value = spec.frequency || 400;
            body.Q.value = spec.q || 1;
            body.gain.value = spec.gain || 0;
            body.connect(sink);
            sink = body;
        }
    }

    // Shared low-pass, optionally swept open at the onset and then settled back
    // to a stable brightness for sustained notes.
    if (profile.filter) {
        const filter = ctx.createBiquadFilter();
        filter.type = profile.filter.type || 'lowpass';
        filter.Q.value = profile.filter.q || 0.7;
        const env = profile.filter.env;
        const startFrequency = env && env.from !== undefined ? env.from : profile.filter.frequency;
        filter.frequency.setValueAtTime(startFrequency, start);
        if (env) {
            const sweep = Math.min(env.time || 0.5, Math.max(0.01, duration));
            filter.frequency.linearRampToValueAtTime(env.to, start + sweep);
            if (env.settle !== undefined) {
                const settleTime = Math.min(env.settleTime || 0.3,
                        Math.max(0.01, duration - sweep));
                filter.frequency.linearRampToValueAtTime(env.settle, start + sweep + settleTime);
            }
        }
        filter.connect(sink);
        sink = filter;
    }

    // Overall on/off envelope following the written duration. Attack and release
    // are clamped so short notes keep a clean shape instead of overlapping.
    const noteGain = ctx.createGain();
    noteGain.gain.setValueAtTime(0.0001, start);
    noteGain.gain.exponentialRampToValueAtTime(peak, start + attack);
    noteGain.gain.setValueAtTime(Math.max(0.0001, peak * sustain), Math.max(start + attack, end - release));
    noteGain.gain.exponentialRampToValueAtTime(0.0001, end);
    noteGain.connect(sink);

    const nodes = [];
    const oscillators = [];

    // Optional decaying frequency modulation applied to the fundamental.
    let modGain = null;
    if (profile.fm) {
        const modulator = ctx.createOscillator();
        modGain = ctx.createGain();
        const index = profile.fm.index || 1;
        modulator.type = 'sine';
        modulator.frequency.value = frequency * (profile.fm.ratio || 2);
        const fmDecay = Math.min(profile.fm.decay || 0.5, Math.max(0.01, duration * 0.8));
        modGain.gain.setValueAtTime(frequency * index, start);
        modGain.gain.exponentialRampToValueAtTime(Math.max(1, frequency * index * 0.03), start + fmDecay);
        modulator.connect(modGain);
        modulator.start(start);
        modulator.stop(end + 0.1);
        nodes.push({osc: modulator, gain: modGain});
    }

    profile.osc.forEach((spec, index) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = spec.type || 'sine';
        osc.frequency.value = frequency * spec.ratio;
        if (spec.detune) {
            osc.detune.value = spec.detune;
        }
        if (modGain && index === 0) {
            modGain.connect(osc.frequency);
        }
        const top = Math.max(0.0001, spec.gain / partialSum);
        gain.gain.setValueAtTime(top, start);
        if (spec.decay) {
            gain.gain.setValueAtTime(top, start + attack);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.0001, top * 0.08), start + attack + spec.decay);
        }
        osc.connect(gain);
        gain.connect(noteGain);
        osc.start(start);
        osc.stop(end + release + 0.1);
        oscillators.push(osc);
        nodes.push({osc, gain});
    });

    // Filtered noise burst for breath / hammer / lip transients.
    if (profile.noise) {
        const source = ctx.createBufferSource();
        source.buffer = noiseBuffer(ctx);
        const noiseFilter = ctx.createBiquadFilter();
        noiseFilter.type = profile.noise.type || 'bandpass';
        noiseFilter.frequency.value = profile.noise.frequency || 2000;
        noiseFilter.Q.value = profile.noise.q || 0.7;
        const noiseGain = ctx.createGain();
        const amount = peak * (profile.noise.gain || 0.1);
        const noiseDuration = Math.min(profile.noise.duration || 0.05, duration);
        noiseGain.gain.setValueAtTime(amount, start);
        noiseGain.gain.exponentialRampToValueAtTime(0.0001, start + noiseDuration);
        source.connect(noiseFilter);
        noiseFilter.connect(noiseGain);
        noiseGain.connect(noteGain);
        source.start(start);
        source.stop(start + noiseDuration + 0.02);
        nodes.push({osc: source, gain: noiseGain});
    }

    // Sustained breath / bow / reed noise. It follows the note envelope so wind
    // and bowed instruments retain an airy component for the whole duration.
    if (profile.breath) {
        const source = ctx.createBufferSource();
        source.buffer = noiseBuffer(ctx);
        source.loop = true;
        const breathFilter = ctx.createBiquadFilter();
        breathFilter.type = profile.breath.type || 'bandpass';
        breathFilter.frequency.value = profile.breath.frequency || 2000;
        breathFilter.Q.value = profile.breath.q || 0.7;
        const breathGain = ctx.createGain();
        const amount = peak * (profile.breath.gain || 0.02);
        const breathAttack = Math.min(profile.breath.attack || 0.05, Math.max(0.005, duration * 0.3));
        const breathRelease = Math.min(profile.breath.release || 0.1, Math.max(0.01, duration * 0.3));
        breathGain.gain.setValueAtTime(0.0001, start);
        breathGain.gain.linearRampToValueAtTime(amount, start + breathAttack);
        breathGain.gain.setValueAtTime(amount, Math.max(start + breathAttack, end - breathRelease));
        breathGain.gain.linearRampToValueAtTime(0.0001, end);
        source.connect(breathFilter);
        breathFilter.connect(breathGain);
        breathGain.connect(sink);
        source.start(start);
        source.stop(end + 0.05);
        nodes.push({osc: source, gain: breathGain});
    }

    // Pitch vibrato, faded in to avoid an artificial wobble on the attack.
    if (profile.vibrato) {
        const lfo = ctx.createOscillator();
        const depth = ctx.createGain();
        const config = profile.vibrato;
        const delay = Math.max(0, config.delay || 0);
        const fadeEnd = start + Math.min(delay + 0.25, Math.max(0.02, duration * 0.5));
        lfo.type = 'sine';
        lfo.frequency.value = config.rate || 5;
        depth.gain.setValueAtTime(0, start);
        depth.gain.linearRampToValueAtTime(config.depth || 6, fadeEnd);
        lfo.connect(depth);
        oscillators.forEach((osc) => depth.connect(osc.detune));
        lfo.start(start);
        lfo.stop(end + 0.3);
        nodes.push({osc: lfo, gain: depth});
    }

    return nodes;
};


/**
 * Stops all currently scheduled (and playing) material.
 */
const stop = () => {
    playbackGeneration++;
    groups.forEach((group) => {
        group.nodes.forEach((node) => {
            try {
                node.osc.stop();
            } catch (e) {
                // Already stopped - ignore.
            }
            try {
                node.osc.disconnect();
                node.gain.disconnect();
            } catch (e) {
                // Already disconnected - ignore.
            }
        });
        try {
            group.master.disconnect();
        } catch (e) {
            // Already disconnected - ignore.
        }
    });
    groups = [];
};

/**
 * Resumes the audio context. Must be called from a user gesture.
 *
 * @return {Promise}
 */
const resume = () => {
    const ctx = ensureContext();
    if (ctx.state === 'suspended') {
        return ctx.resume();
    }
    return Promise.resolve();
};

/** Percussion instrument names (these ignore the played pitch). */
const PERCUSSION = ['woodblock', 'clave', 'cowbell', 'snare', 'hihat', 'kick', 'tom', 'clap'];

let cachedNoise = null;

/**
 * Returns a cached buffer of white noise.
 *
 * @param {AudioContext} ctx
 * @return {AudioBuffer}
 */
const noiseBuffer = (ctx) => {
    if (cachedNoise && cachedNoise.sampleRate === ctx.sampleRate) {
        return cachedNoise;
    }
    const length = Math.floor(ctx.sampleRate * 0.5);
    const buffer = ctx.createBuffer(1, length, ctx.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < length; i++) {
        data[i] = Math.random() * 2 - 1;
    }
    cachedNoise = buffer;
    return buffer;
};

/**
 * Schedules a single percussion hit.
 *
 * @param {AudioContext} ctx
 * @param {AudioNode} destination
 * @param {String} instrument
 * @param {Number} start
 * @param {Number} velocity
 * @return {Object[]}
 */
const schedulePercussion = (ctx, destination, instrument, start, velocity) => {
    const peak = Math.max(0.05, Math.min(1, velocity));
    const nodes = [];

    const tone = (type, frequency, gainValue, duration, frequencyEnd) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(frequency, start);
        if (frequencyEnd) {
            osc.frequency.exponentialRampToValueAtTime(frequencyEnd, start + duration);
        }
        gain.gain.setValueAtTime(peak * gainValue, start);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
        osc.connect(gain);
        gain.connect(destination);
        osc.start(start);
        osc.stop(start + duration + 0.02);
        nodes.push({osc, gain});
    };

    const noise = (filterType, frequency, gainValue, duration, delay) => {
        const t = start + (delay || 0);
        const source = ctx.createBufferSource();
        source.buffer = noiseBuffer(ctx);
        const filter = ctx.createBiquadFilter();
        filter.type = filterType;
        filter.frequency.value = frequency;
        const gain = ctx.createGain();
        gain.gain.setValueAtTime(peak * gainValue, t);
        gain.gain.exponentialRampToValueAtTime(0.0001, t + duration);
        source.connect(filter);
        filter.connect(gain);
        gain.connect(destination);
        source.start(t);
        source.stop(t + duration + 0.02);
        nodes.push({osc: source, gain});
    };

    switch (instrument) {
        case 'kick':
            tone('sine', 140, 1, 0.25, 50);
            break;
        case 'snare':
            noise('highpass', 1200, 0.7, 0.18);
            tone('triangle', 180, 0.4, 0.1);
            break;
        case 'hihat':
            noise('highpass', 7000, 0.5, 0.05);
            break;
        case 'tom':
            tone('sine', 220, 1, 0.25, 120);
            break;
        case 'cowbell':
            tone('square', 540, 0.4, 0.3);
            tone('square', 800, 0.4, 0.3);
            break;
        case 'clave':
            tone('sine', 2500, 0.9, 0.05);
            break;
        case 'clap':
            noise('bandpass', 1500, 0.5, 0.04, 0);
            noise('bandpass', 1500, 0.5, 0.04, 0.012);
            noise('bandpass', 1500, 0.5, 0.06, 0.024);
            break;
        case 'woodblock':
        default:
            tone('triangle', 1800, 0.9, 0.06);
            break;
    }

    return nodes;
};

/**
 * Schedules a single, quiet metronome click.
 *
 * @param {AudioContext} ctx
 * @param {AudioNode} destination
 * @param {Number} time
 * @param {Boolean} accent Whether this is a downbeat.
 * @return {Object}
 */
const scheduleClick = (ctx, destination, time, accent) => {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = 'square';
    osc.frequency.setValueAtTime(accent ? 1760 : 1320, time);
    // Keep the click deliberately quiet so it guides rather than intrudes.
    const peak = accent ? 0.14 : 0.07;
    gain.gain.setValueAtTime(peak, time);
    gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.05);
    osc.connect(gain);
    gain.connect(destination);
    osc.start(time);
    osc.stop(time + 0.06);
    return {osc, gain};
};

/**
 * Parses a time signature into numerator and denominator.
 *
 * @param {String} timesig
 * @return {Object|null}
 */
const parseMeter = (timesig) => {
    const parts = (timesig || '').split('/');
    if (parts.length !== 2) {
        return null;
    }
    const numerator = parseInt(parts[0], 10);
    const denominator = parseInt(parts[1], 10);
    if (!numerator || !denominator) {
        return null;
    }
    return {numerator: numerator, denominator: denominator};
};

/**
 * Number of metronome clicks in one measure.
 *
 * @param {String} timesig
 * @return {Number}
 */
const meterClickCount = (timesig) => {
    const meter = parseMeter(timesig);
    if (!meter) {
        return 4;
    }
    if (meter.denominator === 8 && meter.numerator > 3 && meter.numerator % 3 === 0) {
        return Math.max(1, meter.numerator / 3);
    }
    return meter.numerator;
};

/**
 * Seconds between metronome clicks for a time signature.
 *
 * @param {String} timesig
 * @param {Number} secondsPerBeat
 * @return {Number}
 */
const meterClickSeconds = (timesig, secondsPerBeat) => {
    const meter = parseMeter(timesig);
    if (!meter) {
        return secondsPerBeat;
    }
    if (meter.denominator === 8 && meter.numerator > 3 && meter.numerator % 3 === 0) {
        return secondsPerBeat * (12 / meter.denominator);
    }
    return secondsPerBeat * (4 / meter.denominator);
};

/**
 * Plays a list of events.
 *
 * @param {Array} events
 * @param {Object} options Supported: tempo, instrument, volume, onended,
 *      metronome (Boolean) and beatsPerMeasure (Number).
 * @return {Number} The total duration in seconds.
 */
const play = async(events, options = {}) => {
    const ctx = ensureContext();
    if (ctx.state === 'suspended' &&
            !(window.OfflineAudioContext && ctx instanceof window.OfflineAudioContext)) {
        ctx.resume();
    }
    stop();
    const generation = playbackGeneration;

    const tempo = options.tempo || 90;
    const secondsPerBeat = 60 / tempo;
    const instrument = options.instrument || 'piano';
    const isPercussion = PERCUSSION.indexOf(instrument) !== -1;
    const useSamples = !isPercussion && !options.nosamples &&
            SAMPLE_INSTRUMENTS.indexOf(instrument) !== -1;
    const usePercussionSamples = isPercussion && !options.nosamples;
    let bank = null;
    if (useSamples || usePercussionSamples) {
        bank = await loadSampleBank(ctx, usePercussionSamples ? 'percussion' : instrument, options);
        if (generation !== playbackGeneration) {
            return 0;
        }
    }

    const profile = instrumentProfile(instrument);
    const velocity = options.velocity || 0.8;
    const countinClicks = options.countin ? meterClickCount(options.timesig || '') : 0;
    const countinSeconds = countinClicks * meterClickSeconds(options.timesig || '', secondsPerBeat);
    const start = ctx.currentTime + 0.08 + countinSeconds;

    const master = ctx.createGain();
    master.gain.value = options.volume !== null && options.volume !== undefined ? options.volume : 0.9;
    master.connect(ensureMasterBus(ctx));

    let end = start;
    const nodes = [];

    events.forEach((event) => {
        const onset = (event.onset || 0) * secondsPerBeat;
        const duration = Math.max(0.08, (event.duration || 1) * secondsPerBeat * 0.95);
        const noteStart = start + onset;
        const noteEnd = noteStart + duration;

        if (isPercussion) {
            const hit = bank && bank.hits ? bank.hits[instrument] : null;
            const sampled = hit ? scheduleSamplePercussion(ctx, master, instrument, noteStart,
                    event.velocity || velocity, bank) : null;
            if (sampled) {
                end = Math.max(end, noteStart + hit.duration);
                nodes.push(...sampled);
            } else {
                end = Math.max(end, noteStart + 0.3);
                nodes.push(...schedulePercussion(ctx, master, instrument, noteStart,
                        event.velocity || velocity));
            }
            return;
        }

        end = Math.max(end, noteEnd);
        const midis = Array.isArray(event.midi) ? event.midi : [event.midi];
        // Reduce the per-note level when several notes sound together so the
        // summed chord stays within range (it is further tamed by the master
        // compressor).
        const chordScale = midis.length > 1 ? 1 / Math.sqrt(midis.length) : 1;
        const noteVelocity = (event.velocity || velocity) * chordScale;
        midis.forEach((midi) => {
            if (bank) {
                nodes.push(...scheduleSampleNote(ctx, master, midi, noteStart, noteEnd, bank, noteVelocity));
            } else {
                nodes.push(...scheduleNote(ctx, master, midi, noteStart, noteEnd, profile, noteVelocity));
            }
        });
    });

    // Optional one-bar count-in before the material starts.
    if (options.countin && countinClicks > 0) {
        const clickSeconds = meterClickSeconds(options.timesig || '', secondsPerBeat);
        for (let click = 0; click < countinClicks; click++) {
            nodes.push(scheduleClick(ctx, master, start - countinSeconds + click * clickSeconds,
                    click === 0));
        }
    }

    // Optional metronome: quiet quarter-note clicks (accenting each downbeat)
    // that guide the student through more complicated rhythms.
    if (options.metronome && events.length) {
        let totalBeats = 0;
        events.forEach((event) => {
            totalBeats = Math.max(totalBeats, (event.onset || 0) + (event.duration || 0));
        });
        const beatsPerMeasure = Math.max(1, parseInt(options.beatsPerMeasure, 10) || 4);
        const clickCount = Math.max(1, Math.round(totalBeats));
        for (let beat = 0; beat < clickCount; beat++) {
            const accent = (beat % beatsPerMeasure) === 0;
            nodes.push(scheduleClick(ctx, master, start + beat * secondsPerBeat, accent));
        }
    }

    groups.push({master, nodes});

    const totalMs = Math.max(0, (end - ctx.currentTime) * 1000);
    if (typeof options.onended === 'function') {
        window.setTimeout(options.onended, totalMs + 50);
    }
    return totalMs / 1000;
};

return {
    play,
    stop,
    resume,
};

});
