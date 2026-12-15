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

    /**
     * The one logged email, and its body.
     *
     * @return array [email, body or false]
     */
    private function logged(): array {
        global $DB;

        logger::flush();
        $email = $DB->get_record('local_emaillog', []);
        $body = $email->emailkey ? $DB->get_record('local_emaillog_body', ['emailkey' => $email->emailkey]) : false;
        return [$email, $body];
    }

    public function test_email_is_logged(): void {
        global $DB;

        [$to, $from] = $this->send();
        [$email, $body] = $this->logged();

        $this->assertEquals($to->id, $email->userid);
        $this->assertEquals($from->id, $email->fromuserid);
        $this->assertEquals($to->email, $email->toaddress);
        $this->assertEquals('Hello & <welcome>', $email->subject);
        $this->assertEquals(1, $email->success);
        $this->assertStringStartsWith('local/emaillog/tests/logger_test.php:', $email->origin);
        $this->assertStringEndsWith('(local_emaillog\\logger_test::send)', $email->origin);
        $this->assertNotEmpty($email->messageid);
        $this->assertEquals(logger::BODY_STORED, $email->bodystatus);
        $this->assertStringContainsString('<p>HTML body</p>', $body->bodyhtml);
        $this->assertStringContainsString('Plain body', $body->bodytext);
        $this->assertEquals($email->timesent, $body->timesent);
    }

    public function test_plain_text_email(): void {
        global $DB;

        $this->send(['mailformat' => 0]);
        [, $body] = $this->logged();

        $this->assertNull($body->bodyhtml);
        $this->assertStringContainsString('Plain body', $body->bodytext);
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
        [$email, $body] = $this->logged();

        $this->assertEquals('Hello & <welcome>', $email->subject);
        $this->assertEquals(logger::BODY_NOT_STORED, $email->bodystatus);
        $this->assertFalse($body);
        $this->assertEquals(0, $DB->count_records('local_emaillog_body'));
    }

    public function test_body_truncated(): void {
        set_config('storebody', 1000, 'local_emaillog');
        $to = $this->getDataGenerator()->create_user();
        // A tag that is cut in half at the limit, and a text version longer than the limit.
        $html = str_repeat('x', 990) . '<a href="https://example.com/">link</a>' . str_repeat('y', 5000);
        email_to_user($to, \core_user::get_noreply_user(), 'Long', str_repeat('é', 3000), $html);
        [$email, $body] = $this->logged();

        $this->assertEquals(logger::BODY_TRUNCATED, $email->bodystatus);
        $this->assertEquals(str_repeat('x', 990), $body->bodyhtml);
        $this->assertEquals(1000, \core_text::strlen($body->bodytext));
    }

    public function test_body_in_full(): void {
        set_config('storebody', logger::BODY_LENGTH_FULL, 'local_emaillog');
        $to = $this->getDataGenerator()->create_user();
        email_to_user($to, \core_user::get_noreply_user(), 'Long', str_repeat('a', 50000), '<p>' . str_repeat('b', 50000) . '</p>');
        [$email, $body] = $this->logged();

        $this->assertEquals(logger::BODY_STORED, $email->bodystatus);
        $this->assertEquals(50000, substr_count($body->bodyhtml, 'b'));
    }

    public function test_sensitive_email_body_not_stored(): void {
        global $CFG;
        require_once($CFG->dirroot . '/user/lib.php');

        // A new password, emailed by core.
        $user = $this->getDataGenerator()->create_user();
        $this->assertTrue(setnew_password_and_mail($user));
        [$email, $body] = $this->logged();

        $this->assertEquals($user->id, $email->userid);
        $this->assertNotEmpty($email->subject);
        $this->assertEquals(logger::BODY_SENSITIVE, $email->bodystatus);
        $this->assertNull($email->emailkey);
        $this->assertFalse($body);
    }

    public function test_configured_sensitive_function(): void {
        set_config('sensitivefunctions', "some_other_function\n\\local_emaillog\\logger_test::send", 'local_emaillog');
        $this->send();
        [$email, $body] = $this->logged();

        $this->assertEquals(logger::BODY_SENSITIVE, $email->bodystatus);
        $this->assertFalse($body);
    }

    public function test_written_when_mailer_closed(): void {
        global $DB;

        // Cron closes the mailer after every task.
        $this->send();
        get_mailer('close');

        $this->assertEquals(1, $DB->count_records('local_emaillog'));
    }

    public function test_batched_when_mailer_replaced(): void {
        global $DB;

        // Moodle's get_mailer() hands out a new mailer for each email by default; replacing the old one mustn't write the log.
        $this->send();
        $this->send();
        $this->send();
        $this->assertEquals(0, $DB->count_records('local_emaillog'));

        logger::flush();
        $this->assertEquals(3, $DB->count_records('local_emaillog'));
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

    public function test_notification_is_logged(): void {
        global $DB;

        // Notifications reach email through the messaging API and its email processor.
        $to = $this->getDataGenerator()->create_user();
        $from = $this->getDataGenerator()->create_user();
        $message = new \core\message\message();
        $message->component = 'mod_forum';
        $message->name = 'posts';
        $message->userfrom = $from;
        $message->userto = $to;
        $message->subject = 'A notification';
        $message->fullmessage = 'Notification text';
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '<p>Notification HTML</p>';
        $message->smallmessage = 'Notification';
        $message->notification = 1;
        $this->assertNotEmpty(message_send($message));
        [$email, $body] = $this->logged();

        $this->assertEquals($to->id, $email->userid);
        $this->assertEquals('A notification', $email->subject);
        $this->assertStringContainsString('<p>Notification HTML</p>', $body->bodyhtml);
        $this->assertEquals(1, $email->success);
        // The origin is the code that sent the notification, not the messaging API.
        $this->assertStringContainsString('local/emaillog/tests/logger_test.php:', $email->origin);
        $this->assertStringEndsWith('(local_emaillog\\logger_test::test_notification_is_logged)', $email->origin);
    }

    public function test_logged_when_sent_by_cron(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        // A forum post, old enough for cron to send.
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $author = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $forum = $generator->create_module('forum', [
            'course' => $course->id,
            'forcesubscribe' => FORUM_FORCESUBSCRIBE,
        ]);
        $generator->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $course->id,
            'forum' => $forum->id,
            'userid' => $author->id,
            'name' => 'Cron post',
            'timemodified' => time() - $CFG->maxeditingtime - 1,
        ]);

        // Run the tasks the way admin/cli/cron.php does, which closes the mailer after each one.
        ob_start();
        $task = \core\task\manager::get_scheduled_task(\mod_forum\task\cron_task::class);
        $task->set_lock(\core\lock\lock_config::get_lock_factory('cron')->get_lock(get_class($task), 0));
        \core\cron::run_inner_scheduled_task($task);
        \core\cron::run_adhoc_tasks(time(), 0, false);
        $output = ob_get_clean();
        $this->assertStringContainsString('send_user_notifications', $output);

        // Written when cron closed the mailer, without waiting for the end of the process.
        $posts = $DB->get_records_select(
            'local_emaillog',
            $DB->sql_like('subject', ':subject'),
            ['subject' => '%Cron post'],
            'userid'
        );
        $this->assertEquals([$author->id, $student->id], array_values(array_column($posts, 'userid')));
        foreach ($posts as $email) {
            $this->assertEquals(1, $email->success);
            $this->assertStringStartsWith('mod/forum/classes/task/send_user_notifications.php:', $email->origin);
        }
        // Cron also sent the student their course welcome email.
        $this->assertTrue($DB->record_exists_select(
            'local_emaillog',
            'userid = :userid AND ' . $DB->sql_like('subject', ':subject'),
            ['userid' => $student->id, 'subject' => 'Welcome to%']
        ));
    }
}
