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
 * Fill the first level of every support course from the eligibility rule.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

use local_ai_helpdesk\local\supporter\course_support;
require_once($CFG->libdir . '/adminlib.php');

$apply = optional_param('apply', 0, PARAM_BOOL);

admin_externalpage_setup('local_ai_helpdesk_seedfirstlevel');

$url = new moodle_url('/local/ai_helpdesk/seedfirstlevel.php');

if ($apply) {
    require_sesskey();
    $applied = course_support::seed_from_capabilities(false);
    $added = array_sum(array_column($applied, 'toadd'));
    redirect(
        $url,
        get_string('seedfirstlevel:done', 'local_ai_helpdesk', $added),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$report = course_support::seed_from_capabilities(true);
$pending = array_sum(array_column($report, 'toadd'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('seedfirstlevel', 'local_ai_helpdesk'));
echo html_writer::tag('p', get_string('seedfirstlevel:description', 'local_ai_helpdesk'));

if (empty($report)) {
    echo $OUTPUT->notification(get_string('seedfirstlevel:nocourses', 'local_ai_helpdesk'), 'info');
} else {
    $rows = [];
    foreach ($report as $row) {
        $rows[] = [
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $row['courseid']]))->out(false),
            'coursename' => $row['coursename'],
            'assigned' => $row['assigned'],
            'eligible' => $row['eligible'],
            'toadd' => $row['toadd'],
            'names' => $row['toadd'] ? implode(', ', $row['names'] ?? []) : '',
        ];
    }
    echo $OUTPUT->render_from_template('local_ai_helpdesk/seedfirstlevel_report', ['rows' => $rows]);

    if ($pending) {
        echo $OUTPUT->single_button(
            new moodle_url($url, ['apply' => 1, 'sesskey' => sesskey()]),
            get_string('seedfirstlevel:apply', 'local_ai_helpdesk', $pending),
            'post'
        );
    } else {
        echo $OUTPUT->notification(get_string('seedfirstlevel:nothingtodo', 'local_ai_helpdesk'), 'info');
    }
}

echo $OUTPUT->footer();
