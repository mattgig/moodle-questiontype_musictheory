define(['qtype_musictheory/audio', 'qtype_musictheory/questionrender'], function(audio, questionrender) {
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
 * Accessible piano pitch picker.
 *
 * This is the first-party keyboard used by keyboard-input questions and by the
 * optional keyboard input mode on staff writing questions. The legacy canvas
 * keyboard remains in keyboardui.js for compatibility only.
 *
 * @module     qtype_musictheory/pitchpicker
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */




const MIN_MIDI = 21;
const MAX_MIDI = 108;
const STORAGE_KEY = 'qtype_musictheory.pitchpicker';
const SHARP_NAMES = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
const FLAT_NAMES = ['C', 'Db', 'D', 'Eb', 'E', 'F', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'];
const BLACK_PITCH_CLASSES = [1, 3, 6, 8, 10];
const WHITE_PITCH_CLASSES = [0, 2, 4, 5, 7, 9, 11];
const QWERTY_OFFSETS = {a: 0, w: 1, s: 2, e: 3, d: 4, f: 5, t: 6, g: 7, y: 8, h: 9, u: 10, j: 11, k: 12};

/**
 * Loads persisted display preferences.
 *
 * @return {Object}
 */
const loadPreferences = () => {
    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        return stored ? JSON.parse(stored) : {};
    } catch (e) {
        return {};
    }
};

/**
 * Saves display preferences.
 *
 * @param {Object} preferences
 */
const savePreferences = (preferences) => {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(preferences));
    } catch (e) {
        // Local storage is a convenience only.
    }
};

/**
 * Returns a display label for a MIDI note.
 *
 * @param {Number} midi
 * @param {Object} config
 * @param {String} accidental
 * @return {String}
 */
const noteLabel = (midi, config, accidental = '') => {
    const labels = config.labels || {};
    const flatlabels = config.flatlabels || {};
    // A token carrying a flat accidental keeps its flat-side spelling.
    if (accidental === 'b' && flatlabels[String(midi)]) {
        return flatlabels[String(midi)];
    }
    if (labels[String(midi)]) {
        return labels[String(midi)];
    }
    const pc = midi % 12;
    const register = Math.floor(midi / 12) - 1;
    const preferFlat = accidental === 'b';
    const names = preferFlat ? FLAT_NAMES : SHARP_NAMES;
    let name = names[pc];
    if (BLACK_PITCH_CLASSES.indexOf(pc) !== -1 && accidental === '') {
        name = SHARP_NAMES[pc] + '/' + FLAT_NAMES[pc];
    }
    return name + register;
};

/**
 * Returns the accidental and letter spelling for a MIDI note.
 *
 * @param {Number} midi
 * @param {String} preference
 * @return {Object}
 */
const spelling = (midi, preference) => {
    const pc = midi % 12;
    const register = Math.floor(midi / 12) - 1;
    if (WHITE_PITCH_CLASSES.indexOf(pc) !== -1) {
        return {letter: SHARP_NAMES[pc], accidental: 'n', register: register};
    }
    if (preference === 'b') {
        const name = FLAT_NAMES[pc];
        return {letter: name[0], accidental: 'b', register: register};
    }
    const name = SHARP_NAMES[pc];
    return {letter: name[0], accidental: '#', register: register};
};

/**
 * Returns the MIDI value for a canonical note token.
 *
 * @param {String} token
 * @return {Number|null}
 */
