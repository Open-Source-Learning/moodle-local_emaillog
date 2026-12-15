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

namespace local_emaillog\admin;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * A list of function names, one per line, whose emails are logged without their bodies.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_sensitivefunctions extends \admin_setting_configtextarea {
    /**
     * Check every line is a function or Class::method name.
     *
     * @param string $data
     * @return true|string True, or an error message.
     */
    public function validate($data) {
        $name = '[a-zA-Z_][a-zA-Z0-9_]*';
        foreach (preg_split('/\R/', $data) as $line) {
            $line = trim($line);
            if ($line !== '' && !preg_match("/^\\\\?{$name}(\\\\{$name})*(::{$name})?$/", $line)) {
                return get_string('sensitivefunctions_invalid', 'local_emaillog', s($line));
            }
        }
        return true;
    }
}
