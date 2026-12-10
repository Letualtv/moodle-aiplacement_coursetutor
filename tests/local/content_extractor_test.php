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

namespace aiplacement_coursetutor\local;

/**
 * Tests for the content extractor.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\aiplacement_coursetutor\local\content_extractor::class)]
final class content_extractor_test extends \advanced_testcase {
    /**
     * Build a course with visible, hidden and restricted content.
     *
     * @return array{0: \stdClass, 1: \stdClass, 2: \stdClass} Course, student and teacher.
     */
    private function create_course_with_content(): array {
        global $DB;

        set_config('enableavailability', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['numsections' => 2]);
        $DB->set_field(
            'course_sections',
            'summary',
            '<p>Introduction to <b>administrative law</b></p>',
            ['course' => $course->id, 'section' => 1]
        );
        $DB->set_field('course_sections', 'summaryformat', FORMAT_HTML, ['course' => $course->id, 'section' => 1]);

        $generator->create_module('page', [
            'course' => $course->id, 'section' => 1, 'name' => 'Visible page',
            'content' => '<p>The administrative act is valid from its notification.</p>',
        ]);
        $generator->create_module('page', [
            'course' => $course->id, 'section' => 1, 'name' => 'Hidden page', 'visible' => 0,
            'content' => '<p>Secret exam answers.</p>',
        ]);
        $generator->create_module('page', [
            'course' => $course->id, 'section' => 1, 'name' => 'Restricted page',
            'content' => '<p>Available next week.</p>',
            'availability' => json_encode(\core_availability\tree::get_root_json(
                [\availability_date\condition::get_json('>=', time() + WEEKSECS)],
            )),
        ]);
        $generator->create_module('label', [
            'course' => $course->id, 'section' => 2, 'intro' => '<p>Remember to review topic two.</p>',
        ]);
        $book = $generator->create_module('book', ['course' => $course->id, 'section' => 2, 'name' => 'Handbook']);
        $bookgenerator = $generator->get_plugin_generator('mod_book');
        $bookgenerator->create_chapter(['bookid' => $book->id, 'title' => 'Deadlines', 'content' => 'Appeals: one month.']);
        $bookgenerator->create_chapter(['bookid' => $book->id, 'title' => 'Draft', 'content' => 'Unfinished.', 'hidden' => 1]);

        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        return [$course, $student, $teacher];
    }

    /**
     * Flatten fragments to "title: text" strings for readable assertions.
     *
     * @param fragment[] $fragments
     * @return string
     */
    private function dump(array $fragments): string {
        return implode("\n", array_map(fn(fragment $f) => $f->title . ': ' . $f->text, $fragments));
    }

    public function test_student_only_gets_visible_content(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->create_course_with_content();
        $this->setUser($student);

        $fragments = (new content_extractor(\core\di::get(\core\clock::class)))->extract($course, $student->id);
        $dump = $this->dump($fragments);

        $this->assertStringContainsString('Introduction to administrative law', $dump);
        $this->assertStringContainsString('valid from its notification', $dump);
        $this->assertStringContainsString('Remember to review topic two', $dump);
        $this->assertStringContainsString('Handbook: Deadlines: Appeals: one month.', $dump);
        $this->assertStringNotContainsString('Secret exam answers', $dump);
        $this->assertStringNotContainsString('Available next week', $dump);
        $this->assertStringNotContainsString('Unfinished', $dump);
        $this->assertStringNotContainsString('<p>', $dump);
    }

    public function test_teacher_gets_hidden_content(): void {
        $this->resetAfterTest();
        [$course, , $teacher] = $this->create_course_with_content();
        $this->setUser($teacher);

        $dump = $this->dump((new content_extractor(\core\di::get(\core\clock::class)))->extract($course, $teacher->id));

        $this->assertStringContainsString('Secret exam answers', $dump);
        $this->assertStringContainsString('Available next week', $dump);
        $this->assertStringContainsString('Unfinished', $dump);
    }

    public function test_fragments_link_to_their_source(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->create_course_with_content();
        $this->setUser($student);

        $urls = [];
        foreach ((new content_extractor(\core\di::get(\core\clock::class)))->extract($course, $student->id) as $fragment) {
            $urls[$fragment->title] = $fragment->url->get_path();
        }

        $this->assertStringEndsWith('/mod/page/view.php', $urls['Visible page']);
        $this->assertStringEndsWith('/mod/book/view.php', $urls['Handbook: Deadlines']);
        $this->assertContains('/course/section.php', array_map(fn($u) => substr($u, -strlen('/course/section.php')), $urls));
    }

    public function test_assignment_description_hidden_until_submissions_open(): void {
        $this->resetAfterTest();
        $clock = $this->mock_clock_with_frozen();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $generator->create_module('assign', [
            'course' => $course->id, 'name' => 'Future task', 'intro' => 'Brief of the final project.',
            'alwaysshowdescription' => 0, 'allowsubmissionsfromdate' => $clock->time() + DAYSECS,
        ]);
        $generator->create_module('assign', [
            'course' => $course->id, 'name' => 'Open task', 'intro' => 'Brief of the first exercise.',
            'alwaysshowdescription' => 0, 'allowsubmissionsfromdate' => $clock->time() - DAYSECS,
        ]);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);

        $dump = $this->dump((new content_extractor($clock))->extract($course, $student->id));

        $this->assertStringNotContainsString('final project', $dump);
        $this->assertStringContainsString('first exercise', $dump);

        $clock->bump(2 * DAYSECS);
        $dump = $this->dump((new content_extractor($clock))->extract($course, $student->id));
        $this->assertStringContainsString('final project', $dump);
    }

    public function test_titles_are_plain_text(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_module('page', [
            'course' => $course->id, 'name' => 'Q&A "notes"', 'content' => 'Questions and answers.',
        ]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);

        $fragments = (new content_extractor(\core\di::get(\core\clock::class)))->extract($course, $student->id);

        $this->assertContains('Q&A "notes"', array_map(fn(fragment $f) => $f->title, $fragments));
    }

    public function test_empty_course_has_no_fragments(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');

        $this->assertSame([], (new content_extractor(\core\di::get(\core\clock::class)))->extract($course, $student->id));
    }
}
