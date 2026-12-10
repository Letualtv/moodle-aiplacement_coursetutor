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

namespace aiplacement_coursetutor;

/**
 * Tests for the hook callbacks.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\aiplacement_coursetutor\hook_callbacks::class)]
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * Insert a log entry.
     *
     * @param int $courseid
     * @param int $userid
     */
    private function log_question(int $courseid, int $userid): void {
        global $DB;
        $DB->insert_record('aiplacement_coursetutor_log', [
            'courseid' => $courseid, 'userid' => $userid, 'question' => 'q', 'mode' => 'ai', 'sourcecount' => 1,
            'timecreated' => time(),
        ]);
    }

    public function test_course_and_user_deletion_remove_log(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course1 = $generator->create_course();
        $course2 = $generator->create_course();
        $user1 = $generator->create_user();
        $user2 = $generator->create_user();
        $this->log_question($course1->id, $user1->id);
        $this->log_question($course2->id, $user1->id);
        $this->log_question($course2->id, $user2->id);

        delete_course($course1, false);
        $this->assertFalse($DB->record_exists('aiplacement_coursetutor_log', ['courseid' => $course1->id]));

        delete_user($user1);
        $this->assertFalse($DB->record_exists('aiplacement_coursetutor_log', ['userid' => $user1->id]));
        $this->assertTrue($DB->record_exists('aiplacement_coursetutor_log', ['userid' => $user2->id]));
    }
}
