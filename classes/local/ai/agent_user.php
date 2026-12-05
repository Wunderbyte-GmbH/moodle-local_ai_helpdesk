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
 * The user account the AI assistant posts with.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use stdClass;

/**
 * The user account the AI assistant posts with.
 *
 * Everybody sees who wrote a reply: the account has a name of its own ("AI Assistant" by default, it can be
 * renamed like any account) and cannot log in. It is created when it is first needed.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class agent_user {
    /** @var string the username of the account. */
    const USERNAME = 'ai_helpdesk_assistant';

    /**
     * The account, created if it does not exist yet.
     *
     * @return stdClass the user record.
     */
    public static function get(): stdClass {
        global $CFG, $DB;
        $user = self::find();
        if ($user) {
            return $user;
        }

        $record = (object) [
            'username' => self::USERNAME,
            'auth' => 'nologin',
            'firstname' => get_string('aiagent:firstname', 'local_ai_helpdesk'),
            'lastname' => get_string('aiagent:lastname', 'local_ai_helpdesk'),
            'email' => 'ai-assistant@helpdesk.invalid',
            'emailstop' => 1,
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
        ];
        if (method_exists(\core\user::class, 'create_user')) {
            // Moodle 5.3 and later.
            $userid = \core\user::create_user($record, false, false);
        } else {
            require_once($CFG->dirroot . '/user/lib.php');
            $userid = user_create_user($record, false, false);
        }
        set_config('aiagentuserid', $userid, 'local_ai_helpdesk');
        return $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
    }

    /**
     * The account, if it exists.
     *
     * @return stdClass|null
     */
    public static function find(): ?stdClass {
        global $CFG, $DB;
        $userid = (int) get_config('local_ai_helpdesk', 'aiagentuserid');
        if ($userid) {
            $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0]);
            if ($user) {
                return $user;
            }
        }
        // The setting may be gone, for example after a restore of the configuration: the username still tells.
        $user = $DB->get_record('user', ['username' => self::USERNAME, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0]);
        if ($user) {
            set_config('aiagentuserid', $user->id, 'local_ai_helpdesk');
            return $user;
        }
        return null;
    }

    /**
     * Whether a user is the AI assistant.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_agent(int $userid): bool {
        $user = self::find();
        return $user && (int) $user->id === $userid;
    }
}
