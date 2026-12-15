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
 * Opens logged emails from the report in a modal.
 *
 * @module     local_emaillog/report
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Modal from 'core/modal';
import {getString} from 'core/str';

/**
 * Open the email links in a modal.
 *
 * @param {Number} contextid The system context's id.
 */
export const init = (contextid) => {
    document.addEventListener('click', (e) => {
        const link = e.target.closest('[data-action="local_emaillog-view"]');
        if (!link) {
            return;
        }
        e.preventDefault();

        const id = new URL(link.href).searchParams.get('id');
        Modal.create({
            title: getString('viewemail', 'local_emaillog'),
            body: Fragment.loadFragment('local_emaillog', 'email', contextid, {id}),
            large: true,
            show: true,
            removeOnClose: true,
        });
    });
};
