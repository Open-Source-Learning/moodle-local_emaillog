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
use core_text;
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
 * Emails are found by the user they were sent to or from, and by the user's email address in the To, From,
 * Cc and Bcc fields. Deletion is by user only: emails linked only by address are left for the retention
 * period to remove.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] Fields of local_emaillog that hold personal data. */
    public const EMAIL_FIELDS = ['userid', 'fromuserid', 'toaddress', 'ccaddress', 'bccaddress', 'fromaddress', 'fromname',
        'subject', 'attachments', 'messageid', 'origin', 'success', 'errorinfo', 'timesent'];

    /** @var int Emails in each part of an export. */
    public const EXPORT_PART_SIZE = 1000;

    /** @var string[] Fields of local_emaillog_body that hold personal data. */
    public const BODY_FIELDS = ['bodyhtml', 'bodytext', 'timesent'];

    /**
     * Describe the data stored.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        foreach (['local_emaillog' => self::EMAIL_FIELDS, 'local_emaillog_body' => self::BODY_FIELDS] as $table => $fields) {
            $collection->add_database_table(
                $table,
                array_combine($fields, array_map(fn($field) => "privacy:metadata:{$table}:{$field}", $fields)),
                "privacy:metadata:{$table}"
            );
        }
        return $collection;
    }

    /**
     * The system context, if any logged email was to or from the user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        [$where, $params] = self::user_emails_sql(\core_user::get_user($userid));
        if ($DB->record_exists_sql("SELECT 1 FROM {local_emaillog} e WHERE $where", $params)) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Users that logged emails were to or from.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        global $DB;

        if (!$userlist->get_context() instanceof context_system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_emaillog} WHERE userid > 0', []);
        $userlist->add_from_sql('fromuserid', 'SELECT fromuserid FROM {local_emaillog} WHERE fromuserid > 0', []);

        // By address. Matching in SQL would compare every user with every email, so read each address once instead.
        $addresses = [];
        foreach (['toaddress', 'fromaddress', 'ccaddress', 'bccaddress'] as $field) {
            $lists = $DB->get_recordset_sql("SELECT DISTINCT $field AS list FROM {local_emaillog} WHERE $field IS NOT NULL");
            foreach ($lists as $list) {
                foreach (explode(',', $list->list) as $address) {
                    $addresses[core_text::strtolower(trim($address))] = true;
                }
            }
            $lists->close();
        }
        if (!$addresses) {
            return;
        }
        $userids = [];
        $users = $DB->get_recordset_select('user', "email <> ''", null, '', 'id, email');
        foreach ($users as $user) {
            if (isset($addresses[core_text::strtolower($user->email)])) {
                $userids[] = $user->id;
            }
        }
        $users->close();
        $userlist->add_users($userids);
    }

    /**
     * Export the emails sent to or from the user, with their bodies while they are kept.
     *
     * Written in parts of {@see self::EXPORT_PART_SIZE} emails, so a user with very many doesn't run out of memory.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $context = context_system::instance();
        if (!in_array($context->id, $contextlist->get_contextids())) {
            return;
        }

        $user = $contextlist->get_user();
        [$where, $params] = self::user_emails_sql($user);
        $emails = $DB->get_recordset_sql("SELECT e.*, b.bodyhtml, b.bodytext
                                            FROM {local_emaillog} e
                                       LEFT JOIN {local_emaillog_body} b ON b.emailkey = e.emailkey
                                           WHERE $where
                                        ORDER BY e.timesent, e.id", $params);

        $parts = ['emailsreceived' => ['emails' => [], 'part' => 0], 'emailssent' => ['emails' => [], 'part' => 0]];
        $write = function (string $name) use (&$parts, $context) {
            $parts[$name]['part']++;
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_emaillog'), get_string($name, 'local_emaillog'), $parts[$name]['part']],
                (object) ['emails' => $parts[$name]['emails']]
            );
            $parts[$name]['emails'] = [];
        };

        foreach ($emails as $email) {
            $sent = $email->fromuserid == $user->id ||
                ($user->email !== '' && strcasecmp((string) $email->fromaddress, $user->email) === 0);
            $name = $sent ? 'emailssent' : 'emailsreceived';
            $parts[$name]['emails'][] = [
                'to' => $email->toaddress,
                'cc' => $email->ccaddress,
                'bcc' => $email->bccaddress,
                'from' => $email->fromaddress,
                'fromname' => $email->fromname,
                'subject' => $email->subject,
                'timesent' => transform::datetime($email->timesent),
                'status' => get_string($email->success ? 'sent' : 'failed', 'local_emaillog'),
                'error' => $email->errorinfo,
                'attachments' => $email->attachments,
                'sentby' => $email->origin,
                'messageid' => $email->messageid,
                'bodyhtml' => $email->bodyhtml,
                'bodytext' => $email->bodytext,
            ];
            if (count($parts[$name]['emails']) >= self::EXPORT_PART_SIZE) {
                $write($name);
            }
        }
        $emails->close();

        foreach ($parts as $name => $part) {
            if ($part['emails']) {
                $write($name);
            }
        }
    }

    /**
     * Delete the whole log.
     *
     * @param context $context
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;

        if ($context instanceof context_system) {
            $DB->delete_records('local_emaillog_body');
            $DB->delete_records('local_emaillog');
        }
    }

    /**
     * Delete the emails a user sent or received.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        if (in_array(context_system::instance()->id, $contextlist->get_contextids())) {
            self::delete_for_users([$contextlist->get_user()->id]);
        }
    }

    /**
     * Delete the emails some users sent or received.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context() instanceof context_system && $userlist->get_userids()) {
            self::delete_for_users($userlist->get_userids());
        }
    }

    /**
     * Delete the emails sent to or from these users, and their bodies.
     *
     * @param int[] $userids
     */
    private static function delete_for_users(array $userids): void {
        global $DB;

        [$toin, $toparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'to');
        [$fromin, $fromparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'from');
        $where = "userid $toin OR fromuserid $fromin";
        $params = $toparams + $fromparams;

        $DB->delete_records_select('local_emaillog_body', "emailkey IN (SELECT emailkey
                                                                          FROM {local_emaillog}
                                                                         WHERE emailkey IS NOT NULL AND ($where))", $params);
        $DB->delete_records_select('local_emaillog', $where, $params);
    }

    /**
     * SQL matching the emails sent to or from a user, by id or by address.
     *
     * @param \stdClass $user
     * @return array [where, params], for local_emaillog as e.
     */
    private static function user_emails_sql(\stdClass $user): array {
        $where = 'e.userid = :userid OR e.fromuserid = :fromuserid';
        $params = ['userid' => $user->id, 'fromuserid' => $user->id];

        if ($user->email !== '') {
            $where .= ' OR LOWER(e.fromaddress) = :fromaddress OR ' . implode(' OR ', array_map(
                fn($field) => self::in_list_sql(':' . $field, "e.$field"),
                ['toaddress', 'ccaddress', 'bccaddress']
            ));
            $address = core_text::strtolower($user->email);
            $params += ['fromaddress' => $address, 'toaddress' => $address, 'ccaddress' => $address, 'bccaddress' => $address];
        }
        return ["($where)", $params];
    }

    /**
     * SQL true when an address is one of a comma separated list.
     *
     * Compares whole addresses, so an address doesn't match a longer one that ends with it.
     *
     * @param string $address SQL for a lower case address.
     * @param string $list SQL for the list.
     * @return string
     */
    private static function in_list_sql(string $address, string $list): string {
        global $DB;

        $needle = $DB->sql_concat("', '", $address, "','");
        $haystack = $DB->sql_concat("', '", "LOWER($list)", "','");
        return $DB->sql_position($needle, $haystack) . ' > 0';
    }
}
