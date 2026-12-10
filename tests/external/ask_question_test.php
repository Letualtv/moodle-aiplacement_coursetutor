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

use aiplacement_coursetutor\local\prompt_builder;
use core_ai\aiactions\generate_text;
use core_ai\aiactions\responses\response_generate_text;
use core_external\external_api;

/**
 * Tests for the ask_question web service.
 *
 * The AI manager is replaced through dependency injection, so no provider is contacted.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\aiplacement_coursetutor\external\ask_question::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\aiplacement_coursetutor\local\tutor::class)]
final class ask_question_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Enrolled student. */
    private \stdClass $student;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enabled', 1, 'aiplacement_coursetutor');

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['fullname' => 'Auxiliar administrativo']);
        $generator->create_module('page', [
            'course' => $this->course->id,
            'name' => 'Recursos administrativos',
            'content' => '<p>El recurso de alzada se interpone en el plazo de un mes.</p>',
        ]);
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $this->setUser($this->student);
        \core_ai\manager::user_policy_accepted($this->student->id, \context_course::instance($this->course->id)->id);
    }

    /**
     * Replace the AI manager with a mock.
     *
     * @param bool $available Whether generate_text is available and enabled.
     * @param response_generate_text|null $response Response to return from process_action.
     * @return \PHPUnit\Framework\MockObject\MockObject
     */
    private function mock_ai(bool $available, ?response_generate_text $response = null): \PHPUnit\Framework\MockObject\MockObject {
        $manager = $this->createMock(\core_ai\manager::class);
        $manager->method('is_action_available')->willReturn($available);
        $manager->method('is_action_enabled')->willReturn($available);
        $manager->method('is_action_enabled_in_context')->willReturn($available);
        if ($response) {
            $manager->method('process_action')->willReturn($response);
        } else {
            $manager->expects($this->never())->method('process_action');
        }
        \core\di::set(\core_ai\manager::class, $manager);
        return $manager;
    }

    /**
     * Build a generate_text response.
     *
     * @param bool $success
     * @param string $content
     * @return response_generate_text
     */
    private function response(bool $success, string $content = ''): response_generate_text {
        $response = $success
            ? new response_generate_text(success: true)
            : new response_generate_text(success: false, errorcode: 500, error: 'Internal server error');
        if ($success) {
            $response->set_response_data(['generatedcontent' => $content, 'finishreason' => 'stop']);
        }
        return $response;
    }

    /**
     * Call the service and return its cleaned result.
     *
     * @param string $question
     * @return array
     */
    private function ask(string $question): array {
        $result = ask_question::execute(\context_course::instance($this->course->id)->id, $question);
        return external_api::clean_returnvalue(ask_question::execute_returns(), $result);
    }

    public function test_ai_answer_with_sources(): void {
        global $DB;
        $manager = $this->mock_ai(true, $this->response(true, 'Un mes [1].'));
        $manager->expects($this->once())->method('process_action')->with($this->callback(
            fn(generate_text $action) => str_contains($action->get_configuration('prompttext'), 'plazo de un mes'),
        ));

        $result = $this->ask('¿Cuál es el plazo del recurso de alzada?');

        $this->assertSame('ai', $result['mode']);
        $this->assertStringContainsString('Un mes [1].', $result['answer']);
        $this->assertCount(1, $result['sources']);
        $this->assertSame('Recursos administrativos', $result['sources'][0]['title']);
        $this->assertSame(19, $result['remaining']);
        $this->assertTrue($DB->record_exists('aiplacement_coursetutor_log', [
            'userid' => $this->student->id, 'courseid' => $this->course->id, 'mode' => 'ai', 'sourcecount' => 1,
        ]));
    }

    public function test_ask_from_an_activity(): void {
        $this->mock_ai(false);
        $cm = get_fast_modinfo($this->course)->get_instances_of('page');
        $context = \context_module::instance(reset($cm)->id);

        $result = external_api::clean_returnvalue(
            ask_question::execute_returns(),
            ask_question::execute($context->id, 'plazo recurso alzada'),
        );

        $this->assertSame('search', $result['mode']);
        $this->assertCount(1, $result['sources']);
    }

    public function test_blocked_during_quiz_attempt(): void {
        $this->mock_ai(false);
        $generator = $this->getDataGenerator();
        $quiz = $generator->create_module('quiz', ['course' => $this->course->id]);
        \aiplacement_coursetutor\local\exam_guard_test::create_attempt($quiz->id, $this->student->id, 'inprogress');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('examinprogress', 'aiplacement_coursetutor'));
        $this->ask('plazo');
    }

    public function test_without_provider_returns_passages(): void {
        global $DB;
        $this->mock_ai(false);

        $result = $this->ask('plazo recurso alzada');
        $this->assertTrue($DB->record_exists('aiplacement_coursetutor_log', [
            'userid' => $this->student->id, 'mode' => 'search', 'sourcecount' => 1,
        ]));

        $this->assertSame('search', $result['mode']);
        $this->assertSame('', $result['answer']);
        $this->assertCount(1, $result['sources']);
        $this->assertStringContainsString('plazo de un mes', $result['sources'][0]['excerpt']);
    }

    public function test_policy_not_accepted_skips_the_ai(): void {
        $this->mock_ai(true);
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($user);

        $result = $this->ask('plazo recurso alzada');

        $this->assertSame('search', $result['mode']);
        $this->assertCount(1, $result['sources']);
    }

    public function test_provider_error_falls_back_to_passages(): void {
        $this->mock_ai(true, $this->response(false));

        $this->assertSame('search', $this->ask('plazo recurso alzada')['mode']);
    }

    public function test_answer_not_in_course_falls_back_to_passages(): void {
        $this->mock_ai(true, $this->response(true, prompt_builder::NOT_FOUND));

        $this->assertSame('search', $this->ask('plazo recurso alzada')['mode']);
    }

    public function test_nothing_relevant_skips_the_ai(): void {
        $this->mock_ai(true);

        $result = $this->ask('fotosíntesis');

        global $DB;
        $this->assertSame('nosources', $result['mode']);
        $this->assertSame('nosources', $DB->get_field('aiplacement_coursetutor_log', 'mode', ['userid' => $this->student->id]));
        $this->assertSame([], $result['sources']);
    }

    public function test_daily_limit(): void {
        set_config('maxquestionsperday', 1, 'aiplacement_coursetutor');
        $this->mock_ai(false);

        $this->assertSame(0, $this->ask('plazo')['remaining']);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('limitreached', 'aiplacement_coursetutor'));
        $this->ask('plazo');
    }

    public function test_requires_capability(): void {
        $this->mock_ai(false);
        $roleid = $this->getDataGenerator()->create_role();
        $this->getDataGenerator()->role_assign($roleid, $this->student->id, \context_course::instance($this->course->id));
        assign_capability('aiplacement/coursetutor:ask', CAP_PROHIBIT, $roleid, \context_system::instance());

        $this->expectException(\required_capability_exception::class);
        $this->ask('plazo');
    }

    public function test_requires_enrolment(): void {
        $this->mock_ai(false);
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\require_login_exception::class);
        $this->ask('plazo');
    }

    public function test_requires_enabled_placement(): void {
        $this->mock_ai(false);
        set_config('enabled', 0, 'aiplacement_coursetutor');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('tutordisabled', 'aiplacement_coursetutor'));
        $this->ask('plazo');
    }

    public function test_rejects_empty_question(): void {
        $this->mock_ai(false);

        $this->expectException(\invalid_parameter_exception::class);
        $this->ask('   ');
    }
}
