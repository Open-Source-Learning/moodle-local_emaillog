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

namespace local_emaillog\reportbuilder;

use context_system;
use core_reportbuilder\external\system_report_data_exporter;
use core_reportbuilder\local\filters\boolean_select;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\helpers\user_filter_manager;
use core_reportbuilder\system_report_factory;
use local_emaillog\reportbuilder\local\systemreports\emails;

/**
 * Tests for the email log report.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_emaillog\reportbuilder\local\systemreports\emails
 * @covers     \local_emaillog\reportbuilder\local\entities\email
 */
final class emails_test extends \advanced_testcase {
    /**
     * Log two emails, to two users.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $sam = $generator->create_user(['firstname' => 'Sam', 'lastname' => 'Student']);
        $tess = $generator->create_user(['firstname' => 'Tess', 'lastname' => 'Two']);
        $emaillog = $generator->get_plugin_generator('local_emaillog');
        $emaillog->create_email(['userid' => $sam->id, 'fromuserid' => get_admin()->id, 'toaddress' => 'sam@example.com',
            'subject' => 'Welcome <Sam>', 'timesent' => time() - 60]);
        $emaillog->create_email(['userid' => $tess->id, 'toaddress' => 'tess@example.com', 'subject' => 'Reminder',
            'success' => 0]);
    }

    /**
     * Get the report's rows, with some filters applied.
     *
     * @param array $filters Filter values.
     * @return array Each row's columns.
     */
    private function get_rows(array $filters = []): array {
        global $PAGE;

        $report = system_report_factory::create(emails::class, context_system::instance());
        user_filter_manager::set($report->get_report_persistent()->get('id'), $filters);

        $exporter = new system_report_data_exporter(null, ['report' => $report, 'page' => 0, 'perpage' => 10]);
        $export = $exporter->export($PAGE->get_renderer('core_reportbuilder'));
        return array_column($export->rows, 'columns');
    }

    public function test_lists_emails(): void {
        [$latest, $earlier] = $this->get_rows();

        // Newest first: time, recipient, to, subject, from name, from address, status.
        $this->assertStringContainsString('Tess Two', $latest[1]);
        $this->assertEquals('Reminder', $latest[3]);
        $this->assertEquals('Failed', $latest[6]);

        $this->assertStringContainsString('Sam Student', $earlier[1]);
        $this->assertEquals('sam@example.com', $earlier[2]);
        $this->assertEquals('Welcome &lt;Sam&gt;', $earlier[3]);
        $this->assertEquals('Sent', $earlier[6]);
    }

    public function test_filters(): void {
        $rows = $this->get_rows([
            'email:toaddress_operator' => text::CONTAINS,
            'email:toaddress_value' => 'tess',
        ]);
        $this->assertCount(1, $rows);
        $this->assertEquals('Reminder', $rows[0][3]);

        $rows = $this->get_rows(['email:success_operator' => boolean_select::CHECKED]);
        $this->assertCount(1, $rows);
        $this->assertEquals('sam@example.com', $rows[0][2]);

        $rows = $this->get_rows(['sender:userselect_operator' => \core_reportbuilder\local\filters\user::USER_SELECT,
            'sender:userselect_value' => [get_admin()->id]]);
        $this->assertCount(1, $rows);
        $this->assertEquals('sam@example.com', $rows[0][2]);
    }

    public function test_needs_capability(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\core_reportbuilder\exception\report_access_exception::class);
        system_report_factory::create(emails::class, context_system::instance());
    }
}
