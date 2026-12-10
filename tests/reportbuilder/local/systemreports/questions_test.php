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

namespace aiplacement_coursetutor\reportbuilder\local\systemreports;

use core_reportbuilder\exception\report_access_exception;
use core_reportbuilder\system_report_factory;

/**
 * Tests for the teacher questions report.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(questions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\aiplacement_coursetutor\reportbuilder\local\entities\question::class)]
final class questions_test extends \advanced_testcase {
    /**
     * Insert a log entry.
     *
     * @param int $courseid
     * @param int $userid
     * @param string $question
     */
    private function log_question(int $courseid, int $userid, string $question): void {
        global $DB;
        $DB->insert_record('aiplacement_coursetutor_log', [
            'courseid' => $courseid, 'userid' => $userid, 'question' => $question, 'mode' => 'search',
            'sourcecount' => 2, 'timecreated' => time(),
        ]);
    }

    public function test_teacher_sees_questions_of_their_course_only(): void {
        global $PAGE;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $other = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student', ['firstname' => 'Lucía', 'lastname' => 'Ruiz']);
        $this->log_question($course->id, $student->id, '¿Qué es el silencio administrativo?');
        $this->log_question($other->id, $student->id, 'Pregunta de otro curso');

        $this->setUser($teacher);
        $context = \context_course::instance($course->id);
        $PAGE->set_url('/ai/placement/coursetutor/report.php', ['id' => $course->id]);
        $PAGE->set_context($context);

        $html = system_report_factory::create(questions::class, $context)->output();

        $this->assertStringContainsString('¿Qué es el silencio administrativo?', $html);
        $this->assertStringContainsString('Lucía Ruiz', $html);
        $this->assertStringContainsString(get_string('mode_search', 'aiplacement_coursetutor'), $html);
        $this->assertStringNotContainsString('Pregunta de otro curso', $html);
    }

    public function test_separate_groups_limit_non_editing_teachers(): void {
        global $PAGE;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $groupa = $generator->create_group(['courseid' => $course->id]);
        $groupb = $generator->create_group(['courseid' => $course->id]);
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $studenta = $generator->create_and_enrol($course, 'student');
        $studentb = $generator->create_and_enrol($course, 'student');
        $generator->create_group_member(['groupid' => $groupa->id, 'userid' => $teacher->id]);
        $generator->create_group_member(['groupid' => $groupa->id, 'userid' => $studenta->id]);
        $generator->create_group_member(['groupid' => $groupb->id, 'userid' => $studentb->id]);
        $this->log_question($course->id, $studenta->id, 'Pregunta del grupo A');
        $this->log_question($course->id, $studentb->id, 'Pregunta del grupo B');

        $this->setUser($teacher);
        $context = \context_course::instance($course->id);
        $PAGE->set_url('/ai/placement/coursetutor/report.php', ['id' => $course->id]);
        $PAGE->set_context($context);

        $html = system_report_factory::create(questions::class, $context)->output();

        $this->assertStringContainsString('Pregunta del grupo A', $html);
        $this->assertStringNotContainsString('Pregunta del grupo B', $html);
    }

    public function test_students_cannot_view(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));

        $this->expectException(report_access_exception::class);
        system_report_factory::create(questions::class, \context_course::instance($course->id));
    }
}
