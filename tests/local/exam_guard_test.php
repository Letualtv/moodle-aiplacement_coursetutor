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
 * Tests for the exam guard.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(exam_guard::class)]
final class exam_guard_test extends \advanced_testcase {
    /**
     * Insert a quiz attempt directly, without the question engine.
     *
     * @param int $quizid Quiz id.
     * @param int $userid User id.
     * @param string $state Attempt state.
     * @param int $preview 1 for a teacher preview.
     */
    public static function create_attempt(int $quizid, int $userid, string $state, int $preview = 0): void {
        global $DB;
        static $uniqueid = 900000;
        $attempt = $DB->count_records('quiz_attempts', ['quiz' => $quizid, 'userid' => $userid]) + 1;
        $DB->insert_record('quiz_attempts', [
            'quiz' => $quizid, 'userid' => $userid, 'attempt' => $attempt, 'uniqueid' => ++$uniqueid, 'layout' => '',
            'currentpage' => 0, 'preview' => $preview, 'state' => $state, 'timestart' => time(), 'timefinish' => 0,
            'timemodified' => time(), 'timecheckstate' => null, 'sumgrades' => null,
        ]);
    }

    public function test_open_attempts_block_only_their_course(): void {
        $this->resetAfterTest();
        $clock = $this->mock_clock_with_frozen();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $other = $generator->create_course();
        $user = $generator->create_user();
        $guard = new exam_guard($clock);

        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $this->assertFalse($guard->has_open_attempt($course->id, $user->id));

        self::create_attempt($quiz->id, $user->id, 'finished');
        $this->assertFalse($guard->has_open_attempt($course->id, $user->id));

        self::create_attempt($quiz->id, $user->id, 'inprogress', 1);
        $this->assertFalse($guard->has_open_attempt($course->id, $user->id), 'Previews do not count.');

        self::create_attempt($quiz->id, $user->id, 'overdue');
        $this->assertTrue($guard->has_open_attempt($course->id, $user->id));
        $this->assertFalse($guard->has_open_attempt($other->id, $user->id));
    }

    public function test_closed_quiz_does_not_block(): void {
        $this->resetAfterTest();
        $clock = $this->mock_clock_with_frozen();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'timeclose' => $clock->time() - HOURSECS]);
        self::create_attempt($quiz->id, $user->id, 'inprogress');

        $this->assertFalse((new exam_guard($clock))->has_open_attempt($course->id, $user->id));
    }
}
