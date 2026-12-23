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
 * Starts Swiper on every Sitastic News block on the page.
 *
 * @module      block_sitastic_news/swiper-init-ticker1
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['block_sitastic_news/motion-controls'], function(MotionControls) {

    // Swiper options that differ from a plain horizontal slide. The structure of the other views comes from the
    // template and CSS.
    var TRANSITIONS = {
        'slide-vertical': {direction: 'vertical'},
        'ticker-vertical': {direction: 'vertical'},
        // Swiper cannot fade vertically, and a cross-fade has no visible direction.
        'fade-vertical': {effect: 'fade', fadeEffect: {crossFade: true}},
        'fade-horizontal': {effect: 'fade', fadeEffect: {crossFade: true}},
        'cube': {
            effect: 'cube',
            cubeEffect: {shadow: true, slideShadows: true, shadowOffset: 20, shadowScale: 0.94}
        },
        'coverflow': {
            effect: 'coverflow',
            coverflowEffect: {rotate: 30, stretch: 0, depth: 100, modifier: 1, slideShadows: true}
        },
        'flip': {
            effect: 'flip',
            flipEffect: {slideShadows: true, limitRotation: true}
        },
        'cards': {
            effect: 'cards',
            cardsEffect: {perSlideOffset: 8, perSlideRotate: 2, rotate: true, slideShadows: true}
        },
        'creative': {
            effect: 'creative',
            creativeEffect: {prev: {shadow: true, translate: ['-20%', 0, -1]}, next: {translate: ['100%', 0, 0]}}
        },
        'slide-horizontal': {},
        'ticker-horizontal': {},
        'magazine': {},
        'image-only': {},
        'text-only': {},
        // These show one image at its natural size, so the height follows the active slide.
        'hero': {autoHeight: true},
        'overlay': {autoHeight: true}
    };

    /**
     * Build the Swiper options for a transition.
     *
     * @param {string} transition
     * @param {number|string} slidesPerView
     * @return {Object} Swiper options.
     */
    function buildConfig(transition, slidesPerView) {
        var options = TRANSITIONS[transition] || TRANSITIONS['slide-vertical'];
        var isTicker = /^ticker-/.test(transition);
        // Every effect except a plain slide shows exactly one item.
        var spv = options.effect ? 1 : Math.min(6, Math.max(1, parseInt(slidesPerView, 10) || 1));
        var sideBySide = spv > 1 && options.direction !== 'vertical';

        return Object.assign({
            effect: 'slide',
            direction: 'horizontal',
            loop: true,
            slidesPerView: spv,
            // Narrow blocks show one slide at a time side by side; the configured count applies from 576px up.
            // Slides that are stacked vertically always fit.
            breakpointsBase: 'container',
            breakpoints: sideBySide ? {"0": {slidesPerView: 1}, "576": {slidesPerView: spv}} : {},
            spaceBetween: 0,
            allowTouchMove: false,
            autoHeight: false, // The CSS sets the height.
            speed: isTicker ? 6000 : 1000,
            autoplay: {
                enabled: false, // The motion controls start it.
                delay: isTicker ? 1 : 3000, // Tickers move on almost immediately, so the movement looks continuous.
                disableOnInteraction: false,
                pauseOnMouseEnter: !isTicker
            }
        }, options);
    }

    // Equalises every hero/overlay slide to the shortest slide's natural display
    // height (without ever upscaling smaller images), so the block doesn't
    // visually jump when Swiper switches slides. Skips when the user has set
    // an explicit --image-height-cap. Each row uses its own width context:
    // hero rows measure the .news-hero-image column (~50%); overlay rows
    // measure the row itself (full slide width).
    /**
     * Cap hero/overlay images to the shortest slide.
     *
     * @param {HTMLElement} el The Swiper element.
     * @param {Object} mainSwiper The Swiper instance.
     */
    function equaliseRowHeights(el, mainSwiper) {
        if (getComputedStyle(el).getPropertyValue('--image-height-cap').trim()) {
            return; // User-defined cap wins.
        }
        var rows = el.querySelectorAll('.news-row--hero, .news-row--overlay');
        if (!rows.length) {
            return;
        }
        // Reset previously applied max-heights so we re-measure natural display.
        rows.forEach(function(row) {
            var img = row.querySelector('img');
            if (img) {
                img.style.maxHeight = '';
            }
        });

        var displayHeights = [];
        rows.forEach(function(row) {
            var img = row.querySelector('img');
            if (!img || !img.naturalWidth || !img.naturalHeight) {
                return;
            }
            var widthContainer = row.classList.contains('news-row--hero')
                ? row.querySelector('.news-hero-image')
                : row;
            if (!widthContainer) {
                return;
            }
            var cw = widthContainer.offsetWidth;
            if (cw <= 0) {
                return;
            }
            // Never upscale: rendered width is capped at natural width.
            var renderedW = Math.min(img.naturalWidth, cw);
            var renderedH = (renderedW / img.naturalWidth) * img.naturalHeight;
            displayHeights.push(renderedH);
        });
        if (!displayHeights.length) {
            return;
        }

        var minHeight = Math.min.apply(null, displayHeights);
        rows.forEach(function(row) {
            var img = row.querySelector('img');
            if (img) {
                img.style.maxHeight = minHeight + 'px';
            }
        });
        if (mainSwiper && mainSwiper.update) {
            mainSwiper.update();
        }
    }

    /**
     * Run a callback once all hero/overlay images have loaded or failed.
     *
     * @param {HTMLElement} el The Swiper element.
     * @param {Function} callback Called once.
     */
    function whenAllImagesLoaded(el, callback) {
        var imgs = el.querySelectorAll('.news-row--hero img, .news-row--overlay img');
        if (!imgs.length) {
            callback();
            return;
        }
        var pending = imgs.length;
        /** Count one image as finished. */
        function done() {
            pending -= 1;
            if (pending <= 0) {
                callback();
            }
        }
        Array.prototype.forEach.call(imgs, function(img) {
            // An image that failed is complete too, and sends no further event.
            if (img.complete) {
                done();
            } else {
                img.addEventListener('load', done, {once: true});
                img.addEventListener('error', done, {once: true});
            }
        });
    }

    /**
     * Connect the pause, previous and next buttons to a Swiper.
     *
     * @param {HTMLElement} el The Swiper element.
     * @param {Object} swiper The Swiper instance.
     * @param {HTMLElement} controls The .news-controls element.
     */
    function connectControls(el, swiper, controls) {
        var isTicker = (el.dataset.transition || '').indexOf('ticker-') === 0;
        var handlers = {
            stepPauses: isTicker,
            play: function() {
                if (!isTicker || el.dataset.frozen !== '1') {
                    swiper.autoplay.start();
                    return;
                }
                // Finish the interrupted slide before continuing.
                delete el.dataset.frozen;
                var start = function() {
                    swiper.off('transitionEnd', start);
                    if (el.dataset.frozen !== '1') {
                        swiper.autoplay.start();
                    }
                };
                swiper.on('transitionEnd', start);
                if (!swiper.slideTo(swiper.activeIndex)) {
                    // The slide is already in place, so there is no transition to wait for.
                    start();
                }
            },
            pause: function() {
                swiper.autoplay.stop();
                if (isTicker) {
                    // One ticker step takes seconds, so stop it where it is.
                    var position = swiper.getTranslate();
                    swiper.setTransition(0);
                    swiper.setTranslate(position);
                    swiper.animating = false;
                    el.dataset.frozen = '1';
                }
            }
        };
        // A ticker takes seconds for one item, which is too slow for a button.
        var speed = isTicker ? 300 : undefined;
        handlers.previous = function() {
            if (!swiper.params.loop && swiper.isBeginning) {
                swiper.slideTo(swiper.slides.length - 1, speed);
            } else {
                swiper.slidePrev(speed);
            }
        };
        handlers.next = function() {
            if (!swiper.params.loop && swiper.isEnd) {
                swiper.slideTo(0, speed);
            } else {
                swiper.slideNext(speed);
            }
        };
        MotionControls.bind(el, controls, handlers);

        // Without anything to slide to there is nothing to control.
        var update = function() {
            controls.hidden = swiper.isLocked;
        };
        swiper.on('lock unlock', update);
        update();
    }

    return {
        // Reads per-element data-transition and data-slides-per-view, so multiple
        // blocks on the same page each get their own configuration.
        init: function() {
            if (typeof window.Swiper === 'undefined') {
                return;
            }
            document.querySelectorAll('.news-ticker.swiper').forEach(function(el) {
                if (el.dataset.swiperInitialised === '1') {
                    return;
                }
                var transition = el.dataset.transition || 'slide-vertical';
                var spv = el.dataset.slidesPerView || 1;
                var config = buildConfig(transition, spv);
                // Looping needs more slides than are visible at once.
                if (el.querySelectorAll('.swiper-slide').length <= config.slidesPerView) {
                    config.loop = false;
                }

                // Hero layout: pair the main Swiper with its sibling thumbnail
                // strip via Swiper's built-in thumbs module.
                var container = el.closest('.news-container');
                var thumbsEl = container && container.querySelector('.news-thumbs.swiper');
                if (thumbsEl && thumbsEl.dataset.swiperInitialised !== '1') {
                    /* global Swiper */
                    var thumbsSwiper = new Swiper(thumbsEl, {
                        slidesPerView: 'auto',
                        spaceBetween: 8,
                        watchSlidesProgress: true,
                        slideToClickedSlide: true,
                        allowTouchMove: true,
                        loop: false
                    });
                    thumbsEl.dataset.swiperInitialised = '1';
                    config.thumbs = {swiper: thumbsSwiper};
                    // Swiper's thumbs module is happiest without loop on the main.
                    config.loop = false;
                }

                var mainSwiper = new Swiper(el, config);
                el.dataset.swiperInitialised = '1';
                var controls = container && container.querySelector('.news-controls');
                if (controls && el.querySelectorAll('.swiper-slide').length > 1) {
                    connectControls(el, mainSwiper, controls);
                }

                // Equalise heights for layouts whose slides naturally vary
                // (hero, overlay) so the block doesn't visually jump between
                // slides as Swiper cycles. No-op for other layouts.
                var hasFlexImageRows = !!el.querySelector('.news-row--hero, .news-row--overlay');
                if (hasFlexImageRows) {
                    whenAllImagesLoaded(el, function() {
                        equaliseRowHeights(el, mainSwiper);
                    });
                    var resizeT;
                    window.addEventListener('resize', function onResize() {
                        clearTimeout(resizeT);
                        if (!el.isConnected) {
                            window.removeEventListener('resize', onResize);
                            return;
                        }
                        resizeT = setTimeout(function() {
                            equaliseRowHeights(el, mainSwiper);
                        }, 200);
                    });
                }
            });
        }
    };
});
