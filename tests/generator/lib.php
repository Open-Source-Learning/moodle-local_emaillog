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
 * Test data generator.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_emaillog_generator extends component_generator_base {
    /**
     * Log an email.
     *
     * @param array $record Fields of local_emaillog, and bodyhtml and bodytext to store a body.
     * @return stdClass
     */
    public function create_email(array $record = []): stdClass {
        global $DB;

        $body = array_intersect_key($record, ['bodyhtml' => 1, 'bodytext' => 1]);
        $body = array_filter($body, fn($value) => (string) $value !== '');
        $record = array_diff_key($record, ['bodyhtml' => 1, 'bodytext' => 1]);
        $record = (object) array_merge([
            'subject' => 'Test email',
            'toaddress' => 'someone@example.com',
            'fromaddress' => 'noreply@example.com',
            'success' => 1,
            'timesent' => time(),
        ], $record);

        if ($body) {
            $record->emailkey = bin2hex(random_bytes(16));
            $record->bodystatus = $record->bodystatus ?? \local_emaillog\logger::BODY_STORED;
            $DB->insert_record('local_emaillog_body', ['emailkey' => $record->emailkey, 'timesent' => $record->timesent] + $body);
        }
        $record->id = $DB->insert_record('local_emaillog', $record);
        return $record;
    }
}
