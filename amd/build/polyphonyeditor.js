define(['qtype_musictheory/keyboardpanel', 'qtype_musictheory/editorchrome', 'qtype_musictheory/editorhistory', 'qtype_musictheory/editorselection', 'qtype_musictheory/noteevent', 'qtype_musictheory/abc', 'qtype_musictheory/notation'], function(keyboardpanel, editorchrome, editorhistory, editorselection, noteevent, abc, notation) {
'use strict';
const {createKeyboardPanel} = keyboardpanel;
const {createChrome} = editorchrome;
const {createHistory, snapshot} = editorhistory;
const {createSelectionControls} = editorselection;
const {parseNoteEvent: parseEvent, formatNoteEvent: formatEvent} = noteevent;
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
 * A graphical polyphonic dictation editor.
 *
 * All voices are drawn on a single staff. A voice selector decides which voice
 * the duration, accidental and note/rest tools apply to. Voice 1 uses upward
 * stems, voice 2 downward stems, and further voices alternate direction; each
 * voice also has its own colour. The voices are serialised into one hidden
 * input per voice (answer0, answer1, ...), matching the polyphony question
 * definition.
 *
 * @module     qtype_musictheory/polyphonyeditor
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */









const {
    BOTTOM_LINE,
    durationBeats,
    targetBeats,
    makeButton,
    makeDurationIcon,
    canvasPoint,
    beamGroups,
    tupletGroups,
    pitchToMidi,
    midiToNote,
    diaIndex,
    fromDiaIndex,
    parsePosition,
    drawClef,
    drawAccidental,
} = notation;

const DURATIONS = [
    {token: 'w', label: '1/1'},
    {token: 'h', label: '1/2'},
    {token: 'h.', label: '1/2.'},
    {token: 'q', label: '1/4'},
    {token: 'q.', label: '1/4.'},
    {token: 'e', label: '1/8'},
    {token: 'e.', label: '1/8.'},
    {token: 's', label: '1/16'},
    {token: 'q*2/3', label: '1/4 triplet'},
    {token: 'e*2/3', label: '1/8 triplet'},
    {token: 's*2/3', label: '1/16 triplet'},
];

const ACCIDENTALS = [
    {token: 'n', label: '\u266E'},
    {token: '#', label: '\u266F'},
    {token: 'b', label: '\u266D'},
    {token: 'x', label: 'x'},
    {token: 'bb', label: '\u266D\u266D'},
];

const VOICE_COLORS = ['#000000', '#0d6efd', '#198754', '#dc3545', '#6f42c1', '#fd7e14'];

const voiceColor = (index) => VOICE_COLORS[index % VOICE_COLORS.length];
const voiceStemUp = (index) => index % 2 === 0;

/**
 * Converts a six-digit hex colour to an rgba() value.
 *
 * @param {String} hex
 * @param {Number} alpha
 * @return {String}
 */
const colorWithAlpha = (hex, alpha) => {
    const match = /^#([0-9a-f]{6})$/i.exec(hex);
    if (!match) {
        return 'rgba(13, 110, 253, ' + alpha + ')';
    }
    const red = parseInt(match[1].substring(0, 2), 16);
    const green = parseInt(match[1].substring(2, 4), 16);
    const blue = parseInt(match[1].substring(4, 6), 16);
    return 'rgba(' + red + ', ' + green + ', ' + blue + ', ' + alpha + ')';
};

/**
 * Parses a comma separated token list into events.
 *
 * @param {String} value
 * @return {Array}
 */
const parseTokens = (value) => (value || '').split(',')
    .map((token) => parseEvent(token.trim()))
    .filter((event) => event !== null);

/**
 * Initialises one editor.
 *
 * @param {Object} params
 */
const initEditor = (params) => {
    const container = document.getElementById(params.containerid);
    const inputnames = Array.isArray(params.inputnames) ? params.inputnames : [];
    const inputs = inputnames.map((id) => document.getElementById(id));
    const output = params.outputid ? document.getElementById(params.outputid) : null;
    if (!container || (inputs.length === 0 && !output)) {
        return;
    }
    if (container.dataset.musictheoryInit && container.querySelector(':scope > .musictheory-student-card')) {
        return;
    }
    container.innerHTML = '';
    container.dataset.musictheoryInit = '1';

    const given = Array.isArray(params.given) ? params.given : [];
    let voices;
    if (inputs.length) {
        voices = inputs.map((input, index) => {
            const events = parseTokens(input ? input.value : '');
            if (events.length === 0 && given[index]) {
                return parseTokens(given[index]);
            }
            return events;
        });
    } else {
        const lines = (output.value || '').split(/\r\n|\r|\n/);
        while (lines.length > 1 && lines[lines.length - 1].trim() === '') {
            lines.pop();
        }
        voices = lines.map((line) => parseTokens(line));
        while (voices.length < 2) {
            voices.push([]);
        }
    }
    let activeVoice = 0;

    const clef = params.clef || 'treble';
    const bottom = parsePosition(BOTTOM_LINE[clef] || 'E4');
    const bottomIndex = diaIndex(bottom.letter, bottom.register);

    const allowedDurations = Array.isArray(params.alloweddurations) && params.alloweddurations.length
            ? params.alloweddurations
            : null;
    const filteredDurations = allowedDurations
            ? DURATIONS.filter((duration) => allowedDurations.indexOf(duration.token) !== -1)
            : DURATIONS;
    const durationChoices = filteredDurations.length ? filteredDurations : DURATIONS;

    let currentDuration = durationChoices[0].token;
    let currentAccidental = 'n';
    let currentRest = false;
    let zoom = 1;
    let renderScale = 1;
    let hover = null;
    let selection = null;
    let lastPitch = null;
    let eventLayout = [];
    let selectionControls = null;
    let updateHistoryUi = () => {};
    let updateVoiceHeader = () => undefined;
    const readonly = !!params.readonly;
    container.setAttribute('data-musictheory-active-editable', readonly ? '0' : '1');
    const history = createHistory();
    const stateSnapshot = () => snapshot({voices: voices, activeVoice: activeVoice});
    const recordHistory = () => history.record(stateSnapshot());

    // Layout constants (canvas pixels).
    const ls = 10;
    const staffBottom = 30 + 4 * ls;
    const marginLeft = 70;
    const marginRight = 30;
    const beatWidth = 44;

    const timesigFieldValue = (fallback) => {
        const field = params.timesigid ? document.getElementById(params.timesigid) : null;
        return field && field.value ? field.value : fallback;
    };
    const measuresFieldValue = (fallback) => {
        const field = params.measuresid ? document.getElementById(params.measuresid) : null;
        return field ? (parseInt(field.value, 10) || 1) : fallback;
    };

    const voiceLabel = (index) => {
        if (Array.isArray(params.voicelabels) && params.voicelabels[index]) {
            return params.voicelabels[index];
        }
        return (params.strvoice || 'Voice') + ' ' + (index + 1);
    };

    // Voice selector.
    const voiceBar = document.createElement('div');
    voiceBar.className = 'musictheory-polyphonyeditor-toolbar musictheory-voice-header';
    const voiceLabelElement = document.createElement('label');
    voiceLabelElement.className = 'me-2';
    voiceLabelElement.textContent = params.strvoice || 'Voice';
    const voiceSelect = document.createElement('select');
    voiceSelect.className = 'form-control form-control-sm';
    voiceSelect.style.width = 'auto';
    voiceSelect.id = params.containerid + '_voice';
    voiceLabelElement.setAttribute('for', voiceSelect.id);
    const rebuildVoiceSelect = () => {
        while (voiceSelect.firstChild) {
            voiceSelect.removeChild(voiceSelect.firstChild);
        }
        voices.forEach((unused, index) => {
            const option = document.createElement('option');
            option.value = String(index);
            option.textContent = voiceLabel(index);
            voiceSelect.appendChild(option);
        });
        if (activeVoice >= voices.length) {
            activeVoice = Math.max(0, voices.length - 1);
        }
        voiceSelect.value = String(activeVoice);
    };
    rebuildVoiceSelect();
    const voiceSwatch = document.createElement('span');
    voiceSwatch.className = 'musictheory-polyphonyeditor-swatch';
    voiceSwatch.setAttribute('aria-hidden', 'true');
    voiceSwatch.style.display = 'inline-block';
    voiceSwatch.style.width = '0.9em';
    voiceSwatch.style.height = '0.9em';
    voiceSwatch.style.borderRadius = '50%';
    voiceSwatch.style.backgroundColor = voiceColor(0);
    const activeBadge = document.createElement('span');
    activeBadge.className = 'musictheory-voice-active';
    const activeVoiceChip = document.createElement('span');
    activeVoiceChip.className = 'musictheory-voice-current';
    activeVoiceChip.setAttribute('role', 'status');
    activeVoiceChip.setAttribute('aria-live', 'polite');
    activeVoiceChip.setAttribute('aria-atomic', 'true');
    activeVoiceChip.appendChild(voiceSwatch);
    activeVoiceChip.appendChild(activeBadge);
    voiceBar.appendChild(voiceLabelElement);
    voiceBar.appendChild(voiceSelect);
    voiceBar.appendChild(activeVoiceChip);

    updateVoiceHeader = () => {
        const color = voiceColor(activeVoice);
        const label = voiceLabel(activeVoice);
        voiceSwatch.style.backgroundColor = color;
        activeVoiceChip.hidden = readonly;
        if (readonly) {
            activeBadge.textContent = label;
            voiceBar.style.removeProperty('--musictheory-voice-current');
            voiceBar.style.removeProperty('--musictheory-voice-current-bg');
            container.style.removeProperty('--musictheory-voice-current');
            container.style.removeProperty('--musictheory-voice-current-bg');
            return;
        }
        const template = params.strvoiceediting || 'Editing {$a}';
        activeBadge.textContent = template.replace('{$a}', label);
        voiceBar.style.setProperty('--musictheory-voice-current', color);
        voiceBar.style.setProperty('--musictheory-voice-current-bg', colorWithAlpha(color, 0.08));
        container.style.setProperty('--musictheory-voice-current', color);
        container.style.setProperty('--musictheory-voice-current-bg', colorWithAlpha(color, 0.08));
    };

    if (params.managevoices) {
        const voiceActions = document.createElement('div');
        voiceActions.className = 'musictheory-voice-actions';
        voiceActions.appendChild(makeButton(params.straddvoice || 'Add voice', 'btn btn-outline-secondary btn-sm', () => {
            if (readonly) {
                return;
            }
            recordHistory();
            voices.push([]);
            activeVoice = voices.length - 1;
            selection = null;
            rebuildVoiceSelect();
            render();
        }));
        voiceActions.appendChild(makeButton(params.strremovevoice || 'Remove voice',
                'btn btn-outline-secondary btn-sm', () => {
                    if (readonly || voices.length <= 2) {
                        return;
                    }
                    recordHistory();
                    voices.splice(activeVoice, 1);
                    if (activeVoice >= voices.length) {
                        activeVoice = voices.length - 1;
                    }
                    selection = null;
                    rebuildVoiceSelect();
                    render();
                }));
        voiceBar.appendChild(voiceActions);
    }

    const durationText = (duration) => (params.durationlabels && params.durationlabels[duration.token])
            ? params.durationlabels[duration.token] : duration.label;
    const accidentalText = (accidental) => (params.accidentallabels && params.accidentallabels[accidental.token])
            ? params.accidentallabels[accidental.token] : accidental.token;
    const setDurationContent = (button, duration) => {
        while (button.firstChild) {
            button.removeChild(button.firstChild);
        }
        button.appendChild(makeDurationIcon(duration.token, currentRest));
        const label = document.createElement('span');
        label.className = 'musictheory-icon-label';
        label.textContent = durationText(duration);
        button.appendChild(label);
    };
    const setAccidentalContent = (button, accidental) => {
        while (button.firstChild) {
            button.removeChild(button.firstChild);
        }
        const glyph = document.createElement('span');
        glyph.className = 'musictheory-accidental-glyph';
        glyph.textContent = accidental.label;
        button.appendChild(glyph);
        const label = document.createElement('span');
        label.className = 'musictheory-icon-label';
        label.textContent = accidentalText(accidental);
        button.appendChild(label);
    };

    // Toolbars.
    const durationBar = document.createElement('div');
    durationBar.className = 'musictheory-polyphonyeditor-toolbar musictheory-toolbar-group';
    const durationTitle = document.createElement('div');
    durationTitle.className = 'musictheory-toolbar-title';
    durationTitle.textContent = params.strduration || 'Note duration';
    const durationButtonsWrap = document.createElement('div');
    durationButtonsWrap.className = 'musictheory-toolbar-buttons';
    durationBar.appendChild(durationTitle);
    durationBar.appendChild(durationButtonsWrap);
    const durationButtons = {};
    durationChoices.forEach((duration) => {
        const button = makeButton('', 'btn btn-outline-secondary btn-sm musictheory-duration-btn musictheory-icon-btn',
                () => {
                    if (readonly) {
                        return;
                    }
                    currentDuration = duration.token;
                    if (selection !== null && voices[activeVoice][selection]) {
                        recordHistory();
                        voices[activeVoice][selection].duration = duration.token;
                        updateToolbar();
                        render();
                        syncSelection(false);
                    } else {
                        updateToolbar();
                        draw();
                    }
                });
        setDurationContent(button, duration);
        button.title = durationText(duration);
        button.setAttribute('aria-label', durationText(duration));
        durationButtons[duration.token] = button;
        durationButtonsWrap.appendChild(button);
    });

    const accidentalBar = document.createElement('div');
    accidentalBar.className = 'musictheory-polyphonyeditor-toolbar musictheory-toolbar-group musictheory-toolbar-inline';
    const accidentalTitle = document.createElement('div');
    accidentalTitle.className = 'musictheory-toolbar-title';
    accidentalTitle.textContent = params.straccidentals || 'Accidentals';
    const accidentalButtonsWrap = document.createElement('div');
    accidentalButtonsWrap.className = 'musictheory-toolbar-buttons';
    accidentalBar.appendChild(accidentalTitle);
    accidentalBar.appendChild(accidentalButtonsWrap);
    const accidentalButtons = {};
    ACCIDENTALS.forEach((accidental) => {
        const button = makeButton('', 'btn btn-outline-secondary btn-sm musictheory-icon-btn', () => {
            if (readonly) {
                return;
            }
            currentAccidental = accidental.token;
            if (selection !== null && voices[activeVoice][selection] && !voices[activeVoice][selection].rest) {
                recordHistory();
                voices[activeVoice][selection].accidental = accidental.token;
                updateToolbar();
                render();
                syncSelection(false);
            } else {
                updateToolbar();
                draw();
            }
        });
        setAccidentalContent(button, accidental);
        button.title = accidentalText(accidental);
        button.setAttribute('aria-label', accidentalText(accidental));
        accidentalButtons[accidental.token] = button;
        accidentalButtonsWrap.appendChild(button);
    });

    const inputBar = document.createElement('div');
    inputBar.className = 'musictheory-polyphonyeditor-toolbar musictheory-input-row';
    const inputLabel = document.createElement('label');
    inputLabel.className = 'me-2';
    inputLabel.textContent = params.strinput || 'Input';
    const modeSelect = document.createElement('select');
    modeSelect.className = 'form-control form-control-sm';
    modeSelect.style.width = 'auto';
    modeSelect.id = params.containerid + '_inputmode';
    inputLabel.setAttribute('for', modeSelect.id);
    const noteOption = document.createElement('option');
    noteOption.value = 'note';
    noteOption.textContent = params.strnote || 'Note';
    const restOption = document.createElement('option');
    restOption.value = 'rest';
    restOption.textContent = params.strrest || 'Rest';
    modeSelect.appendChild(noteOption);
    modeSelect.appendChild(restOption);
    modeSelect.addEventListener('change', () => {
        if (readonly) {
            return;
        }
        currentRest = modeSelect.value === 'rest';
        if (selection !== null && voices[activeVoice][selection] &&
                voices[activeVoice][selection].rest !== currentRest) {
            setSelectedRest(currentRest);
            updateToolbar();
        } else {
            updateToolbar();
            draw();
        }
    });
    inputBar.appendChild(inputLabel);
    inputBar.appendChild(modeSelect);

    const actionBar = document.createElement('div');
    actionBar.className = 'musictheory-polyphonyeditor-toolbar musictheory-editing-actions';
    actionBar.appendChild(makeButton(params.strremove || 'Remove last', 'btn btn-outline-secondary btn-sm', () => {
        recordHistory();
        const selectedEvent = selection !== null ? voices[activeVoice][selection] : null;
        voices[activeVoice].pop();
        if (selectedEvent) {
            selection = voices[activeVoice].indexOf(selectedEvent);
            if (selection === -1) {
                selection = null;
            }
        }
        render();
    }));
    actionBar.appendChild(makeButton(params.strclearvoice || 'Clear voice', 'btn btn-outline-danger btn-sm', () => {
        recordHistory();
        voices[activeVoice] = [];
        selection = null;
        render();
    }));

    const canvas = document.createElement('canvas');
    canvas.className = 'musictheory-polyphonyeditor-canvas';
    canvas.style.cursor = 'pointer';
    canvas.style.touchAction = 'manipulation';
    canvas.setAttribute('role', readonly ? 'img' : 'application');
    canvas.setAttribute('aria-label', params.strcanvas || 'Polyphonic notation editor');

    const total = document.createElement('div');
    total.className = 'musictheory-polyphonyeditor-total musictheory-beat-counter';
    total.setAttribute('aria-live', 'polite');

    const updateToolbar = () => {
        durationChoices.forEach((duration) => {
            const button = durationButtons[duration.token];
            const active = duration.token === currentDuration;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            setDurationContent(button, duration);
        });
        ACCIDENTALS.forEach((accidental) => {
            const active = accidental.token === currentAccidental;
            accidentalButtons[accidental.token].classList.toggle('active', active);
            accidentalButtons[accidental.token].setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        modeSelect.value = currentRest ? 'rest' : 'note';
        voiceSelect.value = String(activeVoice);
        voiceSwatch.style.backgroundColor = voiceColor(activeVoice);
    };

    const currentVoiceEvents = () => voices[activeVoice] || [];

    const selectionLabel = (event, index) => {
        const type = event.rest ? (params.strrest || 'Rest') : (params.strnote || 'Note');
        return (params.strselected || 'Selected') + ': ' + type + ' ' + (index + 1) + ' / ' +
                currentVoiceEvents().length;
    };

    const syncSelection = (redraw) => {
        if (selection !== null && (selection < 0 || selection >= currentVoiceEvents().length)) {
            selection = null;
        }
        if (selectionControls) {
            if (selection === null) {
                selectionControls.update({visible: false});
            } else {
                selectionControls.update({
                    visible: true,
                    label: selectionLabel(currentVoiceEvents()[selection], selection),
                    canMoveLeft: selection > 0,
                    canMoveRight: selection < currentVoiceEvents().length - 1,
                    canInsert: true,
                    canToggleRest: true,
                });
            }
        }
        if (redraw) {
            draw();
        }
    };

    const setSelectedRest = (rest) => {
        if (selection === null || !currentVoiceEvents()[selection]) {
            return false;
        }
        const event = currentVoiceEvents()[selection];
        if (event.rest === rest) {
            return false;
        }
        recordHistory();
        if (rest) {
            lastPitch = {letter: event.letter, accidental: event.accidental, register: event.register};
            event.rest = true;
        } else {
            const pitch = lastPitch || Object.assign(fromDiaIndex(bottomIndex + 4), {accidental: 'n'});
            event.rest = false;
            event.letter = pitch.letter;
            event.accidental = pitch.accidental;
            event.register = pitch.register;
        }
        render();
        syncSelection(false);
        return true;
    };

    const deleteSelection = () => {
        if (selection === null) {
            return;
        }
        recordHistory();
        currentVoiceEvents().splice(selection, 1);
        selection = null;
        render();
    };

    const moveSelection = (delta) => {
        if (selection === null) {
            return;
        }
        const events = currentVoiceEvents();
        const target = selection + delta;
        if (target < 0 || target >= events.length) {
            return;
        }
        recordHistory();
        const moved = events[selection];
        events[selection] = events[target];
        events[target] = moved;
        selection = target;
        render();
    };

    const insertSelection = (delta) => {
        if (selection === null) {
            return;
        }
        recordHistory();
        const events = currentVoiceEvents();
        const copy = snapshot(events[selection]);
        const target = delta < 0 ? selection : selection + 1;
        events.splice(target, 0, copy);
        selection = target;
        render();
    };

    const toggleRestSelection = () => {
        if (selection === null) {
            return;
        }
        currentRest = !currentVoiceEvents()[selection].rest;
        setSelectedRest(currentRest);
        updateToolbar();
    };

    const selectRelative = (delta) => {
        const events = currentVoiceEvents();
        if (!events.length) {
            selection = null;
            syncSelection(true);
            return;
        }
        if (selection === null) {
            selection = delta < 0 ? events.length - 1 : 0;
        } else {
            selection = Math.max(0, Math.min(events.length - 1, selection + delta));
        }
        syncSelection(true);
    };

    const transposeSelection = (delta) => {
        if (selection === null || !currentVoiceEvents()[selection] || currentVoiceEvents()[selection].rest) {
            return;
        }
        const event = currentVoiceEvents()[selection];
        const pitch = fromDiaIndex(diaIndex(event.letter, event.register) + delta);
        if (pitch.register < 0 || pitch.register > 8) {
            return;
        }
        recordHistory();
        event.letter = pitch.letter;
        event.register = pitch.register;
        lastPitch = {letter: event.letter, accidental: event.accidental, register: event.register};
        render();
        syncSelection(false);
    };

    const yForEvent = (event) => staffBottom - (diaIndex(event.letter, event.register) - bottomIndex) * (ls / 2);
    const pitchForY = (y) => fromDiaIndex(bottomIndex + Math.round((staffBottom - y) / (ls / 2)));

    const drawLedgerLines = (ctx, x, y, color) => {
        ctx.strokeStyle = color;
        if (y < 30) {
            for (let ly = 30 - ls; ly >= y - 2; ly -= ls) {
                ctx.beginPath();
                ctx.moveTo(x - 8, ly);
                ctx.lineTo(x + 8, ly);
                ctx.stroke();
            }
        } else if (y > staffBottom) {
            for (let ly = staffBottom + ls; ly <= y + 2; ly += ls) {
                ctx.beginPath();
                ctx.moveTo(x - 8, ly);
                ctx.lineTo(x + 8, ly);
                ctx.stroke();
            }
        }
    };

    const drawNote = (ctx, x, y, event, stemUp, stemEndY, beamed, color) => {
        if (event.accidental && event.accidental !== 'n') {
            drawAccidental(ctx, event.accidental, x - 8, y, 24, color);
        }
        drawLedgerLines(ctx, x, y, color);
        const base = event.duration[0];
        const open = base === 'w' || base === 'h';
        ctx.beginPath();
        ctx.ellipse(x, y, 6, 4.5, -0.35, 0, 2 * Math.PI);
        if (open) {
            ctx.fillStyle = '#fff';
            ctx.fill();
            ctx.strokeStyle = color;
            ctx.stroke();
        } else {
            ctx.fillStyle = color;
            ctx.fill();
        }
        if (event.duration.indexOf('.') !== -1) {
            ctx.fillStyle = color;
            ctx.beginPath();
            ctx.arc(x + 13, y, 1.8, 0, 2 * Math.PI);
            ctx.fill();
        }
        if (base === 'w') {
            return;
        }
        const sx = stemUp ? x + 5.5 : x - 5.5;
        ctx.strokeStyle = color;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(sx, y);
        ctx.lineTo(sx, stemEndY);
        ctx.stroke();
        if (!beamed && (base === 'e' || base === 's')) {
            const flags = base === 's' ? 2 : 1;
            for (let f = 0; f < flags; f++) {
                const offset = f * 7;
                ctx.beginPath();
                ctx.moveTo(sx, stemUp ? stemEndY + offset : stemEndY - offset);
                ctx.quadraticCurveTo(sx + 10, stemEndY + (stemUp ? 5 : -5) + offset,
                        sx, stemEndY + (stemUp ? 14 : -14) + offset);
                ctx.stroke();
            }
        }
    };

    const drawRest = (ctx, x, event, color) => {
        ctx.fillStyle = color;
        ctx.strokeStyle = color;
        const base = event.duration[0];
        if (base === 'w') {
            ctx.fillRect(x - 6, staffBottom - 4 * ls + 4, 12, 4);
        } else if (base === 'h') {
            ctx.fillRect(x - 6, staffBottom - 3 * ls, 12, 4);
        } else if (base === 'q') {
            ctx.beginPath();
            ctx.moveTo(x - 3, staffBottom - 3.5 * ls);
            ctx.lineTo(x + 3, staffBottom - 2.5 * ls);
            ctx.lineTo(x - 3, staffBottom - 1.5 * ls);
            ctx.lineTo(x + 3, staffBottom - 0.5 * ls);
            ctx.stroke();
        } else {
            ctx.beginPath();
            ctx.ellipse(x, staffBottom - 1.5 * ls, 2.5, 2, 0.6, 0, 2 * Math.PI);
            ctx.fill();
            ctx.beginPath();
            ctx.moveTo(x + 2, staffBottom - 1.5 * ls);
            ctx.lineTo(x - 3, staffBottom - 3.5 * ls);
            ctx.stroke();
        }
    };

    const layoutVoice = (events) => {
        const positions = [];
        let cursor = 0;
        events.forEach((event, index) => {
            const beats = durationBeats(event.duration);
            const startX = marginLeft + cursor * beatWidth;
            const x = startX + Math.min(16, beats * beatWidth / 2 + 4);
            const endX = startX + beats * beatWidth;
            cursor += beats;
            positions.push({
                index: index,
                startX: startX,
                endX: endX,
                x: x,
                y: event.rest ? null : yForEvent(event),
            });
        });
        return {positions: positions, cursor: cursor};
    };

    const drawVoice = (ctx, voiceIndex) => {
        const events = voices[voiceIndex];
        const color = voiceColor(voiceIndex);
        const stemUp = voiceStemUp(voiceIndex);
        const layout = layoutVoice(events);
        const positions = layout.positions;
        positions.forEach((position) => {
            position.beamed = false;
            position.stemUp = stemUp;
            position.stemEndY = 0;
        });

        // Determine beamed groups and their common beam line.
        const groups = beamGroups(events, timesigFieldValue(params.timesig));
        groups.forEach((group) => {
            let beamY = stemUp ? Infinity : -Infinity;
            group.forEach((i) => {
                const tip = stemUp ? positions[i].y - 32 : positions[i].y + 32;
                beamY = stemUp ? Math.min(beamY, tip) : Math.max(beamY, tip);
                positions[i].beamed = true;
                positions[i].stemUp = stemUp;
                positions[i].stemEndY = beamY;
            });
        });

        positions.forEach((position, index) => {
            const event = events[index];
            if (event.rest) {
                drawRest(ctx, position.x, event, color);
                return;
            }
            if (!position.beamed && event.duration[0] !== 'w') {
                position.stemUp = stemUp;
                position.stemEndY = stemUp ? position.y - 32 : position.y + 32;
            }
            drawNote(ctx, position.x, position.y, event, position.stemUp, position.stemEndY, position.beamed, color);
        });

        // Draw beams.
        groups.forEach((group) => {
            if (group.length < 2) {
                return;
            }
            const beamY = positions[group[0]].stemEndY;
            const sx = (i) => (stemUp ? positions[i].x + 5.5 : positions[i].x - 5.5);
            ctx.strokeStyle = color;
            ctx.lineWidth = 2.6;
            ctx.beginPath();
            ctx.moveTo(sx(group[0]), beamY);
            ctx.lineTo(sx(group[group.length - 1]), beamY);
            ctx.stroke();
            if (group.some((i) => events[i].duration[0] === 's')) {
                const secondY = stemUp ? beamY + 5 : beamY - 5;
                let runStart = null;
                for (let k = 0; k <= group.length; k++) {
                    const isSixteenth = k < group.length && events[group[k]].duration[0] === 's';
                    if (isSixteenth && runStart === null) {
                        runStart = k;
                    } else if (!isSixteenth && runStart !== null) {
                        ctx.beginPath();
                        ctx.moveTo(sx(group[runStart]), secondY);
                        ctx.lineTo(sx(group[k - 1]), secondY);
                        ctx.stroke();
                        runStart = null;
                    }
                }
            }
        });

        // Draw tuplet brackets.
        const tuplets = tupletGroups(events);
        ctx.lineWidth = 1;
        ctx.font = '12px serif';
        ctx.textAlign = 'center';
        ctx.fillStyle = color;
        ctx.strokeStyle = color;
        tuplets.forEach((group) => {
            let topY = Infinity;
            let bottomY = -Infinity;
            group.indices.forEach((i) => {
                if (positions[i].y !== null) {
                    topY = Math.min(topY, positions[i].y - (positions[i].beamed ? 34 : 0));
                    bottomY = Math.max(bottomY, positions[i].y + (positions[i].beamed ? 34 : 0));
                }
            });
            if (topY === Infinity) {
                return;
            }
            const first = positions[group.indices[0]];
            const last = positions[group.indices[group.indices.length - 1]];
            const bracketY = stemUp ? topY - 14 : bottomY + 14;
            const tick = stemUp ? 4 : -4;
            const labelY = stemUp ? bracketY - 2 : bracketY + 12;
            const x1 = Math.min(first.x, last.x);
            const x2 = Math.max(first.x, last.x);
            ctx.beginPath();
            ctx.moveTo(x1, bracketY + tick);
            ctx.lineTo(x1, bracketY);
            ctx.lineTo(x2, bracketY);
            ctx.lineTo(x2, bracketY + tick);
            ctx.stroke();
            ctx.fillText(String(group.label), (x1 + x2) / 2, labelY);
        });

        return layout;
    };

    const drawVoiceBand = (ctx, index, color, fill, dashed) => {
        const layoutItem = eventLayout[index];
        if (!layoutItem) {
            return;
        }
        const x = layoutItem.startX + 2;
        const width = Math.max(20, layoutItem.endX - layoutItem.startX - 4);
        const top = 18;
        const bottom = staffBottom + 28;
        ctx.save();
        if (fill) {
            ctx.fillStyle = fill;
            ctx.fillRect(x, top, width, bottom - top);
        }
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        if (dashed) {
            ctx.setLineDash([5, 3]);
        }
        ctx.strokeRect(x, top, width, bottom - top);
        ctx.restore();
    };

    const draw = () => {
        const timesig = timesigFieldValue(params.timesig);
        const measures = measuresFieldValue(params.measures);
        const beatsPerMeasure = notation.beatsPerMeasure(timesig);

        let span = beatsPerMeasure * measures;
        voices.forEach((events) => {
            let totalBeats = 0;
            events.forEach((event) => {
                totalBeats += durationBeats(event.duration);
            });
            span = Math.max(span, totalBeats);
        });

        const width = marginLeft + marginRight + span * beatWidth;
        const height = staffBottom + 40;
        renderScale = zoom * (window.devicePixelRatio || 1);
        const pixelWidth = Math.round(width * renderScale);
        const pixelHeight = Math.round(height * renderScale);
        if (canvas.width !== pixelWidth) {
            canvas.width = pixelWidth;
        }
        if (canvas.height !== pixelHeight) {
            canvas.height = pixelHeight;
        }
        const cssWidth = Math.round(width * zoom) + 'px';
        const cssHeight = Math.round(height * zoom) + 'px';
        if (canvas.style.width !== cssWidth) {
            canvas.style.width = cssWidth;
        }
        if (canvas.style.height !== cssHeight) {
            canvas.style.height = cssHeight;
        }
        const ctx = canvas.getContext('2d');
        ctx.setTransform(renderScale, 0, 0, renderScale, 0, 0);
        ctx.clearRect(0, 0, width, height);
        ctx.strokeStyle = '#000';
        ctx.lineWidth = 1;
        ctx.font = '20px serif';
        ctx.fillStyle = '#000';

        for (let i = 0; i < 5; i++) {
            const y = 30 + i * ls;
            ctx.beginPath();
            ctx.moveTo(marginLeft - 20, y);
            ctx.lineTo(width - marginRight + 10, y);
            ctx.stroke();
        }
        drawClef(ctx, clef, marginLeft - 22, (30 + staffBottom) / 2, 58);

        // Bar lines at each measure boundary, with a final double bar.
        const numMeasures = Math.max(measures, Math.ceil(span / beatsPerMeasure));
        for (let k = 1; k <= numMeasures; k++) {
            const barX = marginLeft + k * beatsPerMeasure * beatWidth;
            if (barX > width - marginRight + 6) {
                break;
            }
            ctx.beginPath();
            ctx.moveTo(barX, 30);
            ctx.lineTo(barX, staffBottom);
            ctx.stroke();
            if (k === numMeasures) {
                ctx.beginPath();
                ctx.moveTo(barX + 4, 30);
                ctx.lineTo(barX + 4, staffBottom);
                ctx.stroke();
            }
        }

        // Draw non-active voices first so the active voice stays on top.
        const activeLayout = {positions: [], cursor: 0};
        voices.forEach((unused, index) => {
            if (index === activeVoice) {
                return;
            }
            ctx.save();
            if (!readonly) {
                ctx.globalAlpha = 0.45;
            }
            drawVoice(ctx, index);
            ctx.restore();
        });
        Object.assign(activeLayout, drawVoice(ctx, activeVoice));
        eventLayout = activeLayout.positions || [];

        // Show where the next event will be appended in the active voice.
        if (!readonly) {
            const insertX = marginLeft + activeLayout.cursor * beatWidth;
            ctx.save();
            ctx.strokeStyle = voiceColor(activeVoice);
            ctx.globalAlpha = 0.55;
            ctx.lineWidth = 1.5;
            ctx.setLineDash([4, 4]);
            ctx.beginPath();
            ctx.moveTo(insertX, 22);
            ctx.lineTo(insertX, staffBottom + 20);
            ctx.stroke();
            ctx.restore();
        }

        // Selection and hover highlights for the active voice.
        if (selection !== null) {
            drawVoiceBand(ctx, selection, voiceColor(activeVoice), 'rgba(13, 110, 253, .10)', false);
        }
        if (hover && hover.index !== undefined && hover.index !== null) {
            drawVoiceBand(ctx, hover.index, 'rgba(13, 110, 253, .55)', null, true);
        }

        // Hover preview: ghost the note a click would add at the end of the
        // active voice.
        if (hover && hover.pitch && !currentRest) {
            const beats = durationBeats(currentDuration);
            const insertX = marginLeft + activeLayout.cursor * beatWidth +
                    Math.min(16, beats * beatWidth / 2 + 4);
            const ghostY = yForEvent({letter: hover.pitch.letter, register: hover.pitch.register});
            const color = voiceColor(activeVoice);
            drawLedgerLines(ctx, insertX, ghostY, color);
            ctx.globalAlpha = 0.35;
            ctx.fillStyle = color;
            ctx.strokeStyle = color;
            ctx.beginPath();
            ctx.ellipse(insertX, ghostY, 6, 4.5, -0.35, 0, 2 * Math.PI);
            ctx.fill();
            ctx.stroke();
            ctx.globalAlpha = 1;
        }
    };

    const render = () => {
        inputs.forEach((input, index) => {
            if (input) {
                input.value = voices[index].map(formatEvent).join(',');
            }
        });
        if (output) {
            output.value = voices.map((events) => events.map(formatEvent).join(',')).join('\n');
        }

        updateVoiceHeader();
        let beats = 0;
        voices[activeVoice].forEach((event) => {
            beats += durationBeats(event.duration);
        });
        const timesig = timesigFieldValue(params.timesig);
        const measures = measuresFieldValue(params.measures);
        const target = targetBeats(timesig, measures);
        const complete = Math.abs(beats - target) < 0.0001;
        total.textContent = voiceLabel(activeVoice) + ': ' + beats + ' / ' + target + ' ' + (params.strbeats || 'beats');
        total.className = 'musictheory-polyphonyeditor-total musictheory-beat-counter ' +
                (complete ? 'text-success' : 'text-muted');

        updateToolbar();
        draw();
        syncSelection(false);
        updateHistoryUi();
    };

    if (output) {
        output.addEventListener('change', () => {
            if (readonly) {
                return;
            }
            const lines = (output.value || '').split(/\r\n|\r|\n/);
            while (lines.length > 1 && lines[lines.length - 1].trim() === '') {
                lines.pop();
            }
            voices = lines.map((line) => parseTokens(line));
            while (voices.length < 2) {
                voices.push([]);
            }
            if (activeVoice >= voices.length) {
                activeVoice = 0;
            }
            rebuildVoiceSelect();
            render();
        });
    }

    const voiceAbc = (index) => abc.melodyEventsToAbc(voices[index].map((event) => ({
        rest: event.rest,
        letter: event.letter,
        accidental: event.accidental,
        register: event.register,
        duration: event.duration,
    })));

    voiceSelect.addEventListener('change', () => {
        activeVoice = parseInt(voiceSelect.value, 10) || 0;
        if (chrome.getMode() === 'abc') {
            chrome.abcInput.value = voiceAbc(activeVoice);
        }
        hover = null;
        selection = null;
        render();
    });

    const appendRest = () => {
        voices[activeVoice].push({rest: true, duration: currentDuration});
        render();
    };

    const eventAt = (x, y) => {
        for (let i = 0; i < eventLayout.length; i++) {
            const layout = eventLayout[i];
            if (x < layout.startX || x > layout.endX) {
                continue;
            }
            const event = voices[activeVoice][layout.index];
            let vertical;
            if (event.rest) {
                const band = notation.restHitBand(event.duration, staffBottom, ls);
                vertical = y >= band.top && y <= band.bottom;
            } else {
                vertical = Math.abs(y - layout.y) < ls * 0.9;
            }
            if (vertical) {
                return layout.index;
            }
        }
        return null;
    };

    const withinSelectedSpan = (x) => {
        const layout = selection !== null ? eventLayout[selection] : null;
        return !!layout && x >= layout.startX - 3 && x <= layout.endX + 3;
    };

    canvas.addEventListener('click', (event) => {
        if (readonly) {
            return;
        }
        const point = canvasPoint(canvas, event, renderScale);
        const x = point.x;
        const y = point.y;

        // Click an existing note or rest to select it.
        const hit = eventAt(x, y);
        if (hit !== null) {
            selection = hit;
            syncSelection(true);
            return;
        }

        // Clicking inside the selected event's span edits it in place.
        if (selection !== null && withinSelectedSpan(x)) {
            if (currentRest) {
                setSelectedRest(true);
                updateToolbar();
                return;
            }
            const pitch = pitchForY(y);
            if (pitch.register < 0 || pitch.register > 8) {
                return;
            }
            recordHistory();
            const selected = currentVoiceEvents()[selection];
            selected.rest = false;
            selected.letter = pitch.letter;
            selected.accidental = currentAccidental;
            selected.register = pitch.register;
            lastPitch = {letter: pitch.letter, accidental: currentAccidental, register: pitch.register};
            render();
            return;
        }

        if (selection !== null) {
            selection = null;
            syncSelection(false);
        }
        if (currentRest) {
            recordHistory();
            appendRest();
            return;
        }
        const pitch = pitchForY(y);
        if (pitch.register < 0 || pitch.register > 8) {
            return;
        }
        recordHistory();
        voices[activeVoice].push({
            rest: false,
            letter: pitch.letter,
            accidental: currentAccidental,
            register: pitch.register,
            duration: currentDuration,
        });
        lastPitch = {letter: pitch.letter, accidental: currentAccidental, register: pitch.register};
        render();
    });

    // Hover preview: highlight the event a click would select, or show the
    // snapped pitch that a click would append.
    const updateHover = (event) => {
        if (readonly) {
            return;
        }
        const point = canvasPoint(canvas, event, renderScale);
        const hit = eventAt(point.x, point.y);
        let next = null;
        if (hit !== null) {
            next = {index: hit};
        } else if (!currentRest) {
            const pitch = pitchForY(point.y);
            if (pitch.register >= 0 && pitch.register <= 8) {
                next = {pitch: pitch};
            }
        }
        const sameIndex = (hover && hover.index) === (next && next.index);
        const samePitch = (hover && hover.pitch && next && next.pitch)
                ? (hover.pitch.letter === next.pitch.letter && hover.pitch.register === next.pitch.register)
                : (!(hover && hover.pitch) && !(next && next.pitch));
        if ((next === null && hover === null) || (sameIndex && samePitch)) {
            return;
        }
        hover = next;
        draw();
    };
    canvas.addEventListener('pointermove', updateHover);
    canvas.addEventListener('pointerleave', () => {
        if (hover) {
            hover = null;
            draw();
        }
    });

    const addKeyboardNote = (midi) => {
        if (readonly) {
            return;
        }
        const pitch = midiToNote(midi, currentAccidental === 'b' ? 'b' : '#');
        if (pitch.register < 0 || pitch.register > 8) {
            return;
        }
        if (currentRest) {
            currentRest = false;
            modeSelect.value = 'note';
            updateToolbar();
        }
        if (selection !== null) {
            selection = null;
            syncSelection(false);
        }
        recordHistory();
        voices[activeVoice].push({
            rest: false,
            letter: pitch.letter,
            accidental: pitch.accidental,
            register: pitch.register,
            duration: currentDuration,
        });
        lastPitch = {letter: pitch.letter, accidental: pitch.accidental, register: pitch.register};
        render();
    };

    // Graphical toolbars (grouped so the chrome can show/hide them).
    const graphicalControls = document.createElement('div');
    graphicalControls.appendChild(voiceBar);
    graphicalControls.appendChild(inputBar);
    graphicalControls.appendChild(durationBar);
    graphicalControls.appendChild(accidentalBar);

    /**
     * Builds audio events for all voices.
     *
     * @return {Array}
     */
    const buildAudioEvents = () => {
        const audioEvents = [];
        voices.forEach((events) => {
            let onset = 0;
            events.forEach((event) => {
                const beats = durationBeats(event.duration);
                if (!event.rest) {
                    audioEvents.push({
                        midi: pitchToMidi(event.letter, event.accidental, event.register),
                        onset: onset,
                        duration: Math.max(0.1, beats * 0.95),
                    });
                }
                onset += beats;
            });
        });
        return audioEvents;
    };

    const undo = () => {
        const previous = history.undo(stateSnapshot());
        if (!previous) {
            updateHistoryUi();
            return;
        }
        voices = previous.voices;
        activeVoice = previous.activeVoice;
        if (activeVoice >= voices.length) {
            activeVoice = 0;
        }
        selection = null;
        rebuildVoiceSelect();
        render();
    };

    const redo = () => {
        const next = history.redo(stateSnapshot());
        if (!next) {
            updateHistoryUi();
            return;
        }
        voices = next.voices;
        activeVoice = next.activeVoice;
        if (activeVoice >= voices.length) {
            activeVoice = 0;
        }
        selection = null;
        rebuildVoiceSelect();
        render();
    };

    const chrome = createChrome(params, {
        compact: !!params.compact,
        readonly: readonly,
        onUndo: undo,
        onRedo: redo,
        getEvents: buildAudioEvents,
        getZoom: () => zoom,
        onZoom: (value) => {
            zoom = value;
            render();
        },
        onGraphical: () => {
            history.reset();
            selection = null;
            if (chrome.abcInput.value.trim() !== '') {
                voices[activeVoice] = parseTokens(abc.toMelody(chrome.abcInput.value));
            }
            render();
        },
        onAbc: () => {
            history.reset();
            selection = null;
            syncSelection(false);
            updateHistoryUi();
            chrome.abcInput.value = voiceAbc(activeVoice);
        },
        onAbcInput: (text) => {
            history.reset();
            selection = null;
            voices[activeVoice] = parseTokens(abc.toMelody(text));
            render();
        },
    });

    updateHistoryUi = () => chrome.updateHistory(history.canUndo(), history.canRedo());
    selectionControls = createSelectionControls(chrome.selectionBar, params, {
        onDelete: deleteSelection,
        onMove: moveSelection,
        onInsert: insertSelection,
        onDone: () => {
            selection = null;
            syncSelection(true);
        },
        onToggleRest: toggleRestSelection,
    });

    canvas.style.cursor = readonly ? 'default' : 'pointer';
    if (!readonly) {
        canvas.tabIndex = 0;
        canvas.addEventListener('keydown', (event) => {
            if (event.ctrlKey || event.metaKey) {
                const key = event.key.toLowerCase();
                if (key === 'z') {
                    event.preventDefault();
                    if (event.shiftKey) {
                        redo();
                    } else {
                        undo();
                    }
                } else if (key === 'y') {
                    event.preventDefault();
                    redo();
                }
                return;
            }
            switch (event.key) {
                case 'Escape':
                    event.preventDefault();
                    selection = null;
                    syncSelection(true);
                    break;
                case 'Delete':
                case 'Backspace':
                    if (selection !== null) {
                        event.preventDefault();
                        deleteSelection();
                    }
                    break;
                case 'ArrowLeft':
                    event.preventDefault();
                    selectRelative(-1);
                    break;
                case 'ArrowRight':
                    event.preventDefault();
                    selectRelative(1);
                    break;
                case 'ArrowUp':
                    event.preventDefault();
                    transposeSelection(1);
                    break;
                case 'ArrowDown':
                    event.preventDefault();
                    transposeSelection(-1);
                    break;
                default:
                    break;
            }
        });
    }

    const canvasWrap = document.createElement('div');
    canvasWrap.className = 'musictheory-canvas-wrap';
    canvasWrap.style.overflowX = 'auto';
    canvasWrap.style.maxWidth = '100%';
    canvasWrap.appendChild(canvas);

    container.appendChild(chrome.root);
    chrome.composition.appendChild(graphicalControls);
    if (!readonly && parseInt(params.keyboardinput, 10) > 0) {
        chrome.composition.appendChild(createKeyboardPanel({
            id: params.containerid + '_keyboard',
            keyboardinput: parseInt(params.keyboardinput, 10),
            labels: params.keyboardlabels || {},
            instrument: params.instrument,
            instrumentselectid: params.instrumentselectid || '',
            strkeyboard: params.strkeyboard || 'Piano keyboard',
            strhint: params.strkeyboardhint || 'Click a key to add a note using the selected duration.',
            strlabels: params.strlabels || 'Labels',
            strsound: params.strsound || 'Sound',
            stroctaveup: params.stroctaveup || 'Higher octave',
            stroctavedown: params.stroctavedown || 'Lower octave',
            strkeyboardgroup: params.strkeyboardgroup || 'Piano keyboard',
            onNote: addKeyboardNote,
        }));
    }
    chrome.editing.appendChild(actionBar);
    chrome.scoreBody.appendChild(canvasWrap);
    chrome.scoreMeta.appendChild(total);

    updateToolbar();
    chrome.setMode('graphical');
    render();
    notation.whenMusicFontReady().then(render).catch(() => undefined);
};

/**
 * Resolves editor parameters from an object or a container id.
 *
 * @param {Object|String} arg
 * @return {Object|null}
 */
const resolveParams = (arg) => {
    if (arg && typeof arg === 'object') {
        return arg;
    }
    if (typeof arg === 'string') {
        const container = document.getElementById(arg);
        if (container && container.getAttribute('data-musictheory-params')) {
            try {
                return JSON.parse(container.getAttribute('data-musictheory-params'));
            } catch (e) {
                return null;
            }
        }
    }
    return null;
};

/**
 * Initialises one or more polyphony editors.
 *
 * @param {Array|Object|String} arg
 */
const init = (arg) => {
    if (Array.isArray(arg)) {
        arg.forEach((item) => init(item));
        return;
    }
    const params = resolveParams(arg);
    if (params) {
        initEditor(params);
    }
};

/**
 * Re-initialises editors added to the page after load, for example after an
 * AJAX question re-render or a multiple-try submission.
 */
const observeEditors = () => {
    if (typeof MutationObserver === 'undefined' || !document.body) {
        return;
    }
    const selector = '.musictheory-polyphonyeditor[data-musictheory-params]';
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.matches && node.matches(selector)) {
                    init(node.id);
                }
                if (node.querySelectorAll) {
                    node.querySelectorAll(selector).forEach((element) => init(element.id));
                }
            });
        });
    });
    observer.observe(document.body, {childList: true, subtree: true});
    window.addEventListener('pageshow', () => {
        document.querySelectorAll(selector).forEach((element) => init(element.id));
    });
};
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', observeEditors);
} else {
    observeEditors();
}

return {init};

});
