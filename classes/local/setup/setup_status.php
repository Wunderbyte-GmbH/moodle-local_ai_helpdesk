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
 * Whether the helpdesk is set up so that requests reach somebody.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\setup;

use local_ai_helpdesk\local\ai\assistant;
use local_ai_helpdesk\local\ai\engine_factory;
use local_ai_helpdesk\local\request\mail_fallback;
use local_ai_helpdesk\local\supporter\course_support;
use local_ai_helpdesk\local\supporter\platform_team;
use local_ai_helpdesk\local\supportforum\category_forum;
use moodle_url;

/**
 * Whether the helpdesk is set up so that requests reach somebody.
 *
 * A freshly installed helpdesk takes requests, but without a support forum they leave the site as e-mails and
 * never show in the issue list. This check says what is missing; the settings page, the issue list, the
 * notifications of site administrators and the system status report all show it.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup_status {
    /**
     * Everything the check finds, the worst first.
     *
     * What is not needed with the support model chosen is left out.
     *
     * @return finding[]
     */
    public static function get_findings(): array {
        if (support_model::get() === support_model::MAIL) {
            // Requests are meant to go by e-mail, so there is no forum, team or first level to look for.
            return self::check_ai_assistant();
        }
        $findings = array_merge(
            self::check_supportforums(),
            self::check_category_forums(),
            self::check_platform_team(),
            self::check_first_level(),
            self::check_ai_assistant()
        );
        $order = [finding::ERROR => 0, finding::WARNING => 1, finding::INFO => 2];
        usort($findings, fn(finding $a, finding $b): int => $order[$a->level] <=> $order[$b->level]);
        return $findings;
    }

    /**
     * Whether requests can be filed in a support forum at all.
     *
     * @return bool false while every request leaves the site as an e-mail without anybody having chosen that.
     */
    public static function is_set_up(): bool {
        return support_model::get() === support_model::MAIL || !empty(self::get_supportforums());
    }

    /**
     * The findings of the given levels, rendered as alerts.
     *
     * @param finding[] $findings
     * @return string HTML, empty if there is nothing to show.
     */
    public static function render(array $findings): string {
        global $OUTPUT;
        if (!$findings) {
            return '';
        }
        return $OUTPUT->render_from_template('local_ai_helpdesk/setup_status', [
            'findings' => array_map(fn(finding $finding): array => $finding->export_for_template(), $findings),
        ]);
    }

    /**
     * Only the findings of some levels.
     *
     * @param finding[] $findings
     * @param string[] $levels
     * @return finding[]
     */
    public static function filter(array $findings, array $levels): array {
        return array_values(array_filter($findings, fn(finding $finding): bool => in_array($finding->level, $levels)));
    }

    /**
     * The support forums whose forum still exists.
     *
     * @return array of rows of local_ai_helpdesk with the forum's name, course and course module, keyed by forum id.
     */
    public static function get_supportforums(): array {
        global $DB;
        $sql = "SELECT s.forumid, s.courseid, f.name, cm.id AS cmid, cm.groupmode
                  FROM {local_ai_helpdesk} s
                  JOIN {forum} f ON f.id = s.forumid
                  JOIN {modules} m ON m.name = 'forum'
                  JOIN {course_modules} cm ON cm.instance = f.id AND cm.module = m.id AND cm.course = f.course";
        return $DB->get_records_sql($sql);
    }

    /**
     * Is there a support forum, and one for everybody?
     *
     * @return finding[]
     */
    private static function check_supportforums(): array {
        $supportforums = self::get_supportforums();
        $address = mail_fallback::get_address();
        if (!$supportforums) {
            return [new finding('supportforum', finding::ERROR, get_string('setup:nosupportforum', 'local_ai_helpdesk', (object) [
                'email' => $address,
                'menu' => get_string('supportforum:choose', 'local_ai_helpdesk'),
            ]))];
        }

        $centralforumid = (int) get_config('local_ai_helpdesk', 'centralforum');
        if (!$centralforumid) {
            // Without a central forum the central model sends every request of somebody outside the courses away.
            $level = support_model::get() === support_model::CENTRAL ? finding::WARNING : finding::INFO;
            return [new finding('centralforum', $level, get_string('setup:nocentralforum', 'local_ai_helpdesk', $address))];
        }
        if (empty($supportforums[$centralforumid])) {
            return [new finding(
                'centralforum',
                finding::WARNING,
                get_string('setup:centralforumgone', 'local_ai_helpdesk', $address)
            )];
        }

        $central = $supportforums[$centralforumid];
        $cm = get_coursemodule_from_id('forum', $central->cmid, 0, false, MUST_EXIST);
        if (groups_get_activity_groupmode($cm) != SEPARATEGROUPS) {
            return [new finding('centralforum', finding::WARNING, get_string('setup:centralforumgroups', 'local_ai_helpdesk'), [[
                'url' => new moodle_url('/course/modedit.php', ['update' => $central->cmid]),
                'text' => get_string('setup:editforum', 'local_ai_helpdesk', format_string($central->name)),
            ]])];
        }
        return [];
    }

    /**
     * Are the support forums of categories in separate groups, and still in their category?
     *
     * @return finding[]
     */
    private static function check_category_forums(): array {
        global $DB;
        $findings = [];
        $sql = "SELECT s.forumid, s.courseid, s.servedcategory, f.name, cm.id AS cmid, cc.name AS categoryname
                  FROM {local_ai_helpdesk} s
                  JOIN {forum} f ON f.id = s.forumid
                  JOIN {modules} m ON m.name = 'forum'
                  JOIN {course_modules} cm ON cm.instance = f.id AND cm.module = m.id AND cm.course = f.course
                  JOIN {course_categories} cc ON cc.id = s.servedcategory
                 WHERE s.servedcategory > 0";
        foreach ($DB->get_records_sql($sql) as $supportforum) {
            $categorycontext = \context_coursecat::instance((int) $supportforum->servedcategory);
            $a = (object) [
                'category' => format_string($supportforum->categoryname, true, ['context' => $categorycontext]),
                'forum' => format_string($supportforum->name, true, ['context' => $categorycontext]),
            ];
            $chooseaction = [
                'url' => new moodle_url('/local/ai_helpdesk/categoryforum.php', ['categoryid' => $supportforum->servedcategory]),
                'text' => get_string('setup:categoryforum:choose', 'local_ai_helpdesk', $a->category),
            ];
            if (!category_forum::is_course_in((int) $supportforum->courseid, (int) $supportforum->servedcategory)) {
                $findings[] = new finding(
                    'categoryforum',
                    finding::WARNING,
                    get_string('setup:categoryforum:outside', 'local_ai_helpdesk', $a),
                    [$chooseaction]
                );
            }
            $cm = get_coursemodule_from_id('forum', $supportforum->cmid, 0, false, MUST_EXIST);
            if (groups_get_activity_groupmode($cm) != SEPARATEGROUPS) {
                $findings[] = new finding(
                    'categoryforum',
                    finding::WARNING,
                    get_string('setup:categoryforum:groups', 'local_ai_helpdesk', $a),
                    [[
                        'url' => new moodle_url('/course/modedit.php', ['update' => $supportforum->cmid]),
                        'text' => get_string('setup:editforum', 'local_ai_helpdesk', $a->forum),
                    ]]
                );
            }
        }
        return $findings;
    }

    /**
     * Is there somebody to take the requests forwarded to the 2nd level?
     *
     * @return finding[]
     */
    private static function check_platform_team(): array {
        $link = [['url' => new moodle_url('/local/ai_helpdesk/choosesupporters.php'),
            'text' => get_string('supporters', 'local_ai_helpdesk')]];
        $members = platform_team::get_members();
        if (!$members) {
            return [new finding('platformteam', finding::WARNING, get_string('setup:noplatformteam', 'local_ai_helpdesk'), $link)];
        }
        $findings = [];
        $misread = array_filter($members, fn(\stdClass $member): bool => platform_team::looks_like_level($member->supportlevel));
        if ($misread) {
            $findings[] = new finding('platformteamarea', finding::WARNING, get_string(
                'setup:arealookslikelevel',
                'local_ai_helpdesk',
                self::list_members($misread)
            ), $link);
        }
        if (!platform_team::get_members(true)) {
            $findings[] = new finding('platformteam', finding::INFO, get_string('setup:noassignable', 'local_ai_helpdesk'), $link);
        }
        return $findings;
    }

    /**
     * Name members of the team with their area.
     *
     * @param \stdClass[] $members rows of local_ai_helpdesk_supporters.
     * @return string for example: Sam Support ("1st level"), Tina Teacher ("Level 2")
     */
    private static function list_members(array $members): string {
        $names = [];
        foreach ($members as $member) {
            $user = \core_user::get_user($member->userid);
            if ($user && !$user->deleted) {
                $names[] = fullname($user) . ' ("' . $member->supportlevel . '")';
            }
        }
        return implode(', ', $names);
    }

    /**
     * Which support courses have nobody to answer first?
     *
     * The central support forum is left out: everybody is enrolled there, so it is the platform team's anyway.
     *
     * @return finding[]
     */
    private static function check_first_level(): array {
        global $DB;
        $centralforumid = (int) get_config('local_ai_helpdesk', 'centralforum');
        $links = [];
        foreach (self::get_supportforums() as $supportforum) {
            if ($supportforum->forumid == $centralforumid || isset($links[$supportforum->courseid])) {
                continue;
            }
            if (course_support::get_members((int) $supportforum->courseid)) {
                continue;
            }
            $course = $DB->get_record('course', ['id' => $supportforum->courseid], 'id, fullname');
            if (!$course) {
                continue;
            }
            $links[$course->id] = [
                'url' => new moodle_url('/local/ai_helpdesk/coursesupporters.php', ['courseid' => $course->id]),
                'text' => format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]),
            ];
        }
        if (!$links) {
            return [];
        }
        return [new finding(
            'firstlevel',
            finding::INFO,
            get_string('setup:nofirstlevel', 'local_ai_helpdesk'),
            array_values($links)
        )];
    }

    /**
     * Can the AI assistant write, if it is on?
     *
     * @return finding[]
     */
    private static function check_ai_assistant(): array {
        if (!assistant::is_enabled() || engine_factory::get()->is_available()) {
            return [];
        }
        return [new finding('aiassistant', finding::WARNING, get_string('setup:noaiengine', 'local_ai_helpdesk'), [[
            'url' => new moodle_url('/admin/settings.php', ['section' => 'aiprovider']),
            'text' => get_string('aiproviders', 'ai'),
        ]])];
    }
}
