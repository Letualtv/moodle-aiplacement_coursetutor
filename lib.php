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

/**
 * Library callbacks for aiplacement_coursetutor.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the questions report to the course administration menu.
 *
 * @param navigation_node $navigation Course administration node.
 * @param stdClass $course Course record.
 * @param context_course $context Course context.
 */
function aiplacement_coursetutor_extend_navigation_course(
    navigation_node $navigation,
    stdClass $course,
    context_course $context,
): void {
    if (
        !\core\plugininfo\aiplacement::is_plugin_enabled('coursetutor')
            || !has_capability('aiplacement/coursetutor:viewreport', $context)
    ) {
        return;
    }
    $navigation->add(
        get_string('questionsreport', 'aiplacement_coursetutor'),
        new \core\url('/ai/placement/coursetutor/report.php', ['id' => $course->id]),
        navigation_node::TYPE_SETTING,
        null,
        'aiplacement_coursetutor_report',
        new \core\output\pix_icon('i/report', ''),
    );
}
