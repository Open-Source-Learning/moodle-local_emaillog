# Email log for Moodle

Keep a record of every email Moodle sends. Search by recipient, sender, address, subject or date, read each email as
it was sent, and see why any failed to go out.

**[Read the documentation](https://open-source-learning.github.io/moodle-local_emaillog/)** for a full walkthrough
with screenshots.

## Requirements

- Moodle 4.5 to 5.3.

## Installation

- Install the plugin from *Site administration > Plugins > Install plugins*, or unzip it into `local/emaillog`.
- Log in as an administrator and complete the upgrade.

No changes to Moodle's own code are needed.

## Getting started

- Logging starts as soon as the plugin is installed.
- To see the log, go to *Site administration > Reports > Email log*. It needs the `local/emaillog:view` capability,
  which managers have by default.
- Reading the contents of emails needs `local/emaillog:viewbody`, which no role has by default, so only administrators
  can.
- Emails that contain a password, a sign-in or confirmation link, or a code are logged without their contents.
- To choose how much of each body is stored, and how long emails and their bodies are kept, go to *Site administration
  > Plugins > Local plugins > Email log*. By default the first 20,000 characters of each body are kept for 7 days, and
  emails for 30 days.

See the [documentation](https://open-source-learning.github.io/moodle-local_emaillog/) for details of how it works,
what is and isn't logged, and privacy.

## How it works

Moodle has no hook on sending email, so the plugin puts a class of its own into the mailer's ancestry.
`moodle_phpmailer` extends `\PHPMailer\PHPMailer\PHPMailer`, which is autoloaded. On the `after_config` hook, the
plugin registers an autoloader ahead of core's that supplies its own class under that name. That class extends the real
PHPMailer, loaded from a copy of PHPMailer's source with the class renamed to `PHPMailerBase` (kept in Moodle's local
cache, and made again whenever PHPMailer changes), and logs each email as it is sent.

If this ever fails, for example because a future PHPMailer no longer matches, the plugin steps aside. The real PHPMailer
loads and email is sent as normal, just not logged, and a debugging message says why.

Bodies are stored in their own table, linked to their email by a random key, so they can be deleted sooner.

Rows are written in batches with `insert_records()`: when Moodle discards the mailer (cron does this after every task),
when 50 emails or 1 MB of bodies are waiting, and at shutdown. They aren't written while a database transaction is
open, so a rollback can't lose the record of an email that really went out.

## Support

Please report bugs and suggest improvements in the
[issue tracker](https://github.com/Open-Source-Learning/moodle-local_emaillog/issues).

If the plugin is useful to you, please consider
[making a donation](https://buy.stripe.com/dRmdR96Vi10a5qt2yV2VG02) to support its development.

## Author

The plugin has been written and is currently maintained by
[Andrew Hancox](https://www.linkedin.com/in/andrewdchancox/) on behalf of
[Open Source Learning](https://opensourcelearning.co.uk).
