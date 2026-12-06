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
 * Where requests go that cannot be filed in a support forum.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\request;

use stdClass;

/**
 * Where requests go that cannot be filed in a support forum: somebody who can reach no support forum sends the
 * request by e-mail instead.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mail_fallback {
    /**
     * The recipient of requests sent by e-mail.
     *
     * That is the support user of the site, at the address of the setting "E-mail address for requests" if it is
     * set. The support user is the support contact of the site, or the main administrator if there is none.
     *
     * @return stdClass a user record to send the mail to.
     */
    public static function get_recipient(): stdClass {
        $recipient = clone \core_user::get_support_user();
        $address = self::get_configured_address();
        if ($address !== '') {
            $recipient->email = $address;
        }
        return $recipient;
    }

    /**
     * The address the requests are sent to.
     *
     * @return string
     */
    public static function get_address(): string {
        return (string) self::get_recipient()->email;
    }

    /**
     * The address of the setting, if it holds a valid one.
     *
     * @return string empty if the support user's address is used.
     */
    private static function get_configured_address(): string {
        $address = trim((string) get_config('local_ai_helpdesk', 'requestemail'));
        return $address !== '' && validate_email($address) ? $address : '';
    }
}
