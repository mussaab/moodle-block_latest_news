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
use context_system;
use blog_listing;

/**
 * Fetches recent blog entries shaped for the latest_news mustache template.
 *
 * Uses Moodle core's blog_listing (the same engine block_blog_recent uses),
 * so capability checks and publish-state rules stay consistent with the rest
 * of the platform. Optional tag filtering matches Moodle's blog filter['tag']
 * mechanism: when a tag id is provided only entries tagged with it are returned.
 *
 * @package     block_latest_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class blog_posts_helper {
    /**
     * Fetch recent blog post items.
     *
     * @param int $numitems     How many entries to return.
     * @param stdClass|null $course  The course context (for course-scoped pages).
     * @param bool $displaydates Whether to populate the posttime field.
     * @param bool $displayauthor Whether to populate the userfullname field.
     * @param int|null $tagid    Optional tag id — when set, only matching entries are returned.
     * @param array $options Extras, see {@see item_helper::add_extras()}.
     * @return stdClass[]
     */
    public static function get_blog_posts_data(
        int $numitems,
        ?stdClass $course,
        bool $displaydates,
        bool $displayauthor,
        ?int $tagid = null,
        array $options = []
    ): array {
        global $CFG;

        $items = [];

        if (empty($CFG->enableblogs)) {
            return $items;
        }
        if ($CFG->bloglevel < BLOG_GLOBAL_LEVEL && (!isloggedin() || isguestuser())) {
            return $items;
        }

        require_once($CFG->dirroot . '/blog/lib.php');
        require_once($CFG->dirroot . '/blog/locallib.php');
        require_once($CFG->dirroot . '/lib/filelib.php');

        // Standard blog_listing filter, same shape block_blog_recent uses.
        $filter = [];
        if (!empty($tagid)) {
            $filter['tag'] = (int)$tagid;
        }
        if (!empty($course) && (int)$course->id !== SITEID) {
            $filter['course'] = (int)$course->id;
        }

        $bloglisting = new blog_listing($filter);
        $entries = $bloglisting->get_entries(0, $numitems);
        if (empty($entries)) {
            return $items;
        }

        $syscontext = context_system::instance();
        $fs = get_file_storage();
        $canviewfullnames = has_capability('moodle/site:viewfullnames', $syscontext);

        foreach ($entries as $entry) {
            $item = new stdClass();
            $item->id = $entry->id;
            $item->title = item_helper::plain_string($entry->subject, $syscontext);
            $item->url = (new moodle_url('/blog/index.php', ['entryid' => $entry->id]))->out(false);

            $item->posttime = '';
            if ($displaydates) {
                $item->posttime = userdate(
                    $entry->created,
                    get_string('strftimedatetime', 'langconfig')
                );
            }

            $item->userfullname = '';
            if ($displayauthor) {
                // The listing joins user fields onto the post row, so fullname() works directly.
                $item->userfullname = fullname($entry, $canviewfullnames);
            }

            // First attached image, then first <img> in the body, then the placeholder.
            $files = $fs->get_area_files($syscontext->id, 'blog', 'attachment', $entry->id, 'timemodified DESC', false);
            $item->image = item_helper::first_file_image($files)
                ?? item_helper::first_html_image($entry->summary ?? null, $syscontext->id, 'blog', 'post', $entry->id)
                ?? item_helper::fallback_image();

            item_helper::add_extras(
                $item,
                $options,
                (int)$entry->created,
                $entry->summary ?? null,
                $entry->summaryformat ?? FORMAT_HTML,
                $syscontext,
                empty($options['label']) ? '' : item_helper::first_tag('core', 'post', (int)$entry->id)
            );

            $items[] = $item;
        }

        return $items;
    }

    /**
     * Page with all blog posts the block chooses from.
     *
     * @param stdClass $course
     * @param int|null $tagid
     * @return string
     */
    public static function get_all_url(stdClass $course, ?int $tagid): string {
        $params = [];
        if ((int)$course->id !== SITEID) {
            $params['courseid'] = $course->id;
        }
        if ($tagid) {
            $params['tagid'] = $tagid;
        }
        return (new moodle_url('/blog/index.php', $params))->out(false);
    }

    /**
     * Returns ['tagid' => 'rawname'] for tags used on blog entries that are published to the
     * site or the public, or that belong to the current user. Used for the form's dropdown.
     *
     * @return array<int, string>
     */
    public static function get_available_blog_tags(): array {
        global $DB, $USER;
        $rows = $DB->get_records_sql(
            "SELECT DISTINCT t.id, t.rawname
               FROM {tag} t
               JOIN {tag_instance} ti ON ti.tagid = t.id
               JOIN {post} p ON p.id = ti.itemid
              WHERE ti.itemtype = 'post' AND ti.component = 'core'
                    AND p.module IN ('blog', 'blog_external')
                    AND (p.publishstate IN ('site', 'public') OR p.userid = :userid)
           ORDER BY t.rawname ASC",
            ['userid' => $USER->id]
        );
        $tags = [];
        foreach ($rows as $row) {
            $tags[(int)$row->id] = format_string($row->rawname, true, ['context' => context_system::instance()]);
        }
        return $tags;
    }
}