const tokenToMidi = (token) => {
    const value = String(token || '').trim();
    if (!value) {
        return null;
    }
    let match = value.match(/^(\d+)-(\d+)$/);
    if (match) {
        return (parseInt(match[2], 10) + 1) * 12 + parseInt(match[1], 10);
    }
    match = value.match(/^([A-G])(n|#|b|x|bb)?(\d)(?:-[a-z]+)?$/);
    if (!match) {
        return null;
    }
    const offsets = {C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11};
    const accidentalOffsets = {n: 0, '#': 1, b: -1, x: 2, bb: -2};
    const offset = accidentalOffsets[(match[2] || 'n')] || 0;
    return (parseInt(match[3], 10) + 1) * 12 + offsets[match[1]] + offset;
};

/**
 * Parses a stored answer into picker selections.
 *
 * @param {String} value
 * @return {Array}
 */
const parseAnswer = (value) => {
    const raw = String(value || '').trim();
    if (!raw) {
        return [];
    }
    const tokens = raw.split(',');
    const selected = [];
    tokens.forEach((token) => {
        const midi = tokenToMidi(token);
        if (midi === null || midi < MIN_MIDI || midi > MAX_MIDI) {
            return;
        }
        let accidental = '';
        const match = String(token).trim().match(/^([A-G])(n|#|b|x|bb)?(\d)(?:-[a-z]+)?$/);
        if (match && match[2] === 'b') {
            accidental = 'b';
        } else if (match && match[2] === '#') {
            accidental = '#';
        }
        selected.push({midi: midi, accidental: accidental});
    });
    return selected;
};

/**
 * Creates the answer token for one selected MIDI note.
 *
 * @param {Object} selection
 * @param {Object} config
 * @return {String}
 */
const selectionToken = (selection, config) => {
    const part = spelling(selection.midi, selection.accidental === 'b' ? 'b' : '#');
    const subtype = config.subtype || 'keyboard-input';
    if (subtype === 'keyboard-input') {
        const pc = selection.midi % 12;
        const register = Math.floor(selection.midi / 12) - 1;
        return pc + '-' + register;
    }
    const token = part.letter + part.accidental + part.register;
    if (subtype === 'note-write') {
        let clef = config.clef || 'treble';
        if (clef === 'grandstaff') {
            clef = part.register >= 4 ? 'treble' : 'bass';
        }
        return token + '-' + clef;
    }
    return token;
};

/**
 * Serialises selected notes using the target question's answer format.
 *
 * @param {Array} selected
 * @param {Object} config
 * @return {String}
 */
const serialise = (selected, config) => {
    if (!selected.length) {
        return '';
    }
    const subtype = config.subtype || 'keyboard-input';
    let values = selected.slice();
    if (subtype === 'keyboard-input' && config.mode !== 'sequence') {
        values.sort((a, b) => a.midi - b.midi);
    }
    if (subtype === 'chordquality-write' || subtype === 'harmonicfunction-write') {
        values.sort((a, b) => a.midi - b.midi);
    }
    return values.map((selection) => selectionToken(selection, config)).join(',');
};

/**
 * Returns the initial sharp/flat preference.
 *
 * @param {Object} preferences
 * @param {Object} config
 * @return {String}
 */
const initialAccidental = (preferences, config) => {
    if (preferences.accidental === 'b' || preferences.accidental === '#') {
        return preferences.accidental;
    }
    return config.preferredaccidental === 'b' ? 'b' : '#';
};

/**
 * Returns how many octaves fit comfortably in the picker container.
 *
 * @param {HTMLElement} container
 * @return {Number}
 */
const visibleOctaveCount = (container) => {
    const width = container.clientWidth || window.innerWidth || 1024;
    if (width < 480) {
        return 1;
    }
    if (width < 760) {
        return 2;
    }
    if (width < 1000) {
        return 3;
    }
    return 4;
};

/**
 * Returns the highest base octave for the visible octave count.
 *
 * @param {Number} octaves
 * @return {Number}
 */
const maxBaseOctave = (octaves) => Math.max(0, 8 - octaves + 1);

/**
 * Returns the initial staff/keyboard mode.
 *
 * @param {Object} preferences
 * @param {Object} config
 * @return {String}
 */
const initialMode = (preferences, config) => {
    if (!config.showtoggle) {
        return 'keyboard';
    }
    return preferences.inputmode === 'keyboard' ? 'keyboard' : 'staff';
};

/**
 * Creates a picker in a container.
 *
 * @param {HTMLElement} container
 * @param {Object} config
 */
// The picker factory intentionally owns the shared widget state and controls.
// eslint-disable-next-line complexity
const createPicker = (container, config) => {
    const input = document.getElementById(config.inputname);
    if (!input) {
        return;
    }
    const preferences = loadPreferences();
    const state = {
        selected: parseAnswer(input.value),
        baseoctave: 3,
        focusedmidi: null,
        showlabels: preferences.showlabels === true,
        audio: preferences.audio !== false,
        accidental: initialAccidental(preferences, config),
        undo: [],
        autofocus: false,
        touchPointers: new Map(),
        suppressClickUntil: 0,
        mode: initialMode(preferences, config),
        readonly: !!config.readonly,
        maxkeys: parseInt(config.maxkeys, 10) || 1,
        givenmidi: config.givenmidi ? parseInt(config.givenmidi, 10) : null,
    };
    if (config.defaultmode === 'keyboard' && config.showtoggle) {
        state.mode = 'keyboard';
    }
    const initialoctaves = visibleOctaveCount(container);
    const selectedmidi = state.selected.length ? state.selected[0].midi : state.givenmidi;
    if (selectedmidi) {
        const selectedoctave = Math.floor(selectedmidi / 12) - 1;
        state.baseoctave = Math.max(0, Math.min(maxBaseOctave(initialoctaves),
                selectedoctave - Math.floor(initialoctaves / 2)));
    } else {
        state.baseoctave = Math.max(0, Math.min(maxBaseOctave(initialoctaves), 3));
    }
    state.focusedmidi = state.selected.length ? state.selected[0].midi :
            (state.givenmidi || (state.baseoctave + 1) * 12);

    const root = document.createElement('div');
    root.className = 'musictheory-pitchpicker';
    root.dataset.musictheoryPitchpicker = '1';

    let toggle = null;
    let staffContainer = null;
    if (config.showtoggle) {
        staffContainer = document.getElementById('musictheory_div_canvas_' + config.inputname);
        toggle = document.createElement('div');
        toggle.className = 'musictheory-inputmode-toggle';
        toggle.setAttribute('role', 'group');
        const staffButton = document.createElement('button');
        staffButton.type = 'button';
        staffButton.className = 'btn btn-outline-secondary btn-sm';
        staffButton.textContent = config.strstaff || 'Staff';
        const keyboardButton = document.createElement('button');
        keyboardButton.type = 'button';
        keyboardButton.className = 'btn btn-outline-secondary btn-sm';
        keyboardButton.textContent = config.strkeyboard || 'Piano';
        staffButton.addEventListener('click', () => setMode('staff'));
        keyboardButton.addEventListener('click', () => setMode('keyboard'));
        toggle.appendChild(staffButton);
        toggle.appendChild(keyboardButton);
        root.appendChild(toggle);
        state.staffbutton = staffButton;
        state.keyboardbutton = keyboardButton;
    }

    if (config.allowaccidentals === false) {
        const notice = document.createElement('div');
        notice.className = 'musictheory-pitchpicker-note';
        notice.textContent = config.strnoaccidentals ||
                'Accidentals are disabled for this question.';
        root.appendChild(notice);
    }

    const controls = document.createElement('div');
    controls.className = 'musictheory-pitchpicker-controls';
    const octaveDown = document.createElement('button');
    octaveDown.type = 'button';
    octaveDown.className = 'btn btn-outline-secondary btn-sm';
    octaveDown.textContent = '−';
    octaveDown.setAttribute('aria-label', config.stroctavedown || 'Lower octave');
    octaveDown.addEventListener('click', () => shiftOctave(-1));
    const octaveUp = document.createElement('button');
    octaveUp.type = 'button';
    octaveUp.className = 'btn btn-outline-secondary btn-sm';
    octaveUp.textContent = '+';
    octaveUp.setAttribute('aria-label', config.stroctaveup || 'Higher octave');
    octaveUp.addEventListener('click', () => shiftOctave(1));
    const labelsButton = document.createElement('button');
    labelsButton.type = 'button';
    labelsButton.className = 'btn btn-outline-secondary btn-sm';
    labelsButton.textContent = config.strlabels || 'Labels';
    labelsButton.setAttribute('aria-pressed', state.showlabels ? 'true' : 'false');
    labelsButton.addEventListener('click', () => {
        state.showlabels = !state.showlabels;
        labelsButton.setAttribute('aria-pressed', state.showlabels ? 'true' : 'false');
        preferences.showlabels = state.showlabels;
        savePreferences(preferences);
        renderKeys();
    });
    const accidentalButton = document.createElement('button');
    accidentalButton.type = 'button';
    accidentalButton.className = 'btn btn-outline-secondary btn-sm';
    accidentalButton.textContent = '♯/♭';
    accidentalButton.setAttribute('aria-label', config.strspelling || 'Toggle sharp and flat spelling');
    accidentalButton.addEventListener('click', () => toggleAccidental());
    const audioButton = document.createElement('button');
    audioButton.type = 'button';
    audioButton.className = 'btn btn-outline-secondary btn-sm';
    audioButton.textContent = config.strsound || 'Sound';
    audioButton.setAttribute('aria-pressed', state.audio ? 'true' : 'false');
    audioButton.addEventListener('click', () => {
        state.audio = !state.audio;
        audioButton.setAttribute('aria-pressed', state.audio ? 'true' : 'false');
        preferences.audio = state.audio;
        savePreferences(preferences);
    });
    const undoButton = document.createElement('button');
    undoButton.type = 'button';
    undoButton.className = 'btn btn-outline-secondary btn-sm';
    undoButton.textContent = config.strundo || 'Undo';
    undoButton.addEventListener('click', () => undo());
    const clearButton = document.createElement('button');
    clearButton.type = 'button';
    clearButton.className = 'btn btn-outline-secondary btn-sm';
    clearButton.textContent = config.strclear || 'Clear';
    clearButton.addEventListener('click', () => clear());
    [octaveDown, octaveUp, labelsButton, accidentalButton, audioButton, undoButton, clearButton].forEach((button) => {
        controls.appendChild(button);
    });
    root.appendChild(controls);

    const status = document.createElement('div');
    status.className = 'musictheory-pitchpicker-status';
    status.setAttribute('aria-live', 'polite');
    root.appendChild(status);

    const keyboard = document.createElement('div');
    keyboard.className = 'musictheory-pitchpicker-keyboard';
    keyboard.setAttribute('role', 'group');
    keyboard.setAttribute('aria-label', config.strkeyboardgroup || 'Piano keyboard');
    keyboard.tabIndex = -1;
    keyboard.addEventListener('keydown', (event) => onKeyDown(event));
    keyboard.addEventListener('pointerdown', (event) => onPointerDown(event));
    document.addEventListener('pointerup', (event) => onPointerUp(event));
    document.addEventListener('pointercancel', (event) => onPointerUp(event));
    root.appendChild(keyboard);

    const selectedHost = document.createElement('div');
    selectedHost.className = 'musictheory-pitchpicker-selected';
    root.appendChild(selectedHost);

    container.innerHTML = '';
    container.appendChild(root);

    /**
     * Records an undo snapshot.
     */
    const snapshot = () => {
        state.undo.push(state.selected.map((item) => ({midi: item.midi, accidental: item.accidental})));
        if (state.undo.length > 30) {
            state.undo.shift();
        }
    };

    /**
     * Restores the previous selection.
     */
    const undo = () => {
        const previous = state.undo.pop();
        if (previous) {
            state.selected = previous;
            update();
        }
    };

    /**
     * Clears the selection.
     */
    const clear = () => {
        if (state.readonly || !state.selected.length) {
            return;
        }
        snapshot();
        state.selected = [];
        update();
    };

    /**
     * Toggles the default spelling for black keys.
     */
    const toggleAccidental = () => {
        state.accidental = state.accidental === 'b' ? '#' : 'b';
        state.selected = state.selected.map((item) => {
            if (BLACK_PITCH_CLASSES.indexOf(item.midi % 12) !== -1) {
                item.accidental = state.accidental;
            }
            return item;
        });
        update();
    };

    /**
     * Moves the visible range by whole octaves.
     *
     * @param {Number} direction
     */
    const shiftOctave = (direction) => {
        const octaves = visibleOctaveCount(container);
        state.baseoctave = Math.min(maxBaseOctave(octaves),
                Math.max(0, state.baseoctave + direction));
        renderKeys();
    };

    /**
     * Sets the staff/keyboard mode.
     *
     * @param {String} mode
     */
    const setMode = (mode) => {
        if (!config.showtoggle) {
            return;
        }
        state.mode = mode;
        preferences.inputmode = mode;
        savePreferences(preferences);
        if (mode === 'staff') {
            root.classList.add('musictheory-pitchpicker-hidden');
            if (staffContainer) {
                staffContainer.style.display = '';
                questionrender.refresh(config.inputname, input.value);
            }
        } else {
            root.classList.remove('musictheory-pitchpicker-hidden');
            if (staffContainer) {
                staffContainer.style.display = 'none';
            }
            syncFromInput();
        }
        updateToggle();
    };

    /**
     * Updates the toggle button states.
     */
    const updateToggle = () => {
        if (!toggle) {
            return;
        }
        state.staffbutton.classList.toggle('active', state.mode === 'staff');
        state.keyboardbutton.classList.toggle('active', state.mode === 'keyboard');
        state.staffbutton.setAttribute('aria-pressed', state.mode === 'staff' ? 'true' : 'false');
        state.keyboardbutton.setAttribute('aria-pressed', state.mode === 'keyboard' ? 'true' : 'false');
    };

    /**
     * Returns whether a note is selected.
     *
     * @param {Number} midi
     * @return {Boolean}
     */
    const isSelected = (midi) => state.selected.some((item) => item.midi === midi);

    /**
     * Adds or removes a key.
     *
     * @param {Number} midi
     * @param {Boolean} skipaudio Whether to suppress the single-note preview.
     */
    const toggleKey = (midi, skipaudio = false) => {
        if (state.readonly || midi < MIN_MIDI || midi > MAX_MIDI) {
            return;
        }
        if (state.givenmidi === midi) {
            return;
        }
        const pc = midi % 12;
        const isblack = BLACK_PITCH_CLASSES.indexOf(pc) !== -1;
        if (isblack && config.allowaccidentals === false) {
            return;
        }
        const current = state.selected.findIndex((item) => item.midi === midi);
        if (current !== -1) {
            snapshot();
            state.selected.splice(current, 1);
            update();
            return;
        }
        if (state.selected.length >= state.maxkeys) {
            if (config.mode === 'single' || state.maxkeys === 1) {
                snapshot();
                state.selected = [];
            } else {
                status.textContent = config.strlimit || 'Maximum number of notes reached.';
                return;
            }
        }
        snapshot();
        state.selected.push({midi: midi, accidental: isblack ? state.accidental : ''});
        update();
        if (state.audio && !skipaudio) {
            audio.resume();
            audio.play([{midi: midi, onset: 0, duration: 0.45}], {
                tempo: 90,
                instrument: config.instrument || 'piano',
            });
        }
    };

    /**
     * Plays the currently held touch notes together.
     */
    const playTouchActive = () => {
        const midis = Array.from(new Set(Array.from(state.touchPointers.values())));
        if (!midis.length) {
            return;
        }
        audio.resume();
        audio.play(midis.map((midi) => ({midi: midi, onset: 0, duration: 0.5})), {
            tempo: 90,
            instrument: config.instrument || 'piano',
        });
    };

    /**
     * Handles a touch/pen press on a key.
     *
     * @param {PointerEvent} event
     */
    const onPointerDown = (event) => {
        if (event.pointerType === 'mouse' || state.readonly) {
            return;
        }
        const button = event.target && event.target.closest ? event.target.closest('button[data-midi]') : null;
        if (!button || button.disabled) {
            return;
        }
        event.preventDefault();
        state.suppressClickUntil = Date.now() + 500;
        if (config.mode === 'single' || state.maxkeys === 1) {
            state.touchPointers.clear();
        }
        const midi = parseInt(button.dataset.midi, 10);
        state.touchPointers.set(event.pointerId, midi);
        state.focusedmidi = midi;
        state.autofocus = true;
        const already = state.selected.some((item) => item.midi === midi);
        if (already) {
            state.touchPointers.delete(event.pointerId);
            toggleKey(midi, true);
            playTouchActive();
            return;
        }
        toggleKey(midi, true);
        playTouchActive();
    };

    /**
     * Handles a touch/pen release.
     *
     * @param {PointerEvent} event
     */
    const onPointerUp = (event) => {
        if (!state.touchPointers.has(event.pointerId)) {
            return;
        }
        state.touchPointers.delete(event.pointerId);
        playTouchActive();
    };

    /**
     * Handles keyboard navigation and shortcuts.
     *
     * @param {KeyboardEvent} event
     */
    const onKeyDown = (event) => {
        state.autofocus = true;
        const target = event.target;
        if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' ||
                target.isContentEditable)) {
            return;
        }
        const key = event.key;
        const keys = Array.from(keyboard.querySelectorAll('button[data-midi]'))
                .map((button) => parseInt(button.dataset.midi, 10))
                .sort((a, b) => a - b);
        if (!keys.length) {
            return;
        }
        let index = keys.indexOf(state.focusedmidi);
        if (index < 0) {
            index = 0;
        }
        const lower = String(key).toLowerCase();
        if (QWERTY_OFFSETS[lower] !== undefined) {
            event.preventDefault();
            const midi = (state.baseoctave + 1) * 12 + QWERTY_OFFSETS[lower];
            state.focusedmidi = midi;
            toggleKey(midi);
            renderKeys();
            return;
        }
        if (key === 'z' || key === 'Z') {
            event.preventDefault();
            shiftOctave(-1);
            return;
        }
        if (key === 'x' || key === 'X') {
            event.preventDefault();
            shiftOctave(1);
            return;
        }
        if (key === 'ArrowLeft' || key === 'ArrowDown') {
            event.preventDefault();
            index = Math.max(0, index - 1);
        } else if (key === 'ArrowRight' || key === 'ArrowUp') {
            event.preventDefault();
            index = Math.min(keys.length - 1, index + 1);
        } else if (key === 'Home') {
            event.preventDefault();
            index = 0;
        } else if (key === 'End') {
            event.preventDefault();
            index = keys.length - 1;
        } else if (key === 'Enter' || key === ' ') {
            event.preventDefault();
            toggleKey(state.focusedmidi);
            renderKeys();
            return;
        } else {
            return;
        }
        state.focusedmidi = keys[index];
        renderKeys();
    };

    /**
     * Renders the keyboard keys.
     */
    const renderKeys = () => {
        const octaves = visibleOctaveCount(container);
        state.baseoctave = Math.min(maxBaseOctave(octaves), Math.max(0, state.baseoctave));
        keyboard.dataset.octaves = String(octaves);
        keyboard.innerHTML = '';
        const end = Math.min(8, state.baseoctave + octaves - 1);
        for (let octave = state.baseoctave; octave <= end; octave++) {
            const octaveNode = document.createElement('div');
            octaveNode.className = 'musictheory-pitchpicker-octave';
            WHITE_PITCH_CLASSES.forEach((pc) => {
                const midi = (octave + 1) * 12 + pc;
                octaveNode.appendChild(makeKey(midi, false));
            });
            BLACK_PITCH_CLASSES.forEach((pc) => {
                const midi = (octave + 1) * 12 + pc;
                const key = makeKey(midi, true);
                const whiteIndex = WHITE_PITCH_CLASSES.filter((white) => white < pc).length;
                key.style.left = 'calc(' + (whiteIndex * (100 / 7)) + '% - .55rem)';
                octaveNode.appendChild(key);
            });
            keyboard.appendChild(octaveNode);
        }
        const selected = state.selected.map((item) => noteLabel(item.midi, config,
                item.accidental === 'b' ? 'b' : '#'));
        status.textContent = selected.length ? selected.join(', ') : (config.strnone || 'No note selected.');
        renderSelected();
        if (state.autofocus) {
            const focused = keyboard.querySelector('button[data-midi="' + state.focusedmidi + '"]');
            if (focused) {
                focused.focus();
            }
        }
    };

    /**
     * Creates one key button.
     *
     * @param {Number} midi
     * @param {Boolean} black
     * @return {HTMLButtonElement}
     */
    const makeKey = (midi, black) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'musictheory-pitchpicker-key ' + (black ? 'is-black' : 'is-white');
        button.dataset.midi = String(midi);
        // Selected keys keep the spelling of the token they were chosen from,
        // so a flat token such as Ab3 is announced as As3 instead of Gis3.
        const selecteditem = state.selected.find((item) => item.midi === midi);
        const spellinghint = selecteditem && selecteditem.accidental === 'b' ? 'b' : '';
        button.setAttribute('aria-label', noteLabel(midi, config, spellinghint));
        button.setAttribute('aria-pressed', isSelected(midi) ? 'true' : 'false');
        if (isSelected(midi)) {
            button.classList.add('is-selected');
        }
        if (state.givenmidi === midi) {
            button.classList.add('is-given');
            button.disabled = true;
        }
        if (black && config.allowaccidentals === false) {
            button.disabled = true;
            button.title = config.strnoaccidentals || 'Accidentals are disabled for this question.';
            button.setAttribute('aria-disabled', 'true');
        }
        if (state.readonly) {
            button.disabled = true;
        }
        button.tabIndex = state.focusedmidi === midi ? 0 : -1;
        if (state.showlabels) {
            const label = document.createElement('span');
            label.className = 'musictheory-pitchpicker-key-label';
            label.textContent = noteLabel(midi, config);
            button.appendChild(label);
        }
        button.addEventListener('click', () => {
            if (state.suppressClickUntil && Date.now() < state.suppressClickUntil) {
                return;
            }
            state.focusedmidi = midi;
            state.autofocus = true;
            toggleKey(midi);
            renderKeys();
        });
        button.addEventListener('focus', () => {
            state.focusedmidi = midi;
        });
        return button;
    };

    /**
     * Renders selected-note chips with spelling and remove controls.
     */
    const renderSelected = () => {
        selectedHost.innerHTML = '';
        state.selected.forEach((item) => {
            const chip = document.createElement('span');
            chip.className = 'musictheory-pitchpicker-chip';
            const text = document.createElement('span');
            text.textContent = noteLabel(item.midi, config, item.accidental === 'b' ? 'b' : '#');
            chip.appendChild(text);
            if (BLACK_PITCH_CLASSES.indexOf(item.midi % 12) !== -1 && !state.readonly) {
                const spellingButton = document.createElement('button');
                spellingButton.type = 'button';
                spellingButton.className = 'musictheory-pitchpicker-chip-action';
                spellingButton.textContent = '♯/♭';
                spellingButton.setAttribute('aria-label', config.strspelling || 'Toggle spelling');
                spellingButton.addEventListener('click', () => {
                    item.accidental = item.accidental === 'b' ? '#' : 'b';
                    update();
                });
                chip.appendChild(spellingButton);
            }
            if (!state.readonly) {
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'musictheory-pitchpicker-chip-action';
                remove.textContent = '×';
                remove.setAttribute('aria-label', config.strremove || 'Remove note');
                remove.addEventListener('click', () => {
                    snapshot();
                    state.selected = state.selected.filter((selection) => selection.midi !== item.midi);
                    update();
                });
                chip.appendChild(remove);
            }
            selectedHost.appendChild(chip);
        });
    };

    /**
     * Updates the hidden answer and UI.
     */
    const update = () => {
        input.value = serialise(state.selected, config);
        input.dispatchEvent(new Event('input', {bubbles: true}));
        input.dispatchEvent(new Event('change', {bubbles: true}));
        renderKeys();
    };

    /**
     * Refreshes the selection from the hidden input.
     */
    const syncFromInput = () => {
        state.selected = parseAnswer(input.value);
        state.focusedmidi = state.selected.length ? state.selected[0].midi : state.focusedmidi;
        renderKeys();
    };

    // Initial state.
    if (config.showtoggle) {
        if (state.mode === 'keyboard') {
            root.classList.remove('musictheory-pitchpicker-hidden');
            if (staffContainer) {
                staffContainer.style.display = 'none';
            }
        } else {
            root.classList.add('musictheory-pitchpicker-hidden');
        }
        updateToggle();
    }
    if (state.readonly) {
        root.classList.add('musictheory-pitchpicker-readonly');
    }
    let resizetimer = null;
    window.addEventListener('resize', () => {
        window.clearTimeout(resizetimer);
        resizetimer = window.setTimeout(() => renderKeys(), 150);
    });
    renderKeys();

    // Keep a small public handle for future bridge code.
    container.musictheoryPitchpicker = {
        sync: syncFromInput,
        getValue: () => input.value,
        setMode: setMode,
    };
};

/**
 * Initialises a picker.
 *
 * @param {String|HTMLElement} containerOrId
 */
const init = (containerOrId) => {
    const container = typeof containerOrId === 'string'
            ? document.getElementById(containerOrId)
            : containerOrId;
    if (!container || container.dataset.musictheoryPitchpickerInit === '1') {
        return;
    }
    let config = {};
    try {
        config = JSON.parse(container.getAttribute('data-musictheory-picker') || '{}');
    } catch (e) {
        config = {};
    }
    container.dataset.musictheoryPitchpickerInit = '1';
    createPicker(container, config);
};

return {init};

});
