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
 * Administration settings for local_ai_helpdesk.
 *
 * @package    local_ai_helpdesk
 * @copyright  2018 Digital Education Society (http://www.dibig.at)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ai_helpdesk_settings', get_string('pluginname', 'local_ai_helpdesk'));
    $ADMIN->add('localplugins', $settings);

    // Leads through the setup, and shows how far it is afterwards.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_ai_helpdesk_setup',
        get_string('setup', 'local_ai_helpdesk'),
        new moodle_url('/local/ai_helpdesk/setup.php'),
        'moodle/site:config'
    ));

    $ADMIN->add('localplugins', new admin_externalpage(
        'local_ai_helpdesk_overview',
        get_string('overview', 'local_ai_helpdesk'),
        new moodle_url('/local/ai_helpdesk/overview.php'),
        'moodle/site:config'
    ));

    // Reached from the button below rather than from the tree, so it stays hidden there.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_ai_helpdesk_seedfirstlevel',
        get_string('seedfirstlevel', 'local_ai_helpdesk'),
        new moodle_url('/local/ai_helpdesk/seedfirstlevel.php'),
        'moodle/site:config',
        true
    ));

    // Reached from the button below as well; only offered where local_edusupport left its tables.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_ai_helpdesk_migrate',
        get_string('migrate', 'local_ai_helpdesk'),
        new moodle_url('/local/ai_helpdesk/migrate.php'),
        'moodle/site:config',
        true
    ));

    if ($ADMIN->fulltree) {
        // What is missing for requests to reach somebody, and the way to the setup, first thing on the page.
        $findings = \local_ai_helpdesk\local\setup\setup_status::get_findings();
        $setupurl = new moodle_url('/local/ai_helpdesk/setup.php');
        $complete = \local_ai_helpdesk\local\setup\setup_steps::is_complete(
            \local_ai_helpdesk\local\setup\setup_steps::get_statuses($findings)
        );
        if ($complete) {
            $setupbox = html_writer::div(
                get_string('setup:ok', 'local_ai_helpdesk') . ' ' .
                    html_writer::link($setupurl, get_string('setup:status', 'local_ai_helpdesk')),
                'alert alert-success'
            );
        } else {
            $started = \local_ai_helpdesk\local\setup\support_model::get() !== \local_ai_helpdesk\local\setup\support_model::NONE;
            $setupbox = html_writer::div(
                html_writer::tag('p', get_string('setup:start:description', 'local_ai_helpdesk')) .
                    html_writer::link(
                        $setupurl,
                        get_string($started ? 'setup:continue' : 'setup:start', 'local_ai_helpdesk'),
                        ['class' => 'btn btn-primary']
                    ),
                'border rounded p-3 mb-3',
                ['data-region' => 'local_ai_helpdesk-setupstart']
            );
        }
        $settings->add(new admin_setting_heading(
            'local_ai_helpdesk_setup',
            get_string('setup:title', 'local_ai_helpdesk'),
            $setupbox . \local_ai_helpdesk\local\setup\setup_status::render($findings)
        ));

        // Requests of people who reach no support forum are sent by e-mail.
        $settings->add(
            new admin_setting_configtext(
                'local_ai_helpdesk/requestemail',
                get_string('requestemail', 'local_ai_helpdesk'),
                get_string('requestemail:description', 'local_ai_helpdesk', s(\core_user::get_support_user()->email)),
                '',
                PARAM_EMAIL
            )
        );

        $settings->add(
            new admin_setting_configtextarea(
                'local_ai_helpdesk/extralinks',
                get_string('extralinks', 'local_ai_helpdesk'),
                get_string('extralinks:description', 'local_ai_helpdesk'),
                '',
                PARAM_TEXT
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/trackhost',
                get_string('trackhost', 'local_ai_helpdesk'),
                get_string('trackhost:description', 'local_ai_helpdesk'),
                1
            )
        );

        // FAQ read.
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/faqread',
                get_string('faqread', 'local_ai_helpdesk'),
                '',
                1
            )
        );

        // FAQ Link.
        $settings->add(
            new admin_setting_configtext(
                'local_ai_helpdesk/faqlink',
                get_string('faqlink', 'local_ai_helpdesk'),
                get_string('faqlink:description', 'local_ai_helpdesk'),
                ''
            )
        );

        // Knowledge that may answer a request, suggested while its subject is typed.
        $settings->add(new admin_setting_heading(
            'local_ai_helpdesk_knowledge',
            get_string('knowledge', 'local_ai_helpdesk'),
            get_string('knowledge:description', 'local_ai_helpdesk')
        ));
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/knowledgesuggestions',
                get_string('knowledgesuggestions', 'local_ai_helpdesk'),
                get_string('knowledgesuggestions:description', 'local_ai_helpdesk'),
                1
            )
        );
        $settings->add(
            new \local_ai_helpdesk\admin\setting_courses(
                'local_ai_helpdesk/knowledgecourses',
                get_string('knowledgecourses', 'local_ai_helpdesk'),
                get_string('knowledgecourses:description', 'local_ai_helpdesk')
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/knowledgemoodledocs',
                get_string('knowledgemoodledocs', 'local_ai_helpdesk'),
                get_string('knowledgemoodledocs:description', 'local_ai_helpdesk'),
                1
            )
        );

        // The AI assistant that answers requests.
        $aiproviders = new moodle_url('/admin/settings.php', ['section' => 'aiprovider']);
        $settings->add(new admin_setting_heading(
            'local_ai_helpdesk_ai',
            get_string('ai', 'local_ai_helpdesk'),
            get_string('ai:description', 'local_ai_helpdesk', $aiproviders->out(false))
        ));
        $settings->add(
            new admin_setting_configselect(
                'local_ai_helpdesk/aimode',
                get_string('aimode', 'local_ai_helpdesk'),
                get_string('aimode:description', 'local_ai_helpdesk'),
                \local_ai_helpdesk\local\ai\assistant::MODE_OFF,
                [
                    \local_ai_helpdesk\local\ai\assistant::MODE_OFF => get_string('aimode:off', 'local_ai_helpdesk'),
                    \local_ai_helpdesk\local\ai\assistant::MODE_REVIEW => get_string('aimode:review', 'local_ai_helpdesk'),
                    \local_ai_helpdesk\local\ai\assistant::MODE_AUTO => get_string('aimode:auto', 'local_ai_helpdesk'),
                ]
            )
        );
        if (\local_ai_helpdesk\local\ai\wizard_engine::is_installed()) {
            $settings->add(
                new admin_setting_configselect(
                    'local_ai_helpdesk/aiengine',
                    get_string('aiengine', 'local_ai_helpdesk'),
                    get_string('aiengine:description', 'local_ai_helpdesk'),
                    \local_ai_helpdesk\local\ai\engine_factory::CORE_AI,
                    [
                        \local_ai_helpdesk\local\ai\engine_factory::CORE_AI => get_string('aiengine:coreai', 'local_ai_helpdesk'),
                        \local_ai_helpdesk\local\ai\engine_factory::WIZARD => get_string('aiengine:wizard', 'local_ai_helpdesk'),
                    ]
                )
            );
        }
        $settings->add(
            new admin_setting_configtext(
                'local_ai_helpdesk/aimaxreplies',
                get_string('aimaxreplies', 'local_ai_helpdesk'),
                get_string('aimaxreplies:description', 'local_ai_helpdesk'),
                \local_ai_helpdesk\local\ai\assistant::DEFAULT_MAX_REPLIES,
                PARAM_INT
            )
        );
        $settings->add(
            new admin_setting_configtextarea(
                'local_ai_helpdesk/aiinstructions',
                get_string('aiinstructions', 'local_ai_helpdesk'),
                get_string('aiinstructions:description', 'local_ai_helpdesk'),
                '',
                PARAM_TEXT
            )
        );

        // Disable User Profile Links.
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/userlinks',
                get_string('userlinks', 'local_ai_helpdesk'),
                get_string('userlinks:description', 'local_ai_helpdesk'),
                1
            )
        );

        // Priority LVL.
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/prioritylvl',
                get_string('prioritylvl', 'local_ai_helpdesk'),
                get_string('prioritylvl:description', 'local_ai_helpdesk'),
                1
            )
        );

        // Disable Telephone Link.
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/phonefield',
                get_string('phonefield', 'local_ai_helpdesk'),
                get_string('phonefield:description', 'local_ai_helpdesk'),
                1
            )
        );

        // Delete threshhold.
        $settings->add(
            new admin_setting_configduration(
                'local_ai_helpdesk/deletethreshhold',
                get_string('deletethreshhold', 'local_ai_helpdesk'),
                get_string('deletethreshhold:description', 'local_ai_helpdesk'),
                4 * WEEKSECS
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/auto2ndlvl',
                get_string('auto2ndlvl', 'local_ai_helpdesk'),
                get_string('auto2ndlvl:description', 'local_ai_helpdesk'),
                0
            )
        );

        $settings->add(
            new admin_setting_configtextarea(
                'local_ai_helpdesk/predefined_subjects',
                get_string('predefined_subjects', 'local_ai_helpdesk'),
                get_string('predefined_subjects:description', 'local_ai_helpdesk'),
                '',
                PARAM_TEXT
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/predefined_subjects_prefix',
                get_string('predefined_subjects_prefix', 'local_ai_helpdesk'),
                get_string('predefined_subjects_prefix:description', 'local_ai_helpdesk'),
                0
            )
        );

        // Prepage before form.
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/enableprepage',
                get_string('enableprepage', 'local_ai_helpdesk'),
                get_string('enableprepage:description', 'local_ai_helpdesk'),
                0
            )
        );

        $settings->add(
            new admin_setting_configtextarea(
                'local_ai_helpdesk/prepage',
                get_string('prepage', 'local_ai_helpdesk'),
                get_string('prepage:description', 'local_ai_helpdesk'),
                '',
                PARAM_RAW
            )
        );

        // Prepage before form.
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/firstlvlgroupmode',
                get_string('firstlvlgroupmode', 'local_ai_helpdesk'),
                get_string('firstlvlgroupmode:description', 'local_ai_helpdesk'),
                0
            )
        );

        $settings->add(
            new admin_setting_configtext(
                'local_ai_helpdesk/customfieldname',
                get_string('customfieldname', 'local_ai_helpdesk'),
                get_string('customfieldname:description', 'local_ai_helpdesk'),
                ''
            )
        );

        $settings->add(
            new admin_setting_configtext(
                'local_ai_helpdesk/rolename',
                get_string('rolename', 'local_ai_helpdesk'),
                get_string('rolename:description', 'local_ai_helpdesk'),
                ''
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/showresponsibles',
                get_string('showresponsibles', 'local_ai_helpdesk'),
                get_string('showresponsibles:description', 'local_ai_helpdesk'),
                1
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/holidaymodeenabled',
                get_string('holidaymodeenabled', 'local_ai_helpdesk'),
                get_string('holidaymodeenabled:description', 'local_ai_helpdesk'),
                0
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/guestmodeenabled',
                get_string('guestmodeenabled', 'local_ai_helpdesk'),
                get_string('guestmodeenabled:description', 'local_ai_helpdesk'),
                0
            )
        );

        $options = [
            0 => get_string('inactive'),
            60 => "1 " . get_string('minute'),
            600 => "10 " . get_string('minutes'),
            3600 => "60 " . get_string('minutes'),
        ];

        $settings->add(
            new admin_setting_configselect(
                'local_ai_helpdesk/spamprotectionthreshold',
                get_string('spamprotection:threshold', 'local_ai_helpdesk'),
                get_string('spamprotection:threshold:description', 'local_ai_helpdesk'),
                600,
                $options
            )
        );

        $settings->add(
            new admin_setting_configselect(
                'local_ai_helpdesk/spamprotectionlimit',
                get_string('spamprotection:limit', 'local_ai_helpdesk'),
                get_string('spamprotection:limit:description', 'local_ai_helpdesk'),
                5,
                [ 1 => 1, 2 => 2, 5 => 5, 10 => 10, 20 => 20]
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/sendreminders',
                get_string('cron:reminder:title', 'local_ai_helpdesk'),
                '',
                0
            )
        );

        $settings->add(new admin_setting_configduration(
            'local_ai_helpdesk/timebeforereminder',
            get_string('timebeforereminder', 'local_ai_helpdesk'),
            '',
            2,
            86400
        ));

        $settings->add(new admin_setting_heading('local_ai_helpdesk_messaging', get_string(
            'messagepreferences',
            'message'
        ), ''));
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/sendmsgonset2ndlvl',
                get_string('sendmsgonset2ndlvl', 'local_ai_helpdesk'),
                get_string('sendmsgonset2ndlvl:description', 'local_ai_helpdesk'),
                0
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/sendoriginalrequest',
                get_string('sendoriginalrequest', 'local_ai_helpdesk'),
                get_string('sendoriginalrequest:description', 'local_ai_helpdesk'),
                1
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/sendsupporterassignments',
                get_string('sendsupporterassignments', 'local_ai_helpdesk'),
                get_string('sendsupporterassignments:description', 'local_ai_helpdesk'),
                1
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/sendissueclosed',
                get_string('sendissueclosed', 'local_ai_helpdesk'),
                get_string('sendissueclosed:description', 'local_ai_helpdesk'),
                1
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'local_ai_helpdesk/sendrequestreceived',
                get_string('sendrequestreceived', 'local_ai_helpdesk'),
                get_string('sendrequestreceived:description', 'local_ai_helpdesk'),
                1
            )
        );

        $actions = [
            (object) ['name' => 'supporters', 'href' => 'choosesupporters.php'],
            (object) ['name' => 'setaccountmanager', 'href' => 'accountmanager.php'],
            (object) ['name' => 'seedfirstlevel', 'href' => 'seedfirstlevel.php'],
            (object) ['name' => 'overview', 'href' => 'overview.php'],
        ];
        if (\local_ai_helpdesk\local\migration\edusupport_migrator::source_exists()) {
            $actions[] = (object) ['name' => 'migrate', 'href' => 'migrate.php'];
        }
        $links = '';
        foreach ($actions as $action) {
            $links .= html_writer::link(
                new moodle_url('/local/ai_helpdesk/' . $action->href),
                html_writer::tag('i', '', ['class' => 'fa fa-users', 'aria-hidden' => 'true']) . ' ' .
                    get_string($action->name, 'local_ai_helpdesk'),
                ['class' => 'btn btn-secondary mr-2 me-2 mb-3']
            );
        }
        $links = html_writer::div($links, 'grid-eq-3');
        $settings->add(new admin_setting_heading('local_ai_helpdesk_actions', get_string('settings'), $links));

        // The help menu is cached as it was rendered, and most of these settings show in it.
        foreach ($settings->settings as $setting) {
            $setting->set_updatedcallback('local_ai_helpdesk\\local\\supportmenu_cache::purge');
        }
    }
}
