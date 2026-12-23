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
use context_course;
use core_course_category;

/**
 * Fetches courses shaped for the latest_news mustache template, either by
 * explicit course id list or by expanding selected category ids. Image
 * selection mirrors announcements_helper / blog_posts_helper:
 *   1) course overviewfiles (the "course image"),
 *   2) first <img> parsed out of the rewritten course summary,
 *   3) plugin's fallback image.
 *
 * @package     block_latest_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class courses_helper {
    /**
     * Build items for the configured courses.
     *
     * @param int $numitems       Hard cap on how many items to render.
     * @param int[] $courseids    Ordered list of course ids to render.
     * @param bool $displaydates  Whether to populate posttime (course creation).
     * @param bool $displayauthor When true, populate userfullname with category name
     *                            so the magazine/card badge has something meaningful.
     * @param array $options Extras, see {@see item_helper::add_extras()}.
     * @return stdClass[]
     */
    public static function get_courses_data(
        int $numitems,
        array $courseids,
        bool $displaydates,
        bool $displayauthor,
        array $options = []
    ): array {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/lib/filelib.php');

        $items = [];
        if (empty($courseids)) {
            return $items;
        }

        $courseids = array_values(array_unique(array_map('intval', $courseids)));
        $courseids = array_filter($courseids, function ($id) {
            return $id > 0 && $id != SITEID;
        });
        if (empty($courseids)) {
            return $items;
        }

        [$insql, $params] = $DB->get_in_or_equal($courseids);
        $courses = $DB->get_records_select('course', "id $insql AND visible = 1", $params);
        if (empty($courses)) {
            return $items;
        }

        // Preserve the selection order, drop any courses the user may not know about. Being enrolled is not
        // required: like the course catalogue, the block may advertise courses the user can still join.
        $ordered = [];
        foreach ($courseids as $cid) {
            if (!isset($courses[$cid])) {
                continue;
            }
            if (core_course_category::can_view_course_info($courses[$cid]) || can_access_course($courses[$cid])) {
                $ordered[] = $courses[$cid];
                if (count($ordered) >= $numitems) {
                    break;
                }
            }
        }
        $courses = $ordered;

        $fs = get_file_storage();

        foreach ($courses as $course) {
            $coursecontext = context_course::instance($course->id);

            $item = new stdClass();
            $item->id = $course->id;
            $item->title = item_helper::plain_string($course->fullname, $coursecontext);
            $item->url = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);

            $item->posttime = '';
            if ($displaydates && !empty($course->timecreated)) {
                $item->posttime = userdate(
                    $course->timecreated,
                    get_string('strftimedate', 'langconfig')
                );
            }

            // The category is shown once: as the label if that is on, else in place of the author.
            $showlabel = !empty($options['label']);
            $category = '';
            if ($displayauthor || $showlabel) {
                $cat = core_course_category::get($course->category, IGNORE_MISSING);
                $category = $cat ? item_helper::plain_string($cat->name, $cat->get_context()) : '';
            }
            $item->userfullname = $displayauthor && !$showlabel ? $category : '';

            // Course image, then first <img> in the summary, then Moodle's course icon (themes can override it).
            $files = $fs->get_area_files($coursecontext->id, 'course', 'overviewfiles', 0, 'sortorder', false);
            $image = item_helper::first_file_image($files, false)
                ?? item_helper::first_html_image($course->summary ?? null, $coursecontext->id, 'course', 'summary', null);
            if ($image === null) {
                global $OUTPUT;
                $image = $OUTPUT->image_url('i/course')->out(false);
            }
            $item->image = $image;

            item_helper::add_extras(
                $item,
                $options,
                (int)$course->timecreated,
                $course->summary ?? null,
                $course->summaryformat ?? FORMAT_HTML,
                $coursecontext,
                $category
            );

            $items[] = $item;
        }

        return $items;
    }

    /**
     * The course list, of one category if only that one was chosen.
     *
     * @param int[] $categoryids
     * @return string
     */
    public static function get_all_url(array $categoryids = []): string {
        $params = count($categoryids) === 1 ? ['categoryid' => reset($categoryids)] : [];
        return (new moodle_url('/course/index.php', $params))->out(false);
    }

    /**
     * Returns the course ids inside the given categories (and their children),
     * preserving Moodle's sortorder. Only visible non-frontpage courses.
     *
     * @param int[] $categoryids
     * @return int[]
     */
    public static function expand_categories_to_courses(array $categoryids): array {
        global $DB;

        $categoryids = array_filter(array_map('intval', $categoryids));
        if (empty($categoryids)) {
            return [];
        }

        // Walk every selected category and collect descendant ids too — picking
        // a parent category should surface its sub-categories' courses.
        $all = [];
        foreach ($categoryids as $cid) {
            $cat = core_course_category::get($cid, IGNORE_MISSING);
            if (!$cat) {
                continue;
            }
            $all[$cid] = true;
            foreach ($cat->get_all_children_ids() as $childid) {
                $all[$childid] = true;
            }
        }
        if (empty($all)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal(array_keys($all));
        $params[] = SITEID;
        $records = $DB->get_records_select(
            'course',
            "category $insql AND visible = 1 AND id <> ?",
            $params,
            'sortorder ASC',
            'id'
        );
        return array_map('intval', array_keys($records));
    }

    /**
     * Courses the current user is allowed to know about, for the autocomplete.
     *
     * Already selected courses stay in the list so that saving the form does not drop them,
     * but their name is withheld if the current user may not see it.
     *
     * @param int[] $selected Currently selected course ids.
     * @return array<int, string> Map of courseid => fullname.
     */
    public static function get_all_courses_for_select(array $selected = []): array {
        global $DB;
        $selected = array_map('intval', $selected);
        $options = [];
        $courses = $DB->get_records_select(
            'course',
            'id <> ?',
            [SITEID],
            'fullname ASC',
            'id, fullname, visible, category'
        );
        foreach ($courses as $course) {
            if (core_course_category::can_view_course_info($course)) {
                $options[(int)$course->id] = format_string(
                    $course->fullname,
                    true,
                    ['context' => context_course::instance($course->id)]
                );
            } else if (in_array((int)$course->id, $selected, true)) {
                $options[(int)$course->id] = get_string('hiddencourse', 'block_latest_news', $course->id);
            }
        }
        return $options;
    }

    /**
     * Categories the current user can see, with their parent path, for the autocomplete.
     *
     * Already selected categories stay in the list so that saving the form does not drop them,
     * but their name is withheld if the current user may not see it.
     *
     * @param int[] $selected Currently selected category ids.
     * @return array<int, string> Map of categoryid => "Parent / Child".
     */
    public static function get_all_categories_for_select(array $selected = []): array {
        global $DB;
        $options = core_course_category::make_categories_list();
        $missing = array_diff(array_map('intval', $selected), array_keys($options));
        if ($missing) {
            foreach ($DB->get_records_list('course_categories', 'id', $missing, '', 'id') as $category) {
                $options[(int)$category->id] = get_string('hiddencategory', 'block_latest_news', $category->id);
            }
        }
        return $options;
    }
}
