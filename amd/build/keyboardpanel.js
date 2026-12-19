define(['qtype_musictheory/audio'], function(audio) {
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
 * A reusable piano keyboard panel for the melody, chord-progression and
 * polyphony editors.
 *
 * The panel does not own an answer field. Clicking a key invokes the
 * configured onNote(midi) callback so the editor can append the note using its
 * current duration and accidental settings.
 *
 * @module     qtype_musictheory/keyboardpanel
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



const MIN_MIDI = 21;
const MAX_MIDI = 108;
const STORAGE_KEY = 'qtype_musictheory.pitchpicker';
const SHARP_NAMES = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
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
 * Returns the display label for a MIDI note.
 *
 * @param {Number} midi
 * @param {Object} config
 * @return {String}
 */
const noteLabel = (midi, config) => {
    const labels = config.labels || {};
    if (labels[String(midi)]) {
        return labels[String(midi)];
    }
    const pc = ((midi % 12) + 12) % 12;
    const register = Math.floor(midi / 12) - 1;
    return SHARP_NAMES[pc] + register;
};

/**
 * Returns how many octaves fit comfortably in the panel.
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
 * Creates the keyboard panel element.
 *
 * @param {Object} config
 * @return {HTMLElement}
 */
const createKeyboardPanel = (config) => {
    const preferences = loadPreferences();
    const readonly = !!config.readonly;
    const keyboardSetting = parseInt(config.keyboardinput, 10) || 1;
    const state = {
        baseoctave: 3,
        focusedmidi: null,
        showlabels: preferences.showlabels === true,
        audio: preferences.audio !== false,
        autofocus: false,
        suppressClickUntil: 0,
    };
    const onNote = typeof config.onNote === 'function' ? config.onNote : () => undefined;

    const section = document.createElement('div');
    section.className = 'musictheory-keyboardpanel-section';

    const toggleRow = document.createElement('div');
    toggleRow.className = 'musictheory-keyboardpanel-toggle-row';
    const panelId = (config.id || 'musictheory_keyboardpanel') + '_panel';
    const toggleButton = document.createElement('button');
    toggleButton.type = 'button';
    toggleButton.className = 'btn btn-outline-secondary btn-sm musictheory-keyboardpanel-toggle';
    toggleButton.textContent = config.strkeyboard || 'Piano keyboard';
    toggleButton.setAttribute('aria-controls', panelId);
    toggleButton.setAttribute('aria-expanded', 'false');
    toggleRow.appendChild(toggleButton);
    section.appendChild(toggleRow);

    const panel = document.createElement('div');
    panel.id = panelId;
    panel.className = 'musictheory-pitchpicker musictheory-keyboardpanel';

    const hint = document.createElement('div');
    hint.className = 'musictheory-keyboardpanel-hint';
    hint.textContent = config.strhint || 'Click a key to add a note using the selected duration.';
    panel.appendChild(hint);

    const controls = document.createElement('div');
    controls.className = 'musictheory-pitchpicker-controls';
    const octaveDown = document.createElement('button');
    octaveDown.type = 'button';
    octaveDown.className = 'btn btn-outline-secondary btn-sm';
    octaveDown.textContent = '-';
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
    [octaveDown, octaveUp, labelsButton, audioButton].forEach((button) => controls.appendChild(button));
    panel.appendChild(controls);

    const status = document.createElement('div');
    status.className = 'musictheory-pitchpicker-status musictheory-keyboardpanel-status';
    status.setAttribute('aria-live', 'polite');
    panel.appendChild(status);

    const keyboard = document.createElement('div');
    keyboard.className = 'musictheory-pitchpicker-keyboard';
    keyboard.setAttribute('role', 'group');
    keyboard.setAttribute('aria-label', config.strkeyboardgroup || 'Piano keyboard');
    keyboard.tabIndex = -1;
    keyboard.addEventListener('keydown', (event) => onKeyDown(event));
    keyboard.addEventListener('pointerdown', (event) => onPointerDown(event));
    panel.appendChild(keyboard);
    section.appendChild(panel);

    let expanded = keyboardSetting === 2;
    const setExpanded = (value) => {
        expanded = readonly ? false : !!value;
        panel.hidden = !expanded;
        toggleButton.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    };
    toggleButton.addEventListener('click', () => {
        setExpanded(!expanded);
        if (expanded) {
            window.setTimeout(renderKeys, 0);
        }
    });
    if (readonly) {
        toggleButton.disabled = true;
    }
    setExpanded(expanded);

    /**
     * Returns the current playback instrument.
     *
     * @return {String}
     */
    const currentInstrument = () => {
        if (config.instrumentselectid) {
            const select = document.getElementById(config.instrumentselectid);
            if (select && select.value) {
                return select.value;
            }
        }
        return config.instrument || 'piano';
    };

    /**
     * Plays a short preview of a key.
     *
     * @param {Number} midi
     */
    const playMidi = (midi) => {
        if (!state.audio) {
            return;
        }
        audio.resume();
        audio.play([{midi: midi, onset: 0, duration: 0.45}], {
            tempo: 90,
            instrument: currentInstrument(),
        });
    };

    /**
     * Handles a key selection.
     *
     * @param {Number} midi
     * @param {Boolean} skipaudio
     */
    const handleKey = (midi, skipaudio = false) => {
        if (readonly || midi < MIN_MIDI || midi > MAX_MIDI) {
            return;
        }
        state.focusedmidi = midi;
        state.autofocus = true;
        status.textContent = noteLabel(midi, config);
        if (!skipaudio) {
            playMidi(midi);
        }
        onNote(midi);
        renderKeys();
    };

    /**
     * Moves the visible range by whole octaves.
     *
     * @param {Number} direction
     */
    const shiftOctave = (direction) => {
        if (readonly) {
            return;
        }
        const octaves = visibleOctaveCount(section);
        state.baseoctave = Math.min(maxBaseOctave(octaves),
                Math.max(0, state.baseoctave + direction));
        renderKeys();
    };

    /**
     * Handles touch/pen key presses.
     *
     * @param {PointerEvent} event
     */
    const onPointerDown = (event) => {
        if (event.pointerType === 'mouse' || readonly) {
            return;
        }
        const button = event.target && event.target.closest ? event.target.closest('button[data-midi]') : null;
        if (!button || button.disabled) {
            return;
        }
        event.preventDefault();
        state.suppressClickUntil = Date.now() + 500;
        handleKey(parseInt(button.dataset.midi, 10));
    };

    /**
     * Handles keyboard navigation and QWERTY shortcuts.
     *
     * @param {KeyboardEvent} event
     */
    const onKeyDown = (event) => {
        if (readonly) {
            return;
        }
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
            handleKey(midi);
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
            handleKey(state.focusedmidi || keys[index]);
            return;
        } else {
            return;
        }
        state.focusedmidi = keys[index];
        renderKeys();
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
        button.setAttribute('aria-label', noteLabel(midi, config));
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
            handleKey(midi);
        });
        button.addEventListener('focus', () => {
            state.focusedmidi = midi;
        });
        return button;
    };

    /**
     * Renders the visible keys.
     */
    const renderKeys = () => {
        const octaves = visibleOctaveCount(section);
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
        if (state.autofocus) {
            const focused = keyboard.querySelector('button[data-midi="' + state.focusedmidi + '"]');
            if (focused) {
                focused.focus();
            }
        }
    };

    const selectedmidi = state.focusedmidi || (state.baseoctave + 1) * 12;
    state.focusedmidi = selectedmidi;
    renderKeys();
    window.setTimeout(renderKeys, 0);
    let resizetimer = null;
    window.addEventListener('resize', () => {
        window.clearTimeout(resizetimer);
        resizetimer = window.setTimeout(() => renderKeys(), 150);
    });

    return section;
};

return {createKeyboardPanel};

});
