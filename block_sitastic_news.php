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
 * News item block class.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_sitastic_news\announcements_helper;
use block_sitastic_news\blog_posts_helper;
use block_sitastic_news\courses_helper;
use block_sitastic_news\static_layouts;

/**
 * Sitastic News block.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_sitastic_news extends block_base {
    /**
     * Set the default title.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_sitastic_news');
    }

    /**
     * Build the block content.
     *
     * @return stdClass
     */
    public function get_content() {
        global $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        if (empty($this->instance)) {
            return $this->content;
        }

        // Configuration.
        $displaydates = $this->config->display_dates ?? 0;
        $displayauthor = $this->config->display_author ?? 0;
        $contenttype = $this->config->content_type ?? 'announcements';
        // Never below 1: older versions could save 0, which the database treats as "no limit".
        $numitems = max(1, min(12, (int)($this->config->num_items ?? 3)));
        $slidesperview = max(1, min(6, (int)($this->config->slides_per_view ?? 1)));
        // Effects that visually only render one slide at a time — keep the
        // container height in sync with the JS-side fallback.
        $singleslideeffects = ['fade-vertical', 'fade-horizontal', 'cube', 'coverflow', 'flip', 'cards', 'creative'];
        if (in_array($this->config->transition ?? '', $singleslideeffects, true)) {
            $slidesperview = 1;
        }

        // Image height: free integer (px). When the user leaves the field
        // blank we fall back to a transition-specific default — each preset
        // has a comfortable size that fits its visual style. We also remember
        // whether the user explicitly set a value so the template can choose
        // to apply it as a max-height cap (Hero) instead of a fixed size.
        $defaultheights = [
            'slide-vertical'    => 50,
            'slide-horizontal'  => 50,
            'ticker-vertical'   => 50,
            'ticker-horizontal' => 50,
            'fade-vertical'     => 50,
            'fade-horizontal'   => 50,
            'cube'              => 200,
            'coverflow'         => 200,
            'flip'              => 200,
            'cards'             => 200,
            'creative'          => 200,
            'magazine'          => 220,
            'hero'              => 600,
            'overlay'           => 240,
            'image-only'        => 240,
            'text-only'         => 50,
        ] + static_layouts::DEFAULT_HEIGHTS;
        $userimageheight = (int)($this->config->image_height ?? 0);
        $usersetheight = $userimageheight > 0;
        $imageheight = $usersetheight
            ? $userimageheight
            : ($defaultheights[$this->config->transition ?? 'slide-vertical'] ?? 50);
        $imageheight = max(30, min(2000, $imageheight));

        $validratios = ['6:6', '4:8', '3:9'];
        $ratio = (string)($this->config->image_text_ratio ?? '4:8');
        if (!in_array($ratio, $validratios, true)) {
            $ratio = '4:8';
        }
        [$imagecol, $textcol] = array_map('intval', explode(':', $ratio));

        // Layout is derived from the transition. The "preset" transitions
        // (magazine, hero, overlay, image-only, text-only) carry their structure
        // with them; everything else uses the default inline layout.
        $transitionlayouts = [
            'magazine'   => 'card',
            'hero'       => 'hero',
            'overlay'    => 'overlay',
            'image-only' => 'image-only',
            'text-only'  => 'text-only',
        ] + array_combine(static_layouts::TRANSITIONS, static_layouts::TRANSITIONS);
        $transitionvalue = $this->config->transition ?? 'slide-vertical';
        $layout = $transitionlayouts[$transitionvalue] ?? 'inline';
        // Hero always shows exactly one big slide; other preset transitions
        // honour the user's slides_per_view choice (or default 1).
        if ($layout === 'hero') {
            $slidesperview = 1;
        }

        $blocktitle = trim((string)($this->config->title ?? ''));

        // A blank size is saved as 0 and means the normal size.
        $fontsize = max(50, min(300, (int)($this->config->fontsize ?? 0) ?: 100));

        $color = function (string $field, string $default): string {
            $value = (string)($this->config->{$field} ?? '');
            return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $default;
        };
        $textcolor = $color('textcolor', '#2c3e50');
        $bgcolor = $color('backgroundcolor', '#ffffff');
        $color1 = $color('color1', '#4a69bd');
        $color2 = $color('color2', '#6a89cc');
        $transition = $this->config->transition ?? 'slide-vertical';

        // Text-label background for slide-vertical: configurable colour + opacity.
        $textbgcolor = $color('textbgcolor', $color1);
        $textbgopacity = max(0, min(100, (int)($this->config->textbgopacity ?? 0)));
        $hex = ltrim($textbgcolor, '#');
        $tbr = hexdec(substr($hex, 0, 2));
        $tbg = hexdec(substr($hex, 2, 2));
        $tbb = hexdec(substr($hex, 4, 2));
        $tba = round($textbgopacity / 100, 2);
        $textbg = "rgba({$tbr},{$tbg},{$tbb},{$tba})";

        $courseid = $this->page->course->id ?? SITEID;
        $course = get_course($courseid);

        $options = [
            'summarylength' => max(0, min(500, (int)($this->config->summary_length ?? 0))),
            'newdays' => max(0, min(365, (int)($this->config->new_days ?? 0))),
            'label' => !empty($this->config->display_label),
            'pinnedfirst' => !empty($this->config->pinned_first),
        ];
        // Some views have room for fewer items than were asked for.
        $numitems = min($numitems, static_layouts::MAX_ITEMS[$transition] ?? $numitems);
        $viewall = !empty($this->config->view_all);
        $allurl = null;
        $announcements = [];
        if ($contenttype === 'announcements') {
            $announcements = announcements_helper::get_announcements_data(
                $numitems,
                $course,
                (bool)$displaydates,
                (bool)$displayauthor,
                $options
            );
            $allurl = $viewall && $announcements ? announcements_helper::get_all_url($course) : null;
        } else if ($contenttype === 'blogposts') {
            $blogtag = !empty($this->config->blog_tag) ? (int)$this->config->blog_tag : null;
            $announcements = $blogtag === blog_posts_helper::TAG_LOST ? [] : blog_posts_helper::get_blog_posts_data(
                $numitems,
                $course,
                (bool)$displaydates,
                (bool)$displayauthor,
                $blogtag,
                $options
            );
            $allurl = blog_posts_helper::get_all_url($course, $blogtag);
        } else if ($contenttype === 'courses') {
            // Moodle's autocomplete with multiple=true returns either an array
            // or a comma-separated PARAM_SEQUENCE string depending on the path;
            // normalize both here.
            $normalize = function ($raw) {
                if (is_array($raw)) {
                    return array_filter(array_map('intval', $raw));
                }
                if (is_string($raw) && $raw !== '') {
                    return array_filter(array_map('intval', explode(',', $raw)));
                }
                return [];
            };
            $coursesmode = $this->config->courses_mode ?? 'course';
            if ($coursesmode === 'category') {
                $categoryids = $normalize($this->config->categories ?? '');
                $courseids = courses_helper::expand_categories_to_courses($categoryids);
                $allurl = courses_helper::get_all_url($categoryids);
            } else {
                $courseids = $normalize($this->config->courses ?? '');
                $allurl = courses_helper::get_all_url();
            }
            $announcements = courses_helper::get_courses_data(
                $numitems,
                $courseids,
                (bool)$displaydates,
                (bool)$displayauthor,
                $options
            );
        }

        if ($contenttype === 'blogposts') {
            $lost = $blogtag === blog_posts_helper::TAG_LOST && $this->page->user_is_editing();
            $noitemsmessage = get_string($lost ? 'blogtag_lost' : 'noblogposts', 'block_sitastic_news');
        } else if ($contenttype === 'courses') {
            $noitemsmessage = get_string('nocourses', 'block_sitastic_news');
        } else {
            $noitemsmessage = get_string('noannouncements', 'block_sitastic_news');
        }

        $contextdata = [
            'blocktitle' => $blocktitle === '' ? '' : \block_sitastic_news\item_helper::plain_string(
                $blocktitle,
                $this->context ?? context_system::instance()
            ),
            'noitemsmessage' => $noitemsmessage,
            'fontsize' => $fontsize,
            'textcolor' => $textcolor,
            'bgcolor' => $bgcolor,
            'color1' => $color1,
            'color2' => $color2,
            'textbg' => $textbg,
            'transition' => $transition,
            'slidesperview' => $slidesperview,
            'imageheight' => $imageheight,
            'user_set_imageheight' => $usersetheight,
            'imagecol' => $imagecol,
            'textcol' => $textcol,
            'layout' => $layout,
            'is_inline' => $layout === 'inline',
            'is_overlay' => $layout === 'overlay',
            'is_card' => $layout === 'card',
            'is_hero' => $layout === 'hero',
            'is_imageonly' => $layout === 'image-only',
            'is_textonly' => $layout === 'text-only',
            'items' => $announcements,
            'noitems' => empty($announcements),
            'viewallurl' => $viewall && $announcements ? $allurl : null,
        ];
        $contextdata = static_layouts::extend($contextdata, $transition, (int)($this->config->columns ?? 3));
        $this->content->text = $OUTPUT->render_from_template('block_sitastic_news/vertical_news_ticker', $contextdata);

        $links = $this->stylesheet('css/style.css');
        if (!$contextdata['is_static'] && !$contextdata['noitems']) {
            $links .= $this->stylesheet('css/swiper-bundle.min.css');
            $this->page->requires->js($this->asset_url('js/swiper-bundle.min.js'), !$this->page->headerprinted);
            $this->page->requires->js_call_amd('block_sitastic_news/swiper-init-ticker1', 'init');
        }
        $this->content->text = $links . $this->content->text;

        return $this->content;
    }

    /**
     * URL of a file in this plugin. The modification time busts the browser cache on every save.
     *
     * @param string $path Path relative to the plugin directory.
     * @return moodle_url
     */
    private function asset_url(string $path): moodle_url {
        global $CFG;
        $mtime = filemtime($CFG->dirroot . '/blocks/sitastic_news/' . $path);
        return new moodle_url('/blocks/sitastic_news/' . $path, ['v' => (int)$mtime]);
    }

    /**
     * Loads a plugin stylesheet in <head> when that is still possible.
     *
     * @param string $path Path relative to the plugin directory.
     * @return string A <link> tag to print with the content if <head> is already out, else ''.
     */
    private function stylesheet(string $path): string {
        $url = $this->asset_url($path);
        if ($this->page->headerprinted) {
            return html_writer::empty_tag('link', ['rel' => 'stylesheet', 'href' => $url->out(false)]);
        }
        $this->page->requires->css($url);
        return '';
    }

    /**
     * Apply the configured title.
     */
    public function specialization() {
        $title = trim((string)($this->config->title ?? ''));
        $this->title = $title !== ''
            ? format_string($title, true, ['context' => $this->context])
            : get_string('defaulttitle', 'block_sitastic_news');
    }

    /**
     * Save the settings.
     *
     * @param stdClass $data Submitted configuration.
     * @param bool $nolongerused Not used.
     */
    public function instance_config_save($data, $nolongerused = false) {
        // The course and category pickers are submitted empty while they are hidden. Keep the earlier
        // choice then, so that trying another content type does not erase it.
        $mode = ($data->content_type ?? '') === 'courses' ? ($data->courses_mode ?? 'course') : '';
        foreach (['course' => 'courses', 'category' => 'categories'] as $usedby => $field) {
            if ($mode !== $usedby && !empty($this->config->{$field})) {
                $data->{$field} = $this->config->{$field};
            }
        }
        return parent::instance_config_save($data, $nolongerused);
    }

    /**
     * Several instances may be added to one page.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
    }

    /**
     * The block may be added to any page.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['all' => true];
    }
}
