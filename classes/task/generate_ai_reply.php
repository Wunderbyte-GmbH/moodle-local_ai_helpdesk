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
 * Lets the AI assistant write a queued reply.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\task;

use local_ai_helpdesk\local\ai\assistant;

/**
 * Lets the AI assistant write a queued reply, see assistant::process().
 *
 * The task runs as the person who asked, so that the knowledge is searched with their permissions.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class generate_ai_reply extends \core\task\adhoc_task {
    /**
     * Write the reply.
     *
     * @return void
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        assistant::process((int) ($data->replyid ?? 0));
    }
}
