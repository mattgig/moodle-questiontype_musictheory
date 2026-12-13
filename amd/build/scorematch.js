define(['qtype_musictheory/scorecommon', 'qtype_musictheory/audio', 'qtype_musictheory/playbackicon'], function(scorecommon, audio, playbackicon) {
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
 * Student score-matching view.
 *
 * @module     qtype_musictheory/scorematch
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */





const REGION_COLORS = ['#0d6efd', '#6f42c1', '#198754', '#fd7e14', '#dc3545', '#0dcaf0'];

/**
 * Returns a shuffled copy of an array.
 *
 * @param {Array} values
 * @return {Array}
 */
const shuffle = (values) => {
    const copy = (values || []).slice();
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        const temp = copy[i];
        copy[i] = copy[j];
        copy[j] = temp;
    }
    return copy;
};

/**
 * Initialises the student score-matching view.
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
    if (container.dataset.musictheoryScorematchInit === '1' &&
            container.querySelector('.musictheory-scorematch-card')) {
        return;
    }
    container.dataset.musictheoryScorematchInit = '1';

    let params = {};
    try {
        params = container.dataset.musictheoryParams
                ? JSON.parse(container.dataset.musictheoryParams)
                : {};
    } catch (error) {
        params = {};
    }
    const input = document.getElementById(params.inputname);
    if (!input) {
        return;
    }

    const data = params.data && typeof params.data === 'object' ? params.data : {};
    const mode = data.mode === 'score-options' ? 'score-options' : 'single-score';
    const readonly = !!params.readonly;
    const showcorrect = !!params.showcorrect;
    const regions = Array.isArray(data.regions) ? data.regions : [];
    const options = Array.isArray(data.options) ? data.options : [];
    const prompts = Array.isArray(data.prompts) ? data.prompts : [];
    const replayLimit = parseInt(params.replaylimit, 10) || 0;

    let answers = {};
    try {
        const decoded = params.initialanswer ? JSON.parse(params.initialanswer) : {};
        if (decoded && typeof decoded === 'object' && !Array.isArray(decoded)) {
            Object.keys(decoded).forEach((key) => {
                if (decoded[key] !== null && typeof decoded[key] !== 'object') {
                    answers[key] = String(decoded[key]);
                }
            });
        }
    } catch (error) {
        answers = {};
    }

    const targetLabels = {};
    regions.forEach((region) => {
        targetLabels[String(region.id)] = String(region.label || region.id);
    });
    options.forEach((option) => {
        targetLabels[String(option.id)] = String(option.label || option.id);
    });

    const targetDescriptions = {};
    regions.forEach((region) => {
        const id = String(region.id);
        const label = targetLabels[id] || id;
        if (region.type === 'measure' || (region.fromMeasure !== null && region.fromMeasure !== undefined)) {
            const from = parseInt(region.fromMeasure, 10) || 1;
            const to = parseInt(region.toMeasure, 10) || from;
            targetDescriptions[id] = label + ': m. ' + from + (to !== from ? '-' + to : '');
        } else {
            targetDescriptions[id] = label + ': note/chord';
        }
    });
    options.forEach((option) => {
        targetDescriptions[String(option.id)] = targetLabels[String(option.id)];
    });

    const card = document.createElement('div');
    card.className = 'musictheory-student-card musictheory-scorematch-card';
    container.innerHTML = '';
    container.appendChild(card);

    const header = document.createElement('div');
    header.className = 'musictheory-card-header';
    const questionText = document.getElementById(params.questiontextid);
    if (questionText) {
        header.appendChild(questionText);
    }
    if (header.firstChild) {
        card.appendChild(header);
    }

    const controls = document.createElement('div');
    controls.className = 'musictheory-scorematch-controls';
    card.appendChild(controls);

    const tempoLabel = document.createElement('label');
    tempoLabel.className = 'musictheory-scorematch-control';
    tempoLabel.textContent = params.strtempo || 'Tempo';
    const tempo = document.createElement('input');
    tempo.type = 'range';
    tempo.min = '40';
    tempo.max = '200';
    tempo.step = '5';
    tempo.value = String(params.tempo || 90);
    tempo.className = 'form-range';
    tempoLabel.appendChild(tempo);
    const tempoValue = document.createElement('span');
    tempoValue.textContent = tempo.value + ' ' + (params.strbpm || 'BPM');
    tempoLabel.appendChild(tempoValue);
    tempo.addEventListener('input', () => {
        tempoValue.textContent = tempo.value + ' ' + (params.strbpm || 'BPM');
    });
    controls.appendChild(tempoLabel);

    let instrumentSelect = null;
    if (params.studentinstrument && params.instrumentoptions) {
        const instrumentLabel = document.createElement('label');
        instrumentLabel.className = 'musictheory-scorematch-control';
        instrumentLabel.textContent = params.strinstrument || 'Instrument';
        instrumentSelect = document.createElement('select');
        instrumentSelect.className = 'form-select form-select-sm';
        Object.keys(params.instrumentoptions).forEach((key) => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = params.instrumentoptions[key];
            instrumentSelect.appendChild(option);
        });
        instrumentSelect.value = params.instrument || 'piano';
        instrumentLabel.appendChild(instrumentSelect);
        controls.appendChild(instrumentLabel);
    }
    controls.appendChild((() => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-outline-secondary btn-sm musictheory-scorematch-stop';
        playbackicon.apply(button, 'stop', params.strstop || 'Stop');
        button.addEventListener('click', () => audio.stop());
        return button;
    })());
    const progress = document.createElement('div');
    progress.className = 'musictheory-scorematch-progress';
    controls.appendChild(progress);

    const promptArea = document.createElement('div');
    promptArea.className = 'musictheory-scorematch-prompts';
    card.appendChild(promptArea);

    const scoreArea = document.createElement('div');
    scoreArea.className = 'musictheory-scorematch-scorearea';
    card.appendChild(scoreArea);

    const fallbackArea = document.createElement('div');
    fallbackArea.className = 'musictheory-scorematch-fallback';
    card.appendChild(fallbackArea);

    const feedback = document.createElement('div');
    feedback.className = 'musictheory-scorematch-feedback';
    card.appendChild(feedback);

    const orderedPrompts = data.shufflePrompts ? shuffle(prompts) : prompts.slice();
    const displayPrompts = orderedPrompts.map((prompt, index) => Object.assign({}, prompt, {
        displayLabel: data.shufflePrompts ? ('Clip ' + (index + 1)) : (prompt.label || ('Clip ' + (index + 1))),
    }));
    const displayOptions = mode === 'score-options' && data.shuffleOptions ? shuffle(options) : options.slice();

    const targetColors = {};
    regions.forEach((region, index) => {
        targetColors[String(region.id)] = REGION_COLORS[index % REGION_COLORS.length];
    });
    displayOptions.forEach((option, index) => {
        targetColors[String(option.id)] = REGION_COLORS[index % REGION_COLORS.length];
    });

    const promptEvents = {};
    const replayCounts = {};
    let selectedPromptId = null;
    let targetNodes = {};
    let singleParts = null;
    let singleVisual = null;
    let optionEntries = [];
    let layoutTimer = null;

    const currentInstrument = () => instrumentSelect ? instrumentSelect.value : (params.instrument || 'piano');
    const currentTempo = () => parseInt(tempo.value, 10) || params.tempo || 90;

    const updateInput = () => {
        input.value = JSON.stringify(answers);
    };

    const assignedPromptForTarget = (targetId) => {
        const promptid = Object.keys(answers).find((key) => answers[key] === targetId);
        return promptid || null;
    };

    const promptById = (id) => displayPrompts.find((prompt) => String(prompt.id) === String(id)) || null;

    const promptLabel = (prompt) => prompt.displayLabel || prompt.label || prompt.id;

    const correctTargetsFor = (prompt) => Array.isArray(prompt.correct) ? prompt.correct.map(String) : [];

    const updateTargetText = (targetId) => {
        const nodes = targetNodes[String(targetId)] || [];
        if (!nodes.length) {
            return;
        }
        const promptid = assignedPromptForTarget(String(targetId));
        const prompt = promptid ? promptById(promptid) : null;
        nodes.forEach((node) => {
            const assigned = node.querySelector('.musictheory-scorematch-region-assigned');
            if (assigned) {
                assigned.textContent = prompt ? promptLabel(prompt) : '';
            }
            if (node.classList.contains('musictheory-scorematch-region')) {
                node.classList.toggle('musictheory-scorematch-region-assigned', !!prompt);
                return;
            }
            node.textContent = node.dataset.label || targetDescriptions[String(targetId)] ||
                    targetLabels[String(targetId)] || String(targetId);
            if (prompt) {
                node.textContent += ' - ' + promptLabel(prompt);
            }
        });
    };

    const refreshUi = () => {
        promptArea.querySelectorAll('.musictheory-scorematch-chip').forEach((chip) => {
            const promptid = chip.getAttribute('data-promptid');
            const target = answers[promptid] || '';
            const selected = selectedPromptId === promptid;
            const clipColor = target ? targetColors[target] : '';
            if (clipColor) {
                chip.style.setProperty('--clip-color', clipColor);
            } else {
                chip.style.removeProperty('--clip-color');
            }
            chip.classList.toggle('musictheory-scorematch-chip-assigned', !!target);
            chip.classList.toggle('musictheory-scorematch-chip-selected', selected);
            const assigned = chip.querySelector('.musictheory-scorematch-chip-target');
            if (assigned) {
                if (selected) {
                    assigned.textContent = params.strselected || 'Selected';
                } else if (target) {
                    assigned.textContent = (params.strmatchedto || 'Matched to {$a}')
                            .replace('{$a}', targetLabels[target] || target);
                } else {
                    assigned.textContent = params.strunassigned || 'Unassigned';
                }
            }
            const replay = chip.querySelector('.musictheory-scorematch-replay');
            if (replay) {
                const count = replayCounts[promptid] || 0;
                replay.textContent = (params.strplayed || 'Played') + ': ' + count +
                        (replayLimit > 0 ? ' / ' + replayLimit : '');
            }
            const playButton = chip.querySelector('.musictheory-scorematch-play');
            if (playButton) {
                const count = replayCounts[promptid] || 0;
                playButton.disabled = !(promptEvents[promptid] && promptEvents[promptid].length) ||
                        (replayLimit > 0 && count >= replayLimit);
            }
            if (showcorrect && promptid) {
                const prompt = promptById(promptid);
                const correct = prompt ? correctTargetsFor(prompt) : [];
                chip.classList.toggle('musictheory-scorematch-correct', !!target && correct.indexOf(target) !== -1);
                chip.classList.toggle('musictheory-scorematch-incorrect', !!target && correct.indexOf(target) === -1);
            }
        });
        Object.keys(targetNodes).forEach(updateTargetText);
        const matched = displayPrompts.filter((prompt) => !!answers[String(prompt.id)]).length;
        progress.textContent = matched + ' / ' + displayPrompts.length + ' ' + (params.strmatched || 'matched');
        updateInput();
    };

    const assign = (promptid, targetid) => {
        if (readonly || !promptid || !targetid) {
            return;
        }
        Object.keys(answers).forEach((key) => {
            if (key !== promptid && answers[key] === targetid) {
                delete answers[key];
            }
        });
        answers[promptid] = targetid;
        selectedPromptId = null;
        refreshUi();
        feedback.textContent = '';
    };

    const clearPrompt = (promptid) => {
        if (readonly) {
            return;
        }
        delete answers[promptid];
        selectedPromptId = null;
        refreshUi();
    };

    const playPrompt = (prompt) => {
        const events = promptEvents[String(prompt.id)] || [];
        if (!events.length) {
            return;
        }
        const count = replayCounts[String(prompt.id)] || 0;
        if (replayLimit > 0 && count >= replayLimit) {
            return;
        }
        replayCounts[String(prompt.id)] = count + 1;
        audio.resume();
        audio.play(events, {
            tempo: currentTempo(),
            instrument: currentInstrument(),
        });
        refreshUi();
    };

    const bindTargetEvents = (node, targetid) => {
        node.addEventListener('dragover', (event) => {
            event.preventDefault();
            node.classList.add('musictheory-scorematch-dragover');
        });
        node.addEventListener('dragleave', () => node.classList.remove('musictheory-scorematch-dragover'));
        node.addEventListener('drop', (event) => {
            event.preventDefault();
            node.classList.remove('musictheory-scorematch-dragover');
            const promptid = event.dataTransfer ? event.dataTransfer.getData('text/plain') : '';
            if (promptid) {
                assign(promptid, String(targetid));
            }
        });
        node.addEventListener('click', () => {
            if (selectedPromptId) {
                assign(selectedPromptId, String(targetid));
            }
        });
        node.addEventListener('mouseenter', () => {
            if (selectedPromptId && !readonly) {
                node.classList.add('musictheory-scorematch-region-hover');
            }
        });
        node.addEventListener('mouseleave', () => node.classList.remove('musictheory-scorematch-region-hover'));
        if (readonly) {
            node.disabled = true;
        }
        const id = String(targetid);
        if (!targetNodes[id]) {
            targetNodes[id] = [];
        }
        targetNodes[id].push(node);
    };

    const makeBracketTarget = (targetid, label, color, extraClass, showLabel = true) => {
        const node = document.createElement('button');
        node.type = 'button';
        node.className = 'musictheory-scorematch-region' + (extraClass ? ' ' + extraClass : '');
        node.dataset.targetid = String(targetid);
        node.dataset.label = label;
        node.setAttribute('aria-label', label);
        node.style.setProperty('--region-color', color);
        if (showLabel) {
            const labelEl = document.createElement('span');
            labelEl.className = 'musictheory-scorematch-region-label';
            labelEl.textContent = label;
            const assignedEl = document.createElement('span');
            assignedEl.className = 'musictheory-scorematch-region-assigned';
            node.appendChild(labelEl);
            node.appendChild(assignedEl);
        } else {
            node.classList.add('musictheory-scorematch-region-continuation');
        }
        const bracket = document.createElement('span');
        bracket.className = 'musictheory-scorematch-region-bracket';
        node.appendChild(bracket);
        bindTargetEvents(node, targetid);
        return node;
    };

    const makeFallbackTarget = (targetid, label) => {
        const node = document.createElement('button');
        node.type = 'button';
        node.className = 'musictheory-scorematch-dropfield musictheory-scorematch-dropfield-fallback';
        node.dataset.targetid = String(targetid);
        node.dataset.label = label;
        node.textContent = label;
        bindTargetEvents(node, targetid);
        return node;
    };

    const overlaps = (a, b) => !(a.x + a.width <= b.x || b.x + b.width <= a.x ||
            a.y + a.height <= b.y || b.y + b.height <= a.y);

    const collides = (boxes, rect) => boxes.some((box) => overlaps(rect, box));

    const placeBracket = (node, box, placed) => {
        const width = Math.max(24, box.width);
        const height = 30;
        const x = box.x;
        let y = Math.max(2, box.y - 34);
        let guard = 0;
        while (collides(placed, {x: x, y: y, width: width, height: height}) && guard < 10) {
            y = Math.max(2, y - height - 4);
            guard++;
        }
        node.style.left = x + 'px';
        node.style.top = y + 'px';
        node.style.width = width + 'px';
        placed.push({x: x, y: y, width: width, height: height});
    };
    const layoutSingleBrackets = () => {
        if (!singleParts || !singleVisual) {
            return;
        }
        targetNodes = {};
        singleParts.overlay.innerHTML = '';
        fallbackArea.innerHTML = '';
        const placed = [];
        regions.forEach((region, index) => {
            const id = String(region.id);
            const label = targetLabels[id] || id;
            const segments = scorecommon.segmentsForRegion(singleVisual, region, singleParts.content);
            if (segments.length) {
                segments.forEach((segment, segmentIndex) => {
                    const node = makeBracketTarget(id, label,
                            REGION_COLORS[index % REGION_COLORS.length], '', segmentIndex === 0);
                    singleParts.overlay.appendChild(node);
                    placeBracket(node, segment.box, placed);
                });
            } else {
                fallbackArea.appendChild(makeFallbackTarget(id, targetDescriptions[id] || label));
            }
        });
        refreshUi();
    };

    const layoutOptions = () => {
        targetNodes = {};
        optionEntries.forEach((entry) => {
            if (entry.parts) {
                entry.parts.overlay.innerHTML = '';
            }
            const oldFallback = entry.optionCard.querySelector('.musictheory-scorematch-dropfield-fallback');
            if (oldFallback) {
                oldFallback.remove();
            }
            const segments = entry.parts
                    ? scorecommon.segmentsForScore(entry.parts.visualObj, entry.parts.content) : [];
            if (segments.length) {
                const placed = [];
                segments.forEach((segment, segmentIndex) => {
                    const node = makeBracketTarget(entry.option.id, entry.labelText,
                            REGION_COLORS[entry.index % REGION_COLORS.length],
                            'musictheory-scorematch-option-region', segmentIndex === 0);
                    entry.parts.overlay.appendChild(node);
                    placeBracket(node, segment.box, placed);
                });
            } else {
                entry.optionCard.insertBefore(makeFallbackTarget(entry.option.id,
                        targetDescriptions[String(entry.option.id)] || entry.labelText), entry.preview);
            }
        });
        refreshUi();
    };

    const scheduleLayout = () => {
        if (layoutTimer !== null) {
            window.clearTimeout(layoutTimer);
        }
        layoutTimer = window.setTimeout(() => {
            layoutTimer = null;
            if (mode === 'single-score') {
                layoutSingleBrackets();
            } else {
                layoutOptions();
            }
        }, 60);
    };

    const setupResize = () => {
        window.addEventListener('resize', scheduleLayout);
        if (typeof window.ResizeObserver !== 'function') {
            return;
        }
        if (mode === 'single-score' && singleParts) {
            new window.ResizeObserver(scheduleLayout).observe(singleParts.content);
        } else if (mode === 'score-options') {
            optionEntries.forEach((entry) => {
                if (entry.parts) {
                    new window.ResizeObserver(scheduleLayout).observe(entry.parts.content);
                }
            });
        }
    };
    const buildSingleScore = () => {
        const parts = scorecommon.renderScore(scoreArea, data.score || '', {
            errorText: params.strabcerror || '',
            clickListener: null,
        });
        singleParts = parts;
        singleVisual = parts ? parts.visualObj : null;
        if (singleVisual) {
            scorecommon.makeSelectablesInert(singleVisual);
        }
        displayPrompts.forEach((prompt) => {
            promptEvents[String(prompt.id)] = Array.isArray(prompt.audioEvents) ? prompt.audioEvents : [];
        });
        if (!singleParts || !singleVisual) {
            targetNodes = {};
            fallbackArea.innerHTML = '';
            regions.forEach((region) => {
                const id = String(region.id);
                fallbackArea.appendChild(makeFallbackTarget(id, targetDescriptions[id] || targetLabels[id] || id));
            });
            refreshUi();
            return;
        }
        layoutSingleBrackets();
    };

    const buildOptions = () => {
        optionEntries = [];
        displayOptions.forEach((option, index) => {
            const optionCard = document.createElement('div');
            optionCard.className = 'musictheory-scorematch-option';
            const label = document.createElement('div');
            label.className = 'musictheory-scorematch-option-label';
            label.textContent = option.label || option.id;
            optionCard.appendChild(label);
            const preview = document.createElement('div');
            preview.className = 'musictheory-scorematch-option-score';
            optionCard.appendChild(preview);
            const parts = scorecommon.renderScore(preview, option.abc || '', {
                errorText: params.strabcerror || '',
                clickListener: null,
            });
            optionEntries.push({
                option: option,
                optionCard: optionCard,
                preview: preview,
                parts: parts,
                labelText: label.textContent,
                index: index,
            });
            scoreArea.appendChild(optionCard);
        });
        displayPrompts.forEach((prompt) => {
            promptEvents[String(prompt.id)] = Array.isArray(prompt.audioEvents) ? prompt.audioEvents : [];
        });
        layoutOptions();
    };
    const renderPrompts = () => {
        promptArea.innerHTML = '';
        displayPrompts.forEach((prompt) => {
            const promptid = String(prompt.id);
            const chip = document.createElement('div');
            chip.className = 'musictheory-scorematch-chip';
            chip.dataset.promptid = promptid;
            chip.draggable = !readonly;
            chip.addEventListener('dragstart', (event) => {
                if (readonly) {
                    return;
                }
                selectedPromptId = promptid;
                if (event.dataTransfer) {
                    event.dataTransfer.setData('text/plain', promptid);
                    event.dataTransfer.effectAllowed = 'move';
                }
                chip.classList.add('musictheory-scorematch-chip-dragging');
                refreshUi();
            });
            chip.addEventListener('dragend', () => chip.classList.remove('musictheory-scorematch-chip-dragging'));
            chip.addEventListener('click', () => {
                if (readonly) {
                    return;
                }
                selectedPromptId = selectedPromptId === promptid ? null : promptid;
                refreshUi();
            });

            const title = document.createElement('div');
            title.className = 'musictheory-scorematch-chip-title';
            title.textContent = promptLabel(prompt);
            chip.appendChild(title);

            const assigned = document.createElement('div');
            assigned.className = 'musictheory-scorematch-chip-target';
            assigned.textContent = params.strunassigned || 'Unassigned';
            chip.appendChild(assigned);

            const actions = document.createElement('div');
            actions.className = 'musictheory-scorematch-chip-actions';
            const play = document.createElement('button');
            play.type = 'button';
            play.className = 'btn btn-outline-primary btn-sm musictheory-scorematch-play';
            playbackicon.apply(play, 'play', params.strplay || 'Play');
            play.disabled = !(promptEvents[promptid] && promptEvents[promptid].length);
            play.addEventListener('click', (event) => {
                event.stopPropagation();
                playPrompt(prompt);
            });
            actions.appendChild(play);
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'btn btn-outline-secondary btn-sm';
            clear.textContent = params.strclear || 'Clear';
            clear.disabled = readonly;
            clear.addEventListener('click', (event) => {
                event.stopPropagation();
                clearPrompt(promptid);
            });
            actions.appendChild(clear);
            const replay = document.createElement('span');
            replay.className = 'musictheory-scorematch-replay';
            const count = replayCounts[promptid] || 0;
            replay.textContent = (params.strplayed || 'Played') + ': ' + count +
                    (replayLimit > 0 ? ' / ' + replayLimit : '');
            actions.appendChild(replay);
            chip.appendChild(actions);
            promptArea.appendChild(chip);
        });
        refreshUi();
    };

    if (mode === 'single-score') {
        buildSingleScore();
    } else {
        buildOptions();
    }
    renderPrompts();
    setupResize();

    if (showcorrect) {
        displayPrompts.forEach((prompt) => {
            const promptid = String(prompt.id);
            const correct = correctTargetsFor(prompt);
            const chosen = answers[promptid] || '';
            chipFeedback(promptid, chosen, correct);
        });
    }

    /**
     * Adds review feedback for one prompt.
     *
     * @param {String} promptid
     * @param {String} chosen
     * @param {Array} correct
     */
    function chipFeedback(promptid, chosen, correct) {
        const chip = promptArea.querySelector('.musictheory-scorematch-chip[data-promptid="' + promptid + '"]');
        if (!chip) {
            return;
        }
        const line = document.createElement('div');
        line.className = 'musictheory-scorematch-chip-feedback';
        const iscorrect = chosen && correct.indexOf(chosen) !== -1;
        line.textContent = iscorrect ? (params.strcorrect || 'Correct')
                : ((params.strincorrect || 'Incorrect') + ': ' +
                    correct.map((id) => targetLabels[id] || id).join(' / '));
        chip.appendChild(line);
    }
};

/**
 * Re-initialises score-matching views restored from the back-forward cache.
 */
const initAll = () => {
    document.querySelectorAll('.musictheory-scorematch').forEach((container) => {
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
