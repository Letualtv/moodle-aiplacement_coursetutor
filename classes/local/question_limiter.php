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
 * Enforces the per-user daily question limit.
 *
 * The day starts at midnight in the user's time zone. A limit of 0 means unlimited.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class question_limiter {
    /** @var int Value returned by {@see remaining()} when there is no limit. */
    public const UNLIMITED = -1;

    /**
     * Create a limiter.
     *
     * @param \core\clock $clock Clock used to find the start of the day.
     */
    public function __construct(
        /** @var \core\clock Clock. */
        private readonly \core\clock $clock,
    ) {
    }

    /**
     * Questions the user can still ask today.
     *
     * @param int $userid User id.
     * @return int Remaining questions, or {@see UNLIMITED}.
     */
    public function remaining(int $userid): int {
        global $DB;

        $limit = (int) get_config('aiplacement_coursetutor', 'maxquestionsperday');
        if ($limit <= 0) {
            return self::UNLIMITED;
        }

        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        $midnight = usergetmidnight($this->clock->time(), \core_date::get_user_timezone($user));
        $asked = $DB->count_records_select(
            'aiplacement_coursetutor_log',
            'userid = :userid AND timecreated >= :midnight',
            ['userid' => $userid, 'midnight' => $midnight],
        );
        return max(0, $limit - $asked);
    }
}
