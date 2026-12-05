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

namespace local_ai_helpdesk\reportbuilder\datasource;

use core_reportbuilder\local\filters\boolean_select;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\tests\core_reportbuilder_testcase;
use local_ai_helpdesk\local\ai\agent_user;
use local_ai_helpdesk\local\ai\reply_status;
use local_ai_helpdesk\local\issue\closed_prefix;
use local_ai_helpdesk\local\issue\issue_manager;
use local_ai_helpdesk\local\request\request_times;
use stdClass;

/**
 * Tests of the report builder datasources of the helpdesk.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\reportbuilder\datasource\requests
 * @covers     \local_ai_helpdesk\reportbuilder\datasource\posts
 * @covers     \local_ai_helpdesk\reportbuilder\datasource\aireplies
 * @covers     \local_ai_helpdesk\reportbuilder\local\entities\request
 * @covers     \local_ai_helpdesk\reportbuilder\local\entities\post
 * @covers     \local_ai_helpdesk\reportbuilder\local\entities\aireply
 */
final class datasources_test extends core_reportbuilder_testcase {
    /** @var stdClass the person who asked. */
    private stdClass $student;

    /** @var stdClass the supporter of the course. */
    private stdClass $supporter;

    /** @var stdClass the request answered by the AI assistant and forwarded. */
    private stdClass $forwarded;

    /** @var stdClass the request answered by the supporter. */
    private stdClass $answered;

    /**
     * Two requests: one answered by the supporter, one answered by the AI assistant, then forwarded and closed.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->redirectMessages();
        $this->redirectEmails();
        set_config('sendissueclosed', 0, 'local_ai_helpdesk');

        $generator = $this->getDataGenerator();
        $helpdesk = $generator->get_plugin_generator('local_ai_helpdesk');
        $course = $generator->create_course(['fullname' => 'Support area']);
        $forum = $generator->create_module('forum', ['course' => $course->id]);
        $helpdesk->create_supportforum(['forumid' => $forum->id]);
        $this->student = $generator->create_and_enrol($course, 'student', ['firstname' => 'Sally', 'lastname' => 'Student']);
        $this->supporter = $generator->create_and_enrol($course, 'editingteacher', ['firstname' => 'Sam', 'lastname' => 'Support']);
        $helpdesk->create_supporter(['userid' => $this->supporter->id]);

        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        $this->answered = $forumgenerator->create_discussion([
            'course' => $course->id, 'forum' => $forum->id, 'userid' => $this->student->id, 'name' => 'Printer broken',
        ]);
        $this->forwarded = $forumgenerator->create_discussion([
            'course' => $course->id, 'forum' => $forum->id, 'userid' => $this->student->id, 'name' => 'Forgot my password',
        ]);
        request_times::backfill();
        // The times are moved back, so that the durations are known.
        foreach ([$this->answered, $this->forwarded] as $discussion) {
            $DB->set_field(request_times::TABLE, 'timecreated', time() - HOURSECS, ['discussionid' => $discussion->id]);
        }

        issue_manager::add_reply(
            $this->answered->id,
            (int) $this->answered->firstpost,
            (int) $this->supporter->id,
            'Switch it on.',
            'Re: Printer broken'
        );

        $agent = agent_user::get();
        $postid = issue_manager::add_reply(
            $this->forwarded->id,
            (int) $this->forwarded->firstpost,
            (int) $agent->id,
            'Use the link on the login page.',
            'Re: Forgot my password'
        );
        $DB->insert_record('local_ai_helpdesk_aireplies', (object) [
            'discussionid' => $this->forwarded->id,
            'postid' => $this->forwarded->firstpost,
            'userid' => $this->student->id,
            'status' => reply_status::POSTED,
            'message' => 'Use the link on the login page.',
            'confident' => 1,
            'engine' => 'coreai',
            'replypostid' => $postid,
            'reviewerid' => $this->supporter->id,
            'timereviewed' => time(),
            'timecreated' => time() - 600,
            'timemodified' => time(),
        ]);
        $this->setUser($this->student);
        issue_manager::forward_to_second_level($this->forwarded->id);
        $this->setUser($this->supporter);
        issue_manager::close($this->forwarded->id);
        $this->setAdminUser();
    }

    /**
     * A new report of the requests shows both, with their level and times.
     *
     * @return void
     */
    public function test_requests_default_report(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Requests', 'source' => requests::class, 'default' => 1]);

        $content = $this->get_custom_report_content($report->get('id'));
        $this->assertCount(2, $content);
        $rows = array_map('array_values', $content);
        // Newest first: both were filed at the same time, so check them by subject.
        $bysubject = [];
        foreach ($rows as $row) {
            $bysubject[closed_prefix::strip(strip_tags($row[0]))] = $row;
        }
        ksort($bysubject);
        $this->assertSame(['Forgot my password', 'Printer broken'], array_keys($bysubject));

        [$subject, $course, $requester, $created, $level, $status, $responsetime, $resolutiontime] =
            $bysubject['Forgot my password'];
        // Closing marks the subject.
        $this->assertStringContainsString(closed_prefix::PREFIX, $subject);
        $this->assertStringContainsString('/local/ai_helpdesk/issue.php', $subject);
        $this->assertStringContainsString('Support area', $course);
        $this->assertStringContainsString('Sally Student', $requester);
        $this->assertNotEmpty($created);
        $this->assertSame(get_string('level:second', 'local_ai_helpdesk'), $level);
        $this->assertSame(get_string('status:closed', 'local_ai_helpdesk'), $status);
        $this->assertSame(format_time(HOURSECS), $responsetime);
        $this->assertSame(format_time(HOURSECS), $resolutiontime);

        [$subject, , , , $level, $status, $responsetime, $resolutiontime] = $bysubject['Printer broken'];
        $this->assertStringContainsString('/mod/forum/discuss.php', $subject);
        $this->assertSame(get_string('level:first', 'local_ai_helpdesk'), $level);
        $this->assertSame('', $status);
        $this->assertSame(format_time(HOURSECS), $responsetime);
        $this->assertSame('', $resolutiontime);
    }

