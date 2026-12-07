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
 * The issue list of the platform team.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\reportbuilder\local\systemreports;

use core_reportbuilder\local\entities\course;
use core_reportbuilder\local\entities\user;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\local\report\action;
use core_reportbuilder\system_report;
use lang_string;
use local_ai_helpdesk\local\issue\status;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\reportbuilder\local\entities\issue;
use moodle_url;
use pix_icon;
use stdClass;

/**
 * The issue list of the platform team.
 *
 * One tab of the list at a time, see the constants. Every row carries a menu with what can be done with the
 * issue; the actions are handled by issues.php, which returns to the tab they were chosen on.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issues extends system_report {
    /** @var string Open issues the person looking is responsible for. */
    public const TAB_MINE = 'mine';

    /** @var string Open issues the person looking watches, without being responsible. */
    public const TAB_WATCHED = 'watched';

    /** @var string Every open issue. */
    public const TAB_OPEN = 'open';

    /** @var string Closed issues. */
    public const TAB_CLOSED = 'closed';

    /**
     * The tabs, in the order they are shown.
     *
     * @return string[]
     */
    public static function get_tabs(): array {
        return [self::TAB_MINE, self::TAB_WATCHED, self::TAB_OPEN, self::TAB_CLOSED];
    }

    /**
     * SQL that picks the issues of a tab.
     *
     * @param string $tab one of the constants.
     * @param string $alias of the table local_ai_helpdesk_issues.
     * @param int $userid the person looking.
     * @return array [sql, params]
     */
    public static function get_tab_condition(string $tab, string $alias, int $userid): array {
        // The report builder only takes parameters named by itself.
        $user = database::generate_param_name();
        $watcher = database::generate_param_name();
        $closed = status::CLOSED;
        $watched = "EXISTS (SELECT 1 FROM {local_ai_helpdesk_subscr} ws
                             WHERE ws.discussionid = {$alias}.discussionid AND ws.userid = :{$watcher})";
        switch ($tab) {
            case self::TAB_MINE:
                return ["{$alias}.status <> {$closed} AND {$alias}.currentsupporter = :{$user}", [$user => $userid]];
            case self::TAB_WATCHED:
                return [
                    "{$alias}.status <> {$closed} AND COALESCE({$alias}.currentsupporter, 0) <> :{$user} AND {$watched}",
                    [$user => $userid, $watcher => $userid],
                ];
            case self::TAB_CLOSED:
                return ["{$alias}.status = {$closed}", []];
            default:
                return ["{$alias}.status <> {$closed}", []];
        }
    }

    /**
     * Put the report together.
     *
     * @return void
     */
    protected function initialise(): void {
        global $USER;

        $issue = new issue();
        $issues = $issue->get_table_alias('local_ai_helpdesk_issues');
        $discussions = $issue->get_table_alias('forum_discussions');
        $this->set_main_table('local_ai_helpdesk_issues', $issues);
        $this->add_join("JOIN {forum_discussions} {$discussions} ON {$discussions}.id = {$issues}.discussionid");
        $this->add_entity($issue);

        $requester = $this->add_user_entity('requester', 'report:requester', "{$discussions}.userid");
        $supporter = $this->add_user_entity('supporter', 'issues:responsible', "{$issues}.currentsupporter");
        $accountmanager = $this->add_user_entity('accountmanager', 'issues:accountmanager', "{$issues}.accountmanager");

        $course = new course();
        $courses = $course->get_table_alias('course');
        $this->add_entity($course->add_join("JOIN {course} {$courses} ON {$courses}.id = {$discussions}.course"));

        $tab = $this->get_parameter('tab', self::TAB_OPEN, PARAM_ALPHA);
        [$sql, $params] = self::get_tab_condition($tab, $issues, (int) $USER->id);
        $this->add_base_condition_sql($sql, $params);

        // What the menu of each row needs to know about the issue.
        $userid = (int) $USER->id;
        $this->add_base_fields("{$issues}.discussionid, {$issues}.status, {$issues}.priority, {$issues}.currentsupporter, " .
            "CASE WHEN EXISTS (SELECT 1 FROM {local_ai_helpdesk_subscr} rs
                                 WHERE rs.discussionid = {$issues}.discussionid AND rs.userid = {$userid})
                  THEN 1 ELSE 0 END AS watched");

        $hasprio = (bool) get_config('local_ai_helpdesk', 'prioritylvl');
        $hasaccountmanagers = !empty(get_config('local_ai_helpdesk', 'accountmanagers'));
        $columns = array_merge(
            ['issue:subject', "{$requester}:fullnamewithlink", 'course:coursefullnamewithlink', 'issue:status'],
            $hasprio ? ['issue:priority'] : [],
            ["{$supporter}:fullnamewithlink"],
            $hasaccountmanagers ? ["{$accountmanager}:fullnamewithlink"] : [],
            ['issue:lastactivity']
        );
        $this->add_columns_from_entities($columns);

        // The people are named by their role rather than by what the column shows of them.
        $this->get_column("{$requester}:fullnamewithlink")->set_title(new lang_string('report:requester', 'local_ai_helpdesk'));
        $this->get_column('course:coursefullnamewithlink')->set_title(new lang_string('course'));
        $this->get_column("{$supporter}:fullnamewithlink")->set_title(new lang_string('issues:responsible', 'local_ai_helpdesk'));
        if ($hasaccountmanagers) {
            $this->get_column("{$accountmanager}:fullnamewithlink")
                ->set_title(new lang_string('issues:accountmanager', 'local_ai_helpdesk'));
        }

        // Nobody responsible means the whole platform team is, which the list says.
        $this->get_column("{$supporter}:fullnamewithlink")->add_callback(static function ($value): string {
            return (string) $value !== '' ? (string) $value
                : \html_writer::span(get_string('label:2ndlevel', 'local_ai_helpdesk'), 'text-muted');
        });

        $this->add_filters_from_entities(array_merge(
            ['issue:subject', 'issue:status'],
            $hasprio ? ['issue:priority'] : [],
            ["{$requester}:fullname", "{$supporter}:fullname", 'course:fullname', 'issue:lastactivity']
        ));

        $this->add_actions($tab, $hasprio);

        $this->set_initial_sort_column('issue:lastactivity', SORT_DESC);
        $this->set_default_no_results_notice(new lang_string('issues:none:' . $tab, 'local_ai_helpdesk'));
        $this->set_downloadable(true, get_string('issues', 'local_ai_helpdesk'));
    }

    /**
     * Join a person under an entity name of their own.
     *
     * @param string $name the name of the entity.
     * @param string $title string of local_ai_helpdesk naming the role of the person.
     * @param string $field the field holding the user id.
     * @return string the name of the entity.
     */
    private function add_user_entity(string $name, string $title, string $field): string {
        $user = (new user())
            ->set_entity_name($name)
            ->set_entity_title(new lang_string($title, 'local_ai_helpdesk'));
        $users = $user->get_table_alias('user');
        $this->add_entity($user->add_join("LEFT JOIN {user} {$users} ON {$users}.id = {$field}"));
        return $name;
    }

    /**
     * The menu of each row.
     *
     * @param string $tab the tab shown, to return to it.
     * @param bool $hasprio whether issues have a priority.
     * @return void
     */
    private function add_actions(string $tab, bool $hasprio): void {
        global $USER;
        $userid = (int) $USER->id;
        $url = fn(array $params): moodle_url => new moodle_url('/local/ai_helpdesk/issues.php', $params + [
            'tab' => $tab,
            'sesskey' => sesskey(),
        ]);
        $isopen = fn(stdClass $row): bool => (int) $row->status !== status::CLOSED;

        $this->add_action((new action(
            $url(['take' => ':discussionid']),
            new pix_icon('i/assignroles', ''),
            [],
            false,
            new lang_string('issue_assign_me', 'local_ai_helpdesk')
        ))->add_callback(fn(stdClass $row): bool => $isopen($row) && (int) $row->currentsupporter !== $userid));

        $this->add_action((new action(
            $url(['assign' => ':discussionid']),
            new pix_icon('t/email', ''),
            [],
            false,
            new lang_string('issue_watch', 'local_ai_helpdesk')
        ))->add_callback(fn(stdClass $row): bool => $isopen($row) && empty($row->watched)));

        $this->add_action((new action(
            $url(['unassign' => ':discussionid']),
            new pix_icon('t/emailno', ''),
            [],
            false,
            new lang_string('issue_unwatch', 'local_ai_helpdesk')
        ))->add_callback(fn(stdClass $row): bool => !empty($row->watched)));

        if ($hasprio) {
            $this->add_action_divider();
            foreach ([1 => 'low', 2 => 'mid', 3 => 'high'] as $level => $label) {
                $this->add_action((new action(
                    $url(['prio' => ':discussionid', 'lvl' => $level]),
                    new pix_icon('i/flagged', ''),
                    [],
                    false,
                    new lang_string('issues:setpriority:' . $label, 'local_ai_helpdesk')
                ))->add_callback(fn(stdClass $row): bool => $isopen($row) && (int) $row->priority !== $level));
            }
        }

        $this->add_action_divider();
        $this->add_action((new action(
            $url(['close' => ':discussionid']),
            new pix_icon('t/locked', ''),
            [],
            false,
            new lang_string('issue_close', 'local_ai_helpdesk')
        ))->add_callback($isopen));

        $this->add_action((new action(
            $url(['reopen' => ':discussionid']),
            new pix_icon('t/unlocked', ''),
            [],
            false,
            new lang_string('issue_reopen', 'local_ai_helpdesk')
        ))->add_callback(fn(stdClass $row): bool => !$isopen($row)));
    }

    /**
     * Closed issues are shown faded.
     *
     * @param stdClass $row
     * @return string
     */
    public function get_row_class(stdClass $row): string {
        return (int) $row->status === status::CLOSED ? 'text-muted' : '';
    }

    /**
     * Who may look at this report.
     *
     * @return bool
     */
    protected function can_view(): bool {
        return platform_team::can_view_issues();
    }
}
