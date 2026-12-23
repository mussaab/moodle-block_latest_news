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

namespace block_latest_news;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(item_helper::class)]
/**
 * Tests for the shared item helpers.
 *
 * @package     block_latest_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_latest_news\item_helper
 */
final class item_helper_test extends \advanced_testcase {
    /**
     * The first image on this site is used, images on other servers never are.
     *
     * @param string $html
     * @param string|null $expected Path below the site address, null for no image.
     */
    #[DataProvider('image_provider')]
    public function test_first_html_image(string $html, ?string $expected): void {
        global $CFG;
        $html = str_replace('WWWROOT', $CFG->wwwroot, $html);
        $expected = $expected === null ? null : str_replace('WWWROOT', $CFG->wwwroot, $expected);
        $this->assertSame($expected, item_helper::first_html_image($html, 5, 'mod_forum', 'post', 9));
    }

    /**
     * Post texts and the image to show.
     *
     * @return array
     */
    public static function image_provider(): array {
        return [
            'none' => ['<p>Text</p>', null],
            'empty' => ['', null],
            'uploaded' => ['<p><img src="@@PLUGINFILE@@/a.png"></p>', 'WWWROOT/pluginfile.php/5/mod_forum/post/9/a.png'],
            'unquoted' => ['<img alt="a > b" src=@@PLUGINFILE@@/a.png>', 'WWWROOT/pluginfile.php/5/mod_forum/post/9/a.png'],
            'lazy' => ['<img data-src="x.png" src="WWWROOT/b.png?a=1&amp;b=2">', 'WWWROOT/b.png?a=1&b=2'],
            'server relative' => ['<img src="/c.png">', '/c.png'],
            'other server' => ['<img src="https://example.org/t.gif">', null],
            'other server, no protocol' => ['<img src="//example.org/t.gif">', null],
            'similar address' => ['<img src="WWWROOT.example.org/t.gif">', null],
            'other server first' => ['<img src="https://example.org/t.gif"><img src="WWWROOT/b.png">', 'WWWROOT/b.png'],
        ];
    }

    /**
     * Titles are plain text, because the template escapes them.
     */
    public function test_plain_string(): void {
        $this->assertSame('A & B "c"', item_helper::plain_string('<b>A</b> &amp; B "c"', \context_system::instance()));
        $this->assertSame('', item_helper::plain_string(null, \context_system::instance()));
    }
}
