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
 * Settings and the report's admin page.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_emaillog', new lang_string('pluginname', 'local_emaillog'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcheckbox(
            'local_emaillog/enabled',
            new lang_string('enabled', 'local_emaillog'),
            new lang_string('enabled_desc', 'local_emaillog'),
            1
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_emaillog/storebody',
            new lang_string('storebody', 'local_emaillog'),
            new lang_string('storebody_desc', 'local_emaillog'),
            1
        ));

        // The standard log store's choices, with a week and a fortnight added.
        $options = [0 => new lang_string('neverdeletelogs')];
        foreach ([1000, 365, 180, 150, 120, 90, 60, 35, 14, 10, 7, 5, 4, 3, 2, 1] as $days) {
            $options[$days] = new lang_string('numdays', '', $days);
        }
        $settings->add(new admin_setting_configselect(
            'local_emaillog/retentiondays',
            new lang_string('retentiondays', 'local_emaillog'),
            new lang_string('retentiondays_desc', 'local_emaillog'),
            7,
            $options
        ));
    }
}

$ADMIN->add('reports', new admin_externalpage(
    'local_emaillog_report',
    new lang_string('report', 'local_emaillog'),
    new moodle_url('/local/emaillog/index.php'),
    'local/emaillog:view'
));
