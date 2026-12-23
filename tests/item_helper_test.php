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

    /**
     * Summaries are readable plain text of a limited length.
     */
    public function test_summary(): void {
        $context = \context_system::instance();
        $this->assertSame('', item_helper::summary(null, FORMAT_HTML, $context, 80));
        $html = '<style>p {}</style><p>One<br>two</p><script>alert(1)</script><ul><li>three</li><li>four</li></ul>';
        $this->assertSame('One two three four', item_helper::summary($html, FORMAT_HTML, $context, 80));
        $this->assertSame('1 < 2 <b>', item_helper::summary('1 < 2 <b>', FORMAT_PLAIN, $context, 80));
        $this->assertSame('Bold text', item_helper::summary('**Bold** text', FORMAT_MARKDOWN, $context, 80));
        $long = item_helper::summary(str_repeat('word ', 100), FORMAT_HTML, $context, 80);
        $this->assertLessThanOrEqual(80, \core_text::strlen($long));
        $this->assertStringEndsWith('...', $long);
    }

    /**
     * Only items from the chosen number of days are new. Items from the future are not.
     */
    public function test_new_badge(): void {
        $clock = $this->mock_clock_with_frozen();
        $isnew = function (int $age, int $days) use ($clock): bool {
            $item = new \stdClass();
            $time = $clock->time() - $age;
            item_helper::add_extras($item, ['newdays' => $days], $time, '', FORMAT_HTML, \context_system::instance());
            return $item->isnew;
        };
        $this->assertTrue($isnew(DAYSECS - 1, 1));
        $this->assertFalse($isnew(DAYSECS, 1));
        $this->assertFalse($isnew(-HOURSECS, 1));
        $this->assertFalse($isnew(0, 0));
    }
}
