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
 * Shared score rendering and mark-target helpers for score-analysis questions.
 *
 * @module     qtype_musictheory/scorecommon
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import abcjs from './abcjs';

const SVG_NS = 'http://www.w3.org/2000/svg';

/**
 * Returns the first match of a regex in a string, or null.
 *
 * @param {String} value
 * @param {RegExp} regex
 * @return {String|null}
 */
const matchClass = (value, regex) => {
    const match = value.match(regex);
    return match ? match[1] : null;
};

/**
 * Renders an ABC score into a container.
 *
 * The container is filled with a scroll wrapper, a relative content wrapper,
 * the abcjs paper and an overlay layer for HTML controls.
 *
 * @param {HTMLElement} container
 * @param {String} abc
 * @param {Object} options Additional abcjs options.
 * @return {Object|null} {paper, content, overlay, visualObj}
 */
export const renderScore = (container, abc, options) => {
    container.innerHTML = '';
    container.classList.add('musictheory-score-render');

    const scroll = document.createElement('div');
    scroll.className = 'musictheory-score-scroll';

    const content = document.createElement('div');
    content.className = 'musictheory-score-content';

    const paper = document.createElement('div');
    paper.className = 'musictheory-score-paper';

    const overlay = document.createElement('div');
    overlay.className = 'musictheory-score-overlay';

    content.appendChild(paper);
    content.appendChild(overlay);
    scroll.appendChild(content);
    container.appendChild(scroll);

    const renderOptions = Object.assign({
        add_classes: true,
        responsive: 'resize',
        staffwidth: 900,
        selectTypes: ['note', 'rest'],
    }, options || {});

    let visualObj = null;
    try {
        const rendered = abcjs.renderAbc(paper, abc, renderOptions);
        visualObj = rendered && rendered.length ? rendered[0] : null;
    } catch (error) {
        paper.textContent = '';
        const message = document.createElement('div');
        message.className = 'alert alert-warning musictheory-score-error';
        message.textContent = (options && options.errorText) ? options.errorText : 'The score could not be rendered.';
        content.appendChild(message);
        return null;
    }

    if (!visualObj) {
        const message = document.createElement('div');
        message.className = 'alert alert-warning musictheory-score-error';
        message.textContent = (options && options.errorText) ? options.errorText : 'The score could not be rendered.';
        content.appendChild(message);
        return null;
    }

    return {paper, content, overlay, visualObj};
};

/**
 * Returns all note/rest selectable items from a rendered tune.
 *
 * @param {Object} visualObj
 * @return {Array}
 */
export const getSelectables = (visualObj) => {
    if (!visualObj || typeof visualObj.getSelectableArray !== 'function') {
        return [];
    }
    return visualObj.getSelectableArray().filter((item) => {
        const abcelem = item && item.absEl && item.absEl.abcelem ? item.absEl.abcelem : null;
        if (!abcelem || !item.svgEl) {
            return false;
        }
        return abcelem.el_type === 'note' || abcelem.el_type === 'rest' || abcelem.el_type === 'chord';
    });
};

/**
 * Extracts the stable data used by a mark target from a selectable item.
 *
 * @param {Object} item
 * @return {Object}
 */
export const targetFromSelectable = (item) => {
    const abcelem = item.absEl && item.absEl.abcelem ? item.absEl.abcelem : {};
    let classes = '';
    let node = item.svgEl;
    while (node && node.getAttribute) {
        classes += ' ' + (node.getAttribute('class') || '');
        if (node.tagName && node.tagName.toLowerCase() === 'svg') {
            break;
        }
        node = node.parentNode;
    }
    const pitches = Array.isArray(abcelem.pitches) ? abcelem.pitches : [];
    const pitch = pitches.length ? pitches[0] : null;
    const kind = abcelem.el_type === 'rest' ? 'rest' : 'note';
    return {
        startChar: typeof abcelem.startChar === 'number' ? abcelem.startChar : -1,
        endChar: typeof abcelem.endChar === 'number' ? abcelem.endChar : -1,
        kind: kind,
        pitch: pitch ? (pitch.name || pitch.pitch || null) : null,
        pitchValue: pitch && typeof pitch.pitch === 'number' ? pitch.pitch : null,
        line: matchClass(classes, /abcjs-l(\d+)/),
        measure: matchClass(classes, /abcjs-mm(\d+)/),
        voice: matchClass(classes, /abcjs-v(\d+)/),
        noteIndex: matchClass(classes, /abcjs-n(\d+)/),
        duration: abcelem.duration || null,
    };
};

