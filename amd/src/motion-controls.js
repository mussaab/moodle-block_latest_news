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
 * Pause, play, previous and next buttons for moving news views.
 *
 * Nothing moves until this module has provided a way to stop it, and nothing starts by itself
 * for people who ask their device for reduced motion.
 *
 * @module      block_latest_news/motion-controls
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['theme_boost/bootstrap/carousel'], function(CarouselModule) {

    var Carousel = CarouselModule.default || CarouselModule;
    var CAROUSEL_INTERVAL = 5000;

    /**
     * Whether the visitor asked for reduced motion.
     *
     * @return {boolean}
     */
    function prefersReducedMotion() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    /**
     * Connect the buttons to a moving element.
     *
     * Motion also stops while keyboard focus is inside the moving element.
     *
     * @param {HTMLElement} moving The moving element.
     * @param {HTMLElement} controls The .news-controls element.
     * @param {Object} handlers play and pause functions, optionally previous and next.
     */
    function bind(moving, controls, handlers) {
        var toggle = controls.querySelector('[data-action="toggle"]');
        var wantsMotion = !prefersReducedMotion();
        var running = false;

        /** Start or stop so that the element matches what the visitor wants. */
        function apply() {
            var shouldRun = wantsMotion && !moving.contains(document.activeElement);
            if (shouldRun !== running) {
                running = shouldRun;
                handlers[running ? 'play' : 'pause']();
            }
            var label = wantsMotion ? toggle.dataset.labelPause : toggle.dataset.labelPlay;
            toggle.setAttribute('aria-label', label);
            toggle.title = label;
            toggle.classList.toggle('is-paused', !wantsMotion);
        }

        toggle.addEventListener('click', function() {
            wantsMotion = !wantsMotion;
            apply();
        });
        ['previous', 'next'].forEach(function(action) {
            var button = controls.querySelector('[data-action="' + action + '"]');
            button.hidden = !handlers[action];
            if (handlers[action]) {
                button.addEventListener('click', handlers[action]);
            }
        });
        moving.addEventListener('focusin', apply);
        moving.addEventListener('focusout', function() {
            // The new active element is only known after the event.
            setTimeout(apply, 0);
        });

        controls.hidden = false;
        apply();
    }

    /**
     * Start the scrolling headline bar.
     *
     * @param {string} id Id of the .news-tbar element.
     */
    function initTickerBar(id) {
        var bar = document.getElementById(id);
        if (!bar) {
            return;
        }
        bind(bar, bar.parentNode.querySelector('.news-controls'), {
            play: function() {
                bar.classList.add('is-moving');
                bar.classList.remove('is-paused');
            },
            pause: function() {
                bar.classList.add('is-paused');
            }
        });
    }

    /**
     * Start the slider with headlines.
     *
     * @param {string} id Id of the .carousel element.
     */
    function initCarousel(id) {
        var element = document.getElementById(id);
        if (!element || element.querySelectorAll('.carousel-item').length < 2) {
            return;
        }
        var carousel = Carousel.getOrCreateInstance(element);
        var timer = null;
        bind(element, element.parentNode.querySelector('.news-controls'), {
            play: function() {
                timer = setInterval(function() {
                    if (!document.hidden && !element.matches(':hover')) {
                        carousel.next();
                    }
                }, CAROUSEL_INTERVAL);
            },
            pause: function() {
                clearInterval(timer);
            },
            previous: function() {
                carousel.prev();
            },
            next: function() {
                carousel.next();
            }
        });
    }

    return {
        bind: bind,
        initTickerBar: initTickerBar,
        initCarousel: initCarousel
    };
});
