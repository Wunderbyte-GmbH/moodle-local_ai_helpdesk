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
 * Form to add people to the platform team.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to add people to the platform team, found by name or e-mail address.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class platform_team_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;

        // Anybody on the site can join the team, so the people are searched as they are typed.
        $mform->addElement('autocomplete', 'userids', get_string('platformteam:add', 'local_ai_helpdesk'), [], [
            'multiple' => true,
            'ajax' => 'core_user/form_user_selector',
            'noselectionstring' => get_string('platformteam:nobody', 'local_ai_helpdesk'),
            'valuehtmlcallback' => static function ($userid): string {
                $user = \core_user::get_user((int) $userid);
                return $user ? fullname($user) : '';
            },
        ]);
        $mform->addHelpButton('userids', 'platformteam:add', 'local_ai_helpdesk');
        $mform->addRule('userids', null, 'required', null, 'client');

        // The free text label is stored as supportlevel, but it names an area: whoever has one is 3rd level support.
        $mform->addElement('text', 'supportlevel', get_string('platformteam:area', 'local_ai_helpdesk'), [
            'size' => 30,
            'placeholder' => get_string('platformteam:areaplaceholder', 'local_ai_helpdesk'),
        ]);
        $mform->setType('supportlevel', PARAM_TEXT);
        $mform->addHelpButton('supportlevel', 'platformteam:area', 'local_ai_helpdesk');

        $mform->addElement('advcheckbox', 'autoassign', get_string('autoassign', 'local_ai_helpdesk'));
        $mform->setDefault('autoassign', 1);

        $this->add_action_buttons(false, get_string('platformteam:addbutton', 'local_ai_helpdesk'));
    }

    /**
     * Only real accounts can join.
     *
     * @param array $data
     * @param array $files
     * @return array errors by field.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $userids = array_filter(array_map('intval', (array) ($data['userids'] ?? [])));
        if (!$userids) {
            $errors['userids'] = get_string('required');
        }
        foreach ($userids as $userid) {
            $user = \core_user::get_user($userid);
            if (!$user || $user->deleted || isguestuser($user) || !\core_user::is_real_user($userid)) {
                $errors['userids'] = get_string('invaliduser', 'error');
            }
        }
        return $errors;
    }
}
