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

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(courses_helper::class)]
/**
 * Tests for the course items.
 *
 * @package     block_sitastic_news
 * @copyright   2025 Mossaab Mohamed Ali <mosab@mussaab.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_sitastic_news\courses_helper
 */
final class courses_helper_test extends \advanced_testcase {
    /**
     * Titles of the given courses that are shown to the current user.
     *
     * @param \stdClass[] $courses
     * @param int $limit
     * @return string[]
     */
    private function titles(array $courses, int $limit = 12): array {
        return array_column(courses_helper::get_courses_data($limit, array_column($courses, 'id'), false, false), 'title');
    }

    /**
     * Visible courses are shown to everyone who may browse the course list, enrolled or not.
     */
    public function test_visible_courses_do_not_need_enrolment(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $courses = [
            $generator->create_course(['fullname' => 'B open']),
            $generator->create_course(['fullname' => 'Hidden', 'visible' => 0]),
            $generator->create_course(['fullname' => 'A open']),
        ];

        $this->setUser($generator->create_user());
        $this->assertSame(['B open', 'A open'], $this->titles($courses));
        $this->assertSame(['B open'], $this->titles($courses, 1));

        // Visitors who are not logged in only see them on sites that are open to everyone.
        $this->setUser(null);
        set_config('forcelogin', 0);
        $this->assertSame(['B open', 'A open'], $this->titles($courses));
        set_config('forcelogin', 1);
        $this->assertSame([], $this->titles($courses));
    }

    /**
     * Without permission to browse the course list only the user's own courses are shown.
     */
    public function test_course_list_permission(): void {
        global $CFG;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $own = $generator->create_course(['fullname' => 'Own']);
        $other = $generator->create_course(['fullname' => 'Other']);
        $student = $generator->create_and_enrol($own, 'student');
        $context = \context_system::instance();
        foreach ([$CFG->defaultuserroleid, $CFG->guestroleid] as $roleid) {
            assign_capability('moodle/category:viewcourselist', CAP_PREVENT, $roleid, $context->id, true);
        }

        $this->setUser($student);
        $this->assertSame(['Own'], $this->titles([$own, $other]));
    }

    /**
     * Choosing a category includes its subcategories and leaves out hidden courses.
     */
    public function test_expand_categories(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $parent = $generator->create_category();
        $child = $generator->create_category(['parent' => $parent->id]);
        $expected = [
            (int)$generator->create_course(['category' => $parent->id])->id,
            (int)$generator->create_course(['category' => $child->id])->id,
        ];
        $generator->create_course(['category' => $parent->id, 'visible' => 0]);
        $generator->create_course();

        $this->setUser($generator->create_user());
        $this->assertEqualsCanonicalizing($expected, courses_helper::expand_categories_to_courses([$parent->id]));
        $this->assertSame([], courses_helper::expand_categories_to_courses([]));
    }

    /**
     * The category is the label or takes the place of the author, but is not shown twice.
     */
    public function test_category_label(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category(['name' => 'Arts & crafts']);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id, 'summary' => 'About it']);

        [$item] = courses_helper::get_courses_data(1, [$course->id], false, true);
        $this->assertSame(['Arts & crafts', ''], [$item->userfullname, $item->label]);
        $options = ['label' => true, 'summarylength' => 80];
        [$item] = courses_helper::get_courses_data(1, [$course->id], false, true, $options);
        $this->assertSame(['', 'Arts & crafts', 'About it'], [$item->userfullname, $item->label, $item->summary]);

        $this->assertStringContainsString('categoryid=' . $category->id, courses_helper::get_all_url([(int)$category->id]));
        $this->assertStringEndsWith('/course/index.php', courses_helper::get_all_url([1, 2]));
    }

    /**
     * Courses are read in batches, in order and skipping hidden ones, until there are enough.
     */
    public function test_many_courses(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        set_config('forcelogin', 0);
        $category = $this->getDataGenerator()->create_category();
        $ids = [];
        for ($i = 0; $i < 60; $i++) {
            $ids[] = $DB->insert_record('course', (object)[
                'category' => $category->id,
                'fullname' => "Course $i",
                'shortname' => "c$i",
                'visible' => (int)($i >= 55),
                'sortorder' => 1000 + $i,
                'summary' => '',
            ]);
        }
        $items = courses_helper::get_courses_data(3, $ids, false, false);
        $this->assertSame(['Course 55', 'Course 56', 'Course 57'], array_column($items, 'title'));
    }

    /**
     * The picker keeps selected courses the user may not see, without their name.
     */
    public function test_hidden_selected_courses(): void {
        $this->resetAfterTest();
        $visible = $this->getDataGenerator()->create_course();
        $hidden = $this->getDataGenerator()->create_course(['visible' => 0, 'fullname' => 'Secret']);
        $this->setUser($this->getDataGenerator()->create_user());
        $options = courses_helper::get_hidden_selected_courses([(int)$visible->id, (int)$hidden->id]);
        $this->assertSame([(int)$hidden->id], array_keys($options));
        $this->assertStringNotContainsString('Secret', reset($options));
        $this->assertSame([], courses_helper::get_hidden_selected_courses([]));
    }
}
