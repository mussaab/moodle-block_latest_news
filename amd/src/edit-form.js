// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Thumbnail gallery and colour pickers in the block settings.
 *
 * @module      block_sitastic_news/edit-form
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {

    var listening = false;

    /**
     * Find a setting in the same form.
     *
     * @param {HTMLElement} element
     * @param {string} name
     * @return {HTMLElement|null}
     */
    function setting(element, name) {
        var form = element.closest('form');
        return form && form.querySelector('[name="' + name + '"]');
    }

    /**
     * Mark the selected transition in the gallery.
     *
     * @param {HTMLElement} gallery
     * @param {string} value
     */
    function mark(gallery, value) {
        gallery.querySelectorAll('[data-transition-choice]').forEach(function(button) {
            var selected = button.dataset.transitionChoice === value;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    }

    /**
     * Select the clicked transition.
     *
     * @param {HTMLElement} button
     */
    function choose(button) {
        var select = setting(button, 'config_transition');
        if (!select) {
            return;
        }
        select.value = button.dataset.transitionChoice;
        // Lets the form enable and disable the settings that depend on the transition.
        select.dispatchEvent(new Event('change', {bubbles: true}));
        mark(button.parentNode, select.value);
    }

    /**
     * Copy a picked colour into the setting that is saved.
     *
     * @param {Event} event
     */
    function copyColour(event) {
        var picker = event.target.closest('[data-colour-for]');
        var target = picker && setting(picker, picker.dataset.colourFor);
        if (target) {
            target.value = picker.value;
        }
    }

    /**
     * Prepare the settings form that was just shown.
     */
    function init() {
        document.querySelectorAll('.block-sitastic-news-transitions').forEach(function(gallery) {
            var select = setting(gallery, 'config_transition');
            var row = select && select.closest('.fitem');
            if (row) {
                row.classList.add('d-none');
                // A form that is shown again because of an error has values that are not saved yet.
                mark(gallery, select.value);
            }
        });
        document.querySelectorAll('[data-colour-for]').forEach(function(picker) {
            var source = setting(picker, picker.dataset.colourFor);
            if (source && source.value) {
                picker.value = source.value;
            }
        });
        if (listening) {
            return;
        }
        listening = true;
        document.addEventListener('click', function(event) {
            var button = event.target.closest('[data-transition-choice]');
            if (button) {
                choose(button);
            }
        });
        document.addEventListener('input', copyColour);
        document.addEventListener('change', copyColour);
    }

    return {init: init};
});