/**
 * Whether a target describes the given selectable item.
 *
 * @param {Object} target
 * @param {Object} item
 * @return {Boolean}
 */
const targetMatches = (target, item) => {
    const info = targetFromSelectable(item);
    const targetKind = target.kind === 'rest' ? 'rest' : 'note';
    if (target.startChar >= 0 && info.startChar === target.startChar &&
            info.endChar === target.endChar) {
        if (target.taskKind === 'chord' || targetKind === info.kind) {
            return true;
        }
    }

    // Only use the positional fallback when the stored target has a unique
    // note index. Matching only by line/measure/voice would also match every
    // repeated note with the same pitch in a bar.
    if (target.line === null || target.line === undefined ||
            target.noteIndex === null || target.noteIndex === undefined) {
        return false;
    }
    if (info.line !== String(target.line) ||
            (target.measure !== null && target.measure !== undefined &&
                info.measure !== String(target.measure)) ||
            (target.voice !== null && target.voice !== undefined &&
                info.voice !== String(target.voice)) ||
            info.noteIndex !== String(target.noteIndex)) {
        return false;
    }
    if (target.pitchValue !== null && target.pitchValue !== undefined && info.pitchValue !== null) {
        return target.pitchValue === info.pitchValue;
    }
    if (target.pitch !== null && target.pitch !== undefined && info.pitch !== null) {
        return String(target.pitch) === String(info.pitch);
    }
    return true;
};

/**
 * Resolves a stored target to rendered selectable items.
 *
 * @param {Object} visualObj
 * @param {Object} target
 * @return {Array}
 */
export const resolveTarget = (visualObj, target) => {
    const selectables = getSelectables(visualObj);
    let matches = selectables.filter((item) => targetMatches(target, item));
    if (matches.length > 0) {
        return matches;
    }
    if (target.startChar >= 0) {
        matches = selectables.filter((item) => {
            const info = targetFromSelectable(item);
            return info.startChar === target.startChar && info.endChar === target.endChar;
        });
    }
    return matches;
};

/**
 * Returns a bounding box relative to a content wrapper for one selectable item.
 *
 * @param {Object} item
 * @param {HTMLElement} content
 * @return {Object|null}
 */
export const boxForSelectable = (item, content) => {
    if (!item || !item.svgEl) {
        return null;
    }
    const rect = item.svgEl.getBoundingClientRect();
    const base = content.getBoundingClientRect();
    return {
        x: rect.left - base.left,
        y: rect.top - base.top,
        width: rect.width,
        height: rect.height,
    };
};

/**
 * Returns the union box for all resolved targets of a mark.
 *
 * @param {Object} visualObj
 * @param {Array} targets
 * @param {HTMLElement} content
 * @return {Object|null}
 */
export const boxForTargets = (visualObj, targets, content) => {
    let box = null;
    (targets || []).forEach((target) => {
        resolveTarget(visualObj, target).forEach((item) => {
            const itemBox = boxForSelectable(item, content);
            if (!itemBox) {
                return;
            }
            if (!box) {
                box = Object.assign({}, itemBox);
                return;
            }
            const right = Math.max(box.x + box.width, itemBox.x + itemBox.width);
            const bottom = Math.max(box.y + box.height, itemBox.y + itemBox.height);
            box.x = Math.min(box.x, itemBox.x);
            box.y = Math.min(box.y, itemBox.y);
            box.width = right - box.x;
            box.height = bottom - box.y;
        });
    });
    return box;
};

/**
 * Removes all score highlight rectangles.
 *
 * @param {Object} visualObj
 */
