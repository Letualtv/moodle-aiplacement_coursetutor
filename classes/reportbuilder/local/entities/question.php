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

namespace aiplacement_coursetutor\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\number;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;

/**
 * Report builder entity for questions asked to the course tutor.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class question extends base {
    #[\Override]
    protected function get_default_tables(): array {
        return ['aiplacement_coursetutor_log'];
    }

    #[\Override]
    protected function get_default_entity_title(): lang_string {
        return new lang_string('question', 'aiplacement_coursetutor');
    }

    /**
     * Answer modes with their display names.
     *
     * @return string[]
     */
    public static function get_mode_options(): array {
        return [
            'ai' => get_string('mode_ai', 'aiplacement_coursetutor'),
            'search' => get_string('mode_search', 'aiplacement_coursetutor'),
            'nosources' => get_string('mode_nosources', 'aiplacement_coursetutor'),
            'pending' => get_string('mode_pending', 'aiplacement_coursetutor'),
        ];
    }

    /**
     * Columns of the entity.
     *
     * @return column[]
     */
    #[\Override]
    protected function get_available_columns(): array {
        $alias = $this->get_table_alias('aiplacement_coursetutor_log');

        $columns[] = (new column('question', new lang_string('question', 'aiplacement_coursetutor'), $this->get_entity_name()))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_LONGTEXT)
            ->add_field("{$alias}.question")
            ->add_callback(static fn(?string $value): string => s((string) $value));

        $columns[] = (new column('mode', new lang_string('mode', 'aiplacement_coursetutor'), $this->get_entity_name()))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$alias}.mode")
            ->set_is_sortable(true)
            ->add_callback(static fn(?string $value): string => self::get_mode_options()[$value] ?? (string) $value);

        $columns[] = (new column(
            'sourcecount',
            new lang_string('sourcecount', 'aiplacement_coursetutor'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$alias}.sourcecount")
            ->set_is_sortable(true);

        $columns[] = (new column(
            'timecreated',
            new lang_string('timeasked', 'aiplacement_coursetutor'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("{$alias}.timecreated")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate']);

        return $columns;
    }

    /**
     * Filters of the entity.
     *
     * @return filter[]
     */
    #[\Override]
    protected function get_available_filters(): array {
        $alias = $this->get_table_alias('aiplacement_coursetutor_log');

        $filters[] = (new filter(
            text::class,
            'question',
            new lang_string('question', 'aiplacement_coursetutor'),
            $this->get_entity_name(),
            "{$alias}.question"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            select::class,
            'mode',
            new lang_string('mode', 'aiplacement_coursetutor'),
            $this->get_entity_name(),
            "{$alias}.mode"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback([self::class, 'get_mode_options']);

        $filters[] = (new filter(
            number::class,
            'sourcecount',
            new lang_string('sourcecount', 'aiplacement_coursetutor'),
            $this->get_entity_name(),
            "{$alias}.sourcecount"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            date::class,
            'timecreated',
            new lang_string('timeasked', 'aiplacement_coursetutor'),
            $this->get_entity_name(),
            "{$alias}.timecreated"
        ))
            ->add_joins($this->get_joins())
            ->set_limited_operators([date::DATE_ANY, date::DATE_RANGE, date::DATE_PREVIOUS, date::DATE_CURRENT]);

        return $filters;
    }
}
