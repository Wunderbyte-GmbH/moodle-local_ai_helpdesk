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
 * Forward a support issue to the second level, or revoke it again.
 *
 * @package    local_ai_helpdesk
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// This file forwards a forum discussion to the 2nd level support.

require_once('../../config.php');

use local_ai_helpdesk\local\issue\issue_manager;
require_once($CFG->libdir . '/adminlib.php');


$d = required_param('d', PARAM_INT);
$revoke = optional_param('revoke', 0, PARAM_BOOL);
$discussion = $DB->get_record('forum_discussions', ['id' => $d], '*', MUST_EXIST);
$courseid = $discussion->course;

$context = \context_course::instance($discussion->course);
$PAGE->set_context($context);
require_login($discussion->course);

$PAGE->set_url(new moodle_url('/local/ai_helpdesk/forward_2nd_level.php', ['d' => $d, 'revoke' => $revoke]));

$title = get_string(empty($revoke) ? 'issue_assign_nextlevel' : 'issue_revoke', 'local_ai_helpdesk');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$todiscussion = new moodle_url('/mod/forum/discuss.php', ['d' => $d]);
if (!has_capability('local/ai_helpdesk:canforward2ndlevel', $context)) {
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('local_ai_helpdesk/alert', [
        'content' => get_string('missing_permission', 'local_ai_helpdesk'),
        'type' => 'danger',
        'url' => $todiscussion->__toString(),
    ]);
} else {
    require_sesskey();
    if (empty($revoke)) {
        if (issue_manager::forward_to_second_level($d)) {
            redirect($todiscussion);
        } else {
            echo $OUTPUT->header();
            echo $OUTPUT->render_from_template('local_ai_helpdesk/alert', [
                'content' => get_string('issue_assign_nextlevel:error', 'local_ai_helpdesk'),
                'type' => 'danger',
                'url' => $todiscussion->__toString(),
            ]);
        }
    } else {
        if (issue_manager::revoke($d)) {
            redirect($todiscussion);
        } else {
            echo $OUTPUT->header();
            echo $OUTPUT->render_from_template('local_ai_helpdesk/alert', [
                'content' => get_string('issue_revoke:error', 'local_ai_helpdesk'),
                'type' => 'danger',
                'url' => $todiscussion->__toString(),
            ]);
        }
    }
}

echo $OUTPUT->footer();
