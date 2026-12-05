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
 * Web service to find knowledge that may answer a support request while it is typed.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\external;

use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ai_helpdesk\local\knowledge\query;
use local_ai_helpdesk\local\knowledge\result;
use local_ai_helpdesk\local\knowledge\search_service;

/**
 * Web service to find knowledge that may answer a support request while it is typed.
 *
 * Like the support form it can be used without logging in when the guest mode is on.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class search_knowledge extends external_api {
    /**
     * Returns description of method parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'query' => new external_value(PARAM_TEXT, 'what the person typed as subject of the request'),
            'pagetype' => new external_value(
                PARAM_ALPHANUMEXT,
                'page type of the page the request is filed from',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Find knowledge for the subject of a request.
     *
     * @param string $query what the person typed.
     * @param string $pagetype the page type of the page the request is filed from.
     * @return array
     */
    public static function execute(string $query, string $pagetype = ''): array {
        global $PAGE;

        $params = self::validate_parameters(self::execute_parameters(), ['query' => $query, 'pagetype' => $pagetype]);

        if (isloggedin() && !isguestuser()) {
            self::validate_context(context_system::instance());
        } else {
            // The form is only offered to people who are not logged in when the guest mode is on.
            if (empty(get_config('local_ai_helpdesk', 'guestmodeenabled'))) {
                throw new \moodle_exception('guestmodedisabled', 'local_ai_helpdesk');
            }
            $PAGE->set_context(context_system::instance());
        }

        $service = new search_service();
        if (!$service->is_enabled()) {
            return ['results' => []];
        }
        $results = $service->search(new query($params['query'], $params['pagetype']));
        return ['results' => array_map(fn(result $result): array => $result->to_array(), $results)];
    }

    /**
     * Return definition.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'results' => new external_multiple_structure(new external_single_structure([
                'title' => new external_value(PARAM_RAW, 'title, formatted for output'),
                'url' => new external_value(PARAM_URL, 'where it is'),
                'snippet' => new external_value(PARAM_TEXT, 'plain text around the words searched for'),
                'source' => new external_value(PARAM_RAW, 'where it comes from, formatted for output'),
            ])),
        ]);
    }
}
