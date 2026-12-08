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
 * Tests for the web service that delivers the support form.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\external;

use advanced_testcase;

/**
 * Tests for the web service that delivers the support form.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\external\create_form
 * @covers     \local_ai_helpdesk\form\issue_create_form
 */
final class create_form_test extends advanced_testcase {
    /**
     * A user gets the form with the fields the support dialogue fills in.
     *
     * @return void
     */
    public function test_form_is_rendered(): void {
        $this->resetAfterTest(true);
        set_config('faqread', 1, 'local_ai_helpdesk');

        $datagenerator = $this->getDataGenerator();
        $course = $datagenerator->create_course();
        $forum = $datagenerator->create_module('forum', ['course' => $course->id]);
        $datagenerator->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $forum->id]);
        $user = $datagenerator->create_user();
        $datagenerator->enrol_user($user->id, $course->id, 'student');
        $this->setUser($user);

        $html = create_form::execute('https://example.com/course/view.php', '', 0);

        $this->assertStringContainsString('id="local_ai_helpdesk_create_form"', $html);
        $this->assertStringContainsString('name="faqread"', $html);
        $this->assertStringContainsString('name="subject"', $html);
    }

    /**
     * The form offers the support forum of the course first, and that of its category if the course has none.
     *
     * @return void
     */
    public function test_the_forum_of_the_course_or_its_category_comes_first(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $datagenerator = $this->getDataGenerator();
        $category = $datagenerator->create_category();
        $supportcourse = $datagenerator->create_course(['category' => $category->id]);
        $categoryforum = $datagenerator->create_module('forum', ['course' => $supportcourse->id]);
        \local_ai_helpdesk\local\supportforum\category_forum::set($category->id, $categoryforum->id);

        $course = $datagenerator->create_course(['category' => $category->id]);
        $other = $datagenerator->create_course();
        $otherforum = $datagenerator->create_module('forum', ['course' => $other->id]);
        $datagenerator->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $otherforum->id]);

        $user = $datagenerator->create_user();
        $datagenerator->enrol_user($user->id, $course->id, 'student');
        $datagenerator->enrol_user($user->id, $other->id, 'student');
        $this->setUser($user);

        $html = create_form::execute('https://example.com/course/view.php', '', 0, (int) $course->id);
        $this->assertMatchesRegularExpression('/<option value="' . $categoryforum->id . '_0"[^>]*selected/', $html);

        $html = create_form::execute('https://example.com/course/view.php', '', 0, (int) $other->id);
        $this->assertMatchesRegularExpression('/<option value="' . $otherforum->id . '_0"[^>]*selected/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="' . $categoryforum->id . '_0"[^>]*selected/', $html);
    }
}
