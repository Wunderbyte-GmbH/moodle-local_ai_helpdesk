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
 * The facts of an issue and what can be done with it, above its discussion.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\output;

use html_writer;
use local_ai_helpdesk\local\issue\status;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\reportbuilder\local\entities\issue;
use moodle_url;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * The facts of an issue and what can be done with it, above its discussion.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue_summary implements renderable, templatable {
    /** @var stdClass the issue. */
    private stdClass $issue;

    /** @var stdClass its discussion. */
    private stdClass $discussion;

    /** @var stdClass the course of its support forum. */
    private stdClass $course;

    /** @var stdClass the course module of its support forum. */
    private stdClass $cm;

    /**
     * Constructor.
     *
     * @param stdClass $issue a row of local_ai_helpdesk_issues.
     * @param stdClass $discussion its discussion.
     * @param stdClass $course the course of its support forum.
     * @param stdClass $cm the course module of its support forum.
     */
    public function __construct(stdClass $issue, stdClass $discussion, stdClass $course, stdClass $cm) {
        $this->issue = $issue;
        $this->discussion = $discussion;
        $this->course = $course;
        $this->cm = $cm;
    }

    /**
     * Export the issue for the template local_ai_helpdesk/issue_summary.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $DB, $USER;
        $issue = $this->issue;
        $discussion = $this->discussion;
        $course = $this->course;
        $cm = $this->cm;

        $person = function (int $userid): ?string {
            $user = $userid ? \core_user::get_user($userid) : false;
            if (!$user || !empty($user->deleted)) {
                return null;
            }
            return html_writer::link(new moodle_url('/user/profile.php', ['id' => $user->id]), fullname($user));
        };
        $date = fn(int $time): string => userdate($time, get_string('strftimedatetimeshort', 'core_langconfig'));
        $coursecontext = \context_course::instance($course->id);

        $facts = [];
        $facts[] = [
            'label' => get_string('report:requester', 'local_ai_helpdesk'),
            'value' => $person((int) $discussion->userid) ?? '',
        ];

        $responsible = $person((int) $issue->currentsupporter);
        if ($responsible !== null) {
            // The area of a specialist tells why the issue went to them.
            $area = $DB->get_field('local_ai_helpdesk_supporters', 'supportlevel', [
                'courseid' => platform_team::COURSE_ID,
                'userid' => $issue->currentsupporter,
            ]);
            if ((string) $area !== '') {
                $responsible .= ' ' . html_writer::span(get_string('issues:area', 'local_ai_helpdesk', s($area)), 'text-muted');
            }
        } else {
            $responsible = html_writer::span(get_string('label:2ndlevel', 'local_ai_helpdesk'), 'text-muted');
        }
        $facts[] = ['label' => get_string('issues:responsible', 'local_ai_helpdesk'), 'value' => $responsible];

        $accountmanager = $person((int) ($issue->accountmanager ?? 0));
        if ($accountmanager !== null) {
            $facts[] = ['label' => get_string('issues:accountmanager', 'local_ai_helpdesk'), 'value' => $accountmanager];
        }

        $facts[] = ['label' => get_string('course'), 'value' => html_writer::link(
            new moodle_url('/course/view.php', ['id' => $course->id]),
            format_string($course->fullname, true, ['context' => $coursecontext])
        ) . ' · ' . html_writer::link(
            new moodle_url('/mod/forum/discuss.php', ['d' => $discussion->id]),
            get_string('issues:openinforum', 'local_ai_helpdesk', format_string($cm->name, true, ['context' => $coursecontext]))
        )];
        if (!empty($issue->timecreated)) {
            $facts[] = [
                'label' => get_string('issues:forwarded', 'local_ai_helpdesk'),
                'value' => $date((int) $issue->timecreated),
            ];
        }
        $facts[] = [
            'label' => get_string('issues:lastactivity', 'local_ai_helpdesk'),
            'value' => $date((int) $discussion->timemodified),
        ];

        $closed = (int) $issue->status === status::CLOSED;
        $watched = $DB->record_exists('local_ai_helpdesk_subscr', ['discussionid' => $discussion->id, 'userid' => $USER->id]);
        $action = fn(string $name): string => (new moodle_url('/local/ai_helpdesk/issues.php', [
            $name => $discussion->id,
            'returnto' => $discussion->id,
            'sesskey' => sesskey(),
        ]))->out(false);

        return [
            'id' => $issue->id,
            'discussionid' => $discussion->id,
            'status' => status::to_template((int) $issue->status),
            'priority' => get_config('local_ai_helpdesk', 'prioritylvl')
                ? issue::format_priority((int) $issue->priority) : '',
            'facts' => $facts,
            'closed' => $closed,
            'takeurl' => !$closed && (int) $issue->currentsupporter !== (int) $USER->id ? $action('take') : '',
            'watchurl' => !$closed && !$watched ? $action('assign') : '',
            'unwatchurl' => $watched ? $action('unassign') : '',
            'reopenurl' => $closed ? $action('reopen') : '',
        ];
    }
}
