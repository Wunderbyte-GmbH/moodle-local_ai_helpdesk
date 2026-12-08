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
 * Form used to file a support request.
 *
 * @package    local_ai_helpdesk
 * @copyright  2018 Digital Education Society (http://www.dibig.at)
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\form;

defined('MOODLE_INTERNAL') || die;

global $CFG;

require_once($CFG->libdir . "/formslib.php");

use local_ai_helpdesk\accountmanager;
use local_ai_helpdesk\local\ai\assistant;
use local_ai_helpdesk\local\knowledge\search_service;
use local_ai_helpdesk\local\supportforum\registry;
use moodleform;

/**
 * Form used to file a support request.
 *
 * @package    local_ai_helpdesk
 * @copyright  2020 Center for Learningmanagement (www.lernmanagement.at)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue_create_form extends moodleform {
    /** @var int Maximum size of a single attachment in bytes. */
    public $maxbytes = 1024 * 1024;

    /** @var int Maximum size of all attachments of an area in bytes. */
    public $areamaxbytes = 10485760;

    /** @var int Maximum number of attachments. */
    public $maxfiles = 1;

    /** @var int Whether attachments may use subdirectories. */
    public $subdirs = 0;

    /**
     * Define the form.
     *
     * @return void
     */
    public function definition(): void {
        global $COURSE, $SITE, $OUTPUT;

        $faqread = get_config('local_ai_helpdesk', 'faqread');
        $faqlink = get_config('local_ai_helpdesk', 'faqlink');
        $disablephonefield = get_config('local_ai_helpdesk', 'phonefield');
        $guestuserallowed = true; // Do we need 'guestuserallowed' from get_config?

        $mform = $this->_form;

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        // TODO: MDL-000000 Obsolete forumid remove in the future.
        $mform->addElement('hidden', 'forumid', '');
        $mform->setType('forumid', PARAM_INT);

        $mform->addElement('hidden', 'url', '');
        $mform->setType('url', PARAM_TEXT);
        $mform->addElement('hidden', 'image', ''); // Base64 encoded image.
        $mform->setType('image', PARAM_RAW);

        $mform->addElement('header', 'header', get_string('header', 'local_ai_helpdesk', $COURSE->fullname));

        if ($faqread) {
            $mform->addElement('checkbox', 'faqread', '', get_string('faqread:description', 'local_ai_helpdesk', $faqlink));
            $mform->setType('faqread', PARAM_BOOL);
            $mform->addRule('faqread', get_string('subject_missing', 'local_ai_helpdesk'), 'required', true, 'server');
        }

        $potentialtargets = registry::get_potential_targets();

        $hideifs = ['mail'];

        // If there are not potentialtargets we don't care. We will send a mail to the Moodle default support contact.
        $options = [];
        foreach ($potentialtargets as $pt) {
            if (empty($pt->potentialgroups) || count($pt->potentialgroups) == 0) {
                $options[$pt->id . '_0'] = $pt->name;
                if (empty($pt->postto2ndlevel)) {
                    $hideifs[] = $pt->id . '_0';
                }
            } else {
                foreach ($pt->potentialgroups as $group) {
                    $options[$pt->id . '_' . $group->id] = $pt->name . ' > ' . $group->name;
                    if (empty($pt->postto2ndlevel)) {
                        $hideifs[] = $pt->id . '_' . $group->id;
                    }
                }
            }
        }
        $bymail = count($potentialtargets) == 0;
        if ($bymail) {
            $options['mail'] = get_string('email_to_xyz', 'local_ai_helpdesk', (object) [
                'email' => \local_ai_helpdesk\local\request\mail_fallback::get_address(),
            ]);
        }

        // The targets that cannot forward to the 2nd level. local_ai_helpdesk/main hides the checkbox for them.
        $mform->addElement(
            'select',
            'forum_group',
            get_string('to_group', 'local_ai_helpdesk'),
            $options,
            ['data-no2ndlevel' => json_encode($hideifs)]
        );
        $mform->setType('forum_group', PARAM_INT);

        // The support forum of the course the person is in, or that of its category, comes first.
        $preferred = registry::get_preferred_target($potentialtargets, (int) ($this->_customdata['courseid'] ?? 0));
        foreach (array_keys($options) as $key) {
            if ($preferred && strpos((string) $key, $preferred . '_') === 0) {
                $mform->setDefault('forum_group', $key);
                break;
            }
        }

        if ($bymail) {
            // Said before it is sent, so nobody looks for the request in a forum afterwards.
            $notice = get_string('requestbymail', 'local_ai_helpdesk');
            if (is_siteadmin() && !\local_ai_helpdesk\local\setup\setup_status::is_set_up()) {
                $notice .= ' ' . \html_writer::link(
                    new \moodle_url('/local/ai_helpdesk/setup.php'),
                    get_string('setup:notsetup:admin', 'local_ai_helpdesk')
                );
            }
            $mform->addElement('static', 'requestbymail', '', \html_writer::div($notice, 'alert alert-info mb-0'));
        }

        // The subject searches the knowledge base while it is typed, see local_ai_helpdesk/knowledge.
        $knowledgeattributes = (new search_service())->is_enabled() ? ['data-knowledge' => 1] : [];

        if (!empty($usesubjects = get_config('local_ai_helpdesk', 'predefined_subjects'))) {
            $options = ['' => ''];
            $options += explode(PHP_EOL, $usesubjects);
            $options = array_combine($options, $options);
            $mform->addElement(
                'select',
                'subject',
                get_string('subject', 'local_ai_helpdesk'),
                $options,
                ['style' => 'width: 100%;'] + $knowledgeattributes
            );
            $mform->setType('subject', PARAM_TEXT);
            $mform->addRule('subject', get_string('subject_missing', 'local_ai_helpdesk'), 'required', null, 'server');
        } else {
            $mform->addElement(
                'text',
                'subject',
                get_string('subject', 'local_ai_helpdesk'),
                ['style' => 'width: 100%;'] + $knowledgeattributes
            );
            $mform->setType('subject', PARAM_TEXT);
            $mform->addRule('subject', get_string('subject_missing', 'local_ai_helpdesk'), 'required', null, 'server');
        }

        if (!$disablephonefield) {
            $mform->addElement(
                'text',
                'contactphone',
                get_string('contactphone', 'local_ai_helpdesk'),
                ['style' => 'width: 100%;']
            );
        } else {
            $mform->addElement('hidden', 'contactphone', '');
        }
        $mform->setType('contactphone', PARAM_TEXT);

        if ((isguestuser() || !isloggedin()) && $guestuserallowed) {
            $mform->addElement('text', 'guestmail', get_string('guestmail', 'local_ai_helpdesk'), ['style' => 'width: 100%;']);
            $mform->setType('guestmail', PARAM_EMAIL);
            $mform->addRule('guestmail', get_string('mail_missing', 'local_ai_helpdesk'), 'required', null, 'server');
        }

        // Accountmanager select.
        $am = new accountmanager();
        $am->prepare_accountmanager_for_form($mform);

        $mform->addElement(
            'textarea',
            'description',
            get_string('description', 'local_ai_helpdesk'),
            ['style' => 'width: 100%;', 'rows' => 10]
        );
        $mform->setType('description', PARAM_RAW);
        $mform->addRule('description', get_string('description_missing', 'local_ai_helpdesk'), 'required', null, 'server');

        $mform->addElement('checkbox', 'postto2ndlevel', '', get_string(
            'postto2ndlevel:description',
            'local_ai_helpdesk',
            ['sitename' => $SITE->fullname]
        ));
        $mform->setType('postto2ndlevel', PARAM_BOOL);
        $mform->setDefault('postto2ndlevel', 0);

        $mform->addElement('html', $OUTPUT->render_from_template('local_ai_helpdesk/screenshot_upload', []));

        if (assistant::is_enabled()) {
            // People are told before they send a request that an AI may answer it.
            $mform->addElement('html', \html_writer::div(
                get_string('aireply:formnotice', 'local_ai_helpdesk'),
                'alert alert-info small',
                ['data-region' => 'local_ai_helpdesk-ainotice']
            ));
        }
    }

    /**
     * Validate the submitted data. Custom validation should be added here.
     *
     * @param array $data the submitted data.
     * @param array $files the submitted files.
     * @return array of errors, keyed by element name.
     */
    public function validation($data, $files): array {
        $errors = [];
        return $errors;
    }

    /**
     * Get the priority levels a request can be filed with.
     *
     * @return array of prefix => label.
     */
    public function return_priority_options(): array {
        return [
            "" => get_string('prioritylvl:low', 'local_ai_helpdesk'),
            "!" => get_string('prioritylvl:mid', 'local_ai_helpdesk'),
            "!!" => get_string('prioritylvl:high', 'local_ai_helpdesk'),
        ];
    }
}
