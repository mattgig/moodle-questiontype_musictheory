define(['qtype_musictheory/notation'], function(notation) {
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
 * Parsing and formatting for single-note event tokens used by the melody and
 * polyphony editors.
 *
 * @module     qtype_musictheory/noteevent
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



const {durationBeats} = notation;

/**
 * Parses a note/rest event token such as 'Cn4:q' or 'R:h'.
 *
 * @param {String} token
 * @return {Object|null}
 */
const parseNoteEvent = (token) => {
    const parts = token.split(':');
    if (parts.length !== 2) {
        return null;
    }
    const duration = parts[1];
    if (durationBeats(duration) === 0) {
        return null;
    }
    if (parts[0] === 'R') {
        return {rest: true, duration};
    }
    const match = parts[0].match(/^([A-G])(n|#|b|x|bb)?(\d)$/);
    if (!match) {
        return null;
    }
    return {
        rest: false,
        letter: match[1],
        accidental: match[2] && match[2] !== '' ? match[2] : 'n',
        register: parseInt(match[3], 10),
        duration,
    };
};

/**
 * Formats a note/rest event as a token.
 *
 * @param {Object} event
 * @return {String}
 */
const formatNoteEvent = (event) => {
    if (event.rest) {
        return 'R:' + event.duration;
    }
    return event.letter + event.accidental + event.register + ':' + event.duration;
};

return {parseNoteEvent, formatNoteEvent};

});
