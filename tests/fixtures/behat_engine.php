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
 * The engine of the AI assistant in acceptance tests.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\tests;

use local_ai_helpdesk\local\ai\engine;
use local_ai_helpdesk\local\ai\request;
use local_ai_helpdesk\local\ai\suggestion;

/**
 * The engine of the AI assistant in acceptance tests: answers without asking any AI.
 *
 * Selected with the setting aiengine = behat, which only counts on a Behat test site. It is sure about
 * every request except the ones whose subject contains "unsure", and it names the first knowledge it got.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_engine implements engine {
    /**
     * A short name of the engine.
     *
     * @return string
     */
    public function get_name(): string {
        return 'behat';
    }

    /**
     * Always available.
     *
     * @return bool
     */
    public function is_available(): bool {
        return true;
    }

    /**
     * Write a fixed reply.
     *
     * @param request $request
     * @return suggestion
     */
    public function generate(request $request): suggestion {
        $reply = 'Automatic answer to: ' . $request->get_subject();
        if ($request->knowledge) {
            $first = $request->knowledge[0];
            $reply .= "\n\nSee [" . html_entity_decode($first->title) . '](' . $first->url . ')';
        }
        return new suggestion($reply, !str_contains($request->get_subject(), 'unsure'));
    }
}
