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
 * Edit a post belonging to a support issue.
 *
 * @package    local_ai_helpdesk
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/mod/forum/lib.php');

use local_ai_helpdesk\local\issue\issue_manager;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\local\supportforum\registry;

// We fake a forum discussion here.
// This code is mainly taken from /mod/forum/discuss.php.
$d = optional_param('d', 0, PARAM_INT); // Discussionid.
$discussion = optional_param('discussion', 0, PARAM_INT); // Discussionid.
$discussionid = $discussion ?: $d;

$edit   = required_param('edit', PARAM_INT);

$url = new moodle_url('/local/ai_helpdesk/editpost.php', ['discussion' => $discussionid, 'edit' => $edit]);
$PAGE->set_url($url);

$context = \context_system::instance();
$PAGE->set_context($context);
require_login();

$issue = issue_manager::get($discussionid);
$discussion = $DB->get_record('forum_discussions', ['id' => $discussionid], '*', MUST_EXIST);
$PAGE->set_title($discussion->name);
$PAGE->set_heading($discussion->name);

// Supporters may edit the posts of an issue, and of nothing else: the post has to belong to
// this discussion, and the discussion has to be an issue in a support forum.
$editable = platform_team::is_member()
    && !empty($issue->id)
    && registry::is_supportforum($discussion->forum)
    && $DB->record_exists('forum_posts', ['id' => $edit, 'discussion' => $discussionid]);

