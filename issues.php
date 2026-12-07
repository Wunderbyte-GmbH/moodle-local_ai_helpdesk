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
 * Overview of all support issues for the support team.
 *
 * @package    local_ai_helpdesk
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

use core_reportbuilder\system_report_factory;
use local_ai_helpdesk\local\issue\issue_manager;
use local_ai_helpdesk\local\issue\subscriptions;
use local_ai_helpdesk\local\setup\finding;
use local_ai_helpdesk\local\setup\setup_status;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\reportbuilder\local\systemreports\issues;

$context = \context_system::instance();
$PAGE->set_context($context);
require_login();
$PAGE->set_url(new moodle_url('/local/ai_helpdesk/issues.php'));
$PAGE->requires->js_call_amd('local_ai_helpdesk/actions', 'init');
$title = get_string('issues', 'local_ai_helpdesk');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$issupportteam = platform_team::can_view_issues();
$tab = optional_param('tab', '', PARAM_ALPHA);
if (!in_array($tab, issues::get_tabs(), true)) {
    $tab = '';
}

// Handle all actions before any output is sent, so we can redirect afterwards (post/redirect/get).
// Without the redirect a reload or the back button would trigger the same action again, which for
// close and reopen means another status post in the discussion and another round of notifications.
if ($issupportteam) {
    $assign = optional_param('assign', 0, PARAM_INT); // Discussion id we want to assign to.
    $unassign = optional_param('unassign', 0, PARAM_INT); // Discussion id we want to unassign from.
    $take = optional_param('take', 0, PARAM_INT); // Discussion id we want to take over ourselves.
    $reopen = optional_param('reopen', 0, PARAM_INT); // Discussion id we want to reopen.
    $close = optional_param('close', 0, PARAM_INT); // Discussion id we want to close.
    $prio = optional_param('prio', 0, PARAM_INT); // Discussion id we want to set the priority for.
    $lvl = optional_param('lvl', 0, PARAM_INT); // The priority level to set.

    if (
        !empty($assign) || !empty($unassign) || !empty($take)
        || !empty($reopen) || !empty($close) || !empty($prio)
    ) {
        require_sesskey();

        // Only act on discussions that actually are registered as an issue.
        $isissue = function (int $discussionid) use ($DB): bool {
            return !empty($discussionid)
                && $DB->record_exists('local_ai_helpdesk_issues', ['discussionid' => $discussionid]);
        };

        if ($isissue($assign)) {
            subscriptions::add($assign);
        }
        if ($isissue($unassign)) {
            subscriptions::remove($unassign);
        }
        if ($isissue($take)) {
            issue_manager::set_current_supporter($take, $USER->id);
            subscriptions::add($take);
        }
        if ($isissue($reopen)) {
            issue_manager::reopen($reopen);
        }
        if ($isissue($close)) {
            issue_manager::close($close);
        }
        if (!empty($lvl) && $isissue($prio)) {
            issue_manager::set_priority($prio, $lvl);
        }

        // Back to where the action was chosen: the issue page, or the tab of the list.
        $returnto = optional_param('returnto', 0, PARAM_INT);
        if ($returnto && $isissue($returnto)) {
            redirect(new moodle_url('/local/ai_helpdesk/issue.php', ['d' => $returnto]));
        }
        redirect(new moodle_url($PAGE->url, $tab ? ['tab' => $tab] : []));
    }

    // Holiday mode is handled here as well, so its form can redirect just like every other action.
    if (get_config('local_ai_helpdesk', 'holidaymodeenabled')) {
        // Holiday mode decides whether escalation reaches somebody, so it belongs to the
        // platform team row. A course assignment carries no holiday of its own, and with the
        // unique key that row is unambiguous.
        $supporterconditions = [
            'userid' => $USER->id,
            'courseid' => platform_team::COURSE_ID,
        ];
        $supporter = $DB->get_record('local_ai_helpdesk_supporters', $supporterconditions);
        if (!empty($supporter->id)) {
            $holidaymodeform = new \local_ai_helpdesk\form\holidaymode_form();
            $holidaymodeend = optional_param('holidaymodeend', 0, PARAM_INT);
            if (!empty($holidaymodeend)) {
                require_sesskey();
                $DB->set_field('local_ai_helpdesk_supporters', 'holidaymode', 0, $supporterconditions);
                redirect($PAGE->url);
            } else if ($holidaymodedata = $holidaymodeform->get_data()) {
                // The date_time_selector hands us a timestamp, and get_data() has checked the sesskey.
                $DB->set_field(
                    'local_ai_helpdesk_supporters',
                    'holidaymode',
                    (int) $holidaymodedata->holidaymode,
                    $supporterconditions
                );
                redirect($PAGE->url);
            } else if (!empty($supporter->holidaymode) && $supporter->holidaymode < time()) {
                // Expired holiday mode - invalidate it.
                $supporter->holidaymode = 0;
                $DB->set_field('local_ai_helpdesk_supporters', 'holidaymode', 0, $supporterconditions);
            }
        }
    }
}

echo $OUTPUT->header();

if (!$issupportteam) {
    echo $OUTPUT->render_from_template('local_ai_helpdesk/alert', [
        'content' => get_string('missing_permission', 'local_ai_helpdesk'),
        'type' => 'danger',
        'url' => new moodle_url('/my'),
    ]);
} else {
    if (is_siteadmin()) {
        // Whatever keeps requests from reaching the platform team, where the platform team looks for them.
        $problems = setup_status::filter(setup_status::get_findings(), [finding::ERROR, finding::WARNING]);
        if ($problems) {
            echo setup_status::render($problems);
            echo html_writer::tag('p', html_writer::link(
                new moodle_url('/local/ai_helpdesk/setup.php'),
                get_string('setup', 'local_ai_helpdesk'),
                ['class' => 'btn btn-secondary']
            ));
        }
    }
    // Holiday mode was already handled before any output was sent, this only renders it.
    if (!empty($supporter->id) && !empty($holidaymodeform)) {
        $supporter->holidayform = $holidaymodeform->render();
        $supporter->wwwroot = $CFG->wwwroot;
        $supporter->uniqid = uniqid();
        $supporter->sesskey = sesskey();
        echo $OUTPUT->render_from_template('local_ai_helpdesk/holidaymode', $supporter);
    }
    // Each tab with the number of its issues; the first visit opens the own issues, if there are any.
    $counts = [];
    foreach (issues::get_tabs() as $key) {
        [$where, $params] = issues::get_tab_condition($key, 'i', (int) $USER->id);
        $counts[$key] = $DB->count_records_sql(
            "SELECT COUNT(1)
               FROM {local_ai_helpdesk_issues} i
               JOIN {forum_discussions} d ON d.id = i.discussionid
              WHERE $where",
            $params
        );
    }
    if ($tab === '') {
        $tab = $counts[issues::TAB_MINE] ? issues::TAB_MINE : issues::TAB_OPEN;
    }
    $tabs = [];
    foreach ($counts as $key => $count) {
        $tabs[] = [
            'key' => $key,
            'name' => get_string('issues:tab:' . $key, 'local_ai_helpdesk'),
            'count' => $count,
            'url' => (new moodle_url($PAGE->url, ['tab' => $key]))->out(false),
            'active' => $key === $tab,
        ];
    }
    echo $OUTPUT->render_from_template('local_ai_helpdesk/issues_tabs', ['tabs' => $tabs]);

    $report = system_report_factory::create(issues::class, $context, '', '', 0, ['tab' => $tab]);
    echo $report->output();
}

echo $OUTPUT->footer();
