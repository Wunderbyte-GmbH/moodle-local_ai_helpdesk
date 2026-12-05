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
 * Something that writes replies to support requests.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

/**
 * Something that writes replies to support requests: the AI subsystem of Moodle, or the agent of local_wizard.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface engine {
    /**
     * A short name of the engine, stored with every reply it writes.
     *
     * @return string
     */
    public function get_name(): string;

    /**
     * Whether the engine can write replies on this site now.
     *
     * @return bool
     */
    public function is_available(): bool;

    /**
     * Write a reply.
     *
     * @param request $request
     * @return suggestion
     * @throws \moodle_exception when no reply could be written.
     */
    public function generate(request $request): suggestion;
}