export const clearHighlights = (visualObj) => {
    const selectables = getSelectables(visualObj);
    const parents = [];
    selectables.forEach((item) => {
        if (item.svgEl && item.svgEl.parentNode && parents.indexOf(item.svgEl.parentNode) === -1) {
            parents.push(item.svgEl.parentNode);
        }
    });
    parents.forEach((parent) => {
        Array.prototype.slice.call(parent.querySelectorAll('.musictheory-score-highlight')).forEach((node) => {
            node.parentNode.removeChild(node);
        });
    });
};

/**
 * Draws coloured highlight rectangles behind marked notes.
 *
 * @param {Object} visualObj
 * @param {Array} tasks
 * @param {String} activeMarkId Optional mark to emphasise.
 * @param {String} activeColor Optional colour for the active mark.
 */
export const drawMarks = (visualObj, tasks, activeMarkId, activeColor) => {
    clearHighlights(visualObj);
    if (!visualObj) {
        return;
    }
    (tasks || []).forEach((task) => {
        (task.marks || []).forEach((mark) => {
            const colour = (mark.id === activeMarkId && activeColor) ? activeColor : task.color;
            (mark.targets || []).forEach((target) => {
                resolveTarget(visualObj, Object.assign({}, target, {taskKind: task.targetKind}))
                    .forEach((item) => {
                        if (!item.svgEl || !item.svgEl.parentNode) {
                            return;
                        }
                        if (typeof item.svgEl.getBBox !== 'function') {
                            return;
                        }
                        const bbox = item.svgEl.getBBox();
                        const rect = document.createElementNS(SVG_NS, 'rect');
                        rect.setAttribute('x', String(bbox.x - 3));
                        rect.setAttribute('y', String(bbox.y - (bbox.height * 0.15) - 3));
                        rect.setAttribute('width', String(bbox.width + 6));
                        rect.setAttribute('height', String(bbox.height * 1.3 + 6));
                        rect.setAttribute('rx', '4');
                        rect.setAttribute('fill', colour);
                        rect.setAttribute('fill-opacity', mark.id === activeMarkId ? '0.32' : '0.18');
                        rect.setAttribute('stroke', colour);
                        rect.setAttribute('stroke-opacity', mark.id === activeMarkId ? '0.9' : '0.55');
                        rect.setAttribute('pointer-events', 'none');
                        rect.setAttribute('class', 'musictheory-score-highlight');
                        item.svgEl.parentNode.insertBefore(rect, item.svgEl);
                    });
            });
        });
    });
};

/**
 * Removes keyboard/selection attributes added by abcjs for student mode.
 *
 * @param {Object} visualObj
 */
export const makeSelectablesInert = (visualObj) => {
    getSelectables(visualObj).forEach((item) => {
        if (item.svgEl) {
            item.svgEl.removeAttribute('tabindex');
            item.svgEl.removeAttribute('selectable');
        }
    });
};

/**
 * Finds the nearest selectable item for a DOM element.
 *
 * @param {Object} visualObj
 * @param {HTMLElement} target
 * @return {Object|null}
 */
export const selectableFromElement = (visualObj, target) => {
    if (!visualObj || typeof visualObj.findSelectableElement !== 'function') {
        return null;
    }
    return visualObj.findSelectableElement(target);
};

/**
 * Returns a human-readable description of a target.
 *
 * @param {Object} target
 * @return {String}
 */
export const describeTarget = (target) => {
    if (!target) {
        return '';
    }
    const parts = [];
    if (target.measure !== null && target.measure !== undefined) {
        parts.push('m' + target.measure);
    }
    if (target.voice !== null && target.voice !== undefined) {
        parts.push('v' + target.voice);
    }
    if (target.pitch) {
        parts.push(String(target.pitch));
    }
    if (target.duration) {
        parts.push(String(target.duration));
    }
    return parts.length ? parts.join(' ') : ('#' + String(target.startChar));
};

/**
 * Converts an abcjs visual object into the plugin audio event format.
 *
 * abcjs stores note start/duration in whole-note units, while the plugin audio
 * engine uses quarter-note beats. Notes sharing the same onset and duration are
 * combined into one chord event.
 *
 * @param {Object} visualObj
 * @return {Object} {events, tempo}
 */
