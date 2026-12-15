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

namespace local_emaillog\reportbuilder\local\systemreports;

use context_system;
use core_reportbuilder\local\entities\user;
use core_reportbuilder\local\report\action;
use core_reportbuilder\system_report;
use lang_string;
use local_emaillog\reportbuilder\local\entities\email;
use moodle_url;
use pix_icon;

/**
 * The email log report.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class emails extends system_report {
    /**
     * Set up the tables, columns, filters and actions.
     */
    protected function initialise(): void {
        $email = new email();
        $alias = $email->get_table_alias('local_emaillog');
        $this->set_main_table('local_emaillog', $alias);
        $this->add_entity($email);
        $this->add_base_fields("{$alias}.id");

        $recipient = (new user())
            ->set_entity_name('recipient')
            ->set_entity_title(new lang_string('recipient', 'local_emaillog'));
        $recipientalias = $recipient->get_table_alias('user');
        $this->add_entity($recipient->add_join(
            "LEFT JOIN {user} {$recipientalias} ON {$recipientalias}.id = {$alias}.userid"
        ));

        $sender = (new user())
            ->set_entity_name('sender')
            ->set_entity_title(new lang_string('sender', 'local_emaillog'));
        $senderalias = $sender->get_table_alias('user');
        $this->add_entity($sender->add_join(
            "LEFT JOIN {user} {$senderalias} ON {$senderalias}.id = {$alias}.fromuserid"
        ));

        $this->add_columns_from_entities([
            'email:timesent',
            'recipient:fullnamewithlink',
            'email:toaddress',
            'email:subject',
            'email:fromname',
            'email:fromaddress',
            'email:success',
        ]);
        $this->get_column('recipient:fullnamewithlink')->set_title(new lang_string('recipient', 'local_emaillog'));
        $this->set_initial_sort_column('email:timesent', SORT_DESC);

        $this->add_filters_from_entities([
            'recipient:userselect',
            'email:toaddress',
            'email:timesent',
            'email:subject',
            'email:success',
            'sender:userselect',
            'email:fromaddress',
            'email:origin',
        ]);
        $this->get_filter('recipient:userselect')->set_header(new lang_string('recipient', 'local_emaillog'));
        $this->get_filter('sender:userselect')->set_header(new lang_string('sender', 'local_emaillog'));

        // The script opens this in a modal; without it, the link goes to the email's own page.
        $this->add_action(new action(
            new moodle_url('/local/emaillog/view.php', ['id' => ':id']),
            new pix_icon('e/search', ''),
            ['data-action' => 'local_emaillog-view'],
            false,
            new lang_string('viewemail', 'local_emaillog'),
        ));

        $this->set_downloadable(true, get_string('report', 'local_emaillog'));
    }

    /**
     * Who can see the report.
     *
     * @return bool
     */
    protected function can_view(): bool {
        return has_capability('local/emaillog:view', context_system::instance());
    }

    /**
     * Report name.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('report', 'local_emaillog');
    }
}
