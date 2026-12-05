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
 * Review a reply the AI assistant wrote: post it, changed or not, or discard it.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

use local_ai_helpdesk\form\aireply_form;
use local_ai_helpdesk\local\ai\assistant;
use local_ai_helpdesk\local\ai\reply_status;
use local_ai_helpdesk\local\ai\request;

$id = required_param('id', PARAM_INT);

$url = new moodle_url('/local/ai_helpdesk/aireply.php', ['id' => $id]);
$PAGE->set_url($url);
require_login();

$reply = $DB->get_record(assistant::TABLE, ['id' => $id], '*', MUST_EXIST);
$context = assistant::get_context($reply);
if (!$context) {
    throw new moodle_exception('invalidrecord', 'error', '', assistant::TABLE);
}
// The platform team is not enrolled in the support courses, so being a supporter is what counts.
if (!assistant::can_review($reply)) {
    throw new required_capability_exception($context, 'local/ai_helpdesk:reviewaireplies', 'nopermissions', '');
}

$discussion = $DB->get_record('forum_discussions', ['id' => $reply->discussionid], '*', MUST_EXIST);
$discussionurl = new moodle_url('/mod/forum/discuss.php', ['d' => $discussion->id], 'p' . $reply->postid);
$listurl = new moodle_url('/local/ai_helpdesk/aireplies.php');

// Reviewers need not be enrolled in the course, so the page stays outside of it, like issue.php.
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$title = get_string('aireply:review', 'local_ai_helpdesk');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($discussion->name, true, ['context' => $context]));
$PAGE->navbar->add(get_string('aireplies', 'local_ai_helpdesk'), $listurl);
$PAGE->navbar->add($title, $url);

$form = new aireply_form($url);
if ($form->is_cancelled()) {
    redirect($listurl);
}
if ((int) $reply->status === reply_status::PENDING && ($data = $form->get_data())) {
    require_sesskey();
    if (!empty($data->discard)) {
        assistant::discard($reply, (int) $USER->id);
        redirect($listurl, get_string('aireply:discarded', 'local_ai_helpdesk'), null, \core\output\notification::NOTIFY_INFO);
    }
    $postid = assistant::post($reply, trim($data->message), (int) $USER->id);
    redirect(
        new moodle_url('/mod/forum/discuss.php', ['d' => $discussion->id], 'p' . $postid),
        get_string('aireply:posted', 'local_ai_helpdesk'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);

$request = request::from_post((int) $reply->postid);
$labels = [
    request::ROLE_PERSON => get_string('aireply:role:person', 'local_ai_helpdesk'),
    request::ROLE_SUPPORT => get_string('aireply:role:support', 'local_ai_helpdesk'),
    request::ROLE_ASSISTANT => get_string('aireply:role:assistant', 'local_ai_helpdesk'),
];
$sources = json_decode((string) $reply->sources, true) ?: [];
echo $OUTPUT->render_from_template('local_ai_helpdesk/aireply_review', [
    'discussionurl' => $discussionurl->out(false),
    'history' => array_map(fn(array $post): array => [
        'role' => $labels[$post['role']],
        'text' => $post['text'],
    ], $request ? $request->history : []),
    'hassources' => !empty($sources),
    'sources' => array_values($sources),
    'confident' => !empty($reply->confident),
]);

if ((int) $reply->status === reply_status::PENDING) {
    $form->set_data(['id' => $reply->id, 'message' => $reply->message]);
    $form->display();
} else {
    $states = [
        reply_status::POSTED => 'posted',
        reply_status::DISCARDED => 'discarded',
        reply_status::FAILED => 'failed',
        reply_status::OUTDATED => 'outdated',
        reply_status::QUEUED => 'queued',
    ];
    echo $OUTPUT->notification(
        get_string('aireply:state:' . $states[(int) $reply->status], 'local_ai_helpdesk'),
        \core\output\notification::NOTIFY_INFO
    );
    echo html_writer::link($listurl, get_string('aireplies', 'local_ai_helpdesk'), ['class' => 'btn btn-secondary']);
}

echo $OUTPUT->footer();
