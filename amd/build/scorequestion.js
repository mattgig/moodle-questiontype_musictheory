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
 * Student renderer for score-analysis questions.
 *
 * @module     qtype_musictheory/scorequestion
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */





/**
 * Normalises a review answer for display comparison.
 *
 * @param {String} value
 * @return {String}
 */
const normalise = (value) => String(value || '')
    .trim()
    .replace(/\s+/g, ' ')
    .replace(/[\u2013\u2014\u2212]/g, '-')
    .replace(/[\u2018\u2019]/g, '\'')
    .replace(/[\u201c\u201d]/g, '"')
    .toLowerCase();

/**
 * Returns a shuffled copy of an answer-choice array.
 *
 * @param {Array} choices
 * @return {Array}
 */
const shuffleChoices = (choices) => {
    const copy = (choices || []).slice();
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        const temp = copy[i];
        copy[i] = copy[j];
        copy[j] = temp;
    }
    return copy;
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
const overlapsAny = (boxes, rect) => boxes.some((box) => overlaps(rect, box));

/**
 * Initialises the student score-analysis view.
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
    if (container.dataset.musictheoryScorequestionInit === '1' &&
            container.querySelector('.musictheory-scoreanalysis-card')) {
        return;
    }
    container.dataset.musictheoryScorequestionInit = '1';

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

    const tasks = Array.isArray(params.tasks) ? params.tasks : [];
    const readonly = !!params.readonly;
    const showcorrect = !!params.showcorrect;

    const card = document.createElement('div');
    card.className = 'musictheory-student-card musictheory-scoreanalysis-card';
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

    const scoreCard = document.createElement('div');
    scoreCard.className = 'musictheory-score-card';
    const scoreHeader = document.createElement('div');
    scoreHeader.className = 'musictheory-score-header';
    const scoreTitle = document.createElement('div');
    scoreTitle.className = 'musictheory-score-title';
    scoreTitle.textContent = params.strscore || 'Musical score';
    scoreHeader.appendChild(scoreTitle);
    const scoreHeaderRight = document.createElement('div');
    scoreHeaderRight.className = 'musictheory-score-header-right';
    scoreHeader.appendChild(scoreHeaderRight);
    scoreCard.appendChild(scoreHeader);

    const scoreBody = document.createElement('div');
    scoreBody.className = 'musictheory-score-body';
    scoreCard.appendChild(scoreBody);
    card.appendChild(scoreCard);

    const legend = document.createElement('div');
    legend.className = 'musictheory-scoreanalysis-legend';
    tasks.forEach((task, index) => {
        const chip = document.createElement('div');
        chip.className = 'musictheory-scoreanalysis-task-chip';
        const swatch = document.createElement('span');
        swatch.className = 'musictheory-scoreanalysis-swatch';
        swatch.style.backgroundColor = task.color;
        const text = document.createElement('span');
        text.textContent = (index + 1) + '. ' + (task.prompt || '');
        chip.appendChild(swatch);
        chip.appendChild(text);
        legend.appendChild(chip);
    });
    if (tasks.length) {
        scoreBody.appendChild(legend);
    }

    const scoreHost = document.createElement('div');
    scoreHost.className = 'musictheory-scoreanalysis-score';
    scoreBody.appendChild(scoreHost);

    const fallback = document.createElement('div');
    fallback.className = 'musictheory-scoreanalysis-fallback';
    scoreBody.appendChild(fallback);

    const scoreParts = scorecommon.renderScore(scoreHost, params.abc || '', {
        errorText: params.straberror || '',
        clickListener: null,
    });
    const visualObj = scoreParts ? scoreParts.visualObj : null;
    if (visualObj) {
        scorecommon.makeSelectablesInert(visualObj);
        scorecommon.drawMarks(visualObj, tasks, null, null);
    }

    if (!params.hideplayback) {
        const playback = visualObj ? scorecommon.audioEventsFromTune(visualObj) : {events: [], tempo: 90};
        const playButton = document.createElement('button');
        playButton.type = 'button';
        playButton.className = 'btn btn-outline-primary btn-sm musictheory-score-play';
        playbackicon.apply(playButton, 'play', params.strplayscore || 'Play score');
        playButton.disabled = !playback.events.length;
        playButton.addEventListener('click', () => {
            if (!playback.events.length) {
                return;
            }
            audio.resume();
            audio.play(playback.events, {
                tempo: playback.tempo || 90,
                instrument: 'piano',
            });
        });
        scoreHeaderRight.appendChild(playButton);

        const stopButton = document.createElement('button');
        stopButton.type = 'button';
        stopButton.className = 'btn btn-outline-secondary btn-sm musictheory-score-stop';
        playbackicon.apply(stopButton, 'stop', params.strstopscore || 'Stop');
        stopButton.addEventListener('click', () => audio.stop());
        scoreHeaderRight.appendChild(stopButton);
    }

    const updateInput = () => {
        input.value = JSON.stringify(answers);
    };
    updateInput();

    const controls = [];
    tasks.forEach((task) => {
        (task.marks || []).forEach((mark) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'musictheory-scoreanalysis-control';
            wrapper.style.borderColor = task.color;
            wrapper.dataset.markid = mark.id;

            const label = document.createElement('span');
            label.className = 'musictheory-scoreanalysis-control-label';
            label.style.backgroundColor = task.color;
            label.textContent = mark.label;
            wrapper.appendChild(label);

            if (task.answerType === 'text') {
                const field = document.createElement('input');
                field.type = 'text';
                field.className = 'form-control form-control-sm musictheory-scoreanalysis-input';
                field.placeholder = params.stranswer || '';
                field.style.width = Math.max(9, Math.min(18, (params.stranswer || 'Answer').length + 4)) + 'ch';
                field.value = answers[mark.id] || '';
                field.setAttribute('aria-label', (task.prompt || '') + ' ' + mark.label);
                field.addEventListener('input', () => {
                    answers[mark.id] = field.value;
                    updateInput();
                });
                field.disabled = readonly;
                wrapper.appendChild(field);
            } else {
                const select = document.createElement('select');
                select.className = 'form-select form-select-sm musictheory-scoreanalysis-select';
                select.setAttribute('aria-label', (task.prompt || '') + ' ' + mark.label);
                const empty = document.createElement('option');
                empty.value = '';
                empty.textContent = params.stranswer || 'Answer';
                select.appendChild(empty);
                const choices = task.shuffle ? shuffleChoices(task.choices) : (task.choices || []);
                let maxChoiceLength = 0;
                choices.forEach((choice) => {
                    maxChoiceLength = Math.max(maxChoiceLength, String(choice).length);
                    const option = document.createElement('option');
                    option.value = choice;
                    option.textContent = choice;
                    select.appendChild(option);
                });
                select.style.width = Math.max(8, Math.min(24, maxChoiceLength + 4)) + 'ch';
                select.value = answers[mark.id] || '';
                select.addEventListener('change', () => {
                    answers[mark.id] = select.value;
                    updateInput();
                });
                select.disabled = readonly;
                wrapper.appendChild(select);
            }

            if (readonly && showcorrect) {
                const correct = Array.isArray(mark.correct) ? mark.correct.map(String) : [];
                const value = answers[mark.id] || '';
                const iscorrect = correct.some((candidate) => normalise(candidate) === normalise(value));
                wrapper.classList.add(iscorrect ? 'musictheory-scoreanalysis-correct'
                        : 'musictheory-scoreanalysis-incorrect');
                if (!iscorrect && correct.length) {
                    const shown = document.createElement('span');
                    shown.className = 'musictheory-scoreanalysis-correctanswer';
                    shown.textContent = (params.strcorrect || 'Correct') + ': ' + correct.join(' / ');
                    wrapper.appendChild(shown);
                }
            }

            controls.push({mark: mark, element: wrapper});
        });
    });

    let layoutFrame = null;

    const layout = () => {
        if (!visualObj || !scoreParts) {
            controls.forEach((entry) => fallback.appendChild(entry.element));
            return;
        }
        scoreParts.overlay.innerHTML = '';
        fallback.innerHTML = '';
        const placed = [];
        let maxBottom = 0;
        const contentWidth = scoreParts.content.clientWidth || 0;

        controls.forEach((entry) => {
            const box = scorecommon.boxForTargets(visualObj, entry.mark.targets || [], scoreParts.content);
            if (!box) {
                fallback.appendChild(entry.element);
                return;
            }
            scoreParts.overlay.appendChild(entry.element);
            const width = entry.element.offsetWidth || 160;
            const height = entry.element.offsetHeight || 32;
            let x = box.x + (box.width / 2) - (width / 2);
            if (contentWidth > 0) {
                x = Math.max(2, Math.min(x, contentWidth - width - 2));
            }
            let y = box.y + box.height + 8;
            let guard = 0;
            while (overlapsAny(placed, {x: x, y: y, width: width, height: height}) && guard < 40) {
                y += height + 6;
                guard++;
            }
            entry.element.style.left = x + 'px';
            entry.element.style.top = y + 'px';
            placed.push({x: x, y: y, width: width, height: height});
            maxBottom = Math.max(maxBottom, y + height);
        });

        scoreParts.content.style.paddingBottom = (maxBottom + 12) + 'px';
    };

    const scheduleLayout = () => {
        if (layoutFrame !== null) {
            window.cancelAnimationFrame(layoutFrame);
        }
        layoutFrame = window.requestAnimationFrame(() => {
            layoutFrame = null;
            layout();
        });
    };

    if (visualObj) {
        scheduleLayout();
        window.addEventListener('resize', scheduleLayout);
        if (typeof window.ResizeObserver === 'function') {
            const observer = new window.ResizeObserver(scheduleLayout);
            observer.observe(scoreParts.content);
        }
    } else {
        layout();
    }
};

/**
 * Initialises every score-analysis container currently in the document.
 */
const initAll = () => {
    document.querySelectorAll('.musictheory-scoreanalysis').forEach((container) => {
        if (container.dataset.musictheoryParams) {
            init(container);
        }
    });
};

let initScheduled = false;

/**
 * Schedules a re-initialisation after DOM updates.
 */
const scheduleInitAll = () => {
    if (initScheduled) {
        return;
    }
    initScheduled = true;
    window.requestAnimationFrame(() => {
        initScheduled = false;
        initAll();
    });
};

if (typeof window !== 'undefined') {
    window.addEventListener('pageshow', scheduleInitAll);
    if (typeof window.MutationObserver === 'function' && document.body) {
        new window.MutationObserver(scheduleInitAll).observe(document.body, {
            childList: true,
            subtree: true,
        });
    }
}
return {init};

});
