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

namespace local_ai_helpdesk\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Choose the support forum of a course category.
 *
 * Custom data: categoryid, and choices, the forums to choose from as category_forum::get_choices() returns them.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class category_forum_form extends \moodleform {
    /**
     * The form.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;

        $mform->addElement('hidden', 'categoryid', $this->_customdata['categoryid']);
        $mform->setType('categoryid', PARAM_INT);

        $options = [0 => get_string('categoryforum:nochoice', 'local_ai_helpdesk')];
        foreach ($this->_customdata['choices'] as $forumid => $choice) {
            $context = \context_course::instance((int) $choice->courseid);
            $options[$forumid] = get_string('categoryforum:option', 'local_ai_helpdesk', (object) [
                'course' => format_string($choice->coursename, true, ['context' => $context]),
                'forum' => format_string($choice->name, true, ['context' => $context]),
            ]);
        }
        $mform->addElement('select', 'forumid', get_string('categoryforum:forum', 'local_ai_helpdesk'), $options);
        $mform->setType('forumid', PARAM_INT);
        $mform->addHelpButton('forumid', 'categoryforum:forum', 'local_ai_helpdesk');

        $this->add_action_buttons(false);
    }

    /**
     * Only the forums offered can be chosen.
     *
     * @param array $data
     * @param array $files
     * @return array errors, keyed by element.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $forumid = (int) ($data['forumid'] ?? 0);
        if ($forumid && !isset($this->_customdata['choices'][$forumid])) {
            $errors['forumid'] = get_string('categoryforum:cannotserve', 'local_ai_helpdesk');
        }
        return $errors;
    }
}
