define(['qtype_musictheory/audio', 'core/ajax'], function(audio, ajax) {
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
 * Binds "play answer" buttons to the offline audio engine.
 *
 * Buttons normally carry their material as a JSON encoded data attribute
 * (data-musictheory-events). Old graphical question types also expose live
 * metadata so the events can be recomputed from the current answer before the
 * student submits it. A single delegated click listener is used so buttons
 * moved by the editor chrome or added after an AJAX re-render keep working.
 *
 * @module     qtype_musictheory/answerplayer
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */




/**
 * Parses a JSON attribute, returning a fallback value on failure.
 *
 * @param {String|null} raw
 * @param {*} fallback
 * @return {*}
 */
const parseJson = (raw, fallback) => {
    if (!raw) {
        return fallback;
    }
    try {
        return JSON.parse(raw);
    } catch (e) {
        return fallback;
    }
};

/**
 * Reads the events from a button's data attribute.
 *
 * @param {HTMLElement} element
 * @return {Array}
 */
const parseEvents = (element) => parseJson(element.getAttribute('data-musictheory-events'), []);

/**
 * Reads the current response values from the mapped form fields.
 *
 * @param {HTMLElement} element
 * @return {Object}
 */
const collectResponse = (element) => {
    const fields = parseJson(element.getAttribute('data-musictheory-response-fields'), {});
    const response = {};
    Object.keys(fields).forEach((name) => {
        const field = document.getElementById(fields[name]);
        if (!field) {
            return;
        }
        const value = String(field.value || '').trim();
        if (value !== '') {
            response[name] = value;
        }
    });
    return response;
};

/**
 * Requests the events for the current response.
 *
 * @param {HTMLElement} element
 * @param {Object} response
 * @return {Promise<Array>}
 */
const fetchLiveEvents = (element, response) => {
    const args = {
        qubaid: parseInt(element.getAttribute('data-musictheory-qubaid'), 10) || 0,
        questionid: parseInt(element.getAttribute('data-musictheory-questionid'), 10) || 0,
        qaid: parseInt(element.getAttribute('data-musictheory-qaid'), 10) || 0,
        slot: parseInt(element.getAttribute('data-musictheory-slot'), 10) || 0,
        checksum: element.getAttribute('data-musictheory-checksum') || '',
        response: Object.keys(response).map((name) => ({name: name, value: response[name]})),
    };
    return ajax.call([{
        methodname: 'qtype_musictheory_get_answer_audio',
        args: args,
    }])[0].then((result) => parseJson(result && result.eventsjson, []));
};

/**
 * Reads the playback options from a button.
 *
 * @param {HTMLElement} element
 * @return {Object}
 */
const playbackOptions = (element) => {
    const selectId = element.getAttribute('data-musictheory-instrument-select');
    const select = selectId ? document.getElementById(selectId) : null;
    const instrument = select && select.value
            ? select.value
            : (element.getAttribute('data-musictheory-instrument') || 'piano');
    const tempoSelectId = element.getAttribute('data-musictheory-tempo-select');
    const tempoSelect = tempoSelectId ? document.getElementById(tempoSelectId) : null;
    const tempo = tempoSelect && tempoSelect.value
            ? parseFloat(tempoSelect.value)
            : (parseFloat(element.getAttribute('data-musictheory-tempo')) || 90);
    const toggleId = element.getAttribute('data-musictheory-metronome-toggle');
    const toggle = toggleId ? document.getElementById(toggleId) : null;
    const metronome = element.getAttribute('data-musictheory-metronome') === '1' && (!toggle || toggle.checked);
    const beatsPerMeasure = parseInt(element.getAttribute('data-musictheory-beats-per-measure'), 10) || 4;
    const countin = element.getAttribute('data-musictheory-countin') === '1';
    const timesig = element.getAttribute('data-musictheory-timesig') || '';

    return {
        tempo: tempo,
        instrument: instrument,
        metronome: metronome,
        beatsPerMeasure: beatsPerMeasure,
        countin: countin,
        timesig: timesig,
    };
};

/**
 * Plays the given events with the button's playback options.
 *
 * @param {HTMLElement} element
 * @param {Array} events
 */
const playEvents = (element, events) => {
    if (events.length) {
        audio.play(events, playbackOptions(element));
    }
};

/**
 * Handles a delegated click on a play button.
 *
 * @param {MouseEvent} event
 */
const handleClick = (event) => {
    const target = event.target;
    const element = target && target.closest ? target.closest('.musictheory-playanswer') : null;
    if (!element || element.disabled) {
        return;
    }

    const live = element.getAttribute('data-musictheory-live') === '1';
    const response = live ? collectResponse(element) : {};
    if (live && Object.keys(response).length === 0) {
        return;
    }

    const limit = parseInt(element.getAttribute('data-musictheory-replaylimit'), 10) || 0;
    let played = parseInt(element.dataset.musictheoryPlayed || '0', 10) || 0;
    if (limit > 0 && played >= limit) {
        element.disabled = true;
        return;
    }
    played++;
    element.dataset.musictheoryPlayed = String(played);
    if (limit > 0 && played >= limit) {
        element.disabled = true;
    }

    audio.resume();
    const staticEvents = parseEvents(element);
    if (!live) {
        playEvents(element, staticEvents);
        return;
    }

    const request = (parseInt(element.dataset.musictheoryRequest || '0', 10) || 0) + 1;
    element.dataset.musictheoryRequest = String(request);
    fetchLiveEvents(element, response).then((events) => {
        if (parseInt(element.dataset.musictheoryRequest, 10) === request) {
            playEvents(element, events);
        }
        return null;
    }).catch(() => {
        if (parseInt(element.dataset.musictheoryRequest, 10) === request) {
            playEvents(element, staticEvents);
        }
    });
};

/**
 * Installs the delegated click listener once.
 */
const init = () => {
    if (document.documentElement.dataset.musictheoryAnswerPlayer === '1') {
        return;
    }
    document.documentElement.dataset.musictheoryAnswerPlayer = '1';
    document.addEventListener('click', handleClick);
};

return {init};

});
