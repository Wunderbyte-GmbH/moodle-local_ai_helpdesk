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
 * Mark a forum of a course as a support forum.
 *
 * @package    local_ai_helpdesk
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\local\supportforum\registry;
use local_ai_helpdesk\output\support_levels;
require_once($CFG->libdir . '/adminlib.php');

$courseid = required_param('courseid', PARAM_INT);
$forumid = optional_param('forumid', 0, PARAM_INT);
$state = optional_param('state', 0, PARAM_INT);
$central = optional_param('central', 0, PARAM_INT);

$context = context_course::instance($courseid);
$PAGE->set_context($context);
require_login($courseid);
$PAGE->set_url(new moodle_url('/local/ai_helpdesk/chooseforum.php', ['courseid' => $courseid]));

$PAGE->requires->js_call_amd('local_ai_helpdesk/actions', 'init');

$title = get_string('supportforum:choose', 'local_ai_helpdesk');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$isadmin = is_siteadmin();

// Handle the choice before any output is sent, so we can redirect afterwards
// (post/redirect/get). Without it a reload would toggle the forum a second time.
if ($isadmin && !empty($forumid)) {
    require_sesskey();

    $dedicatedsupporter = optional_param('dedicatedsupporter', 0, PARAM_INT);
    if (!empty($dedicatedsupporter)) {
        if (registry::set_dedicated_supporter($forumid, $dedicatedsupporter)) {
            redirect(
                $PAGE->url,
                get_string('dedicatedsupporter:successfully_set', 'local_ai_helpdesk'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        redirect(
            $PAGE->url,
            get_string('dedicatedsupporter:not_successfully_set', 'local_ai_helpdesk'),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }

    switch ($state) {
        case 1:
            registry::enable($forumid);
            break;
        case -1:
            registry::disable($forumid);
            break;
    }
    switch ($central) {
        case 1:
            registry::enable_central($forumid);
            break;
        case -1:
            registry::disable_central($forumid);
            break;
    }

    redirect($PAGE->url);
}

echo $OUTPUT->header();

if (!$isadmin) {
    $tocmurl = new moodle_url('/course/view.php', ['id' => $courseid]);
    echo $OUTPUT->render_from_template('local_ai_helpdesk/alert', [
        'content' => get_string('missing_permission', 'local_ai_helpdesk'),
        'type' => 'danger',
        'url' => $tocmurl->__toString(),
    ]);
} else {
    echo html_writer::tag('p', get_string('supportforum:choose:description', 'local_ai_helpdesk'));
    echo $OUTPUT->render(new support_levels([support_levels::REQUEST]));
    $links = [html_writer::link(
        new moodle_url('/local/ai_helpdesk/coursesupporters.php', ['courseid' => $courseid]),
        get_string('supportforum:choose:firstlevel', 'local_ai_helpdesk')
    )];
    // A forum of the course can serve its whole category as well.
    $course = get_course($courseid);
    if ($course->category) {
        $links[] = html_writer::link(
            new moodle_url('/local/ai_helpdesk/categoryforum.php', ['categoryid' => $course->category]),
            get_string('supportforum:choose:category', 'local_ai_helpdesk')
        );
    }
    echo html_writer::tag('p', implode(' · ', $links));

    // A dedicated supporter takes escalated tickets, so only the platform team qualifies.
    $sql = "SELECT userid, supportlevel
                FROM {local_ai_helpdesk_supporters}
                WHERE courseid = :courseid
                ORDER BY supportlevel ASC";
    $supporters = array_values($DB->get_records_sql($sql, ['courseid' => platform_team::COURSE_ID]));
    foreach ($supporters as &$supporter) {
        $u = $DB->get_record('user', ['id' => $supporter->userid]);
        $supporter->userfullname = fullname($u);
        $supporter->firstname = $u->firstname;
        $supporter->lastname = $u->lastname;
        $supporter->email = $u->email;
        if (empty($supporter->supportlevel)) {
            $supporter->supportlevel = get_string('label:2ndlevel', 'local_ai_helpdesk');
        }
    }

    $sql = "SELECT id,name,course
                FROM {forum}
                WHERE course=?
                    AND type='general'
                ORDER BY name ASC";
    $forums = array_values($DB->get_records_sql($sql, [$courseid]));

    $centralforum = get_config('local_ai_helpdesk', 'centralforum');

    foreach ($forums as &$forum) {
        $state = $DB->get_record('local_ai_helpdesk', ['forumid' => $forum->id]);
        $forum->state = (!empty($state->id));
        $forum->statecentral = (!empty($centralforum) && $centralforum == $forum->id);
        $forum->dedicatedsupporter = !empty($state->dedicatedsupporter) ? $state->dedicatedsupporter : 0;
        $forum->servedcategory = '';
        $forum->servedcategoryurl = '';
        $servedcategory = !empty($state->servedcategory)
            ? core_course_category::get((int) $state->servedcategory, IGNORE_MISSING, true)
            : null;
        if ($servedcategory) {
            $forum->servedcategory = get_string('categoryforum:serves', 'local_ai_helpdesk', $servedcategory->get_formatted_name());
            $forum->servedcategoryurl = (new moodle_url(
                '/local/ai_helpdesk/categoryforum.php',
                ['categoryid' => $servedcategory->id]
            ))->out(false);
        }
        $forum->supporters = json_decode(json_encode($supporters));
        if (!empty($forum->dedicatedsupporter)) {
            foreach ($forum->supporters as &$supporter) {
                $supporter->selected = $forum->dedicatedsupporter == $supporter->userid;
            }
        }
    }

    echo $OUTPUT->render_from_template(
        'local_ai_helpdesk/chooseforum',
        ['forums' => $forums, 'wwwroot' => $CFG->wwwroot, 'sesskey' => sesskey()]
    );
}

echo $OUTPUT->footer();
