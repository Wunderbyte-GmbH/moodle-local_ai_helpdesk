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
 * The replies of the AI assistant that wait for the review of the current user.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

use local_ai_helpdesk\local\ai\assistant;

$url = new moodle_url('/local/ai_helpdesk/aireplies.php');
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
require_login();

$title = get_string('aireplies', 'local_ai_helpdesk');
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$rows = [];
foreach (assistant::get_pending_for_user() as $reply) {
    $discussion = $DB->get_record('forum_discussions', ['id' => $reply->discussionid]);
    if (!$discussion) {
        continue;
    }
    $context = assistant::get_context($reply);
    $rows[] = [
        'subject' => format_string($discussion->name, true, ['context' => $context]),
        'course' => format_string(get_course($discussion->course)->fullname, true, ['context' => $context]),
        'time' => userdate($reply->timemodified, get_string('strftimedatetimeshort', 'langconfig')),
        'confident' => !empty($reply->confident),
        'url' => (new moodle_url('/local/ai_helpdesk/aireply.php', ['id' => $reply->id]))->out(false),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ai_helpdesk/aireplies', ['hasrows' => !empty($rows), 'rows' => $rows]);
echo $OUTPUT->footer();
