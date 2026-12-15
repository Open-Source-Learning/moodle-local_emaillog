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
 * Puts our PHPMailer into moodle_phpmailer's ancestry, so every email Moodle sends is logged.
 *
 * Moodle has no hook on sending email. moodle_phpmailer extends \PHPMailer\PHPMailer\PHPMailer, which is
 * autoloaded, so an autoloader that runs before core's can supply a class of our own under that name. Ours
 * (phpmailer/PHPMailer.php) extends the real PHPMailer, loaded from a copy of its source renamed to PHPMailerBase.
 *
 * If anything goes wrong, nothing is loaded, so core loads the real PHPMailer and email works as normal.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class phpmailer_loader {
    /** @var string The class we stand in for. */
    public const PHPMAILER = 'PHPMailer\\PHPMailer\\PHPMailer';

    /** @var bool Whether the autoloader is registered. */
    private static bool $registered = false;

    /**
     * Register the autoloader, ahead of core's.
     */
    public static function register(): void {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        if (class_exists(self::PHPMAILER, false)) {
            debugging('local_emaillog: PHPMailer was loaded before it could be wrapped, so emails will not be logged.');
            return;
        }

        spl_autoload_register([self::class, 'autoload'], true, true);
    }

    /**
     * Load our PHPMailer in place of the real one.
     *
     * @param string $classname
     */
    public static function autoload(string $classname): void {
        if ($classname !== self::PHPMAILER) {
            return;
        }

        $basefile = self::get_base_file();
        if (!$basefile) {
            debugging('local_emaillog: PHPMailer could not be wrapped, so emails will not be logged.');
            return;
        }

        require_once($basefile);
        require_once(__DIR__ . '/../phpmailer/PHPMailer.php');
    }

    /**
     * Get the copy of PHPMailer's source with the class renamed to PHPMailerBase, making it if need be.
     *
     * @return string|null The file, or null if it can't be made.
     */
    private static function get_base_file(): ?string {
        $sourcefile = self::find_phpmailer();
        $cachedir = make_localcache_directory('local_emaillog', false);
        if (!$sourcefile || !$cachedir) {
            return null;
        }

        // Named after the source, so it's made again when PHPMailer is upgraded.
        $source = file_get_contents($sourcefile);
        $basefile = $cachedir . '/PHPMailerBase_' . sha1($source) . '.php';
        if (file_exists($basefile)) {
            return $basefile;
        }

        $source = preg_replace('/^class PHPMailer(?=\s)/m', 'class PHPMailerBase', $source, 1, $count);
        if ($count !== 1) {
            return null;
        }

        // Write then rename, so another process never reads half a file.
        $tempfile = $basefile . '.' . getmypid() . '.tmp';
        file_put_contents($tempfile, $source);
        rename($tempfile, $basefile);

        return $basefile;
    }

    /**
     * Find the file the real PHPMailer would have been loaded from.
     *
     * Moodle 5.2 onwards also installs PHPMailer with Composer, whose autoloader comes before core's.
     *
     * @return string|null
     */
    private static function find_phpmailer(): ?string {
        global $CFG;

        foreach (spl_autoload_functions() as $loader) {
            if (is_array($loader) && $loader[0] instanceof \Composer\Autoload\ClassLoader) {
                $file = $loader[0]->findFile(self::PHPMAILER);
                if ($file) {
                    return $file;
                }
            }
        }

        $file = "{$CFG->libdir}/phpmailer/src/PHPMailer.php";
        return is_readable($file) ? $file : null;
    }
}
