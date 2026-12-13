define(['qtype_musictheory/audio', 'qtype_musictheory/answerplayer', 'qtype_musictheory/notation', 'qtype_musictheory/playbackicon'], function(audio, answerplayer, notation, playbackicon) {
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
 * Shared student card layout and transport controls for the rhythm, melody,
 * chord progression and polyphony editors.
 *
 * The card groups the workflow into: mode, composition, score, editing and
 * playback. It also moves the PHP-rendered question text, prompt and audio
 * controls into the card so students see one coherent interface.
 *
 * @module     qtype_musictheory/editorchrome
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */






const {makeButton, noteNameToMidi} = notation;

/**
 * Moves an element (by id) into a target container.
 *
 * @param {String|null} id
 * @param {HTMLElement} target
 * @return {HTMLElement|null}
 */
const moveNode = (id, target) => {
    if (!id || !target) {
        return null;
    }
    const node = document.getElementById(id);
    if (node) {
        target.appendChild(node);
        return node;
    }
    return null;
};

/**
 * Creates the student card and transport/mode controls.
 *
 * @param {Object} params The editor parameters (from the renderer).
 * @param {Object} config Callbacks:
 *      - getEvents: () => array of audio events for the current answer.
 *      - onGraphical: called when switching to graphical mode.
 *      - onAbc: called when switching to ABC mode (to serialise the answer).
 *      - onAbcInput: called with the ABC textarea value on input.
 *      - onZoom: called when the zoom changes.
 *      - compact: build the compact edit-form variant.
 * @return {Object}
 */
const createChrome = (params, config) => {
    const compact = !!config.compact;
    const readonly = !!config.readonly;
    const getEvents = config.getEvents || (() => []);
    const onGraphical = config.onGraphical || (() => {});
    const onAbc = config.onAbc || (() => {});
    const onAbcInput = config.onAbcInput || (() => {});

    // The card shell.
    const root = document.createElement('div');
    root.className = 'musictheory-student-card' + (compact ? ' musictheory-editor-compact' : '');

    // Title and instruction.
    const header = document.createElement('div');
    header.className = 'musictheory-card-header';
    const questionText = moveNode(params.questiontextid, header);
    if (questionText) {
        root.appendChild(header);
    }

    // Compact top row: the (prominent) play prompt on the left and the input
    // mode switch on the right.
    const topRow = document.createElement('div');
    topRow.className = 'musictheory-card-toprow';
    const promptSlot = document.createElement('div');
    promptSlot.className = 'musictheory-card-prompt';
    topRow.appendChild(promptSlot);
    moveNode(params.promptid, promptSlot);

    const modeBar = document.createElement('div');
    modeBar.className = 'musictheory-mode-bar';
    const modeLabel = document.createElement('span');
    modeLabel.className = 'musictheory-mode-label';
    modeLabel.textContent = params.strinputmode || 'Input mode';
    const modeToggle = document.createElement('div');
    modeToggle.className = 'musictheory-mode-toggle';
    modeToggle.setAttribute('role', 'group');
    modeToggle.setAttribute('aria-label', params.streditorcontrols || 'Editor controls');

    const graphicalBtn = makeButton(params.strgraphical || 'Graphical', 'btn musictheory-mode-btn', () => {
        if (readonly) {
            return;
        }
        onGraphical();
        setMode('graphical');
    });
    const abcBtn = makeButton(params.strabc || 'ABC (advanced)', 'btn musictheory-mode-btn', () => {
        if (readonly) {
            return;
        }
        onAbc();
        setMode('abc');
    });
    graphicalBtn.setAttribute('aria-pressed', 'true');
    abcBtn.setAttribute('aria-pressed', 'false');
    modeToggle.appendChild(graphicalBtn);
    modeToggle.appendChild(abcBtn);
    modeBar.appendChild(modeLabel);
    modeBar.appendChild(modeToggle);
    topRow.appendChild(modeBar);
    root.appendChild(topRow);

    // Composition section (editor toolbars are appended by each editor).
    const composition = document.createElement('div');
    composition.className = 'musictheory-composition';
    root.appendChild(composition);

    // Score card.
    const scoreCard = document.createElement('div');
    scoreCard.className = 'musictheory-score-card';
    const scoreHeader = document.createElement('div');
    scoreHeader.className = 'musictheory-score-header';
    const scoreTitle = document.createElement('div');
    scoreTitle.className = 'musictheory-score-title';
    scoreTitle.textContent = params.strscore || 'Musical score';
    const scoreHeaderRight = document.createElement('div');
    scoreHeaderRight.className = 'musictheory-score-header-right';
    scoreHeader.appendChild(scoreTitle);
    scoreHeader.appendChild(scoreHeaderRight);
    const scoreBody = document.createElement('div');
    scoreBody.className = 'musictheory-score-body';
    scoreCard.appendChild(scoreHeader);
    scoreCard.appendChild(scoreBody);
    root.appendChild(scoreCard);

    // Selection action bar (populated by each editor, hidden when empty).
    const selectionBar = document.createElement('div');
    selectionBar.className = 'musictheory-selection-bar is-empty';
    root.appendChild(selectionBar);

    // Footer under the score: editing actions (remove last / clear) on the
    // left, meter and beat counter on the right.
    const scoreFooter = document.createElement('div');
    scoreFooter.className = 'musictheory-score-footer';
    const editing = document.createElement('div');
    editing.className = 'musictheory-editing';

    // Undo/redo controls (the editor supplies the history callbacks).
    const historyButtons = [];
    if (config.onUndo || config.onRedo) {
        const undoButton = makeButton(params.strundo || 'Undo',
                'btn btn-outline-secondary btn-sm musictheory-history-btn', () => {
                    if (config.onUndo) {
                        config.onUndo();
                    }
                });
        const redoButton = makeButton(params.strredo || 'Redo',
                'btn btn-outline-secondary btn-sm musictheory-history-btn', () => {
                    if (config.onRedo) {
                        config.onRedo();
                    }
                });
        undoButton.disabled = true;
        redoButton.disabled = true;
        historyButtons.push(undoButton, redoButton);
        editing.appendChild(undoButton);
        editing.appendChild(redoButton);
    }

    const scoreMeta = document.createElement('div');
    scoreMeta.className = 'musictheory-score-meta';
    scoreFooter.appendChild(editing);
    scoreFooter.appendChild(scoreMeta);
    root.appendChild(scoreFooter);

    /**
     * Updates the enabled state of the undo/redo buttons.
     *
     * @param {Boolean} canUndo
     * @param {Boolean} canRedo
     */
    const updateHistory = (canUndo, canRedo) => {
        if (historyButtons.length === 2) {
            historyButtons[0].disabled = !canUndo;
            historyButtons[1].disabled = !canRedo;
        }
    };

    // Playback section.
    const playback = document.createElement('div');
    playback.className = 'musictheory-playback';
    const playbackTitle = document.createElement('div');
    playbackTitle.className = 'musictheory-section-title';
    playbackTitle.textContent = params.strplayback || 'Playback settings';
    const playbackRow = document.createElement('div');
    playbackRow.className = 'musictheory-playback-row';
    playback.appendChild(playbackTitle);
    playback.appendChild(playbackRow);
    root.appendChild(playback);

    // Tempo slider.
    const tempoLabel = document.createElement('label');
    tempoLabel.className = 'musictheory-playback-label';
    tempoLabel.textContent = params.strtempo || 'Tempo';
    if (params.temposliderid) {
        tempoLabel.setAttribute('for', params.temposliderid);
    }
    const tempoSlider = document.createElement('input');
    tempoSlider.type = 'range';
    tempoSlider.className = 'form-range musictheory-tempo-slider';
    tempoSlider.min = '40';
    tempoSlider.max = '200';
    tempoSlider.step = '5';
    tempoSlider.value = String(params.tempo || 90);
    if (params.temposliderid) {
        tempoSlider.id = params.temposliderid;
    }
    const tempoValue = document.createElement('span');
    tempoValue.className = 'musictheory-tempo-value';
    tempoValue.textContent = tempoSlider.value + ' ' + (params.strbpm || 'BPM');
    tempoSlider.addEventListener('input', () => {
        tempoValue.textContent = tempoSlider.value + ' ' + (params.strbpm || 'BPM');
    });
    const tempoGroup = document.createElement('div');
    tempoGroup.className = 'musictheory-playback-group';
    tempoGroup.appendChild(tempoLabel);
    tempoGroup.appendChild(tempoSlider);
    tempoGroup.appendChild(tempoValue);
    playbackRow.appendChild(tempoGroup);

    const getTempo = () => parseInt(tempoSlider.value, 10) || params.tempo || 90;

    // Zoom control lives in the score header, not with playback.
    let zoomBar = null;
    if (config.onZoom) {
        zoomBar = document.createElement('div');
        zoomBar.className = 'musictheory-score-zoom';
        const zoomLabel = document.createElement('label');
        zoomLabel.textContent = params.strzoom || 'Zoom';
        const zoomSlider = document.createElement('input');
        zoomSlider.type = 'range';
        zoomSlider.className = 'form-range';
        zoomSlider.min = '100';
        zoomSlider.max = '250';
        zoomSlider.step = '25';
        const initialZoom = Math.round((config.getZoom ? config.getZoom() : 1) * 100);
        zoomSlider.value = String(initialZoom);
        zoomSlider.setAttribute('aria-label', params.strzoom || 'Zoom');
        const zoomValue = document.createElement('span');
        zoomValue.textContent = zoomSlider.value + '%';
        zoomSlider.addEventListener('input', () => {
            zoomValue.textContent = zoomSlider.value + '%';
            config.onZoom(parseInt(zoomSlider.value, 10) / 100);
        });
        const zoomReset = makeButton(params.strzoomreset || 'Reset', 'btn btn-outline-secondary btn-sm', () => {
            zoomSlider.value = '100';
            zoomValue.textContent = '100%';
            config.onZoom(1);
        });
        zoomBar.appendChild(zoomLabel);
        zoomBar.appendChild(zoomSlider);
        zoomBar.appendChild(zoomValue);
        zoomBar.appendChild(zoomReset);
        scoreHeaderRight.appendChild(zoomBar);
    }

    // Play-answer button for the editor's current state.
    if (params.playanswer) {
        const playButton = makeButton(params.strplayanswer || 'Play my answer',
                'btn btn-primary musictheory-playmyanswer-inline', () => {
                    let instrument = params.instrument || 'piano';
                    if (params.instrumentselectid) {
                        const select = document.getElementById(params.instrumentselectid);
                        if (select && select.value) {
                            instrument = select.value;
                        }
                    }
                    const metronomeToggle = params.metronometoggleid
                            ? document.getElementById(params.metronometoggleid) : null;
                    const metronomeOn = !!params.metronome && (!metronomeToggle || metronomeToggle.checked);
                    const timesigField = params.timesigid
                            ? document.getElementById(params.timesigid) : null;
                    const timesig = timesigField && timesigField.value ? timesigField.value : params.timesig;
                    const countinField = document.getElementById('id_musictheory_countin');
                    const countin = countinField ? countinField.checked : !!params.countin;

                    const audioEvents = getEvents() || [];
                    const refMidi = params.reference ? noteNameToMidi(params.reference) : null;
                    if (refMidi !== null && audioEvents.length) {
                        audioEvents.forEach((audioEvent) => {
                            audioEvent.onset += 2;
                        });
                        audioEvents.unshift({midi: refMidi, onset: 0, duration: 1});
                    }
                    if (audioEvents.length) {
                        audio.resume();
                        audio.play(audioEvents, {
                            tempo: getTempo(),
                            instrument: instrument,
                            metronome: metronomeOn,
                            beatsPerMeasure: parseInt(params.beatspermeasure, 10) || 4,
                            countin: countin,
                            timesig: timesig,
                        });
                    }
                });
        playbackicon.apply(playButton, 'play', params.strplayanswer || 'Play my answer');
        playbackRow.appendChild(playButton);
    }

    // Move the PHP-rendered playback controls (instrument, metronome, play
    // answer, play correct answer) into the playback card.
    const audioControls = moveNode(params.audiocontrolsid, playback);
    if (audioControls) {
        audioControls.classList.add('musictheory-playback-controls');
    }

    // ABC panel.
    const abcControls = document.createElement('div');
    abcControls.className = 'musictheory-abc-panel';
    const abcInput = document.createElement('textarea');
    abcInput.className = 'form-control';
    abcInput.rows = 3;
    abcInput.placeholder = params.strabchint || 'ABC notation';
    abcInput.setAttribute('aria-label', params.strabc || 'ABC notation');
    abcInput.addEventListener('input', () => {
        if (!readonly) {
            onAbcInput(abcInput.value);
        }
    });
    abcControls.appendChild(abcInput);
    root.appendChild(abcControls);

    /** @var {String} The current editor mode ('graphical' or 'abc'). */
    let currentMode = 'graphical';

    /**
     * Disables every form control inside a container.
     *
     * @param {HTMLElement} container
     */
    const disableControls = (container) => {
        if (!container) {
            return;
        }
        container.querySelectorAll('button, input, select, textarea').forEach((element) => {
            element.disabled = true;
        });
    };

    /**
     * Switches between the graphical editor and the ABC input.
     *
     * @param {String} mode 'graphical' or 'abc'.
     */
    function setMode(mode) {
        currentMode = mode;
        const graphical = mode === 'graphical';
        composition.style.display = graphical && !readonly ? '' : 'none';
        editing.style.display = readonly ? 'none' : '';
        scoreFooter.style.display = graphical || readonly ? '' : 'none';
        selectionBar.style.display = graphical && !readonly ? '' : 'none';
        abcControls.style.display = graphical || readonly ? 'none' : '';
        modeBar.style.display = readonly ? 'none' : '';
        graphicalBtn.classList.toggle('active', graphical);
        abcBtn.classList.toggle('active', !graphical);
        graphicalBtn.setAttribute('aria-pressed', graphical ? 'true' : 'false');
        abcBtn.setAttribute('aria-pressed', graphical ? 'false' : 'true');
        if (readonly) {
            disableControls(composition);
            disableControls(editing);
            disableControls(selectionBar);
            disableControls(abcControls);
            disableControls(modeToggle);
        }
    }

    // Bind any playback buttons that were moved into the card (AJAX re-render
    // or multiple-try rendering may not re-run the server-side player setup).
    answerplayer.init();

    return {
        root: root,
        header: header,
        topRow: topRow,
        promptSlot: promptSlot,
        modeBar: modeBar,
        composition: composition,
        scoreCard: scoreCard,
        scoreHeader: scoreHeader,
        scoreHeaderRight: scoreHeaderRight,
        scoreBody: scoreBody,
        scoreFooter: scoreFooter,
        scoreMeta: scoreMeta,
        selectionBar: selectionBar,
        editing: editing,
        playback: playback,
        playbackRow: playbackRow,
        tempoBar: tempoGroup,
        zoomBar: zoomBar,
        abcControls: abcControls,
        abcInput: abcInput,
        setMode: setMode,
        getMode: () => currentMode,
        getTempo: getTempo,
        updateHistory: updateHistory,
    };
};

return {createChrome};

});
