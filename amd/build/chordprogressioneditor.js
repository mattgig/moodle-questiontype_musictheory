define(['qtype_musictheory/keyboardpanel', 'qtype_musictheory/editorchrome', 'qtype_musictheory/editorhistory', 'qtype_musictheory/editorselection', 'qtype_musictheory/abc', 'qtype_musictheory/notation'], function(keyboardpanel, editorchrome, editorhistory, editorselection, abc, notation) {
'use strict';
const {createKeyboardPanel} = keyboardpanel;
const {createChrome} = editorchrome;
const {createHistory, snapshot} = editorhistory;
const {createSelectionControls} = editorselection;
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
 * A graphical, self-contained chord progression dictation editor.
 *
 * The student reconstructs a heard progression by building block chords on a
 * musical staff. The toolbar selects the note duration and accidental. Clicking
 * a pitch adds it to the chord currently being built (the "open" column);
 * clicking an existing note head removes it. "New chord" commits the open chord
 * and starts a new one, so single-line (one-note) material is just a special
 * case. Eighth and sixteenth notes are beamed following common-practice
 * grouping, and tuplets are drawn with a bracket and number.
 *
 * The progression is serialised into a hidden input as comma separated chord
 * tokens, e.g. 'C4+E4+G4:q,F4+A4+C5:h,R:q'.
 *
 * No external notation library is required.
 *
 * @module     qtype_musictheory/chordprogressioneditor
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

/**
 * Formats a note as letter+accidental+register.
 *
 * @param {Object} note
 * @return {String}
 */
const formatNote = (note) => note.letter + note.accidental + note.register;

/**
 * Parses a chord progression event token (e.g. 'C4+E4+G4:q' or 'R:q').
 *
 * @param {String} token
 * @return {Object|null}
 */
const parseEvent = (token) => {
    const parts = token.split(':');
    if (parts.length !== 2) {
        return null;
    }
    const duration = parts[1];
    if (durationBeats(duration) === 0) {
        return null;
    }
    if (parts[0] === 'R') {
        return {rest: true, notes: [], duration: duration};
    }
    const notes = [];
    const rawNotes = parts[0].split('+');
    for (let i = 0; i < rawNotes.length; i++) {
        const match = rawNotes[i].match(/^([A-G])(n|#|b|x|bb)?(\d)$/);
        if (!match) {
            return null;
        }
        notes.push({
            letter: match[1],
            accidental: match[2] && match[2] !== '' ? match[2] : 'n',
            register: parseInt(match[3], 10),
        });
    }
    if (notes.length === 0) {
        return null;
    }
    return {rest: false, notes: notes, duration: duration};
};

/**
 * Formats an event as a token.
 *
 * @param {Object} event
 * @return {String}
 */
const formatEvent = (event) => {
    if (event.rest) {
        return 'R:' + event.duration;
    }
    return event.notes.map(formatNote).join('+') + ':' + event.duration;
};

/**
 * Parses a bare pitch name (e.g. 'C4', 'F#4') into a note object.
 *
 * @param {String} name
 * @return {Object|null}
 */
const parsePitch = (name) => {
    const match = (name || '').trim().match(/^([A-G])(n|#|b|x|bb)?(\d)$/);
    if (!match) {
        return null;
    }
    return {
        letter: match[1],
        accidental: match[2] && match[2] !== '' ? match[2] : 'n',
        register: parseInt(match[3], 10),
    };
};

/**
 * Initialises one editor.
 *
 * @param {Object} params
 */
const initEditor = (params) => {
    const input = document.getElementById(params.inputname);
    const container = document.getElementById(params.containerid);
    if (!input || !container) {
        return;
    }
    if (container.dataset.musictheoryInit && container.querySelector(':scope > .musictheory-student-card')) {
        return;
    }
    container.innerHTML = '';
    container.dataset.musictheoryInit = '1';

    const clef = params.clef || 'treble';
    const bottom = parsePosition(BOTTOM_LINE[clef] || 'E4');
    const bottomIndex = diaIndex(bottom.letter, bottom.register);
    const referenceNote = parsePitch(params.referencenote);

    const initialValue = (input.value || '').trim();
    const givenEvents = (params.given || '').split(',')
        .map((token) => parseEvent(token.trim()))
        .filter((event) => event !== null);
    let events = initialValue.split(',')
        .map((token) => parseEvent(token.trim()))
        .filter((event) => event !== null);
    if (events.length === 0 && givenEvents.length > 0) {
        events = givenEvents.slice();
    }
    let draft = null;
    if (initialValue === '' && referenceNote) {
        // Start the first chord with the reference note so it is part of the
        // student's answer; the student adds the remaining chord tones.
        draft = {
            rest: false,
            notes: [referenceNote],
            duration: params.referenceduration || 'q',
        };
    }

    let currentDuration = draft ? draft.duration : 'q';
    let currentAccidental = 'n';
    let currentRest = false;
    let currentTool = 'add';
    let zoom = 1;
    let renderScale = 1;
    let hover = null;
    let selection = null;
    let columnLayout = [];
    let selectionControls = null;
    let updateHistoryUi = () => {};
    const readonly = !!params.readonly;
    const history = createHistory();
    const stateSnapshot = () => snapshot({events: events, draft: draft});
    const recordHistory = () => history.record(stateSnapshot());

    // Layout constants (canvas pixels).
    const ls = 10;
    const staffBottom = 30 + 4 * ls;
    const midY = staffBottom - 2 * ls;
    const marginLeft = 70;
    const marginRight = 30;
    const beatWidth = 44;

    const durationText = (duration) => (params.durationlabels && params.durationlabels[duration.token])
            ? params.durationlabels[duration.token] : duration.label;
    const accidentalText = (accidental) => (params.accidentallabels && params.accidentallabels[accidental.token])
            ? params.accidentallabels[accidental.token] : accidental.token;
    const setDurationContent = (button, duration) => {
        while (button.firstChild) {
            button.removeChild(button.firstChild);
        }
        button.appendChild(makeDurationIcon(duration.token));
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
    durationBar.className = 'musictheory-chordprogressioneditor-toolbar musictheory-toolbar-group';
    const durationTitle = document.createElement('div');
    durationTitle.className = 'musictheory-toolbar-title';
    durationTitle.textContent = params.strduration || 'Note duration';
    const durationButtonsWrap = document.createElement('div');
    durationButtonsWrap.className = 'musictheory-toolbar-buttons';
    durationBar.appendChild(durationTitle);
    durationBar.appendChild(durationButtonsWrap);
    const durationButtons = {};
    DURATIONS.forEach((duration) => {
        const button = makeButton('', 'btn btn-outline-secondary btn-sm musictheory-duration-btn musictheory-icon-btn',
                () => {
                    if (readonly) {
                        return;
                    }
                    currentDuration = duration.token;
                    if (selection !== null && events[selection]) {
                        recordHistory();
                        events[selection].duration = duration.token;
                    } else if (draft) {
                        recordHistory();
                        draft.duration = duration.token;
                    }
                    updateToolbar();
                    render();
                });
        setDurationContent(button, duration);
        button.title = durationText(duration);
        button.setAttribute('aria-label', durationText(duration));
        durationButtons[duration.token] = button;
        durationButtonsWrap.appendChild(button);
    });

    const accidentalBar = document.createElement('div');
    accidentalBar.className = 'musictheory-chordprogressioneditor-toolbar musictheory-toolbar-group musictheory-toolbar-inline';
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
            currentAccidental = accidental.token;
            updateToolbar();
        });
        setAccidentalContent(button, accidental);
        button.title = accidentalText(accidental);
        button.setAttribute('aria-label', accidentalText(accidental));
        accidentalButtons[accidental.token] = button;
        accidentalButtonsWrap.appendChild(button);
    });

    const inputBar = document.createElement('div');
    inputBar.className = 'musictheory-chordprogressioneditor-toolbar musictheory-input-row';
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
        updateToolbar();
        render();
    });
    inputBar.appendChild(inputLabel);
    inputBar.appendChild(modeSelect);

    // Tool selector: adding never deletes; erasing is deliberate. This keeps
    // closely spaced chord tones easy to enter, especially on touch screens.
    const toolBar = document.createElement('div');
    toolBar.className = 'musictheory-chordprogressioneditor-toolbar musictheory-input-row';
    const toolLabel = document.createElement('label');
    toolLabel.className = 'me-2';
    toolLabel.textContent = params.strtool || 'Tool';
    const toolSelect = document.createElement('select');
    toolSelect.className = 'form-control form-control-sm';
    toolSelect.style.width = 'auto';
    toolSelect.id = params.containerid + '_tool';
    toolLabel.setAttribute('for', toolSelect.id);
    const addOption = document.createElement('option');
    addOption.value = 'add';
    addOption.textContent = params.stradd || 'Add note';
    const eraseOption = document.createElement('option');
    eraseOption.value = 'erase';
    eraseOption.textContent = params.strerase || 'Erase note';
    toolSelect.appendChild(addOption);
    toolSelect.appendChild(eraseOption);
    toolSelect.addEventListener('change', () => {
        if (readonly) {
            return;
        }
        currentTool = toolSelect.value;
        canvas.style.cursor = currentTool === 'erase' ? 'cell' : 'pointer';
    });
    toolBar.appendChild(toolLabel);
    toolBar.appendChild(toolSelect);

    const newChordBar = document.createElement('div');
    newChordBar.className = 'musictheory-chordprogressioneditor-toolbar musictheory-composition-actions';
    newChordBar.appendChild(makeButton(params.strnewchord || 'New chord',
            'btn btn-primary btn-sm', commitChord));

    const actionBar = document.createElement('div');
    actionBar.className = 'musictheory-chordprogressioneditor-toolbar musictheory-editing-actions';
    actionBar.appendChild(makeButton(params.strremove || 'Remove last', 'btn btn-outline-secondary btn-sm', () => {
        recordHistory();
        const selectedEvent = selection !== null ? events[selection] : null;
        if (draft && draft.notes.length) {
            draft.notes.pop();
            if (draft.notes.length === 0) {
                draft = null;
            }
        } else {
            events.pop();
        }
        if (selectedEvent) {
            selection = events.indexOf(selectedEvent);
            if (selection === -1) {
                selection = null;
            }
        }
        render();
    }));
    actionBar.appendChild(makeButton(params.strclear || 'Clear', 'btn btn-outline-danger btn-sm', () => {
        recordHistory();
        events = [];
        draft = null;
        selection = null;
        render();
    }));

    const canvas = document.createElement('canvas');
    canvas.className = 'musictheory-chordprogressioneditor-canvas';
    canvas.style.cursor = 'pointer';
    canvas.style.touchAction = 'manipulation';
    canvas.setAttribute('role', readonly ? 'img' : 'application');
    canvas.setAttribute('aria-label', params.strcanvas || 'Chord progression notation editor');

    const total = document.createElement('div');
    total.className = 'musictheory-chordprogressioneditor-total musictheory-beat-counter';
    total.setAttribute('aria-live', 'polite');

    const hint = document.createElement('div');
    hint.className = 'musictheory-chordprogressioneditor-hint text-muted';
    hint.setAttribute('aria-live', 'polite');

    const updateToolbar = () => {
        DURATIONS.forEach((duration) => {
            const button = durationButtons[duration.token];
            const active = duration.token === currentDuration;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            while (button.firstChild) {
                button.removeChild(button.firstChild);
            }
            button.appendChild(makeDurationIcon(duration.token, currentRest));
        });
        ACCIDENTALS.forEach((accidental) => {
            const active = accidental.token === currentAccidental;
            accidentalButtons[accidental.token].classList.toggle('active', active);
            accidentalButtons[accidental.token].setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        modeSelect.value = currentRest ? 'rest' : 'note';
    };

    const yForNote = (note) => staffBottom - (diaIndex(note.letter, note.register) - bottomIndex) * (ls / 2);
    const pitchForY = (y) => fromDiaIndex(bottomIndex + Math.round((staffBottom - y) / (ls / 2)));

    const selectionLabel = (index) => {
        const event = events[index];
        const type = event && event.rest ? (params.strrest || 'Rest') : (params.strchordselected || 'Chord');
        return (params.strselected || 'Selected') + ': ' + type + ' ' + (index + 1) + ' / ' + events.length;
    };

    const syncSelection = (redraw) => {
        if (selection !== null && (selection < 0 || selection >= events.length)) {
            selection = null;
        }
        if (selectionControls) {
            if (selection === null) {
                selectionControls.update({visible: false});
            } else {
                selectionControls.update({
                    visible: true,
                    label: selectionLabel(selection),
                    canMoveLeft: selection > 0,
                    canMoveRight: selection < events.length - 1,
                    canInsert: true,
                    canToggleRest: false,
                });
            }
        }
        if (redraw) {
            draw();
        }
    };

    const selectColumn = (index) => {
        if (draft && draft.notes.length) {
            recordHistory();
            events.push(draft);
            draft = null;
        }
        selection = index;
        syncSelection(true);
    };

    const toggleNoteInSelection = (note) => {
        if (selection === null || !events[selection]) {
            return;
        }
        recordHistory();
        const chord = events[selection];
        if (chord.rest) {
            chord.rest = false;
            chord.notes = [];
        }
        const index = chord.notes.findIndex((item) => formatNote(item) === formatNote(note));
        if (index !== -1) {
            chord.notes.splice(index, 1);
            if (!chord.notes.length) {
                events.splice(selection, 1);
                selection = null;
            }
        } else {
            chord.notes.push(note);
        }
        render();
    };

    const deleteSelection = () => {
        if (selection === null) {
            return;
        }
        recordHistory();
        events.splice(selection, 1);
        selection = null;
        render();
    };

    const moveSelection = (delta) => {
        if (selection === null) {
            return;
        }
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
        const copy = snapshot(events[selection]);
        const target = delta < 0 ? selection : selection + 1;
        events.splice(target, 0, copy);
        selection = target;
        render();
    };

    const selectRelative = (delta) => {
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

    const columnAt = (x) => {
        for (let i = 0; i < columnLayout.length; i++) {
            const column = columnLayout[i];
            if (column.isDraft) {
                continue;
            }
            if (x >= column.startX && x <= column.endX) {
                return column.index;
            }
        }
        return null;
    };

    /**
     * Commits the open chord (or a rest when in rest mode) to the progression.
     */
    function commitChord() {
        if (readonly) {
            return;
        }
        const hasDraft = !!(draft && draft.notes.length);
        if (hasDraft || currentRest) {
            recordHistory();
        }
        if (hasDraft) {
            events.push(draft);
            draft = null;
        }
        if (currentRest) {
            events.push({rest: true, notes: [], duration: currentDuration});
        }
        selection = null;
        render();
    }

    /**
     * Returns the events to display, including the open draft chord.
     *
     * @return {Array}
     */
    const displayedColumns = () => {
        const columns = events.map((event) => ({event: event, isDraft: false}));
        if (draft && draft.notes.length) {
            columns.push({event: draft, isDraft: true});
        }
        return columns;
    };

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

    const drawHead = (ctx, x, y, note, color, duration, preview) => {
        if (note.accidental && note.accidental !== 'n') {
            drawAccidental(ctx, note.accidental, x - 8, y, 24, color);
        }
        drawLedgerLines(ctx, x, y, color);
        const base = duration ? duration[0] : 'q';
        const open = !preview && (base === 'w' || base === 'h');
        ctx.beginPath();
        ctx.ellipse(x, y, 6, 4.5, -0.35, 0, 2 * Math.PI);
        if (open) {
            ctx.fillStyle = '#fff';
            ctx.fill();
            ctx.strokeStyle = color;
            ctx.lineWidth = 1;
            ctx.stroke();
        } else {
            ctx.fillStyle = color;
            ctx.fill();
        }
        if (duration && duration.indexOf('.') !== -1) {
            ctx.fillStyle = color;
            ctx.beginPath();
            ctx.arc(x + 13, y, 1.8, 0, 2 * Math.PI);
            ctx.fill();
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
        if (event.duration.indexOf('.') !== -1) {
            ctx.beginPath();
            ctx.arc(x + 9, staffBottom - 1.5 * ls, 1.8, 0, 2 * Math.PI);
            ctx.fill();
        }
    };

    const timesigFieldValue = (fallback) => {
        const field = params.timesigid ? document.getElementById(params.timesigid) : null;
        return field && field.value ? field.value : fallback;
    };
    const measuresFieldValue = (fallback) => {
        const field = params.measuresid ? document.getElementById(params.measuresid) : null;
        return field ? (parseInt(field.value, 10) || 1) : fallback;
    };

    // Hit test entries rebuilt on every draw.
    let hitNotes = [];

    const drawColumnBand = (ctx, index, color, fill, dashed) => {
        const column = columnLayout[index];
        if (!column || column.isDraft) {
            return;
        }
        const x = column.startX + 2;
        const width = Math.max(20, column.endX - column.startX - 4);
        const top = 20;
        const bottom = staffBottom + 30;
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
        const columns = displayedColumns();

        let totalBeats = 0;
        columns.forEach((column) => {
            totalBeats += durationBeats(column.event.duration);
        });
        const target = beatsPerMeasure * measures;
        const span = Math.max(totalBeats, target);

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

        // Position every column.
        hitNotes = [];
        const positions = [];
        let cursor = 0;
        columns.forEach((column, columnIndex) => {
            const durationBeatsInColumn = durationBeats(column.event.duration);
            const startX = marginLeft + cursor * beatWidth;
            const x = startX + Math.min(16, durationBeatsInColumn * beatWidth / 2 + 4);
            const endX = startX + durationBeatsInColumn * beatWidth;
            cursor += durationBeatsInColumn;

            const notePositions = [];
            if (!column.event.rest) {
                column.event.notes.forEach((note, noteIndex) => {
                    notePositions.push({note: note, noteIndex: noteIndex, x: x, y: yForNote(note)});
                });
            }
            const position = {
                index: columnIndex,
                startX: startX,
                endX: endX,
                x: x,
                notePositions: notePositions,
                rest: column.event.rest,
                isDraft: column.isDraft,
                beamed: false,
            };
            if (!column.event.rest && notePositions.length) {
                const ys = notePositions.map((np) => np.y);
                position.topY = Math.min.apply(null, ys);
                position.botY = Math.max.apply(null, ys);
                const meanY = ys.reduce((a, b) => a + b, 0) / ys.length;
                position.stemUp = meanY >= midY;
                position.stemX = position.stemUp ? x + 6 : x - 6;

                // Offset notes that lie a second apart so their heads do not
                // overlap. The first offset goes towards the stem, the next
                // away from it, following common notation practice.
                const pitched = notePositions
                        .map((np, index) => ({index, pitch: diaIndex(np.note.letter, np.note.register)}))
                        .sort((a, b) => a.pitch - b.pitch);
                let offsetIndex = 0;
                for (let k = 1; k < pitched.length; k++) {
                    if (pitched[k].pitch - pitched[k - 1].pitch === 1) {
                        const np = notePositions[pitched[k].index];
                        const towards = position.stemUp ? 3 : -3;
                        np.x = x + (offsetIndex % 2 === 0 ? towards : -towards);
                        offsetIndex++;
                    }
                }

                notePositions.forEach((np) => {
                    hitNotes.push({column: column, columnIndex: columnIndex, noteIndex: np.noteIndex, x: np.x,
                        y: np.y});
                });
            }
            positions.push(position);
        });
        columnLayout = positions;

        // Beam grouping across columns (per duration token).
        const beamableEvents = columns.map((column) => ({
            duration: column.event.duration,
            rest: column.event.rest,
        }));
        const groups = beamGroups(beamableEvents, timesig);

        // Determine a common stem direction and beam line for each group.
        groups.forEach((group) => {
            if (group.length < 2) {
                return;
            }
            const meanY = group.reduce((sum, i) =>
                sum + (positions[i].topY + positions[i].botY) / 2, 0) / group.length;
            const stemUp = meanY >= midY;
            let beamY = stemUp ? Infinity : -Infinity;
            group.forEach((i) => {
                const position = positions[i];
                position.stemUp = stemUp;
                position.stemX = stemUp ? position.x + 6 : position.x - 6;
                const tip = stemUp ? position.topY - 32 : position.botY + 32;
                beamY = stemUp ? Math.min(beamY, tip) : Math.max(beamY, tip);
            });
            group.forEach((i) => {
                positions[i].beamed = true;
                positions[i].tipY = beamY;
            });
        });

        const colorFor = (column) => (column.isDraft ? '#0d6efd' : '#000');

        // Draw each column's content: rests, note heads and stems.
        positions.forEach((position, index) => {
            const column = columns[index];
            const color = colorFor(column);
            if (column.event.rest) {
                drawRest(ctx, position.x, column.event, color);
                return;
            }
            position.notePositions.forEach((np) =>
                drawHead(ctx, np.x, np.y, np.note, color, column.event.duration));

            const base = column.event.duration[0];
            if (base === 'w') {
                return;
            }
            const stemUp = position.stemUp;
            const baseY = stemUp ? position.botY : position.topY;
            const tipY = position.beamed
                    ? position.tipY
                    : (stemUp ? position.topY - 32 : position.botY + 32);
            ctx.strokeStyle = color;
            ctx.lineWidth = 1.4;
            ctx.beginPath();
            ctx.moveTo(position.stemX, baseY);
            ctx.lineTo(position.stemX, tipY);
            ctx.stroke();

            // Flags for un-beamed eighth and sixteenth notes.
            if (!position.beamed && (base === 'e' || base === 's')) {
                const flags = base === 's' ? 2 : 1;
                for (let f = 0; f < flags; f++) {
                    const offset = f * 7;
                    ctx.beginPath();
                    ctx.moveTo(position.stemX, stemUp ? tipY + offset : tipY - offset);
                    ctx.quadraticCurveTo(position.stemX + 10, tipY + (stemUp ? 5 : -5) + offset,
                            position.stemX, tipY + (stemUp ? 14 : -14) + offset);
                    ctx.stroke();
                }
            }
        });

        // Draw beams.
        groups.forEach((group) => {
            if (group.length < 2) {
                return;
            }
            const stemUp = positions[group[0]].stemUp;
            const beamY = positions[group[0]].tipY;
            const sx = (i) => positions[i].stemX;
            const hasSixteenth = group.some((i) => columns[i].event.duration[0] === 's');
            ctx.strokeStyle = group.every((i) => columns[i].isDraft) ? '#0d6efd' : '#000';
            ctx.lineWidth = 2.6;
            ctx.beginPath();
            ctx.moveTo(sx(group[0]), beamY);
            ctx.lineTo(sx(group[group.length - 1]), beamY);
            ctx.stroke();
            if (hasSixteenth) {
                const secondY = stemUp ? beamY + 5 : beamY - 5;
                let runStart = null;
                for (let k = 0; k <= group.length; k++) {
                    const isSixteenth = k < group.length && columns[group[k]].event.duration[0] === 's';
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

        // Tuplet brackets.
        const tuplets = tupletGroups(columns.map((column) => ({duration: column.event.duration})));
        ctx.lineWidth = 1;
        ctx.font = '12px serif';
        ctx.textAlign = 'center';
        tuplets.forEach((group) => {
            let topY = Infinity;
            group.indices.forEach((i) => {
                const noteYs = positions[i].notePositions.map((np) => np.y);
                if (noteYs.length) {
                    topY = Math.min(topY, Math.min.apply(null, noteYs));
                }
            });
            if (topY === Infinity) {
                return;
            }
            const groupColor = group.indices.every((i) => columns[i].isDraft) ? '#0d6efd' : '#000';
            ctx.fillStyle = groupColor;
            ctx.strokeStyle = groupColor;
            const first = positions[group.indices[0]];
            const last = positions[group.indices[group.indices.length - 1]];
            const bracketY = topY - 46;
            const x1 = Math.min(first.x, last.x);
            const x2 = Math.max(first.x, last.x);
            ctx.beginPath();
            ctx.moveTo(x1, bracketY + 4);
            ctx.lineTo(x1, bracketY);
            ctx.lineTo(x2, bracketY);
            ctx.lineTo(x2, bracketY + 4);
            ctx.stroke();
            ctx.fillText(String(group.label), (x1 + x2) / 2, bracketY - 2);
        });

        // Selection and hover highlights for committed chords.
        if (selection !== null) {
            drawColumnBand(ctx, selection, '#0d6efd', 'rgba(13, 110, 253, .10)', false);
        }
        const hoverColumn = hover && hover.columnIndex !== undefined && hover.columnIndex !== null
                ? hover.columnIndex : null;
        if (hoverColumn !== null) {
            drawColumnBand(ctx, hoverColumn, 'rgba(13, 110, 253, .55)', null, true);
        }

        // Hover preview: highlight the note a click would erase, or show a
        // translucent head at the pitch a click would add.
        if (hover && hover.hit) {
            ctx.strokeStyle = '#dc3545';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.ellipse(hover.hit.x, hover.hit.y, 9, 7, -0.35, 0, 2 * Math.PI);
            ctx.stroke();
        } else if (hoverColumn !== null && selection === hoverColumn && hover.pitch && !currentRest) {
            const column = columnLayout[hoverColumn];
            const ghostY = yForNote({letter: hover.pitch.letter, register: hover.pitch.register});
            drawHead(ctx, column.x, ghostY, {accidental: currentAccidental}, 'rgba(13, 110, 253, 0.35)',
                    currentDuration, true);
        } else if (hoverColumn === null && hover && hover.pitch && !currentRest && currentTool !== 'erase') {
            const isDraftColumn = columns.length && columns[columns.length - 1].isDraft;
            const ghostX = isDraftColumn
                    ? positions[positions.length - 1].x
                    : marginLeft + cursor * beatWidth +
                        Math.min(16, durationBeats(currentDuration) * beatWidth / 2 + 4);
            const ghostY = yForNote({letter: hover.pitch.letter, register: hover.pitch.register});
            drawHead(ctx, ghostX, ghostY, {accidental: currentAccidental}, 'rgba(13, 110, 253, 0.35)',
                    currentDuration, true);
        }
    };

    const serializedEvents = () => {
        const columns = events.slice();
        if (draft && draft.notes.length) {
            columns.push(draft);
        }
        return columns;
    };

    const render = () => {
        input.value = serializedEvents().map(formatEvent).join(',');

        let beats = 0;
        serializedEvents().forEach((event) => {
            beats += durationBeats(event.duration);
        });
        const timesigField = params.timesigid ? document.getElementById(params.timesigid) : null;
        const measuresField = params.measuresid ? document.getElementById(params.measuresid) : null;
        const timesig = timesigField && timesigField.value ? timesigField.value : params.timesig;
        const measures = measuresField ? (parseInt(measuresField.value, 10) || 1) : params.measures;
        const target = targetBeats(timesig, measures);
        const complete = Math.abs(beats - target) < 0.0001;
        total.textContent = timesig + ': ' + beats + ' / ' + target + ' ' + (params.strbeats || 'beats');
        total.className = 'musictheory-chordprogressioneditor-total musictheory-beat-counter ' +
                (complete ? 'text-success' : 'text-muted');

        if (currentTool === 'erase') {
            hint.textContent = params.strhinterase || 'Erase mode: click a note to remove it.';
        } else if (currentRest) {
            hint.textContent = params.strhintrest || 'Rest mode: click the staff to add a rest.';
        } else if (selection !== null) {
            hint.textContent = params.strhintselect ||
                    'Selected chord: click notes to toggle them, or use the buttons below.';
        } else if (draft && draft.notes.length) {
            hint.textContent = (params.strhintopen || 'Open chord:') + ' ' +
                    draft.notes.map(formatNote).join(' ') + ' ' +
                    (params.strhintcommit || '\u2014 click "New chord" to commit it.');
        } else {
            hint.textContent = params.strhintadd || 'Click the staff to add notes to the open chord.';
        }

        draw();
        syncSelection(false);
        updateHistoryUi();
    };

    const toggleNoteInDraft = (note) => {
        if (!draft) {
            draft = {rest: false, notes: [], duration: currentDuration};
        }
        const existing = draft.notes.findIndex((n) => formatNote(n) === formatNote(note));
        if (existing !== -1) {
            draft.notes.splice(existing, 1);
            if (draft.notes.length === 0) {
                draft = null;
            }
        } else {
            draft.notes.push(note);
        }
    };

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
        toggleNoteInDraft({
            letter: pitch.letter,
            accidental: pitch.accidental,
            register: pitch.register,
        });
        render();
    };

    /**
     * Removes the note described by a hit-test entry.
     *
     * @param {Object} hit
     */
    const removeHitNote = (hit) => {
        if (hit.column.event === draft) {
            draft.notes.splice(hit.noteIndex, 1);
            if (draft.notes.length === 0) {
                draft = null;
            }
            return;
        }
        const index = events.indexOf(hit.column.event);
        if (index !== -1) {
            events[index].notes.splice(hit.noteIndex, 1);
            if (events[index].notes.length === 0) {
                events.splice(index, 1);
            }
        }
    };

    /**
     * Returns the note nearest to the given point within a touch-friendly
     * radius, or null.
     *
     * @param {Number} x
     * @param {Number} y
     * @return {Object|null}
     */
    const nearestNote = (x, y) => {
        let best = null;
        let bestDistance = Infinity;
        hitNotes.forEach((hit) => {
            const dx = Math.abs(x - hit.x);
            const dy = Math.abs(y - hit.y);
            const distance = dx + dy;
            if (dx < 14 && dy < ls * 1.2 && distance < bestDistance) {
                bestDistance = distance;
                best = hit;
            }
        });
        return best;
    };

    /**
     * Handles a click on the staff (add or erase, depending on the tool).
     *
     * @param {Event} event
     */
    canvas.addEventListener('click', (event) => {
        if (readonly) {
            return;
        }
        const point = canvasPoint(canvas, event, renderScale);
        const x = point.x;
        const y = point.y;

        if (currentTool === 'erase') {
            const hit = nearestNote(x, y);
            if (hit) {
                recordHistory();
                const selectedEvent = selection !== null ? events[selection] : null;
                removeHitNote(hit);
                if (selectedEvent) {
                    selection = events.indexOf(selectedEvent);
                    if (selection === -1) {
                        selection = null;
                    }
                }
                render();
            }
            return;
        }

        const committed = columnAt(x);
        if (committed !== null) {
            if (selection === committed) {
                const pitch = pitchForY(y);
                if (pitch.register < 0 || pitch.register > 8) {
                    return;
                }
                toggleNoteInSelection({
                    letter: pitch.letter,
                    accidental: currentAccidental,
                    register: pitch.register,
                });
            } else {
                selectColumn(committed);
            }
            return;
        }

        // Clicking empty staff appends to the open chord and clears any
        // committed-chord selection.
        if (selection !== null) {
            selection = null;
            syncSelection(false);
        }

        if (currentRest) {
            recordHistory();
            if (draft && draft.notes.length) {
                events.push(draft);
                draft = null;
            }
            events.push({rest: true, notes: [], duration: currentDuration});
            render();
            return;
        }
        const pitch = pitchForY(y);
        if (pitch.register < 0 || pitch.register > 8) {
            return;
        }
        recordHistory();
        toggleNoteInDraft({
            letter: pitch.letter,
            accidental: currentAccidental,
            register: pitch.register,
        });
        render();
    });

    // Hover preview: ghost the note a click would add, selectable chord
    // columns, or the note a click would erase.
    const updateHover = (event) => {
        if (readonly) {
            return;
        }
        const point = canvasPoint(canvas, event, renderScale);
        let next = null;
        if (currentTool === 'erase') {
            next = {hit: nearestNote(point.x, point.y)};
        } else {
            const pitch = currentRest ? null : pitchForY(point.y);
            const validPitch = pitch && pitch.register >= 0 && pitch.register <= 8 ? pitch : null;
            const committed = columnAt(point.x);
            if (committed !== null || validPitch) {
                next = {pitch: validPitch, columnIndex: committed};
            }
        }
        const sameHit = (hover && hover.hit) === (next && next.hit);
        const sameColumn = (hover && hover.columnIndex) === (next && next.columnIndex);
        const samePitch = (hover && hover.pitch && next && next.pitch)
                ? (hover.pitch.letter === next.pitch.letter && hover.pitch.register === next.pitch.register)
                : (!(hover && hover.pitch) && !(next && next.pitch));
        if ((next === null && hover === null) || (sameHit && samePitch && sameColumn)) {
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

    // Input and tool selectors sit side by side; the new-chord action is
    // pushed to the right of the same row.
    const toolsRow = document.createElement('div');
    toolsRow.className = 'musictheory-composition-tools';
    toolsRow.appendChild(inputBar);
    toolsRow.appendChild(toolBar);
    toolsRow.appendChild(newChordBar);

    // Graphical toolbars (grouped so the chrome can show/hide them).
    const graphicalControls = document.createElement('div');
    graphicalControls.appendChild(toolsRow);
    graphicalControls.appendChild(durationBar);
    graphicalControls.appendChild(accidentalBar);

    /**
     * Builds the audio events for the current answer.
     *
     * @return {Array}
     */
    const buildAudioEvents = () => {
        const audioEvents = [];
        let onset = 0;
        serializedEvents().forEach((event) => {
            const beats = durationBeats(event.duration);
            if (!event.rest && event.notes.length) {
                const midis = event.notes.map((note) => pitchToMidi(note.letter, note.accidental, note.register));
                audioEvents.push({midi: midis, onset: onset, duration: Math.max(0.1, beats * 0.95)});
            }
            onset += beats;
        });
        return audioEvents;
    };

    const undo = () => {
        const previous = history.undo(stateSnapshot());
        if (!previous) {
            updateHistoryUi();
            return;
        }
        events = previous.events;
        draft = previous.draft;
        selection = null;
        render();
    };

    const redo = () => {
        const next = history.redo(stateSnapshot());
        if (!next) {
            updateHistoryUi();
            return;
        }
        events = next.events;
        draft = next.draft;
        selection = null;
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
                events = abc.toProgression(chrome.abcInput.value).split(',')
                    .map((token) => token.trim())
                    .filter((token) => token !== '')
                    .map((token) => parseEvent(token))
                    .filter((event) => event !== null);
                draft = null;
            }
            render();
        },
        onAbc: () => {
            history.reset();
            selection = null;
            syncSelection(false);
            updateHistoryUi();
            chrome.abcInput.value = abc.progressionEventsToAbc(serializedEvents().map((event) => ({
                rest: event.rest,
                notes: event.notes,
                duration: event.duration,
            })));
        },
        onAbcInput: (text) => {
            history.reset();
            selection = null;
            const tokens = abc.toProgression(text).split(',')
                .map((token) => token.trim())
                .filter((token) => token !== '');
            events = tokens.map((token) => parseEvent(token)).filter((event) => event !== null);
            draft = null;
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
    chrome.composition.appendChild(hint);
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
 * Resolves editor parameters from an object, an array or a container id.
 *
 * Large parameter sets are supplied as a data attribute on the editor
 * container, which avoids oversized js_call_amd arguments.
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
 * Initialises all chord progression editors referenced by the given parameters.
 *
 * @param {Array|Object|String} arg
 */
const init = (arg) => {
    if (Array.isArray(arg)) {
        arg.forEach(initEditor);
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
    const selector = '.musictheory-chordprogressioneditor[data-musictheory-params]';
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
