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
     * @param array $record Fields of local_emaillog.
     * @return stdClass
     */
    public function create_email(array $record = []): stdClass {
        global $DB;

        $record = (object) array_merge([
            'subject' => 'Test email',
            'toaddress' => 'someone@example.com',
            'fromaddress' => 'noreply@example.com',
            'success' => 1,
            'timesent' => time(),
        ], $record);
        $record->id = $DB->insert_record('local_emaillog', $record);
        return $record;
    }
}
