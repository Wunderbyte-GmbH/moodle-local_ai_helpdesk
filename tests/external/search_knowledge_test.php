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
 * Tests for the web service that suggests knowledge while a request is typed.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\external;

use advanced_testcase;
use core_external\external_api;

/**
 * Tests for the web service that suggests knowledge while a request is typed.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\external\search_knowledge
 */
final class search_knowledge_test extends advanced_testcase {
    /**
     * A knowledge base course open to guests, with one page.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $CFG->docroot = 'https://docs.moodle.org';
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Reset your password', 'content' => 'Use the link.']);
        set_config('knowledgecourses', $course->id, 'local_ai_helpdesk');
        set_config('knowledgesuggestions', 1, 'local_ai_helpdesk');
        set_config('knowledgemoodledocs', 1, 'local_ai_helpdesk');
        $this->setAdminUser();
    }

    /**
     * Content comes first, then the links to the documentation, in the structure the service declares.
     *
     * @return void
     */
    public function test_execute(): void {
        $result = search_knowledge::execute('reset password', 'login-index');
        $result = external_api::clean_returnvalue(search_knowledge::execute_returns(), $result);
        $this->assertCount(3, $result['results']);
        $this->assertSame('Reset your password', $result['results'][0]['title']);
        $this->assertStringEndsWith('/login/index', $result['results'][1]['url']);

        set_config('knowledgesuggestions', 0, 'local_ai_helpdesk');
        $this->assertSame(['results' => []], search_knowledge::execute('reset password', 'login-index'));
    }

    /**
     * Without logging in the service answers only when the guest mode is on.
     *
     * @return void
     */
    public function test_guest_mode(): void {
        $this->setUser(0);
        set_config('guestmodeenabled', 0, 'local_ai_helpdesk');
        try {
            search_knowledge::execute('reset password');
            $this->fail('The service answered without logging in.');
        } catch (\moodle_exception $e) {
            $this->assertSame('guestmodedisabled', $e->errorcode);
        }

        set_config('guestmodeenabled', 1, 'local_ai_helpdesk');
        $result = search_knowledge::execute('reset password');
        // Not logged in, the course is closed to the visitor: only the documentation is offered.
        $this->assertCount(1, $result['results']);
        $this->assertStringContainsString('docs.moodle.org', $result['results'][0]['url']);
    }
}
