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
 * The setup of the helpdesk in the system status report.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\check;

use core\check\check;
use core\check\result;
use local_ai_helpdesk\local\setup\finding;
use local_ai_helpdesk\local\setup\setup_status;

/**
 * The setup of the helpdesk in the system status report (Site administration > Reports > System status).
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup extends check {
    /**
     * The name of the check.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('setup:checkname', 'local_ai_helpdesk');
    }

    /**
     * Where to fix what was found.
     *
     * @return \action_link
     */
    public function get_action_link(): ?\action_link {
        return new \action_link(
            new \moodle_url('/admin/settings.php', ['section' => 'local_ai_helpdesk_settings']),
            get_string('pluginname', 'local_ai_helpdesk')
        );
    }

    /**
     * Run the check.
     *
     * @return result
     */
    public function get_result(): result {
        $findings = setup_status::get_findings();
        $levels = array_map(fn(finding $finding): string => $finding->level, $findings);
        if (in_array(finding::ERROR, $levels)) {
            $status = result::ERROR;
            $summary = get_string('setup:notsetup', 'local_ai_helpdesk');
        } else if (in_array(finding::WARNING, $levels)) {
            $status = result::WARNING;
            $summary = get_string('setup:incomplete', 'local_ai_helpdesk');
        } else {
            $status = result::OK;
            $summary = get_string('setup:ok', 'local_ai_helpdesk');
        }
        return new result($status, $summary, setup_status::render($findings));
    }
}
