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

namespace local_ai_helpdesk\local\supporter;

use local_ai_helpdesk\event\supportuser_added;
use local_ai_helpdesk\event\supportuser_changed;
use local_ai_helpdesk\event\supportuser_deleted;
use local_ai_helpdesk\form\platform_team_form;

/**
 * Tests adding, changing and removing members of the platform team.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\supporter\platform_team
 * @covers     \local_ai_helpdesk\form\platform_team_form
 */
final class platform_team_test extends \advanced_testcase {
    /**
     * Adding makes a member once, with the role in the support forums and the unassigned issues to watch.
     *
     * @return void
     */
    public function test_add(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $forum = $generator->create_module('forum', ['course' => $course->id]);
        $helpdesk = $generator->get_plugin_generator('local_ai_helpdesk');
        $helpdesk->create_supportforum(['forumid' => $forum->id]);
        $student = $generator->create_and_enrol($course, 'student');
        $issue = $helpdesk->create_issue(['forumid' => $forum->id, 'userid' => $student->id]);
        $user = $generator->create_user();

        $sink = $this->redirectEvents();
        $id = platform_team::add((int) $user->id);
        $events = array_values(array_filter($sink->get_events(), fn($event) => $event instanceof supportuser_added));
        $sink->close();

        $this->assertNotNull($id);
        $this->assertTrue(platform_team::is_member((int) $user->id));
        $this->assertCount(1, $events);
        $this->assertEquals($user->id, $events[0]->relateduserid);
        $this->assertTrue(has_capability('mod/forum:replypost', \context_module::instance($forum->cmid), $user));
        $this->assertTrue($DB->record_exists('local_ai_helpdesk_subscr', ['issueid' => $issue->id, 'userid' => $user->id]));

        $this->assertNull(platform_team::add((int) $user->id));
        $this->assertEquals(1, $DB->count_records('local_ai_helpdesk_supporters', ['userid' => $user->id]));

        // With a label, nothing is subscribed.
        $other = $generator->create_user();
        platform_team::add((int) $other->id, 'Technical', false);
        $row = $DB->get_record('local_ai_helpdesk_supporters', ['userid' => $other->id]);
        $this->assertSame('Technical', $row->supportlevel);
        $this->assertEquals(0, $row->autoassign);
        $this->assertFalse($DB->record_exists('local_ai_helpdesk_subscr', ['userid' => $other->id]));
    }

    /**
     * Changing touches the label and the automatic assignment of members of the team only.
     *
     * @return void
     */
    public function test_update(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $id = platform_team::add((int) $user->id, 'First', true);

        $sink = $this->redirectEvents();
        $this->assertTrue(platform_team::update($id, 'Second', false));
        $this->assertCount(1, array_filter($sink->get_events(), fn($event) => $event instanceof supportuser_changed));
        $sink->close();
        $row = $DB->get_record('local_ai_helpdesk_supporters', ['id' => $id]);
        $this->assertSame('Second', $row->supportlevel);
        $this->assertEquals(0, $row->autoassign);
        $this->assertEquals($user->id, $row->userid);

        // The first level of a course is not changed here.
        $course = $generator->create_course();
        $row = $generator->get_plugin_generator('local_ai_helpdesk')->create_supporter([
            'userid' => $generator->create_user()->id, 'courseid' => $course->id,
        ]);
        $this->assertFalse(platform_team::update((int) $row->id, 'Platform', true));
        $this->assertSame('', $DB->get_field('local_ai_helpdesk_supporters', 'supportlevel', ['id' => $row->id]));
    }

    /**
     * Removing ends the membership, and the subscriptions of somebody who supports nothing else.
     *
     * @return void
     */
    public function test_remove(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $forum = $generator->create_module('forum', ['course' => $course->id]);
        $helpdesk = $generator->get_plugin_generator('local_ai_helpdesk');
        $helpdesk->create_supportforum(['forumid' => $forum->id]);
        $helpdesk->create_issue(['forumid' => $forum->id, 'userid' => $generator->create_user()->id]);
        $user = $generator->create_user();
        $id = platform_team::add((int) $user->id);
        $this->assertTrue($DB->record_exists('local_ai_helpdesk_subscr', ['userid' => $user->id]));

        $sink = $this->redirectEvents();
        $this->assertTrue(platform_team::remove($id));
        $this->assertCount(1, array_filter($sink->get_events(), fn($event) => $event instanceof supportuser_deleted));
        $sink->close();
        $this->assertFalse(platform_team::is_member((int) $user->id));
        $this->assertFalse($DB->record_exists('local_ai_helpdesk_subscr', ['userid' => $user->id]));
        $this->assertFalse(platform_team::remove($id));
    }

    /**
     * The form takes real accounts only.
     *
     * @return void
     */
    public function test_form_validation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $deleted = $this->getDataGenerator()->create_user(['deleted' => 1]);

        $form = new platform_team_form();
        $this->assertSame([], $form->validation(['userids' => [$user->id], 'supportlevel' => '', 'autoassign' => 1], []));
        foreach ([[], [$deleted->id], [guest_user()->id], [-10]] as $userids) {
            $errors = $form->validation(['userids' => $userids, 'supportlevel' => '', 'autoassign' => 1], []);
            $this->assertArrayHasKey('userids', $errors);
        }
    }

    /**
     * Areas people enter when they take the area for the level of a person.
     *
     * @return array
     */
    public static function area_provider(): array {
        return [
            'empty' => ['', false],
            'an area' => ['Technical', false],
            'a german area' => ['Pädagogik', false],
            'a word with level in it' => ['Moodle Level-up', false],
            'ordinal' => ['1st Level', true],
            'written out' => ['Second-level support', true],
            'number after' => ['Level 2', true],
            'with a dot' => ['1. Level', true],
            'german' => ['Erste Ebene', true],
            'german ordinal' => ['Zweiter Level', true],
            'glued' => ['Supportlevel 3', true],
        ];
    }

    /**
     * An area that reads like a support level is recognised.
     *
     * @dataProvider area_provider
     * @param string $area
     * @param bool $expected
     * @return void
     */
    public function test_looks_like_level(string $area, bool $expected): void {
        $this->assertSame($expected, platform_team::looks_like_level($area));
    }
}
