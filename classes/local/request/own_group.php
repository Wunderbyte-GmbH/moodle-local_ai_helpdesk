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
 * A group of one's own in the course of a support forum that serves more than its course.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\request;

use stdClass;

/**
 * A group of one's own in the course of a support forum that serves more than its course.
 *
 * The central support forum and the support forums of categories take the requests of people who are not
 * enrolled in their course. Such a person is enrolled as a student and put into a group of their own, so in
 * a forum with separate groups nobody reads the requests of others.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class own_group {
    /**
     * The name of the group of a person, the same in every course.
     *
     * @param stdClass $user
     * @return string
     */
    public static function get_name(stdClass $user): string {
        return fullname($user) . ' (' . $user->id . ')';
    }

    /**
     * Enrol a person in a course as a student, if they are not enrolled yet, and put them into their own group.
     *
     * @param int $courseid the course of the support forum.
     * @param stdClass $user the person filing a request.
     * @return int the id of their group, 0 if there is none.
     */
    public static function join(int $courseid, stdClass $user): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/group/lib.php');

        $coursecontext = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$coursecontext) {
            return 0;
        }
        if (!is_enrolled($coursecontext, $user, '', true)) {
            $studentroles = get_archetype_roles('student');
            $studentrole = reset($studentroles);
            if ($studentrole) {
                central_forum::enrol_manually([$courseid], [$user->id], $studentrole->id);
            }
        }

        $groupname = self::get_name($user);
        $group = $DB->get_record('groups', ['courseid' => $courseid, 'name' => $groupname]);
        if (empty($group->id)) {
            $group = (object) [
                'courseid' => $courseid,
                'name' => $groupname,
                'description' => '',
                'descriptionformat' => FORMAT_HTML,
                'timecreated' => time(),
                'timemodified' => time(),
            ];
            $group->id = groups_create_group($group, false);
        }
        if (empty($group->id)) {
            return 0;
        }
        groups_add_member($group->id, $user);
        return (int) $group->id;
    }
}
