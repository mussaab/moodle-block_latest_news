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

#[CoversClass(\block_sitastic_news::class)]
/**
 * Tests for the block output.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_sitastic_news
 */
final class block_sitastic_news_test extends \advanced_testcase {
    /**
     * Render the block on a course page.
     *
     * @param array $config Block settings.
     * @param \stdClass|null $course Null for a new course.
     * @return string
     */
    private function render(array $config, ?\stdClass $course = null): string {
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course ??= $generator->create_course(['newsitems' => 5]);
        $forum = forum_get_course_forum($course->id, 'news');
        for ($i = 0; $i < 2; $i++) {
            $generator->get_plugin_generator('mod_forum')->create_discussion([
                'course' => $course->id,
                'forum' => $forum->id,
                'userid' => get_admin()->id,
                'name' => 'News <b>item</b> & "more"',
            ]);
        }
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_pagelayout('course');
        $page->set_url('/course/view.php', ['id' => $course->id]);
        $page->blocks->add_region('side-pre');
        $page->blocks->add_block('sitastic_news', 'side-pre', 0, false);
        $page->blocks->load_blocks();
        $block = $page->blocks->get_blocks_for_region('side-pre')[0];
        $block->config = (object)$config;
        return $block->get_content()->text;
    }

    /**
     * Every view that moves by itself has a labelled pause button, other views have none.
     *
     * @param string $transition
     * @param bool $moves
     */
    #[DataProvider('transition_provider')]
    public function test_moving_views_have_controls(string $transition, bool $moves): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $this->resetAfterTest();
        $html = $this->render(['transition' => $transition, 'num_items' => 2]);

        $this->assertSame($moves ? 1 : 0, substr_count($html, 'data-action="toggle"'));
        $this->assertStringNotContainsString('data-bs-ride', $html);
        $this->assertStringNotContainsString('<b>item</b>', $html);
        if ($moves) {
            $this->assertStringContainsString(get_string('pausemotion', 'block_sitastic_news'), $html);
        }
    }

    /**
     * Views and whether they move by themselves.
     *
     * @return array
     */
    public static function transition_provider(): array {
        return [
            'default slider' => ['slide-vertical', true],
            'ticker' => ['ticker-horizontal', true],
            'hero' => ['hero', true],
            'headline bar' => ['ticker-bar', true],
            'slider with headlines' => ['slider-headlines', true],
            'grid' => ['grid', false],
            'list' => ['list', false],
        ];
    }

    /**
     * A blank font size means the normal size, and sizes outside the range are limited.
     */
    public function test_font_size(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $this->resetAfterTest();
        foreach ([0 => 100, 10 => 50, 150 => 150, 999 => 300] as $saved => $shown) {
            $html = $this->render(['transition' => 'list', 'fontsize' => $saved]);
            $this->assertStringContainsString('--news-font-size: ' . $shown . '%', $html);
        }
    }

    /**
     * Course and category choices survive a save made while their field is hidden, but can still be cleared.
     */
    public function test_hidden_choices_are_kept(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $record = $this->getDataGenerator()->create_block('sitastic_news');
        $save = function (array $data) use ($DB, $record): \stdClass {
            $block = block_instance('sitastic_news', $DB->get_record('block_instances', ['id' => $record->id]));
            $block->instance_config_save((object)$data);
            return block_instance('sitastic_news', $DB->get_record('block_instances', ['id' => $record->id]))->config;
        };
        $save(['content_type' => 'courses', 'courses_mode' => 'course', 'courses' => [4, 5], 'categories' => []]);

        $config = $save(['content_type' => 'announcements', 'courses' => [], 'categories' => []]);
        $this->assertEquals([4, 5], $config->courses);
        $config = $save(['content_type' => 'courses', 'courses_mode' => 'category', 'courses' => [], 'categories' => [2]]);
        $this->assertEquals([4, 5], $config->courses);
        $config = $save(['content_type' => 'courses', 'courses_mode' => 'course', 'courses' => [], 'categories' => []]);
        $this->assertEmpty($config->courses);
        $this->assertEquals([2], $config->categories);
    }

    /**
     * The magazine details are off by default and escaped when they are on.
     */
    public function test_magazine_details(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $this->resetAfterTest();
        foreach (['list', 'grid', 'spotlight', 'magazine', 'hero', 'slider-headlines'] as $transition) {
            $html = $this->render(['transition' => $transition]);
            $this->assertStringNotContainsString('news-summary', $html);
            $this->assertStringNotContainsString('news-badge--', $html);
            $this->assertStringNotContainsString('news-viewall', $html);

            $html = $this->render(['transition' => $transition, 'summary_length' => 80, 'new_days' => 7, 'view_all' => 1]);
            $this->assertStringContainsString('news-summary', $html);
            $this->assertStringContainsString('news-badge--new', $html);
            $this->assertStringContainsString('/mod/forum/view.php?f=', $html);
        }
    }

    /**
     * A block whose tag was lost shows no blog posts, instead of all of them.
     */
    public function test_lost_blog_tag(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $this->resetAfterTest();
        set_config('enableblogs', 1);
        set_config('bloglevel', BLOG_SITE_LEVEL);
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('core_blog')->create_entry([
            'userid' => get_admin()->id,
            'subject' => 'A blog post',
            'summary' => 'Text',
            'publishstate' => 'site',
        ]);
        $config = ['transition' => 'list', 'content_type' => 'blogposts'];
        $this->assertStringContainsString('A blog post', $this->render($config + ['blog_tag' => ''], get_site()));
        $html = $this->render($config + ['blog_tag' => blog_posts_helper::TAG_LOST], get_site());
        $this->assertStringNotContainsString('A blog post', $html);
        $this->assertStringContainsString(get_string('noblogposts', 'block_sitastic_news'), $html);
    }
}
