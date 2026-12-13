define(['qtype_musictheory/editorchrome', 'qtype_musictheory/editorhistory', 'qtype_musictheory/editorselection', 'qtype_musictheory/abc', 'qtype_musictheory/notation'], function(editorchrome, editorhistory, editorselection, abc, notation) {
'use strict';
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
 * A graphical, self-contained rhythm dictation editor.
 *
 * The student builds a rhythm on a single percussion line drawn on an HTML5
 * canvas: a toolbar selects the note duration and whether a note or a rest is
 * added, clicking the line appends the event, and clicking an event removes
 * it. Eighth and sixteenth notes are beamed following common-practice grouping,
 * and tuplets are drawn with a bracket and number. The rhythm is serialised
 * into a hidden input as comma separated duration tokens (e.g. 'q,q,h,rq').
 *
 * No external notation library is required.
 *
 * @module     qtype_musictheory/rhythmeditor
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */







const {
    durationBeats,
    targetBeats,
    makeButton,
    makeDurationIcon,
    canvasPoint,
    beamGroups,
    tupletGroups,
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

/**
 * Parses a stored rhythm token.
 *
 * @param {String} token
 * @return {Object|null}
 */
const parseEvent = (token) => {
    const trimmed = token.trim();
    if (trimmed === '') {
        return null;
    }
    const rest = trimmed[0] === 'r';
    const duration = rest ? trimmed.substring(1) : trimmed;
    if (durationBeats(duration) === 0) {
        return null;
    }
    return {rest, duration};
};

/**
 * Formats an event as a token.
 *
 * @param {Object} event
 * @return {String}
 */
const formatEvent = (event) => (event.rest ? 'r' : '') + event.duration;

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

    let events = (input.value || '').split(',')
        .map((token) => parseEvent(token))
        .filter((event) => event !== null);

    const allowedDurations = Array.isArray(params.alloweddurations) && params.alloweddurations.length
            ? params.alloweddurations
            : null;
    const filteredDurations = allowedDurations
            ? DURATIONS.filter((duration) => allowedDurations.indexOf(duration.token) !== -1)
            : DURATIONS;
    const durationChoices = filteredDurations.length ? filteredDurations : DURATIONS;

    let currentDuration = durationChoices[0].token;
    let currentRest = false;
    let zoom = 1;
    let renderScale = 1;
    let hover = null;
    let selection = null;
    let eventLayout = [];
    let selectionControls = null;
    let updateHistoryUi = () => {};
    const readonly = !!params.readonly;
    const history = createHistory();
    const stateSnapshot = () => snapshot({events: events});
    const recordHistory = () => history.record(stateSnapshot());

    const lineY = 50;
    const marginLeft = 30;
    const marginRight = 30;
    const beatWidth = 44;
    const stemTipY = lineY - 32;

    const beatsPerMeasureOf = (timesig) => notation.beatsPerMeasure(timesig);
    const timesigFieldValue = (fallback) => {
        const field = params.timesigid ? document.getElementById(params.timesigid) : null;
        return field && field.value ? field.value : fallback;
    };
    const measuresFieldValue = (fallback) => {
        const field = params.measuresid ? document.getElementById(params.measuresid) : null;
        return field ? (parseInt(field.value, 10) || 1) : fallback;
    };

    const durationText = (duration) => (params.durationlabels && params.durationlabels[duration.token])
            ? params.durationlabels[duration.token] : duration.label;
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

    const durationBar = document.createElement('div');
    durationBar.className = 'musictheory-rhythmeditor-toolbar musictheory-toolbar-group';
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

    // Input selector: decides whether clicks insert notes or rests.
    const modeBar = document.createElement('div');
    modeBar.className = 'musictheory-rhythmeditor-toolbar musictheory-input-row';
    const modeLabel = document.createElement('label');
    modeLabel.className = 'me-2';
    modeLabel.textContent = params.strinput || 'Input';
    const modeSelect = document.createElement('select');
    modeSelect.className = 'form-control form-control-sm';
    modeSelect.style.width = 'auto';
    modeSelect.id = params.containerid + '_inputmode';
    modeLabel.setAttribute('for', modeSelect.id);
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
    modeBar.appendChild(modeLabel);
    modeBar.appendChild(modeSelect);

    const actionBar = document.createElement('div');
    actionBar.className = 'musictheory-rhythmeditor-toolbar musictheory-editing-actions';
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

    const canvas = document.createElement('canvas');
    canvas.className = 'musictheory-rhythmeditor-canvas';
    canvas.style.cursor = 'pointer';
    canvas.style.touchAction = 'manipulation';
    canvas.setAttribute('role', readonly ? 'img' : 'application');
    canvas.setAttribute('aria-label', params.strcanvas || 'Rhythm notation editor');

    const total = document.createElement('div');
    total.className = 'musictheory-rhythmeditor-total musictheory-beat-counter';
    total.setAttribute('aria-live', 'polite');

    const updateToolbar = () => {
        durationChoices.forEach((duration) => {
            const button = durationButtons[duration.token];
            const active = duration.token === currentDuration;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            setDurationContent(button, duration);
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
        if (selection === null || !events[selection] || events[selection].rest === rest) {
            return false;
        }
        recordHistory();
        events[selection].rest = rest;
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

    const drawNote = (ctx, x, event, beamed) => {
        const value = event.duration[0];
        const open = value === 'w' || value === 'h';
        ctx.beginPath();
        ctx.ellipse(x, lineY, 6, 4.5, -0.35, 0, 2 * Math.PI);
        if (open) {
            ctx.fillStyle = '#fff';
            ctx.fill();
            ctx.strokeStyle = '#000';
            ctx.stroke();
        } else {
            ctx.fillStyle = '#000';
            ctx.fill();
        }
        if (event.duration.indexOf('.') !== -1) {
            ctx.fillStyle = '#000';
            ctx.beginPath();
            ctx.arc(x + 13, lineY, 1.8, 0, 2 * Math.PI);
            ctx.fill();
        }
        if (value === 'w') {
            return;
        }
        const sx = x + 5.5;
        ctx.strokeStyle = '#000';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(sx, lineY);
        ctx.lineTo(sx, stemTipY);
        ctx.stroke();
        if (!beamed && (value === 'e' || value === 's')) {
            const flags = value === 's' ? 2 : 1;
            for (let f = 0; f < flags; f++) {
                const offset = f * 7;
                ctx.beginPath();
                ctx.moveTo(sx, stemTipY + offset);
                ctx.quadraticCurveTo(sx + 10, stemTipY + 5 + offset, sx, stemTipY + 14 + offset);
                ctx.stroke();
            }
        }
    };

    const drawRest = (ctx, x, event) => {
        ctx.fillStyle = '#000';
        ctx.strokeStyle = '#000';
        const value = event.duration[0];
        if (value === 'w') {
            ctx.fillRect(x - 6, lineY - 14, 12, 4);
        } else if (value === 'h') {
            ctx.fillRect(x - 6, lineY - 6, 12, 4);
        } else if (value === 'q') {
            ctx.beginPath();
            ctx.moveTo(x - 3, lineY - 18);
            ctx.lineTo(x + 3, lineY - 8);
            ctx.lineTo(x - 3, lineY + 2);
            ctx.lineTo(x + 3, lineY + 12);
            ctx.stroke();
        } else {
            ctx.beginPath();
            ctx.ellipse(x, lineY + 2, 2.5, 2, 0.6, 0, 2 * Math.PI);
            ctx.fill();
            ctx.beginPath();
            ctx.moveTo(x + 2, lineY + 2);
            ctx.lineTo(x - 3, lineY - 18);
            ctx.stroke();
        }
    };

    const layout = () => {
        const positions = [];
        let cursor = 0;
        events.forEach((event, index) => {
            const durationBeatsInEvent = durationBeats(event.duration);
            const startX = marginLeft + cursor * beatWidth;
            const x = startX + Math.min(16, durationBeatsInEvent * beatWidth / 2 + 4);
            const endX = startX + durationBeatsInEvent * beatWidth;
            cursor += durationBeatsInEvent;
            positions.push({index: index, x: x, startX: startX, endX: endX, stemX: x + 5.5, beamed: false});
        });
        return positions;
    };

    const drawSelectionBand = (ctx, index, color, fill, dashed) => {
        const layoutItem = eventLayout[index];
        if (!layoutItem) {
            return;
        }
        const x = layoutItem.startX + 2;
        const width = Math.max(20, layoutItem.endX - layoutItem.startX - 4);
        ctx.save();
        if (fill) {
            ctx.fillStyle = fill;
            ctx.fillRect(x, lineY - 34, width, 58);
        }
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        if (dashed) {
            ctx.setLineDash([5, 3]);
        }
        ctx.strokeRect(x, lineY - 34, width, 58);
        ctx.restore();
    };

    const drawBeams = (ctx, positions, group) => {
        if (group.length < 2) {
            return;
        }
        const first = positions[group[0]];
        const last = positions[group[group.length - 1]];
        const hasSixteenth = group.some((i) => events[i].duration[0] === 's');
        ctx.strokeStyle = '#000';
        ctx.lineCap = 'butt';
        ctx.lineWidth = 2.6;
        ctx.beginPath();
        ctx.moveTo(first.stemX, stemTipY);
        ctx.lineTo(last.stemX, stemTipY);
        ctx.stroke();
        if (hasSixteenth) {
            let runStart = null;
            for (let k = 0; k <= group.length; k++) {
                const isSixteenth = k < group.length && events[group[k]].duration[0] === 's';
                if (isSixteenth && runStart === null) {
                    runStart = k;
                } else if (!isSixteenth && runStart !== null) {
                    const from = positions[group[runStart]].stemX;
                    const to = positions[group[k - 1]].stemX;
                    ctx.beginPath();
                    ctx.moveTo(from, stemTipY + 5);
                    ctx.lineTo(to, stemTipY + 5);
                    ctx.stroke();
                    runStart = null;
                }
            }
        }
    };

    const drawTuplets = (ctx, positions, groups) => {
        const bracketY = stemTipY - 12;
        ctx.strokeStyle = '#000';
        ctx.fillStyle = '#000';
        ctx.lineWidth = 1;
        ctx.font = '12px serif';
        ctx.textAlign = 'center';
        groups.forEach((group) => {
            const first = positions[group.indices[0]];
            const last = positions[group.indices[group.indices.length - 1]];
            const x1 = first.x;
            const x2 = last.x;
            ctx.beginPath();
            ctx.moveTo(x1, bracketY + 4);
            ctx.lineTo(x1, bracketY);
            ctx.lineTo(x2, bracketY);
            ctx.lineTo(x2, bracketY + 4);
            ctx.stroke();
            ctx.fillText(String(group.label), (x1 + x2) / 2, bracketY - 2);
        });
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
        const height = 120;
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

        // Single percussion line.
        ctx.beginPath();
        ctx.moveTo(marginLeft - 10, lineY);
        ctx.lineTo(width - marginRight + 10, lineY);
        ctx.stroke();

        // Bar lines at each measure boundary, with a final double bar.
        const barTop = lineY - 30;
        const barBottom = lineY + 20;
        const numMeasures = Math.max(measures, Math.ceil(span / beatsPerMeasure));
        for (let k = 1; k <= numMeasures; k++) {
            const barX = marginLeft + k * beatsPerMeasure * beatWidth;
            if (barX > width - marginRight + 6) {
                break;
            }
            ctx.beginPath();
            ctx.moveTo(barX, barTop);
            ctx.lineTo(barX, barBottom);
            ctx.stroke();
            if (k === numMeasures) {
                ctx.beginPath();
                ctx.moveTo(barX + 4, barTop);
                ctx.lineTo(barX + 4, barBottom);
                ctx.stroke();
            }
        }

        const positions = layout();
        eventLayout = positions;
        const groups = beamGroups(events, timesig);
        const beamed = {};
        groups.forEach((group) => group.forEach((index) => {
            beamed[index] = true;
        }));

        events.forEach((event, index) => {
            if (event.rest) {
                drawRest(ctx, positions[index].x, event);
            } else {
                drawNote(ctx, positions[index].x, event, beamed[index]);
            }
        });

        groups.forEach((group) => drawBeams(ctx, positions, group));
        drawTuplets(ctx, positions, tupletGroups(events));

        // Selection and hover highlight bands.
        if (hover && hover.index !== undefined && hover.index !== null) {
            drawSelectionBand(ctx, hover.index, 'rgba(13, 110, 253, .55)', null, true);
        }
        if (selection !== null) {
            drawSelectionBand(ctx, selection, '#0d6efd', 'rgba(13, 110, 253, .10)', false);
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
        total.className = 'musictheory-rhythmeditor-total musictheory-beat-counter ' +
                (complete ? 'text-success' : 'text-muted');

        draw();
        syncSelection(false);
        updateHistoryUi();
    };

    const eventAt = (x) => {
        for (let i = 0; i < eventLayout.length; i++) {
            if (x >= eventLayout[i].startX && x <= eventLayout[i].endX) {
                return eventLayout[i].index;
            }
        }
        return null;
    };

    canvas.addEventListener('click', (event) => {
        if (readonly) {
            return;
        }
        const point = canvasPoint(canvas, event, renderScale);
        const hit = eventAt(point.x);
        if (hit !== null) {
            selection = hit;
            syncSelection(true);
            return;
        }
        if (selection !== null) {
            selection = null;
            syncSelection(false);
        }
        recordHistory();
        events.push({rest: currentRest, duration: currentDuration});
        render();
    });

    // Hover preview: highlight the note/rest a click would select.
    const updateHover = (event) => {
        if (readonly) {
            return;
        }
        const point = canvasPoint(canvas, event, renderScale);
        const hit = eventAt(point.x);
        const next = hit === null ? null : {index: hit};
        const same = (hover === null && next === null) ||
                (hover && next && hover.index === next.index);
        if (same) {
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

    // Graphical toolbars (grouped so the chrome can show/hide them).
    const graphicalControls = document.createElement('div');
    graphicalControls.appendChild(durationBar);
    graphicalControls.appendChild(modeBar);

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
                audioEvents.push({midi: 84, onset: onset, duration: Math.min(beats, 0.5)});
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
                events = abc.toRhythm(chrome.abcInput.value).split(',')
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
            chrome.abcInput.value = abc.rhythmEventsToAbc(events.map((event) => ({
                rest: event.rest,
                duration: event.duration,
            })));
        },
        onAbcInput: (text) => {
            history.reset();
            selection = null;
            const tokens = abc.toRhythm(text).split(',')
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
 * Initialises all rhythm editors referenced by the given parameters.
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
    const selector = '.musictheory-rhythmeditor[data-musictheory-params]';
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
