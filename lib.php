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
 * Library functions.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Fragment for the report's popup: one logged email.
 *
 * @param array $args The context and the email's id.
 * @return string
 */
function local_emaillog_output_fragment_email(array $args): string {
    global $DB, $PAGE;

    $context = context_system::instance();
    if ($args['context']->id != $context->id) {
        throw new moodle_exception('invalidcontext');
    }
    require_capability('local/emaillog:view', $context);

    $email = $DB->get_record('local_emaillog', ['id' => clean_param($args['id'], PARAM_INT)], '*', MUST_EXIST);
    $output = $PAGE->get_renderer('core');
    return $output->render_from_template(
        'local_emaillog/email',
        (new \local_emaillog\output\email($email))->export_for_template($output)
    );
}
