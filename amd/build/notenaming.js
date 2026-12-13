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
 * Synchronises combined note selects with their hidden letter/accidental
 * fields, and relabels teacher selects when the naming system changes.
 *
 * @module     qtype_musictheory/notenaming
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Updates the hidden fields from the combined select value.
 *
 * @param {HTMLSelectElement} select
 */
const syncHidden = (select) => {
    const letterfield = select.getAttribute('data-letter-field');
    const accidentalfield = select.getAttribute('data-accidental-field');
    const letterinput = document.querySelector('input[name="' + letterfield + '"]');
    const accidentalinput = document.querySelector('input[name="' + accidentalfield + '"]');
    if (!letterinput || !accidentalinput) {
        return;
    }
    const value = select.value || '';
    letterinput.value = value ? value.substring(0, 1) : '';
    accidentalinput.value = value ? value.substring(1) : '';
};

/**
 * Updates the combined select from its hidden fields.
 *
 * @param {HTMLSelectElement} select
 */
const syncFromHidden = (select) => {
    const letterfield = select.getAttribute('data-letter-field');
    const accidentalfield = select.getAttribute('data-accidental-field');
    const letterinput = document.querySelector('input[name="' + letterfield + '"]');
    const accidentalinput = document.querySelector('input[name="' + accidentalfield + '"]');
    if (!letterinput || !accidentalinput) {
        return;
    }
    if (letterinput.value) {
        select.value = letterinput.value + (accidentalinput.value || 'n');
    } else if (select.value) {
        syncHidden(select);
    }
};

/**
 * Relabels a teacher combined select for the selected naming system.
 *
 * @param {HTMLSelectElement} select
 * @param {String} system
 */
const relabel = (select, system) => {
    const raw = select.getAttribute('data-musictheory-note-labels');
    if (!raw) {
        return;
    }
    let labels;
    try {
        labels = JSON.parse(raw);
    } catch (e) {
        return;
    }
    select.setAttribute('data-system', system);
    Array.prototype.forEach.call(select.options, (option) => {
        if (option.value && labels[option.value] && labels[option.value][system]) {
            option.textContent = labels[option.value][system];
        }
    });
};

/**
 * Initialises all note-naming controls.
 */
const init = () => {
    const selects = document.querySelectorAll('[data-musictheory-note-select]');
    Array.prototype.forEach.call(selects, (select) => {
        if (select.dataset.musictheoryNoteBound === '1') {
            return;
        }
        select.dataset.musictheoryNoteBound = '1';
        syncFromHidden(select);
        select.addEventListener('change', () => syncHidden(select));
    });

    const naming = document.getElementById('id_musictheory_notenaming');
    if (!naming) {
        return;
    }
    const applyNaming = () => {
        const system = naming.value ||
                naming.getAttribute('data-musictheory-site-default') || 'english';
        Array.prototype.forEach.call(selects, (select) => relabel(select, system));
    };
    if (naming.dataset.musictheoryNamingBound !== '1') {
        naming.dataset.musictheoryNamingBound = '1';
        naming.addEventListener('change', applyNaming);
    }
    applyNaming();
};

return {init};

});
