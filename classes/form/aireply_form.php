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
 * Form a supporter reviews a reply of the AI assistant with.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\form;

defined('MOODLE_INTERNAL') || die;

global $CFG;

require_once($CFG->libdir . '/formslib.php');

/**
 * Form a supporter reviews a reply of the AI assistant with: change it and post it, or discard it.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class aireply_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('textarea', 'message', get_string('aireply:message', 'local_ai_helpdesk'), ['rows' => 14, 'cols' => 80]);
        $mform->setType('message', PARAM_RAW);
        $mform->addHelpButton('message', 'aireply:message', 'local_ai_helpdesk');

        $buttons = [
            $mform->createElement('submit', 'post', get_string('aireply:post', 'local_ai_helpdesk')),
            $mform->createElement('submit', 'discard', get_string('aireply:discard', 'local_ai_helpdesk')),
            $mform->createElement('cancel'),
        ];
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * A reply that is posted cannot be empty.
     *
     * @param array $data the submitted data.
     * @param array $files the submitted files.
     * @return array of errors, keyed by element name.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (empty($data['discard']) && trim((string) ($data['message'] ?? '')) === '') {
            $errors['message'] = get_string('required');
        }
        return $errors;
    }
}
