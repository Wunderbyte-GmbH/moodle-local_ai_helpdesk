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

namespace local_ai_helpdesk\output;

use advanced_testcase;
use local_ai_helpdesk\local\issue\status;
use local_ai_helpdesk\local\issue\subscriptions;

/**
 * Tests of the facts and actions above an issue.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\output\issue_summary
 */
final class issue_summary_test extends advanced_testcase {
    /**
     * The summary of an issue as the current user sees it.
     *
     * @param \stdClass $issue
     * @return array
     */
    private function export(\stdClass $issue): array {
        global $DB, $PAGE;
        $issue = $DB->get_record('local_ai_helpdesk_issues', ['id' => $issue->id]);
        $discussion = $DB->get_record('forum_discussions', ['id' => $issue->discussionid]);
        $course = get_course($discussion->course);
        $cm = get_coursemodule_from_instance('forum', $discussion->forum);
        return (new issue_summary($issue, $discussion, $course, $cm))->export_for_template($PAGE->get_renderer('core'));
    }

    /**
     * The summary names the people and offers what fits the state of the issue.
     *
     * @return void
     */
    public function test_export(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $helpdesk = $generator->get_plugin_generator('local_ai_helpdesk');
        $asker = $generator->create_user(['firstname' => 'Sally', 'lastname' => 'Student']);
        $specialist = $generator->create_user(['firstname' => 'Tom', 'lastname' => 'Tech']);
        $me = $generator->create_user();
        $helpdesk->create_supporter(['userid' => $specialist->id, 'supportlevel' => 'Technical']);
        $helpdesk->create_supporter(['userid' => $me->id]);
        $course = $generator->create_course(['fullname' => 'School North']);
        $forum = $generator->create_module('forum', ['course' => $course->id]);
        $helpdesk->create_supportforum(['forumid' => $forum->id]);
        $issue = $helpdesk->create_issue(['forumid' => $forum->id, 'userid' => $asker->id,
            'currentsupporter' => $specialist->id]);
        set_config('prioritylvl', 0, 'local_ai_helpdesk');
        $this->setUser($me);

        $data = $this->export($issue);
        $facts = implode("\n", array_column($data['facts'], 'value'));
        $this->assertStringContainsString('Sally Student', $facts);
        $this->assertStringContainsString('Tom Tech', $facts);
        $this->assertStringContainsString(get_string('issues:area', 'local_ai_helpdesk', 'Technical'), $facts);
        $this->assertStringContainsString('School North', $facts);
        $this->assertFalse($data['closed']);
        $this->assertNotEmpty($data['takeurl']);
        $this->assertNotEmpty($data['watchurl']);
        $this->assertEmpty($data['unwatchurl']);
        $this->assertSame('', $data['priority'], 'Without priorities there is no priority badge.');

        subscriptions::add($issue->discussionid, $me->id);
        $data = $this->export($issue);
        $this->assertEmpty($data['watchurl']);
        $this->assertNotEmpty($data['unwatchurl']);

        $DB->set_field('local_ai_helpdesk_issues', 'currentsupporter', $me->id, ['id' => $issue->id]);
        $DB->set_field('local_ai_helpdesk_issues', 'status', status::CLOSED, ['id' => $issue->id]);
        $data = $this->export($issue);
        $this->assertTrue($data['closed']);
        $this->assertEmpty($data['takeurl']);
        $this->assertNotEmpty($data['reopenurl']);
    }

    /**
     * Nobody responsible means the platform team is.
     *
     * @return void
     */
    public function test_nobody_responsible(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $helpdesk = $generator->get_plugin_generator('local_ai_helpdesk');
        $course = $generator->create_course();
        $forum = $generator->create_module('forum', ['course' => $course->id]);
        $helpdesk->create_supportforum(['forumid' => $forum->id]);
        $issue = $helpdesk->create_issue(['forumid' => $forum->id]);

        $facts = implode("\n", array_column($this->export($issue)['facts'], 'value'));
        $this->assertStringContainsString(get_string('label:2ndlevel', 'local_ai_helpdesk'), $facts);
    }
}
