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
 * Form leading from the setup page to the forums of a course.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form leading from the setup page to the forums of a course, where one of them can become a support forum.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup_course_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;
        $mform->addElement('course', 'courseid', get_string('setup:forum:course', 'local_ai_helpdesk'), [
            'multiple' => false,
            'exclude' => [SITEID],
            'noselectionstring' => get_string('setup:forum:nocourse', 'local_ai_helpdesk'),
        ]);
        $mform->addRule('courseid', null, 'required', null, 'client');
        $this->add_action_buttons(false, get_string('setup:forum:choose', 'local_ai_helpdesk'));
    }

    /**
     * A course has to be chosen.
     *
     * @param array $data
     * @param array $files
     * @return array errors by field.
     */
    public function validation($data, $files): array {
        global $DB;
        $errors = parent::validation($data, $files);
        $courseid = (int) ($data['courseid'] ?? 0);
        if (!$courseid || $courseid == SITEID || !$DB->record_exists('course', ['id' => $courseid])) {
            $errors['courseid'] = get_string('required');
        }
        return $errors;
    }
}
