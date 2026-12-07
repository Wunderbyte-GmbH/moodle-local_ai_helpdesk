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

namespace local_ai_helpdesk\local\setup;

use local_ai_helpdesk\local\request\request_times;
use local_ai_helpdesk\local\supportforum\registry;

/**
 * Tests of the setup page: its steps, the support course it creates and the group mode it repairs.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\setup\setup_steps
 * @covers     \local_ai_helpdesk\local\setup\support_course
 * @covers     \local_ai_helpdesk\local\setup\support_model
 */
final class setup_steps_test extends \advanced_testcase {
    /**
     * Reset between tests, as an administrator.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * A fresh install has everything to do.
     *
     * @return void
     */
    public function test_a_fresh_install_has_everything_to_do(): void {
        $this->assertSame([
            'model' => setup_steps::TODO,
            'forum' => setup_steps::TODO,
            'team' => setup_steps::TODO,
            'firstlevel' => setup_steps::SKIPPED,
            'options' => setup_steps::OPTIONAL,
            'test' => setup_steps::TODO,
        ], setup_steps::get_statuses());
        $this->assertFalse(setup_steps::is_complete());
    }

    /**
     * E-mail only needs no forum, no team and no test.
     *
     * @return void
     */
    public function test_email_only_needs_nothing_else(): void {
        support_model::set(support_model::MAIL);

        $this->assertSame([
            'model' => setup_steps::DONE,
            'forum' => setup_steps::SKIPPED,
            'team' => setup_steps::SKIPPED,
            'firstlevel' => setup_steps::SKIPPED,
            'options' => setup_steps::OPTIONAL,
            'test' => setup_steps::OPTIONAL,
        ], setup_steps::get_statuses());
        $this->assertTrue(setup_steps::is_complete());
    }

    /**
     * Only the models there are can be chosen.
     *
     * @return void
     */
    public function test_an_unknown_model_cannot_be_chosen(): void {
        set_config('supportmodel', 'carrierpigeon', 'local_ai_helpdesk');
        $this->assertSame(support_model::NONE, support_model::get());

        $this->expectException(\coding_exception::class);
        support_model::set('carrierpigeon');
    }

    /**
     * One click makes a course whose forum takes the requests of everybody, each in a group of their own.
     *
     * @return void
     */
    public function test_the_support_course_takes_the_requests_of_everybody(): void {
        global $DB;
        support_model::set(support_model::CENTRAL);

        $forum = support_course::create();

        $this->assertTrue(registry::is_supportforum((int) $forum->id));
        $this->assertEquals($forum->id, get_config('local_ai_helpdesk', 'centralforum'));
        $course = get_course($forum->course);
        $this->assertSame('helpdesk', $course->shortname);
        $this->assertEquals(1, $course->visible);
        $cm = get_coursemodule_from_id('forum', $forum->cmid, 0, false, MUST_EXIST);
        $this->assertEquals(SEPARATEGROUPS, groups_get_activity_groupmode($cm));
        $this->assertSame(0, $DB->count_records('user_enrolments'), 'Nobody is enrolled before filing a request.');

        $statuses = setup_steps::get_statuses();
        $this->assertSame(setup_steps::DONE, $statuses['forum']);
        $this->assertSame(setup_steps::TODO, $statuses['team']);

        // The platform team and a first request complete the setup.
        $helpdesk = $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk');
        $helpdesk->create_supporter(['userid' => get_admin()->id]);
        $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $forum->course,
            'forum' => $forum->id,
            'userid' => get_admin()->id,
        ]);
        request_times::backfill((int) $forum->id);
        $this->assertTrue(setup_steps::is_complete());

        // A second course, should anybody want one, does not take the short name of the first.
        $this->assertSame('helpdesk-2', get_course(support_course::create()->course)->shortname);
    }

    /**
     * A central forum everybody can read is switched to separate groups, even where its course forces a group mode.
     *
     * @return void
     */
    public function test_the_central_forum_is_switched_to_separate_groups(): void {
        $this->assertFalse(support_course::separate_central_forum(), 'There is no central forum yet.');

        $course = $this->getDataGenerator()->create_course(['groupmode' => VISIBLEGROUPS, 'groupmodeforce' => 1]);
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id, 'groupmode' => NOGROUPS]);
        $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk')->create_supportforum([
            'forumid' => $forum->id,
            'central' => 1,
        ]);
        $this->assertSame(setup_steps::TODO, setup_steps::get_statuses()['forum']);

        $this->assertTrue(support_course::separate_central_forum());

        $cm = get_coursemodule_from_id('forum', $forum->cmid, 0, false, MUST_EXIST);
        $this->assertEquals(SEPARATEGROUPS, groups_get_activity_groupmode($cm));
        $this->assertSame(setup_steps::DONE, setup_steps::get_statuses()['forum']);
    }

    /**
     * With forums in courses there has to be one, and each needs first level support.
     *
     * @return void
     */
    public function test_forums_in_courses_need_first_level_support(): void {
        support_model::set(support_model::COURSES);
        $helpdesk = $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk');

        // The central forum alone is not enough.
        support_course::create();
        $statuses = setup_steps::get_statuses();
        $this->assertSame(setup_steps::TODO, $statuses['forum']);
        $this->assertSame(setup_steps::TODO, $statuses['firstlevel']);

        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $helpdesk->create_supportforum(['forumid' => $forum->id]);
        $this->assertSame([(int) $forum->id], array_map('intval', array_keys(setup_steps::get_course_supportforums())));
        $statuses = setup_steps::get_statuses();
        $this->assertSame(setup_steps::DONE, $statuses['forum']);
        $this->assertSame(setup_steps::TODO, $statuses['firstlevel']);

        $helpdesk->create_supporter(['userid' => $this->getDataGenerator()->create_user()->id, 'courseid' => $course->id]);
        $this->assertSame(setup_steps::DONE, setup_steps::get_statuses()['firstlevel']);
    }
}
