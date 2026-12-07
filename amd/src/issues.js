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
 * Changing the status of an issue on the issue page.
 *
 * @module     local_ai_helpdesk/issues
 * @copyright  Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

/**
 * Wire up the status selects.
 *
 * @returns {void}
 */
export const init = () => {
    document.querySelectorAll('.changeStatusSelect').forEach(function(status) {
        status.addEventListener('change', function() {
            setStatus(status.value, status.dataset.issueid);
        });
    });
};

/**
 * Store a new status for an issue and reload the page.
 *
 * @param {string} status the status to set.
 * @param {number} issueid the issue to set it for.
 * @returns {void}
 */
export const setStatus = (status, issueid) => {
    Ajax.call([{
        methodname: 'local_ai_helpdesk_set_status',
        args: {
            status: status,
            issueid: issueid,
        },
        done: function() {
            location.reload();
        },
        fail: Notification.exception,
    }]);
};
