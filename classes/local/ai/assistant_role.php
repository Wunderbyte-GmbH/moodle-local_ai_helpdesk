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
 * The role of the AI assistant account: what it may do with the Wizard.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use context_system;
use stdClass;

/**
 * The role of the AI assistant account: what it may do with the Wizard.
 *
 * Every skill of the Wizard needs a capability of its own, checked for the account that runs it. The
 * assistant account gets a system role that allows using the Wizard and a few skills that only read.
 * The role is created once, when the Wizard writes its first reply; administrators can change it like
 * any role, for example to let the assistant diagnose the permissions of other people.
 *
 * Skills that remember things are always prohibited: the account answers many people, and what one of
 * them said must not reach the next.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assistant_role {
    /** @var string short name of the role. */
    const SHORTNAME = 'local_ai_helpdesk_assistant';

    /** @var string[] allowed when the role is created. */
    const ALLOWED = [
        'local/wizard:useaiinstructions',
        'local/wizard:skill_core_find_content',
        'local/wizard:skill_wizard_explain_docs',
        'local/wizard:skill_core_diagnose_permissions',
        'local/wizard:skill_core_diagnose_notifications',
        'local/ai_helpdesk:skill_local_ai_helpdesk_search_knowledge',
    ];

    /** @var string[] prohibited, always: skills that keep something from one conversation for the next. */
    const PROHIBITED = [
        'local/wizard:skill_wizard_remember',
        'local/wizard:skill_wizard_recall_memory',
        'local/wizard:skill_wizard_list_memories',
        'local/wizard:skill_wizard_forget',
    ];

    /**
     * Create the role if needed, prohibit the memory skills and assign the role to the account.
     *
     * @param stdClass $agent the account of the AI assistant.
     * @return int the id of the role.
     */
    public static function ensure(stdClass $agent): int {
        global $DB;
        $context = context_system::instance();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => self::SHORTNAME]);
        if (!$roleid) {
            $roleid = create_role(
                get_string('assistantrole', 'local_ai_helpdesk'),
                self::SHORTNAME,
                get_string('assistantrole:description', 'local_ai_helpdesk')
            );
            set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
            foreach (self::ALLOWED as $capability) {
                if (get_capability_info($capability)) {
                    assign_capability($capability, CAP_ALLOW, $roleid, $context->id);
                }
            }
        }
        $changed = false;
        foreach (self::PROHIBITED as $capability) {
            if (!get_capability_info($capability)) {
                continue;
            }
            $permission = $DB->get_field('role_capabilities', 'permission', [
                'roleid' => $roleid,
                'contextid' => $context->id,
                'capability' => $capability,
            ]);
            if ((int) $permission !== CAP_PROHIBIT) {
                assign_capability($capability, CAP_PROHIBIT, $roleid, $context->id, true);
                $changed = true;
            }
        }
        if (!user_has_role_assignment($agent->id, $roleid, $context->id)) {
            role_assign($roleid, $agent->id, $context->id);
            $changed = true;
        }
        if ($changed) {
            $context->mark_dirty();
        }
        return $roleid;
    }

    /**
     * Delete the role, when the plugin is uninstalled.
     *
     * @return void
     */
    public static function delete(): void {
        global $DB;
        $roleid = $DB->get_field('role', 'id', ['shortname' => self::SHORTNAME]);
        if ($roleid) {
            delete_role($roleid);
        }
    }
}
