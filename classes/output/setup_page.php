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
 * The setup page of the helpdesk: its steps and how far each is.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\output;

use local_ai_helpdesk\local\ai\assistant;
use local_ai_helpdesk\local\request\mail_fallback;
use local_ai_helpdesk\local\setup\finding;
use local_ai_helpdesk\local\setup\setup_status;
use local_ai_helpdesk\local\setup\setup_steps;
use local_ai_helpdesk\local\setup\support_model;
use local_ai_helpdesk\local\supporter\course_support;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\local\supportforum\category_forum;
use moodle_url;
use moodleform;
use renderable;
use renderer_base;
use templatable;

/**
 * The setup page of the helpdesk: its steps and how far each is.
 *
 * The page leads through the setup and stays useful afterwards as the status of the helpdesk, so every step
 * says what there is as well as what is missing.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup_page implements renderable, templatable {
    /** @var moodleform adds people to the platform team. */
    private moodleform $teamform;

    /** @var moodleform leads to the forums of a course. */
    private moodleform $courseform;

    /** @var finding[] what the setup check found. */
    private array $findings;

    /**
     * Constructor.
     *
     * @param moodleform $teamform adds people to the platform team.
     * @param moodleform $courseform leads to the forums of a course.
     */
    public function __construct(moodleform $teamform, moodleform $courseform) {
        $this->teamform = $teamform;
        $this->courseform = $courseform;
        $this->findings = setup_status::get_findings();
    }

    /**
     * Export the steps for the template local_ai_helpdesk/setup_page.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $statuses = setup_steps::get_statuses($this->findings);
        $steps = [];
        $number = 0;
        foreach ($statuses as $key => $status) {
            $number++;
            $steps[] = [
                'key' => $key,
                'number' => $number,
                'title' => get_string('setup:step:' . $key, 'local_ai_helpdesk'),
                'status' => $status,
                'statustext' => get_string('setup:status:' . $status, 'local_ai_helpdesk'),
                'badgeclass' => [
                    setup_steps::DONE => 'bg-success text-white',
                    setup_steps::TODO => 'bg-warning text-dark',
                    setup_steps::SKIPPED => 'bg-secondary text-dark',
                    setup_steps::OPTIONAL => 'bg-info text-white',
                ][$status],
                'done' => $status === setup_steps::DONE,
                'skipped' => $status === setup_steps::SKIPPED,
                'is' . $key => true,
                $key => $this->{'export_' . $key}(),
            ];
        }
        $needed = array_filter($statuses, fn(string $status): bool => in_array($status, [setup_steps::DONE, setup_steps::TODO]));
        $done = count(array_keys($needed, setup_steps::DONE, true));
        $complete = setup_steps::is_complete($statuses);
        return [
            'complete' => $complete,
            // E-mail only needs no levels; otherwise the diagram explains them, folded once everything is set up.
            'levels' => support_model::get() === support_model::MAIL ? false
                : (new support_levels([], !$complete))->export_for_template($output),
            'progress' => get_string('setup:progress', 'local_ai_helpdesk', (object) ['done' => $done, 'total' => count($needed)]),
            'percent' => $needed ? (int) round(100 * $done / count($needed)) : 100,
            'steps' => $steps,
            'actionurl' => (new moodle_url('/local/ai_helpdesk/setup.php'))->out(false),
            'sesskey' => sesskey(),
        ];
    }

    /**
     * Step 1: how requests reach the support team.
     *
     * @return array
     */
    private function export_model(): array {
        $chosen = support_model::get();
        $models = [];
        foreach (support_model::all() as $model) {
            $models[] = [
                'value' => $model,
                'title' => get_string('setup:model:' . $model, 'local_ai_helpdesk'),
                'description' => get_string(
                    'setup:model:' . $model . ':description',
                    'local_ai_helpdesk',
                    mail_fallback::get_address()
                ),
                'button' => get_string('setup:model:' . $model . ':choose', 'local_ai_helpdesk'),
                'chosen' => $model === $chosen,
            ];
        }
        return ['models' => $models];
    }

    /**
     * Step 2: the support forums.
     *
     * @return array
     */
    private function export_forum(): array {
        global $DB;
        $model = support_model::get();
        if ($model === support_model::MAIL) {
            return [
                'mail' => true,
                'mailtext' => get_string('setup:forum:mail', 'local_ai_helpdesk', mail_fallback::get_address()),
            ];
        }

        $centralforumid = (int) get_config('local_ai_helpdesk', 'centralforum');
        $supportforums = setup_status::get_supportforums();
        $forums = [];
        foreach ($supportforums as $supportforum) {
            $course = $DB->get_record('course', ['id' => $supportforum->courseid], 'id, fullname');
            if (!$course) {
                continue;
            }
            $coursecontext = \context_course::instance($course->id);
            $forums[] = [
                'name' => format_string($supportforum->name, true, ['context' => $coursecontext]),
                'url' => (new moodle_url('/mod/forum/view.php', ['id' => $supportforum->cmid]))->out(false),
                'coursename' => format_string($course->fullname, true, ['context' => $coursecontext]),
                'chooseurl' => (new moodle_url('/local/ai_helpdesk/chooseforum.php', ['courseid' => $course->id]))->out(false),
                'central' => (int) $supportforum->forumid === $centralforumid,
                'servedcategory' => self::get_served_category_text((int) $supportforum->forumid),
            ];
        }
        usort($forums, fn(array $a, array $b): int => [!$a['central'], $a['coursename']] <=> [!$b['central'], $b['coursename']]);

        $centralmissing = !$centralforumid || empty($supportforums[$centralforumid]);
        $notseparate = !$centralmissing && $this->has_finding('centralforum');
        return [
            'description' => get_string(
                'setup:forum:description:' . ($model === support_model::COURSES ? 'courses' : 'central'),
                'local_ai_helpdesk',
                get_string('supportforum:choose', 'local_ai_helpdesk')
            ),
            'findings' => setup_status::render($this->get_findings(['supportforum', 'centralforum', 'categoryforum'])),
            'forums' => $forums,
            'hasforums' => (bool) $forums,
            'createforum' => $centralmissing,
            'separategroups' => $notseparate,
            'courseform' => $this->courseform->render(),
        ];
    }

    /**
     * Step 3: the platform team.
     *
     * @return array
     */
    private function export_team(): array {
        global $DB, $USER;
        if (support_model::get() === support_model::MAIL) {
            return ['mail' => true];
        }
        $areas = array_column(platform_team::get_members(), 'supportlevel', 'userid');
        $names = [];
        if ($areas) {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($areas));
            foreach ($DB->get_records_select('user', "id $insql AND deleted = 0", $params, 'lastname, firstname') as $user) {
                $area = $areas[$user->id];
                $names[] = $area === '' ? fullname($user) : get_string('setup:team:memberarea', 'local_ai_helpdesk', (object) [
                    'name' => fullname($user),
                    'area' => $area,
                ]);
            }
        } else {
            // Somebody has to take the requests, and the person setting the helpdesk up is the first to ask.
            $this->teamform->set_data(['userids' => [$USER->id]]);
        }
        return [
            'members' => implode(', ', $names),
            'hasmembers' => (bool) $names,
            'findings' => setup_status::render($this->get_findings(['platformteam', 'platformteamarea'])),
            'teamform' => $this->teamform->render(),
            'manageurl' => (new moodle_url('/local/ai_helpdesk/choosesupporters.php'))->out(false),
        ];
    }

    /**
     * Step 4: the first level support of the support courses.
     *
     * @return array
     */
    private function export_firstlevel(): array {
        if (support_model::get() !== support_model::COURSES) {
            return ['notneeded' => true];
        }
        global $DB;
        $courses = [];
        foreach (setup_steps::get_course_supportforums() as $supportforum) {
            $courseid = (int) $supportforum->courseid;
            if (isset($courses[$courseid])) {
                continue;
            }
            $course = $DB->get_record('course', ['id' => $courseid], 'id, fullname');
            if (!$course) {
                continue;
            }
            $context = \context_course::instance($courseid);
            $names = [];
            foreach (course_support::get_members($courseid) as $member) {
                $user = \core_user::get_user($member->userid);
                if ($user && !$user->deleted) {
                    $names[] = fullname($user);
                }
            }
            $courses[$courseid] = [
                'name' => format_string($course->fullname, true, ['context' => $context]),
                'courseurl' => (new moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
                'supporters' => implode(', ', $names),
                'hassupporters' => (bool) $names,
                'assignurl' => (new moodle_url('/local/ai_helpdesk/coursesupporters.php', ['courseid' => $courseid]))->out(false),
                'servedcategory' => self::get_served_category_text((int) $supportforum->forumid),
            ];
        }
        return [
            'nocourseforums' => !$courses,
            'courses' => array_values($courses),
            'seedurl' => (new moodle_url('/local/ai_helpdesk/seedfirstlevel.php'))->out(false),
        ];
    }

    /**
     * Which category a support forum serves, said in a few words.
     *
     * @param int $forumid
     * @return string empty if it serves none.
     */
    private static function get_served_category_text(int $forumid): string {
        $categoryid = category_forum::get_served_category($forumid);
        $category = $categoryid ? \core_course_category::get($categoryid, IGNORE_MISSING, true) : null;
        if (!$category) {
            return '';
        }
        return get_string('categoryforum:serves', 'local_ai_helpdesk', $category->get_formatted_name());
    }

    /**
     * Step 5: what can be set up, but need not be.
     *
     * @return array
     */
    private function export_options(): array {
        $settings = new moodle_url('/admin/settings.php', ['section' => 'local_ai_helpdesk_settings']);
        $aimodes = [assistant::MODE_OFF => 'off', assistant::MODE_REVIEW => 'review', assistant::MODE_AUTO => 'auto'];
        $aimode = $aimodes[assistant::get_mode()];
        $guestmode = (bool) get_config('local_ai_helpdesk', 'guestmodeenabled');
        return [
            'items' => [
                [
                    'name' => get_string('aimode', 'local_ai_helpdesk'),
                    'value' => get_string('aimode:' . $aimode, 'local_ai_helpdesk'),
                    'url' => (new moodle_url($settings, [], 'admin-aimode'))->out(false),
                ],
                [
                    'name' => get_string('setup:options:guests', 'local_ai_helpdesk'),
                    'value' => get_string('setup:options:guests:' . ($guestmode ? 'on' : 'off'), 'local_ai_helpdesk'),
                    'url' => (new moodle_url($settings, [], 'admin-guestmodeenabled'))->out(false),
                ],
                [
                    'name' => get_string('setup:options:notifications', 'local_ai_helpdesk'),
                    'value' => get_string('setup:options:notifications:value', 'local_ai_helpdesk'),
                    'url' => (new moodle_url($settings, [], 'admin-sendrequestreceived'))->out(false),
                ],
            ],
            'findings' => setup_status::render($this->get_findings(['aiassistant'])),
            'settingsurl' => $settings->out(false),
        ];
    }

    /**
     * Step 6: a request to try it out.
     *
     * @return array
     */
    private function export_test(): array {
        return [
            'mail' => support_model::get() === support_model::MAIL,
            'issuesurl' => (new moodle_url('/local/ai_helpdesk/issues.php'))->out(false),
        ];
    }

    /**
     * The findings about some things.
     *
     * @param string[] $keys
     * @return finding[]
     */
    private function get_findings(array $keys): array {
        return array_values(array_filter($this->findings, fn(finding $finding): bool => in_array($finding->key, $keys, true)));
    }

    /**
     * Whether the check found something about a thing.
     *
     * @param string $key
     * @return bool
     */
    private function has_finding(string $key): bool {
        return (bool) $this->get_findings([$key]);
    }
}
