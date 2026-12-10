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
 * Web service calls for the course tutor.
 *
 * @module     aiplacement_coursetutor/repository
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';

/**
 * Ask the course tutor a question.
 *
 * @param {Number} contextid Course or module context id.
 * @param {String} question The question.
 * @returns {Promise<Object>} Mode, answer, sources and remaining questions.
 */
export const askQuestion = (contextid, question) => fetchMany([{
    methodname: 'aiplacement_coursetutor_ask_question',
    args: {contextid, question},
}])[0];