export const audioEventsFromTune = (visualObj) => {
    if (!visualObj || typeof visualObj.setUpAudio !== 'function') {
        return {events: [], tempo: 90};
    }
    let sequence = null;
    try {
        sequence = visualObj.setUpAudio({});
    } catch (error) {
        return {events: [], tempo: 90};
    }
    if (!sequence || !Array.isArray(sequence.tracks)) {
        return {events: [], tempo: sequence && sequence.tempo ? sequence.tempo : 90};
    }

    const grouped = new Map();
    sequence.tracks.forEach((track) => {
        (track || []).forEach((note) => {
            if (!note || note.cmd !== 'note' || typeof note.pitch !== 'number') {
                return;
            }
            const onset = (parseFloat(note.start) || 0) * 4;
            const duration = (parseFloat(note.duration) || 0) * 4;
            if (duration <= 0) {
                return;
            }
            const key = onset.toFixed(4) + ':' + duration.toFixed(4);
            let event = grouped.get(key);
            if (!event) {
                event = {
                    midi: [],
                    onset: onset,
                    duration: duration,
                    velocity: 0.8,
                };
                grouped.set(key, event);
            }
            event.midi.push(note.pitch);
            if (typeof note.volume === 'number') {
                event.velocity = Math.max(event.velocity, Math.min(1, note.volume / 127));
            }
        });
    });

    return {
        events: Array.from(grouped.values()),
        tempo: sequence.tempo || 90,
    };
};
/**
 * Returns the number of measures in a rendered tune.
 *
 * @param {Object} visualObj
 * @return {Number}
 */
export const totalMeasures = (visualObj) => {
    if (!visualObj) {
        return 0;
    }
    const bar = typeof visualObj.getBarLength === 'function' ? visualObj.getBarLength() * 4 : 0;
    if (!bar) {
        return 0;
    }
    const full = audioEventsFromTune(visualObj);
    let total = 0;
    full.events.forEach((event) => {
        total = Math.max(total, (event.onset || 0) + (event.duration || 0));
    });
    const pickup = typeof visualObj.getPickupLength === 'function' ? visualObj.getPickupLength() * 4 : 0;
    return Math.max(1, Math.ceil((total - pickup) / bar));
};

/**
 * Returns the audio events for one or more measures of a rendered tune.
 *
 * Measure ranges are 1-based. Pickup measures are handled using abcjs's
 * getPickupLength(). Notes that overlap the range are clipped to it.
 *
 * @param {Object} visualObj
 * @param {Number} fromMeasure
 * @param {Number} toMeasure
 * @return {Object} {events, tempo}
 */
export const audioEventsForMeasures = (visualObj, fromMeasure, toMeasure) => {
    const full = audioEventsFromTune(visualObj);
    if (!visualObj || !full.events.length) {
        return full;
    }
    const bar = typeof visualObj.getBarLength === 'function' ? visualObj.getBarLength() * 4 : 0;
    const from = parseInt(fromMeasure, 10) || 0;
    const to = parseInt(toMeasure, 10) || 0;
    if (!bar || from < 1 || to < from) {
        return full;
    }
    const pickup = typeof visualObj.getPickupLength === 'function' ? visualObj.getPickupLength() * 4 : 0;
    const start = from === 1 ? 0 : pickup + (from - 2) * bar;
    const end = to === 1 ? (pickup > 0 ? pickup : bar) : pickup + (to - 1) * bar;
    const events = [];
    full.events.forEach((event) => {
        const onset = event.onset || 0;
        const duration = event.duration || 0;
        const eventEnd = onset + duration;
        if (eventEnd <= start || onset >= end) {
            return;
        }
        const newOnset = Math.max(0, onset - start);
        const newEnd = Math.min(end - start, eventEnd - start);
        if (newEnd > newOnset) {
            events.push(Object.assign({}, event, {
                onset: newOnset,
                duration: newEnd - newOnset,
            }));
        }
    });
    return {events: events, tempo: full.tempo};
};

