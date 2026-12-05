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
 * Tests for the AI assistant.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use advanced_testcase;
use local_ai_helpdesk\local\issue\issue_manager;
use local_ai_helpdesk\task\generate_ai_reply;
use stdClass;

/**
 * Tests for the AI assistant: when it answers, what it gets, review and automatic mode.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\ai\assistant
 * @covers     \local_ai_helpdesk\local\ai\request
 * @covers     \local_ai_helpdesk\local\ai\agent_user
 * @covers     \local_ai_helpdesk\task\generate_ai_reply
 * @covers     \local_ai_helpdesk\local\issue\issue_manager::add_reply
 */
final class assistant_test extends advanced_testcase {
    /** @var stdClass the support course. */
    private stdClass $course;

    /** @var stdClass the support forum. */
    private stdClass $forum;

    /** @var stdClass the person who asks. */
    private stdClass $student;

    /** @var stdClass the first level support of the course. */
    private stdClass $supporter;

    /** @var engine the engine that answers, see engine(). */
    private engine $engine;

    /** @var request[] the requests the engine got. */
    public array $requests = [];

    /**
     * A support course with a support forum, a student and first level support, and a knowledge base course.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $helpdesk = $generator->get_plugin_generator('local_ai_helpdesk');

        $this->course = $generator->create_course(['fullname' => 'Support area']);
        $this->forum = $generator->create_module('forum', ['course' => $this->course->id]);
        $helpdesk->create_supportforum(['forumid' => $this->forum->id]);
        $this->student = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Sally', 'lastname' => 'Secret']);
        $this->supporter = $generator->create_and_enrol($this->course, 'editingteacher', ['firstname' => 'Sam']);
        $helpdesk->create_supporter(['userid' => $this->supporter->id, 'courseid' => $this->course->id]);

        $faq = $generator->create_course();
        $generator->enrol_user($this->student->id, $faq->id, 'student');
        $generator->create_module('page', ['course' => $faq->id, 'name' => 'Login problems', 'content' => 'Reset the password.']);
        set_config('knowledgecourses', $faq->id, 'local_ai_helpdesk');

        set_config('aimode', assistant::MODE_REVIEW, 'local_ai_helpdesk');
        $this->engine = $this->engine();
        engine_factory::set_for_testing($this->engine);
    }

    /**
     * Go back to the configured engine.
     *
     * @return void
     */
    protected function tearDown(): void {
        engine_factory::set_for_testing(null);
        parent::tearDown();
    }

    /**
     * An engine that is sure unless the text contains "unsure", fails if it contains "fail", and records the requests.
     *
     * @return engine
     */
    private function engine(): engine {
        return new class ($this) implements engine {
            /**
             * Create the engine.
             *
             * @param assistant_test $test the test to record the requests in.
             */
            public function __construct(
                /** @var assistant_test the test to record the requests in. */
                private assistant_test $test
            ) {
            }

            /**
             * The name of the engine.
             *
             * @return string
             */
            public function get_name(): string {
                return 'test';
            }

            /**
             * Always available.
             *
             * @return bool
             */
            public function is_available(): bool {
                return true;
            }

            /**
             * Answer.
             *
             * @param request $request
             * @return suggestion
             */
            public function generate(request $request): suggestion {
                global $USER;
                $this->test->requests[] = ['request' => $request, 'userid' => (int) $USER->id];
                $text = $request->get_text();
                if (str_contains($text, 'fail')) {
                    throw new \moodle_exception('aireply:empty', 'local_ai_helpdesk');
                }
                return new suggestion('**Try** this: ' . $text, !str_contains($text, 'unsure'));
            }
        };
    }

