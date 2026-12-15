<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_emaillog\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\boolean_select;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;

/**
 * A logged email.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class email extends base {
    /**
     * Tables this entity uses.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return ['local_emaillog'];
    }

    /**
     * Entity title.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('email', 'local_emaillog');
    }

    /**
     * Add the columns and filters.
     *
     * @return base
     */
    public function initialise(): base {
        foreach ($this->get_all_columns() as $column) {
            $this->add_column($column);
        }
        foreach ($this->get_all_filters() as $filter) {
            $this->add_filter($filter)->add_condition($filter);
        }
        return $this;
    }

    /**
     * The text fields, all shown escaped: field => sortable.
     *
     * @return bool[]
     */
    private function get_text_fields(): array {
        return [
            'subject' => true,
            'toaddress' => true,
            'fromaddress' => true,
            'fromname' => true,
            'origin' => true,
            'messageid' => true,
            'errorinfo' => false,
            'attachments' => false,
        ];
    }

    /**
     * Columns.
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $alias = $this->get_table_alias('local_emaillog');

        $columns[] = (new column('timesent', new lang_string('timesent', 'local_emaillog'), $this->get_entity_name()))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("{$alias}.timesent")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate'], get_string('strftimedatetimeshortaccurate', 'core_langconfig'));

        $columns[] = (new column('success', new lang_string('status', 'local_emaillog'), $this->get_entity_name()))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_BOOLEAN)
            ->add_field("{$alias}.success")
            ->set_is_sortable(true)
            ->add_callback(static function (?bool $success): string {
                if ($success === null) {
                    return '';
                }
                return get_string($success ? 'sent' : 'failed', 'local_emaillog');
            });

        foreach ($this->get_text_fields() as $field => $sortable) {
            $columns[] = (new column($field, new lang_string($field, 'local_emaillog'), $this->get_entity_name()))
                ->add_joins($this->get_joins())
                ->set_type($sortable ? column::TYPE_TEXT : column::TYPE_LONGTEXT)
                ->add_field("{$alias}.{$field}")
                ->set_is_sortable($sortable)
                ->add_callback(static fn(?string $value): string => s($value ?? ''));
        }

        return $columns;
    }

    /**
     * Filters.
     *
     * @return filter[]
     */
    protected function get_all_filters(): array {
        $alias = $this->get_table_alias('local_emaillog');

        $filters[] = (new filter(
            date::class,
            'timesent',
            new lang_string('timesent', 'local_emaillog'),
            $this->get_entity_name(),
            "{$alias}.timesent"
        ))
            ->add_joins($this->get_joins())
            ->set_limited_operators([
                date::DATE_ANY,
                date::DATE_RANGE,
                date::DATE_LAST,
                date::DATE_CURRENT,
            ]);

        $filters[] = (new filter(
            boolean_select::class,
            'success',
            new lang_string('sent', 'local_emaillog'),
            $this->get_entity_name(),
            "{$alias}.success"
        ))
            ->add_joins($this->get_joins());

        foreach (array_keys($this->get_text_fields()) as $field) {
            $filters[] = (new filter(
                text::class,
                $field,
                new lang_string($field, 'local_emaillog'),
                $this->get_entity_name(),
                "{$alias}.{$field}"
            ))
                ->add_joins($this->get_joins());
        }

        return $filters;
    }
}
