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
 * Selection action bar shared by the canvas editors.
 *
 * @module     qtype_musictheory/editorselection
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



const {makeButton} = notation;

/**
 * Builds the selection controls inside the given container.
 *
 * @param {HTMLElement} container
 * @param {Object} params
 * @param {Object} handlers Callbacks: onDelete, onMove, onInsert, onDone, onToggleRest.
 * @return {Object}
 */
const createSelectionControls = (container, params, handlers) => {
    container.classList.add('musictheory-selection-controls');
    container.setAttribute('role', 'toolbar');
    container.setAttribute('aria-label', params.strselectioncontrols || 'Selection');

    const label = document.createElement('span');
    label.className = 'musictheory-selection-label';
    label.setAttribute('aria-live', 'polite');
    container.appendChild(label);

    const make = (text, handler, className) => {
        const button = makeButton(text, className || 'btn btn-outline-secondary btn-sm', handler);
        container.appendChild(button);
        return button;
    };

    const toggleRest = handlers.onToggleRest
            ? make(params.strtogglerest || 'Toggle rest', () => handlers.onToggleRest())
            : null;
    const moveLeft = make(params.strmoveleft || 'Move left', () => handlers.onMove(-1));
    const moveRight = make(params.strmoveright || 'Move right', () => handlers.onMove(1));
    const insertBefore = make(params.strinsertbefore || 'Insert before', () => handlers.onInsert(-1));
    const insertAfter = make(params.strinsertafter || 'Insert after', () => handlers.onInsert(1));
    const remove = make(params.strdeleteselected || 'Delete', () => handlers.onDelete(),
            'btn btn-outline-danger btn-sm');
    const done = make(params.strdoneselect || 'Done', () => handlers.onDone());

    const update = (info) => {
        const visible = !!info && info.visible !== false;
        container.classList.toggle('is-empty', !visible);
        if (!visible) {
            label.textContent = '';
            return;
        }
        label.textContent = info.label || '';
        if (toggleRest) {
            toggleRest.disabled = !info.canToggleRest;
        }
        moveLeft.disabled = !info.canMoveLeft;
        moveRight.disabled = !info.canMoveRight;
        insertBefore.disabled = !info.canInsert;
        insertAfter.disabled = !info.canInsert;
        remove.disabled = false;
        done.disabled = false;
    };

    update({visible: false});

    return {update};
};

return {createSelectionControls};

});
