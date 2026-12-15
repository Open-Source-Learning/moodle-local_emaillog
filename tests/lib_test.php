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
 * Tests for the report's popup.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::local_emaillog_output_fragment_email
 * @covers     \local_emaillog\output\email
 */
final class lib_test extends \advanced_testcase {
    /**
     * Load lib.php.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/emaillog/lib.php');
    }

    /**
     * Render an email's popup as the current user.
     *
     * @param array $record For the generator.
     * @return string
     */
    private function render(array $record): string {
        $email = $this->getDataGenerator()->get_plugin_generator('local_emaillog')->create_email($record);
        return local_emaillog_output_fragment_email(['context' => \context_system::instance(), 'id' => $email->id]);
    }

    /**
     * Log in as a manager.
     */
    private function set_manager(): void {
        global $DB;

        $manager = $this->getDataGenerator()->create_user();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $this->getDataGenerator()->role_assign($roleid, $manager->id, \context_system::instance());
        $this->setUser($manager);
    }

    public function test_fragment(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $html = $this->render(['subject' => '<script>alert(1)</script>', 'bodyhtml' => '<p onclick="x()">"Hi"</p>']);

        // Everything is escaped, and the body is only ever inside the sandboxed iframe.
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('sandbox="allow-popups allow-popups-to-escape-sandbox"', $html);
        $this->assertStringContainsString('srcdoc="&lt;base target=&quot;_blank&quot;&gt;&lt;p onclick=', $html);
    }

    public function test_manager_sees_details_not_body(): void {
        $this->resetAfterTest();
        $this->set_manager();

        $html = $this->render(['subject' => 'Your reset link', 'bodytext' => 'https://example.com/reset?token=secret']);

        $this->assertStringContainsString('Your reset link', $html);
        $this->assertStringNotContainsString('secret', $html);
        $this->assertStringContainsString(s(get_string('bodynopermission', 'local_emaillog')), $html);
    }

    public function test_manager_can_be_given_bodies(): void {
        global $DB;
        $this->resetAfterTest();
        $this->set_manager();
        assign_capability(
            'local/emaillog:viewbody',
            CAP_ALLOW,
            $DB->get_field('role', 'id', ['shortname' => 'manager']),
            \context_system::instance()
        );

        $this->assertStringContainsString('Body text', $this->render(['bodytext' => 'Body text']));
    }

    public function test_why_no_body(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('bodyretentiondays', 7, 'local_emaillog');

        $notices = [
            logger::BODY_NOT_STORED => get_string('bodynotstored', 'local_emaillog'),
            logger::BODY_SENSITIVE => get_string('bodysensitive', 'local_emaillog'),
            logger::BODY_REMOVED_ON_UPGRADE => get_string('bodyremovedonupgrade', 'local_emaillog'),
            // Stored, but its body has since been deleted.
            logger::BODY_STORED => get_string('bodyexpired', 'local_emaillog', 7),
        ];
        foreach ($notices as $status => $notice) {
            $this->assertStringContainsString(s($notice), $this->render(['bodystatus' => $status]));
        }
    }

    public function test_truncated_body(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $html = $this->render(['bodytext' => 'The start', 'bodystatus' => logger::BODY_TRUNCATED]);

        $this->assertStringContainsString('The start', $html);
        $this->assertStringContainsString(get_string('bodytruncated', 'local_emaillog'), $html);
    }

    public function test_fragment_needs_capability(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\required_capability_exception::class);
        local_emaillog_output_fragment_email(['context' => \context_system::instance(), 'id' => 1]);
    }
}
