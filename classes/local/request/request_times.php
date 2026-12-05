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
 * When support requests were filed, answered, forwarded and closed.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\request;

use local_ai_helpdesk\local\issue\issue_manager;
use local_ai_helpdesk\local\supportforum\registry;
use stdClass;

/**
 * When support requests were filed, answered, forwarded and closed.
 *
 * Every discussion in a support forum is a request and has a row in local_ai_helpdesk_requests, whether
 * it stays with the support of its course or goes to the platform team as an issue. The times are kept
 * there because they cannot be read from the forum afterwards: the posts the helpdesk writes itself (an
 * issue was assigned or closed) look like answers of the person who caused them.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_times {
    /** @var string the table. */
    const TABLE = 'local_ai_helpdesk_requests';

    /**
     * Record a new request or the first answer to one.
     *
     * Observes discussion_created and post_created of mod_forum.
     *
     * @param \core\event\base $event
     * @return void
     */
    public static function observe(\core\event\base $event): void {
        global $DB;

        $forumid = (int) ($event->other['forumid'] ?? 0);
        if (!$forumid || !registry::is_supportforum($forumid)) {
            return;
        }
        if ($event instanceof \mod_forum\event\discussion_created) {
            self::get((int) $event->objectid);
            return;
        }

        $post = $DB->get_record('forum_posts', ['id' => $event->objectid]);
        if (!$post) {
            return;
        }
        $request = self::get((int) $post->discussion);
        if ($request === null || $request->firstreplyid || empty($post->parent) || issue_manager::$automaticpost) {
            return;
        }
        // Follow-ups of the person who asked are no answer.
        $discussion = $DB->get_record('forum_discussions', ['id' => $post->discussion], 'id, userid', MUST_EXIST);
        if ((int) $post->userid === (int) $discussion->userid) {
            return;
        }
        $DB->update_record(self::TABLE, (object) [
            'id' => $request->id,
            'firstreplyid' => $post->id,
            'timefirstreply' => $post->created,
        ]);
    }

    /**
     * The times of a request, recorded now if they are not yet.
     *
     * @param int $discussionid
     * @return stdClass|null null if the discussion does not exist.
     */
    public static function get(int $discussionid): ?stdClass {
        global $DB;

        $request = $DB->get_record(self::TABLE, ['discussionid' => $discussionid]);
        if ($request) {
            return $request;
        }
        $created = $DB->get_field_sql(
            'SELECT MIN(created) FROM {forum_posts} WHERE discussion = :discussionid',
            ['discussionid' => $discussionid]
        );
        if (!$created) {
            return null;
        }
        $request = (object) [
            'discussionid' => $discussionid,
            'firstreplyid' => 0,
            'timefirstreply' => 0,
            'timeforwarded' => 0,
            'timeclosed' => 0,
            'timecreated' => (int) $created,
        ];
        $request->id = $DB->insert_record(self::TABLE, $request);
        return $request;
    }

    /**
     * The request went to the platform team. Only the first time counts.
     *
     * @param int $discussionid
     * @return void
     */
    public static function forwarded(int $discussionid): void {
        global $DB;
        $request = self::get($discussionid);
        if ($request !== null && !$request->timeforwarded) {
            $DB->set_field(self::TABLE, 'timeforwarded', time(), ['id' => $request->id]);
        }
    }

    /**
     * The issue was closed.
     *
     * @param int $discussionid
     * @return void
     */
    public static function closed(int $discussionid): void {
        global $DB;
        $request = self::get($discussionid);
        if ($request !== null) {
            $DB->set_field(self::TABLE, 'timeclosed', time(), ['id' => $request->id]);
        }
    }

    /**
     * The issue is open again, so it has no time of closing.
     *
     * @param int $discussionid
     * @return void
     */
    public static function reopened(int $discussionid): void {
        global $DB;
        $DB->set_field(self::TABLE, 'timeclosed', 0, ['discussionid' => $discussionid]);
    }

    /**
     * Forget a request whose discussion was deleted.
     *
     * @param int $discussionid
     * @return void
     */
    public static function delete(int $discussionid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['discussionid' => $discussionid]);
    }

    /**
     * Forget the requests of a forum that is no support forum any more.
     *
     * @param int $forumid
     * @return void
     */
    public static function delete_for_forum(int $forumid): void {
        global $DB;
        $DB->delete_records_select(
            self::TABLE,
            'discussionid IN (SELECT id FROM {forum_discussions} WHERE forum = :forumid)',
            ['forumid' => $forumid]
        );
    }

    /**
     * Record the requests that were filed before their times were kept.
     *
     * Used when the plugin is upgraded, a forum becomes a support forum and requests are taken over from
     * local_edusupport. The times are read from the forum and the issue, as well as they can be: the first
     * post of somebody other than the person who asked is taken as the first answer, even if the helpdesk
     * wrote it, an issue counts as forwarded when it was created and a closed issue as closed when it was
     * last changed.
     *
     * @param int $forumid only the requests of this forum, 0 for all support forums.
     * @return int how many requests were recorded.
     */
    public static function backfill(int $forumid = 0): int {
        global $DB;

        $params = ['closed' => \local_ai_helpdesk\local\issue\status::CLOSED];
        $forumsql = '';
        if ($forumid) {
            $forumsql = 'AND d.forum = :forumid';
            $params['forumid'] = $forumid;
        }
        $sql = "SELECT d.id AS discussionid,
                       (SELECT MIN(p.created) FROM {forum_posts} p WHERE p.discussion = d.id) AS timecreated,
                       (SELECT MIN(p.id) FROM {forum_posts} p
                         WHERE p.discussion = d.id AND p.parent <> 0 AND p.userid <> d.userid) AS firstreplyid,
                       i.timecreated AS timeforwarded,
                       CASE WHEN i.status = :closed THEN i.timemodified ELSE 0 END AS timeclosed
                  FROM {forum_discussions} d
                  JOIN {local_ai_helpdesk} s ON s.forumid = d.forum
             LEFT JOIN {local_ai_helpdesk_issues} i ON i.discussionid = d.id
             LEFT JOIN {" . self::TABLE . "} r ON r.discussionid = d.id
                 WHERE r.id IS NULL $forumsql
              ORDER BY d.id";
        $count = 0;
        $rows = $DB->get_recordset_sql($sql, $params);
        foreach ($rows as $row) {
            if (!$row->timecreated) {
                continue;
            }
            $firstreplyid = (int) $row->firstreplyid;
            $DB->insert_record(self::TABLE, (object) [
                'discussionid' => $row->discussionid,
                'firstreplyid' => $firstreplyid,
                'timefirstreply' => $firstreplyid ? (int) $DB->get_field('forum_posts', 'created', ['id' => $firstreplyid]) : 0,
                'timeforwarded' => (int) $row->timeforwarded,
                'timeclosed' => (int) $row->timeclosed,
                'timecreated' => (int) $row->timecreated,
            ]);
            $count++;
        }
        $rows->close();
        return $count;
    }
}
