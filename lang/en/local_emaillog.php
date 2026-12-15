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
 * Strings.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['attachments'] = 'Attachments';
$string['bcc'] = 'Bcc';
$string['bodyexpired'] = 'The content of this email was deleted after {$a} days.';
$string['bodyhtml'] = 'HTML version';
$string['bodynopermission'] = 'You don\'t have permission to see the content of emails.';
$string['bodynotstored'] = 'The body of this email was not stored.';
$string['bodyremovedonupgrade'] = 'The content of this email was deleted when the email log was upgraded.';
$string['bodyretentiondays'] = 'Keep email bodies for';
$string['bodyretentiondays_desc'] = 'The content of logged emails older than this is deleted. A body is never kept longer than its email.';
$string['bodyretentiondays_same'] = 'Same as emails';
$string['bodysensitive'] = 'The content of this email was not stored, because it contains a password, a sign-in or confirmation link, or a code.';
$string['bodytext'] = 'Plain text version';
$string['bodytruncated'] = 'Only the start of this email was stored.';
$string['cc'] = 'Cc';
$string['cleanuptask'] = 'Delete old email log records';
$string['email'] = 'Email';
$string['emaillog:view'] = 'View the email log';
$string['emaillog:viewbody'] = 'View the content of emails in the email log';
$string['emailsreceived'] = 'Emails received';
$string['emailssent'] = 'Emails sent';
$string['enabled'] = 'Log emails';
$string['enabled_desc'] = 'Record every email Moodle sends.';
$string['errorinfo'] = 'Error';
$string['failed'] = 'Failed';
$string['from'] = 'From';
$string['fromaddress'] = 'From address';
$string['fromname'] = 'From name';
$string['loggingdisabled'] = 'Email logging is turned off, so new emails are not being recorded.';
$string['messageid'] = 'Message ID';
$string['origin'] = 'Sent by script';
$string['pluginname'] = 'Email log';
$string['privacy:metadata:local_emaillog'] = 'The details of each email Moodle sends.';
$string['privacy:metadata:local_emaillog:attachments'] = 'The names of the files attached to the email.';
$string['privacy:metadata:local_emaillog:bccaddress'] = 'The addresses the email was blind copied to.';
$string['privacy:metadata:local_emaillog:ccaddress'] = 'The addresses the email was copied to.';
$string['privacy:metadata:local_emaillog:errorinfo'] = 'Why the email couldn\'t be sent, if it wasn\'t.';
$string['privacy:metadata:local_emaillog:fromaddress'] = 'The address the email was sent from.';
$string['privacy:metadata:local_emaillog:fromname'] = 'The name the email was sent from.';
$string['privacy:metadata:local_emaillog:fromuserid'] = 'The user the email was sent from.';
$string['privacy:metadata:local_emaillog:messageid'] = 'The email\'s unique message ID.';
$string['privacy:metadata:local_emaillog:origin'] = 'The script and function that sent the email.';
$string['privacy:metadata:local_emaillog:subject'] = 'The subject of the email.';
$string['privacy:metadata:local_emaillog:success'] = 'Whether the email was sent.';
$string['privacy:metadata:local_emaillog:timesent'] = 'When the email was sent.';
$string['privacy:metadata:local_emaillog:toaddress'] = 'The addresses the email was sent to.';
$string['privacy:metadata:local_emaillog:userid'] = 'The user the email was sent to.';
$string['privacy:metadata:local_emaillog_body'] = 'The content of each email Moodle sends, kept for less time than its details.';
$string['privacy:metadata:local_emaillog_body:bodyhtml'] = 'The HTML version of the email.';
$string['privacy:metadata:local_emaillog_body:bodytext'] = 'The plain text version of the email.';
$string['privacy:metadata:local_emaillog_body:timesent'] = 'When the email was sent.';
$string['recipient'] = 'Recipient';
$string['report'] = 'Email log';
$string['retentiondays'] = 'Keep emails for';
$string['retentiondays_desc'] = 'Logged emails older than this are deleted. Emails are deleted on request only if they\'re linked to the user\'s account; those linked only by email address are left for this to remove, so keep it to 30 days or less if you rely on it to complete erasure requests.';
$string['sender'] = 'Sender';
$string['sensitivefunctions'] = 'Don\'t store bodies from';
$string['sensitivefunctions_desc'] = 'Emails sent from these functions are logged without their content. Give one per line, as a function name or as Class::method, as shown in brackets in the report\'s "Sent by script" column. Emails from these are never stored, whatever you enter here:

{$a}';
$string['sensitivefunctions_invalid'] = '"{$a}" is not a function name or Class::method.';
$string['sent'] = 'Sent';
$string['status'] = 'Status';
$string['storebody'] = 'Store email bodies';
$string['storebody_desc'] = 'How much of the content of each email to keep. Bodies take up most of the log\'s space. Emails that contain a password, a sign-in or confirmation link, or a code are never stored.';
$string['storebody_first'] = 'First {$a} characters';
$string['storebody_full'] = 'In full';
$string['storebody_none'] = 'No';
$string['subject'] = 'Subject';
$string['timesent'] = 'Time sent';
$string['to'] = 'To';
$string['toaddress'] = 'To address';
$string['viewemail'] = 'View email';
