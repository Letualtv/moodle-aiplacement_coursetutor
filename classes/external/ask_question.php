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

namespace aiplacement_coursetutor\external;

use aiplacement_coursetutor\local\tutor;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service: answer a question from the course content the user can see.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ask_question extends external_api {
    /** @var int Maximum question length in characters. */
    public const MAX_QUESTION_LENGTH = 1000;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Course or module context id'),
            'question' => new external_value(PARAM_TEXT, 'The question'),
        ]);
    }

    /**
     * Answer a question.
     *
     * @param int $contextid Course or module context id.
     * @param string $question The question.
     * @return array
     */
    public static function execute(int $contextid, string $question): array {
        global $USER;

        [
            'contextid' => $contextid,
            'question' => $question,
        ] = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'question' => $question,
        ]);

        $context = \context::instance_by_id($contextid);
        self::validate_context($context);

        if (!\aiplacement_coursetutor\placement::is_available_in_context($context)) {
            throw new \invalid_parameter_exception('Context must be a course or an activity.');
        }
        if (!\core\plugininfo\aiplacement::is_plugin_enabled('coursetutor')) {
            throw new \moodle_exception('tutordisabled', 'aiplacement_coursetutor');
        }
        require_capability('aiplacement/coursetutor:ask', $context);

        $question = trim($question);
        if ($question === '' || \core_text::strlen($question) > self::MAX_QUESTION_LENGTH) {
            throw new \invalid_parameter_exception('Question must be between 1 and ' . self::MAX_QUESTION_LENGTH . ' characters.');
        }

        $answer = \core\di::get(tutor::class)->ask($context, (int) $USER->id, $question);

        $sources = [];
        foreach (array_values($answer->sources) as $index => $source) {
            $sources[] = [
                'number' => $index + 1,
                'title' => $source->title,
                'url' => $source->url->out(false),
                'excerpt' => shorten_text($source->text, 300),
            ];
        }

        return [
            'mode' => $answer->mode,
            'answer' => $answer->text === '' ? '' : format_text($answer->text, FORMAT_MARKDOWN, ['context' => $context]),
            'sources' => $sources,
            'remaining' => $answer->remaining,
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'mode' => new external_value(PARAM_ALPHA, 'How the question was answered: ai, search or nosources'),
            'answer' => new external_value(PARAM_RAW, 'Answer as HTML; empty unless mode is ai'),
            'sources' => new external_multiple_structure(
                new external_single_structure([
                    'number' => new external_value(PARAM_INT, 'Number used in citations'),
                    'title' => new external_value(PARAM_TEXT, 'Title of the course item'),
                    'url' => new external_value(PARAM_URL, 'Link to the course item'),
                    'excerpt' => new external_value(PARAM_TEXT, 'Short excerpt of the passage'),
                ]),
            ),
            'remaining' => new external_value(PARAM_INT, 'Questions left today, -1 if unlimited'),
        ]);
    }
}
