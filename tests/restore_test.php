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

#[CoversClass(\restore_sitastic_news_block_task::class)]
/**
 * Tests for backup and restore.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \restore_sitastic_news_block_task
 */
final class restore_test extends \advanced_testcase {
    /**
     * Restore a course with the block, and return the settings of the restored block.
     *
     * @param bool $samesite Whether the backup comes from this site.
     * @return array The settings, the old course and the new course id.
     */
    private function restore(bool $samesite): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $other = $generator->create_course();
        $config = (object)[
            'transition' => 'list',
            'courses' => [$other->id, $course->id],
            'categories' => [$course->category],
            'blog_tag' => 7,
        ];
        $block = $generator->create_block('sitastic_news', [
            'parentcontextid' => \context_course::instance($course->id)->id,
            'configdata' => base64_encode(serialize($config)),
        ]);

        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();

        if (!$samesite) {
            set_config('siteidentifier', random_string(32) . 'another.example.com');
        }
        $newcourseid = \restore_dbops::create_new_course('Restored', 'restored', $course->category);
        $restore = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();

        $restored = $DB->get_record('block_instances', [
            'blockname' => 'sitastic_news',
            'parentcontextid' => \context_course::instance($newcourseid)->id,
        ], '*', MUST_EXIST);
        $this->assertNotEquals($block->id, $restored->id);
        return [unserialize_object(base64_decode($restored->configdata)), $config, $newcourseid];
    }

    /**
     * Choices keep their meaning on the same site.
     */
    public function test_same_site_keeps_choices(): void {
        [$restored, $original] = $this->restore(true);
        $this->assertEquals($original, $restored);
    }

    /**
     * On another site only the restored course can be matched. Other ids would show unrelated items.
     */
    public function test_other_site_clears_choices(): void {
        [$restored, , $newcourseid] = $this->restore(false);
        $this->assertSame('list', $restored->transition);
        $this->assertEquals([$newcourseid], $restored->courses);
        $this->assertSame([], $restored->categories);
        $this->assertSame(blog_posts_helper::TAG_LOST, $restored->blog_tag);
    }
}
