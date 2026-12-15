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

namespace local_emaillog\output;

use core_user;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * One logged email, shown in the report's popup and on its own page.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class email implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param stdClass $email A local_emaillog record.
     */
    public function __construct(
        /** @var stdClass A local_emaillog record. */
        protected stdClass $email,
    ) {
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $email = $this->email;

        $fields = [
            ['label' => get_string('subject', 'local_emaillog'), 'value' => $email->subject],
            ['label' => get_string('timesent', 'local_emaillog'), 'value' => userdate($email->timesent)],
            ['label' => get_string('from', 'local_emaillog'), 'value' => $this->address($email->fromname, $email->fromaddress)],
            ['label' => get_string('sender', 'local_emaillog'), 'value' => $this->user($email->fromuserid)],
            ['label' => get_string('to', 'local_emaillog'), 'value' => $email->toaddress],
            ['label' => get_string('recipient', 'local_emaillog'), 'value' => $this->user($email->userid)],
            ['label' => get_string('cc', 'local_emaillog'), 'value' => $email->ccaddress],
            ['label' => get_string('bcc', 'local_emaillog'), 'value' => $email->bccaddress],
            ['label' => get_string('status', 'local_emaillog'),
                'value' => get_string($email->success ? 'sent' : 'failed', 'local_emaillog')],
            ['label' => get_string('errorinfo', 'local_emaillog'), 'value' => $email->errorinfo],
            ['label' => get_string('attachments', 'local_emaillog'), 'value' => $email->attachments],
            ['label' => get_string('origin', 'local_emaillog'), 'value' => $email->origin],
            ['label' => get_string('messageid', 'local_emaillog'), 'value' => $email->messageid],
        ];

        return [
            // Leave out what's empty; the template escapes the values.
            'fields' => array_values(array_filter($fields, fn($field) => (string) $field['value'] !== '')),
            'hashtml' => !empty($email->bodyhtml),
            // Shown in a sandboxed iframe: no scripts, no access to Moodle; links open in a new tab.
            'bodyhtml' => '<base target="_blank">' . $email->bodyhtml,
            'hastext' => !empty($email->bodytext),
            'bodytext' => $email->bodytext,
            'hasbody' => !empty($email->bodyhtml) || !empty($email->bodytext),
        ];
    }

    /**
     * Format a name and address.
     *
     * @param string|null $name
     * @param string|null $address
     * @return string
     */
    private function address(?string $name, ?string $address): string {
        return $name ? "{$name} <{$address}>" : (string) $address;
    }

    /**
     * A user's name, if they are a real user.
     *
     * @param int $userid
     * @return string
     */
    private function user(int $userid): string {
        $user = $userid ? core_user::get_user($userid) : false;
        return $user ? fullname($user) : '';
    }
}
