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
 * Behaviour for the music theory question editing form.
 *
 * @module     qtype_musictheory/editform
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

let initialised = false;

var getGroupCheckboxes = function(field) {
        var checkboxes = document.querySelectorAll('input[type="checkbox"]');
        var matches = [];
        for (var i = 0; i < checkboxes.length; i++) {
            if (checkboxes[i].name.indexOf(field + '[') === 0) {
                matches.push(checkboxes[i]);
            }
        }
        return matches;
    };

    var updateSummary = function(field) {
        var summary = document.querySelector('[data-musictheory-checkbox-summary="' + field + '"]');
        if (!summary) {
            return;
        }
        var checkboxes = getGroupCheckboxes(field);
        var count = 0;
        for (var i = 0; i < checkboxes.length; i++) {
            if (checkboxes[i].checked) {
                count++;
            }
        }
        var template = summary.getAttribute('data-musictheory-checkbox-template') || '{$a} selected';
        summary.textContent = template.replace('{$a}', count);
    };

    var setGroup = function(field, values) {
        var checkboxes = getGroupCheckboxes(field);
        for (var i = 0; i < checkboxes.length; i++) {
            checkboxes[i].checked = values.indexOf(checkboxes[i].value) !== -1;
        }
        updateSummary(field);
    };

    var initCheckboxGroups = function() {
        var summaries = document.querySelectorAll('[data-musictheory-checkbox-summary]');
        for (var i = 0; i < summaries.length; i++) {
            var field = summaries[i].getAttribute('data-musictheory-checkbox-summary');
            var checkboxes = getGroupCheckboxes(field);
            for (var j = 0; j < checkboxes.length; j++) {
                checkboxes[j].addEventListener('change', function() {
                    updateSummary(this.name.substring(0, this.name.indexOf('[')));
                });
            }
            updateSummary(field);
        }

        var buttons = document.querySelectorAll('[data-musictheory-checkbox-action]');
        for (var k = 0; k < buttons.length; k++) {
            buttons[k].addEventListener('click', function() {
                var field = this.getAttribute('data-musictheory-checkbox-field');
                var action = this.getAttribute('data-musictheory-checkbox-action');
                if (action === 'all') {
                    var all = getGroupCheckboxes(field);
                    var values = [];
                    for (var i = 0; i < all.length; i++) {
                        values.push(all[i].value);
                    }
                    setGroup(field, values);
                } else if (action === 'none') {
                    setGroup(field, []);
                } else if (action === 'set') {
                    var raw = this.getAttribute('data-musictheory-checkbox-values') || '';
                    setGroup(field, raw ? raw.split(',') : []);
                }
            });
        }
    };

    var initPreviewToggles = function() {
        var toggles = document.querySelectorAll('[data-musictheory-preview-toggle]');
        for (var i = 0; i < toggles.length; i++) {
            toggles[i].addEventListener('click', function() {
                var target = document.getElementById(this.getAttribute('data-musictheory-preview-toggle'));
                if (!target) {
                    return;
                }
                target.hidden = !target.hidden;
                var show = this.getAttribute('data-musictheory-preview-show') || '';
                var hide = this.getAttribute('data-musictheory-preview-hide') || '';
                this.textContent = target.hidden ? show : hide;
            });
        }
    };

    var initCompositionPresets = function() {
        var presets = document.querySelectorAll('select[name="musictheory_compositionpreset"]');
        for (var i = 0; i < presets.length; i++) {
            var preset = presets[i];
            var update = function() {
                var custom = this.value === 'custom';
                var controls = document.querySelectorAll('.musictheory-composition-custom');
                for (var j = 0; j < controls.length; j++) {
                    var item = controls[j].closest('.fitem') || controls[j];
                    item.style.display = custom ? '' : 'none';
                }
            };
            preset.addEventListener('change', update);
            update.call(preset);
        }
    };

    var initGenerationButtons = function() {
        var buttons = document.querySelectorAll('[data-musictheory-target]');
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].addEventListener('click', function(event) {
                var target = document.getElementById(this.getAttribute('data-musictheory-target'));
                if (!target) {
                    return;
                }
                var value = (target.value || '').trim();
                if (!value) {
                    return;
                }
                var message = this.getAttribute('data-musictheory-confirm') ||
                        'Replace the current material with generated material?';
                if (!window.confirm(message)) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            });
        }
    };

    var scrollToPreview = function() {
        var preview = document.querySelector('.musictheory-form-preview');
        if (preview && preview.scrollIntoView) {
            window.setTimeout(function() {
                preview.scrollIntoView({block: 'nearest'});
            }, 50);
        }
    };

const init = function() {
    if (initialised) {
        return;
    }
    initialised = true;
    var updatebtn = document.getElementById('id_musictheory_updatemusicqtype');
    if (updatebtn) {
        updatebtn.style.display = 'none';
    }

    var qtypeselect = document.getElementById('id_musictheory_musicqtype');
    if (qtypeselect) {
        qtypeselect.addEventListener('change', function() {
            var btn = document.getElementById('id_musictheory_updatemusicqtype');
            if (btn) {
                btn.click();
            }
        });
    }

    initCheckboxGroups();
    initPreviewToggles();
    initCompositionPresets();
    initGenerationButtons();
    scrollToPreview();
};

return {init};

});
