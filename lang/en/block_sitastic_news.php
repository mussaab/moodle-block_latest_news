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
 * Plugin strings are defined here.
 *
 * @package     block_sitastic_news
 * @category    string
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['backgroundcolor'] = 'Background colour';
$string['badgenew'] = 'New';
$string['badgepinned'] = 'Pinned';
$string['blocksettings'] = 'Block Settings';
$string['blocktitle'] = 'Block title';
$string['blocktitle_help'] = 'Heading shown both in the Moodle block frame and at the top of the news ticker. Leave blank to use the default plugin name.';
$string['blogtag'] = 'Blog tag';
$string['blogtag_any'] = 'Any tag (no filter)';
$string['blogtag_help'] = 'Filter blog posts by tag. Choose "Any tag" to show recent posts regardless of tags. Only blog tags that are actually used on at least one blog entry appear here. Enabled only when "Latest Blog Posts" is selected as the content type.';
$string['blogtag_lost'] = 'The tag chosen for this block does not exist on this site. Choose a tag, or "Any tag", in the settings of the block.';
$string['color1'] = 'Primary accent (header start, author tag, hover tint, slide stripe)';
$string['color2'] = 'Secondary accent (header end, image border, container outline)';
$string['colorheader'] = 'Color Settings';
$string['columns'] = 'Columns';
$string['columns_help'] = 'Number of cards per row for the Card grid and Overlay cards grid views.';
$string['contentdisplay'] = 'Content Type to Display';
$string['coursesmode'] = 'Select by';
$string['coursesmode_category'] = 'Category';
$string['coursesmode_course'] = 'Course';
$string['coursesmode_help'] = 'Choose how you want to pick the courses to display. "Course" lets you pick individual courses by name. "Category" lets you pick whole categories — every visible course inside the selected categories (and their subcategories) is then shown.';
$string['defaulttitle'] = 'Latest News';
$string['display_announcements_option'] = 'Latest Announcements';
$string['display_author_setting'] = 'Display Author';
$string['display_author_setting_help'] = 'Show the name of the person who wrote each announcement or blog post. For courses, the course category is shown instead.';
$string['display_blog_posts_option'] = 'Latest Blog Posts';
$string['display_courses_option'] = 'Courses';
$string['display_dates_setting'] = 'Display Dates';
$string['display_dates_setting_help'] = 'Show the date of each item: when the announcement was published or last edited, when the blog post was written, or when the course was created.';
$string['displaylabel'] = 'Topic label';
$string['displaylabel_help'] = 'Shows the first tag of an announcement or blog post, or the category of a course, above the title. Not shown in the small sliders, the tickers, Text only and Image only.';
$string['fontsize'] = 'Font size';
$string['fontsize_help'] = 'Scale all text in the block as a percentage of the page\'s base font size. 100 = normal, 125 = 25% larger, 75 = 25% smaller. Leave blank for 100. Accepts values from 50 to 300. Internally applied as an em value on the block container so all child text scales proportionally.';
$string['hiddencategory'] = 'Hidden category (ID {$a})';
$string['hiddencourse'] = 'Hidden course (ID {$a})';
$string['hiddentag'] = 'Unavailable tag (ID {$a})';
$string['imageheight'] = 'Image height';
$string['imageheight_help'] = 'Height of each announcement image in pixels. Leave blank to use the transition\'s own default — Slide / Ticker / Fade default to 50, the 3-D effects (Cube, Coverflow, Flip, Cards, Creative) default to 200, Magazine to 220, Hero to 600, Overlay and Image only to 240. Type any number from 30 to 2000 to override. For Hero this value caps the maximum image size, so a smaller value scales the image down while leaving it at its natural aspect ratio.';
$string['imagetextratio'] = 'Image / text column ratio';
$string['imagetextratio_help'] = 'Bootstrap 12-column split between the image and the text inside each slide. 6:6 is even, 4:8 gives more room to text, 3:9 maximises text space. Only applies to Coverflow, Flip, Cards and Creative, which show a large image beside the text.';
$string['newdays'] = 'Mark as new for';
$string['newdays_help'] = 'Items published within this time get a "New" label. Editing an item does not make it new again. Not shown in the small sliders, the tickers, Text only and Image only.';
$string['nextitem'] = 'Next news item';
$string['noannouncements'] = 'No announcements to display.';
$string['noblogposts'] = 'No blog posts to display.';
$string['nocourses'] = 'No courses to display.';
$string['numberofitems'] = 'Number of Items to Display';
$string['numberofitems_help'] = 'The maximum number of announcements, blog posts or courses to show in the block. Some views have room for fewer: Spotlight shows 1, the hero views with cards and the 2×2 grid show 4, Lead story shows 5 and Hero mosaic shows 6.';
$string['pausemotion'] = 'Pause moving news';
$string['pinnedfirst'] = 'Pinned announcements first';
$string['pinnedfirst_help'] = 'Shows announcements that are pinned in the forum before the others, with a "Pinned" label.';
$string['playmotion'] = 'Play moving news';
$string['pluginname'] = 'Sitastic News';
$string['previousitem'] = 'Previous news item';
$string['privacy:metadata'] = 'The Sitastic News block shows announcements, blog posts and courses that are stored by other parts of Moodle. It only stores the settings of each block, and no personal data.';
$string['selectcategories'] = 'Categories';
$string['selectcategories_help'] = 'Start typing to search for categories. Click a category to add it to the selection — every visible course inside that category (and its subcategories) will be shown. Click the × on a chip to remove it.';
$string['selectcategories_placeholder'] = 'No categories selected';
$string['selectcourses'] = 'Courses';
$string['selectcourses_help'] = 'Start typing to search for courses. Click a course to add it to the selection — selected courses appear as removable chips. Click the × on a chip to remove it.';
$string['selectcourses_placeholder'] = 'No courses selected';
$string['sitastic_news:addinstance'] = 'Add a new Sitastic News block';
$string['sitastic_news:myaddinstance'] = 'Add a new Sitastic News block to the Dashboard';
$string['sizeoutofrange'] = 'Enter a number from {$a->min} to {$a->max}, or leave this blank for the normal size.';
$string['slidesperview'] = 'Slides visible at once';
$string['slidesperview_help'] = 'How many news items to show on screen at the same time. Only the Slide, Ticker and Magazine transitions support more than one visible slide; for any other transition this setting is disabled and falls back to 1.';
$string['spotlightbutton'] = 'Read more';
$string['summarylength'] = 'Summary';
$string['summarylength_help'] = 'Shows the start of the announcement, blog post or course description under the title. Not shown in the small sliders, the tickers, Text only and Image only.';
$string['summarylong'] = 'Long';
$string['summarymedium'] = 'Medium';
$string['summaryshort'] = 'Short';
$string['textbgcolor'] = 'Text label background (Slide vertical)';
$string['textbgopacity'] = 'Text label opacity (Slide vertical)';
$string['textbgopacity_help'] = 'Transparency of the colour band behind the title, date, and author text in the Slide (vertical) transition. 0% = fully transparent, 100% = fully opaque.';
$string['textcolor'] = 'Text colour';
$string['transition'] = 'Transition';
$string['transition_card_row'] = 'Dark card row (swipe, no script)';
$string['transition_cards'] = 'Cards';
$string['transition_coverflow'] = 'Coverflow';
$string['transition_creative'] = 'Creative';
$string['transition_cube'] = 'Cube';
$string['transition_fade_horizontal'] = 'Fade (horizontal)';
$string['transition_fade_vertical'] = 'Fade (vertical)';
$string['transition_flip'] = 'Flip';
$string['transition_grid'] = 'Card grid (static, image cards)';
$string['transition_grid_2x2'] = '2×2 grid (static, 4 cards)';
$string['transition_help'] = 'Animation effect used when moving between news items. Slide, Ticker and Fade can run vertically or horizontally; Cube, Coverflow, Flip, Cards and Creative always run horizontally. Ticker mode scrolls smoothly and continuously like a TV news ticker. Magazine, Hero, Overlay, Image only and Text only are layout presets — they use a slide-horizontal animation with a different slide structure.';
$string['transition_hero'] = 'Hero with thumbnail navigation';
$string['transition_hero_bottom'] = '3 cards + hero banner (static)';
$string['transition_hero_center'] = 'Stacked + hero center + side (static)';
$string['transition_hero_left'] = 'Hero left + stacked + side (static)';
$string['transition_hero_right'] = 'Side + stacked + hero right (static)';
$string['transition_hero_top'] = 'Hero banner + 3 cards (static)';
$string['transition_imageonly'] = 'Image only (no text)';
$string['transition_lead_list'] = 'Lead story + headlines (static)';
$string['transition_list'] = 'Thumbnail list (static)';
$string['transition_magazine'] = 'Magazine cards (image cover, title overlay)';
$string['transition_mosaic'] = 'Hero mosaic (static, 1 large + 2 side + 3 small)';
$string['transition_numbered'] = 'Numbered list (static, no images)';
$string['transition_overlay'] = 'Overlay (full-bleed image, text panel)';
$string['transition_overlay_grid'] = 'Overlay cards grid (static, text over image)';
$string['transition_portrait_row'] = 'Portrait card row (swipe, no script)';
$string['transition_slide_horizontal'] = 'Slide (horizontal)';
$string['transition_slide_vertical'] = 'Slide (vertical)';
$string['transition_slider_headlines'] = 'Slider + headlines (autoplay, click a headline)';
$string['transition_spotlight'] = 'Spotlight feature (static, one story)';
$string['transition_textonly'] = 'Text only (no image)';
$string['transition_ticker_bar'] = 'Scrolling headline bar';
$string['transition_ticker_horizontal'] = 'Ticker (horizontal, continuous)';
$string['transition_ticker_vertical'] = 'Ticker (vertical, continuous)';
$string['transition_timeline'] = 'Timeline feed (static, no images)';
$string['transition_title_thumb'] = 'Title + thumbnail columns (static)';
$string['transitionheader'] = 'Transition';
$string['viewall'] = 'View all';
$string['viewallsetting'] = 'Link to all items';
$string['viewallsetting_help'] = 'Adds a link under the news to all announcements, blog posts or courses.';
