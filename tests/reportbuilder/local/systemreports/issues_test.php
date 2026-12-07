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

namespace local_ai_helpdesk\reportbuilder\local\systemreports;

use advanced_testcase;
use core_reportbuilder\system_report_factory;
use local_ai_helpdesk\local\issue\status;
use local_ai_helpdesk\local\issue\subscriptions;

/**
 * Tests of the issue list of the platform team.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\reportbuilder\local\systemreports\issues
 * @covers     \local_ai_helpdesk\reportbuilder\local\entities\issue
 */
final class issues_test extends advanced_testcase {
    /**
     * The list of a tab, as HTML.
     *
     * @param string $tab
     * @return string
     */
    private function render_tab(string $tab): string {
        // The manager keeps the report of a page; each tab is a page of its own.
        \core_reportbuilder\manager::reset_caches();
        $report = system_report_factory::create(issues::class, \context_system::instance(), '', '', 0, ['tab' => $tab]);
        return $report->output();
    }

    /**
     * Every tab shows its issues: the own open ones, the watched ones of others, all open ones and the closed ones.
     *
     * @return void
     */
    public function test_tabs(): void {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/local/ai_helpdesk/issues.php');
        set_config('prioritylvl', 1, 'local_ai_helpdesk');
        $generator = $this->getDataGenerator();
        $helpdesk = $generator->get_plugin_generator('local_ai_helpdesk');
        $me = $generator->create_user();
        $colleague = $generator->create_user();
        $helpdesk->create_supporter(['userid' => $me->id]);
        $helpdesk->create_supporter(['userid' => $colleague->id]);
        $course = $generator->create_course();
        $forum = $generator->create_module('forum', ['course' => $course->id]);
        $helpdesk->create_supportforum(['forumid' => $forum->id]);

        $helpdesk->create_issue(['forumid' => $forum->id, 'subject' => 'Mine open', 'currentsupporter' => $me->id]);
        $helpdesk->create_issue(['forumid' => $forum->id, 'subject' => 'Mine closed', 'currentsupporter' => $me->id,
            'status' => status::CLOSED]);
        $watched = $helpdesk->create_issue(['forumid' => $forum->id, 'subject' => 'Watched open',
            'currentsupporter' => $colleague->id]);
        $helpdesk->create_issue(['forumid' => $forum->id, 'subject' => 'Nobody open']);

        $this->setUser($me);
        subscriptions::add($watched->discussionid, $me->id);

        $mine = $this->render_tab(issues::TAB_MINE);
        $this->assertStringContainsString('Mine open', $mine);
        $this->assertStringNotContainsString('Mine closed', $mine);
        $this->assertStringNotContainsString('Watched open', $mine);
        // Somebody's own issue offers no taking over, but closing it.
        $this->assertStringNotContainsString(get_string('issue_assign_me', 'local_ai_helpdesk'), $mine);
        $this->assertStringContainsString(get_string('issue_close', 'local_ai_helpdesk'), $mine);
        $this->assertStringContainsString(get_string('issues:setpriority:high', 'local_ai_helpdesk'), $mine);

        $watchedtab = $this->render_tab(issues::TAB_WATCHED);
        $this->assertStringContainsString('Watched open', $watchedtab);
        $this->assertStringNotContainsString('Mine open', $watchedtab);
        $this->assertStringContainsString(get_string('issue_unwatch', 'local_ai_helpdesk'), $watchedtab);

        $open = $this->render_tab(issues::TAB_OPEN);
        foreach (['Mine open', 'Watched open', 'Nobody open'] as $subject) {
            $this->assertStringContainsString($subject, $open);
        }
        $this->assertStringNotContainsString('Mine closed', $open);
        $this->assertStringContainsString(get_string('label:2ndlevel', 'local_ai_helpdesk'), $open);
        $this->assertStringContainsString(get_string('issue_assign_me', 'local_ai_helpdesk'), $open);

        $closed = $this->render_tab(issues::TAB_CLOSED);
        $this->assertStringContainsString('Mine closed', $closed);
        $this->assertStringNotContainsString('Mine open', $closed);
        $this->assertStringContainsString(get_string('issue_reopen', 'local_ai_helpdesk'), $closed);
        $this->assertStringNotContainsString(get_string('issue_close', 'local_ai_helpdesk'), $closed);
    }

    /**
     * Nobody outside the platform team may open the list.
     *
     * @return void
     */
    public function test_only_the_platform_team_may_view(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\core_reportbuilder\exception\report_access_exception::class);
        $this->render_tab(issues::TAB_OPEN);
    }
}
