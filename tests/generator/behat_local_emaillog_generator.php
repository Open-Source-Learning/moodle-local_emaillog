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
 * Behat data generator.
 *
 * @package    local_emaillog
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_emaillog_generator extends behat_generator_base {
    /**
     * What can be created.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'emails' => [
                'singular' => 'email',
                'datagenerator' => 'email',
                'required' => ['subject'],
                'switchids' => ['user' => 'userid'],
            ],
        ];
    }

    /**
     * Look up the sender, given as a username.
     *
     * @param array $data
     * @return array
     */
    protected function preprocess_email(array $data): array {
        if (!empty($data['sender'])) {
            $data['fromuserid'] = $this->get_user_id($data['sender']);
        }
        unset($data['sender']);
        return $data;
    }
}
