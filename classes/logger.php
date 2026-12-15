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
 * Bodies go in their own table, linked by a random key so both tables can be written in batches.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class logger {
    /** @var int Write the buffer once it has this many emails... */
    public const BATCH_ROWS = 50;

    /** @var int ...or this many bytes of body. */
    public const BATCH_BYTES = 1024 * 1024;

    /** @var int Write even inside a transaction past this many bytes, to bound memory. */
    public const MAX_BYTES = 16 * 1024 * 1024;

    /** @var int The body wasn't kept: storing bodies is turned off. */
    public const BODY_NOT_STORED = 0;

    /** @var int The body was kept in full. */
    public const BODY_STORED = 1;

    /** @var int The start of the body was kept. */
    public const BODY_TRUNCATED = 2;

    /** @var int The body wasn't kept because it contains a password, sign-in link or code. */
    public const BODY_SENSITIVE = 3;

    /** @var int The body was deleted when upgrading to 1.1.0. */
    public const BODY_REMOVED_ON_UPGRADE = 4;

    /** @var int The storebody setting for keeping bodies in full. */
    public const BODY_LENGTH_FULL = -1;

    /** @var int The storebody setting's default. */
    public const BODY_LENGTH_DEFAULT = 20000;

    /**
     * @var string[] Functions whose emails contain a password, a sign-in or confirmation link, or a code.
     * Their bodies are never stored, whatever the settings say.
     */
    public const SENSITIVE_FUNCTIONS = [
        'send_password_change_confirmation_email',
        'setnew_password_and_mail',
        'reset_password_and_mail',
        'send_confirmation_email',
        'login_lock_account',
        'badges_send_verification_email',
        'factor_email\factor::email_verification_code',
        'auth_oauth2\api::send_confirm_link_login_email',
        'auth_oauth2\api::send_confirm_account_email',
        'mod_bigbluebuttonbn\task\send_guest_emails::send_all_notifications',
    ];

    /** @var array[] Emails waiting to be written, each [row, body or null]. */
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

            [$row, $body] = self::build_rows($mailer, $success);
            self::$buffer[] = [$row, $body];
            self::$bufferbytes += strlen($body->bodyhtml ?? '') + strlen($body->bodytext ?? '');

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
     * Write the buffered emails.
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

        $emails = self::$buffer;
        self::$buffer = [];
        self::$bufferbytes = 0;

        try {
            $DB->insert_records('local_emaillog', array_column($emails, 0));
            $DB->insert_records('local_emaillog_body', array_filter(array_column($emails, 1)));
        } catch (\Throwable $e) {
            debugging('local_emaillog: could not write email log: ' . $e->getMessage());
        }
    }

    /**
     * The functions whose emails are logged without their bodies.
     *
     * @return string[] Lower case, without leading backslashes.
     */
    public static function get_sensitive_functions(): array {
        $configured = preg_split('/\s+/', get_config('local_emaillog', 'sensitivefunctions') ?: '', -1, PREG_SPLIT_NO_EMPTY);
        return array_map(fn($name) => strtolower(ltrim($name, '\\')), [...self::SENSITIVE_FUNCTIONS, ...$configured]);
    }

    /**
     * Turn the mailer's state into a log row, and a body row if the body is to be kept.
     *
     * @param PHPMailer $mailer
     * @param bool $success
     * @return array [row, body or null]
     */
    private static function build_rows(PHPMailer $mailer, bool $success): array {
        [$userid, $fromuserid, $origin, $sensitive] = self::get_context();
        $timesent = time();

        $row = (object) [
            'userid' => $userid,
            'fromuserid' => $fromuserid,
            'toaddress' => self::truncate(self::addresses($mailer->getToAddresses()), 1333),
            'ccaddress' => self::addresses($mailer->getCcAddresses()),
            'bccaddress' => self::addresses($mailer->getBccAddresses()),
            'fromaddress' => self::truncate($mailer->From, 255),
            'fromname' => self::truncate($mailer->FromName, 255),
            'subject' => self::truncate($mailer->Subject, 1333),
            'bodystatus' => $sensitive ? self::BODY_SENSITIVE : self::BODY_NOT_STORED,
            'emailkey' => null,
            'attachments' => implode("\n", array_column($mailer->getAttachments(), 2)) ?: null,
            'messageid' => self::truncate($mailer->getLastMessageID() ?: $mailer->MessageID, 255),
            'origin' => self::truncate($origin, 1333),
            'success' => (int) $success,
            'errorinfo' => $success ? null : $mailer->ErrorInfo,
            'timesent' => $timesent,
        ];

        $length = (int) get_config('local_emaillog', 'storebody');
        if ($sensitive || $length === 0) {
            return [$row, null];
        }

        // PHPMailer turns text/html into multipart/alternative when there's a text version too.
        if ($mailer->ContentType !== PHPMailer::CONTENT_TYPE_PLAINTEXT) {
            $bodyhtml = $mailer->Body;
            $bodytext = $mailer->AltBody ?: null;
        } else {
            $bodyhtml = null;
            $bodytext = $mailer->Body;
        }

        $row->bodystatus = self::BODY_STORED;
        if ($length !== self::BODY_LENGTH_FULL) {
            if (core_text::strlen($bodyhtml ?? '') > $length) {
                $bodyhtml = self::cut_html($bodyhtml, $length);
                $row->bodystatus = self::BODY_TRUNCATED;
            }
            if (core_text::strlen($bodytext ?? '') > $length) {
                $bodytext = core_text::substr($bodytext, 0, $length);
                $row->bodystatus = self::BODY_TRUNCATED;
            }
        }

        $row->emailkey = bin2hex(random_bytes(16));
        $body = (object) [
            'emailkey' => $row->emailkey,
            'bodyhtml' => $bodyhtml,
            'bodytext' => $bodytext,
            'timesent' => $timesent,
        ];
        return [$row, $body];
    }

    /**
     * Keep the start of some HTML.
     *
     * Counts the markup as well as the text, so an embedded image can't make it any longer. Browsers
     * close the elements this leaves open, and it drops a tag or entity cut in half.
     *
     * @param string $html
     * @param int $length
     * @return string
     */
    private static function cut_html(string $html, int $length): string {
        return preg_replace('/(<[^>]*|&[a-zA-Z0-9#]*)$/', '', core_text::substr($html, 0, $length));
    }

    /**
     * Find who the email was to and from, what sent it, and whether that makes it sensitive.
     *
     * @return array [userid, fromuserid, origin, sensitive]
     */
    private static function get_context(): array {
        global $CFG;

        $userid = 0;
        $fromuserid = 0;
        $origin = null;
        $sensitive = false;
        $sensitivefunctions = self::get_sensitive_functions();

        // The arguments are references to values already in memory, so this is cheap.
        $frames = debug_backtrace();
        foreach ($frames as $i => $frame) {
            if (in_array(strtolower(self::function_name($frame)), $sensitivefunctions)) {
                $sensitive = true;
            }

            if ($frame['function'] === 'email_to_user' && empty($frame['class'])) {
                $user = $frame['args'][0] ?? null;
                $from = $frame['args'][1] ?? null;
                $userid = is_object($user) ? (int) ($user->id ?? 0) : 0;
                $fromuserid = is_object($from) ? (int) ($from->id ?? 0) : 0;
                $origin = $i;
            }
            // Like core's X-Moodle-Originating-Script, credit message_send()'s caller over the message processor's.
            if ($frame['function'] === 'message_send' && empty($frame['class'])) {
                $origin = $i;
            }
        }

        if ($origin !== null && isset($frames[$origin]['file'])) {
            $call = $frames[$origin];
            $text = str_replace($CFG->dirroot . '/', '', $call['file']) . ':' . $call['line'];
            // The function the call was made from is the next frame out, unless it was made from a script.
            $caller = $frames[$origin + 1]['function'] ?? null;
            if ($caller && !in_array($caller, ['include', 'include_once', 'require', 'require_once'])) {
                $text .= ' (' . self::function_name($frames[$origin + 1]) . ')';
            }
            $origin = $text;
        }

        return [max($userid, 0), max($fromuserid, 0), $origin, $sensitive];
    }

    /**
     * Name a backtrace frame's function the way the sensitive functions setting does.
     *
     * @param array $frame
     * @return string A function, or Class::method.
     */
    private static function function_name(array $frame): string {
        return empty($frame['class']) ? $frame['function'] : $frame['class'] . '::' . $frame['function'];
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