/**
 * Builds bounding boxes for each measure in the rendered score.
 *
 * The boxes are unions of the note/rest boxes in the measure, which makes them
 * suitable as drop targets without needing access to abcjs layout internals.
 *
 * @param {Object} visualObj
 * @param {HTMLElement} content
 * @return {Object} measure number => box
 */
export const measureBoxes = (visualObj, content) => {
    const boxes = {};
    getSelectables(visualObj).forEach((item) => {
        const info = targetFromSelectable(item);
        if (info.measure === null || info.measure === undefined) {
            return;
        }
        const box = boxForSelectable(item, content);
        if (!box) {
            return;
        }
        const key = String((parseInt(info.measure, 10) || 0) + 1);
        if (!boxes[key]) {
            boxes[key] = Object.assign({}, box);
            return;
        }
        const right = Math.max(boxes[key].x + boxes[key].width, box.x + box.width);
        const bottom = Math.max(boxes[key].y + boxes[key].height, box.y + box.height);
        boxes[key].x = Math.min(boxes[key].x, box.x);
        boxes[key].y = Math.min(boxes[key].y, box.y);
        boxes[key].width = right - boxes[key].x;
        boxes[key].height = bottom - boxes[key].y;
    });
    return boxes;
};

/**
 * Returns the bounding box for a teacher-defined score region.
 *
 * @param {Object} visualObj
 * @param {Object} region
 * @param {HTMLElement} content
 * @return {Object|null}
 */
export const boxForRegion = (visualObj, region, content) => {
    if (!region) {
        return null;
    }
    if (region.type === 'measure' || region.fromMeasure !== undefined) {
        const boxes = measureBoxes(visualObj, content);
        const from = parseInt(region.fromMeasure, 10) || 1;
        const to = parseInt(region.toMeasure, 10) || from;
        let union = null;
        for (let measure = from; measure <= to; measure++) {
            const box = boxes[String(measure)];
            if (!box) {
                continue;
            }
            if (!union) {
                union = Object.assign({}, box);
                continue;
            }
            const right = Math.max(union.x + union.width, box.x + box.width);
            const bottom = Math.max(union.y + union.height, box.y + box.height);
            union.x = Math.min(union.x, box.x);
            union.y = Math.min(union.y, box.y);
            union.width = right - union.x;
            union.height = bottom - union.y;
        }
        return union;
    }
    return boxForTargets(visualObj, region.targets || [], content);
};
/**
 * Returns the first note/rest box in reading order from a list of boxes.
 *
 * @param {Array} boxes
 * @return {Object|null}
 */
const firstBox = (boxes) => {
    if (!boxes.length) {
        return null;
    }
    boxes.sort((a, b) => (a.y === b.y ? a.x - b.x : a.y - b.y));
    return boxes[0];
};

/**
 * Returns the box for the first note/rest in a rendered score.
 *
 * @param {Object} visualObj
 * @param {HTMLElement} content
 * @return {Object|null}
 */
export const firstBoxForScore = (visualObj, content) => {
    const boxes = [];
    getSelectables(visualObj).forEach((item) => {
        const box = boxForSelectable(item, content);
        if (box) {
            boxes.push(box);
        }
    });
    return firstBox(boxes);
};

/**
 * Returns the box for the first note/rest in a teacher-defined region.
 *
 * @param {Object} visualObj
 * @param {Object} region
 * @param {HTMLElement} content
 * @return {Object|null}
 */
export const firstBoxForRegion = (visualObj, region, content) => {
    if (!region) {
        return null;
    }
    if (region.type === 'measure' || (region.fromMeasure !== null && region.fromMeasure !== undefined)) {
        const from = parseInt(region.fromMeasure, 10) || 1;
        const to = parseInt(region.toMeasure, 10) || from;
        const boxes = [];
        getSelectables(visualObj).forEach((item) => {
            const info = targetFromSelectable(item);
            if (info.measure === null || info.measure === undefined) {
                return;
            }
            const measure = (parseInt(info.measure, 10) || 0) + 1;
            if (measure < from || measure > to) {
                return;
            }
            const box = boxForSelectable(item, content);
            if (box) {
                boxes.push(box);
            }
        });
        return firstBox(boxes);
    }
    const boxes = [];
    (region.targets || []).forEach((target) => {
        resolveTarget(visualObj, target).forEach((item) => {
            const box = boxForSelectable(item, content);
            if (box) {
                boxes.push(box);
            }
        });
    });
    return firstBox(boxes);
};
/**
 * Returns the union box of all notes/rests in a rendered score.
 *
 * @param {Object} visualObj
 * @param {HTMLElement} content
 * @return {Object|null}
 */
