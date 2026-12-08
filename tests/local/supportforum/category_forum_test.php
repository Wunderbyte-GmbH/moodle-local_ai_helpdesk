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
 * Tests for the support forums of course categories.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\supportforum;

use advanced_testcase;
use local_ai_helpdesk\external\create_issue;
use local_ai_helpdesk\local\request\own_group;
use local_ai_helpdesk\local\setup\finding;
use local_ai_helpdesk\local\setup\setup_status;
use stdClass;

/**
 * Tests for the support forums of course categories.
 *
 * The faculty has a support course with a forum, the institute is a subcategory of the faculty with a law course,
 * and the other category has nothing to do with either.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\supportforum\category_forum
 * @covers     \local_ai_helpdesk\local\supportforum\registry
 * @covers     \local_ai_helpdesk\local\request\own_group
 * @covers     \local_ai_helpdesk\local\navigation
 */
final class category_forum_test extends advanced_testcase {
    /** @var stdClass the top category. */
    private $faculty;

    /** @var stdClass a subcategory of the faculty. */
    private $institute;

    /** @var stdClass a category apart. */
    private $other;

    /** @var stdClass the support course of the faculty. */
    private $supportcourse;

    /** @var stdClass the forum of the support course. */
    private $forum;

    /** @var stdClass a course in the institute. */
    private $lawcourse;

    /** @var stdClass a course in the other category. */
    private $othercourse;

    /** @var stdClass a student of the law course. */
    private $student;

    /**
     * The categories, courses and the forum.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('spamprotectionthreshold', 60, 'local_ai_helpdesk');
        set_config('spamprotectionlimit', 100, 'local_ai_helpdesk');

        $generator = $this->getDataGenerator();
        $this->faculty = $generator->create_category(['name' => 'Faculty of Law']);
        $this->institute = $generator->create_category(['name' => 'Institute', 'parent' => $this->faculty->id]);
        $this->other = $generator->create_category(['name' => 'Medicine']);

        $this->supportcourse = $generator->create_course(['category' => $this->faculty->id, 'fullname' => 'Law support']);
        $this->forum = $generator->create_module('forum', ['course' => $this->supportcourse->id, 'name' => 'Ask us']);
        $this->lawcourse = $generator->create_course(['category' => $this->institute->id]);
        $this->othercourse = $generator->create_course(['category' => $this->other->id]);

        $this->student = $generator->create_user();
        $generator->enrol_user($this->student->id, $this->lawcourse->id, 'student');
    }

    /**
     * A forum serves its category and the subcategories, in separate groups, as a support forum.
     */
    public function test_a_forum_serves_its_category_and_the_subcategories(): void {
        $this->assertTrue(category_forum::set($this->faculty->id, $this->forum->id));

        $this->assertTrue(registry::is_supportforum($this->forum->id));
        $this->assertSame((int) $this->faculty->id, category_forum::get_served_category($this->forum->id));
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        $this->assertEquals(SEPARATEGROUPS, groups_get_activity_groupmode($cm));

        $this->assertEquals($this->forum->id, category_forum::get_for_category($this->faculty->id)->forumid);
        $this->assertNull(category_forum::get_for_category($this->institute->id), 'The institute has none of its own.');
        $this->assertEquals($this->forum->id, category_forum::find_for_category($this->institute->id)->forumid);
        $this->assertNull(category_forum::find_for_category($this->other->id));

        $found = category_forum::find_for_courses([$this->lawcourse->id, $this->othercourse->id]);
        $this->assertSame([(int) $this->lawcourse->id], array_keys($found));
    }

    /**
     * A subcategory with a forum of its own uses that one.
     */
    public function test_the_nearest_category_wins(): void {
        $generator = $this->getDataGenerator();
        $institutecourse = $generator->create_course(['category' => $this->institute->id]);
        $instituteforum = $generator->create_module('forum', ['course' => $institutecourse->id]);

        $this->assertTrue(category_forum::set($this->faculty->id, $this->forum->id));
        $this->assertTrue(category_forum::set($this->institute->id, $instituteforum->id));

        $this->assertEquals($instituteforum->id, category_forum::find_for_category($this->institute->id)->forumid);
        $this->assertEquals($this->forum->id, category_forum::find_for_category($this->faculty->id)->forumid);
        $this->assertEquals(
            $instituteforum->id,
            category_forum::find_for_courses([$this->lawcourse->id])[$this->lawcourse->id]->forumid
        );
    }

