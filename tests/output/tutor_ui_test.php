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

namespace aiplacement_coursetutor\output;

/**
 * Tests for where the course tutor is shown.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(tutor_ui::class)]
final class tutor_ui_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Page activity. */
    private \stdClass $page;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enabled', 1, 'aiplacement_coursetutor');
        $this->course = $this->getDataGenerator()->create_course();
        $this->page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
    }

    /**
     * Build a page for a context and page type.
     *
     * @param \context $context
     * @param string $pagetype
     * @param string $layout
     * @return \moodle_page
     */
    private function make_page(\context $context, string $pagetype, string $layout = 'incourse'): \moodle_page {
        $page = new \moodle_page();
        $page->set_context($context);
        $page->set_pagetype($pagetype);
        $page->set_pagelayout($layout);
        return $page;
    }

    public function test_shown_on_course_page_and_activities(): void {
        $coursecontext = \context_course::instance($this->course->id);
        $modcontext = \context_module::instance($this->page->cmid);

        $this->assertTrue(tutor_ui::should_show($this->make_page($coursecontext, 'course-view-topics', 'course')));
        $this->assertTrue(tutor_ui::should_show($this->make_page($modcontext, 'mod-page-view')));
    }

    public function test_hidden_on_other_course_pages_and_layouts(): void {
        $coursecontext = \context_course::instance($this->course->id);
        $modcontext = \context_module::instance($this->page->cmid);

        $this->assertFalse(tutor_ui::should_show($this->make_page($coursecontext, 'grade-report-user-index')));
        $this->assertFalse(tutor_ui::should_show($this->make_page($modcontext, 'mod-quiz-attempt')));
        $this->assertFalse(tutor_ui::should_show($this->make_page($modcontext, 'mod-page-view', 'popup')));
        $this->assertFalse(tutor_ui::should_show($this->make_page(\context_system::instance(), 'site-index')));
    }

    public function test_hidden_when_disabled_or_without_capability(): void {
        $coursecontext = \context_course::instance($this->course->id);
        $page = $this->make_page($coursecontext, 'course-view-topics', 'course');

        set_config('enabled', 0, 'aiplacement_coursetutor');
        $this->assertFalse(tutor_ui::should_show($page));

        set_config('enabled', 1, 'aiplacement_coursetutor');
        $studentrole = \core\di::get(\moodle_database::class)->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('aiplacement/coursetutor:ask', CAP_PROHIBIT, $studentrole, $coursecontext);
        $this->assertFalse(tutor_ui::should_show($page));
    }

    public function test_hidden_for_guests(): void {
        $this->setGuestUser();
        $page = $this->make_page(\context_course::instance($this->course->id), 'course-view-topics', 'course');

        $this->assertFalse(tutor_ui::should_show($page));
    }
}