export const scoreBounds = (visualObj, content) => {
    let box = null;
    getSelectables(visualObj).forEach((item) => {
        const itemBox = boxForSelectable(item, content);
        if (!itemBox) {
            return;
        }
        if (!box) {
            box = Object.assign({}, itemBox);
            return;
        }
        const right = Math.max(box.x + box.width, itemBox.x + itemBox.width);
        const bottom = Math.max(box.y + box.height, itemBox.y + itemBox.height);
        box.x = Math.min(box.x, itemBox.x);
        box.y = Math.min(box.y, itemBox.y);
        box.width = right - box.x;
        box.height = bottom - box.y;
    });
    return box;
};
/**
 * Groups boxes into one segment per rendered system/line.
 *
 * @param {Object} visualObj
 * @param {Array} selectables
 * @param {HTMLElement} content
 * @return {Array} Array of {line, box}
 */
const segmentsFromSelectables = (visualObj, selectables, content) => {
    const groups = {};
    const seen = [];
    selectables.forEach((item) => {
        if (!item || seen.indexOf(item) !== -1) {
            return;
        }
        seen.push(item);
        const info = targetFromSelectable(item);
        const box = boxForSelectable(item, content);
        if (!box) {
            return;
        }
        const line = info.line === null || info.line === undefined ? '0' : String(info.line);
        if (!groups[line]) {
            groups[line] = Object.assign({}, box);
            return;
        }
        const right = Math.max(groups[line].x + groups[line].width, box.x + box.width);
        const bottom = Math.max(groups[line].y + groups[line].height, box.y + box.height);
        groups[line].x = Math.min(groups[line].x, box.x);
        groups[line].y = Math.min(groups[line].y, box.y);
        groups[line].width = right - groups[line].x;
        groups[line].height = bottom - groups[line].y;
    });
    return Object.keys(groups)
        .sort((a, b) => (parseInt(a, 10) || 0) - (parseInt(b, 10) || 0))
        .map((line) => ({line: line, box: groups[line]}));
};

/**
 * Returns one bracket segment per system for a teacher-defined region.
 *
 * @param {Object} visualObj
 * @param {Object} region
 * @param {HTMLElement} content
 * @return {Array} Array of {line, box}
 */
export const segmentsForRegion = (visualObj, region, content) => {
    if (!region) {
        return [];
    }
    if (region.type === 'measure' || (region.fromMeasure !== null && region.fromMeasure !== undefined)) {
        const from = parseInt(region.fromMeasure, 10) || 1;
        const to = parseInt(region.toMeasure, 10) || from;
        const selectables = getSelectables(visualObj).filter((item) => {
            const info = targetFromSelectable(item);
            if (info.measure === null || info.measure === undefined) {
                return false;
            }
            const measure = (parseInt(info.measure, 10) || 0) + 1;
            return measure >= from && measure <= to;
        });
        return segmentsFromSelectables(visualObj, selectables, content);
    }
    const selectables = [];
    (region.targets || []).forEach((target) => {
        resolveTarget(visualObj, target).forEach((item) => {
            selectables.push(item);
        });
    });
    return segmentsFromSelectables(visualObj, selectables, content);
};

/**
 * Returns one bracket segment per system for an entire score excerpt.
 *
 * @param {Object} visualObj
 * @param {HTMLElement} content
 * @return {Array} Array of {line, box}
 */
export const segmentsForScore = (visualObj, content) => {
    return segmentsFromSelectables(visualObj, getSelectables(visualObj), content);
};
/**
 * Returns audio events for exactly the selected score targets.
 *
 * Selected notes are played in their original order. Timing gaps between them
 * are removed, while their written durations are preserved. Notes/chords that
 * start together are played together.
 *
 * @param {Object} visualObj
 * @param {Array} targets
 * @return {Object} {events, tempo}
 */
