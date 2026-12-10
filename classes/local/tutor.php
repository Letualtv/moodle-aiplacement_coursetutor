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

use core_ai\aiactions\generate_text;
use core_ai\manager;

/**
 * Answers questions about a course from the content the user can see.
 *
 * Flow: check the daily limit, collect visible content, pick the relevant passages and, when the
 * generate_text action is available for this placement and context, ask the AI provider through
 * {@see manager::process_action()}. Without a usable AI answer the passages themselves are
 * returned, so the tutor still helps when no provider is configured or the provider fails.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tutor {
    /** @var int Default character budget for passages when the setting is empty. */
    public const DEFAULT_MAX_CONTEXT_CHARS = 6000;

    /**
     * Create a tutor.
     *
     * @param manager $aimanager Core AI manager.
     * @param content_extractor $extractor Course content extractor.
     * @param retriever $retriever Passage retriever.
     * @param prompt_builder $promptbuilder Prompt builder.
     * @param question_limiter $limiter Daily limit.
     * @param exam_guard $examguard Blocks the tutor during quiz attempts.
     * @param \core\clock $clock Clock for the log.
     */
    public function __construct(
        /** @var manager Core AI manager. */
        private readonly manager $aimanager,
        /** @var content_extractor Extractor. */
        private readonly content_extractor $extractor,
        /** @var retriever Retriever. */
        private readonly retriever $retriever,
        /** @var prompt_builder Prompt builder. */
        private readonly prompt_builder $promptbuilder,
        /** @var question_limiter Limiter. */
        private readonly question_limiter $limiter,
        /** @var exam_guard Exam guard. */
        private readonly exam_guard $examguard,
        /** @var \core\clock Clock. */
        private readonly \core\clock $clock,
    ) {
    }

    /**
     * Answer a question.
     *
     * The caller is responsible for context validation and capability checks.
     *
     * @param \context $context Course or module context the question is asked from.
     * @param int $userid User asking.
     * @param string $question Question text.
     * @return answer
     * @throws \moodle_exception When the daily limit has been reached.
     */
    public function ask(\context $context, int $userid, string $question): answer {
        $course = get_course($context->get_course_context()->instanceid);
        if ($this->examguard->has_open_attempt($course->id, $userid)) {
            throw new \moodle_exception('examinprogress', 'aiplacement_coursetutor');
        }

        // Record the question before doing any work, so concurrent requests count against the
        // limit, and a question that fails half way still counts.
        if ($this->limiter->remaining($userid) === 0) {
            throw new \moodle_exception('limitreached', 'aiplacement_coursetutor');
        }
        $logid = $this->log_start($course->id, $userid, $question);
        if ($this->limiter->is_exceeded($userid)) {
            $this->log_delete($logid);
            throw new \moodle_exception('limitreached', 'aiplacement_coursetutor');
        }
        $remaining = $this->limiter->remaining($userid);

        $maxchars = (int) get_config('aiplacement_coursetutor', 'maxcontextchars') ?: self::DEFAULT_MAX_CONTEXT_CHARS;
        $passages = $this->retriever->search($question, $this->extractor->extract($course, $userid), $maxchars);

        if (!$passages) {
            $mode = answer::MODE_NOSOURCES;
            $text = '';
        } else {
            $text = $this->generate($context, $userid, $question, $passages, $course);
            $mode = $text === null ? answer::MODE_SEARCH : answer::MODE_AI;
            $text = $text ?? '';
        }

        $this->log_finish($logid, $mode, count($passages));
        return new answer($mode, $text, $passages, $remaining);
    }

    /**
     * Whether the AI action can be used for this placement in the given context.
     *
     * @param \context $context Context of the question.
     * @return bool
     */
    public function is_ai_available(\context $context): bool {
        return $this->aimanager->is_action_available(generate_text::class)
            && $this->aimanager->is_action_enabled('aiplacement_coursetutor', generate_text::class)
            && $this->aimanager->is_action_enabled_in_context($context, generate_text::class);
    }

    /**
     * Whether the user has accepted the site AI usage policy.
     *
     * The policy is shown by the drawer before the first AI answer. A user who declines it still
     * gets the relevant passages.
     *
     * @param int $userid User id.
     * @return bool
     */
    public function has_accepted_policy(int $userid): bool {
        return (bool) manager::get_user_policy_status($userid);
    }

    /**
     * Ask the AI provider for an answer.
     *
     * @param \context $context Context of the question.
     * @param int $userid User asking.
     * @param string $question Question text.
     * @param fragment[] $passages Relevant passages.
     * @param \stdClass $course Course record.
     * @return string|null The answer, or null when there is no usable AI answer.
     */
    protected function generate(\context $context, int $userid, string $question, array $passages, \stdClass $course): ?string {
        if (!$this->is_ai_available($context) || !$this->has_accepted_policy($userid)) {
            return null;
        }

        $coursename = format_string($course->fullname, true, ['context' => $context->get_course_context()]);
        $action = new generate_text(
            contextid: $context->id,
            userid: $userid,
            prompttext: $this->promptbuilder->build($question, $passages, $coursename),
        );
        $response = $this->aimanager->process_action($action);
        if (!$response->get_success()) {
            return null;
        }

        $text = trim((string) ($response->get_response_data()['generatedcontent'] ?? ''));
        if ($text === '' || str_contains($text, prompt_builder::NOT_FOUND)) {
            return null;
        }
        return $text;
    }

    /**
     * Record a question as pending.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @param string $question Question text.
     * @return int Log record id.
     */
    protected function log_start(int $courseid, int $userid, string $question): int {
        global $DB;

        return $DB->insert_record('aiplacement_coursetutor_log', [
            'courseid' => $courseid,
            'userid' => $userid,
            'question' => $question,
            'mode' => answer::MODE_PENDING,
            'sourcecount' => 0,
            'timecreated' => $this->clock->time(),
        ]);
    }

    /**
     * Record how a question was answered.
     *
     * @param int $logid Log record id.
     * @param string $mode Answer mode.
     * @param int $sourcecount Number of passages used.
     */
    protected function log_finish(int $logid, string $mode, int $sourcecount): void {
        global $DB;

        $DB->update_record('aiplacement_coursetutor_log', (object) [
            'id' => $logid,
            'mode' => $mode,
            'sourcecount' => $sourcecount,
        ]);
    }

    /**
     * Remove a question that was rejected by the limit.
     *
     * @param int $logid Log record id.
     */
    protected function log_delete(int $logid): void {
        global $DB;

        $DB->delete_records('aiplacement_coursetutor_log', ['id' => $logid]);
    }
}
