define(['qtype_musictheory/scorecommon', 'qtype_musictheory/audio'], function(scorecommon, audio) {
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
 * Teacher editor for score-matching questions.
 *
 * @module     qtype_musictheory/scorematcheditor
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */




const REGION_COLORS = ['#0d6efd', '#6f42c1', '#198754', '#fd7e14', '#dc3545', '#0dcaf0'];

let nextId = 0;

/**
 * Returns a new unique id.
 *
 * @param {String} prefix
 * @return {String}
 */
const newId = (prefix) => {
    nextId++;
    return prefix + '-' + Date.now() + '-' + nextId;
};

/**
 * Returns a label for an index.
 *
 * @param {Number} index
 * @return {String}
 */
const labelForIndex = (index) => {
    const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    return index < letters.length ? letters[index] : 'R' + (index + 1);
};

/**
 * Whether two boxes overlap.
 *
 * @param {Object} a
 * @param {Object} b
 * @return {Boolean}
 */
const overlaps = (a, b) => !(a.x + a.width <= b.x || b.x + b.width <= a.x ||
        a.y + a.height <= b.y || b.y + b.height <= a.y);

/**
 * Whether a rectangle overlaps any rectangle in a list.
 *
 * @param {Array} boxes
 * @param {Object} rect
 * @return {Boolean}
 */
const collides = (boxes, rect) => boxes.some((box) => overlaps(rect, box));

/**
 * Creates a button.
 *
 * @param {String} label
 * @param {String} className
 * @param {Function} handler
 * @return {HTMLButtonElement}
 */
const makeButton = (label, className, handler) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = className;
    button.textContent = label;
    button.addEventListener('click', handler);
    return button;
};

/**
 * Creates a labelled field.
 *
 * @param {String} labelText
 * @param {HTMLElement} control
 * @return {HTMLElement}
 */
const field = (labelText, control) => {
    const wrapper = document.createElement('label');
    wrapper.className = 'musictheory-scorematcheditor-field';
    const label = document.createElement('span');
    label.className = 'musictheory-scorematcheditor-label';
    label.textContent = labelText;
    wrapper.appendChild(label);
    wrapper.appendChild(control);
    return wrapper;
};

/**
 * Normalises stored configuration.
 *
 * @param {Object} raw
 * @param {String} fallbackScore
 * @return {Object}
 */
const normaliseData = (raw, fallbackScore) => {
    const data = raw && typeof raw === 'object' ? raw : {};
    const regions = Array.isArray(data.regions) ? data.regions.map((region, index) => ({
        id: String(region.id || newId('region')),
        label: String(region.label || labelForIndex(index)),
        type: region.type === 'targets' ? 'targets' : 'measure',
        fromMeasure: region.fromMeasure ? parseInt(region.fromMeasure, 10) : null,
        toMeasure: region.toMeasure ? parseInt(region.toMeasure, 10) : null,
        targets: Array.isArray(region.targets) ? region.targets : [],
    })) : [];
    const options = Array.isArray(data.options) ? data.options.map((option, index) => ({
        id: String(option.id || newId('option')),
        label: String(option.label || labelForIndex(index)),
        abc: String(option.abc || ''),
    })) : [];
    const prompts = Array.isArray(data.prompts) ? data.prompts.map((prompt, index) => {
        const audio = prompt.audio && typeof prompt.audio === 'object' ? prompt.audio : {};
        audio.fromMeasure = parseInt(audio.fromMeasure, 10) || 1;
        audio.toMeasure = parseInt(audio.toMeasure, 10) || audio.fromMeasure;
        audio.mode = audio.mode === 'region' ? 'region' : 'measure';
        audio.regionId = audio.regionId ? String(audio.regionId) : '';
        return {
            id: String(prompt.id || newId('prompt')),
            label: String(prompt.label || ('Clip ' + (index + 1))),
            audio: audio,
            correct: Array.isArray(prompt.correct) ? prompt.correct.map(String) : [],
        };
    }) : [];
    const shufflePromptsExplicit = !!data.shufflePromptsExplicit;
    const shuffleOptionsExplicit = !!data.shuffleOptionsExplicit;
    return {
        mode: data.mode === 'score-options' ? 'score-options' : 'single-score',
        score: String(data.score || fallbackScore || ''),
        regions: regions,
        options: options,
        prompts: prompts,
        shufflePrompts: shufflePromptsExplicit ? !!data.shufflePrompts : true,
        shuffleOptions: shuffleOptionsExplicit ? !!data.shuffleOptions : true,
        shufflePromptsExplicit: shufflePromptsExplicit,
        shuffleOptionsExplicit: shuffleOptionsExplicit,
    };
};

/**
 * Initialises the score-matching editor.
 *
 * @param {String|HTMLElement} containerOrId
 */
const init = (containerOrId) => {
    const container = typeof containerOrId === 'string'
            ? document.getElementById(containerOrId)
            : containerOrId;
    if (!container) {
        return;
    }
    if (container.dataset.musictheoryScorematchEditorInit === '1' &&
            container.querySelector('.musictheory-scorematcheditor-card')) {
        return;
    }
    container.dataset.musictheoryScorematchEditorInit = '1';

    let params = {};
    try {
        params = container.dataset.musictheoryParams
                ? JSON.parse(container.dataset.musictheoryParams)
                : {};
    } catch (error) {
        params = {};
    }

    const modeField = document.getElementById(params.modefieldid || 'id_musictheory_scorematchmode');
    const abcField = document.getElementById(params.abcfieldid || 'id_musictheory_scorematchabc');
    const dataField = document.getElementById(params.datafieldid || 'id_musictheory_scorematchdata');
    if (!modeField || !abcField || !dataField) {
        return;
    }

    let data = normaliseData((() => {
        try {
            return dataField.value ? JSON.parse(dataField.value) : null;
        } catch (error) {
            return null;
        }
    })(), abcField.value);
    if (dataField.value) {
        data.mode = data.mode === 'score-options' ? 'score-options' : 'single-score';
        modeField.value = data.mode;
    } else if (!modeField.value) {
        modeField.value = data.mode;
    } else {
        data.mode = modeField.value === 'score-options' ? 'score-options' : 'single-score';
    }
    if (!abcField.value && data.score) {
        abcField.value = data.score;
    }
    const abcItem = abcField.closest('.fitem') || abcField.parentNode;
    const syncAbcVisibility = () => {
        if (abcItem) {
            abcItem.style.display = data.mode === 'score-options' ? 'none' : '';
        }
    };
    syncAbcVisibility();

    let visualObj = null;
    let scoreParts = null;
    let optionParts = {};
    let pendingRegionTargets = [];
    let pendingHighlightNodes = [];
    let finishRegionButton = null;
    let addingTargets = false;
    let scoreResizeObserver = null;
    let drawTimer = null;

    const card = document.createElement('div');
    card.className = 'musictheory-scorematcheditor-card musictheory-student-card';
    container.innerHTML = '';
    container.appendChild(card);

    const instructions = document.createElement('div');
    instructions.className = 'musictheory-scorematcheditor-instructions';
    instructions.textContent = params.strinstructions || '';
    card.appendChild(instructions);

    const toolbar = document.createElement('div');
    toolbar.className = 'musictheory-scorematcheditor-toolbar';
    card.appendChild(toolbar);

    const status = document.createElement('div');
    status.className = 'musictheory-scorematcheditor-status';
    card.appendChild(status);

    const scoreHost = document.createElement('div');
    scoreHost.className = 'musictheory-scorematcheditor-score';
    card.appendChild(scoreHost);

    const regionsPanel = document.createElement('div');
    regionsPanel.className = 'musictheory-scorematcheditor-panel';
    card.appendChild(regionsPanel);

    const optionsPanel = document.createElement('div');
    optionsPanel.className = 'musictheory-scorematcheditor-panel';
    card.appendChild(optionsPanel);

    const promptsPanel = document.createElement('div');
    promptsPanel.className = 'musictheory-scorematcheditor-panel';
    card.appendChild(promptsPanel);

    const updateData = () => {
        data.mode = modeField.value === 'score-options' ? 'score-options' : 'single-score';
        if (data.mode === 'single-score') {
            data.score = abcField.value;
        }
        dataField.value = JSON.stringify(data);
    };

    const promptVisual = (prompt) => {
        if (data.mode === 'score-options') {
            const option = optionParts[String(prompt.audio.optionId || '')];
            return option ? option.visualObj : null;
        }
        return visualObj;
    };

    const playbackForPrompt = (prompt) => {
        const tmpVisual = promptVisual(prompt);
        if (!tmpVisual) {
            return {events: [], tempo: 90};
        }
        if (data.mode === 'single-score' && prompt.audio.mode === 'region') {
            const region = data.regions.find((item) => item.id === String(prompt.audio.regionId || ''));
            if (!region) {
                return {events: [], tempo: 90};
            }
            return scorecommon.audioEventsForRegion(tmpVisual, region);
        }
        const from = parseInt(prompt.audio.fromMeasure, 10) || 1;
        const to = parseInt(prompt.audio.toMeasure, 10) || from;
        return scorecommon.audioEventsForMeasures(tmpVisual, from, to);
    };

    const computePromptEvents = () => {
        data.prompts.forEach((prompt) => {
            prompt.audioEvents = playbackForPrompt(prompt).events;
        });
        updateData();
    };

    const drawRegions = () => {
        if (!visualObj || !scoreParts) {
            return;
        }
        scoreParts.overlay.innerHTML = '';
        if (data.mode !== 'single-score') {
            return;
        }
        const placed = [];
        data.regions.forEach((region, index) => {
            const segments = scorecommon.segmentsForRegion(visualObj, region, scoreParts.content);
            segments.forEach((segment, segmentIndex) => {
                const width = Math.max(24, segment.box.width);
                const height = 30;
                const x = segment.box.x;
                let y = Math.max(2, segment.box.y - 32);
                let guard = 0;
                while (collides(placed, {x: x, y: y, width: width, height: height}) && guard < 10) {
                    y = Math.max(2, y - height - 4);
                    guard++;
                }
                const marker = document.createElement('div');
                marker.className = 'musictheory-scorematcheditor-region';
                marker.style.setProperty('--region-color', REGION_COLORS[index % REGION_COLORS.length]);
                marker.style.left = x + 'px';
                marker.style.top = y + 'px';
                marker.style.width = width + 'px';
                if (segmentIndex === 0) {
                    const label = document.createElement('span');
                    label.className = 'musictheory-scorematcheditor-region-label';
                    label.textContent = region.label;
                    marker.appendChild(label);
                }
                const bracket = document.createElement('span');
                bracket.className = 'musictheory-scorematcheditor-region-bracket';
                marker.appendChild(bracket);
                placed.push({x: x, y: y, width: width, height: height});
                scoreParts.overlay.appendChild(marker);
            });
        });
        if (addingTargets) {
            refreshPendingHighlights();
            updatePendingStatus();
        }
    };

    const scheduleDrawRegions = () => {
        if (drawTimer !== null) {
            window.clearTimeout(drawTimer);
        }
        drawTimer = window.setTimeout(() => {
            drawTimer = null;
            drawRegions();
        }, 60);
    };
    const playPrompt = (prompt) => {
        const playback = playbackForPrompt(prompt);
        if (!playback.events.length) {
            return;
        }
        audio.resume();
        audio.play(playback.events, {
            tempo: playback.tempo || 90,
            instrument: 'piano',
        });
    };

    const targetKey = (target) => [
        target.startChar,
        target.endChar,
        target.kind,
        target.line,
        target.measure,
        target.voice,
        target.noteIndex,
        target.pitchValue,
    ].join(':');

    const clearPendingHighlights = () => {
        pendingHighlightNodes.forEach((node) => {
            node.classList.remove('musictheory-scorematcheditor-pending-target');
        });
        pendingHighlightNodes = [];
    };

    const refreshPendingHighlights = () => {
        clearPendingHighlights();
        if (!visualObj || !addingTargets) {
            return;
        }
        pendingRegionTargets.forEach((target) => {
            scorecommon.resolveTarget(visualObj, target).forEach((item) => {
                if (item.svgEl && pendingHighlightNodes.indexOf(item.svgEl) === -1) {
                    item.svgEl.classList.add('musictheory-scorematcheditor-pending-target');
                    pendingHighlightNodes.push(item.svgEl);
                }
            });
        });
    };

    const updatePendingStatus = () => {
        if (!addingTargets) {
            status.textContent = '';
            if (finishRegionButton) {
                finishRegionButton.disabled = true;
            }
            return;
        }
        status.textContent = (params.strpendingregion || '') + ' (' + pendingRegionTargets.length + ')';
        if (finishRegionButton) {
            finishRegionButton.disabled = pendingRegionTargets.length === 0;
        }
    };
    const handleScoreClick = (...args) => {
        if (!addingTargets || !visualObj) {
            return;
        }
        const abcelem = args[0] || {};
        const classes = args[2] || '';
        const analysis = args[3] || {};
        const clickEvent = args[5];
        const targetElement = analysis.selectableElement || (clickEvent && clickEvent.target);
        const selectable = targetElement ? scorecommon.selectableFromElement(visualObj, targetElement) : null;
        const pitches = Array.isArray(abcelem.pitches) ? abcelem.pitches : [];
        const pitch = pitches.length ? pitches[0] : null;
        const noteIndex = (classes.match(/abcjs-n(\d+)/) || [])[1] || null;
        const target = selectable ? scorecommon.targetFromSelectable(selectable) : {
            startChar: typeof abcelem.startChar === 'number' ? abcelem.startChar : -1,
            endChar: typeof abcelem.endChar === 'number' ? abcelem.endChar : -1,
            kind: abcelem.el_type === 'rest' ? 'rest' : 'note',
            pitch: pitch ? (pitch.name || pitch.pitch || null) : null,
            pitchValue: pitch && typeof pitch.pitch === 'number' ? pitch.pitch : null,
            line: analysis.line !== undefined ? String(analysis.line) : (classes.match(/abcjs-l(\d+)/) || [])[1] || null,
            measure: analysis.measure !== undefined ? String(analysis.measure) : (classes.match(/abcjs-mm(\d+)/) || [])[1] || null,
            voice: analysis.voice !== undefined ? String(analysis.voice) : (classes.match(/abcjs-v(\d+)/) || [])[1] || null,
            noteIndex: noteIndex,
            duration: abcelem.duration || null,
        };
        const key = targetKey(target);
        const existing = pendingRegionTargets.findIndex((item) => targetKey(item) === key);
        if (existing === -1) {
            pendingRegionTargets.push(target);
        } else {
            pendingRegionTargets.splice(existing, 1);
        }
        refreshPendingHighlights();
        updatePendingStatus();
    };

    const renderScoreArea = () => {
        clearPendingHighlights();
        visualObj = null;
        scoreParts = null;
        scoreHost.innerHTML = '';
        if (scoreResizeObserver) {
            scoreResizeObserver.disconnect();
            scoreResizeObserver = null;
        }
        if (data.mode !== 'single-score') {
            return;
        }
        scoreParts = scorecommon.renderScore(scoreHost, abcField.value, {
            errorText: params.strabcerror || '',
            clickListener: handleScoreClick,
            selectionColor: '#0d6efd',
        });
        visualObj = scoreParts ? scoreParts.visualObj : null;
        if (visualObj) {
            scorecommon.makeSelectablesInert(visualObj);
        }
        drawRegions();
        refreshPendingHighlights();
        updatePendingStatus();
        if (scoreResizeObserver) {
            scoreResizeObserver.disconnect();
            scoreResizeObserver = null;
        }
        if (scoreParts && typeof window.ResizeObserver === 'function') {
            scoreResizeObserver = new window.ResizeObserver(scheduleDrawRegions);
            scoreResizeObserver.observe(scoreParts.content);
        }
    };

    const renderOptions = () => {
        optionsPanel.innerHTML = '';
        if (data.mode !== 'score-options') {
            return;
        }
        optionParts = {};
        const title = document.createElement('div');
        title.className = 'musictheory-scorematcheditor-section-title';
        title.textContent = params.stroptions || 'Score options';
        optionsPanel.appendChild(title);
        optionsPanel.appendChild(makeButton(params.straddoption || 'Add score option',
                'btn btn-outline-secondary btn-sm', () => {
                    const index = data.options.length;
                    data.options.push({
                        id: newId('option'),
                        label: labelForIndex(index),
                        abc: '',
                    });
                    updateData();
                    refresh();
                }));

        data.options.forEach((option, index) => {
            const optionCard = document.createElement('div');
            optionCard.className = 'musictheory-scorematcheditor-option';
            const header = document.createElement('div');
            header.className = 'musictheory-scorematcheditor-row';
            const label = document.createElement('input');
            label.type = 'text';
            label.className = 'form-control form-control-sm';
            label.value = option.label;
            label.addEventListener('input', () => {
                option.label = label.value;
                updateData();
            });
            header.appendChild(field(params.strlabel || 'Label', label));
            header.appendChild(makeButton(params.strdelete || 'Delete',
                    'btn btn-outline-danger btn-sm', () => {
                        data.options.splice(index, 1);
                        updateData();
                        refresh();
                    }));
            optionCard.appendChild(header);

            const abc = document.createElement('textarea');
            abc.className = 'form-control form-control-sm';
            abc.rows = 4;
            abc.value = option.abc;
            abc.addEventListener('change', () => {
                option.abc = abc.value;
                updateData();
                refresh();
            });
            optionCard.appendChild(field(params.stroptionabc || 'Score option ABC', abc));

            const preview = document.createElement('div');
            preview.className = 'musictheory-scorematcheditor-option-preview';
            optionCard.appendChild(preview);
            const parts = scorecommon.renderScore(preview, option.abc || '', {
                errorText: params.strabcerror || '',
                clickListener: null,
            });
            optionParts[option.id] = parts || {visualObj: null};
            optionsPanel.appendChild(optionCard);
        });
    };

    const renderRegions = () => {
        regionsPanel.innerHTML = '';
        finishRegionButton = null;
        if (data.mode !== 'single-score') {
            return;
        }
        const title = document.createElement('div');
        title.className = 'musictheory-scorematcheditor-section-title';
        title.textContent = params.strregions || 'Score regions';
        regionsPanel.appendChild(title);

        const addRow = document.createElement('div');
        addRow.className = 'musictheory-scorematcheditor-row';
        const from = document.createElement('input');
        from.type = 'number';
        from.min = '1';
        from.className = 'form-control form-control-sm';
        from.placeholder = params.strfrom || 'From';
        const to = document.createElement('input');
        to.type = 'number';
        to.min = '1';
        to.className = 'form-control form-control-sm';
        to.placeholder = params.strto || 'To';
        addRow.appendChild(field(params.strfrom || 'From', from));
        addRow.appendChild(field(params.strto || 'To', to));
        addRow.appendChild(makeButton(params.straddregion || 'Add measure region',
                'btn btn-outline-secondary btn-sm', () => {
                    const fromValue = parseInt(from.value, 10) || 0;
                    const toValue = parseInt(to.value, 10) || 0;
                    if (fromValue < 1 || toValue < fromValue) {
                        return;
                    }
                    data.regions.push({
                        id: newId('region'),
                        label: labelForIndex(data.regions.length),
                        type: 'measure',
                        fromMeasure: fromValue,
                        toMeasure: toValue,
                        targets: [],
                    });
                    updateData();
                    refresh();
                }));
        addRow.appendChild(makeButton(params.strregiontargets || 'Add note/chord region',
                'btn btn-outline-secondary btn-sm', () => {
                    addingTargets = true;
                    pendingRegionTargets = [];
                    refresh();
                    updatePendingStatus();
                }));
        if (addingTargets) {
            finishRegionButton = makeButton(params.strfinishregion || 'Finish region',
                    'btn btn-success btn-sm', () => {
                        if (!pendingRegionTargets.length) {
                            return;
                        }
                        data.regions.push({
                            id: newId('region'),
                            label: labelForIndex(data.regions.length),
                            type: 'targets',
                            fromMeasure: null,
                            toMeasure: null,
                            targets: pendingRegionTargets.slice(),
                        });
                        clearPendingHighlights();
                        pendingRegionTargets = [];
                        addingTargets = false;
                        finishRegionButton = null;
                        status.textContent = '';
                        updateData();
                        refresh();
                    });
            finishRegionButton.disabled = pendingRegionTargets.length === 0;
            addRow.appendChild(finishRegionButton);
            addRow.appendChild(makeButton(params.strcancel || 'Cancel',
                    'btn btn-outline-secondary btn-sm', () => {
                        clearPendingHighlights();
                        pendingRegionTargets = [];
                        addingTargets = false;
                        finishRegionButton = null;
                        status.textContent = '';
                        refresh();
                    }));
        }
        regionsPanel.appendChild(addRow);

        data.regions.forEach((region, index) => {
            const row = document.createElement('div');
            row.className = 'musictheory-scorematcheditor-row';
            const label = document.createElement('input');
            label.type = 'text';
            label.className = 'form-control form-control-sm';
            label.value = region.label;
            label.addEventListener('input', () => {
                region.label = label.value;
                updateData();
            });
            row.appendChild(field(params.strlabel || 'Label', label));
            const description = document.createElement('span');
            description.className = 'musictheory-scorematcheditor-description';
            if (region.type === 'measure') {
                description.textContent = 'm' + region.fromMeasure + '-' + region.toMeasure;
            } else {
                description.textContent = region.targets.length + ' target(s)';
            }
            row.appendChild(description);
            row.appendChild(makeButton(params.strdelete || 'Delete',
                    'btn btn-outline-danger btn-sm', () => {
                        data.regions.splice(index, 1);
                        updateData();
                        refresh();
                    }));
            regionsPanel.appendChild(row);
        });
    };

    const renderPrompts = () => {
        promptsPanel.innerHTML = '';
        const title = document.createElement('div');
        title.className = 'musictheory-scorematcheditor-section-title';
        title.textContent = params.strprompts || 'Audio clips';
        promptsPanel.appendChild(title);
        promptsPanel.appendChild(makeButton(params.straddprompt || 'Add audio clip',
                'btn btn-outline-secondary btn-sm', () => {
                    data.prompts.push({
                        id: newId('prompt'),
                        label: (params.strclip || 'Clip') + ' ' + (data.prompts.length + 1),
                        audio: {mode: 'measure', regionId: '', fromMeasure: 1, toMeasure: 1},
                        correct: [],
                    });
                    updateData();
                    refresh();
                }));

        data.prompts.forEach((prompt, index) => {
            const promptCard = document.createElement('div');
            promptCard.className = 'musictheory-scorematcheditor-prompt';
            const header = document.createElement('div');
            header.className = 'musictheory-scorematcheditor-row';
            const label = document.createElement('input');
            label.type = 'text';
            label.className = 'form-control form-control-sm';
            label.value = prompt.label;
            label.addEventListener('input', () => {
                prompt.label = label.value;
                updateData();
            });
            header.appendChild(field(params.strclip || 'Clip', label));
            header.appendChild(makeButton(params.strplay || 'Play',
                    'btn btn-outline-primary btn-sm', () => playPrompt(prompt)));
            header.appendChild(makeButton(params.strstop || 'Stop',
                    'btn btn-outline-secondary btn-sm', () => audio.stop()));
            header.appendChild(makeButton(params.strdelete || 'Delete',
                    'btn btn-outline-danger btn-sm', () => {
                        data.prompts.splice(index, 1);
                        updateData();
                        refresh();
                    }));
            promptCard.appendChild(header);

            const audioRow = document.createElement('div');
            audioRow.className = 'musictheory-scorematcheditor-row';
            if (data.mode === 'score-options') {
                const select = document.createElement('select');
                select.className = 'form-select form-select-sm';
                const empty = document.createElement('option');
                empty.value = '';
                empty.textContent = params.straudio || 'Audio source';
                select.appendChild(empty);
                data.options.forEach((option) => {
                    const opt = document.createElement('option');
                    opt.value = option.id;
                    opt.textContent = option.label;
                    select.appendChild(opt);
                });
                select.value = prompt.audio.optionId || '';
                select.addEventListener('change', () => {
                    prompt.audio.optionId = select.value;
                    computePromptEvents();
                });
                audioRow.appendChild(field(params.straudio || 'Audio source', select));
            } else {
                const sourceMode = document.createElement('select');
                sourceMode.className = 'form-select form-select-sm';
                [['measure', params.strsourcemeasure || 'Measure range'],
                    ['region', params.strsourceregion || 'Score region']].forEach(([value, label]) => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = label;
                    sourceMode.appendChild(option);
                });
                sourceMode.value = prompt.audio.mode === 'region' ? 'region' : 'measure';
                sourceMode.addEventListener('change', () => {
                    prompt.audio.mode = sourceMode.value;
                    if (sourceMode.value === 'region' && !prompt.audio.regionId && data.regions.length) {
                        prompt.audio.regionId = data.regions[0].id;
                    }
                    updateData();
                    renderPrompts();
                    computePromptEvents();
                });
                audioRow.appendChild(field(params.strsourcemode || 'Audio source', sourceMode));
                if (sourceMode.value === 'region') {
                    if (!prompt.audio.regionId && data.regions.length) {
                        prompt.audio.regionId = data.regions[0].id;
                        updateData();
                    }
                    const regionSelect = document.createElement('select');
                    regionSelect.className = 'form-select form-select-sm';
                    data.regions.forEach((region) => {
                        const option = document.createElement('option');
                        option.value = region.id;
                        option.textContent = region.label;
                        regionSelect.appendChild(option);
                    });
                    regionSelect.value = prompt.audio.regionId || '';
                    regionSelect.addEventListener('change', () => {
                        prompt.audio.regionId = regionSelect.value;
                        computePromptEvents();
                    });
                    audioRow.appendChild(field(params.strregion || 'Region', regionSelect));
                } else {
                    const from = document.createElement('input');
                    from.type = 'number';
                    from.min = '1';
                    from.className = 'form-control form-control-sm';
                    from.value = prompt.audio.fromMeasure || 1;
                    from.addEventListener('input', () => {
                        prompt.audio.fromMeasure = parseInt(from.value, 10) || 1;
                        computePromptEvents();
                    });
                    audioRow.appendChild(field(params.strfrom || 'From', from));
                    const to = document.createElement('input');
                    to.type = 'number';
                    to.min = '1';
                    to.className = 'form-control form-control-sm';
                    to.value = prompt.audio.toMeasure || (prompt.audio.fromMeasure || 1);
                    to.addEventListener('input', () => {
                        prompt.audio.toMeasure = parseInt(to.value, 10) || 1;
                        computePromptEvents();
                    });
                    audioRow.appendChild(field(params.strto || 'To', to));
                }
            }
            promptCard.appendChild(audioRow);

            const correctBox = document.createElement('div');
            correctBox.className = 'musictheory-scorematcheditor-targets';
            const targets = data.mode === 'score-options' ? data.options : data.regions;
            targets.forEach((target) => {
                const wrapper = document.createElement('label');
                wrapper.className = 'form-check form-check-inline';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.className = 'form-check-input';
                checkbox.checked = prompt.correct.indexOf(target.id) !== -1;
                checkbox.addEventListener('change', () => {
                    if (checkbox.checked) {
                        if (prompt.correct.indexOf(target.id) === -1) {
                            prompt.correct.push(target.id);
                        }
                    } else {
                        prompt.correct = prompt.correct.filter((id) => id !== target.id);
                    }
                    updateData();
                });
                const text = document.createElement('span');
                text.className = 'form-check-label';
                text.textContent = target.label;
                wrapper.appendChild(checkbox);
                wrapper.appendChild(text);
                correctBox.appendChild(wrapper);
            });
            promptCard.appendChild(field(params.strcorrecttargets || 'Correct targets', correctBox));
            promptsPanel.appendChild(promptCard);
        });
    };

    const renderShuffle = () => {
        const wrapper = document.createElement('div');
        wrapper.className = 'musictheory-scorematcheditor-shuffle';
        const promptLabel = document.createElement('label');
        promptLabel.className = 'form-check form-check-inline';
        const promptCheck = document.createElement('input');
        promptCheck.type = 'checkbox';
        promptCheck.className = 'form-check-input';
        promptCheck.checked = data.shufflePrompts;
        promptCheck.addEventListener('change', () => {
            data.shufflePrompts = promptCheck.checked;
            data.shufflePromptsExplicit = true;
            updateData();
        });
        const promptText = document.createElement('span');
        promptText.className = 'form-check-label';
        promptText.textContent = params.strshuffleprompts || 'Shuffle clip order';
        promptLabel.appendChild(promptCheck);
        promptLabel.appendChild(promptText);
        wrapper.appendChild(promptLabel);

        const optionLabel = document.createElement('label');
        optionLabel.className = 'form-check form-check-inline';
        const optionCheck = document.createElement('input');
        optionCheck.type = 'checkbox';
        optionCheck.className = 'form-check-input';
        optionCheck.checked = data.shuffleOptions;
        optionCheck.disabled = data.mode !== 'score-options';
        optionCheck.addEventListener('change', () => {
            data.shuffleOptions = optionCheck.checked;
            data.shuffleOptionsExplicit = true;
            updateData();
        });
        const optionText = document.createElement('span');
        optionText.className = 'form-check-label';
        optionText.textContent = params.strshuffleoptions || 'Shuffle score options';
        optionLabel.appendChild(optionCheck);
        optionLabel.appendChild(optionText);
        wrapper.appendChild(optionLabel);
        toolbar.appendChild(wrapper);
    };

    const refresh = () => {
        updateData();
        renderRegions();
        renderOptions();
        computePromptEvents();
        renderPrompts();
        renderToolbar();
        drawRegions();
    };

    const renderToolbar = () => {
        toolbar.innerHTML = '';
        toolbar.appendChild(makeButton(params.strrender || 'Render score',
                'btn btn-secondary btn-sm', () => {
                    renderScoreArea();
                    refresh();
                }));
        toolbar.appendChild(makeButton(params.strstop || 'Stop',
                'btn btn-outline-secondary btn-sm', () => audio.stop()));
        renderShuffle();
    };

    modeField.addEventListener('change', () => {
        data.mode = modeField.value === 'score-options' ? 'score-options' : 'single-score';
        if (data.mode === 'single-score' && !abcField.value && data.score) {
            abcField.value = data.score;
        }
        pendingRegionTargets = [];
        addingTargets = false;
        updateData();
        syncAbcVisibility();
        renderScoreArea();
        refresh();
    });
    abcField.addEventListener('input', () => {
        data.score = abcField.value;
        data.prompts.forEach((prompt) => {
            prompt.audioEvents = [];
        });
        updateData();
    });

    window.addEventListener('resize', scheduleDrawRegions);

    renderToolbar();
    renderScoreArea();
    refresh();
};

/**
 * Re-initialises editors restored from the back-forward cache.
 */
const initAll = () => {
    document.querySelectorAll('.musictheory-scorematcheditor').forEach((container) => {
        if (container.dataset.musictheoryParams) {
            init(container);
        }
    });
};

if (typeof window !== 'undefined') {
    window.addEventListener('pageshow', initAll);
}

return {init};

});
