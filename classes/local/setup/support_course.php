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
 * Creates a course with a forum that takes the requests of everybody.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\setup;

use local_ai_helpdesk\local\supportforum\registry;
use stdClass;

/**
 * Creates a course with a forum that takes the requests of everybody, and repairs its group mode.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class support_course {
    /** @var string The short name of the course, numbered if it is taken. */
    private const SHORTNAME = 'helpdesk';

    /**
     * Create the course and its forum and make the forum the central support forum.
     *
     * The course forces separate groups, so every person who files a request sees only their own: the
     * helpdesk puts each of them in a group of their own when they file their first request, and enrols
     * them as students then. Nobody is enrolled now.
     *
     * @return stdClass the forum, with the id of its course module as cmid.
     */
    public static function create(): stdClass {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        $course = create_course((object) [
            'category' => \core_course_category::get_default()->id,
            'fullname' => get_string('setup:supportcourse:name', 'local_ai_helpdesk'),
            'shortname' => self::get_free_shortname(),
            'summary' => get_string('setup:supportcourse:summary', 'local_ai_helpdesk'),
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => 0,
            'visible' => 1,
            'groupmode' => SEPARATEGROUPS,
            'groupmodeforce' => 1,
        ]);

        $moduleinfo = create_module((object) [
            'modulename' => 'forum',
            'course' => $course->id,
            'section' => 0,
            'visible' => 1,
            'name' => get_string('setup:supportforum:name', 'local_ai_helpdesk'),
            'introeditor' => [
                'text' => get_string('setup:supportforum:intro', 'local_ai_helpdesk'),
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ],
            'type' => 'general',
            'assessed' => 0,
            'scale' => 0,
            'grade_forum' => 0,
            'forcesubscribe' => FORUM_CHOOSESUBSCRIBE,
            'groupmode' => SEPARATEGROUPS,
            'cmidnumber' => '',
        ]);

        registry::enable((int) $moduleinfo->instance);
        registry::enable_central((int) $moduleinfo->instance);

        $forum = $DB->get_record('forum', ['id' => $moduleinfo->instance], '*', MUST_EXIST);
        $forum->cmid = (int) $moduleinfo->coursemodule;
        return $forum;
    }

    /**
     * Put the central support forum into separate groups, so that nobody reads the requests of others.
     *
     * @return bool false if there is no central support forum.
     */
    public static function separate_central_forum(): bool {
        $centralforumid = (int) get_config('local_ai_helpdesk', 'centralforum');
        if (!$centralforumid || !registry::is_supportforum($centralforumid)) {
            return false;
        }
        return self::separate_forum($centralforumid);
    }

    /**
     * Put a forum into separate groups, so that nobody reads the requests of others.
     *
     * @param int $forumid
     * @return bool false if the forum does not exist.
     */
    public static function separate_forum(int $forumid): bool {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');

        $cm = get_coursemodule_from_instance('forum', $forumid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            return false;
        }
        $course = get_course($cm->course);
        if (!empty($course->groupmodeforce) && $course->groupmode != SEPARATEGROUPS) {
            // A group mode the course forces wins over that of the forum.
            $DB->set_field('course', 'groupmode', SEPARATEGROUPS, ['id' => $course->id]);
        }
        self::set_groupmode((int) $cm->id, (int) $course->id, SEPARATEGROUPS);
        rebuild_course_cache($course->id, true);
        return true;
    }

    /**
     * Set the group mode of a course module.
     *
     * Moodle 5.2 replaced set_coursemodule_groupmode() by the course format actions; Moodle 4.5 to 5.1 have only the
     * function.
     *
     * @param int $cmid
     * @param int $courseid the course of the module.
     * @param int $groupmode NOGROUPS, SEPARATEGROUPS or VISIBLEGROUPS.
     * @return void
     */
    public static function set_groupmode(int $cmid, int $courseid, int $groupmode): void {
        if (method_exists(\core_courseformat\local\cmactions::class, 'set_groupmode')) {
            \core_courseformat\formatactions::cm($courseid)->set_groupmode($cmid, $groupmode);
            return;
        }
        set_coursemodule_groupmode($cmid, $groupmode);
    }

    /**
     * A short name nobody has taken yet.
     *
     * @return string
     */
    private static function get_free_shortname(): string {
        global $DB;
        $shortname = self::SHORTNAME;
        for ($number = 2; $DB->record_exists('course', ['shortname' => $shortname]); $number++) {
            $shortname = self::SHORTNAME . '-' . $number;
        }
        return $shortname;
    }
}
