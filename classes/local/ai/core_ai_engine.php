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
 * Writes replies with the AI subsystem of Moodle.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use core_ai\aiactions\generate_text;

/**
 * Writes replies with the AI subsystem of Moodle (action "Generate text" of the configured AI provider).
 *
 * The action is requested in the name of the AI assistant account, in the context of the support forum,
 * and logged by the AI subsystem like every other AI action.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_ai_engine implements engine {
    /**
     * A short name of the engine, stored with every reply it writes.
     *
     * @return string
     */
    public function get_name(): string {
        return 'coreai';
    }

    /**
     * Whether an AI provider offers the action "Generate text".
     *
     * @return bool
     */
    public function is_available(): bool {
        if (!class_exists(\core_ai\manager::class)) {
            return false;
        }
        // Static on Moodle 4.5, an instance method from 5.0 on: calling it on the instance works for both.
        return (bool) \core\di::get(\core_ai\manager::class)->is_action_available(generate_text::class);
    }

    /**
     * Write a reply.
     *
     * @param request $request
     * @return suggestion
     * @throws \moodle_exception when no reply could be written.
     */
    public function generate(request $request): suggestion {
        $action = new generate_text(
            contextid: $request->context->id,
            userid: (int) agent_user::get()->id,
            prompttext: prompt::build($request),
        );
        $response = \core\di::get(\core_ai\manager::class)->process_action($action);
        if (!$response->get_success()) {
            throw new \moodle_exception('aireply:providererror', 'local_ai_helpdesk', '', $response->get_errormessage());
        }
        $suggestion = prompt::parse((string) ($response->get_response_data()['generatedcontent'] ?? ''));
        if (!$suggestion) {
            throw new \moodle_exception('aireply:empty', 'local_ai_helpdesk');
        }
        return $suggestion;
    }
}
