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
 * Tests for the daily question limit.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\aiplacement_coursetutor\local\question_limiter::class)]
final class question_limiter_test extends \advanced_testcase {
    /**
     * Insert a log entry.
     *
     * @param int $userid
     * @param int $time
     */
    private function log_question(int $userid, int $time): void {
        global $DB;
        $DB->insert_record('aiplacement_coursetutor_log', [
            'courseid' => 1, 'userid' => $userid, 'question' => 'q', 'mode' => 'ai', 'sourcecount' => 1, 'timecreated' => $time,
        ]);
    }

    public function test_counts_only_today_in_user_timezone(): void {
        $this->resetAfterTest();
        set_config('maxquestionsperday', 3, 'aiplacement_coursetutor');
        $user = $this->getDataGenerator()->create_user(['timezone' => 'Europe/Madrid']);
        $other = $this->getDataGenerator()->create_user();

        // 2026-12-10 12:00 Madrid.
        $clock = $this->mock_clock_with_frozen((new \DateTimeImmutable('2026-12-10 12:00', new \DateTimeZone('Europe/Madrid')))
            ->getTimestamp());
        $limiter = new question_limiter($clock);

        $this->assertSame(3, $limiter->remaining($user->id));

        $this->log_question($user->id, $clock->time() - HOURSECS);       // Today.
        $this->log_question($user->id, $clock->time() - 13 * HOURSECS);  // Yesterday 22:00 Madrid.
        $this->log_question($other->id, $clock->time());                 // Someone else.

        $this->assertSame(2, $limiter->remaining($user->id));

        $this->log_question($user->id, $clock->time());
        $this->log_question($user->id, $clock->time());
        $this->assertSame(0, $limiter->remaining($user->id));
        $this->assertFalse($limiter->is_exceeded($user->id));

        // A concurrent request recorded one more than allowed.
        $this->log_question($user->id, $clock->time());
        $this->assertSame(0, $limiter->remaining($user->id));
        $this->assertTrue($limiter->is_exceeded($user->id));
    }

    public function test_zero_means_unlimited(): void {
        $this->resetAfterTest();
        set_config('maxquestionsperday', 0, 'aiplacement_coursetutor');
        $user = $this->getDataGenerator()->create_user();

        $limiter = new question_limiter($this->mock_clock_with_frozen());
        $this->assertSame(question_limiter::UNLIMITED, $limiter->remaining($user->id));
        $this->assertFalse($limiter->is_exceeded($user->id));
    }
}
