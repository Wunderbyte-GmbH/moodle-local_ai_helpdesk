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
 * Hook for before_standard_head_html_generation
 *
 * @package     local_ai_helpdesk
 * @author      Jacob Viertel
 * @copyright   2026 Wunderbyte GmbH
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk;

use local_ai_helpdesk\local\request\mail_fallback;
use local_ai_helpdesk\local\setup\setup_status;
use local_ai_helpdesk\local\supportforum\registry;

/**
 * Class before_standard_head_html_generation
 *
 * @author      Jacob Viertel
 * @copyright   2026 Wunderbyte GmbH
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Execute function for before_standard_head_html_generation.
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook the hook.
     * @return void
     */
    public static function before_standard_head_html_generation(
        \core\hook\output\before_standard_head_html_generation $hook,
    ): void {
        global $DB, $PAGE, $SITE;

        if ($PAGE->pagetype === 'mod-forum-discuss') {
            $d = optional_param('d', 0, PARAM_INT);
            $discussion = $DB->get_record('forum_discussions', ['id' => $d]);
            if (!$discussion) {
                // Let the forum itself tell the user that there is no such discussion.
                return;
            }
            $coursecontext = \context_course::instance($discussion->course);

            if (
                has_capability('local/ai_helpdesk:canforward2ndlevel', $coursecontext)
                && registry::is_supportforum($discussion->forum)
            ) {
                $hassubscribers = $DB->record_exists('local_ai_helpdesk_subscr', ['discussionid' => $discussion->id]);

                $PAGE->requires->js_call_amd(
                    'local_ai_helpdesk/main',
                    'injectForwardButton',
                    [$d, $hassubscribers, $SITE->fullname]
                );
                $PAGE->requires->js_call_amd('local_ai_helpdesk/actions', 'init');
            }
            if (registry::is_supportforum($discussion->forum)) {
                $PAGE->requires->js_call_amd('local_ai_helpdesk/main', 'injectTest');
            }
        }

        if ($PAGE->pagetype === 'course-management') {
            $categoryid = optional_param('categoryid', 0, PARAM_INT);
            $action = optional_param('action', '', PARAM_ALPHANUM);
            if ($action == 'deletecategory') {
                $coursecatcontext = \context_coursecat::instance($categoryid);
                $sql = "SELECT * FROM {context}
                        WHERE contextlevel=?
                        AND (path LIKE ? OR path LIKE ?)";
                $subcategories = $DB->get_records_sql($sql, [CONTEXT_COURSECAT,
                    $coursecatcontext->path, $coursecatcontext->path . '/%']);

                foreach ($subcategories as $subcategory) {
                    $chkforforum = $DB->get_record('local_ai_helpdesk', ['categoryid' => $subcategory->instanceid]);
                    if (!empty($chkforforum->id)) {
                        redirect(new \moodle_url('/local/ai_helpdesk/error.php', [
                            'error' => 'coursecategorydeletion',
                            'categoryid' => $categoryid,
                        ]));
                    }
                }
            }

            $supportforums = $DB->get_records('local_ai_helpdesk', ['categoryid' => $categoryid]);
            foreach ($supportforums as $supportforum) {
                // Keep track of support courses that were moved to another category.
                $course = $DB->get_record('course', ['id' => $supportforum->courseid]);
                if (!empty($course->id) && $course->category != $categoryid) {
                    $DB->set_field('local_ai_helpdesk', 'categoryid', $course->category, ['id' => $supportforum->id]);
                    unset($supportforums[$supportforum->id]);
                }
            }

            // A category that holds a support forum has to stay visible. Any other category is none of our business.
            if (!empty($supportforums)) {
                $coursecat = \core_course_category::get($categoryid, MUST_EXIST, true);
                if (empty($coursecat->visible)) {
                    $coursecat->update(['visible' => 1]);
                }
            }
        }
    }

    /**
     * Tell site administrators on the pages of the site administration that the helpdesk is not set up.
     *
     * As long as there is no support forum, requests leave the site as e-mails and never show in the issue
     * list, which looks to whoever installed the plugin as if they disappeared. The settings page of the helpdesk
     * shows the details itself.
     *
     * @param \core\hook\output\before_http_headers $hook
     * @return void
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        global $CFG, $PAGE;
        if (
            during_initial_install() || !empty($CFG->upgraderunning) || AJAX_SCRIPT
            || $PAGE->pagelayout !== 'admin' || !is_siteadmin()
            || $PAGE->pagetype === 'admin-setting-local_ai_helpdesk_settings'
            || str_starts_with($PAGE->pagetype, 'admin-index')
            || !get_config('local_ai_helpdesk', 'version')
        ) {
            return;
        }
        if (setup_status::is_set_up()) {
            return;
        }
        $settings = new \moodle_url('/admin/settings.php', ['section' => 'local_ai_helpdesk_settings']);
        \core\notification::warning(get_string('setup:banner', 'local_ai_helpdesk', (object) [
            'email' => s(mail_fallback::get_address()),
            'url' => $settings->out(),
        ]));
    }

    /**
     * Unregister the support forums of a course that is about to be deleted.
     *
     * @param \core_course\hook\before_course_deleted $hook
     * @return void
     */
    public static function before_course_deleted(\core_course\hook\before_course_deleted $hook): void {
        registry::disable_in_course((int) $hook->course->id);
    }
}
