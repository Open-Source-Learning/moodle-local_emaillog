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
 * Tests for deleting old emails.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_emaillog\task\cleanup
 */
final class cleanup_test extends \advanced_testcase {
    /**
     * Log one email sent a number of days ago.
     *
     * @param int $daysago
     */
    private function log_email(int $daysago): void {
        global $DB;
        $DB->insert_record('local_emaillog', ['subject' => "{$daysago} days", 'timesent' => time() - $daysago * DAYSECS]);
    }

    public function test_deletes_old_emails(): void {
        global $DB;
        $this->resetAfterTest();

        $this->log_email(11);
        $this->log_email(9);
        set_config('retentiondays', 10, 'local_emaillog');

        (new cleanup())->execute();

        $this->assertEquals(['9 days'], $DB->get_fieldset_select('local_emaillog', 'subject', '1 = 1'));
    }

    public function test_keeps_everything_when_never(): void {
        global $DB;
        $this->resetAfterTest();

        $this->log_email(5000);
        set_config('retentiondays', 0, 'local_emaillog');

        (new cleanup())->execute();

        $this->assertEquals(1, $DB->count_records('local_emaillog'));
    }
}
