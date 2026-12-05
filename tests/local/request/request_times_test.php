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

namespace local_ai_helpdesk\local\request;

use local_ai_helpdesk\local\issue\issue_manager;
use local_ai_helpdesk\local\issue\status;
use local_ai_helpdesk\local\supportforum\registry;
use stdClass;

/**
 * Tests when requests were filed, answered, forwarded and closed.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\request\request_times
 */
final class request_times_test extends \advanced_testcase {
    /** @var stdClass the course of the support forum. */
    private stdClass $course;

    /** @var stdClass the support forum. */
    private stdClass $forum;

    /** @var stdClass the person who asks. */
    private stdClass $student;

    /** @var stdClass a member of the platform team. */
    private stdClass $supporter;

    /**
     * A support forum, a student and a supporter of the platform team.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->redirectMessages();
        $this->redirectEmails();
        set_config('sendissueclosed', 0, 'local_ai_helpdesk');

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->forum = $generator->create_module('forum', ['course' => $this->course->id]);
        $generator->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $this->forum->id]);
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $this->supporter = $generator->create_and_enrol($this->course, 'editingteacher');
        $generator->get_plugin_generator('local_ai_helpdesk')->create_supporter(['userid' => $this->supporter->id]);
    }

    /**
     * A discussion of the student in a forum, announced like mod_forum does.
     *
     * @param stdClass|null $forum the support forum if null.
     * @param int $created when it was written.
     * @return stdClass the discussion.
     */
    private function create_discussion(?stdClass $forum = null, int $created = 0): stdClass {
        $forum = $forum ?? $this->forum;
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $forum->course,
            'forum' => $forum->id,
            'userid' => $this->student->id,
            'timemodified' => $created ?: time(),
        ]);
        \mod_forum\event\discussion_created::create([
            'context' => \context_module::instance($forum->cmid),
            'objectid' => $discussion->id,
            'other' => ['forumid' => $forum->id],
        ])->trigger();
        return $discussion;
    }

    /**
     * Reply in a discussion like somebody writing in the forum.
     *
     * @param stdClass $discussion
     * @param stdClass $user
     * @return int the id of the post.
     */
    private function reply(stdClass $discussion, stdClass $user): int {
        return issue_manager::add_reply($discussion->id, (int) $discussion->firstpost, (int) $user->id, 'Text', 'Re');
    }

    /**
     * A new discussion in a support forum is a request; in another forum it is not.
     *
     * @return void
     */
    public function test_a_new_discussion_is_recorded(): void {
        global $DB;

        $discussion = $this->create_discussion();
        $request = $DB->get_record(request_times::TABLE, ['discussionid' => $discussion->id], '*', MUST_EXIST);
        $created = $DB->get_field('forum_posts', 'created', ['id' => $discussion->firstpost]);
        $this->assertEquals($created, $request->timecreated);
        $this->assertEquals(0, $request->firstreplyid);
        $this->assertEquals(0, $request->timefirstreply);

        $other = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $discussion = $this->create_discussion($other);
        $this->reply($discussion, $this->supporter);
        $this->assertFalse($DB->record_exists(request_times::TABLE, ['discussionid' => $discussion->id]));
    }

    /**
     * The first reply of somebody other than the person who asked is the first answer; later ones change nothing.
     *
     * @return void
     */
    public function test_the_first_answer_is_recorded(): void {
        global $DB;

        $discussion = $this->create_discussion();
        $this->reply($discussion, $this->student);
        $this->assertEquals(0, $DB->get_field(request_times::TABLE, 'firstreplyid', ['discussionid' => $discussion->id]));

        $postid = $this->reply($discussion, $this->supporter);
        $this->reply($discussion, $this->supporter);
        $request = $DB->get_record(request_times::TABLE, ['discussionid' => $discussion->id]);
        $this->assertEquals($postid, $request->firstreplyid);
        $this->assertEquals($DB->get_field('forum_posts', 'created', ['id' => $postid]), $request->timefirstreply);
    }

    /**
     * The posts the helpdesk writes itself are no answer.
     *
     * @return void
     */
    public function test_an_automatic_post_is_no_answer(): void {
        global $DB;

        $discussion = $this->create_discussion();
        $this->setUser($this->supporter);
        issue_manager::create_post($discussion->id, 'The issue was assigned.', 'Assigned', 0);
        $this->assertEquals(0, $DB->get_field(request_times::TABLE, 'firstreplyid', ['discussionid' => $discussion->id]));
    }

    /**
     * Forwarding counts once, closing sets the time, reopening clears it.
     *
     * @return void
     */
    public function test_forward_close_and_reopen(): void {
        global $DB;

        $discussion = $this->create_discussion();
        $this->setUser($this->student);
        $this->assertTrue(issue_manager::forward_to_second_level($discussion->id));
        $forwarded = (int) $DB->get_field(request_times::TABLE, 'timeforwarded', ['discussionid' => $discussion->id]);
        $this->assertGreaterThan(0, $forwarded);

        $this->setUser($this->supporter);
        $this->assertTrue(issue_manager::close($discussion->id));
        $this->assertGreaterThan(0, $DB->get_field(request_times::TABLE, 'timeclosed', ['discussionid' => $discussion->id]));
        // The note about the closing is no answer.
        $this->assertEquals(0, $DB->get_field(request_times::TABLE, 'firstreplyid', ['discussionid' => $discussion->id]));

        issue_manager::reopen($discussion->id);
        $this->assertEquals(0, $DB->get_field(request_times::TABLE, 'timeclosed', ['discussionid' => $discussion->id]));

        $DB->set_field(request_times::TABLE, 'timeforwarded', 1000, ['discussionid' => $discussion->id]);
        issue_manager::forward_to_second_level($discussion->id);
        $this->assertEquals(1000, $DB->get_field(request_times::TABLE, 'timeforwarded', ['discussionid' => $discussion->id]));
    }

    /**
     * The times go with the discussion and with the support forum.
     *
     * @return void
     */
    public function test_times_are_deleted(): void {
        global $DB;

        $first = $this->create_discussion();
        $second = $this->create_discussion();
        issue_manager::delete($first->id);
        $this->assertFalse($DB->record_exists(request_times::TABLE, ['discussionid' => $first->id]));
        $this->assertTrue($DB->record_exists(request_times::TABLE, ['discussionid' => $second->id]));

        registry::disable($this->forum->id);
        $this->assertFalse($DB->record_exists(request_times::TABLE, ['discussionid' => $second->id]));
    }

    /**
     * Requests filed before the times were kept are read from the forum and the issue.
     *
     * @return void
     */
    public function test_backfill(): void {
        global $DB;

        $answered = $this->create_discussion();
        $this->reply($answered, $this->student);
        $answer = $this->reply($answered, $this->supporter);
        $closed = $this->create_discussion();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk');
        $issue = issue_manager::get($closed->id, true);
        $DB->update_record('local_ai_helpdesk_issues', (object) [
            'id' => $issue->id, 'status' => status::CLOSED, 'timecreated' => 1000, 'timemodified' => 2000,
        ]);
        $open = $generator->create_issue(['forumid' => $this->forum->id, 'userid' => $this->student->id]);
        $DB->delete_records(request_times::TABLE);

        $this->assertEquals(3, request_times::backfill());
        $this->assertEquals(0, request_times::backfill());

        $request = $DB->get_record(request_times::TABLE, ['discussionid' => $answered->id]);
        $this->assertEquals($answer, $request->firstreplyid);
        $this->assertEquals($DB->get_field('forum_posts', 'created', ['id' => $answer]), $request->timefirstreply);
        $this->assertEquals(0, $request->timeforwarded);

        $request = $DB->get_record(request_times::TABLE, ['discussionid' => $closed->id]);
        $this->assertEquals(1000, $request->timeforwarded);
        $this->assertEquals(2000, $request->timeclosed);

        $request = $DB->get_record(request_times::TABLE, ['discussionid' => $open->discussionid]);
        $this->assertGreaterThan(0, $request->timeforwarded);
        $this->assertEquals(0, $request->timeclosed);
    }

    /**
     * A forum that becomes a support forum brings its discussions as requests.
     *
     * @return void
     */
    public function test_a_new_support_forum_brings_its_discussions(): void {
        global $DB;

        $other = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $discussion = $this->create_discussion($other);
        $this->assertFalse($DB->record_exists(request_times::TABLE, ['discussionid' => $discussion->id]));

        registry::enable($other->id);
        $this->assertTrue($DB->record_exists(request_times::TABLE, ['discussionid' => $discussion->id]));
    }
}
