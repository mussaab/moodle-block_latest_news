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

#[CoversClass(blog_posts_helper::class)]
/**
 * Tests for the blog post items.
 *
 * @package     block_latest_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_latest_news\blog_posts_helper
 */
final class blog_posts_helper_test extends \advanced_testcase {
    /**
     * Create a blog entry.
     *
     * @param int $userid Author.
     * @param string $subject Title.
     * @param string $state Publish state: draft, site or public.
     */
    private function create_entry(int $userid, string $subject, string $state): void {
        $this->getDataGenerator()->get_plugin_generator('core_blog')->create_entry([
            'userid' => $userid,
            'subject' => $subject,
            'summary' => 'Text',
            'publishstate' => $state,
        ]);
    }

    /**
     * Titles shown to the current user on the site front page.
     *
     * @return string[]
     */
    private function titles(): array {
        return array_column(blog_posts_helper::get_blog_posts_data(12, get_site(), false, false), 'title');
    }

    /**
     * Drafts are private and guests only see public entries.
     */
    public function test_publish_state(): void {
        $this->resetAfterTest();
        set_config('enableblogs', 1);
        set_config('bloglevel', BLOG_GLOBAL_LEVEL);
        $author = $this->getDataGenerator()->create_user();
        $this->setUser($author);
        $this->create_entry($author->id, 'Draft', 'draft');
        $this->create_entry($author->id, 'Site', 'site');
        $this->create_entry($author->id, 'Public', 'public');
        $this->assertEqualsCanonicalizing(['Draft', 'Site', 'Public'], $this->titles());

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertEqualsCanonicalizing(['Site', 'Public'], $this->titles());

        $this->setGuestUser();
        $this->assertSame(['Public'], $this->titles());

        set_config('enableblogs', 0);
        $this->assertSame([], $this->titles());
    }
}
