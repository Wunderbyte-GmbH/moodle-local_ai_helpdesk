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
 * Tests for the AI assistant writing replies with the Wizard.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use advanced_testcase;
use context_module;
use context_system;
use local_ai_helpdesk\task\generate_ai_reply;
use stdClass;

/**
 * Tests for the AI assistant writing replies with the Wizard (local_wizard), with the scripted LLM of the Wizard.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\ai\wizard_engine
 * @covers     \local_ai_helpdesk\local\ai\assistant_role
 * @covers     \local_ai_helpdesk\local\wizard\helpdesk\skills\search_knowledge_skill
 */
final class wizard_engine_test extends advanced_testcase {
    /** @var stdClass the support course. */
    private stdClass $course;

    /** @var stdClass the support forum. */
    private stdClass $forum;

    /** @var stdClass the person who asks. */
    private stdClass $student;

    /** @var array what the scripted LLM was asked: user id and prompt. */
    private array $calls = [];

    /**
     * A support forum with a student, the Wizard as engine of the assistant in review mode.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        if (!wizard_engine::is_installed()) {
            $this->markTestSkipped('The Wizard (local_wizard) is not installed.');
        }
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->forum = $generator->create_module('forum', ['course' => $this->course->id]);
        $generator->get_plugin_generator('local_ai_helpdesk')->create_supportforum(['forumid' => $this->forum->id]);
        $this->student = $generator->create_and_enrol($this->course, 'student');
        set_config('aimode', assistant::MODE_REVIEW, 'local_ai_helpdesk');
        set_config('aiengine', engine_factory::WIZARD, 'local_ai_helpdesk');
    }

    /**
     * Remove the scripted LLM.
     *
     * @return void
     */
    protected function tearDown(): void {
        if (wizard_engine::is_installed()) {
            \local_wizard\local\wizard\services\llm\llm_call_service::set_test_responder(null);
        }
        parent::tearDown();
    }

    /**
     * Let the LLM of the Wizard answer every call with the same planner output.
     *
     * @param string $type the response type of the planner.
     * @param string $message
     * @return void
     */
    private function script(string $type, string $message): void {
        \local_wizard\local\wizard\services\llm\llm_call_service::set_test_responder(
            function ($actionclass, $prompt) use ($type, $message): string {
                global $USER;
                $this->calls[] = ['userid' => (int) $USER->id, 'prompt' => (string) $prompt];
                return json_encode([
                    'response_type' => $type,
                    'message' => $message,
                    'commands' => [],
                    'user_lang' => 'en',
                ]);
            }
        );
    }

