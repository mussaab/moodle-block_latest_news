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
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(item_helper::class)]
/**
 * Tests for the shared item helpers.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_sitastic_news\item_helper
 */
final class item_helper_test extends \advanced_testcase {
    /**
     * The first image file in Moodle's file storage is used, every other address is skipped.
     *
     * @param string $html
     * @param string|null $expected Path below pluginfile.php, null for no image.
     */
    #[DataProvider('image_provider')]
    public function test_first_html_image(string $html, ?string $expected): void {
        global $CFG;
        $this->resetAfterTest();
        $context = \context_system::instance();
        foreach (['/a.png', '/sub/b c.png', '/notes.txt'] as $path) {
            get_file_storage()->create_file_from_string([
                'contextid' => $context->id,
                'component' => 'blog',
                'filearea' => 'post',
                'itemid' => 9,
                'filepath' => rtrim(dirname($path), '/') . '/',
                'filename' => basename($path),
            ], 'content');
        }
        $root = parse_url($CFG->wwwroot, PHP_URL_PATH) ?? '';
        $html = str_replace(['WWWROOT', 'ROOT'], [$CFG->wwwroot, $root], $html);
        $expected = $expected === null ? null
            : $CFG->wwwroot . '/pluginfile.php/' . str_replace('CONTEXT', $context->id, $expected);
        $this->assertSame($expected, item_helper::first_html_image($html, $context->id, 'blog', 'post', 9));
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
            'uploaded' => ['<p><img src="@@PLUGINFILE@@/a.png"></p>', 'CONTEXT/blog/post/9/a.png'],
            'unquoted' => ['<img alt="a > b" src=@@PLUGINFILE@@/a.png>', 'CONTEXT/blog/post/9/a.png'],
            'folder and space' => ['<img src="@@PLUGINFILE@@/sub/b%20c.png?x=1">', 'CONTEXT/blog/post/9/sub/b%20c.png'],
            'missing file' => ['<img src="@@PLUGINFILE@@/gone.png">', null],
            'not an image' => ['<img src="@@PLUGINFILE@@/notes.txt">', null],
            'missing file first' => ['<img src="@@PLUGINFILE@@/gone.png"><img src="@@PLUGINFILE@@/a.png">',
                'CONTEXT/blog/post/9/a.png'],
            'other file on this site' => ['<img src="WWWROOT/pluginfile.php/7/x/y/b.png?a=1&amp;b=2">', '7/x/y/b.png?a=1&b=2'],
            'server relative file' => ['<img src="ROOT/pluginfile.php/7/x/y/c.png">', '7/x/y/c.png'],
            'other page' => ['<img src="WWWROOT/login/logout.php">', null],
            'server relative page' => ['<img src="/login/logout.php">', null],
            'other page through the file address' => ['<img src="WWWROOT/pluginfile.php/../login/logout.php">', null],
            'other page, encoded' => ['<img src="WWWROOT/pluginfile.php/%2e%2E/login/logout.php">', null],
            'backslash in file address' => ['<img src="WWWROOT/pluginfile.php/..\\login/logout.php">', null],
            'other server' => ['<img src="https://example.org/t.gif">', null],
            'other server, no protocol' => ['<img src="//example.org/t.gif">', null],
            'other server, backslash' => ['<img src="/\\example.org/t.gif">', null],
            'other server, tab' => ['<img src="/&#9;/example.org/t.gif">', null],
            'similar address' => ['<img src="WWWROOT.example.org/pluginfile.php/t.gif">', null],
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

        // Signs that look like HTML are text here, and are not completed or left out of the length.
        $text = 'If a < b and c > d then the result is long enough to be cut';
        $this->assertSame('If a < b and c > d then the...', item_helper::summary($text, FORMAT_PLAIN, $context, 30));
        $text = 'Use <strong> for bold words and more words after it';
        $this->assertSame('Use <strong> for bold words...', item_helper::summary($text, FORMAT_PLAIN, $context, 30));
        // Words of other languages, and languages without spaces.
        $this->assertSame('مرحبا بكم في...', item_helper::summary('مرحبا بكم في المدرسة الجديدة', FORMAT_HTML, $context, 18));
        $this->assertSame(str_repeat('新', 27) . '...', item_helper::summary(str_repeat('新', 50), FORMAT_HTML, $context, 30));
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
