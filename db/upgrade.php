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

/**
 * Upgrade steps.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_emaillog\logger;

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_emaillog_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026121600) {
        // Bodies move to their own table. Those stored until now are deleted rather than moved: they can
        // include password reset links and new passwords, which are no longer stored.
        $table = new xmldb_table('local_emaillog');

        $field = new xmldb_field('bodystatus', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'subject');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('emailkey', XMLDB_TYPE_CHAR, '32', null, null, null, null, 'bodystatus');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $bodyhtml = new xmldb_field('bodyhtml');
        $bodytext = new xmldb_field('bodytext');
        if ($dbman->field_exists($table, $bodyhtml)) {
            $DB->set_field_select(
                'local_emaillog',
                'bodystatus',
                logger::BODY_REMOVED_ON_UPGRADE,
                'bodyhtml IS NOT NULL OR bodytext IS NOT NULL'
            );
            $dbman->drop_field($table, $bodyhtml);
        }
        if ($dbman->field_exists($table, $bodytext)) {
            $dbman->drop_field($table, $bodytext);
        }

        $table = new xmldb_table('local_emaillog_body');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('emailkey', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL);
        $table->add_field('bodyhtml', XMLDB_TYPE_TEXT);
        $table->add_field('bodytext', XMLDB_TYPE_TEXT);
        $table->add_field('timesent', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('emailkey', XMLDB_INDEX_UNIQUE, ['emailkey']);
        $table->add_index('timesent', XMLDB_INDEX_NOTUNIQUE, ['timesent']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // The setting to store email bodies was on or off; it is now how much to store.
        $storebody = get_config('local_emaillog', 'storebody');
        if ($storebody !== false) {
            set_config('storebody', $storebody ? logger::BODY_LENGTH_DEFAULT : 0, 'local_emaillog');
        }

        upgrade_plugin_savepoint(true, 2026121600, 'local', 'emaillog');
    }

    return true;
}
