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

namespace local_emaillog\privacy;

use context;
use context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: the log holds emails to and from users, in the system context.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the data stored.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $fields = ['userid', 'fromuserid', 'toaddress', 'fromaddress', 'fromname', 'subject', 'bodyhtml', 'bodytext',
            'timesent'];
        $collection->add_database_table(
            'local_emaillog',
            array_combine($fields, array_map(fn($field) => "privacy:metadata:local_emaillog:{$field}", $fields)),
            'privacy:metadata:local_emaillog'
        );
        return $collection;
    }

    /**
     * The system context, if the user sent or received any logged email.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        if ($DB->record_exists_select('local_emaillog', 'userid = ? OR fromuserid = ?', [$userid, $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Users who sent or received logged email.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_emaillog} WHERE userid > 0', []);
        $userlist->add_from_sql('fromuserid', 'SELECT fromuserid FROM {local_emaillog} WHERE fromuserid > 0', []);
    }

    /**
     * Export the emails the user sent or received.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $context = context_system::instance();
        if (!in_array($context->id, $contextlist->get_contextids())) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        $emails = $DB->get_records_select('local_emaillog', 'userid = ? OR fromuserid = ?', [$userid, $userid], 'timesent');
        if (!$emails) {
            return;
        }

        $data = array_map(fn($email) => [
            'to' => $email->toaddress,
            'from' => $email->fromaddress,
            'subject' => $email->subject,
            'bodyhtml' => $email->bodyhtml,
            'bodytext' => $email->bodytext,
            'timesent' => transform::datetime($email->timesent),
        ], array_values($emails));

        writer::with_context($context)->export_data([get_string('pluginname', 'local_emaillog')], (object) ['emails' => $data]);
    }

    /**
     * Delete the whole log.
     *
     * @param context $context
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;

        if ($context instanceof context_system) {
            $DB->delete_records('local_emaillog');
        }
    }

    /**
     * Delete the emails a user sent or received.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        if (in_array(context_system::instance()->id, $contextlist->get_contextids())) {
            $userid = $contextlist->get_user()->id;
            $DB->delete_records_select('local_emaillog', 'userid = ? OR fromuserid = ?', [$userid, $userid]);
        }
    }

    /**
     * Delete the emails some users sent or received.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        if (!$userlist->get_context() instanceof context_system || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids());
        [$insql2, $params2] = $DB->get_in_or_equal($userlist->get_userids());
        $DB->delete_records_select('local_emaillog', "userid {$insql} OR fromuserid {$insql2}", array_merge($params, $params2));
    }
}
