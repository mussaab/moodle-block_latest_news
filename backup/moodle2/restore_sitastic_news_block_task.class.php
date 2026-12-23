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

/**
 * Restore task for the Sitastic News block.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Removes choices that mean something else on another site.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_sitastic_news_block_task extends restore_block_task {
    /**
     * No settings of its own.
     */
    protected function define_my_settings() {
    }

    /**
     * No steps of its own.
     */
    protected function define_my_steps() {
    }

    /**
     * No files.
     *
     * @return array
     */
    public function get_fileareas() {
        return [];
    }

    /**
     * No settings with links to encode.
     *
     * @return array
     */
    public function get_configdata_encoded_attributes() {
        return [];
    }

    /**
     * No content to decode.
     *
     * @return array
     */
    public static function define_decode_contents() {
        return [];
    }

    /**
     * No links to decode.
     *
     * @return array
     */
    public static function define_decode_rules() {
        return [];
    }

    /**
     * Course, category and tag ids from another site would point at unrelated items here. Only the restored
     * course itself can be matched, the other choices are cleared.
     */
    public function after_restore() {
        global $DB;

        if ($this->is_samesite()) {
            return;
        }
        $blockid = $this->get_blockid();
        $configdata = $blockid ? $DB->get_field('block_instances', 'configdata', ['id' => $blockid]) : '';
        if (empty($configdata)) {
            return;
        }
        $config = unserialize_object(base64_decode($configdata));
        $courses = $config->courses ?? [];
        $courses = array_map('intval', is_array($courses) ? $courses : explode(',', (string)$courses));
        $config->courses = in_array((int)$this->get_old_courseid(), $courses, true) ? [(int)$this->get_courseid()] : [];
        $config->categories = [];
        // Without a tag the block would show every blog post, so it shows none until somebody chooses again.
        $config->blog_tag = empty($config->blog_tag) ? '' : \block_sitastic_news\blog_posts_helper::TAG_LOST;
        $DB->set_field('block_instances', 'configdata', base64_encode(serialize($config)), ['id' => $blockid]);
    }
}
