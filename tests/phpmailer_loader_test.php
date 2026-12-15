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
 * Tests for putting our PHPMailer in place.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_emaillog\phpmailer_loader
 * @covers     \local_emaillog\hook_callbacks
 */
final class phpmailer_loader_test extends \advanced_testcase {
    public function test_mailer_is_wrapped(): void {
        global $CFG;
        require_once($CFG->libdir . '/phpmailer/moodle_phpmailer.php');

        $mailer = new \moodle_phpmailer();
        $this->assertInstanceOf(\PHPMailer\PHPMailer\PHPMailerBase::class, $mailer);
        $this->assertInstanceOf(\PHPMailer\PHPMailer\PHPMailer::class, $mailer);
        $this->assertTrue(method_exists($mailer, 'send'));
    }

    public function test_base_file_is_made_again(): void {
        $method = new \ReflectionMethod(phpmailer_loader::class, 'get_base_file');

        // As after caches are purged.
        $basefile = $method->invoke(null);
        unlink($basefile);

        $this->assertEquals($basefile, $method->invoke(null));
        $source = file_get_contents($basefile);
        $this->assertMatchesRegularExpression('/^class PHPMailerBase\s/m', $source);
        $this->assertDoesNotMatchRegularExpression('/^class PHPMailer\s/m', $source);
    }

    public function test_other_classes_are_left_alone(): void {
        phpmailer_loader::autoload('PHPMailer\\PHPMailer\\SMTP');
        phpmailer_loader::autoload('core_user');

        // Nothing loaded, nothing complained.
        $this->assertDebuggingNotCalled();
    }

    public function test_registers_once(): void {
        // Already registered when Moodle started, so this does nothing.
        hook_callbacks::after_config(new \core\hook\after_config());

        $this->assertDebuggingNotCalled();
    }

    public function test_warns_when_too_late(): void {
        $registered = new \ReflectionProperty(phpmailer_loader::class, 'registered');
        $registered->setValue(null, false);

        try {
            // PHPMailer is already loaded, so it's too late to wrap it.
            phpmailer_loader::register();
            $this->assertDebuggingCalled(
                'local_emaillog: PHPMailer was loaded before it could be wrapped, so emails will not be logged.'
            );
        } finally {
            $registered->setValue(null, true);
        }
    }
}
