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

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(static_layouts::class)]
/**
 * Tests for the static layouts.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_sitastic_news\static_layouts
 */
final class static_layouts_test extends \advanced_testcase {
    /**
     * Every static layout has its settings and a preview, and does not need a minimum number of items.
     */
    public function test_all_layouts(): void {
        global $CFG;
        foreach (static_layouts::TRANSITIONS as $layout) {
            $this->assertArrayHasKey($layout, static_layouts::DEFAULT_COUNTS);
            $this->assertArrayHasKey($layout, static_layouts::DEFAULT_HEIGHTS);
            $this->assertFileExists($CFG->dirroot . "/blocks/sitastic_news/pix/transitions/$layout.svg");
            $context = static_layouts::extend(['items' => [(object)['title' => 'One']]], $layout);
            $this->assertTrue($context['is_static']);
            $this->assertSame('01', $context['items'][0]->number);
        }
        $this->assertFalse(static_layouts::is_static('cube'));
    }

    /**
     * The number of columns is limited, and featured layouts name their tiles.
     */
    public function test_columns_and_tiles(): void {
        $items = array_map(fn($i) => (object)['title' => $i], range(1, 6));
        $this->assertSame(2, static_layouts::extend(['items' => $items], 'grid', 0)['columns']);
        $this->assertSame(4, static_layouts::extend(['items' => $items], 'grid', 9)['columns']);
        $tiles = static_layouts::extend(['items' => $items], 'hero-left')['feat'];
        $this->assertSame(['h', 'a', 'b', 'c'], array_column($tiles, 'slot'));
    }

    /**
     * The views with a maximum show exactly that many of twelve items.
     */
    public function test_maximum_items(): void {
        $slots = [
            'mosaic' => ['mosaic_big', 'mosaic_side', 'mosaic_small'],
            'lead-list' => ['lead', 'rest'],
            'spotlight' => ['spot'],
        ];
        foreach (static_layouts::MAX_ITEMS as $layout => $maximum) {
            $items = array_map(fn($i) => (object)['title' => $i], range(1, 12));
            $context = static_layouts::extend(['items' => $items], $layout);
            $shown = array_sum(array_map(fn($slot) => count($context[$slot]), $slots[$layout] ?? ['feat']));
            $this->assertSame($maximum, $shown, $layout);
        }
    }
}
