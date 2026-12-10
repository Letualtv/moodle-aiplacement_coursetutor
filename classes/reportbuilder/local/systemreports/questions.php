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

namespace aiplacement_coursetutor\reportbuilder\local\systemreports;

use aiplacement_coursetutor\reportbuilder\local\entities\question;
use core_reportbuilder\local\entities\user;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\system_report;
use lang_string;

/**
 * Questions asked to the course tutor in one course, for teachers.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class questions extends system_report {
    #[\Override]
    protected function initialise(): void {
        $question = new question();
        $alias = $question->get_table_alias('aiplacement_coursetutor_log');
        $this->set_main_table('aiplacement_coursetutor_log', $alias);
        $this->add_entity($question);

        $paramcourseid = database::generate_param_name();
        $this->add_base_condition_sql("{$alias}.courseid = :{$paramcourseid}", [
            $paramcourseid => $this->get_context()->instanceid,
        ]);

        $this->add_group_restriction($alias);

        $user = new user();
        $useralias = $user->get_table_alias('user');
        $this->add_entity($user->add_join("JOIN {user} {$useralias} ON {$useralias}.id = {$alias}.userid"));

        $this->add_columns_from_entities([
            'question:timecreated',
            'user:fullnamewithlink',
            'question:question',
            'question:mode',
            'question:sourcecount',
        ]);
        $this->add_filters_from_entities([
            'user:fullname',
            'question:question',
            'question:mode',
            'question:timecreated',
        ]);

        $this->set_initial_sort_column('question:timecreated', SORT_DESC);
        $this->set_default_no_results_notice(new lang_string('noquestions', 'aiplacement_coursetutor'));
        $this->set_downloadable(true, get_string('questionsreport', 'aiplacement_coursetutor'));
    }

    /**
     * In separate groups mode, limit teachers without "access all groups" to their groups' members.
     *
     * @param string $alias Alias of the log table.
     */
    protected function add_group_restriction(string $alias): void {
        global $USER;

        $context = $this->get_context();
        $course = get_course($context->instanceid);
        if (
            groups_get_course_groupmode($course) != SEPARATEGROUPS
                || has_capability('moodle/site:accessallgroups', $context)
        ) {
            return;
        }

        $groupids = array_keys(groups_get_all_groups($course->id, $USER->id));
        if (!$groupids) {
            $this->add_base_condition_sql('1 = 0');
            return;
        }
        [$insql, $params] = \core\di::get(\moodle_database::class)->get_in_or_equal(
            $groupids,
            SQL_PARAMS_NAMED,
            database::generate_param_name() . '_',
        );
        $gm = database::generate_alias();
        $this->add_base_condition_sql(
            "{$alias}.userid IN (SELECT {$gm}.userid FROM {groups_members} {$gm} WHERE {$gm}.groupid {$insql})",
            $params,
        );
    }

    #[\Override]
    protected function can_view(): bool {
        return $this->get_context() instanceof \context_course
            && has_capability('aiplacement/coursetutor:viewreport', $this->get_context());
    }

    #[\Override]
    public static function get_name(): string {
        return get_string('questionsreport', 'aiplacement_coursetutor');
    }
}
