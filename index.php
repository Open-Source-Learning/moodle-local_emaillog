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
 * The email log report.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core_reportbuilder\system_report_factory;
use local_emaillog\reportbuilder\local\systemreports\emails;

admin_externalpage_setup('local_emaillog_report');

$context = context_system::instance();
$report = system_report_factory::create(emails::class, $context);
$PAGE->requires->js_call_amd('local_emaillog/report', 'init', [$context->id]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report', 'local_emaillog'));
if (!get_config('local_emaillog', 'enabled')) {
    echo $OUTPUT->notification(get_string('loggingdisabled', 'local_emaillog'), 'warning');
}
echo $report->output();
echo $OUTPUT->footer();
