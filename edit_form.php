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
 * Form for editing sitastic_news block instances.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Form for editing Sitastic News block instances.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_sitastic_news_edit_form extends block_edit_form {
    /**
     * Normalise a saved multi-select value (array or comma-separated string) to ids.
     *
     * @param mixed $raw
     * @return int[]
     */
    private function selected_ids($raw): array {
        $values = is_array($raw) ? $raw : explode(',', (string)$raw);
        return array_values(array_filter(array_map('intval', $values)));
    }

    /**
     * Load the saved settings, showing sizes that were left blank as blank instead of 0.
     *
     * @param array|stdClass $defaults
     */
    public function set_data($defaults) {
        parent::set_data($defaults);
        foreach (['image_height', 'fontsize'] as $field) {
            if (isset($this->block->config->{$field}) && (int)$this->block->config->{$field} <= 0) {
                $this->_form->setDefaults(['config_' . $field => '']);
            }
        }
    }

    /**
     * Show the form. Its script has to be requested here: scripts requested while a form in a pop-up is being
     * defined are discarded. A template is used because $this->page is not the page that is being sent.
     */
    public function display() {
        global $OUTPUT;
        echo $OUTPUT->render_from_template('block_sitastic_news/settings_script', []);
        parent::display();
    }

    /**
     * Check the sizes, which would otherwise be changed without notice.
     *
     * @param array $data
     * @param array $files
     * @return array Errors by element name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (['image_height' => [30, 2000], 'fontsize' => [50, 300]] as $field => [$min, $max]) {
            $value = (int)($data['config_' . $field] ?? 0);
            if ($value !== 0 && ($value < $min || $value > $max)) {
                $errors['config_' . $field . '_group'] = get_string(
                    'sizeoutofrange',
                    'block_sitastic_news',
                    ['min' => $min, 'max' => $max]
                );
            }
        }
        return $errors;
    }

    /**
     * Add the block specific settings.
     *
     * @param MoodleQuickForm $mform
     */
    protected function specific_definition($mform) {
        global $OUTPUT;

        // Section 1: Main Block Settings ---.
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block_sitastic_news'));

        $mform->addElement('text', 'config_title', get_string('blocktitle', 'block_sitastic_news'), ['size' => 40]);
        $mform->setType('config_title', PARAM_TEXT);
        $mform->setDefault('config_title', get_string('defaulttitle', 'block_sitastic_news'));
        $mform->addHelpButton('config_title', 'blocktitle', 'block_sitastic_news');

        $mform->addElement('advcheckbox', 'config_display_dates', get_string('display_dates_setting', 'block_sitastic_news'));
        $mform->setDefault('config_display_dates', 0);
        $mform->addHelpButton('config_display_dates', 'display_dates_setting', 'block_sitastic_news');

        $mform->addElement('advcheckbox', 'config_display_author', get_string('display_author_setting', 'block_sitastic_news'));
        $mform->setDefault('config_display_author', 0);
        $mform->addHelpButton('config_display_author', 'display_author_setting', 'block_sitastic_news');

        $mform->addElement(
            'select',
            'config_num_items',
            get_string('numberofitems', 'block_sitastic_news'),
            array_combine(range(1, 12), range(1, 12))
        );
        $mform->setDefault('config_num_items', 3);
        $mform->addHelpButton('config_num_items', 'numberofitems', 'block_sitastic_news');

        $mform->addElement('select', 'config_summary_length', get_string('summarylength', 'block_sitastic_news'), [
            0 => get_string('none'),
            80 => get_string('summaryshort', 'block_sitastic_news'),
            160 => get_string('summarymedium', 'block_sitastic_news'),
            300 => get_string('summarylong', 'block_sitastic_news'),
        ]);
        $mform->setDefault('config_summary_length', 0);
        $mform->addHelpButton('config_summary_length', 'summarylength', 'block_sitastic_news');

        $mform->addElement('advcheckbox', 'config_display_label', get_string('displaylabel', 'block_sitastic_news'));
        $mform->addHelpButton('config_display_label', 'displaylabel', 'block_sitastic_news');

        $newchoices = [0 => get_string('never')];
        foreach ([1, 3, 7, 14, 30] as $days) {
            $newchoices[$days] = get_string('numday' . ($days > 1 ? 's' : ''), '', $days);
        }
        $mform->addElement('select', 'config_new_days', get_string('newdays', 'block_sitastic_news'), $newchoices);
        $mform->setDefault('config_new_days', 0);
        $mform->addHelpButton('config_new_days', 'newdays', 'block_sitastic_news');

        $mform->addElement('advcheckbox', 'config_pinned_first', get_string('pinnedfirst', 'block_sitastic_news'));
        $mform->addHelpButton('config_pinned_first', 'pinnedfirst', 'block_sitastic_news');
        $mform->disabledIf('config_pinned_first', 'config_content_type', 'neq', 'announcements');

        $mform->addElement('advcheckbox', 'config_view_all', get_string('viewallsetting', 'block_sitastic_news'));
        $mform->addHelpButton('config_view_all', 'viewallsetting', 'block_sitastic_news');

        $slidesperviewchoices = array_combine(range(1, 6), range(1, 6));
        $mform->addElement(
            'select',
            'config_slides_per_view',
            get_string('slidesperview', 'block_sitastic_news'),
            $slidesperviewchoices
        );
        $mform->setDefault('config_slides_per_view', 1);
        $mform->addHelpButton('config_slides_per_view', 'slidesperview', 'block_sitastic_news');

        // Image height: free numeric input with a "px" suffix. Default empty so
        // each transition can fall back to its own sensible default server-side.
        $imageheightgroup = [
            $mform->createElement(
                'text',
                'config_image_height',
                '',
                ['size' => 5, 'inputmode' => 'numeric', 'placeholder' => 'auto']
            ),
            $mform->createElement(
                'static',
                'config_image_height_unit',
                '',
                '<span class="ms-2 text-muted">px</span>'
            ),
        ];
        $mform->addGroup(
            $imageheightgroup,
            'config_image_height_group',
            get_string('imageheight', 'block_sitastic_news'),
            '',
            false
        );
        $mform->setType('config_image_height', PARAM_INT);
        $mform->setDefault('config_image_height', '');
        $mform->addHelpButton('config_image_height_group', 'imageheight', 'block_sitastic_news');

        $fontsizegroup = [
            $mform->createElement(
                'text',
                'config_fontsize',
                '',
                ['size' => 4, 'inputmode' => 'numeric', 'placeholder' => '100']
            ),
            $mform->createElement(
                'static',
                'config_fontsize_unit',
                '',
                '<span class="ms-2 text-muted">%</span>'
            ),
        ];
        $mform->addGroup(
            $fontsizegroup,
            'config_fontsize_group',
            get_string('fontsize', 'block_sitastic_news'),
            '',
            false
        );
        $mform->setType('config_fontsize', PARAM_INT);
        $mform->setDefault('config_fontsize', 100);
        $mform->addHelpButton('config_fontsize_group', 'fontsize', 'block_sitastic_news');

        $ratiochoices = ['6:6' => '6:6', '4:8' => '4:8', '3:9' => '3:9'];
        $mform->addElement('select', 'config_image_text_ratio', get_string('imagetextratio', 'block_sitastic_news'), $ratiochoices);
        $mform->setDefault('config_image_text_ratio', '4:8');
        $mform->addHelpButton('config_image_text_ratio', 'imagetextratio', 'block_sitastic_news');

        // Section: Transition (Swiper effect) ---.
        $mform->addElement('header', 'configtransitionheader', get_string('transitionheader', 'block_sitastic_news'));

        $transitionchoices = [
            'slide-vertical'    => get_string('transition_slide_vertical', 'block_sitastic_news'),
            'slide-horizontal'  => get_string('transition_slide_horizontal', 'block_sitastic_news'),
            'ticker-vertical'   => get_string('transition_ticker_vertical', 'block_sitastic_news'),
            'ticker-horizontal' => get_string('transition_ticker_horizontal', 'block_sitastic_news'),
            'fade-vertical'     => get_string('transition_fade_vertical', 'block_sitastic_news'),
            'fade-horizontal'   => get_string('transition_fade_horizontal', 'block_sitastic_news'),
            'cube'              => get_string('transition_cube', 'block_sitastic_news'),
            'coverflow'         => get_string('transition_coverflow', 'block_sitastic_news'),
            'flip'              => get_string('transition_flip', 'block_sitastic_news'),
            'cards'             => get_string('transition_cards', 'block_sitastic_news'),
            'creative'          => get_string('transition_creative', 'block_sitastic_news'),
            // Layout-preset transitions: image-driven structures, slide-horizontal animation under the hood.
            'magazine'          => get_string('transition_magazine', 'block_sitastic_news'),
            'hero'              => get_string('transition_hero', 'block_sitastic_news'),
            'overlay'           => get_string('transition_overlay', 'block_sitastic_news'),
            'image-only'        => get_string('transition_imageonly', 'block_sitastic_news'),
            'text-only'         => get_string('transition_textonly', 'block_sitastic_news'),
            // Static (non-animated) views.
            'grid'              => get_string('transition_grid', 'block_sitastic_news'),
            'overlay-grid'      => get_string('transition_overlay_grid', 'block_sitastic_news'),
            'list'              => get_string('transition_list', 'block_sitastic_news'),
            'numbered'          => get_string('transition_numbered', 'block_sitastic_news'),
            'mosaic'            => get_string('transition_mosaic', 'block_sitastic_news'),
            'lead-list' => get_string('transition_lead_list', 'block_sitastic_news'),
            'spotlight' => get_string('transition_spotlight', 'block_sitastic_news'),
            'timeline' => get_string('transition_timeline', 'block_sitastic_news'),
            'title-thumb' => get_string('transition_title_thumb', 'block_sitastic_news'),
            'hero-left' => get_string('transition_hero_left', 'block_sitastic_news'),
            'hero-right' => get_string('transition_hero_right', 'block_sitastic_news'),
            'hero-center' => get_string('transition_hero_center', 'block_sitastic_news'),
            'hero-top' => get_string('transition_hero_top', 'block_sitastic_news'),
            'hero-bottom' => get_string('transition_hero_bottom', 'block_sitastic_news'),
            'grid-2x2' => get_string('transition_grid_2x2', 'block_sitastic_news'),
            'card-row' => get_string('transition_card_row', 'block_sitastic_news'),
            'portrait-row' => get_string('transition_portrait_row', 'block_sitastic_news'),
            'ticker-bar' => get_string('transition_ticker_bar', 'block_sitastic_news'),
            'slider-headlines' => get_string('transition_slider_headlines', 'block_sitastic_news'),
        ];
        // The select carries the value and the disabledIf dependencies. The edit-form module hides its row
        // and lets the thumbnail gallery below drive it.
        $mform->addElement(
            'select',
            'config_transition',
            get_string('transition', 'block_sitastic_news'),
            $transitionchoices
        );
        $mform->setDefault('config_transition', 'slide-vertical');

        $selected = (string)($this->block->config->transition ?? 'slide-vertical');
        $choices = [];
        foreach ($transitionchoices as $value => $label) {
            $choices[] = [
                'value' => $value,
                'label' => $label,
                'preview' => (new moodle_url('/blocks/sitastic_news/pix/transitions/' . $value . '.svg'))->out(false),
                'selected' => $value === $selected,
            ];
        }
        $gallery = $OUTPUT->render_from_template('block_sitastic_news/transition_picker', ['choices' => $choices]);
        $mform->addElement('static', 'config_transitionpicker', get_string('transition', 'block_sitastic_news'), $gallery);
        $mform->addHelpButton('config_transitionpicker', 'transition', 'block_sitastic_news');

        // Slides per view only makes sense for Slide / Ticker / Magazine. The
        // others render one full-pane slide at a time.
        $mform->disabledIf(
            'config_slides_per_view',
            'config_transition',
            'in',
            ['fade-vertical', 'fade-horizontal', 'cube', 'coverflow', 'flip', 'cards', 'creative',
             'hero', 'overlay', 'image-only', 'text-only',
             'grid', 'overlay-grid', 'list', 'numbered', 'mosaic',
             'lead-list', 'spotlight', 'timeline', 'title-thumb', 'hero-left', 'hero-right', 'hero-center',
            'hero-top',
            'hero-bottom',
            'grid-2x2',
            'card-row',
            'portrait-row',
            'ticker-bar',
            'slider-headlines']
        );

        $mform->addElement(
            'select',
            'config_columns',
            get_string('columns', 'block_sitastic_news'),
            [2 => '2', 3 => '3', 4 => '4']
        );
        $mform->setDefault('config_columns', 3);
        $mform->addHelpButton('config_columns', 'columns', 'block_sitastic_news');
        // Columns only apply to the two grid views — disable it for every other transition.
        $mform->disabledIf(
            'config_columns',
            'config_transition',
            'in',
            array_values(array_diff(array_keys($transitionchoices), ['grid', 'overlay-grid']))
        );

        // The ratio only applies to the effects that show a large image beside the text. The other
        // transitions use a small thumbnail or put the text on the image.
        $mform->disabledIf(
            'config_image_text_ratio',
            'config_transition',
            'in',
            array_values(array_diff(array_keys($transitionchoices), ['coverflow', 'flip', 'cards', 'creative']))
        );

        // Section 2: Color Settings (formerly Style Settings) ---.
        $mform->addElement('header', 'configcolorheader', get_string('colorheader', 'block_sitastic_news'));

        $colorfields = [
            'textcolor' => '#2c3e50',
            'backgroundcolor' => '#ffffff',
            'color1' => '#4a69bd',
            'color2' => '#6a89cc',
            'textbgcolor' => '#4a69bd',
        ];

        // Register hidden Moodle form elements seeded with the SAVED value (so
        // opening and saving without changes preserves the saved colour). The
        // values flow through Moodle's dynamic-form save pipeline.
        foreach ($colorfields as $fieldname => $defaultvalue) {
            $key = 'config_' . $fieldname;
            $savedvalue = $this->block->config->{$fieldname} ?? $defaultvalue;
            $mform->addElement('hidden', $key, $savedvalue);
            $mform->setType($key, PARAM_TEXT);
            $mform->setDefault($key, $savedvalue);
        }

        // Visible colour pickers. The edit-form module copies each choice into its hidden element.
        $pickers = [];
        foreach ($colorfields as $fieldname => $defaultvalue) {
            $pickers[] = [
                'name' => $fieldname,
                'label' => get_string($fieldname, 'block_sitastic_news'),
                'value' => $this->block->config->{$fieldname} ?? $defaultvalue,
            ];
        }
        $mform->addElement('html', $OUTPUT->render_from_template('block_sitastic_news/colour_pickers', ['pickers' => $pickers]));

        $opacitychoices = [];
        for ($i = 0; $i <= 100; $i += 10) {
            $opacitychoices[$i] = $i . '%';
        }
        $mform->addElement(
            'select',
            'config_textbgopacity',
            get_string('textbgopacity', 'block_sitastic_news'),
            $opacitychoices
        );
        $mform->setType('config_textbgopacity', PARAM_INT);
        $mform->setDefault('config_textbgopacity', 0);
        $mform->addHelpButton('config_textbgopacity', 'textbgopacity', 'block_sitastic_news');

        // Section 3: Content Type Selection ---.
        $mform->addElement('header', 'configcontentheader', get_string('contentdisplay', 'block_sitastic_news'));

        $radiooptions = [];
        $radiooptions[] = $mform->createElement(
            'radio',
            'config_content_type',
            '',
            get_string('display_announcements_option', 'block_sitastic_news'),
            'announcements'
        );
        $radiooptions[] = $mform->createElement(
            'radio',
            'config_content_type',
            '',
            get_string('display_blog_posts_option', 'block_sitastic_news'),
            'blogposts'
        );
        $radiooptions[] = $mform->createElement(
            'radio',
            'config_content_type',
            '',
            get_string('display_courses_option', 'block_sitastic_news'),
            'courses'
        );

        $mform->addGroup($radiooptions, 'config_content_type_group', null, [' ', '<br />'], false);
        $mform->setDefault('config_content_type', 'announcements');

        // Blog tag filter — populated from every tag currently used on at least
        // one blog entry. Enabled only when "Blog posts" is selected.
        $tagoptions = ['' => get_string('blogtag_any', 'block_sitastic_news')];
        foreach (\block_sitastic_news\blog_posts_helper::get_available_blog_tags() as $tagid => $tagname) {
            $tagoptions[$tagid] = $tagname;
        }
        $savedtag = (int)($this->block->config->blog_tag ?? 0);
        if ($savedtag === \block_sitastic_news\blog_posts_helper::TAG_LOST) {
            $tagoptions[$savedtag] = get_string('blogtag_lost', 'block_sitastic_news');
        }
        if ($savedtag > 0 && !isset($tagoptions[$savedtag])) {
            $tagoptions[$savedtag] = get_string('hiddentag', 'block_sitastic_news', $savedtag);
        }
        $mform->addElement(
            'select',
            'config_blog_tag',
            get_string('blogtag', 'block_sitastic_news'),
            $tagoptions
        );
        $mform->setType('config_blog_tag', PARAM_INT);
        $mform->setDefault('config_blog_tag', '');
        $mform->addHelpButton('config_blog_tag', 'blogtag', 'block_sitastic_news');
        $mform->disabledIf('config_blog_tag', 'config_content_type', 'neq', 'blogposts');

        // Courses content type: a mode selector + a chip-style multi-select
        // (Moodle's autocomplete element gives free search + chip UI + X-to-remove).
        $coursesmodeoptions = [
            'course'   => get_string('coursesmode_course', 'block_sitastic_news'),
            'category' => get_string('coursesmode_category', 'block_sitastic_news'),
        ];
        $mform->addElement(
            'select',
            'config_courses_mode',
            get_string('coursesmode', 'block_sitastic_news'),
            $coursesmodeoptions
        );
        $mform->setDefault('config_courses_mode', 'course');
        $mform->addHelpButton('config_courses_mode', 'coursesmode', 'block_sitastic_news');
        $mform->disabledIf('config_courses_mode', 'config_content_type', 'neq', 'courses');

        // Moodle's own course picker searches while typing, so the form does not have to list every course.
        $coursepicker = $mform->addElement(
            'course',
            'config_courses',
            get_string('selectcourses', 'block_sitastic_news'),
            [
                'multiple' => true,
                'noselectionstring' => get_string('selectcourses_placeholder', 'block_sitastic_news'),
            ]
        );
        $hidden = \block_sitastic_news\courses_helper::get_hidden_selected_courses(
            $this->selected_ids($this->block->config->courses ?? '')
        );
        foreach ($hidden as $id => $label) {
            $coursepicker->addOption($label, $id);
        }
        $mform->setType('config_courses', PARAM_SEQUENCE);
        $mform->setDefault('config_courses', '');
        $mform->addHelpButton('config_courses', 'selectcourses', 'block_sitastic_news');
        $mform->hideIf('config_courses', 'config_content_type', 'neq', 'courses');
        $mform->hideIf('config_courses', 'config_courses_mode', 'neq', 'course');

        $categoryoptions = \block_sitastic_news\courses_helper::get_all_categories_for_select(
            $this->selected_ids($this->block->config->categories ?? '')
        );
        $mform->addElement(
            'autocomplete',
            'config_categories',
            get_string('selectcategories', 'block_sitastic_news'),
            $categoryoptions,
            [
                'multiple' => true,
                'noselectionstring' => get_string('selectcategories_placeholder', 'block_sitastic_news'),
            ]
        );
        $mform->setType('config_categories', PARAM_SEQUENCE);
        $mform->setDefault('config_categories', '');
        $mform->addHelpButton('config_categories', 'selectcategories', 'block_sitastic_news');
        $mform->hideIf('config_categories', 'config_content_type', 'neq', 'courses');
        $mform->hideIf('config_categories', 'config_courses_mode', 'neq', 'category');
    }
}
