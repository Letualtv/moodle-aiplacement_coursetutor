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
 * Strings for component aiplacement_coursetutor, language 'en'.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['coursetutor:ask'] = 'Ask the course tutor';
$string['limitreached'] = 'You have reached today\'s question limit. Try again tomorrow.';
$string['maxcontextchars'] = 'Maximum course text per question';
$string['maxcontextchars_desc'] = 'Maximum number of characters of course content sent to the AI provider with each question. Higher values give more context and cost more.';
$string['maxquestionsperday'] = 'Questions per user and day';
$string['maxquestionsperday_desc'] = 'How many questions each user can ask per day. 0 means unlimited.';
$string['pluginname'] = 'Course tutor';
$string['privacy:metadata:core_ai'] = 'Questions are sent to the AI subsystem, together with the course content used to answer them.';
$string['privacy:metadata:log'] = 'Questions asked to the course tutor.';
$string['privacy:metadata:log:courseid'] = 'The course the question was asked in.';
$string['privacy:metadata:log:mode'] = 'How the question was answered.';
$string['privacy:metadata:log:question'] = 'The question.';
$string['privacy:metadata:log:timecreated'] = 'When the question was asked.';
$string['privacy:metadata:log:userid'] = 'The user who asked the question.';
$string['tutordisabled'] = 'The course tutor is not enabled on this site.';
