<?php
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

namespace block_sitastic_news;

/**
 * Non-animated ("static") views: grid, overlay grid, thumbnail list, numbered list and hero mosaic.
 *
 * Shared by the block and filter_sitastic so both build identical template context.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class static_layouts {
    /** @var string[] Transition values that map to a static view (the view name equals the value). */
    public const TRANSITIONS = [
        'grid', 'overlay-grid', 'list', 'numbered', 'mosaic',
        'lead-list', 'spotlight', 'timeline', 'title-thumb',
        'hero-left', 'hero-right', 'hero-center', 'hero-top', 'hero-bottom', 'grid-2x2',
        'card-row', 'portrait-row', 'ticker-bar', 'slider-headlines',
    ];

    /** @var string[] Layouts that share the "featured" four-tile grid, mapped to their CSS variant. */
    public const FEATURED = [
        'hero-left' => 'left', 'hero-right' => 'right', 'hero-center' => 'center',
        'hero-top' => 'top', 'hero-bottom' => 'bottom', 'grid-2x2' => 'eq',
    ];

    /** @var int[] Sensible number of items for each static view. */
    public const DEFAULT_COUNTS = [
        'grid' => 4, 'overlay-grid' => 4, 'list' => 4, 'numbered' => 5, 'mosaic' => 6,
        'lead-list' => 5, 'spotlight' => 1, 'timeline' => 5, 'title-thumb' => 4,
        'hero-left' => 4, 'hero-right' => 4, 'hero-center' => 4, 'hero-top' => 4, 'hero-bottom' => 4, 'grid-2x2' => 4,
        'card-row' => 6, 'portrait-row' => 6, 'ticker-bar' => 6, 'slider-headlines' => 5,
    ];

    /** @var int[] Views that show at most this many items, whatever number was chosen. */
    public const MAX_ITEMS = [
        'mosaic' => 6, 'lead-list' => 5, 'spotlight' => 1,
        'hero-left' => 4, 'hero-right' => 4, 'hero-center' => 4, 'hero-top' => 4, 'hero-bottom' => 4, 'grid-2x2' => 4,
    ];

    /** @var int[] Default image heights in px for the static views. */
    public const DEFAULT_HEIGHTS = [
        'grid' => 160, 'overlay-grid' => 200, 'list' => 56, 'numbered' => 50, 'mosaic' => 200,
        'lead-list' => 200, 'spotlight' => 260, 'timeline' => 50, 'title-thumb' => 56,
        'hero-left' => 150, 'hero-right' => 150, 'hero-center' => 150, 'hero-top' => 170, 'hero-bottom' => 170, 'grid-2x2' => 150,
        'card-row' => 280, 'portrait-row' => 260, 'ticker-bar' => 50, 'slider-headlines' => 300,
    ];

    /**
     * Whether a transition is one of the static views.
     *
     * @param string $transition
     * @return bool
     */
    public static function is_static(string $transition): bool {
        return in_array($transition, self::TRANSITIONS, true);
    }

    /**
     * Add the static-view flags and data to a template context.
     *
     * @param array $ctx Context already built for vertical_news_ticker.
     * @param string $transition Selected transition value.
     * @param int $columns Columns for grid and overlay-grid (2-4).
     * @return array The extended context.
     */
    public static function extend(array $ctx, string $transition, int $columns = 3): array {
        $static = self::is_static($transition);
        $items = array_values((array)($ctx['items'] ?? []));

        $ctx['is_static'] = $static;
        $ctx['columns'] = max(2, min(4, $columns));
        $ctx['is_grid'] = $transition === 'grid';
        $ctx['is_overlaygrid'] = $transition === 'overlay-grid';
        $ctx['is_list'] = $transition === 'list';
        $ctx['is_numbered'] = $transition === 'numbered';
        $ctx['is_mosaic'] = $transition === 'mosaic';
        $ctx['is_leadlist'] = $transition === 'lead-list';
        $ctx['is_spotlight'] = $transition === 'spotlight';
        $ctx['is_timeline'] = $transition === 'timeline';
        $ctx['is_titlethumb'] = $transition === 'title-thumb';
        $ctx['is_featured'] = isset(self::FEATURED[$transition]);
        $ctx['featvariant'] = self::FEATURED[$transition] ?? '';
        $ctx['is_hrow'] = in_array($transition, ['card-row', 'portrait-row'], true);
        $ctx['is_tickerbar'] = $transition === 'ticker-bar';
        $ctx['is_sliderhl'] = $transition === 'slider-headlines';

        if ($static) {
            foreach ($items as $i => $item) {
                $item->number = sprintf('%02d', $i + 1);
                $item->idx = $i;
                $item->first = $i === 0;
            }
            $ctx['items'] = $items;
            $ctx['mosaic_big'] = array_slice($items, 0, 1);
            $ctx['mosaic_side'] = array_slice($items, 1, 2);
            $ctx['mosaic_small'] = array_slice($items, 3, 3);
            $ctx['lead'] = array_slice($items, 0, 1);
            $ctx['rest'] = array_slice($items, 1, 4);
            $ctx['spot'] = array_slice($items, 0, 1);
            // Featured grids: hero first, then the three other tiles (slot names drive the CSS grid areas).
            $feat = [];
            foreach (array_slice($items, 0, 4) as $i => $item) {
                $tile = clone $item;
                $tile->slot = ['h', 'a', 'b', 'c'][$i];
                $feat[] = $tile;
            }
            $ctx['feat'] = $feat;
        }
        return $ctx;
    }
}
