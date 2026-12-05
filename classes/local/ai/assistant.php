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
 * The AI assistant: answers support requests in support forums.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use context_module;
use core_user;
use local_ai_helpdesk\local\issue\closed_prefix;
use local_ai_helpdesk\local\issue\issue_manager;
use local_ai_helpdesk\local\knowledge\query;
use local_ai_helpdesk\local\knowledge\result;
use local_ai_helpdesk\local\knowledge\search_service;
use local_ai_helpdesk\local\supporter\course_support;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\local\supportforum\registry;
use local_ai_helpdesk\task\generate_ai_reply;
use moodle_url;
use stdClass;

/**
 * The AI assistant: answers support requests in support forums (setting aimode).
 *
 * When the person who asked posts in a support forum, a reply is queued and written in the background
 * (task generate_ai_reply). In review mode it waits for a supporter, who posts it, changed or not, or
 * discards it. In automatic mode it is posted right away if the AI says it answers the request; otherwise
 * it waits for review as well. Replies are posted by the AI assistant account, see agent_user.
 *
 * The assistant answers only the person who asked, and only as long as nobody of the support team has
 * answered in the discussion: once a person took over, the conversation is theirs.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assistant {
    /** @var int the assistant is off. */
    const MODE_OFF = 0;

    /** @var int every reply waits for review. */
    const MODE_REVIEW = 1;

    /** @var int replies the AI is confident about are posted right away. */
    const MODE_AUTO = 2;

    /** @var int how many replies the assistant posts in one discussion at most, by default. */
    const DEFAULT_MAX_REPLIES = 3;

    /** @var string the table of the replies. */
    const TABLE = 'local_ai_helpdesk_aireplies';

    /**
     * The mode the assistant works in.
     *
     * @return int one of the MODE_ constants.
     */
    public static function get_mode(): int {
        $mode = (int) get_config('local_ai_helpdesk', 'aimode');
        return in_array($mode, [self::MODE_REVIEW, self::MODE_AUTO], true) ? $mode : self::MODE_OFF;
    }

    /**
     * Whether the assistant is on.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return self::get_mode() !== self::MODE_OFF;
    }

    /**
     * React to a new discussion or post in a forum.
     *
     * @param \core\event\base $event discussion_created or post_created of mod_forum.
     * @return void
     */
    public static function observe(\core\event\base $event): void {
        global $DB;
        if (!self::is_enabled() || issue_manager::$automaticpost) {
            return;
        }
        if ($event instanceof \mod_forum\event\discussion_created) {
            $post = $DB->get_record('forum_posts', ['discussion' => $event->objectid, 'parent' => 0]);
        } else {
            $post = $DB->get_record('forum_posts', ['id' => $event->objectid]);
        }
        if (!$post || !registry::is_supportforum((int) ($event->other['forumid'] ?? 0))) {
            return;
        }
        $discussion = $DB->get_record('forum_discussions', ['id' => $post->discussion], '*', MUST_EXIST);

        if (agent_user::is_agent((int) $post->userid)) {
            return;
        }
        if ((int) $post->userid !== (int) $discussion->userid) {
            // Somebody of the support team answered: what the assistant had for the person does not fit any more.
            self::outdate($discussion->id);
            return;
        }
        if (self::should_answer($post, $discussion)) {
            self::queue($post, $discussion);
        }
    }

    /**
     * Whether the assistant answers a post of the person who asked.
     *
     * @param stdClass $post
     * @param stdClass $discussion
     * @return bool
     */
    public static function should_answer(stdClass $post, stdClass $discussion): bool {
        global $DB;
        if (!self::is_enabled() || (int) $post->userid !== (int) $discussion->userid || !empty($post->privatereplyto)) {
            return false;
        }
        if (closed_prefix::is_closed((string) $discussion->name)) {
            return false;
        }
        // Once somebody of the support team answered, the conversation is theirs.
        $others = $DB->get_fieldset_select(
            'forum_posts',
            'DISTINCT userid',
            'discussion = :discussion AND userid <> :author AND deleted = 0',
            ['discussion' => $discussion->id, 'author' => $discussion->userid]
        );
        foreach ($others as $userid) {
            if (!agent_user::is_agent((int) $userid)) {
                return false;
            }
        }
        $max = get_config('local_ai_helpdesk', 'aimaxreplies');
        $max = $max === false ? self::DEFAULT_MAX_REPLIES : (int) $max;
        $posted = $DB->count_records(self::TABLE, ['discussionid' => $discussion->id, 'status' => reply_status::POSTED]);
        return $posted < $max;
    }

    /**
     * Queue a reply to a post of the person who asked.
     *
     * @param stdClass $post
     * @param stdClass $discussion
     * @return int the id of the reply.
     */
    public static function queue(stdClass $post, stdClass $discussion): int {
        global $DB;
        // The person asked again: only the latest question is answered, with everything before it.
        self::outdate($discussion->id);
        $now = time();
        $replyid = $DB->insert_record(self::TABLE, (object) [
            'discussionid' => $discussion->id,
            'postid' => $post->id,
            'userid' => $post->userid,
            'status' => reply_status::QUEUED,
            'confident' => 0,
            'engine' => '',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $task = new generate_ai_reply();
        $task->set_custom_data(['replyid' => $replyid]);
        // The knowledge is searched with the permissions of the person who asked, see process().
        $task->set_userid((int) $post->userid);
        \core\task\manager::queue_adhoc_task($task);
        return $replyid;
    }

    /**
     * Mark the replies of a discussion that are not posted yet as outdated.
     *
     * @param int $discussionid
     * @return void
     */
    public static function outdate(int $discussionid): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal([reply_status::QUEUED, reply_status::PENDING], SQL_PARAMS_NAMED);
        $params['discussionid'] = $discussionid;
        $params['outdated'] = reply_status::OUTDATED;
        $params['now'] = time();
        $DB->execute(
            'UPDATE {' . self::TABLE . '} SET status = :outdated, timemodified = :now
              WHERE discussionid = :discussionid AND status ' . $insql,
            $params
        );
    }

    /**
     * Write a queued reply. Runs in the task generate_ai_reply, as the person who asked.
     *
     * @param int $replyid
     * @return void
     */
    public static function process(int $replyid): void {
        global $DB;
        $reply = $DB->get_record(self::TABLE, ['id' => $replyid]);
        if (!$reply || (int) $reply->status !== reply_status::QUEUED) {
            // Outdated in the meantime, or written already.
            return;
        }
        $request = request::from_post((int) $reply->postid);
        if (!$request || !self::should_answer($request->post, $request->discussion)) {
            self::set_status($reply, reply_status::OUTDATED);
            return;
        }

        $engine = engine_factory::get((int) $reply->id);
        try {
            if (!$engine->is_available()) {
                throw new \moodle_exception('aireply:noengine', 'local_ai_helpdesk');
            }
            $text = trim($request->get_subject() . ' ' . $request->get_text());
            // Links to searches are for people; the AI gets content only.
            $request->knowledge = (new search_service(null, []))->search(new query($text));
            $suggestion = $engine->generate($request);
        } catch (\Throwable $e) {
            $reply->engine = $engine->get_name();
            $reply->error = $e->getMessage();
            self::set_status($reply, reply_status::FAILED);
            return;
        }

        $reply->engine = $engine->get_name();
        $reply->message = $suggestion->reply;
        $reply->confident = $suggestion->confident ? 1 : 0;
        $reply->sources = json_encode(array_map(fn(result $r): array => $r->to_array(), $request->knowledge));

        // The person may have asked again or got an answer while the AI was writing.
        if ((int) $DB->get_field(self::TABLE, 'status', ['id' => $reply->id]) !== reply_status::QUEUED) {
            self::set_status($reply, reply_status::OUTDATED);
            return;
        }
        if (self::get_mode() === self::MODE_AUTO && $suggestion->confident) {
            self::post($reply, $suggestion->reply, 0);
            return;
        }
        self::set_status($reply, reply_status::PENDING);
        self::notify_reviewers($reply, $request);
    }

    /**
     * Post a reply in the discussion, in the name of the AI assistant.
     *
     * @param stdClass $reply a record of local_ai_helpdesk_aireplies.
     * @param string $text the reply to post, Markdown: as the AI wrote it or as a supporter changed it.
     * @param int $reviewerid the supporter who posts it, 0 if it is posted without review.
     * @return int the id of the new post.
     */
    public static function post(stdClass $reply, string $text, int $reviewerid): int {
        global $DB;
        $discussion = $DB->get_record('forum_discussions', ['id' => $reply->discussionid], '*', MUST_EXIST);
        if ($reviewerid) {
            $reviewer = core_user::get_user($reviewerid, '*', MUST_EXIST);
            $footer = get_string('aireply:footer:reviewed', 'local_ai_helpdesk', fullname($reviewer));
        } else {
            $footer = get_string('aireply:footer:auto', 'local_ai_helpdesk');
        }
        $html = markdown_to_html($text) . '<p class="local_ai_helpdesk-aifooter"><em>' . s($footer) . '</em></p>';

        $postid = issue_manager::add_reply(
            (int) $discussion->id,
            (int) $reply->postid,
            (int) agent_user::get()->id,
            $html,
            issue_manager::reply_subject($DB->get_field('forum_posts', 'subject', ['id' => $reply->postid]) ?: $discussion->name)
        );

        $reply->message = $text;
        $reply->replypostid = $postid;
        $reply->reviewerid = $reviewerid;
        $reply->timereviewed = $reviewerid ? time() : 0;
        self::set_status($reply, reply_status::POSTED);
        return $postid;
    }

    /**
     * Discard a reply that waits for review.
     *
     * @param stdClass $reply a record of local_ai_helpdesk_aireplies.
     * @param int $reviewerid the supporter who discards it.
     * @return void
     */
    public static function discard(stdClass $reply, int $reviewerid): void {
        $reply->reviewerid = $reviewerid;
        $reply->timereviewed = time();
        self::set_status($reply, reply_status::DISCARDED);
    }

    /**
     * Whether a user may post or discard the replies to a request in a support forum.
     *
     * The first level support of the course and the platform team may, and whoever has the capability
     * local/ai_helpdesk:reviewaireplies in the forum.
     *
     * @param stdClass $reply a record of local_ai_helpdesk_aireplies.
     * @param int $userid 0 for the current user.
     * @return bool
     */
    public static function can_review(stdClass $reply, int $userid = 0): bool {
        global $USER;
        $context = self::get_context($reply);
        if (!$context) {
            return false;
        }
        $userid = $userid ?: (int) $USER->id;
        $courseid = (int) $context->get_course_context()->instanceid;
        return course_support::is_member($userid, $courseid)
            || platform_team::is_member($userid)
            || has_capability('local/ai_helpdesk:reviewaireplies', $context, $userid);
    }

    /**
     * The context of the support forum of a reply.
     *
     * @param stdClass $reply a record of local_ai_helpdesk_aireplies.
     * @return context_module|null null if the forum is gone.
     */
    public static function get_context(stdClass $reply): ?context_module {
        global $DB;
        $discussion = $DB->get_record('forum_discussions', ['id' => $reply->discussionid]);
        $cm = $discussion ? get_coursemodule_from_instance('forum', $discussion->forum, $discussion->course) : null;
        return $cm ? context_module::instance($cm->id) : null;
    }

    /**
     * The replies that wait for review and that a user may review.
     *
     * @param int $userid 0 for the current user.
     * @return stdClass[] records of local_ai_helpdesk_aireplies, oldest first.
     */
    public static function get_pending_for_user(int $userid = 0): array {
        global $DB;
        $pending = $DB->get_records(self::TABLE, ['status' => reply_status::PENDING], 'timecreated ASC, id ASC');
        // Replies superseded in the same discussion share the answer.
        $allowed = [];
        return array_filter($pending, function (stdClass $reply) use ($userid, &$allowed): bool {
            return $allowed[$reply->discussionid] ??= self::can_review($reply, $userid);
        });
    }

    /**
     * How many replies wait for the review of the current user, for the button in the navigation bar.
     *
     * It is asked on every page, so the cheap checks come first: replies waiting at all, and the user
     * being a supporter or an admin. The permission in each forum is checked last.
     *
     * @return int
     */
    public static function count_pending_for_current_user(): int {
        global $DB, $USER;
        if (!isloggedin() || isguestuser()) {
            return 0;
        }
        if (!$DB->record_exists(self::TABLE, ['status' => reply_status::PENDING])) {
            return 0;
        }
        if (!is_siteadmin() && !$DB->record_exists('local_ai_helpdesk_supporters', ['userid' => $USER->id])) {
            return 0;
        }
        return count(self::get_pending_for_user());
    }

    /**
     * Tell the supporters responsible for a request that a reply waits for their review.
     *
     * The first level support of the course, the supporter of a forwarded issue, or, if neither exists,
     * the platform team; each only if they may review replies in the forum.
     *
     * @param stdClass $reply a record of local_ai_helpdesk_aireplies.
     * @param request $request
     * @return void
     */
    protected static function notify_reviewers(stdClass $reply, request $request): void {
        global $DB;
        $userids = array_map(
            fn(stdClass $member): int => (int) $member->userid,
            course_support::get_members((int) $request->course->id)
        );
        $issue = $DB->get_record('local_ai_helpdesk_issues', ['discussionid' => $request->discussion->id]);
        if (!empty($issue->currentsupporter)) {
            $userids[] = (int) $issue->currentsupporter;
        }
        if (!$userids) {
            $userids = array_map(fn(stdClass $member): int => (int) $member->userid, platform_team::get_members(true, true));
        }

        $url = new moodle_url('/local/ai_helpdesk/aireply.php', ['id' => $reply->id]);
        $subject = $request->get_subject();
        foreach (array_unique($userids) as $userid) {
            $user = core_user::get_user($userid);
            if (!$user || $user->deleted || !self::can_review($reply, $userid)) {
                continue;
            }
            // Each reviewer gets the message in their own language.
            $previouslang = force_current_language($user->lang);
            try {
                $message = new \core\message\message();
                $message->component = 'local_ai_helpdesk';
                $message->name = 'aireply';
                $message->userfrom = core_user::get_noreply_user();
                $message->userto = $user;
                $message->subject = get_string('aireply:notification:subject', 'local_ai_helpdesk', $subject);
                $message->fullmessage = get_string('aireply:notification:body', 'local_ai_helpdesk', (object) [
                    'subject' => $subject,
                    'url' => $url->out(false),
                ]);
                $message->fullmessageformat = FORMAT_PLAIN;
                $message->fullmessagehtml = '';
                $message->smallmessage = $message->subject;
                $message->notification = 1;
                $message->contexturl = $url->out(false);
                $message->contexturlname = get_string('aireply:review', 'local_ai_helpdesk');
                $message->courseid = $request->course->id;
            } finally {
                force_current_language($previouslang);
            }
            message_send($message);
        }
    }

    /**
     * Store a reply with a new status.
     *
     * @param stdClass $reply a record of local_ai_helpdesk_aireplies.
     * @param int $status one of the constants of reply_status.
     * @return void
     */
    protected static function set_status(stdClass $reply, int $status): void {
        global $DB;
        $reply->status = $status;
        $reply->timemodified = time();
        $DB->update_record(self::TABLE, $reply);
    }
}
