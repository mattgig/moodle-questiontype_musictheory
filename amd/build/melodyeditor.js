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
 * A graphical, self-contained melody dictation editor.
 *
 * The student builds a melody on a musical staff drawn on an HTML5 canvas:
 * a toolbar selects the note duration and accidental, clicking the staff
 * appends a note at that pitch, and clicking a note removes it. Eighth and
 * sixteenth notes are beamed following common-practice grouping, and tuplets
 * are drawn with a bracket and number. The melody is serialised into a hidden
 * input as 'letter+accidental+register:duration' tokens (e.g. 'C4:q,D#4:e.,R:q').
 *
 * No external notation library is required.
 *
 * @module     qtype_musictheory/melodyeditor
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

    const givenEvents = (params.given || '').split(',')
        .map((token) => parseEvent(token.trim()))
        .filter((event) => event !== null);
    let events = (input.value || '').split(',')
        .map((token) => parseEvent(token.trim()))
        .filter((event) => event !== null);
    if (events.length === 0 && givenEvents.length > 0) {
        events = givenEvents.slice();
    }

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
    const readonly = !!params.readonly;
    const history = createHistory();
    const stateSnapshot = () => snapshot({events: events});
    const recordHistory = () => history.record(stateSnapshot());

    // Layout constants (canvas pixels).
    const ls = 10;
    const staffBottom = 30 + 4 * ls;
    const midY = staffBottom - 2 * ls;
    const marginLeft = 70;
    const marginRight = 30;
    const beatWidth = 44;

    const beatsPerMeasureOf = (timesig) => notation.beatsPerMeasure(timesig);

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
    durationBar.className = 'musictheory-melodyeditor-toolbar musictheory-toolbar-group';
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
                    if (selection !== null && events[selection]) {
                        recordHistory();
                        events[selection].duration = duration.token;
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
    accidentalBar.className = 'musictheory-melodyeditor-toolbar musictheory-toolbar-group musictheory-toolbar-inline';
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
            if (selection !== null && events[selection] && !events[selection].rest) {
                recordHistory();
                events[selection].accidental = accidental.token;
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

    const actionBar = document.createElement('div');
    actionBar.className = 'musictheory-melodyeditor-toolbar musictheory-editing-actions';
    actionBar.appendChild(makeButton(params.strremove || 'Remove last', 'btn btn-outline-secondary btn-sm', () => {
        recordHistory();
        const selectedEvent = selection !== null ? events[selection] : null;
        events.pop();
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
        selection = null;
        render();
    }));

    // Input selector: decides whether a click inserts a note or a rest.
    const inputBar = document.createElement('div');
    inputBar.className = 'musictheory-melodyeditor-toolbar musictheory-input-row';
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
        if (selection !== null && events[selection] && events[selection].rest !== currentRest) {
            setSelectedRest(currentRest);
            updateToolbar();
        } else {
            updateToolbar();
            draw();
        }
    });
    inputBar.appendChild(inputLabel);
    inputBar.appendChild(modeSelect);

    const canvas = document.createElement('canvas');
    canvas.className = 'musictheory-melodyeditor-canvas';
    canvas.style.cursor = 'pointer';
    canvas.style.touchAction = 'manipulation';
    canvas.setAttribute('role', readonly ? 'img' : 'application');
    canvas.setAttribute('aria-label', params.strcanvas || 'Music notation editor');

    const total = document.createElement('div');
    total.className = 'musictheory-melodyeditor-total musictheory-beat-counter';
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
    };

    const selectionLabel = (event, index) => {
        const type = event.rest ? (params.strrest || 'Rest') : (params.strnote || 'Note');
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
                    label: selectionLabel(events[selection], selection),
                    canMoveLeft: selection > 0,
                    canMoveRight: selection < events.length - 1,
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
        if (selection === null || !events[selection]) {
            return false;
        }
        const event = events[selection];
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
        events.splice(selection, 1);
        selection = null;
        render();
        syncSelection(false);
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
        syncSelection(false);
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
        syncSelection(false);
    };

    const toggleRestSelection = () => {
        if (selection === null) {
            return;
        }
        currentRest = !events[selection].rest;
        setSelectedRest(currentRest);
        updateToolbar();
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

    const transposeSelection = (delta) => {
        if (selection === null || !events[selection] || events[selection].rest) {
            return;
        }
        const event = events[selection];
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

    const drawNote = (ctx, x, y, event, stemUp, stemEndY, beamed, color = '#000') => {
        // Accidental glyph (sharps, flats, doubles) drawn to the left of the head.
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
            ctx.lineWidth = 1;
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

    const drawRest = (ctx, x, event) => {
        ctx.fillStyle = '#000';
        ctx.strokeStyle = '#000';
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

    const timesigFieldValue = (fallback) => {
        const field = params.timesigid ? document.getElementById(params.timesigid) : null;
        return field && field.value ? field.value : fallback;
    };
    const measuresFieldValue = (fallback) => {
        const field = params.measuresid ? document.getElementById(params.measuresid) : null;
        return field ? (parseInt(field.value, 10) || 1) : fallback;
    };

    const drawSelectionBand = (ctx, index, color, fill, dashed) => {
        const layout = eventLayout[index];
        if (!layout) {
            return;
        }
        const top = Math.min(20, layout.y - 22);
        const bottom = Math.max(staffBottom + 26, layout.y + 22);
        const x = layout.startX + 2;
        const width = Math.max(20, layout.endX - layout.startX - 4);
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
        const beatsPerMeasure = beatsPerMeasureOf(timesig);

        let totalBeats = 0;
        events.forEach((event) => {
            totalBeats += durationBeats(event.duration);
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

        // Position every event.
        const positions = [];
        eventLayout = [];
        let cursor = 0;
        events.forEach((event, index) => {
            const durationBeatsInEvent = durationBeats(event.duration);
            const startX = marginLeft + cursor * beatWidth;
            const x = startX + Math.min(16, durationBeatsInEvent * beatWidth / 2 + 4);
            const endX = startX + durationBeatsInEvent * beatWidth;
            cursor += durationBeatsInEvent;
            const position = {
                x: x,
                y: event.rest ? null : yForEvent(event),
                beamed: false,
                stemUp: false,
                stemEndY: 0,
            };
            positions.push(position);
            eventLayout.push({
                index: index,
                startX: startX,
                endX: endX,
                x: x,
                y: position.y === null ? midY : position.y,
            });
        });

        // Determine beamed groups and their common (horizontal) beam line.
        const groups = beamGroups(events, timesig);
        groups.forEach((group) => {
            const meanY = group.reduce((sum, i) => sum + positions[i].y, 0) / group.length;
            const stemUp = meanY >= midY;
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
                drawRest(ctx, position.x, event);
                return;
            }
            if (!position.beamed && event.duration[0] !== 'w') {
                position.stemUp = position.y > midY;
                position.stemEndY = position.stemUp ? position.y - 32 : position.y + 32;
            }
            drawNote(ctx, position.x, position.y, event, position.stemUp, position.stemEndY, position.beamed);
        });

        // Draw the beams for each group.
        groups.forEach((group) => {
            if (group.length < 2) {
                return;
            }
            const stemUp = positions[group[0]].stemUp;
            const beamY = positions[group[0]].stemEndY;
            const sx = (i) => (stemUp ? positions[i].x + 5.5 : positions[i].x - 5.5);
            const hasSixteenth = group.some((i) => events[i].duration[0] === 's');
            ctx.strokeStyle = '#000';
            ctx.lineWidth = 2.6;
            ctx.beginPath();
            ctx.moveTo(sx(group[0]), beamY);
            ctx.lineTo(sx(group[group.length - 1]), beamY);
            ctx.stroke();
            if (hasSixteenth) {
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

        // Tuplet brackets.
        const tuplets = tupletGroups(events);
        ctx.lineWidth = 1;
        ctx.font = '12px serif';
        ctx.textAlign = 'center';
        ctx.fillStyle = '#000';
        tuplets.forEach((group) => {
            const first = positions[group.indices[0]];
            const last = positions[group.indices[group.indices.length - 1]];
            let topY = Infinity;
            group.indices.forEach((i) => {
                topY = Math.min(topY, positions[i].y - (positions[i].beamed ? 34 : 0));
            });
            const bracketY = topY - 14;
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

        // Selection and hover highlight bands.
        if (hover && hover.index !== undefined && hover.index !== null) {
            drawSelectionBand(ctx, hover.index, 'rgba(13, 110, 253, .55)', null, true);
        }
        if (selection !== null) {
            drawSelectionBand(ctx, selection, '#0d6efd', 'rgba(13, 110, 253, .10)', false);
        }

        // Hover preview: show the note (at the snapped pitch) that a click
        // would add, so precise placement is easy.
        if (hover && hover.pitch && !currentRest) {
            const durationBeatsInEvent = durationBeats(currentDuration);
            const insertX = marginLeft + cursor * beatWidth +
                    Math.min(16, durationBeatsInEvent * beatWidth / 2 + 4);
            const ghostY = yForEvent({letter: hover.pitch.letter, register: hover.pitch.register});
            drawLedgerLines(ctx, insertX, ghostY, '#0d6efd');
            ctx.fillStyle = 'rgba(13, 110, 253, 0.35)';
            ctx.strokeStyle = '#0d6efd';
            ctx.beginPath();
            ctx.ellipse(insertX, ghostY, 6, 4.5, -0.35, 0, 2 * Math.PI);
            ctx.fill();
            ctx.stroke();
        }
    };

    const render = () => {
        input.value = events.map(formatEvent).join(',');

        let beats = 0;
        events.forEach((event) => {
            beats += durationBeats(event.duration);
        });
        const timesigField = params.timesigid ? document.getElementById(params.timesigid) : null;
        const measuresField = params.measuresid ? document.getElementById(params.measuresid) : null;
        const timesig = timesigField && timesigField.value ? timesigField.value : params.timesig;
        const measures = measuresField ? (parseInt(measuresField.value, 10) || 1) : params.measures;
        const target = targetBeats(timesig, measures);
        const complete = Math.abs(beats - target) < 0.0001;
        total.textContent = timesig + ': ' + beats + ' / ' + target + ' ' + (params.strbeats || 'beats');
        total.className = 'musictheory-melodyeditor-total musictheory-beat-counter ' +
                (complete ? 'text-success' : 'text-muted');

        draw();
        syncSelection(false);
        updateHistoryUi();
    };

    const eventAt = (x, y) => {
        for (let i = 0; i < eventLayout.length; i++) {
            const layout = eventLayout[i];
            if (x < layout.startX || x > layout.endX) {
                continue;
            }
            const event = events[layout.index];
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
            const selected = events[selection];
            selected.rest = false;
            selected.letter = pitch.letter;
            selected.accidental = currentAccidental;
            selected.register = pitch.register;
            lastPitch = {letter: pitch.letter, accidental: currentAccidental, register: pitch.register};
            render();
            return;
        }

        // Otherwise append a note or a rest at the end and clear the selection.
        if (selection !== null) {
            selection = null;
            syncSelection(false);
        }
        if (currentRest) {
            recordHistory();
            events.push({rest: true, duration: currentDuration});
            render();
            return;
        }
        const pitch = pitchForY(y);
        if (pitch.register < 0 || pitch.register > 8) {
            return;
        }
        recordHistory();
        events.push({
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
        events.push({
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
    graphicalControls.appendChild(inputBar);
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
        return audioEvents;
    };

    const undo = () => {
        const previous = history.undo(stateSnapshot());
        if (!previous) {
            updateHistoryUi();
            return;
        }
        events = previous.events;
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
            // ABC -> Graphical: reflect the current ABC input.
            history.reset();
            selection = null;
            if (chrome.abcInput.value.trim() !== '') {
                events = abc.toMelody(chrome.abcInput.value).split(',')
                    .map((token) => token.trim())
                    .filter((token) => token !== '')
                    .map((token) => parseEvent(token))
                    .filter((event) => event !== null);
            }
            render();
        },
        onAbc: () => {
            // Graphical -> ABC: reflect the current graphical input.
            history.reset();
            selection = null;
            syncSelection(false);
            updateHistoryUi();
            chrome.abcInput.value = abc.melodyEventsToAbc(events.map((event) => ({
                rest: event.rest,
                letter: event.letter,
                accidental: event.accidental,
                register: event.register,
                duration: event.duration,
            })));
        },
        onAbcInput: (text) => {
            history.reset();
            selection = null;
            const tokens = abc.toMelody(text).split(',')
                .map((token) => token.trim())
                .filter((token) => token !== '');
            events = tokens.map((token) => parseEvent(token)).filter((event) => event !== null);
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
 * Initialises all melody editors referenced by the given parameters.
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
    const selector = '.musictheory-melodyeditor[data-musictheory-params]';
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
