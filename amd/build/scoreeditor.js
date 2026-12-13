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
 * Teacher editor for score-analysis questions.
 *
 * @module     qtype_musictheory/scoreeditor
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */





const COLORS = ['#f5a3b8', '#8ecae6', '#ffd166', '#90be6d', '#cdb4db', '#ffb703', '#a8dadc'];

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
 * Creates a labelled form row.
 *
 * @param {String} labelText
 * @param {HTMLElement} control
 * @return {HTMLElement}
 */
const field = (labelText, control) => {
    const wrapper = document.createElement('label');
    wrapper.className = 'musictheory-scoreeditor-field';
    const label = document.createElement('span');
    label.className = 'musictheory-scoreeditor-label';
    label.textContent = labelText;
    wrapper.appendChild(label);
    wrapper.appendChild(control);
    return wrapper;
};

/**
 * Normalises a task object loaded from JSON.
 *
 * @param {Object} task
 * @param {Number} index
 * @return {Object}
 */
const normaliseTask = (task, index) => {
    task = task && typeof task === 'object' ? task : {};
    const out = {
        id: String(task.id || newId('task')),
        prompt: String(task.prompt || ''),
        color: String(task.color || COLORS[index % COLORS.length]),
        targetKind: String(task.targetKind || 'note'),
        answerType: task.answerType === 'text' ? 'text' : 'select',
        choices: Array.isArray(task.choices) ? task.choices.map(String) : [],
        shuffle: !!task.shuffle,
        marks: [],
    };
    if (Array.isArray(task.marks)) {
        task.marks.forEach((mark) => {
            const targets = Array.isArray(mark.targets) ? mark.targets : [];
            if (!targets.length) {
                return;
            }
            let correct = [];
            if (Array.isArray(mark.correct)) {
                correct = mark.correct.map(String);
            } else if (mark.correct) {
                correct = [String(mark.correct)];
            }
            out.marks.push({
                id: String(mark.id || newId('mark')),
                targets: targets,
                correct: correct,
            });
        });
    }
    return out;
};

/**
 * Parses the stored tasks JSON.
 *
 * @param {String} raw
 * @return {Array}
 */
const parseTasks = (raw) => {
    if (!raw) {
        return [];
    }
    try {
        const decoded = JSON.parse(raw);
        if (decoded && Array.isArray(decoded.tasks)) {
            return decoded.tasks.map(normaliseTask);
        }
    } catch (error) {
        return [];
    }
    return [];
};

