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
 * Manage the members of the second and third level support team.
 *
 * @package    local_ai_helpdesk
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk;

use core\output\notification;
use local_ai_helpdesk\form\platform_team_form;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\output\support_levels;
use moodle_url;

require_once('../../config.php');

// This page maintains the platform wide team only. First level support of a single course is
// assigned in that course, see /local/ai_helpdesk/coursesupporters.php.
require_admin();

$context = \context_system::instance();
$url = new moodle_url('/local/ai_helpdesk/choosesupporters.php');
$PAGE->set_context($context);
$PAGE->set_url($url);

$title = get_string('supporters', 'local_ai_helpdesk');
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->navbar->add(get_string('administrationsite'), new moodle_url('/admin/search.php'));
$PAGE->navbar->add(get_string('plugins', 'core_admin'), new moodle_url('/admin/category.php', ['category' => 'modules']));
$PAGE->navbar->add(get_string('localplugins'), new moodle_url('/admin/category.php', ['category' => 'localplugins']));
$PAGE->navbar->add(
    get_string('pluginname', 'local_ai_helpdesk'),
    new moodle_url('/admin/settings.php', ['section' => 'local_ai_helpdesk_settings'])
);
$PAGE->navbar->add($title, $url);

// Changes to a member of the team, from the rows of the table.
$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '') {
    require_sesskey();
    $id = required_param('id', PARAM_INT);
    if ($action === 'remove') {
        $success = platform_team::remove($id);
    } else {
        $success = platform_team::update(
            $id,
            optional_param('supportlevel', '', PARAM_TEXT),
            optional_param('autoassign', false, PARAM_BOOL)
        );
    }
    redirect(
        $url,
        get_string($success ? 'changes_saved_successfully' : 'changes_saved_fail', 'local_ai_helpdesk'),
        null,
        $success ? notification::NOTIFY_SUCCESS : notification::NOTIFY_ERROR
    );
}

$form = new platform_team_form($url);
if ($data = $form->get_data()) {
    $added = 0;
    foreach ((array) $data->userids as $userid) {
        if (platform_team::add((int) $userid, trim($data->supportlevel), !empty($data->autoassign)) !== null) {
            $added++;
        }
    }
    redirect($url, get_string('platformteam:added', 'local_ai_helpdesk', $added), null, notification::NOTIFY_SUCCESS);
}

// Only the platform team: the first level of a course is assigned in that course.
$namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
$sql = "SELECT s.id, s.userid, s.supportlevel, s.autoassign, $namefields
          FROM {local_ai_helpdesk_supporters} s
          JOIN {user} u ON u.id = s.userid
         WHERE s.courseid = :courseid
           AND u.deleted = 0
      ORDER BY u.lastname ASC, u.firstname ASC";
$supporters = [];
foreach ($DB->get_records_sql($sql, ['courseid' => platform_team::COURSE_ID]) as $row) {
    $supporters[] = [
        'id' => $row->id,
        'fullname' => fullname($row),
        'profileurl' => (new moodle_url('/user/profile.php', ['id' => $row->userid]))->out(false),
        'supportlevel' => $row->supportlevel,
        'level' => get_string('platformteam:level:' . ($row->supportlevel === '' ? 'second' : 'third'), 'local_ai_helpdesk'),
        'lookslikelevel' => platform_team::looks_like_level($row->supportlevel),
        'autoassign' => !empty($row->autoassign),
    ];
}

echo $OUTPUT->header();
echo \html_writer::tag('p', get_string('platformteam:description', 'local_ai_helpdesk'));
echo $OUTPUT->render(new support_levels([support_levels::SECONDLEVEL, support_levels::THIRDLEVEL]));
echo $OUTPUT->render_from_template('local_ai_helpdesk/choosesupporters', [
    'supporters' => $supporters,
    'hassupporters' => !empty($supporters),
    'sesskey' => sesskey(),
    'actionurl' => $url->out(false),
]);
echo $OUTPUT->heading(get_string('platformteam:add', 'local_ai_helpdesk'), 3);
$form->display();
echo $OUTPUT->footer();
