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
 * Data generator for local_ai_helpdesk.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ai_helpdesk\local\issue\issue_manager;
use local_ai_helpdesk\local\request\request_times;
use local_ai_helpdesk\local\issue\status;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\local\supportforum\category_forum;
use local_ai_helpdesk\local\supportforum\registry;

/**
 * Data generator for local_ai_helpdesk.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_ai_helpdesk_generator extends component_generator_base {
    /**
     * Turn an existing forum into a support forum.
     *
     * @param array $record needs a forumid, may carry a central flag and the servedcategory it serves.
     * @return stdClass the local_ai_helpdesk record.
     */
    public function create_supportforum(array $record = []): stdClass {
        global $DB;

        $record = (object) $record;
        if (empty($record->forumid)) {
            throw new coding_exception('A support forum needs a forumid.');
        }

        $supportforum = registry::enable($record->forumid);
        if (empty($supportforum->id)) {
            throw new coding_exception('Forum ' . $record->forumid . ' could not be made a support forum.');
        }
        if (!empty($record->central)) {
            set_config('centralforum', $record->forumid, 'local_ai_helpdesk');
        }
        if (!empty($record->servedcategory)) {
            if (!category_forum::set((int) $record->servedcategory, (int) $record->forumid)) {
                throw new coding_exception('Forum ' . $record->forumid . ' cannot serve category ' . $record->servedcategory . '.');
            }
        }

        return $DB->get_record('local_ai_helpdesk', ['id' => $supportforum->id], '*', MUST_EXIST);
    }

    /**
     * Add a user to the support team.
     *
     * Without a courseid the user joins the platform wide team, which is the second level.
     * Pass a real courseid to make somebody first level support of that course.
     *
     * @param array $record needs a userid.
     * @return stdClass the local_ai_helpdesk_supporters record.
     */
    public function create_supporter(array $record = []): stdClass {
        global $DB;

        $record = (object) $record;
        if (empty($record->userid)) {
            throw new coding_exception('A supporter needs a userid.');
        }

        $supporter = (object) [
            'courseid' => $record->courseid ?? platform_team::COURSE_ID,
            'userid' => $record->userid,
            'supportlevel' => $record->supportlevel ?? '',
            'holidaymode' => $record->holidaymode ?? 0,
            'autoassign' => $record->autoassign ?? 1,
        ];
        $supporter->id = $DB->insert_record('local_ai_helpdesk_supporters', $supporter);

        // Supporters hold a role in every support forum, so bring those assignments up to date.
        registry::sync_roles();

        return $supporter;
    }

    /**
     * Create a support issue together with the forum discussion behind it.
     *
     * @param array $record needs a forumid, may carry userid, subject,
     *                                    description, status, priority and currentsupporter.
     * @return stdClass the local_ai_helpdesk_issues record, with a discussionid.
     */
    public function create_issue(array $record = []): stdClass {
        global $DB, $USER;

        $record = (object) $record;
        if (empty($record->forumid)) {
            throw new coding_exception('An issue needs a forumid.');
        }

        $forum = $DB->get_record('forum', ['id' => $record->forumid], '*', MUST_EXIST);
        $discussion = $this->datagenerator->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $forum->course,
            'forum' => $forum->id,
            'userid' => $record->userid ?? $USER->id,
            'name' => $record->subject ?? 'Test issue',
            'message' => $record->description ?? 'Test issue description',
        ]);

        $issue = issue_manager::get($discussion->id, true);
        $issue->currentsupporter = $record->currentsupporter ?? 0;
        $issue->priority = $record->priority ?? 1;
        $issue->status = $record->status ?? status::NOT_STARTED;
        $issue->timemodified = time();
        $DB->update_record('local_ai_helpdesk_issues', $issue);
        // An issue is a request that went to the platform team.
        request_times::forwarded($discussion->id);

        return $DB->get_record('local_ai_helpdesk_issues', ['id' => $issue->id], '*', MUST_EXIST);
    }
}
