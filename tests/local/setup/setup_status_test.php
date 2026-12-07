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

use core\check\result;
use local_ai_helpdesk\check\setup;
use local_ai_helpdesk\local\ai\assistant;
use local_ai_helpdesk\local\ai\engine;
use local_ai_helpdesk\local\ai\engine_factory;
use local_ai_helpdesk\local\ai\request;
use local_ai_helpdesk\local\ai\suggestion;

/**
 * Tests of the setup check: what keeps requests from reaching somebody.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\setup\setup_status
 * @covers     \local_ai_helpdesk\check\setup
 */
final class setup_status_test extends \advanced_testcase {
    /**
     * Reset between tests.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Forget the engine of a test.
     *
     * @return void
     */
    protected function tearDown(): void {
        engine_factory::set_for_testing(null);
        parent::tearDown();
    }

    /**
     * The findings by what was checked.
     *
     * @return finding[] keyed by key.
     */
    private function findings(): array {
        $findings = [];
        foreach (setup_status::get_findings() as $finding) {
            $findings[$finding->key] = $finding;
        }
        return $findings;
    }

    /**
     * A forum in a new course.
     *
     * @param int $groupmode
     * @return \stdClass the forum with its cmid.
     */
    private function create_forum(int $groupmode = SEPARATEGROUPS): \stdClass {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        return $generator->create_module('forum', ['course' => $course->id, 'groupmode' => $groupmode]);
    }

    /**
     * A fresh install sends every request by e-mail, and says so.
     *
     * @return void
     */
    public function test_without_a_support_forum_requests_go_by_mail(): void {
        set_config('requestemail', 'helpdesk@example.com', 'local_ai_helpdesk');

        $this->assertFalse(setup_status::is_set_up());
        $findings = $this->findings();
        $this->assertSame(finding::ERROR, $findings['supportforum']->level);
        $this->assertStringContainsString('helpdesk@example.com', $findings['supportforum']->message);
        $this->assertSame('supportforum', setup_status::get_findings()[0]->key, 'The worst comes first.');

        $result = (new setup())->get_result();
        $this->assertSame(result::ERROR, $result->get_status());
        $this->assertStringContainsString('helpdesk@example.com', $result->get_details());
    }

    /**
     * A central forum in separate groups with a platform team leaves nothing to say.
     *
     * @return void
     */
    public function test_a_complete_setup_has_no_findings(): void {
        $forum = $this->create_forum();
        $helpdesk = $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk');
        $helpdesk->create_supportforum(['forumid' => $forum->id, 'central' => 1]);
        $helpdesk->create_supporter(['userid' => $this->getDataGenerator()->create_user()->id]);

        $this->assertTrue(setup_status::is_set_up());
        $this->assertSame([], setup_status::get_findings());
        $this->assertSame(result::OK, (new setup())->get_result()->get_status());
    }

    /**
     * The central forum has to keep the requests of people apart.
     *
     * @return void
     */
    public function test_the_central_forum_needs_separate_groups(): void {
        $forum = $this->create_forum(VISIBLEGROUPS);
        $helpdesk = $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk');
        $helpdesk->create_supportforum(['forumid' => $forum->id, 'central' => 1]);
        $helpdesk->create_supporter(['userid' => $this->getDataGenerator()->create_user()->id]);

        $finding = $this->findings()['centralforum'];
        $this->assertSame(finding::WARNING, $finding->level);
        $this->assertStringContainsString('update=' . $forum->cmid, $finding->export_for_template()['links'][0]['url']);
        $this->assertSame(result::WARNING, (new setup())->get_result()->get_status());
    }

