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
 * Set up the helpdesk step by step, and see how far it is set up.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use local_ai_helpdesk\form\platform_team_form;
use local_ai_helpdesk\form\setup_course_form;
use local_ai_helpdesk\local\setup\support_course;
use local_ai_helpdesk\local\setup\support_model;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\local\supportforum\registry;
use local_ai_helpdesk\output\setup_page;

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_ai_helpdesk_setup');
$url = new moodle_url('/local/ai_helpdesk/setup.php');

// The buttons of the steps, handled before any output so that a reload does not repeat them.
$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '') {
    require_sesskey();
    $message = '';
    switch ($action) {
        case 'model':
            $model = required_param('model', PARAM_ALPHA);
            if (!in_array($model, support_model::all(), true)) {
                throw new moodle_exception('invalidparameter', 'debug');
            }
            support_model::set($model);
            $message = get_string('setup:model:saved', 'local_ai_helpdesk');
            break;
        case 'createforum':
            // A second click, or a second tab, must not create a second course.
            $centralforumid = (int) get_config('local_ai_helpdesk', 'centralforum');
            if (!$centralforumid || !registry::is_supportforum($centralforumid)) {
                support_course::create();
                if (support_model::get() === support_model::NONE) {
                    support_model::set(support_model::CENTRAL);
                }
            }
            $message = get_string('setup:forum:created', 'local_ai_helpdesk');
            break;
        case 'separategroups':
            support_course::separate_central_forum();
            $message = get_string('setup:forum:separated', 'local_ai_helpdesk');
            break;
        default:
            throw new moodle_exception('invalidparameter', 'debug');
    }
    redirect($url, $message, null, notification::NOTIFY_SUCCESS);
}

$teamform = new platform_team_form($url);
if ($data = $teamform->get_data()) {
    $added = 0;
    foreach ((array) $data->userids as $userid) {
        if (platform_team::add((int) $userid, trim($data->supportlevel), !empty($data->autoassign)) !== null) {
            $added++;
        }
    }
    redirect($url, get_string('platformteam:added', 'local_ai_helpdesk', $added), null, notification::NOTIFY_SUCCESS);
}

$courseform = new setup_course_form($url);
if ($data = $courseform->get_data()) {
    redirect(new moodle_url('/local/ai_helpdesk/chooseforum.php', ['courseid' => $data->courseid]));
}

// The test request is filed in the same dialogue as everywhere else.
$PAGE->requires->js_call_amd('local_ai_helpdesk/actions', 'init');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('setup', 'local_ai_helpdesk'));
echo html_writer::tag('p', get_string('setup:intro', 'local_ai_helpdesk'), ['class' => 'lead']);
echo $OUTPUT->render(new setup_page($teamform, $courseform));
echo $OUTPUT->footer();
