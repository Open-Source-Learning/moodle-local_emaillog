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
    /** @var \stdClass */
    private \stdClass $sender;

    /** @var \stdClass */
    private \stdClass $recipient;

    /** @var \stdClass */
    private \stdClass $other;

    /**
     * One email from sender to recipient, one to other.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();

        $this->sender = $this->getDataGenerator()->create_user();
        $this->recipient = $this->getDataGenerator()->create_user();
        $this->other = $this->getDataGenerator()->create_user();

        $DB->insert_record('local_emaillog', ['userid' => $this->recipient->id, 'fromuserid' => $this->sender->id,
            'subject' => 'To recipient', 'timesent' => time()]);
        $DB->insert_record('local_emaillog', ['userid' => $this->other->id, 'subject' => 'To other', 'timesent' => time()]);
    }

    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_emaillog'));

        [$table] = $collection->get_collection();
        $this->assertEquals('local_emaillog', $table->get_name());
        $this->assertArrayHasKey('bodyhtml', $table->get_privacy_fields());
    }

    public function test_get_contexts_for_userid(): void {
        $context = context_system::instance();
        $this->assertEquals([$context->id], provider::get_contexts_for_userid($this->sender->id)->get_contextids());
        $this->assertEquals([$context->id], provider::get_contexts_for_userid($this->recipient->id)->get_contextids());
        $nobody = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($nobody->id)->get_contextids());
    }

    public function test_get_users_in_context(): void {
        $userlist = new userlist(context_system::instance(), 'local_emaillog');
        provider::get_users_in_context($userlist);

        $expected = [$this->sender->id, $this->recipient->id, $this->other->id];
        $this->assertEqualsCanonicalizing($expected, $userlist->get_userids());
    }

    public function test_export_user_data(): void {
        $context = context_system::instance();
        $this->export_context_data_for_user($this->recipient->id, $context, 'local_emaillog');

        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_emaillog')]);
        $this->assertCount(1, $data->emails);
        $this->assertEquals('To recipient', $data->emails[0]['subject']);
    }

    public function test_delete_data_for_user(): void {
        global $DB;

        provider::delete_data_for_user(new approved_contextlist($this->sender, 'local_emaillog', [context_system::instance()->id]));

        $this->assertEquals(['To other'], $DB->get_fieldset_select('local_emaillog', 'subject', '1 = 1'));
    }

    public function test_delete_data_for_users(): void {
        global $DB;

        provider::delete_data_for_users(new approved_userlist(context_system::instance(), 'local_emaillog', [$this->other->id]));

        $this->assertEquals(['To recipient'], $DB->get_fieldset_select('local_emaillog', 'subject', '1 = 1'));
    }

    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;

        provider::delete_data_for_all_users_in_context(context_system::instance());

        $this->assertEquals(0, $DB->count_records('local_emaillog'));
    }
}