if (!$editable) {
    echo $OUTPUT->header();
    $tocmurl = new moodle_url('/course/view.php', ['id' => $discussion->course]);
    echo $OUTPUT->render_from_template('local_ai_helpdesk/alert', [
        'content' => get_string('missing_permission', 'local_ai_helpdesk'),
        'type' => 'danger',
        'url' => $tocmurl->__toString(),
    ]);
} else {
    $course = $DB->get_record('course', ['id' => $discussion->course], '*', MUST_EXIST);
    $forum = $DB->get_record('forum', ['id' => $discussion->forum], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('forum', $forum->id, $course->id, false, MUST_EXIST);
    $post = $DB->get_record('forum_posts', ['discussion' => $discussionid, 'parent' => 0]);
    $coursecontext = \context_course::instance($forum->course);
    $modcontext = \context_module::instance($cm->id);

    $PAGE->set_title("$course->shortname: " . format_string($discussion->name));
    $PAGE->set_heading($course->fullname);

    $options = [];

    $vaultfactory = \mod_forum\local\container::get_vault_factory();
    $discussionvault = $vaultfactory->get_discussion_vault();
    $vdiscussion = $discussionvault->get_from_id($discussionid);
    $discussion = $DB->get_record('forum_discussions', ['id' => $discussionid]);

    if (!$vdiscussion) {
        throw new \moodle_exception('invaliddiscussionid', 'forum');
    }

    $forumvault = $vaultfactory->get_forum_vault();
    $vforum = $forumvault->get_from_id($vdiscussion->get_forum_id());
    $forum = $DB->get_record('forum', ['id' => $vdiscussion->get_forum_id()]);

    if (!$forum) {
        throw new \moodle_exception('invalidforumid', 'forum');
    }

    $course = get_course($forum->course);
    $cm = get_coursemodule_from_instance('forum', $forum->id, 0, false, MUST_EXIST);


    $postvault = $vaultfactory->get_post_vault();
    if (!$vpost = $postvault->get_from_id($edit)) {
        throw new moodle_exception("notexists", 'forum', "$CFG->wwwroot/mod/forum/view.php?f={$vforum->get_id()}");
    }
    $post = $DB->get_record('forum_posts', ['id' => $edit]);

    $thresholdwarning = forum_check_throttling($vforum, $cm);
    $mformpost = new \local_ai_helpdesk\form\post_form($CFG->wwwroot . '/local/ai_helpdesk/editpost.php?d=' .
        $discussionid . '&edit=' . $edit, [
            'course' => $course,
            'cm' => $cm,
            'coursecontext' => $coursecontext,
            'modcontext' => $modcontext,
            'forum' => $forum,
            'post' => '',
            'subscribe' => 0,
            'thresholdwarning' => $thresholdwarning,
            'edit' => $edit,
        ], 'post', '', ['id' => 'mformforum']);

    $formheading = '';
    if (!empty($parent)) {
        $heading = get_string("yourreply", "forum");
        $formheading = get_string('reply', 'forum');
    } else {
        if ($forum->type == 'qanda') {
            $heading = get_string('yournewquestion', 'forum');
        } else {
            $heading = get_string('yournewtopic', 'forum');
        }
    }

    $draftitemid = \file_get_submitted_draft_itemid('attachments');
    \file_prepare_draft_area(
        $draftitemid,
        $modcontext->id,
        'mod_forum',
        'attachment',
        $post->id,
        \local_ai_helpdesk\form\post_form::attachment_options($forum)
    );

    $draftideditor = file_get_submitted_draft_itemid('message');
    $currenttext = file_prepare_draft_area(
        $draftideditor,
        $modcontext->id,
        'mod_forum',
        'post',
        $post->id,
        \local_ai_helpdesk\form\post_form::editor_options($modcontext, $post->id),
        $post->message
    );
    $mformpost->set_data(
        [
            'attachments' => $draftitemid,
            'general' => $heading,
            'subject' => $post->subject,
            'message' => [
                'text' => $currenttext,
                'format' => editors_get_preferred_format(),
                'itemid' => $draftideditor,
            ],
            'mailnow' => 1,
            'userid' => $post->userid,
            'parent' => $post->parent,
            'discussion' => $discussionid,
            'course' => $course->id,
            'forum' => $forum->id,
            'edit' => $edit,
            'itemid' => 0,
        ]
        + (isset($post->format) ? ['format' => $post->format] : [])
        + (isset($discussion->timestart) ? ['timestart' => $discussion->timestart] : [])
        + (isset($discussion->timeend) ? ['timeend' => $discussion->timeend] : [])
        + (isset($discussion->pinned) ? ['pinned' => $discussion->pinned] : [])
        + (isset($post->groupid) ? ['groupid' => $post->groupid] : [])
        + (isset($discussion->id) ? ['discussion' => $discussion->id] : [])
    );
    if ($mformpost->is_cancelled()) {
        redirect($CFG->wwwroot . '/local/ai_helpdesk/issue.php?d=' . $discussion->id);
    } else if ($fromform = $mformpost->get_data()) {
        if (empty($SESSION->fromurl)) {
            $errordestination = $PAGE->url->__toString();
        } else {
            $errordestination = $SESSION->fromurl;
        }

        $post->timestart     = isset($discussion->timestart) ? $discussion->timestart : 0;
        $post->timeend       = isset($discussion->timeend) ? $discussion->timeend : 0;
        $post->itemid        = $fromform->message['itemid'];
        $post->messageformat = $fromform->message['format'];
        $post->message       = $fromform->message['text'];
        // WARNING: the $fromform->message array has been overwritten, do not use it anymore!
        $post->messagetrust  = trusttext_trusted($modcontext);

        if (!forum_update_post($post, $mformpost)) {
            throw new moodle_exception("couldnotupdate", "forum", $errordestination);
        }
        // Move uploaded files manually.
        file_save_draft_area_files(
            $fromform->attachments,
            $modcontext->id,
            'mod_forum',
            'attachment',
            $post->id,
            \local_ai_helpdesk\form\post_form::editor_options($modcontext, $post->id)
        );
        file_save_draft_area_files(
            $fromform->attachments,
            $modcontext->id,
            'mod_forum',
            'post',
            $post->id,
            \local_ai_helpdesk\form\post_form::editor_options($modcontext, $post->id)
        );

        forum_trigger_post_updated_event($post, $discussion, $modcontext, $forum);

        if ($USER->id === $vpost->get_author_id()) {
            $message = get_string("postupdated", "forum");
        } else {
            $realuser = \core_user::get_user($vpost->get_author_id());
            $message = get_string("editedpostupdated", "forum", fullname($realuser));
        }

        $discussionurl = $CFG->wwwroot . '/local/ai_helpdesk/issue.php?d=' . $discussionid;

        redirect(
            $discussionurl,
            $message,
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
        exit;
    }
    echo $OUTPUT->header();
    $mformpost->display();
}

echo $OUTPUT->footer();