    /**
     * Ask a question in the support forum and let the assistant answer.
     *
     * @param string $message
     * @return stdClass the record of the reply.
     */
    private function ask(string $message): stdClass {
        global $DB;
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $this->course->id,
            'forum' => $this->forum->id,
            'userid' => $this->student->id,
            'name' => 'Cannot log in',
            'message' => $message,
        ]);
        \mod_forum\event\discussion_created::create([
            'context' => context_module::instance($this->forum->cmid),
            'objectid' => $discussion->id,
            'other' => ['forumid' => $this->forum->id],
        ])->trigger();
        $this->runAdhocTasks(generate_ai_reply::class);
        return $DB->get_record(assistant::TABLE, ['discussionid' => $discussion->id], '*', MUST_EXIST);
    }

    /**
     * The Wizard answers as the assistant account, in a conversation of its own, with the request.
     *
     * @return void
     */
    public function test_reply(): void {
        global $DB;
        $this->script('sufficient', "Use the **Forgotten password** link.\n[SURE]");

        $reply = $this->ask('I forgot my password.');

        $this->assertEquals(reply_status::PENDING, $reply->status, (string) $reply->error);
        $this->assertSame('wizard', $reply->engine);
        $this->assertSame('Use the **Forgotten password** link.', $reply->message);
        $this->assertEquals(1, $reply->confident);

        $agent = agent_user::find();
        $this->assertNotEmpty($this->calls);
        $this->assertSame((int) $agent->id, $this->calls[0]['userid']);
        $this->assertStringContainsString('I forgot my password.', implode("\n", array_column($this->calls, 'prompt')));

        $thread = $DB->get_record('local_wizard_ai_threads', ['status' => wizard_engine::CHANNEL . $reply->id]);
        $this->assertEquals($agent->id, $thread->userid);
        $this->assertEquals(\context_course::instance($this->course->id)->id, $thread->contextid);
        // The person who asked, as whom the task runs, is the current user again.
        $this->assertEquals($this->student->id, $GLOBALS['USER']->id);
    }

    /**
     * A question back is a reply, but never posted without review; a reply without the line is not sure.
     *
     * @return void
     */
    public function test_not_sure(): void {
        set_config('aimode', assistant::MODE_AUTO, 'local_ai_helpdesk');
        $this->script('clarification', "Which course do you mean?\n[SURE]");
        $reply = $this->ask('I cannot see my course.');
        $this->assertEquals(reply_status::PENDING, $reply->status);
        $this->assertSame('Which course do you mean?', $reply->message);
        $this->assertEquals(0, $reply->confident);

        $this->assertFalse(wizard_engine::parse('Try again later.', true)->confident);
        $this->assertFalse(wizard_engine::parse("Try again later.\n[unsure]", true)->confident);
        $this->assertSame('Try again later.', wizard_engine::parse("Try again later.\n[unsure]", true)->reply);
    }

    /**
     * Proposed changes and errors are no replies.
     *
     * @return void
     */
    public function test_no_changes(): void {
        wizard_engine::check_result(['response_type' => 'sufficient', 'message' => 'x']);
        wizard_engine::check_result(['response_type' => 'clarification', 'message' => 'x']);
        foreach (['confirmation_request', 'confirm_pending', ''] as $type) {
            try {
                wizard_engine::check_result(['response_type' => $type, 'message' => 'Shall I enrol you?']);
                $this->fail('A ' . $type . ' is no reply.');
            } catch (\moodle_exception $e) {
                $this->assertSame('aireply:wizardaction', $e->errorcode);
            }
        }

        // An error of the Wizard ends up with the reply.
        $this->script('error', 'The provider is down.');
        $reply = $this->ask('Please enrol me.');
        $this->assertEquals(reply_status::FAILED, $reply->status);
        $this->assertStringContainsString('The provider is down.', $reply->error);
    }

    /**
     * The role of the assistant allows the Wizard and reading skills, and always prohibits remembering.
     *
     * @return void
     */
    public function test_role(): void {
        $agent = agent_user::get();
        $system = context_system::instance();
        $forum = context_module::instance($this->forum->cmid);
        // Like every account, the assistant may remember things before it has the role.
        $this->assertTrue(has_capability('local/wizard:skill_wizard_remember', $system, $agent));

        $roleid = assistant_role::ensure($agent);
        $this->assertTrue(has_capability('local/wizard:useaiinstructions', $forum, $agent));
        $this->assertTrue(has_capability('local/wizard:skill_core_find_content', $forum, $agent));
        $this->assertTrue(has_capability('local/ai_helpdesk:skill_local_ai_helpdesk_search_knowledge', $forum, $agent));
        $this->assertFalse(has_capability('local/wizard:skill_wizard_remember', $forum, $agent));
        $this->assertFalse(has_capability('local/wizard:skill_course_create_course', $system, $agent));

        // An administrator allows remembering: the next reply prohibits it again; other changes stay.
        assign_capability('local/wizard:skill_wizard_remember', CAP_ALLOW, $roleid, $system->id, true);
        unassign_capability('local/wizard:skill_core_find_content', $roleid, $system->id);
        $system->mark_dirty();
        $this->assertEquals($roleid, assistant_role::ensure($agent));
        $this->assertFalse(has_capability('local/wizard:skill_wizard_remember', $forum, $agent));
        $this->assertFalse(has_capability('local/wizard:skill_core_find_content', $forum, $agent));

        assistant_role::delete();
        $this->assertFalse(user_has_role_assignment($agent->id, $roleid));
    }

    /**
     * The skill searches the knowledge base courses with the permissions of the user.
     *
     * @return void
     */
    public function test_search_knowledge_skill(): void {
        $generator = $this->getDataGenerator();
        $faq = $generator->create_course();
        $generator->create_module('page', ['course' => $faq->id, 'name' => 'Login problems', 'content' => 'Reset it.']);
        set_config('knowledgecourses', $faq->id, 'local_ai_helpdesk');

        \local_wizard\local\wizard\services\engine_alias_registrar::ensure_component_aliases('local_ai_helpdesk');
        $skill = new \local_ai_helpdesk\local\wizard\helpdesk\skills\search_knowledge_skill();
        $this->assertTrue($skill->is_read_only());
        $this->assertFalse($skill->check_structure([])['valid']);

        $this->setUser($this->student);
        $this->assertSame([], $skill->execute(['query' => 'login problems'], 1, (int) $this->student->id)['items']);
        $generator->enrol_user($this->student->id, $faq->id, 'student');
        $result = $skill->execute(['query' => 'login problems'], 1, (int) $this->student->id);
        $this->assertSame('Login problems', $result['items'][0]['title']);
        $this->assertStringContainsString('Login problems', $result['observation_full']);

        // The Wizard finds the skill and checks its capability.
        $registry = \local_wizard\local\wizard\skill_registry::make_default();
        $this->assertNotNull($registry->get_skill('local_ai_helpdesk.search_knowledge'));
    }
}