    /**
     * Without a central forum, people outside the support courses send e-mails.
     *
     * @return void
     */
    public function test_without_a_central_forum_some_requests_go_by_mail(): void {
        $forum = $this->create_forum();
        $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $forum->id]);

        $this->assertTrue(setup_status::is_set_up());
        $this->assertSame(finding::INFO, $this->findings()['centralforum']->level);

        // A central forum that was deleted is worse.
        set_config('centralforum', $forum->id + 1000, 'local_ai_helpdesk');
        $this->assertSame(finding::WARNING, $this->findings()['centralforum']->level);
    }

    /**
     * Forwarded requests need somebody in the platform team, and somebody to be assigned.
     *
     * @return void
     */
    public function test_the_platform_team(): void {
        $forum = $this->create_forum();
        $helpdesk = $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk');
        $helpdesk->create_supportforum(['forumid' => $forum->id, 'central' => 1]);

        $this->assertSame(finding::WARNING, $this->findings()['platformteam']->level);

        $helpdesk->create_supporter(['userid' => $this->getDataGenerator()->create_user()->id, 'autoassign' => 0]);
        $this->assertSame(finding::INFO, $this->findings()['platformteam']->level);

        $helpdesk->create_supporter(['userid' => $this->getDataGenerator()->create_user()->id]);
        $this->assertArrayNotHasKey('platformteam', $this->findings());
    }

    /**
     * Members whose area reads like a level are named, other areas are fine.
     *
     * @return void
     */
    public function test_an_area_that_reads_like_a_level(): void {
        $forum = $this->create_forum();
        $helpdesk = $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk');
        $helpdesk->create_supportforum(['forumid' => $forum->id, 'central' => 1]);
        $specialist = $this->getDataGenerator()->create_user(['firstname' => 'Tom', 'lastname' => 'Tech']);
        $helpdesk->create_supporter(['userid' => $specialist->id, 'supportlevel' => 'Technical']);
        $this->assertArrayNotHasKey('platformteamarea', $this->findings());

        $misread = $this->getDataGenerator()->create_user(['firstname' => 'Fiona', 'lastname' => 'First']);
        $helpdesk->create_supporter(['userid' => $misread->id, 'supportlevel' => '1st Level']);
        $finding = $this->findings()['platformteamarea'];
        $this->assertSame(finding::WARNING, $finding->level);
        $this->assertStringContainsString('Fiona First ("1st Level")', $finding->message);
        $this->assertStringNotContainsString('Tom Tech', $finding->message);
        $this->assertArrayNotHasKey('platformteam', $this->findings());
    }

    /**
     * Support courses without first level support are named, the central forum is not.
     *
     * @return void
     */
    public function test_support_courses_without_first_level(): void {
        $generator = $this->getDataGenerator();
        $helpdesk = $generator->get_plugin_generator('local_ai_helpdesk');
        $central = $this->create_forum();
        $helpdesk->create_supportforum(['forumid' => $central->id, 'central' => 1]);
        $helpdesk->create_supporter(['userid' => $generator->create_user()->id]);
        $forum = $this->create_forum();
        $helpdesk->create_supportforum(['forumid' => $forum->id]);

        $links = $this->findings()['firstlevel']->export_for_template()['links'];
        $this->assertCount(1, $links);
        $this->assertStringContainsString('courseid=' . $forum->course, $links[0]['url']);

        $helpdesk->create_supporter(['userid' => $generator->create_user()->id, 'courseid' => $forum->course]);
        $this->assertArrayNotHasKey('firstlevel', $this->findings());
    }

    /**
     * An AI assistant that is on but cannot write is pointed out.
     *
     * @return void
     */
    public function test_an_ai_assistant_without_engine(): void {
        $forum = $this->create_forum();
        $helpdesk = $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk');
        $helpdesk->create_supportforum(['forumid' => $forum->id, 'central' => 1]);
        $helpdesk->create_supporter(['userid' => $this->getDataGenerator()->create_user()->id]);
        set_config('aimode', assistant::MODE_REVIEW, 'local_ai_helpdesk');

        engine_factory::set_for_testing($this->engine(false));
        $this->assertSame(finding::WARNING, $this->findings()['aiassistant']->level);

        engine_factory::set_for_testing($this->engine(true));
        $this->assertArrayNotHasKey('aiassistant', $this->findings());
    }

    /**
     * Site administrators are told on the pages of the site administration, until there is a support forum.
     *
     * @covers \local_ai_helpdesk\hook_callbacks::before_http_headers
     * @return void
     */
    public function test_site_administrators_are_told(): void {
        global $PAGE;
        $this->setAdminUser();
        $PAGE->set_url('/admin/search.php');
        $PAGE->set_pagelayout('admin');
        $PAGE->set_pagetype('admin-search');
        $hook = new \core\hook\output\before_http_headers($PAGE->get_renderer('core'));

        \local_ai_helpdesk\hook_callbacks::before_http_headers($hook);
        $notifications = \core\notification::fetch();
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString('/local/ai_helpdesk/setup.php', $notifications[0]->get_message());

        // Not on other pages, not on the setup page, not for others, and no more once there is a support forum.
        $PAGE->set_pagelayout('standard');
        \local_ai_helpdesk\hook_callbacks::before_http_headers($hook);
        $PAGE->set_pagelayout('admin');
        $PAGE->set_pagetype('admin-local-ai_helpdesk-setup');
        \local_ai_helpdesk\hook_callbacks::before_http_headers($hook);
        $PAGE->set_pagetype('admin-search');
        $this->setUser($this->getDataGenerator()->create_user());
        \local_ai_helpdesk\hook_callbacks::before_http_headers($hook);
        $this->setAdminUser();
        $forum = $this->create_forum();
        $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $forum->id]);
        \local_ai_helpdesk\hook_callbacks::before_http_headers($hook);
        $this->assertCount(0, \core\notification::fetch());
    }

    /**
     * Requests going by e-mail on purpose are no reason to warn anybody.
     *
     * @covers \local_ai_helpdesk\hook_callbacks::before_http_headers
     * @return void
     */
    public function test_email_only_on_purpose_is_set_up(): void {
        global $PAGE;
        support_model::set(support_model::MAIL);

        $this->assertTrue(setup_status::is_set_up());
        $this->assertSame([], setup_status::get_findings());
        $this->assertSame(result::OK, (new setup())->get_result()->get_status());

        $this->setAdminUser();
        $PAGE->set_url('/admin/search.php');
        $PAGE->set_pagelayout('admin');
        $PAGE->set_pagetype('admin-search');
        $hook = new \core\hook\output\before_http_headers($PAGE->get_renderer('core'));
        \local_ai_helpdesk\hook_callbacks::before_http_headers($hook);
        $this->assertCount(0, \core\notification::fetch());
    }

    /**
     * Who chose one central forum is warned when it is missing; who chose forums in courses only told.
     *
     * @return void
     */
    public function test_the_central_model_needs_the_central_forum(): void {
        $forum = $this->create_forum();
        $this->getDataGenerator()->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $forum->id]);

        support_model::set(support_model::COURSES);
        $this->assertSame(finding::INFO, $this->findings()['centralforum']->level);
        support_model::set(support_model::CENTRAL);
        $this->assertSame(finding::WARNING, $this->findings()['centralforum']->level);
    }

    /**
     * An engine that can or cannot write.
     *
     * @param bool $available
     * @return engine
     */
    private function engine(bool $available): engine {
        return new class ($available) implements engine {
            /**
             * Create the engine.
             *
             * @param bool $available
             */
            public function __construct(
                /** @var bool whether it can write */
                private bool $available
            ) {
            }

            /**
             * The name.
             *
             * @return string
             */
            public function get_name(): string {
                return 'test';
            }

            /**
             * Whether it can write.
             *
             * @return bool
             */
            public function is_available(): bool {
                return $this->available;
            }

            /**
             * Never asked here.
             *
             * @param request $request
             * @return suggestion
             */
            public function generate(request $request): suggestion {
                throw new \coding_exception('Not used');
            }
        };
    }
}
