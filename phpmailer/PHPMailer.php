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

/**
 * Stands in for PHPMailer, so moodle_phpmailer inherits our logging.
 *
 * Loaded by \local_emaillog\phpmailer_loader, not by the class autoloader.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace PHPMailer\PHPMailer;

/**
 * PHPMailer, with every send logged.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class PHPMailer extends PHPMailerBase {
    /**
     * Send the email, then log it.
     *
     * @return bool
     */
    public function send() {
        $result = parent::send();
        \local_emaillog\logger::record($this, $result);
        return $result;
    }

    /**
     * Write the log when Moodle throws the mailer away, which cron does after every task.
     */
    public function __destruct() {
        parent::__destruct();
        \local_emaillog\logger::flush();
    }
}
