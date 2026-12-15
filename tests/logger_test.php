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

namespace local_emaillog;

/**
 * Tests for logging sent emails.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_emaillog\logger
 */
final class logger_test extends \advanced_testcase {
    /**
     * Allow email, and catch it.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        // The logger waits for transactions to finish, so don't run the test in one, as on PostgreSQL.
        $this->preventResetByRollback();
        $CFG->noemailever = false;
        $this->redirectEmails();
    }

    /**
     * Don't leave rows buffered for the next test.
     */
    protected function tearDown(): void {
        logger::flush();
        parent::tearDown();
    }

    /**
     * Send an email from one new user to another.
     *
     * @param array $torecord Fields for the recipient.
     * @return array [recipient, sender]
     */
    private function send(array $torecord = []): array {
        $to = $this->getDataGenerator()->create_user($torecord);
        $from = $this->getDataGenerator()->create_user();
        $this->assertTrue(email_to_user($to, $from, 'Hello & <welcome>', 'Plain body', '<p>HTML body</p>'));
        return [$to, $from];
    }

    public function test_email_is_logged(): void {
        global $DB;

        [$to, $from] = $this->send();
        logger::flush();

        $email = $DB->get_record('local_emaillog', []);
        $this->assertEquals($to->id, $email->userid);
        $this->assertEquals($from->id, $email->fromuserid);
        $this->assertEquals($to->email, $email->toaddress);
        $this->assertEquals('Hello & <welcome>', $email->subject);
        $this->assertStringContainsString('<p>HTML body</p>', $email->bodyhtml);
        $this->assertStringContainsString('Plain body', $email->bodytext);
        $this->assertEquals(1, $email->success);
        $this->assertStringStartsWith('local/emaillog/tests/logger_test.php:', $email->origin);
        $this->assertNotEmpty($email->messageid);
    }

    public function test_plain_text_email(): void {
        global $DB;

        $this->send(['mailformat' => 0]);
        logger::flush();

        $email = $DB->get_record('local_emaillog', []);
        $this->assertNull($email->bodyhtml);
        $this->assertStringContainsString('Plain body', $email->bodytext);
    }

    public function test_disabled(): void {
        global $DB;

        set_config('enabled', 0, 'local_emaillog');
        $this->send();
        logger::flush();

        $this->assertEquals(0, $DB->count_records('local_emaillog'));
    }

    public function test_body_not_stored(): void {
        global $DB;

        set_config('storebody', 0, 'local_emaillog');
        $this->send();
        logger::flush();

        $email = $DB->get_record('local_emaillog', []);
        $this->assertEquals('Hello & <welcome>', $email->subject);
        $this->assertNull($email->bodyhtml);
        $this->assertNull($email->bodytext);
    }

    public function test_written_when_mailer_closed(): void {
        global $DB;

        // Cron closes the mailer after every task.
        $this->send();
        get_mailer('close');

        $this->assertEquals(1, $DB->count_records('local_emaillog'));
    }

    public function test_waits_for_transaction(): void {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $this->send();
        get_mailer('close');
        logger::flush();
        $this->assertEquals(0, $DB->count_records('local_emaillog'));
        $transaction->allow_commit();

        logger::flush();
        $this->assertEquals(1, $DB->count_records('local_emaillog'));
    }

    public function test_written_in_batches(): void {
        global $DB, $CFG;
        require_once($CFG->libdir . '/phpmailer/moodle_phpmailer.php');

        $mailer = new \moodle_phpmailer();
        $mailer->addAddress('someone@example.com');
        $mailer->Subject = 'Batch';
        for ($i = 1; $i < logger::BATCH_ROWS; $i++) {
            logger::record($mailer, true);
        }
        $this->assertEquals(0, $DB->count_records('local_emaillog'));

        logger::record($mailer, true);
        $this->assertEquals(logger::BATCH_ROWS, $DB->count_records('local_emaillog'));
    }

    public function test_failure_is_logged(): void {
        global $DB, $CFG;
        require_once($CFG->libdir . '/phpmailer/moodle_phpmailer.php');

        // No recipient, so PHPMailer refuses to send.
        $mailer = new \moodle_phpmailer();
        $mailer->Subject = 'Nobody';
        $this->assertFalse($mailer->send());
        logger::flush();

        $email = $DB->get_record('local_emaillog', []);
        $this->assertEquals(0, $email->success);
        $this->assertNotEmpty($email->errorinfo);
    }
}