    /**
     * Who answered first, and the filter of the answers of the AI assistant.
     *
     * @return void
     */
    public function test_requests_first_answer(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Answers', 'source' => requests::class, 'default' => 0]);
        foreach (['request:subject', 'firstreplier:fullname', 'request:firstreplybyai', 'request:replies'] as $column) {
            $generator->create_column(['reportid' => $report->get('id'), 'uniqueidentifier' => $column]);
        }
        $content = array_map('array_values', $this->get_custom_report_content($report->get('id')));
        // Sorted here: databases sort the mark of a closed issue differently.
        usort($content, fn(array $a, array $b): int => strcmp(closed_prefix::strip($a[0]), closed_prefix::strip($b[0])));
        $agent = agent_user::get();
        $this->assertEquals([
            // The note about the closing is a reply, too.
            [closed_prefix::PREFIX . 'Forgot my password', fullname($agent), get_string('yes'), 2],
            ['Printer broken', 'Sam Support', get_string('no'), 1],
        ], $content);

        $generator->create_filter(['reportid' => $report->get('id'), 'uniqueidentifier' => 'request:firstreplybyai']);
        $content = $this->get_custom_report_content($report->get('id'), 0, [
            'request:firstreplybyai_operator' => boolean_select::CHECKED,
        ]);
        $this->assertSame([closed_prefix::PREFIX . 'Forgot my password'], array_column(array_map('array_values', $content), 0));
    }

    /**
     * The posts report lists the conversations, with who wrote each post.
     *
     * @return void
     */
    public function test_posts_default_report(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Posts', 'source' => posts::class, 'default' => 1]);

        $rows = array_map('array_values', $this->get_custom_report_content($report->get('id')));
        // Two requests, the answers of the supporter and the AI assistant, and the note about the closing.
        $this->assertCount(5, $rows);
        // The request and its reply may have been written in the same second, so they are found by their author.
        $conversation = [];
        foreach ($rows as $row) {
            if ($row[1] === 'Printer broken') {
                $conversation[$row[4]] = $row;
            }
        }
        $person = get_string('aireply:role:person', 'local_ai_helpdesk');
        $support = get_string('aireply:role:support', 'local_ai_helpdesk');
        $this->assertEqualsCanonicalizing([$person, $support], array_keys($conversation));
        $this->assertSame('Sally Student', $conversation[$person][3]);
        $this->assertSame('Sam Support', $conversation[$support][3]);
        $this->assertStringContainsString('Switch it on.', $conversation[$support][5]);

        // The post of the AI assistant.
        $kinds = array_column($rows, 4);
        $this->assertContains(get_string('aireply:role:assistant', 'local_ai_helpdesk'), $kinds);
    }

    /**
     * The report of the AI replies shows how the reply was handled.
     *
     * @return void
     */
    public function test_aireplies_default_report(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'AI', 'source' => aireplies::class, 'default' => 1]);

        $rows = array_map('array_values', $this->get_custom_report_content($report->get('id')));
        $this->assertCount(1, $rows);
        [$subject, $written, $engine, $confident, $status, $reviewer, $reviewtime] = $rows[0];
        $this->assertStringContainsString('Forgot my password', $subject);
        $this->assertNotEmpty($written);
        $this->assertSame(get_string('report:engine:coreai', 'local_ai_helpdesk'), $engine);
        $this->assertSame(get_string('yes'), $confident);
        $this->assertSame(get_string('report:aireplystatus:posted', 'local_ai_helpdesk'), $status);
        $this->assertSame('Sam Support', $reviewer);
        $this->assertSame(format_time(600), $reviewtime);

        $content = $this->get_custom_report_content($report->get('id'), 0, [
            'aireply:status_operator' => select::EQUAL_TO,
            'aireply:status_value' => reply_status::DISCARDED,
        ]);
        $this->assertEmpty($content);
    }

    /**
     * Data provider of the datasources and a column of each to test the conditions with.
     *
     * @return array[]
     */
    public static function datasource_provider(): array {
        return [
            'requests' => [requests::class, 'request:requestid'],
            'posts' => [posts::class, 'post:created'],
            'aireplies' => [aireplies::class, 'aireply:timecreated'],
        ];
    }

    /**
     * Every column, aggregation and condition works.
     *
     * @dataProvider datasource_provider
     * @param string $source
     * @param string $column
     * @return void
     */
    public function test_stress_datasource(string $source, string $column): void {
        $this->datasource_stress_test_columns($source);
        $this->datasource_stress_test_columns_aggregation($source);
        $this->datasource_stress_test_conditions($source, $column);
    }
}
