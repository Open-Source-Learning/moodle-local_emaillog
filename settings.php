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

        $bodylengths = [0 => new lang_string('storebody_none', 'local_emaillog')];
        foreach ([1000, 5000, 20000] as $length) {
            $bodylengths[$length] = new lang_string('storebody_first', 'local_emaillog', number_format($length));
        }
        $bodylengths[\local_emaillog\logger::BODY_LENGTH_FULL] = new lang_string('storebody_full', 'local_emaillog');
        $settings->add(new admin_setting_configselect(
            'local_emaillog/storebody',
            new lang_string('storebody', 'local_emaillog'),
            new lang_string('storebody_desc', 'local_emaillog'),
            \local_emaillog\logger::BODY_LENGTH_DEFAULT,
            $bodylengths
        ));

        $settings->add(new \local_emaillog\admin\setting_sensitivefunctions(
            'local_emaillog/sensitivefunctions',
            new lang_string('sensitivefunctions', 'local_emaillog'),
            new lang_string(
                'sensitivefunctions_desc',
                'local_emaillog',
                implode("\n", array_map(fn($function) => "* `{$function}`", \local_emaillog\logger::SENSITIVE_FUNCTIONS))
            ),
            ''
        ));

        // The standard log store's choices, with a week, a fortnight and a month added.
        $days = [0 => new lang_string('neverdeletelogs')];
        foreach ([1000, 365, 180, 150, 120, 90, 60, 35, 30, 14, 10, 7, 5, 4, 3, 2, 1] as $day) {
            $days[$day] = new lang_string('numdays', '', $day);
        }
        $settings->add(new admin_setting_configselect(
            'local_emaillog/retentiondays',
            new lang_string('retentiondays', 'local_emaillog'),
            new lang_string('retentiondays_desc', 'local_emaillog'),
            30,
            $days
        ));
        $settings->add(new admin_setting_configselect(
            'local_emaillog/bodyretentiondays',
            new lang_string('bodyretentiondays', 'local_emaillog'),
            new lang_string('bodyretentiondays_desc', 'local_emaillog'),
            7,
            [-1 => new lang_string('bodyretentiondays_same', 'local_emaillog')] + $days
        ));
    }
}

$ADMIN->add('reports', new admin_externalpage(
    'local_emaillog_report',
    new lang_string('report', 'local_emaillog'),
    new moodle_url('/local/emaillog/index.php'),
    'local/emaillog:view'
));
