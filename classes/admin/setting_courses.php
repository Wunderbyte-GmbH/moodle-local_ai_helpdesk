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
 * Admin setting to choose several courses.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\admin;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * Admin setting to choose several courses, with a search field. Stored as comma separated course ids.
 *
 * The list of courses is only read when the setting is shown or saved.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_courses extends \admin_setting_configmultiselect {
    /**
     * Create the setting.
     *
     * @param string $name the name of the setting, with its plugin, for example local_ai_helpdesk/knowledgecourses.
     * @param string $visiblename
     * @param string $description
     */
    public function __construct(string $name, string $visiblename, string $description) {
        // The choices are left empty here and read by load_choices() when they are needed.
        parent::__construct($name, $visiblename, $description, [], null);
    }

    /**
     * Read the courses of the site, by id.
     *
     * @return bool
     */
    public function load_choices(): bool {
        global $DB;
        if (is_array($this->choices)) {
            return true;
        }
        $this->choices = [];
        $courses = $DB->get_records_select('course', 'id <> :siteid', ['siteid' => SITEID], 'fullname', 'id, fullname, shortname');
        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            $this->choices[$course->id] = format_string($course->fullname, true, ['context' => $context]) .
                ' (' . format_string($course->shortname, true, ['context' => $context]) . ')';
        }
        return true;
    }

    /**
     * Show the setting with a search field.
     *
     * @param mixed $data the chosen course ids.
     * @param string $query
     * @return string
     */
    public function output_html($data, $query = ''): string {
        global $PAGE;
        $html = parent::output_html($data, $query);
        if ($html !== '') {
            $PAGE->requires->js_call_amd('core/form-autocomplete', 'enhance', [
                '#' . $this->get_id(), false, '', get_string('search'), false, true, get_string('noselection', 'form'),
            ]);
        }
        return $html;
    }
}
