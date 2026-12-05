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
 * Tests that a reply on the issue page can only go into that issue.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk;

use advanced_testcase;
use local_ai_helpdesk\local\issue\issue_manager;

/**
 * Tests that a reply on the issue page can only go into that issue.
 *
 * issue.php takes the post replied to from its URL. Without the check, a supporter could
 * point the reply form at any discussion of the site and post there.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\issue\issue_manager::require_reply_target
 */
final class reply_target_test extends advanced_testcase {
    /** @var \stdClass the discussion of an issue. */
    private $issuediscussion;

    /** @var \stdClass a discussion in a forum that has nothing to do with the helpdesk. */
    private $otherdiscussion;

    /**
     * Set up an issue, and a discussion elsewhere.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $supportforum = $generator->create_module('forum', ['course' => $course->id]);
        $generator->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $supportforum->id]);
        $issue = $generator->get_plugin_generator('local_ai_helpdesk')->create_issue(['forumid' => $supportforum->id]);
        $this->issuediscussion = $DB->get_record('forum_discussions', ['id' => $issue->discussionid], '*', MUST_EXIST);

        $othercourse = $generator->create_course();
        $otherforum = $generator->create_module('forum', ['course' => $othercourse->id]);
        $this->otherdiscussion = $generator->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $othercourse->id,
            'forum' => $otherforum->id,
            'userid' => get_admin()->id,
        ]);
    }

    /**
     * A post of the issue may be replied to.
     *
     * @return void
     */
    public function test_a_post_of_the_issue_is_accepted(): void {
        issue_manager::require_reply_target($this->issuediscussion->id, $this->issuediscussion->firstpost);
        $this->assertTrue(true, 'No exception means the reply may be posted.');
    }

    /**
     * A post of another discussion cannot be replied to from the page of the issue.
     *
     * @return void
     */
    public function test_a_post_elsewhere_is_refused(): void {
        $this->expectException(\moodle_exception::class);
        issue_manager::require_reply_target($this->issuediscussion->id, $this->otherdiscussion->firstpost);
    }

    /**
     * A discussion that is no issue cannot be replied to through the helpdesk.
     *
     * @return void
     */
    public function test_a_discussion_without_issue_is_refused(): void {
        $this->expectException(\moodle_exception::class);
        issue_manager::require_reply_target($this->otherdiscussion->id, $this->otherdiscussion->firstpost);
    }
}
