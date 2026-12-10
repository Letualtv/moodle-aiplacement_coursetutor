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

namespace aiplacement_coursetutor\output;

use aiplacement_coursetutor\local\question_limiter;
use aiplacement_coursetutor\local\tutor;
use core\hook\output\after_http_headers;
use core\hook\output\before_footer_html_generation;

/**
 * Adds the course tutor button and drawer to course and activity pages.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tutor_ui {
    /** @var string Id of the drawer element, shared by the button and the drawer templates. */
    public const DRAWER_ID = 'aiplacement-coursetutor-drawer';

    /** @var string[] Page types where the tutor is never shown: quiz attempts and their summary. */
    private const EXCLUDED_PAGETYPES = ['mod-quiz-attempt', 'mod-quiz-summary'];

    /** @var string[] Page layouts where the tutor is never shown. */
    private const EXCLUDED_LAYOUTS = ['maintenance', 'print', 'redirect', 'embedded', 'popup', 'frametop', 'secure'];

    /**
     * Add the button that opens the drawer, below the page header.
     *
     * @param after_http_headers $hook The hook.
     */
    public static function add_button(after_http_headers $hook): void {
        global $PAGE, $OUTPUT;

        if (!self::should_show($PAGE)) {
            return;
        }
        $hook->add_html($OUTPUT->render_from_template('aiplacement_coursetutor/button', [
            'drawerid' => self::DRAWER_ID,
        ]));
    }

    /**
     * Add the drawer markup and its JavaScript.
     *
     * @param before_footer_html_generation $hook The hook.
     */
    public static function add_drawer(before_footer_html_generation $hook): void {
        global $PAGE, $OUTPUT, $USER;

        if (!self::should_show($PAGE)) {
            return;
        }

        $tutor = \core\di::get(tutor::class);
        $limiter = \core\di::get(question_limiter::class);
        $aiavailable = $tutor->is_ai_available($PAGE->context);
        $remaining = $limiter->remaining((int) $USER->id);

        $hook->add_html($OUTPUT->render_from_template('aiplacement_coursetutor/drawer', [
            'drawerid' => self::DRAWER_ID,
            'contextid' => $PAGE->context->id,
            'aiavailable' => $aiavailable,
            'policyaccepted' => !$aiavailable || $tutor->has_accepted_policy((int) $USER->id),
            'limited' => $remaining !== question_limiter::UNLIMITED,
            'remaining' => $remaining,
            'maxlength' => \aiplacement_coursetutor\external\ask_question::MAX_QUESTION_LENGTH,
        ]));
    }

    /**
     * Whether the tutor should be offered on this page.
     *
     * Shown on the course page and on activity pages, to users who can ask, when the placement is
     * enabled and the page does not opt out of AI features.
     *
     * @param \moodle_page $page The page being rendered.
     * @return bool
     */
    public static function should_show(\moodle_page $page): bool {
        if (during_initial_install() || !get_config('aiplacement_coursetutor', 'version')) {
            return false;
        }
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        if (
            in_array($page->pagelayout, self::EXCLUDED_LAYOUTS, true)
                || in_array($page->pagetype, self::EXCLUDED_PAGETYPES, true)
        ) {
            return false;
        }
        $context = $page->context;
        $oncoursepage = $context->contextlevel == CONTEXT_COURSE && str_starts_with($page->pagetype, 'course-view-');
        $onactivity = $context->contextlevel == CONTEXT_MODULE;
        if (!$oncoursepage && !$onactivity) {
            return false;
        }
        if ($context->get_course_context()->instanceid == SITEID) {
            return false;
        }
        if (!$page->get_ai_visibility_hint()) {
            return false;
        }
        if (!\core\plugininfo\aiplacement::is_plugin_enabled('coursetutor')) {
            return false;
        }
        return has_capability('aiplacement/coursetutor:ask', $context);
    }
}
