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

namespace aiplacement_coursetutor\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Tests for the privacy provider.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\aiplacement_coursetutor\privacy\provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Insert a log entry.
     *
     * @param int $courseid
     * @param int $userid
     * @param string $question
     */
    private function log_question(int $courseid, int $userid, string $question = 'Pregunta'): void {
        global $DB;
        $DB->insert_record('aiplacement_coursetutor_log', [
            'courseid' => $courseid, 'userid' => $userid, 'question' => $question, 'mode' => 'ai',
            'sourcecount' => 1, 'timecreated' => time(),
        ]);
    }

    /**
     * Two courses, two users, questions in both.
     *
     * @return array{0: \stdClass, 1: \stdClass, 2: \stdClass, 3: \stdClass}
     */
    private function setup_data(): array {
        $generator = $this->getDataGenerator();
        $course1 = $generator->create_course();
        $course2 = $generator->create_course();
        $user1 = $generator->create_user();
        $user2 = $generator->create_user();
        $this->log_question($course1->id, $user1->id, 'Primera');
        $this->log_question($course2->id, $user1->id);
        $this->log_question($course1->id, $user2->id);
        return [$course1, $course2, $user1, $user2];
    }

    public function test_get_contexts_and_users(): void {
        $this->resetAfterTest();
        [$course1, $course2, $user1, $user2] = $this->setup_data();
        $ctx1 = \context_course::instance($course1->id);

        $contexts = provider::get_contexts_for_userid($user1->id)->get_contextids();
        $this->assertEqualsCanonicalizing([$ctx1->id, \context_course::instance($course2->id)->id], $contexts);

        $userlist = new userlist($ctx1, 'aiplacement_coursetutor');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$user1->id, $user2->id], $userlist->get_userids());
    }

    public function test_export_user_data(): void {
        $this->resetAfterTest();
        [$course1, , $user1] = $this->setup_data();
        $ctx1 = \context_course::instance($course1->id);

        provider::export_user_data(new approved_contextlist($user1, 'aiplacement_coursetutor', [$ctx1->id]));

        $data = writer::with_context($ctx1)->get_data([get_string('pluginname', 'aiplacement_coursetutor')]);
        $this->assertCount(1, $data->questions);
        $this->assertSame('Primera', $data->questions[0]->question);
    }

    public function test_delete_for_context_user_and_users(): void {
        global $DB;
        $this->resetAfterTest();
        [$course1, $course2, $user1, $user2] = $this->setup_data();
        $ctx1 = \context_course::instance($course1->id);
        $ctx2 = \context_course::instance($course2->id);

        provider::delete_data_for_user(new approved_contextlist($user1, 'aiplacement_coursetutor', [$ctx2->id]));
        $this->assertFalse($DB->record_exists('aiplacement_coursetutor_log', ['courseid' => $course2->id]));
        $this->assertSame(2, $DB->count_records('aiplacement_coursetutor_log', ['courseid' => $course1->id]));

        provider::delete_data_for_users(new approved_userlist($ctx1, 'aiplacement_coursetutor', [$user2->id]));
        $this->assertSame([(string) $user1->id], array_values($DB->get_fieldset('aiplacement_coursetutor_log', 'userid', [])));

        provider::delete_data_for_all_users_in_context($ctx1);
        $this->assertSame(0, $DB->count_records('aiplacement_coursetutor_log'));
    }
}
