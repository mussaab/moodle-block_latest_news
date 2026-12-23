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

/**
 * Logic shared by the announcement, blog post and course item builders.
 *
 * @package     block_sitastic_news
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
     * URL of the first <img> in a piece of stored HTML that is a file in this site's file storage, else null.
     *
     * Other addresses are skipped. Images on other servers would tell that server who is reading the page, and
     * other addresses on this site could be any page.
     *
     * @param string|null $html Stored HTML, still containing @@PLUGINFILE@@ placeholders.
     * @param int $contextid
     * @param string $component
     * @param string $filearea
     * @param int|null $itemid Null if the URLs of the file area contain no item id.
     * @return string|null
     */
    public static function first_html_image(
        ?string $html,
        int $contextid,
        string $component,
        string $filearea,
        ?int $itemid
    ): ?string {
        if (empty($html)) {
            return null;
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        foreach ($document->getElementsByTagName('img') as $image) {
            $source = trim($image->getAttribute('src'));
            if (strpos($source, '@@PLUGINFILE@@/') === 0) {
                $path = rawurldecode(preg_replace('~[?#].*$~s', '', substr($source, strlen('@@PLUGINFILE@@'))));
                $split = strrpos($path, '/') + 1;
                $file = get_file_storage()->get_file(
                    $contextid,
                    $component,
                    $filearea,
                    $itemid ?? 0,
                    substr($path, 0, $split),
                    substr($path, $split)
                );
                $url = $file ? self::first_file_image([$file], $itemid !== null) : null;
            } else {
                $url = self::site_file_url($source);
            }
            if ($url !== null) {
                return $url;
            }
        }
        return null;
    }

    /**
     * The address if it is a file served by Moodle on this site, for example an image copied from another page.
     *
     * Only plain characters are accepted, because browsers read some addresses, such as those with a backslash,
     * differently from how they look. Moodle still checks whether the reader may see the file.
     *
     * @param string $source
     * @return string|null
     */
    private static function site_file_url(string $source): ?string {
        global $CFG;
        $base = $CFG->wwwroot . '/pluginfile.php/';
        $path = parse_url($base, PHP_URL_PATH);
        if (strpos($source, $path) === 0) {
            $source = $base . substr($source, strlen($path));
        }
        if (strpos($source, $base) !== 0) {
            return null;
        }
        $rest = substr($source, strlen($base));
        $folder = '~(^|/)\.{1,2}(/|$)~';
        if (!preg_match('~^[\w\-./%!$&\'()*+,;=:@?]+$~uD', $rest) || preg_match($folder, rawurldecode(strtok($rest, '?')))) {
            return null;
        }
        return $source;
    }

    /**
     * Add the optional magazine details to an item. Every detail is set, so templates never use one of a parent.
     *
     * @param \stdClass $item
     * @param array $options summarylength (characters, 0 for none), label (bool) and newdays (0 for never).
     * @param int $time When the item was published.
     * @param string|null $html Stored text of the item.
     * @param int|string $format Format of the text.
     * @param \context $context
     * @param string $label Topic of the item, already plain text.
     * @param bool $pinned
     */
    public static function add_extras(
        \stdClass $item,
        array $options,
        int $time,
        ?string $html,
        $format,
        \context $context,
        string $label = '',
        bool $pinned = false
    ): void {
        $length = (int)($options['summarylength'] ?? 0);
        $newdays = (int)($options['newdays'] ?? 0);
        $now = \core\di::get(\core\clock::class)->time();
        $item->summary = $length > 0 ? self::summary($html, $format, $context, $length) : '';
        $item->isnew = $newdays > 0 && $time <= $now && $time > $now - $newdays * DAYSECS;
        $item->label = !empty($options['label']) ? $label : '';
        $item->pinned = $pinned;
        $item->hasbadges = $item->isnew || $item->pinned || $item->label !== '';
    }

    /**
     * The start of a text as plain, unescaped text.
     *
     * @param string|null $html Stored text.
     * @param int|string $format
     * @param \context $context
     * @param int $length Maximum number of characters.
     * @return string
     */
    public static function summary(?string $html, $format, \context $context, int $length): string {
        $html = (string)$html;
        if ((int)$format === (int)FORMAT_PLAIN) {
            $html = s($html);
        } else if ((int)$format === (int)FORMAT_MARKDOWN) {
            $html = markdown_to_html($html);
        }
        // Scripts and styles have text of their own, and without a space the last and first words of blocks would join.
        $html = preg_replace('~<(script|style)\b.*?</\1\s*>~is', ' ', $html);
        $html = preg_replace('~<(?=/(?:p|div|li|h[1-6]|t[dhr]|blockquote)\b|br\b)~i', ' <', $html);
        $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', self::plain_string($html, $context)));
        return self::shorten($text, $length);
    }

    /**
     * Shorten plain text at the end of a word. Moodle's shorten_text() is for HTML and would close a "<b>" in the text.
     *
     * @param string $text
     * @param int $length Maximum number of characters.
     * @return string
     */
    private static function shorten(string $text, int $length): string {
        if (\core_text::strlen($text) <= $length) {
            return $text;
        }
        $start = \core_text::substr($text, 0, max(1, $length - 3) + 1);
        $space = \core_text::strrpos($start, ' ');
        // Languages without spaces between words are cut anywhere.
        $end = $space ? $space : \core_text::strlen($start) - 1;
        return rtrim(\core_text::substr($start, 0, $end)) . '...';
    }

    /**
     * The first tag of an item as plain, unescaped text.
     *
     * @param string $component
     * @param string $itemtype
     * @param int $itemid
     * @return string
     */
    public static function first_tag(string $component, string $itemtype, int $itemid): string {
        if (!\core_tag_tag::is_enabled($component, $itemtype)) {
            return '';
        }
        $tags = \core_tag_tag::get_item_tags($component, $itemtype, $itemid);
        return $tags ? html_entity_decode(reset($tags)->get_display_name(false), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
    }

    /**
     * URL of the placeholder used for announcements and blog posts without an image.
     *
     * @return string
     */
    public static function fallback_image(): string {
        global $OUTPUT;
        return $OUTPUT->image_url('default_announcement_image', 'block_sitastic_news')->out(false);
    }
}
