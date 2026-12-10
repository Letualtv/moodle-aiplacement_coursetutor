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

use core_course\hook\before_course_deleted;
use core_user\hook\before_user_deleted;

/**
 * Hook callbacks for aiplacement_coursetutor.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Remove the question log of a course that is being deleted.
     *
     * @param before_course_deleted $hook The hook.
     */
    public static function before_course_deleted(before_course_deleted $hook): void {
        global $DB;
        $DB->delete_records('aiplacement_coursetutor_log', ['courseid' => $hook->course->id]);
    }

    /**
     * Remove the question log of a user that is being deleted.
     *
     * @param before_user_deleted $hook The hook.
     */
    public static function before_user_deleted(before_user_deleted $hook): void {
        global $DB;
        $DB->delete_records('aiplacement_coursetutor_log', ['userid' => $hook->user->id]);
    }
}
