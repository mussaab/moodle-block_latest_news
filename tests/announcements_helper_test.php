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

#[CoversClass(announcements_helper::class)]
/**
 * Tests for the announcement items.
 *
 * @package     block_latest_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_latest_news\announcements_helper
 */
final class announcements_helper_test extends \advanced_testcase {
    /** @var \stdClass Course with a news forum. */
    private \stdClass $course;

    /** @var \stdClass The news forum. */
    private \stdClass $forum;

    /** @var \stdClass Author of the announcements. */
    private \stdClass $teacher;

    /** @var \stdClass Reader of the announcements. */
    private \stdClass $student;

    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['newsitems' => 5]);
        $this->forum = forum_get_course_forum($this->course->id, 'news');
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->student = $generator->create_and_enrol($this->course, 'student');
    }

    /**
     * Create an announcement.
     *
     * @param array $record Values that replace the defaults.
     * @return \stdClass
     */
    private function create_discussion(array $record = []): \stdClass {
        return $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion($record + [
            'course' => $this->course->id,
            'forum' => $this->forum->id,
            'userid' => $this->teacher->id,
        ]);
    }

    /**
     * Titles shown to the current user.
     *
     * @return string[]
     */
    private function titles(): array {
        return array_column(announcements_helper::get_announcements_data(12, $this->course, false, false), 'title');
    }

    /**
     * Links must contain the discussion id, also when post ids and discussion ids have drifted apart.
     */
    public function test_links_use_discussion_id(): void {
        $first = $this->create_discussion(['name' => 'First', 'timemodified' => time() - 100]);
        for ($i = 0; $i < 3; $i++) {
            $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_post([
                'discussion' => $first->id,
                'parent' => $first->firstpost,
                'userid' => $this->teacher->id,
            ]);
        }
        $second = $this->create_discussion(['name' => 'Second']);
        $this->assertNotEquals($second->id, $second->firstpost);

        $this->setUser($this->student);
        $items = announcements_helper::get_announcements_data(12, $this->course, false, false);
        $urls = array_column($items, 'url', 'title');
        $this->assertSame((new \moodle_url('/mod/forum/discuss.php', ['d' => $first->id]))->out(false), $urls['First']);
        $this->assertSame((new \moodle_url('/mod/forum/discuss.php', ['d' => $second->id]))->out(false), $urls['Second']);
        $this->assertEqualsCanonicalizing([$first->id, $second->id], array_column($items, 'id'));
    }

    /**
     * Future and expired announcements are only shown to people who may see them.
     */
    public function test_timed_announcements(): void {
        set_config('forum_enabletimedposts', 1);
        $this->create_discussion(['name' => 'Current']);
        $this->create_discussion(['name' => 'Future', 'timestart' => time() + DAYSECS]);
        $this->create_discussion(['name' => 'Expired', 'timeend' => time() - DAYSECS]);

        $this->setUser($this->student);
        $this->assertSame(['Current'], $this->titles());
        $this->setUser($this->teacher);
        $this->assertEqualsCanonicalizing(['Current', 'Future', 'Expired'], $this->titles());
    }

    /**
     * Announcements for a separate group stay in that group.
     */
    public function test_separate_groups(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $mine = $generator->create_group(['courseid' => $this->course->id]);
        $other = $generator->create_group(['courseid' => $this->course->id]);
        $generator->create_group_member(['groupid' => $mine->id, 'userid' => $this->student->id]);
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['id' => $cm->id]);
        rebuild_course_cache($this->course->id, true);
        $this->create_discussion(['name' => 'Everyone', 'groupid' => -1]);
        $this->create_discussion(['name' => 'Mine', 'groupid' => $mine->id]);
        $this->create_discussion(['name' => 'Other', 'groupid' => $other->id]);

        $this->setUser($this->student);
        $this->assertEqualsCanonicalizing(['Everyone', 'Mine'], $this->titles());
    }

    /**
     * A hidden forum and a course without announcements give no items.
     */
    public function test_unavailable_announcements(): void {
        $this->create_discussion();
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        set_coursemodule_visible($cm->id, 0);
        $this->setUser($this->student);
        $this->assertSame([], $this->titles());

        $this->setAdminUser();
        $this->course->newsitems = 0;
        $this->assertSame([], $this->titles());
    }

    /**
     * The item limit, dates and authors follow the settings.
     */
    public function test_limit_date_and_author(): void {
        $this->create_discussion();
        $this->create_discussion();
        $this->setUser($this->student);

        $items = announcements_helper::get_announcements_data(1, $this->course, true, true);
        $this->assertCount(1, $items);
        $this->assertSame(fullname($this->teacher), $items[0]->userfullname);
        $this->assertNotSame('', $items[0]->posttime);

        $items = announcements_helper::get_announcements_data(2, $this->course, false, false);
        $this->assertCount(2, $items);
        $this->assertSame('', $items[0]->userfullname);
        $this->assertSame('', $items[0]->posttime);
    }

    /**
     * Pinned announcements only come first, and are only labelled, when that is asked for.
     */
    public function test_pinned_first(): void {
        $this->create_discussion(['name' => 'Pinned', 'timemodified' => time() - WEEKSECS, 'pinned' => FORUM_DISCUSSION_PINNED]);
        $this->create_discussion(['name' => 'Recent']);
        $this->setUser($this->student);

        $this->assertSame(['Recent', 'Pinned'], $this->titles());
        $items = announcements_helper::get_announcements_data(12, $this->course, false, false, ['pinnedfirst' => true]);
        $this->assertSame(['Pinned', 'Recent'], array_column($items, 'title'));
        $this->assertSame([true, false], array_column($items, 'pinned'));
        $this->assertSame([true, false], array_column($items, 'hasbadges'));
    }

    /**
     * Summary, tag and age are only added when they are asked for.
     */
    public function test_extras(): void {
        $discussion = $this->create_discussion(['name' => 'Story', 'message' => '<p>One &amp; two</p><p>three four five</p>']);
        $context = \context_module::instance($this->forum->cmid ?? get_coursemodule_from_instance('forum', $this->forum->id)->id);
        \core_tag_tag::set_item_tags('mod_forum', 'forum_posts', $discussion->firstpost, $context, ['Sports & arts', 'Other']);
        $this->setUser($this->student);

        [$item] = announcements_helper::get_announcements_data(12, $this->course, false, false);
        $this->assertSame(['', '', false, false], [$item->summary, $item->label, $item->isnew, $item->hasbadges]);

        $options = ['summarylength' => 80, 'label' => true, 'newdays' => 3];
        [$item] = announcements_helper::get_announcements_data(12, $this->course, false, false, $options);
        $this->assertSame('One & two three four five', $item->summary);
        $this->assertSame('Sports & arts', $item->label);
        $this->assertTrue($item->isnew);

        $url = announcements_helper::get_all_url($this->course);
        $this->assertSame((new \moodle_url('/mod/forum/view.php', ['f' => $this->forum->id]))->out(false), $url);
    }
}
