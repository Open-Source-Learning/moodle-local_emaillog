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

use core_text;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Records emails as they are sent.
 *
 * Rows are kept in memory and written in batches: when the buffer fills, when Moodle throws the
 * mailer away (cron does that after every task), and at shutdown. They are not written while a
 * database transaction is open, so a rollback can't take the log of an email that was really sent
 * with it, unless the buffer has grown past its hard limit.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class logger {
    /** @var int Write the buffer once it has this many rows... */
    const BATCH_ROWS = 50;

    /** @var int ...or this many bytes of body. */
    const BATCH_BYTES = 1024 * 1024;

    /** @var int Write even inside a transaction past this many bytes, to bound memory. */
    const MAX_BYTES = 16 * 1024 * 1024;

    /** @var \stdClass[] Rows waiting to be written. */
    private static array $buffer = [];

    /** @var int Size of the bodies in the buffer. */
    private static int $bufferbytes = 0;

    /** @var bool Whether the shutdown flush is registered. */
    private static bool $shutdownregistered = false;

    /**
     * Record an email the mailer has just tried to send.
     *
     * Never throws: logging must not stop email going out.
     *
     * @param PHPMailer $mailer
     * @param bool $success Whether it was sent.
     */
    public static function record(PHPMailer $mailer, bool $success): void {
        try {
            if (!get_config('local_emaillog', 'enabled')) {
                return;
            }

            $row = self::build_row($mailer, $success);
            self::$buffer[] = $row;
            self::$bufferbytes += strlen($row->bodyhtml ?? '') + strlen($row->bodytext ?? '');

            if (!self::$shutdownregistered) {
                \core_shutdown_manager::register_function([self::class, 'flush']);
                self::$shutdownregistered = true;
            }

            if (count(self::$buffer) >= self::BATCH_ROWS || self::$bufferbytes >= self::BATCH_BYTES) {
                self::flush();
            }
        } catch (\Throwable $e) {
            debugging('local_emaillog: could not log email: ' . $e->getMessage());
        }
    }

    /**
     * Write the buffered rows.
     *
     * Never throws: it runs from a destructor and at shutdown.
     */
    public static function flush(): void {
        global $DB;

        if (!self::$buffer) {
            return;
        }
        if ($DB->is_transaction_started() && self::$bufferbytes < self::MAX_BYTES) {
            return;
        }

        $rows = self::$buffer;
        self::$buffer = [];
        self::$bufferbytes = 0;

        try {
            $DB->insert_records('local_emaillog', $rows);
        } catch (\Throwable $e) {
            debugging('local_emaillog: could not write email log: ' . $e->getMessage());
        }
    }

    /**
     * Turn the mailer's state into a log row.
     *
     * @param PHPMailer $mailer
     * @param bool $success
     * @return \stdClass
     */
    private static function build_row(PHPMailer $mailer, bool $success): \stdClass {
        [$userid, $fromuserid, $origin] = self::get_context();

        $row = (object) [
            'userid' => $userid,
            'fromuserid' => $fromuserid,
            'toaddress' => self::truncate(self::addresses($mailer->getToAddresses()), 1333),
            'ccaddress' => self::addresses($mailer->getCcAddresses()),
            'bccaddress' => self::addresses($mailer->getBccAddresses()),
            'fromaddress' => self::truncate($mailer->From, 255),
            'fromname' => self::truncate($mailer->FromName, 255),
            'subject' => self::truncate($mailer->Subject, 1333),
            'bodyhtml' => null,
            'bodytext' => null,
            'attachments' => implode("\n", array_column($mailer->getAttachments(), 2)),
            'messageid' => self::truncate($mailer->getLastMessageID() ?: $mailer->MessageID, 255),
            'origin' => self::truncate($origin, 1333),
            'success' => (int) $success,
            'errorinfo' => $success ? null : $mailer->ErrorInfo,
            'timesent' => time(),
        ];

        if (get_config('local_emaillog', 'storebody')) {
            // PHPMailer turns text/html into multipart/alternative when there's a text version too.
            if ($mailer->ContentType !== PHPMailer::CONTENT_TYPE_PLAINTEXT) {
                $row->bodyhtml = $mailer->Body;
                $row->bodytext = $mailer->AltBody ?: null;
            } else {
                $row->bodytext = $mailer->Body;
            }
        }

        return $row;
    }

    /**
     * Find who the email was to and from, and what sent it, from email_to_user()'s arguments.
     *
     * @return array [userid, fromuserid, origin]
     */
    private static function get_context(): array {
        global $CFG;

        $userid = 0;
        $fromuserid = 0;
        $origin = null;

        // The arguments are references to values already in memory, so this is cheap.
        foreach (debug_backtrace() as $frame) {
            if ($frame['function'] === 'email_to_user' && empty($frame['class'])) {
                $user = $frame['args'][0] ?? null;
                $from = $frame['args'][1] ?? null;
                $userid = is_object($user) ? (int) ($user->id ?? 0) : 0;
                $fromuserid = is_object($from) ? (int) ($from->id ?? 0) : 0;
                $origin = $frame;
            }
            // Like core's X-Moodle-Originating-Script, credit message_send()'s caller over the message processor's.
            if ($frame['function'] === 'message_send' && empty($frame['class'])) {
                $origin = $frame;
            }
        }

        if ($origin && isset($origin['file'])) {
            $origin = str_replace($CFG->dirroot . '/', '', $origin['file']) . ':' . $origin['line'];
        } else {
            $origin = null;
        }

        return [max($userid, 0), max($fromuserid, 0), $origin];
    }

    /**
     * Format a PHPMailer address list.
     *
     * @param array $addresses [[address, name], ...]
     * @return string|null
     */
    private static function addresses(array $addresses): ?string {
        $addresses = array_column($addresses, 0);
        return $addresses ? implode(', ', $addresses) : null;
    }

    /**
     * Fit a string to its column.
     *
     * @param string|null $value
     * @param int $length
     * @return string|null
     */
    private static function truncate(?string $value, int $length): ?string {
        if ($value === null || $value === '') {
            return null;
        }
        return core_text::substr($value, 0, $length);
    }
}
