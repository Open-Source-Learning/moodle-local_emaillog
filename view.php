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
 * One logged email, for when the report's popup isn't available.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$id = required_param('id', PARAM_INT);

admin_externalpage_setup('local_emaillog_report', '', null, new moodle_url('/local/emaillog/view.php', ['id' => $id]));

$email = $DB->get_record('local_emaillog', ['id' => $id], '*', MUST_EXIST);
$PAGE->navbar->add(get_string('viewemail', 'local_emaillog'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('viewemail', 'local_emaillog'));
echo $OUTPUT->render_from_template(
    'local_emaillog/email',
    (new \local_emaillog\output\email($email))->export_for_template($OUTPUT)
);
echo $OUTPUT->footer();
