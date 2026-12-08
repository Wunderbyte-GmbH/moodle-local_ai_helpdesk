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
 * Choose the support forum of a course category.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

use local_ai_helpdesk\form\category_forum_form;
use local_ai_helpdesk\local\supporter\course_support;
use local_ai_helpdesk\local\supportforum\category_forum;
use local_ai_helpdesk\output\support_levels;

$categoryid = required_param('categoryid', PARAM_INT);

$category = core_course_category::get($categoryid, MUST_EXIST, true);
$context = context_coursecat::instance($categoryid);

require_login();
require_capability('local/ai_helpdesk:choosecategoryforum', $context);

$url = new moodle_url('/local/ai_helpdesk/categoryforum.php', ['categoryid' => $categoryid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_category_by_id($categoryid);
$PAGE->set_pagelayout('admin');
$title = get_string('categoryforum', 'local_ai_helpdesk');
$PAGE->set_title($category->get_formatted_name() . ': ' . $title);
$PAGE->set_heading($category->get_formatted_name());
// As the settings of a category in core: the category is the active page of the navigation, this page a tab of it.
navigation_node::override_active_url(new moodle_url('/course/index.php', ['categoryid' => $categoryid]));
$PAGE->navbar->add($title);
$PAGE->set_primary_active_tab('home');
$PAGE->set_secondary_active_tab('local_ai_helpdesk_categoryforum');

$choices = category_forum::get_choices($categoryid);
$own = category_forum::get_for_category($categoryid);

$form = new category_forum_form($url, ['categoryid' => $categoryid, 'choices' => $choices]);
$form->set_data(['categoryid' => $categoryid, 'forumid' => $own ? (int) $own->forumid : 0]);
if ($data = $form->get_data()) {
    if (empty($data->forumid)) {
        category_forum::clear($categoryid);
    } else {
        category_forum::set($categoryid, (int) $data->forumid);
    }
    redirect($url, get_string('categoryforum:saved', 'local_ai_helpdesk'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string('categoryforum:description', 'local_ai_helpdesk'));
echo $OUTPUT->render(new support_levels([support_levels::REQUEST, support_levels::FIRSTLEVEL]));

// Where the requests of the courses of the category go now.
$current = category_forum::find_for_category($categoryid);
if ($current) {
    $cm = get_coursemodule_from_instance('forum', $current->forumid, $current->course, false, IGNORE_MISSING);
    $coursecontext = context_course::instance($current->course);
    $forumname = format_string($current->name, true, ['context' => $coursecontext]);
    $forumlink = $cm ? html_writer::link(new moodle_url('/mod/forum/view.php', ['id' => $cm->id]), $forumname) : $forumname;
    $coursename = format_string(get_course($current->course)->fullname, true, ['context' => $coursecontext]);
    $courselink = html_writer::link(new moodle_url('/course/view.php', ['id' => $current->course]), $coursename);
    if ((int) $current->servedcategory === $categoryid) {
        $text = get_string('categoryforum:current', 'local_ai_helpdesk', (object) [
            'forum' => $forumlink,
            'course' => $courselink,
        ]);
    } else {
        $parent = core_course_category::get((int) $current->servedcategory, IGNORE_MISSING, true);
        $text = get_string('categoryforum:inherited', 'local_ai_helpdesk', (object) [
            'category' => $parent ? $parent->get_formatted_name() : '',
            'forum' => $forumlink,
            'course' => $courselink,
        ]);
    }
    if (course_support::can_assign((int) $current->course)) {
        $text .= html_writer::empty_tag('br') . html_writer::link(
            new moodle_url('/local/ai_helpdesk/coursesupporters.php', ['courseid' => $current->course]),
            get_string('categoryforum:firstlevel', 'local_ai_helpdesk', $coursename)
        );
    }
} else {
    $text = get_string('categoryforum:none', 'local_ai_helpdesk');
}
echo html_writer::div($text, 'alert alert-info', ['data-region' => 'categoryforum-current']);

if (!$choices && !$own) {
    echo $OUTPUT->notification(get_string('categoryforum:nochoices', 'local_ai_helpdesk'), 'warning', false);
} else {
    $form->display();
}

echo $OUTPUT->footer();
