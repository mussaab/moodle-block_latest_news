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

/**
 * Logic shared by the announcement, blog post and course item builders.
 *
 * @package     block_latest_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item_helper {
    /**
     * Filtered, tag-free, unescaped text for a Mustache {{variable}}, which does the escaping itself.
     *
     * @param string|null $text Raw string from the database.
     * @param \context $context Context used for filtering.
     * @return string
     */
    public static function plain_string(?string $text, \context $context): string {
        $formatted = format_string((string)$text, true, ['context' => $context, 'escape' => false]);
        return html_entity_decode(strip_tags($formatted), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * URL of the first image file in the list, else null.
     *
     * @param \stored_file[] $files
     * @param bool $withitemid Whether the pluginfile URL contains the item id.
     * @return string|null
     */
    public static function first_file_image(array $files, bool $withitemid = true): ?string {
        foreach ($files as $file) {
            if (strpos((string)$file->get_mimetype(), 'image/') === 0) {
                return \moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    $file->get_component(),
                    $file->get_filearea(),
                    $withitemid ? $file->get_itemid() : null,
                    $file->get_filepath(),
                    $file->get_filename()
                )->out(false);
            }
        }
        return null;
    }

    /**
     * URL of the first <img> in a piece of stored HTML that is hosted on this site, else null.
     *
     * Images on other servers are skipped, because loading them would tell that server who is reading the page.
     *
     * @param string|null $html Stored HTML, still containing @@PLUGINFILE@@ placeholders.
     * @param int $contextid
     * @param string $component
     * @param string $filearea
     * @param int|null $itemid
     * @return string|null
     */
    public static function first_html_image(
        ?string $html,
        int $contextid,
        string $component,
        string $filearea,
        ?int $itemid
    ): ?string {
        global $CFG;
        if (empty($html)) {
            return null;
        }
        require_once($CFG->libdir . '/filelib.php');
        $rewritten = file_rewrite_pluginfile_urls($html, 'pluginfile.php', $contextid, $component, $filearea, $itemid);
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div>' . $rewritten . '</div>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        foreach ($document->getElementsByTagName('img') as $image) {
            $source = trim($image->getAttribute('src'));
            if (strpos($source, $CFG->wwwroot . '/') === 0) {
                return $source;
            }
            if (preg_match('~^/(?!/)~', $source)) {
                // Relative to the server, which is not the same as relative to $CFG->wwwroot.
                return $source;
            }
        }
        return null;
    }

    /**
     * URL of the placeholder used for announcements and blog posts without an image.
     *
     * @return string
     */
    public static function fallback_image(): string {
        global $OUTPUT;
        return $OUTPUT->image_url('default_announcement_image', 'block_latest_news')->out(false);
    }
}
