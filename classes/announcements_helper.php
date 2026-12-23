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

use stdClass;
use moodle_url;
use context_module;

/**
 * Fetches news forum discussions shaped for the latest_news mustache template.
 *
 * @package     block_latest_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class announcements_helper {
    /**
     * Fetch announcements from the news forum.
     *
     * @param int $numitems
     * @param stdClass $course
     * @param bool $displaydates
     * @param bool $displayauthor
     * @param array $options Extras, see {@see item_helper::add_extras()}, and pinnedfirst (bool).
     * @return stdClass[] Array of announcement items.
     */
    public static function get_announcements_data(
        int $numitems,
        stdClass $course,
        bool $displaydates,
        bool $displayauthor,
        array $options = []
    ): array {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/forum/lib.php');
        require_once($CFG->dirroot . '/lib/filelib.php');

        $items = [];

        if (empty($course->newsitems)) {
            return $items;
        }

        if (!$forum = forum_get_course_forum($course->id, 'news')) {
            return $items;
        }

        $modinfo = get_fast_modinfo($course);
        $cm = $modinfo->instances['forum'][$forum->id] ?? null;

        if (!$cm || !$cm->uservisible) {
            return $items;
        }

        $context = context_module::instance($cm->id);

        if (!has_capability('mod/forum:viewdiscussion', $context)) {
            return $items;
        }

        $sort = forum_get_default_sort_order(true, 'p.modified', 'd', !empty($options['pinnedfirst']));
        $discussions = forum_get_discussions($cm, $sort, false, -1, $numitems, false, -1, 0, FORUM_POSTS_ALL_USER_GROUPS);

        if (!$discussions) {
            return $items;
        }

        $fs = get_file_storage();

        foreach ($discussions as $discussion) {
            $item = new stdClass();
            // These records are keyed by first post: ->id is the post id, ->discussion is the discussion id.
            $item->id = $discussion->discussion;
            $item->title = item_helper::plain_string($discussion->name, $context);
            $item->url = (new moodle_url('/mod/forum/discuss.php', ['d' => $discussion->discussion]))->out(false);

            $posttime = !empty($CFG->forum_enabletimedposts) && ($discussion->timestart > $discussion->modified)
                ? $discussion->timestart : $discussion->modified;
            $item->posttime = "";
            if ($displaydates) {
                $item->posttime = userdate($posttime, get_string('strftimedatetime', 'langconfig'));
            }

            $item->userfullname = "";
            if ($displayauthor) {
                $item->userfullname = $discussion->userdeleted
                    ? get_string('deleteduser', 'mod_forum')
                    : fullname($discussion, has_capability('moodle/site:viewfullnames', $context));
            }

            $files = $fs->get_area_files(
                $context->id,
                'mod_forum',
                'attachment',
                $discussion->firstpost,
                'timemodified DESC',
                false
            );
            $image = item_helper::first_file_image($files);
            $post = $image === null || !empty($options['summarylength'])
                ? $DB->get_record('forum_posts', ['id' => $discussion->firstpost], 'message, messageformat') : null;
            if ($image === null) {
                $image = item_helper::first_html_image(
                    $post->message ?? null,
                    $context->id,
                    'mod_forum',
                    'post',
                    $discussion->firstpost
                );
            }
            $item->image = $image ?? item_helper::fallback_image();

            item_helper::add_extras(
                $item,
                $options,
                (int)$posttime,
                $post->message ?? null,
                $post->messageformat ?? FORMAT_HTML,
                $context,
                empty($options['label']) ? '' : item_helper::first_tag('mod_forum', 'forum_posts', (int)$discussion->firstpost),
                !empty($options['pinnedfirst']) && !empty($discussion->pinned)
            );

            $items[] = $item;
        }

        return $items;
    }

    /**
     * Page with all announcements of a course that has announcements to show.
     *
     * @param stdClass $course
     * @return string|null
     */
    public static function get_all_url(stdClass $course): ?string {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $forum = forum_get_course_forum($course->id, 'news');
        return $forum ? (new moodle_url('/mod/forum/view.php', ['f' => $forum->id]))->out(false) : null;
    }
}
