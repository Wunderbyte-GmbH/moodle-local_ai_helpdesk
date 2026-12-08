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
 * The steps of the setup page and how far each of them is.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\setup;

use local_ai_helpdesk\local\supporter\platform_team;

/**
 * The steps of the setup page and how far each of them is.
 *
 * Which steps are needed follows from the support model: e-mail only needs no forum and no team, and first
 * level support only matters with support forums in courses.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class setup_steps {
    /** @var string The step is done. */
    public const DONE = 'done';

    /** @var string The step still has to be done. */
    public const TODO = 'todo';

    /** @var string The step is not needed with the model chosen. */
    public const SKIPPED = 'skipped';

    /** @var string The step can be done, but nothing depends on it. */
    public const OPTIONAL = 'optional';

    /** @var string[] The steps, in their order. */
    public const STEPS = ['model', 'forum', 'team', 'firstlevel', 'options', 'test'];

    /**
     * How far each step is.
     *
     * @param finding[]|null $findings what the setup check found, null to run it.
     * @return string[] the status of each step, keyed by step, in the order of the steps.
     */
    public static function get_statuses(?array $findings = null): array {
        global $DB;
        $findings = $findings ?? setup_status::get_findings();
        $model = support_model::get();
        $mail = $model === support_model::MAIL;
        $courses = $model === support_model::COURSES;
        $hascourseforums = (bool) self::get_course_supportforums();

        $forumdone = !self::has_problem($findings, ['supportforum', 'centralforum', 'categoryforum'])
            && (!$courses || $hascourseforums);
        $statuses = [
            'model' => $model === support_model::NONE ? self::TODO : self::DONE,
            'forum' => $mail ? self::SKIPPED : ($forumdone ? self::DONE : self::TODO),
            'team' => $mail ? self::SKIPPED : (platform_team::get_members() ? self::DONE : self::TODO),
            'firstlevel' => self::SKIPPED,
            'options' => self::OPTIONAL,
            'test' => self::OPTIONAL,
        ];
        if ($courses) {
            $firstlevelmissing = in_array('firstlevel', array_map(fn(finding $finding): string => $finding->key, $findings));
            $statuses['firstlevel'] = $hascourseforums && !$firstlevelmissing ? self::DONE : self::TODO;
        }
        if (!$mail) {
            $statuses['test'] = $DB->record_exists('local_ai_helpdesk_requests', []) ? self::DONE : self::TODO;
        }
        return $statuses;
    }

    /**
     * Whether every step that is needed is done.
     *
     * @param string[]|null $statuses from get_statuses(), null to find them out.
     * @return bool
     */
    public static function is_complete(?array $statuses = null): bool {
        return !in_array(self::TODO, $statuses ?? self::get_statuses(), true);
    }

    /**
     * The support forums in courses, which is all of them but the central one.
     *
     * @return array rows of setup_status::get_supportforums(), keyed by forum id.
     */
    public static function get_course_supportforums(): array {
        $centralforumid = (int) get_config('local_ai_helpdesk', 'centralforum');
        return array_filter(
            setup_status::get_supportforums(),
            fn(\stdClass $supportforum): bool => (int) $supportforum->forumid !== $centralforumid
        );
    }

    /**
     * Whether the check found something wrong, not only worth knowing, about one of these things.
     *
     * @param finding[] $findings
     * @param string[] $keys
     * @return bool
     */
    private static function has_problem(array $findings, array $keys): bool {
        foreach ($findings as $finding) {
            if (in_array($finding->key, $keys, true) && $finding->level !== finding::INFO) {
                return true;
            }
        }
        return false;
    }
}
