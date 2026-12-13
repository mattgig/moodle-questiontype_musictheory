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
 * Shared play/stop icon helper for playback buttons.
 *
 * @module     qtype_musictheory/playbackicon
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Replaces a button label with a play/stop icon and text.
 *
 * @param {HTMLElement} button
 * @param {String} type 'play' or 'stop'.
 * @param {String} label
 */
const apply = (button, type, label) => {
    button.textContent = '';
    const icon = document.createElement('span');
    icon.className = type === 'stop' ? 'musictheory-stop-icon' : 'musictheory-play-icon';
    icon.setAttribute('aria-hidden', 'true');
    button.appendChild(icon);
    const text = document.createElement('span');
    text.className = 'musictheory-play-label';
    text.textContent = label;
    button.appendChild(text);
};

return {apply};

});
