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

namespace local_emaillog\task;

/**
 * Deletes logged emails, and their bodies, once they are older than their retention periods.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('cleanuptask', 'local_emaillog');
    }

    /**
     * Delete old bodies, then old emails.
     */
    public function execute(): void {
        global $DB;

        [$emaildays, $bodydays] = self::get_retention_days();
        if ($bodydays > 0) {
            $DB->delete_records_select('local_emaillog_body', 'timesent < ?', [time() - $bodydays * DAYSECS]);
        }
        if ($emaildays > 0) {
            $DB->delete_records_select('local_emaillog', 'timesent < ?', [time() - $emaildays * DAYSECS]);
        }
    }

    /**
     * How long to keep emails and their bodies, in days, with 0 for forever.
     *
     * A body is never kept longer than its email.
     *
     * @return int[] [emails, bodies]
     */
    public static function get_retention_days(): array {
        $emaildays = (int) get_config('local_emaillog', 'retentiondays');
        $bodydays = (int) get_config('local_emaillog', 'bodyretentiondays');
        if ($bodydays < 0 || ($emaildays > 0 && ($bodydays === 0 || $bodydays > $emaildays))) {
            $bodydays = $emaildays;
        }
        return [$emaildays, $bodydays];
    }
}
