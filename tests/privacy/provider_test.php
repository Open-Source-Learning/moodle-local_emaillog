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

namespace local_emaillog\privacy;

use context_system;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Tests for the privacy provider.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_emaillog\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass Sends "To recipient", and "From address" by address only. */
    private \stdClass $sender;

    /** @var \stdClass Receives "To recipient", and "Address only" by address only. */
    private \stdClass $recipient;

    /** @var \stdClass Receives "To other". */
    private \stdClass $other;

    /** @var \stdClass Copied on "Address only"; the underscore in her address mustn't act as a wildcard. */
    private \stdClass $copied;

    /**
     * Log emails linking users in different ways.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $this->sender = $generator->create_user(['email' => 'sender@example.com']);
        $this->recipient = $generator->create_user(['email' => 'Rita@Example.com']);
        $this->other = $generator->create_user(['email' => 'other@example.com']);
        $this->copied = $generator->create_user(['email' => 'cara_x@example.com']);

        $emails = $generator->get_plugin_generator('local_emaillog');
        $emails->create_email(['subject' => 'To recipient', 'userid' => $this->recipient->id, 'fromuserid' => $this->sender->id,
            'toaddress' => 'rita@example.com', 'bodyhtml' => '<p>Hello Rita</p>', 'errorinfo' => 'Slow server']);
        $emails->create_email(['subject' => 'To other', 'userid' => $this->other->id, 'toaddress' => 'other@example.com']);
        $emails->create_email(['subject' => 'Address only', 'toaddress' => 'RITA@example.com',
            'ccaddress' => 'someone@example.com, cara_x@example.com', 'bccaddress' => 'audit@example.com']);
        $emails->create_email(['subject' => 'From address', 'userid' => $this->other->id, 'fromaddress' => 'Sender@example.com']);
        $emails->create_email(['subject' => 'Lookalikes', 'toaddress' => 'xrita@example.com',
            'ccaddress' => 'caraZx@example.com, rita@example.com.au', 'bccaddress' => 'sender@example.co']);
    }

    /**
     * The subjects of the emails exported for a user.
     *
     * @param \stdClass $user
     * @return array [received subjects, sent subjects]
     */
    private function export_subjects(\stdClass $user): array {
        writer::reset();
        $context = context_system::instance();
        $this->export_context_data_for_user($user->id, $context, 'local_emaillog');
        $writer = writer::with_context($context);
        $subjects = [];
        foreach (['emailsreceived', 'emailssent'] as $name) {
            $data = $writer->get_data([get_string('pluginname', 'local_emaillog'), get_string($name, 'local_emaillog'), 1]);
            $subjects[] = array_column($data->emails ?? [], 'subject');
        }
        return $subjects;
    }

    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_emaillog'));

        $tables = [];
        foreach ($collection->get_collection() as $table) {
            $tables[$table->get_name()] = array_keys($table->get_privacy_fields());
        }
        $this->assertEqualsCanonicalizing(provider::EMAIL_FIELDS, $tables['local_emaillog']);
        $this->assertEqualsCanonicalizing(['bodyhtml', 'bodytext', 'timesent'], $tables['local_emaillog_body']);
        foreach (['ccaddress', 'bccaddress', 'fromname', 'attachments', 'errorinfo'] as $field) {
            $this->assertContains($field, $tables['local_emaillog']);
        }
    }

    public function test_get_contexts_for_userid(): void {
        $context = context_system::instance();
        foreach ([$this->sender, $this->recipient, $this->other, $this->copied] as $user) {
            $this->assertEquals([$context->id], provider::get_contexts_for_userid($user->id)->get_contextids());
        }
        $nobody = $this->getDataGenerator()->create_user(['email' => 'rita@example.co']);
        $this->assertEmpty(provider::get_contexts_for_userid($nobody->id)->get_contextids());
    }

    public function test_get_users_in_context(): void {
        $this->getDataGenerator()->create_user(['email' => 'ita@example.com']);
        $userlist = new userlist(context_system::instance(), 'local_emaillog');
        provider::get_users_in_context($userlist);

        $expected = [$this->sender->id, $this->recipient->id, $this->other->id, $this->copied->id];
        $this->assertEqualsCanonicalizing($expected, $userlist->get_userids());
    }

    public function test_export_by_id_and_address(): void {
        $this->assertEquals([['To recipient', 'Address only'], []], $this->export_subjects($this->recipient));
        $this->assertEquals([[], ['To recipient', 'From address']], $this->export_subjects($this->sender));
        $this->assertEquals([['Address only'], []], $this->export_subjects($this->copied));
    }

    public function test_export_has_every_field(): void {
        $context = context_system::instance();
        $this->export_context_data_for_user($this->recipient->id, $context, 'local_emaillog');
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_emaillog'),
            get_string('emailsreceived', 'local_emaillog'), 1]);

        [$byid, $byaddress] = $data->emails;
        $this->assertEquals('<p>Hello Rita</p>', $byid['bodyhtml']);
        $this->assertEquals('Slow server', $byid['error']);
        $this->assertEquals('someone@example.com, cara_x@example.com', $byaddress['cc']);
        $this->assertEquals('audit@example.com', $byaddress['bcc']);
        foreach (
            ['to', 'cc', 'bcc', 'from', 'fromname', 'subject', 'timesent', 'status', 'error', 'attachments', 'sentby',
                'messageid', 'bodyhtml', 'bodytext'] as $field
        ) {
            $this->assertArrayHasKey($field, $byid);
        }
    }

    public function test_export_in_parts(): void {
        $emails = $this->getDataGenerator()->get_plugin_generator('local_emaillog');
        for ($i = 0; $i < provider::EXPORT_PART_SIZE; $i++) {
            $emails->create_email(['subject' => "Many $i", 'userid' => $this->other->id]);
        }

        $context = context_system::instance();
        $this->export_context_data_for_user($this->other->id, $context, 'local_emaillog');
        $writer = writer::with_context($context);
        $path = [get_string('pluginname', 'local_emaillog'), get_string('emailsreceived', 'local_emaillog')];

        // The two from setUp, then the many.
        $this->assertCount(provider::EXPORT_PART_SIZE, $writer->get_data([...$path, 1])->emails);
        $this->assertCount(2, $writer->get_data([...$path, 2])->emails);
        $this->assertEmpty($writer->get_data([...$path, 3]));
    }

    public function test_delete_data_for_user(): void {
        global $DB;

        provider::delete_data_for_user(new approved_contextlist($this->sender, 'local_emaillog', [context_system::instance()->id]));

        // Deleted by id, with its body; "From address" is linked only by address, so retention removes it.
        $this->assertEqualsCanonicalizing(
            ['To other', 'Address only', 'From address', 'Lookalikes'],
            $DB->get_fieldset_select('local_emaillog', 'subject', '1 = 1')
        );
        $this->assertEquals(0, $DB->count_records('local_emaillog_body'));
    }

    public function test_delete_data_for_users(): void {
        global $DB;

        provider::delete_data_for_users(new approved_userlist(context_system::instance(), 'local_emaillog', [$this->other->id]));

        $this->assertEqualsCanonicalizing(
            ['To recipient', 'Address only', 'Lookalikes'],
            $DB->get_fieldset_select('local_emaillog', 'subject', '1 = 1')
        );
        $this->assertEquals(1, $DB->count_records('local_emaillog_body'));
    }

    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;

        provider::delete_data_for_all_users_in_context(context_system::instance());

        $this->assertEquals(0, $DB->count_records('local_emaillog'));
        $this->assertEquals(0, $DB->count_records('local_emaillog_body'));
    }
}
