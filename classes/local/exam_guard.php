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
 * Stops the tutor from being used while the user is taking a quiz in the same course.
 *
 * An attempt counts as open when it is in progress or overdue, is not a preview, and its quiz has
 * not closed. Per-user overrides of the close time are not considered, so the guard errs on the
 * side of blocking.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exam_guard {
    /**
     * Create a guard.
     *
     * @param \core\clock $clock Clock.
     */
    public function __construct(
        /** @var \core\clock Clock. */
        private readonly \core\clock $clock,
    ) {
    }

    /**
     * Whether the user has an open quiz attempt in the course.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return bool
     */
    public function has_open_attempt(int $courseid, int $userid): bool {
        global $DB;

        if (!\core_component::get_component_directory('mod_quiz')) {
            return false;
        }
        $sql = "SELECT 1
                  FROM {quiz_attempts} qa
                  JOIN {quiz} q ON q.id = qa.quiz
                 WHERE q.course = :courseid
                   AND qa.userid = :userid
                   AND qa.preview = 0
                   AND qa.state IN ('inprogress', 'overdue')
                   AND (q.timeclose = 0 OR q.timeclose > :now)";
        return $DB->record_exists_sql($sql, [
            'courseid' => $courseid,
            'userid' => $userid,
            'now' => $this->clock->time(),
        ]);
    }
}
