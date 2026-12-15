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

    public function test_fragment(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $id = $DB->insert_record('local_emaillog', [
            'subject' => '<script>alert(1)</script>',
            'bodyhtml' => '<p onclick="x()">"Hi"</p>',
            'timesent' => time(),
        ]);

        $html = local_emaillog_output_fragment_email(['context' => \context_system::instance(), 'id' => $id]);

        // Everything is escaped, and the body is only ever inside the sandboxed iframe.
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('sandbox="allow-popups allow-popups-to-escape-sandbox"', $html);
        $this->assertStringContainsString('srcdoc="&lt;base target=&quot;_blank&quot;&gt;&lt;p onclick=', $html);
    }

    public function test_fragment_needs_capability(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\required_capability_exception::class);
        local_emaillog_output_fragment_email(['context' => \context_system::instance(), 'id' => 1]);
    }
}
