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
 * Teacher report: questions asked to the course tutor in a course.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use aiplacement_coursetutor\reportbuilder\local\systemreports\questions;
use core_reportbuilder\system_report_factory;

require(__DIR__ . '/../../../config.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);

$context = context_course::instance($course->id);
require_capability('aiplacement/coursetutor:viewreport', $context);

$PAGE->set_url(new core\url('/ai/placement/coursetutor/report.php', ['id' => $course->id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('questionsreport', 'aiplacement_coursetutor'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$report = system_report_factory::create(questions::class, $context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('questionsreport', 'aiplacement_coursetutor'));
echo $report->output();
echo $OUTPUT->footer();
