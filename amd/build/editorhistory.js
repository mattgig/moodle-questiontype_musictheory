define([], function() {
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
 * Snapshot based undo/redo history shared by the canvas editors.
 *
 * @module     qtype_musictheory/editorhistory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Returns a deep copy of a plain editor state object.
 *
 * @param {Object} value
 * @return {Object}
 */
const snapshot = (value) => JSON.parse(JSON.stringify(value));

/**
 * Creates a bounded undo/redo history.
 *
 * @param {Number} limit Maximum number of undo steps.
 * @return {Object}
 */
const createHistory = (limit = 50) => {
    let past = [];
    let future = [];

    return {
        /**
         * Records the state before a mutation.
         *
         * @param {Object} state
         */
        record(state) {
            past.push(state);
            if (past.length > limit) {
                past.shift();
            }
            future = [];
        },

        /**
         * Moves one step back.
         *
         * @param {Object} current The current state.
         * @return {Object|null}
         */
        undo(current) {
            if (!past.length) {
                return null;
            }
            future.push(current);
            return past.pop();
        },

        /**
         * Moves one step forward.
         *
         * @param {Object} current The current state.
         * @return {Object|null}
         */
        redo(current) {
            if (!future.length) {
                return null;
            }
            past.push(current);
            return future.pop();
        },

        /**
         * @return {Boolean}
         */
        canUndo() {
            return past.length > 0;
        },

        /**
         * @return {Boolean}
         */
        canRedo() {
            return future.length > 0;
        },

        /**
         * Clears the history, for example when switching to ABC input.
         */
        reset() {
            past = [];
            future = [];
        },
    };
};

return {snapshot, createHistory};

});
