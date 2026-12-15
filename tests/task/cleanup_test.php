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
     * Log one email, with a body, sent a number of days ago.
     *
     * @param int $daysago
     */
    private function log_email(int $daysago): void {
        $this->getDataGenerator()->get_plugin_generator('local_emaillog')->create_email([
            'subject' => "{$daysago} days",
            'bodytext' => "Body {$daysago}",
            'timesent' => time() - $daysago * DAYSECS,
        ]);
    }

    /**
     * Run the task with these settings, and say which emails and bodies are left.
     *
     * @param int $emaildays
     * @param int $bodydays
     * @return array [email subjects, body texts]
     */
    private function clean(int $emaildays, int $bodydays): array {
        global $DB;

        set_config('retentiondays', $emaildays, 'local_emaillog');
        set_config('bodyretentiondays', $bodydays, 'local_emaillog');
        (new cleanup())->execute();
        return [
            $DB->get_fieldset_sql('SELECT subject FROM {local_emaillog} ORDER BY timesent'),
            $DB->get_fieldset_sql('SELECT bodytext FROM {local_emaillog_body} ORDER BY timesent'),
        ];
    }

    public function test_deletes_old_emails_and_bodies(): void {
        $this->resetAfterTest();
        $this->log_email(31);
        $this->log_email(8);
        $this->log_email(6);

        // Emails for 30 days, bodies for 7: the defaults.
        $this->assertEquals([['8 days', '6 days'], ['Body 6']], $this->clean(30, 7));
    }

    public function test_body_never_outlives_its_email(): void {
        $this->resetAfterTest();
        $this->log_email(9);
        $this->log_email(6);

        $this->assertEquals([['6 days'], ['Body 6']], $this->clean(7, 30));
        $this->assertEquals([7, 7], cleanup::get_retention_days());

        set_config('bodyretentiondays', 0, 'local_emaillog');
        $this->assertEquals([7, 7], cleanup::get_retention_days());
    }

    public function test_bodies_same_as_emails(): void {
        $this->resetAfterTest();
        $this->log_email(11);
        $this->log_email(9);

        $this->assertEquals([['9 days'], ['Body 9']], $this->clean(10, -1));
    }

    public function test_keeps_everything_when_never(): void {
        $this->resetAfterTest();
        $this->log_email(5000);

        $this->assertEquals([['5000 days'], ['Body 5000']], $this->clean(0, 0));
    }

    public function test_bodies_expire_when_emails_kept_forever(): void {
        $this->resetAfterTest();
        $this->log_email(5000);
        $this->log_email(1);

        $this->assertEquals([['5000 days', '1 days'], ['Body 1']], $this->clean(0, 7));
    }
}