/**
 * Initialises the score editor.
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
    if (container.dataset.musictheoryScoreeditorInit === '1' &&
            container.querySelector('.musictheory-scoreeditor-card')) {
        return;
    }
    container.dataset.musictheoryScoreeditorInit = '1';

    let params = {};
    try {
        params = container.dataset.musictheoryParams
                ? JSON.parse(container.dataset.musictheoryParams)
                : {};
    } catch (error) {
        params = {};
    }

    const abcField = document.getElementById(params.abcfieldid || 'id_musictheory_scoreabc');
    const tasksField = document.getElementById(params.tasksfieldid || 'id_musictheory_scoretasks');
    const abcValidField = document.getElementById(params.abcvalidfieldid || 'id_musictheory_scoreabcvalid');
    if (!abcField || !tasksField) {
        return;
    }

    const setAbcValid = (valid) => {
        if (abcValidField) {
            abcValidField.value = valid ? '1' : '0';
        }
    };

    let tasks = parseTasks(tasksField.value);
    let activeTaskId = tasks.length ? tasks[0].id : null;
    let mode = 'note';
    let pendingTarget = null;
    let visualObj = null;
    let scoreParts = null;

    const card = document.createElement('div');
    card.className = 'musictheory-scoreeditor-card musictheory-student-card';
    container.innerHTML = '';
    container.appendChild(card);

    const instructions = document.createElement('div');
    instructions.className = 'musictheory-scoreeditor-instructions';
    instructions.textContent = params.strinstructions || '';
    card.appendChild(instructions);

    const toolbar = document.createElement('div');
    toolbar.className = 'musictheory-scoreeditor-toolbar';
    card.appendChild(toolbar);

    const scoreHost = document.createElement('div');
    scoreHost.className = 'musictheory-scoreeditor-score';
    card.appendChild(scoreHost);

    const status = document.createElement('div');
    status.className = 'musictheory-scoreeditor-status';
    card.appendChild(status);

    const panel = document.createElement('div');
    panel.className = 'musictheory-scoreeditor-panel';
    card.appendChild(panel);

    const activeTask = () => tasks.find((task) => task.id === activeTaskId) || null;

    const updateHidden = () => {
        tasksField.value = JSON.stringify({version: 1, tasks: tasks});
    };

    const unresolvedMark = () => {
        if (!visualObj) {
            return false;
        }
        return tasks.some((task) => task.marks.some((mark) => mark.targets.some((target) => {
            const resolved = scorecommon.resolveTarget(visualObj, Object.assign({}, target,
                    {taskKind: task.targetKind}));
            return resolved.length === 0;
        })));
    };

    const draw = () => {
        if (!visualObj) {
            return;
        }
        const allTasks = tasks.slice();
        if (pendingTarget) {
            allTasks.push({
                color: '#0d6efd',
                targetKind: 'note',
                marks: [{id: '__pending__', targets: [pendingTarget], correct: []}],
            });
        }
        scorecommon.drawMarks(visualObj, allTasks, null, null);
        status.textContent = '';
        if (unresolvedMark()) {
            status.textContent = params.strunresolved || '';
        } else if (pendingTarget) {
            status.textContent = params.strintervalsecond || '';
        }
    };

    const refresh = () => {
        updateHidden();
        draw();
        renderToolbar();
        renderPanel();
    };

    const reanchorTargets = () => {
        if (!visualObj) {
            return;
        }
        tasks.forEach((task) => {
            task.marks.forEach((mark) => {
                mark.targets = mark.targets.map((target) => {
                    const matches = scorecommon.resolveTarget(visualObj, Object.assign({}, target, {
                        taskKind: task.targetKind,
                    }));
                    return matches.length === 1 ? scorecommon.targetFromSelectable(matches[0]) : target;
                });
            });
        });
        updateHidden();
    };
    const renderScore = () => {
        scoreParts = scorecommon.renderScore(scoreHost, abcField.value, {
            errorText: params.strabcerror || '',
            clickListener: handleScoreClick,
            selectionColor: '#0d6efd',
        });
        visualObj = scoreParts ? scoreParts.visualObj : null;
        setAbcValid(!!visualObj);
        if (visualObj) {
            scorecommon.makeSelectablesInert(visualObj);
            reanchorTargets();
        }
        draw();
        renderPanel();
    };

    const addMark = (targets) => {
        let task = activeTask();
        if (!task) {
            task = {
                id: newId('task'),
                prompt: (params.strtaskdefault || 'Task') + ' ' + (tasks.length + 1),
                color: COLORS[tasks.length % COLORS.length],
                targetKind: mode,
                answerType: 'select',
                choices: [],
                shuffle: false,
                marks: [],
            };
            tasks.push(task);
            activeTaskId = task.id;
        }
        const mark = {
            id: newId('mark'),
            targets: targets,
            correct: [],
        };
        if (task.answerType === 'select' && task.choices.length) {
            mark.correct = [task.choices[0]];
        }
        task.marks.push(mark);
        task.targetKind = mode;
        refresh();
    };

    const handleScoreClick = (...args) => {
        const abcelem = args[0] || {};
        const classes = args[2] || '';
        const analysis = args[3] || {};
        const mouseEvent = args[5];
        if (!visualObj) {
            return;
        }
        const clicked = analysis.selectableElement || (mouseEvent && mouseEvent.target);
        const selectable = clicked ? scorecommon.selectableFromElement(visualObj, clicked) : null;
        const pitches = Array.isArray(abcelem.pitches) ? abcelem.pitches : [];
        const pitch = pitches.length ? pitches[0] : null;
        const target = selectable ? scorecommon.targetFromSelectable(selectable) : {
            startChar: typeof abcelem.startChar === 'number' ? abcelem.startChar : -1,
            endChar: typeof abcelem.endChar === 'number' ? abcelem.endChar : -1,
            kind: abcelem.el_type === 'rest' ? 'rest' : 'note',
            pitch: pitch ? (pitch.name || pitch.pitch || null) : null,
            pitchValue: pitch && typeof pitch.pitch === 'number' ? pitch.pitch : null,
            line: analysis.line !== undefined ? String(analysis.line) : null,
            measure: analysis.measure !== undefined ? String(analysis.measure) : null,
            voice: analysis.voice !== undefined ? String(analysis.voice) : null,
            noteIndex: (classes.match(/abcjs-n(\d+)/) || [])[1] || null,
            duration: abcelem.duration || null,
        };
        if (mode === 'interval') {
            if (!pendingTarget) {
                pendingTarget = target;
                draw();
                return;
            }
            const first = pendingTarget;
            pendingTarget = null;
            addMark([first, target]);
            return;
        }
        addMark([target]);
    };

    const setMode = (newMode) => {
        mode = newMode;
        pendingTarget = null;
        const task = activeTask();
        if (task) {
            task.targetKind = newMode;
        }
        refresh();
    };

    const playScore = () => {
        if (!visualObj) {
            return;
        }
        const playback = scorecommon.audioEventsFromTune(visualObj);
        if (!playback.events.length) {
            return;
        }
        audio.resume();
        audio.play(playback.events, {
            tempo: playback.tempo || 90,
            instrument: 'piano',
        });
    };

    const stopScore = () => {
        audio.stop();
    };
    const renderToolbar = () => {
        toolbar.innerHTML = '';

        const modeGroup = document.createElement('div');
        modeGroup.className = 'musictheory-scoreeditor-group';
        const modeLabel = document.createElement('span');
        modeLabel.className = 'musictheory-scoreeditor-group-title';
        modeLabel.textContent = params.strmode || 'Mark notes';
        modeGroup.appendChild(modeLabel);
        [
            ['note', params.strmodenote || 'Note'],
            ['interval', params.strmodeinterval || 'Interval'],
            ['chord', params.strmodechord || 'Chord'],
            ['rhythm', params.strmoderhythm || 'Rhythm'],
        ].forEach(([value, label]) => {
            const button = makeButton(label, 'btn btn-outline-secondary btn-sm', () => setMode(value));
            button.classList.toggle('active', mode === value);
            button.setAttribute('aria-pressed', mode === value ? 'true' : 'false');
            modeGroup.appendChild(button);
        });
        toolbar.appendChild(modeGroup);

        const taskGroup = document.createElement('div');
        taskGroup.className = 'musictheory-scoreeditor-group';
        const taskLabel = document.createElement('span');
        taskLabel.className = 'musictheory-scoreeditor-group-title';
        taskLabel.textContent = params.strtasks || 'Task groups';
        const select = document.createElement('select');
        select.className = 'form-select form-select-sm musictheory-scoreeditor-taskselect';
        tasks.forEach((task, index) => {
            const option = document.createElement('option');
            option.value = task.id;
            option.textContent = (index + 1) + '. ' + (task.prompt || '');
            select.appendChild(option);
        });
        if (activeTaskId) {
            select.value = activeTaskId;
        }
        select.addEventListener('change', () => {
            activeTaskId = select.value;
            pendingTarget = null;
            refresh();
        });
        taskGroup.appendChild(taskLabel);
        taskGroup.appendChild(select);
        taskGroup.appendChild(makeButton(params.straddtask || 'Add task group',
                'btn btn-outline-secondary btn-sm', () => {
                    const task = {
                        id: newId('task'),
                        prompt: (params.strtaskdefault || 'Task') + ' ' + (tasks.length + 1),
                        color: COLORS[tasks.length % COLORS.length],
                        targetKind: mode,
                        answerType: 'select',
                        choices: [],
                        shuffle: false,
                        marks: [],
                    };
                    tasks.push(task);
                    activeTaskId = task.id;
                    refresh();
                }));
        toolbar.appendChild(taskGroup);

        toolbar.appendChild(makeButton(params.strrender || 'Render score',
                'btn btn-secondary btn-sm', renderScore));
        const playButton = makeButton(params.strplayscore || 'Play score',
                'btn btn-outline-primary btn-sm musictheory-playbutton', playScore);
        playbackicon.apply(playButton, 'play', params.strplayscore || 'Play score');
        toolbar.appendChild(playButton);
        const stopButton = makeButton(params.strstopscore || 'Stop',
                'btn btn-outline-secondary btn-sm musictheory-stopbutton', stopScore);
        playbackicon.apply(stopButton, 'stop', params.strstopscore || 'Stop');
        toolbar.appendChild(stopButton);
    };

    const renderMark = (task, mark, markIndex) => {
        const row = document.createElement('div');
        row.className = 'musictheory-scoreeditor-mark';
        row.dataset.markid = mark.id;

        const label = document.createElement('span');
        label.className = 'musictheory-scoreeditor-mark-label';
        label.textContent = (tasks.indexOf(task) + 1) + '.' + (markIndex + 1);
        label.style.borderColor = task.color;
        row.appendChild(label);

        const description = document.createElement('span');
        description.className = 'musictheory-scoreeditor-mark-target';
        description.textContent = mark.targets.map((target) => scorecommon.describeTarget(target)).join(' -> ');
        row.appendChild(description);

        if (task.answerType === 'select') {
            const select = document.createElement('select');
            select.className = 'form-select form-select-sm';
            const empty = document.createElement('option');
            empty.value = '';
            empty.textContent = params.strmarkcorrect || 'Correct answer';
            select.appendChild(empty);
            task.choices.forEach((choice) => {
                const option = document.createElement('option');
                option.value = choice;
                option.textContent = choice;
                select.appendChild(option);
            });
            select.value = mark.correct.length ? mark.correct[0] : '';
            select.addEventListener('change', () => {
                mark.correct = select.value ? [select.value] : [];
                updateHidden();
            });
            row.appendChild(select);
        } else {
            const input = document.createElement('input');
            input.type = 'text';
            input.className = 'form-control form-control-sm';
            input.placeholder = params.strmarkcorrect || 'Correct answer';
            input.value = mark.correct.join('|');
            input.addEventListener('input', () => {
                mark.correct = input.value.split('|').map((value) => value.trim()).filter((value) => value !== '');
                updateHidden();
            });
            row.appendChild(input);
        }

        row.appendChild(makeButton(params.strmarkdelete || 'Delete mark',
                'btn btn-outline-danger btn-sm', () => {
                    task.marks = task.marks.filter((item) => item.id !== mark.id);
                    refresh();
                }));
        return row;
    };

    const renderTask = (task) => {
        const taskCard = document.createElement('div');
        taskCard.className = 'musictheory-scoreeditor-task';
        taskCard.style.borderLeftColor = task.color;

        const header = document.createElement('div');
        header.className = 'musictheory-scoreeditor-task-header';

        const colour = document.createElement('input');
        colour.type = 'color';
        colour.className = 'musictheory-scoreeditor-colour';
        colour.value = task.color;
        colour.addEventListener('input', () => {
            task.color = colour.value;
            taskCard.style.borderLeftColor = task.color;
            updateHidden();
            draw();
        });
        header.appendChild(field(params.strtaskcolour || 'Colour', colour));

        const prompt = document.createElement('input');
        prompt.type = 'text';
        prompt.className = 'form-control form-control-sm';
        prompt.value = task.prompt;
        prompt.addEventListener('input', () => {
            task.prompt = prompt.value;
            updateHidden();
        });
        header.appendChild(field(params.strtaskprompt || 'Task prompt', prompt));

        const answerType = document.createElement('select');
        answerType.className = 'form-select form-select-sm';
        [['select', params.stranswerselect || 'Dropdown'], ['text', params.stranswertext || 'Text']]
                .forEach(([value, label]) => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = label;
                    answerType.appendChild(option);
                });
        answerType.value = task.answerType;
        answerType.addEventListener('change', () => {
            task.answerType = answerType.value;
            task.marks.forEach((mark) => {
                mark.correct = task.answerType === 'select' && task.choices.length
                        ? [task.choices[0]]
                        : [];
            });
            // Defer the rebuild so a click on a mark/task button that caused this
            // change event (by blurring the select) is still delivered.
            window.setTimeout(() => {
                renderPanel();
                updateHidden();
            }, 0);
        });
        const shuffle = document.createElement('input');
        shuffle.type = 'checkbox';
        shuffle.className = 'form-check-input';
        shuffle.checked = !!task.shuffle;
        shuffle.disabled = task.answerType !== 'select';
        shuffle.addEventListener('change', () => {
            task.shuffle = shuffle.checked;
            updateHidden();
        });
        const shuffleLabel = document.createElement('label');
        shuffleLabel.className = 'form-check musictheory-scoreeditor-shuffle';
        const shuffleText = document.createElement('span');
        shuffleText.className = 'form-check-label';
        shuffleText.textContent = params.strshuffle || 'Shuffle answers for students';
        shuffleLabel.appendChild(shuffle);
        shuffleLabel.appendChild(shuffleText);
        header.appendChild(field(params.stranswertype || 'Answer type', answerType));
        header.appendChild(shuffleLabel);

        header.appendChild(makeButton(params.strremovetask || 'Remove task group',
                'btn btn-outline-danger btn-sm', () => {
                    tasks = tasks.filter((item) => item.id !== task.id);
                    if (activeTaskId === task.id) {
                        activeTaskId = tasks.length ? tasks[0].id : null;
                    }
                    refresh();
                }));
        taskCard.appendChild(header);

        const choices = document.createElement('textarea');
        choices.className = 'form-control form-control-sm musictheory-scoreeditor-choices';
        choices.rows = 3;
        choices.placeholder = params.strchoices || 'Answer choices (one per line)';
        choices.value = task.choices.join('\n');
        choices.addEventListener('change', () => {
            task.choices = choices.value.split(/\r\n|\r|\n/)
                    .map((value) => value.trim())
                    .filter((value) => value !== '');
            task.marks.forEach((mark) => {
                mark.correct = mark.correct.filter((value) => task.choices.indexOf(value) !== -1);
                if (task.answerType === 'select' && !mark.correct.length && task.choices.length) {
                    mark.correct = [task.choices[0]];
                }
            });
            if (task.answerType === 'select') {
                taskCard.querySelectorAll('.musictheory-scoreeditor-mark').forEach((row) => {
                    const mark = task.marks.find((item) => item.id === row.getAttribute('data-markid'));
                    const select = row.querySelector('select');
                    if (!mark || !select) {
                        return;
                    }
                    while (select.firstChild) {
                        select.removeChild(select.firstChild);
                    }
                    const empty = document.createElement('option');
                    empty.value = '';
                    empty.textContent = params.strmarkcorrect || 'Correct answer';
                    select.appendChild(empty);
                    task.choices.forEach((choice) => {
                        const option = document.createElement('option');
                        option.value = choice;
                        option.textContent = choice;
                        select.appendChild(option);
                    });
                    select.value = mark.correct.length ? mark.correct[0] : '';
                });
            }
            updateHidden();
        });
        taskCard.appendChild(field(params.strchoices || 'Answer choices (one per line)', choices));

        const marksTitle = document.createElement('div');
        marksTitle.className = 'musictheory-scoreeditor-marks-title';
        marksTitle.textContent = params.strmarks || 'Marks';
        taskCard.appendChild(marksTitle);

        if (!task.marks.length) {
            const empty = document.createElement('div');
            empty.className = 'text-muted small';
            empty.textContent = params.strnotasks || '';
            taskCard.appendChild(empty);
        }
        task.marks.forEach((mark, markIndex) => {
            taskCard.appendChild(renderMark(task, mark, markIndex));
        });

        return taskCard;
    };

    const renderPanel = () => {
        panel.innerHTML = '';
        if (!tasks.length) {
            const empty = document.createElement('div');
            empty.className = 'alert alert-info musictheory-scoreeditor-empty';
            empty.textContent = params.strnotasks || '';
            panel.appendChild(empty);
            return;
        }
        tasks.forEach((task) => panel.appendChild(renderTask(task)));
    };

    abcField.addEventListener('input', () => {
        setAbcValid(false);
        status.textContent = params.strrenderrequired || '';
    });

    renderToolbar();
    renderScore();
    updateHidden();
};

/**
 * Re-initialises any score editor whose form was restored from the back-forward cache.
 */
const initAll = () => {
    document.querySelectorAll('.musictheory-scoreeditor').forEach((container) => {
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