export const audioEventsForTargets = (visualObj, targets) => {
    if (!visualObj || typeof visualObj.setUpAudio !== 'function' || !Array.isArray(targets)) {
        return {events: [], tempo: 90};
    }
    let sequence = null;
    try {
        sequence = visualObj.setUpAudio({});
    } catch (error) {
        return {events: [], tempo: 90};
    }
    if (!sequence || !Array.isArray(sequence.tracks)) {
        return {events: [], tempo: sequence && sequence.tempo ? sequence.tempo : 90};
    }

    const targetKeys = new Set();
    targets.forEach((target) => {
        if (target && typeof target.startChar === 'number' && target.startChar >= 0) {
            targetKeys.add(target.startChar + ':' + (target.endChar !== undefined ? target.endChar : ''));
        }
    });
    if (!targetKeys.size) {
        return {events: [], tempo: sequence.tempo || 90};
    }

    const notes = [];
    const seen = new Set();
    sequence.tracks.forEach((track, trackIndex) => {
        (track || []).forEach((note) => {
            if (!note || note.cmd !== 'note' || typeof note.pitch !== 'number') {
                return;
            }
            const key = note.startChar + ':' + (note.endChar !== undefined ? note.endChar : '');
            if (!targetKeys.has(key)) {
                return;
            }
            const noteKey = trackIndex + ':' + key + ':' + note.pitch + ':' + note.start;
            if (seen.has(noteKey)) {
                return;
            }
            seen.add(noteKey);
            notes.push(note);
        });
    });
    if (!notes.length) {
        return {events: [], tempo: sequence.tempo || 90};
    }

    const groups = new Map();
    notes.forEach((note) => {
        const start = parseFloat(note.start) || 0;
        const key = start.toFixed(4);
        let group = groups.get(key);
        if (!group) {
            group = {start: start, midis: [], duration: 0, velocity: 0.8};
            groups.set(key, group);
        }
        if (group.midis.indexOf(note.pitch) === -1) {
            group.midis.push(note.pitch);
        }
        group.duration = Math.max(group.duration, parseFloat(note.duration) || 0);
        if (typeof note.volume === 'number') {
            group.velocity = Math.max(group.velocity, Math.min(1, note.volume / 127));
        }
    });

    const sorted = Array.from(groups.values()).sort((a, b) => a.start - b.start);
    let cursor = 0;
    const events = sorted.map((group) => {
        const duration = group.duration * 4;
        const event = {
            midi: group.midis,
            onset: cursor,
            duration: duration,
            velocity: group.velocity,
        };
        cursor += duration;
        return event;
    });
    return {events: events, tempo: sequence.tempo || 90};
};

/**
 * Returns audio events for a configured score region.
 *
 * Measure regions use the measure-range playback. Note/chord regions play only
 * the selected notes, with gaps shortened.
 *
 * @param {Object} visualObj
 * @param {Object} region
 * @return {Object} {events, tempo}
 */
export const audioEventsForRegion = (visualObj, region) => {
    if (!region) {
        return {events: [], tempo: 90};
    }
    if (region.type === 'measure' || (region.fromMeasure !== null && region.fromMeasure !== undefined)) {
        const from = parseInt(region.fromMeasure, 10) || 1;
        const to = parseInt(region.toMeasure, 10) || from;
        return audioEventsForMeasures(visualObj, from, to);
    }
    return audioEventsForTargets(visualObj, region.targets || []);
};
export default {
    renderScore,
    getSelectables,
    targetFromSelectable,
    resolveTarget,
    boxForSelectable,
    boxForTargets,
    clearHighlights,
    drawMarks,
    makeSelectablesInert,
    selectableFromElement,
    describeTarget,
    audioEventsFromTune,
    audioEventsForMeasures,
    audioEventsForTargets,
    audioEventsForRegion,
    totalMeasures,
    measureBoxes,
    boxForRegion,
    firstBoxForScore,
    firstBoxForRegion,
    scoreBounds,
    segmentsForRegion,
    segmentsForScore,
};
