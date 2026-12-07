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
 * The platform support team: second and third level support of the whole site.
 *
 * @package    local_ai_helpdesk
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\supporter;

use local_ai_helpdesk\event\supportuser_added;
use local_ai_helpdesk\event\supportuser_changed;
use local_ai_helpdesk\event\supportuser_deleted;
use local_ai_helpdesk\local\supportforum\registry;

/**
 * The platform support team: second and third level support of the whole site.
 *
 * @package    local_ai_helpdesk
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class platform_team {
    /** @var int Course id standing for the site wide support team rather than a single course. */
    const COURSE_ID = 1;

    /**
     * Check whether a user may look at the issue list and act on the issues in it.
     *
     * The navigation button leading to issues.php and the page itself both ask this, so that
     * nobody is offered a page they are then refused. Site admins are included: they used to
     * see the button without being let in, unless they had also been added to the platform team.
     *
     * @param int $userid check a particular user, or the current one.
     * @return bool
     */
    public static function can_view_issues(int $userid = 0): bool {
        global $USER;

        $userid = empty($userid) ? $USER->id : $userid;

        return \is_siteadmin($userid) || self::is_member($userid);
    }

    /**
     * Get the platform wide support team, which is the second level.
     *
     * Note that supportlevel is a free text label people fill in as they please. It groups
     * the team in the assignment dialogue and carries no meaning for the code.
     *
     * @param bool $assignableonly only those escalation may pick automatically.
     * @param bool $availableonly leave out whoever is on holiday right now.
     * @return array of supporter records, keyed by row id.
     */
    public static function get_members(bool $assignableonly = false, bool $availableonly = false): array {
        global $DB;

        $wheres = ['courseid = :courseid'];
        $params = ['courseid' => self::COURSE_ID];

        if ($assignableonly) {
            $wheres[] = 'autoassign = 1';
        }
        if ($availableonly) {
            $wheres[] = 'holidaymode < :now';
            $params['now'] = time();
        }

        return $DB->get_records_select('local_ai_helpdesk_supporters', implode(' AND ', $wheres), $params);
    }

    /**
     * Whether the area of a member reads like the name of a support level.
     *
     * The area makes somebody 3rd level support for that area. People who take it for the level of the person
     * enter "1st level" or "2nd level", which puts the person in the wrong level without anybody noticing.
     *
     * @param string $area the free text label of a member.
     * @return bool
     */
    public static function looks_like_level(string $area): bool {
        $ordinal = '(?:[123]\\.?|1st|2nd|3rd|first|second|third|erste[nrs]?|zweite[nrs]?|dritte[nrs]?)';
        $level = '(?:level|stufe|ebene|line)';
        return (bool) preg_match("/\\b{$ordinal}[\\s-]*{$level}|{$level}[\\s-]*[123]\\b/iu", $area);
    }

    /**
     * Check whether a user belongs to the platform wide support team.
     *
     * @param int $userid check a particular user, or the current one.
     * @return bool
     */
    public static function is_member(int $userid = 0): bool {
        global $DB, $USER;

        $userid = empty($userid) ? $USER->id : $userid;

        return $DB->record_exists('local_ai_helpdesk_supporters', [
            'userid' => $userid,
            'courseid' => self::COURSE_ID,
        ]);
    }

    /**
     * Add somebody to the team.
     *
     * Somebody without a label who joins gets the issues nobody is responsible for to watch.
     *
     * @param int $userid
     * @param string $supportlevel the free text label, see get_members().
     * @param bool $autoassign whether escalation may assign the person automatically.
     * @return int|null the id of the new row, null if the person is in the team already.
     */
    public static function add(int $userid, string $supportlevel = '', bool $autoassign = true): ?int {
        global $DB;

        if (self::is_member($userid)) {
            return null;
        }
        $id = (int) $DB->insert_record('local_ai_helpdesk_supporters', [
            'courseid' => self::COURSE_ID,
            'userid' => $userid,
            'supportlevel' => $supportlevel,
            'autoassign' => (int) $autoassign,
        ]);
        supportuser_added::create([
            'objectid' => $id,
            'context' => \context_system::instance(),
            'relateduserid' => $userid,
            'other' => ['supportuserid' => $userid, 'supportlevel' => $supportlevel],
        ])->trigger();
        registry::sync_roles();
        if ($supportlevel === '') {
            self::subscribe_to_unassigned($userid);
        }
        return $id;
    }

    /**
     * Change the label of a member and whether escalation may assign them.
     *
     * @param int $id the row of the member.
     * @param string $supportlevel
     * @param bool $autoassign
     * @return bool false if the row is no member of the team.
     */
    public static function update(int $id, string $supportlevel, bool $autoassign): bool {
        global $DB;

        $record = $DB->get_record('local_ai_helpdesk_supporters', ['id' => $id, 'courseid' => self::COURSE_ID]);
        if (!$record) {
            return false;
        }
        $DB->update_record('local_ai_helpdesk_supporters', [
            'id' => $id,
            'supportlevel' => $supportlevel,
            'autoassign' => (int) $autoassign,
        ]);
        supportuser_changed::create([
            'objectid' => $id,
            'context' => \context_system::instance(),
            'relateduserid' => $record->userid,
            'other' => [
                'oldsupportuserid' => $record->userid,
                'newsupportuserid' => $record->userid,
                'oldsupportlevel' => $record->supportlevel,
                'newsupportlevel' => $supportlevel,
            ],
        ])->trigger();
        return true;
    }

    /**
     * Take somebody out of the team.
     *
     * Somebody who supports no course either is unsubscribed from all issues.
     *
     * @param int $id the row of the member.
     * @return bool false if the row is no member of the team.
     */
    public static function remove(int $id): bool {
        global $DB;

        $record = $DB->get_record('local_ai_helpdesk_supporters', ['id' => $id, 'courseid' => self::COURSE_ID]);
        if (!$record) {
            return false;
        }
        $DB->delete_records('local_ai_helpdesk_supporters', ['id' => $id]);
        supportuser_deleted::create([
            'objectid' => $id,
            'context' => \context_system::instance(),
            'relateduserid' => $record->userid,
            'other' => ['supportuserid' => $record->userid, 'supportlevel' => $record->supportlevel],
        ])->trigger();
        registry::sync_roles();
        if (!$DB->record_exists('local_ai_helpdesk_supporters', ['userid' => $record->userid])) {
            $DB->delete_records('local_ai_helpdesk_subscr', ['userid' => $record->userid]);
        }
        return true;
    }

    /**
     * Subscribe somebody to the issues nobody is responsible for.
     *
     * @param int $userid
     * @return void
     */
    protected static function subscribe_to_unassigned(int $userid): void {
        global $DB;

        $issues = $DB->get_recordset('local_ai_helpdesk_issues', ['currentsupporter' => 0], '', 'id, discussionid');
        foreach ($issues as $issue) {
            if (!$DB->record_exists('local_ai_helpdesk_subscr', ['issueid' => $issue->id, 'userid' => $userid])) {
                $DB->insert_record('local_ai_helpdesk_subscr', [
                    'issueid' => $issue->id,
                    'discussionid' => $issue->discussionid,
                    'userid' => $userid,
                ]);
            }
        }
        $issues->close();
    }
}
