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
 * A support request as the AI assistant gets it.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use context_module;
use core_text;
use local_ai_helpdesk\local\knowledge\course_source;
use local_ai_helpdesk\local\knowledge\result;
use stdClass;

/**
 * A support request as the AI assistant gets it: the post to answer, the conversation before it and the
 * knowledge found for it.
 *
 * Names and other details of the people are left out. Only what they wrote is passed on.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request {
    /** @var string role of a post by the person who asked. */
    const ROLE_PERSON = 'person';

    /** @var string role of a post by somebody of the support team. */
    const ROLE_SUPPORT = 'support';

    /** @var string role of a post by the AI assistant. */
    const ROLE_ASSISTANT = 'assistant';

    /** @var int the most posts of the conversation passed on, the latest ones. */
    const MAX_POSTS = 10;

    /** @var int the longest text of one post passed on, in characters. */
    const MAX_POST_LENGTH = 3000;

    /** @var stdClass the post to answer. */
    public readonly stdClass $post;

    /** @var stdClass the discussion of the request. */
    public readonly stdClass $discussion;

    /** @var stdClass the support forum. */
    public readonly stdClass $forum;

    /** @var stdClass the course of the support forum. */
    public readonly stdClass $course;

    /** @var context_module the context of the support forum. */
    public readonly context_module $context;

    /** @var array[] the conversation up to the post to answer, oldest first: each with role and text. */
    public readonly array $history;

    /** @var result[] knowledge that may answer the request, found with the permissions of the person. */
    public array $knowledge = [];

    /**
     * Collect a request.
     *
     * @param stdClass $post the post to answer.
     * @param stdClass $discussion
     * @param stdClass $forum
     * @param stdClass $course
     * @param context_module $context
     */
    public function __construct(stdClass $post, stdClass $discussion, stdClass $forum, stdClass $course, context_module $context) {
        $this->post = $post;
        $this->discussion = $discussion;
        $this->forum = $forum;
        $this->course = $course;
        $this->context = $context;
        $this->history = $this->load_history();
    }

    /**
     * The request a post makes, if it is in a forum.
     *
     * @param int $postid
     * @return self|null
     */
    public static function from_post(int $postid): ?self {
        global $DB;
        $post = $DB->get_record('forum_posts', ['id' => $postid, 'deleted' => 0]);
        if (!$post) {
            return null;
        }
        $discussion = $DB->get_record('forum_discussions', ['id' => $post->discussion]);
        $forum = $discussion ? $DB->get_record('forum', ['id' => $discussion->forum]) : null;
        $course = $forum ? $DB->get_record('course', ['id' => $forum->course]) : null;
        $cm = $forum ? get_coursemodule_from_instance('forum', $forum->id, $forum->course) : null;
        if (!$course || !$cm) {
            return null;
        }
        return new self($post, $discussion, $forum, $course, context_module::instance($cm->id));
    }

    /**
     * The subject of the request.
     *
     * @return string plain text.
     */
    public function get_subject(): string {
        return format_string($this->discussion->name, true, ['context' => $this->context, 'escape' => false]);
    }

    /**
     * The text of the post to answer.
     *
     * @return string plain text.
     */
    public function get_text(): string {
        return $this->history[array_key_last($this->history)]['text'] ?? '';
    }

    /**
     * The name of the course the request was filed in.
     *
     * @return string plain text.
     */
    public function get_coursename(): string {
        return format_string($this->course->fullname, true, ['context' => $this->context, 'escape' => false]);
    }

    /**
     * The posts of the discussion up to the post to answer.
     *
     * @return array[]
     */
    protected function load_history(): array {
        global $DB;
        $posts = $DB->get_records_select(
            'forum_posts',
            'discussion = :discussion AND deleted = 0 AND privatereplyto = 0 AND created <= :created AND id <> :id',
            ['discussion' => $this->discussion->id, 'created' => $this->post->created, 'id' => $this->post->id],
            'created DESC, id DESC',
            '*',
            0,
            self::MAX_POSTS - 1
        );
        $posts = array_reverse(array_values($posts));
        $posts[] = $this->post;

        $history = [];
        foreach ($posts as $post) {
            if ((int) $post->userid === (int) $this->discussion->userid) {
                $role = self::ROLE_PERSON;
            } else if (agent_user::is_agent((int) $post->userid)) {
                $role = self::ROLE_ASSISTANT;
            } else {
                $role = self::ROLE_SUPPORT;
            }
            $html = format_text($post->message, $post->messageformat, ['context' => $this->context, 'para' => false]);
            $history[] = [
                'role' => $role,
                'text' => core_text::substr(course_source::html_to_plain($html), 0, self::MAX_POST_LENGTH),
            ];
        }
        return $history;
    }
}