    /**
     * Start a discussion in the support forum, as the forum does: with its event.
     *
     * @param stdClass $user the author.
     * @param string $message
     * @return stdClass the discussion.
     */
    private function start_discussion(stdClass $user, string $message): stdClass {
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $this->course->id,
            'forum' => $this->forum->id,
            'userid' => $user->id,
            'name' => 'Cannot log in',
            'message' => $message,
        ]);
        \mod_forum\event\discussion_created::create([
            'context' => \context_module::instance($this->forum->cmid),
            'objectid' => $discussion->id,
            'other' => ['forumid' => $this->forum->id],
        ])->trigger();
        return $discussion;
    }

    /**
     * Reply in a discussion, as the forum does: with its event.
     *
     * @param stdClass $discussion
     * @param stdClass $user the author.
     * @param string $message
     * @return stdClass the post.
     */
    private function reply(stdClass $discussion, stdClass $user, string $message): stdClass {
        global $DB;
        $post = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_post([
            'discussion' => $discussion->id,
            'userid' => $user->id,
            'message' => $message,
            'parent' => $DB->get_field('forum_posts', 'id', ['discussion' => $discussion->id, 'parent' => 0]),
        ]);
        \mod_forum\event\post_created::create([
            'context' => \context_module::instance($this->forum->cmid),
            'objectid' => $post->id,
            'other' => ['discussionid' => $discussion->id, 'forumid' => $this->forum->id, 'forumtype' => 'general'],
        ])->trigger();
        return $post;
    }

    /**
     * The replies of a discussion.
     *
     * @param stdClass $discussion
     * @return stdClass[] oldest first.
     */
    private function replies(stdClass $discussion): array {
        global $DB;
        return array_values($DB->get_records(assistant::TABLE, ['discussionid' => $discussion->id], 'id'));
    }

    /**
     * With the assistant off nothing happens.
     *
     * @return void
     */
    public function test_off(): void {
        set_config('aimode', assistant::MODE_OFF, 'local_ai_helpdesk');
        $discussion = $this->start_discussion($this->student, 'I cannot log in.');
        $this->assertSame([], $this->replies($discussion));
    }

    /**
     * In review mode the reply waits, the supporters are told, and the reply is posted as the assistant.
     *
     * @return void
     */
    public function test_review(): void {
        global $DB;
        $sink = $this->redirectMessages();
        $discussion = $this->start_discussion($this->student, 'I cannot log in, forgot my password.');

        $replies = $this->replies($discussion);
        $this->assertCount(1, $replies);
        $this->assertEquals(reply_status::QUEUED, $replies[0]->status);
        $this->assertEquals($this->student->id, $replies[0]->userid);

        $this->runAdhocTasks(generate_ai_reply::class);

        $reply = $this->replies($discussion)[0];
        $this->assertEquals(reply_status::PENDING, $reply->status);
        $this->assertSame('**Try** this: I cannot log in, forgot my password.', $reply->message);
        $this->assertEquals(1, $reply->confident);
        $this->assertSame('test', $reply->engine);
        $this->assertStringContainsString('Login problems', $reply->sources);

        // The engine got the conversation and the knowledge, searched as the person who asked, but no names.
        $this->assertCount(1, $this->requests);
        $this->assertSame((int) $this->student->id, $this->requests[0]['userid']);
        $request = $this->requests[0]['request'];
        $this->assertSame('Login problems', $request->knowledge[0]->title);
        $prompt = prompt::build($request);
        $this->assertStringContainsString('I cannot log in, forgot my password.', $prompt);
        $this->assertStringContainsString('Login problems', $prompt);
        $this->assertStringNotContainsString('Sally', $prompt);
        $this->assertStringNotContainsString('Secret', $prompt);

        // The first level support is told.
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertEquals($this->supporter->id, $messages[0]->useridto);
        $this->assertStringContainsString('aireply.php?id=' . $reply->id, $messages[0]->fullmessage);

        $this->assertTrue(assistant::can_review($reply, (int) $this->supporter->id));
        $this->assertFalse(assistant::can_review($reply, (int) $this->student->id));
        $this->setUser($this->supporter);
        $this->assertCount(1, assistant::get_pending_for_user());
        $this->setUser($this->student);
        $this->assertCount(0, assistant::get_pending_for_user());

        // The supporter changes the reply and posts it.
        $postid = assistant::post($reply, 'Use **Forgotten password**.', (int) $this->supporter->id);
        $post = $DB->get_record('forum_posts', ['id' => $postid], '*', MUST_EXIST);
        $agent = agent_user::find();
        $this->assertEquals($agent->id, $post->userid);
        $this->assertEquals($reply->postid, $post->parent);
        $this->assertSame(issue_manager::reply_subject('Cannot log in'), $post->subject);
        $this->assertStringContainsString('<strong>Forgotten password</strong>', $post->message);
        $this->assertStringContainsString('checked by ' . fullname($this->supporter), $post->message);
        $this->assertSame('nologin', $agent->auth);

        $reply = $DB->get_record(assistant::TABLE, ['id' => $reply->id]);
        $this->assertEquals(reply_status::POSTED, $reply->status);
        $this->assertEquals($postid, $reply->replypostid);
        $this->assertEquals($this->supporter->id, $reply->reviewerid);
        $this->assertSame('Use **Forgotten password**.', $reply->message);

        // The post of the assistant does not make it answer itself.
        $this->assertCount(1, $this->replies($discussion));
    }

    /**
     * In automatic mode a reply the AI is sure about is posted, the others wait for review.
     *
     * @return void
     */
    public function test_auto(): void {
        global $DB;
        set_config('aimode', assistant::MODE_AUTO, 'local_ai_helpdesk');
        $sink = $this->redirectMessages();

        $sure = $this->start_discussion($this->student, 'How do I reset my password?');
        $unsure = $this->start_discussion($this->student, 'Something unsure happens.');
        $this->runAdhocTasks(generate_ai_reply::class);

        $reply = $this->replies($sure)[0];
        $this->assertEquals(reply_status::POSTED, $reply->status);
        $this->assertEquals(0, $reply->reviewerid);
        $post = $DB->get_record('forum_posts', ['id' => $reply->replypostid], '*', MUST_EXIST);
        $this->assertStringContainsString(get_string('aireply:footer:auto', 'local_ai_helpdesk'), $post->message);

        $this->assertEquals(reply_status::PENDING, $this->replies($unsure)[0]->status);
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * A new question outdates the reply to the previous one; an answer of the support team ends the assistant's part.
     *
     * @return void
     */
    public function test_outdating(): void {
        $discussion = $this->start_discussion($this->student, 'First question');
        $this->reply($discussion, $this->student, 'Second question');
        $replies = $this->replies($discussion);
        $this->assertEquals(reply_status::OUTDATED, $replies[0]->status);
        $this->assertEquals(reply_status::QUEUED, $replies[1]->status);

        $this->runAdhocTasks(generate_ai_reply::class);
        // Only the latest question was answered, with the first one in the conversation.
        $this->assertCount(1, $this->requests);
        $history = $this->requests[0]['request']->history;
        $this->assertSame(['First question', 'Second question'], array_column($history, 'text'));
        $this->assertEquals(reply_status::PENDING, $this->replies($discussion)[1]->status);

        // The supporter answers: the pending reply is outdated and the assistant stays out from now on.
        $this->reply($discussion, $this->supporter, 'I will look into it.');
        $this->assertEquals(reply_status::OUTDATED, $this->replies($discussion)[1]->status);
        $this->reply($discussion, $this->student, 'Third question');
        $this->assertCount(2, $this->replies($discussion));
    }

    /**
     * The assistant posts at most the configured number of replies in a discussion.
     *
     * @return void
     */
    public function test_max_replies(): void {
        set_config('aimode', assistant::MODE_AUTO, 'local_ai_helpdesk');
        set_config('aimaxreplies', 1, 'local_ai_helpdesk');
        $discussion = $this->start_discussion($this->student, 'First question');
        $this->runAdhocTasks(generate_ai_reply::class);
        $this->assertEquals(reply_status::POSTED, $this->replies($discussion)[0]->status);

        $this->reply($discussion, $this->student, 'Second question');
        $this->assertCount(1, $this->replies($discussion));
    }

    /**
     * Posts the helpdesk writes itself, posts outside support forums and closed issues get no reply.
     *
     * @return void
     */
    public function test_ignored_posts(): void {
        $discussion = $this->start_discussion($this->student, 'Question');
        $this->runAdhocTasks(generate_ai_reply::class);

        $this->setUser($this->student);
        issue_manager::create_post($discussion->id, 'This issue was forwarded.');
        $this->assertCount(1, $this->replies($discussion));

        $other = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $plain = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $this->course->id,
            'forum' => $other->id,
            'userid' => $this->student->id,
        ]);
        \mod_forum\event\discussion_created::create([
            'context' => \context_module::instance($other->cmid),
            'objectid' => $plain->id,
            'other' => ['forumid' => $other->id],
        ])->trigger();
        $this->assertSame([], $this->replies($plain));
    }

    /**
     * When the engine fails, the reply is marked as failed with the reason.
     *
     * @return void
     */
    public function test_failure(): void {
        $discussion = $this->start_discussion($this->student, 'This will fail');
        $this->runAdhocTasks(generate_ai_reply::class);
        $reply = $this->replies($discussion)[0];
        $this->assertEquals(reply_status::FAILED, $reply->status);
        $this->assertSame(get_string('aireply:empty', 'local_ai_helpdesk'), $reply->error);
    }

    /**
     * Discarding keeps the reply with who discarded it; deleting the support forum removes the replies.
     *
     * @return void
     */
    public function test_discard_and_cleanup(): void {
        $discussion = $this->start_discussion($this->student, 'Question');
        $this->runAdhocTasks(generate_ai_reply::class);
        $reply = $this->replies($discussion)[0];
        assistant::discard($reply, (int) $this->supporter->id);
        $reply = $this->replies($discussion)[0];
        $this->assertEquals(reply_status::DISCARDED, $reply->status);
        $this->assertEquals($this->supporter->id, $reply->reviewerid);

        course_delete_module($this->forum->cmid);
        $this->assertSame([], $this->replies($discussion));
    }

    /**
     * The assistant account is created once and found again.
     *
     * @return void
     */
    public function test_agent_user(): void {
        $this->assertNull(agent_user::find());
        $agent = agent_user::get();
        $this->assertSame(agent_user::USERNAME, $agent->username);
        $this->assertEquals($agent->id, agent_user::get()->id);
        $this->assertTrue(agent_user::is_agent((int) $agent->id));
        $this->assertFalse(agent_user::is_agent((int) $this->student->id));

        unset_config('aiagentuserid', 'local_ai_helpdesk');
        $this->assertEquals($agent->id, agent_user::find()->id);
    }
}