    /**
     * Only the forums of the courses inside the category can serve it, and not the central one or one of another category.
     */
    public function test_the_forums_that_can_serve_a_category(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $lawforum = $generator->create_module('forum', ['course' => $this->lawcourse->id]);
        $otherforum = $generator->create_module('forum', ['course' => $this->othercourse->id]);
        $central = $generator->create_module('forum', ['course' => $this->supportcourse->id]);
        $generator->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $central->id]);
        set_config('centralforum', $central->id, 'local_ai_helpdesk');
        // The forum for news of a course is no place for requests.
        $news = $DB->get_field('forum', 'id', ['course' => $this->lawcourse->id, 'type' => 'news']);

        $choices = category_forum::get_choices($this->faculty->id);
        $this->assertArrayHasKey($this->forum->id, $choices);
        $this->assertArrayHasKey($lawforum->id, $choices, 'Subcategories count.');
        $this->assertArrayNotHasKey($otherforum->id, $choices);
        $this->assertArrayNotHasKey($central->id, $choices);
        if ($news) {
            $this->assertArrayNotHasKey($news, $choices);
        }

        $this->assertFalse(category_forum::set($this->faculty->id, $otherforum->id));
        $this->assertFalse(registry::is_supportforum($otherforum->id));

        // A forum serving the institute is not offered to the faculty.
        $this->assertTrue(category_forum::set($this->institute->id, $lawforum->id));
        $this->assertArrayNotHasKey($lawforum->id, category_forum::get_choices($this->faculty->id));
        $this->assertArrayHasKey($lawforum->id, category_forum::get_choices($this->institute->id));
    }

    /**
     * Choosing another forum replaces the first, and clearing leaves the forum a support forum of its course.
     */
    public function test_replace_and_clear(): void {
        $second = $this->getDataGenerator()->create_module('forum', ['course' => $this->supportcourse->id]);

        $this->assertTrue(category_forum::set($this->faculty->id, $this->forum->id));
        $this->assertTrue(category_forum::set($this->faculty->id, $second->id));
        $this->assertEquals($second->id, category_forum::get_for_category($this->faculty->id)->forumid);
        $this->assertSame(0, category_forum::get_served_category($this->forum->id));

        category_forum::clear($this->faculty->id);
        $this->assertNull(category_forum::get_for_category($this->faculty->id));
        $this->assertTrue(registry::is_supportforum($second->id));
    }

    /**
     * The forum is offered to the people of the courses of the category, named after it, and nobody else.
     */
    public function test_the_forum_is_offered_to_the_courses_of_the_category(): void {
        category_forum::set($this->faculty->id, $this->forum->id);

        $targets = registry::get_potential_targets($this->student->id);
        $this->assertArrayHasKey($this->forum->id, $targets);
        $this->assertTrue($targets[$this->forum->id]->categoryforum);
        $this->assertSame('Faculty of Law > Ask us', $targets[$this->forum->id]->name);
        $this->assertSame([], $targets[$this->forum->id]->potentialgroups);
        $this->assertFalse($targets[$this->forum->id]->postto2ndlevel);

        $outsider = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($outsider->id, $this->othercourse->id, 'student');
        $this->assertArrayNotHasKey($this->forum->id, registry::get_potential_targets($outsider->id));

        // A hidden course would enrol people into a course they cannot enter.
        update_course((object) ['id' => $this->supportcourse->id, 'visible' => 0]);
        $this->assertArrayNotHasKey($this->forum->id, registry::get_potential_targets($this->student->id));
    }

    /**
     * The forum of the course comes first, the forum of its category if the course has none.
     */
    public function test_the_preferred_target(): void {
        category_forum::set($this->faculty->id, $this->forum->id);
        $targets = registry::get_potential_targets($this->student->id);
        $this->assertSame((int) $this->forum->id, registry::get_preferred_target($targets, (int) $this->lawcourse->id));
        $this->assertSame(0, registry::get_preferred_target($targets, (int) $this->othercourse->id));
        $this->assertSame(0, registry::get_preferred_target($targets, SITEID));

        $ownforum = $this->getDataGenerator()->create_module('forum', ['course' => $this->lawcourse->id]);
        registry::enable($ownforum->id);
        $targets = registry::get_potential_targets($this->student->id);
        $this->assertArrayHasKey($this->forum->id, $targets, 'Both are offered.');
        $this->assertSame((int) $ownforum->id, registry::get_preferred_target($targets, (int) $this->lawcourse->id));
    }

    /**
     * A request in the forum of a category enrols the person in its course, in a group of their own.
     */
    public function test_a_request_goes_into_a_group_of_ones_own(): void {
        global $DB;
        category_forum::set($this->faculty->id, $this->forum->id);
        $second = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($second->id, $this->lawcourse->id, 'student');

        $discussions = [];
        foreach ([$this->student, $second] as $user) {
            $this->setUser($user);
            $reply = create_issue::execute(
                'Printer is broken',
                'It does not print.',
                $this->forum->id . '_0',
                0,
                '',
                '',
                'https://example.com/course/view.php?id=' . $this->lawcourse->id,
                '',
                null,
                null
            );
            $this->assertGreaterThan(0, $reply['discussionid']);
            $discussions[$user->id] = $DB->get_record('forum_discussions', ['id' => $reply['discussionid']], '*', MUST_EXIST);
        }

        $coursecontext = \context_course::instance($this->supportcourse->id);
        foreach ([$this->student, $second] as $user) {
            $discussion = $discussions[$user->id];
            $this->assertEquals($this->forum->id, $discussion->forum);
            $this->assertTrue(is_enrolled($coursecontext, $user));
            $group = $DB->get_record('groups', ['id' => $discussion->groupid], '*', MUST_EXIST);
            $this->assertSame(own_group::get_name($user), $group->name);
            $this->assertTrue(groups_is_member($group->id, $user->id));
        }
        $this->assertNotEquals($discussions[$this->student->id]->groupid, $discussions[$second->id]->groupid);
    }

    /**
     * Deleting a category forgets its forum, whether its content is deleted or moved.
     */
    public function test_deleting_the_category_forgets_its_forum(): void {
        $generator = $this->getDataGenerator();
        $instituteforum = $generator->create_module('forum', ['course' => $this->lawcourse->id]);
        category_forum::set($this->institute->id, $instituteforum->id);

        \core_course_category::get($this->institute->id)->delete_move($this->faculty->id);

        $this->assertSame(0, category_forum::get_served_category($instituteforum->id));
        $this->assertTrue(registry::is_supportforum($instituteforum->id), 'It stays the support forum of its course.');

        $medicineforum = $generator->create_module('forum', ['course' => $this->othercourse->id]);
        category_forum::set($this->other->id, $medicineforum->id);
        \core_course_category::get($this->other->id)->delete_full(false);
        $this->assertNull(category_forum::get_for_category($this->other->id));
    }

    /**
     * Making the forum of a category the central one ends its service to the category.
     */
    public function test_the_central_forum_serves_no_category(): void {
        category_forum::set($this->faculty->id, $this->forum->id);
        $this->assertTrue(registry::enable_central($this->forum->id));
        $this->assertSame(0, category_forum::get_served_category($this->forum->id));
    }

    /**
     * The setup check warns about a forum without separate groups and a forum outside its category.
     */
    public function test_the_setup_check(): void {
        category_forum::set($this->faculty->id, $this->forum->id);
        $this->assertSame([], $this->get_category_findings());

        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        \local_ai_helpdesk\local\setup\support_course::set_groupmode((int) $cm->id, (int) $cm->course, NOGROUPS);
        $this->assertCount(1, $this->get_category_findings());

        move_courses([$this->supportcourse->id], $this->other->id);
        $this->assertCount(2, $this->get_category_findings());
    }

    /**
     * Only who may choose the forum of a category finds the page in the administration of the category.
     */
    public function test_the_category_administration_links_the_page(): void {
        global $DB;
        $manager = $this->getDataGenerator()->create_user();
        $managerrole = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $context = \context_coursecat::instance($this->faculty->id);
        role_assign($managerrole, $manager->id, $context->id);

        foreach ([[$manager, true], [$this->student, false]] as [$user, $expected]) {
            $this->setUser($user);
            $node = \navigation_node::create('Category');
            \local_ai_helpdesk\local\navigation::extend_category($node, $context);
            $this->assertSame($expected, (bool) $node->get('local_ai_helpdesk_categoryforum'));
        }
        $this->setUser($manager);
        $node = \navigation_node::create('Category');
        \local_ai_helpdesk\local\navigation::extend_category($node, \context_coursecat::instance($this->other->id));
        $this->assertFalse($node->get('local_ai_helpdesk_categoryforum'), 'Not in a category the manager does not manage.');
    }

    /**
     * The findings of the setup check about the forums of categories.
     *
     * @return array
     */
    private function get_category_findings(): array {
        return array_values(array_filter(
            setup_status::get_findings(),
            fn(finding $finding): bool => $finding->key === 'categoryforum'
        ));
    }
}
