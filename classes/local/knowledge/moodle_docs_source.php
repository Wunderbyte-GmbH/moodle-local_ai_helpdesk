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
 * Points to the Moodle documentation.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\knowledge;

/**
 * Points to the Moodle documentation (setting knowledgemoodledocs): the page about the page the request is filed
 * from, the same link as "Moodle Docs for this page" in the footer, and a search for the text in the documentation.
 *
 * The server never contacts the documentation site. Both are links the browser of the person opens.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class moodle_docs_source implements source {
    /**
     * Whether the source is switched on and can search at all.
     *
     * @return bool
     */
    public function is_available(): bool {
        global $CFG;
        return !empty(get_config('local_ai_helpdesk', 'knowledgemoodledocs')) && !empty($CFG->docroot);
    }

    /**
     * The links into the Moodle documentation for a request.
     *
     * @param query $query what is searched for.
     * @param int $limit the most results to return.
     * @return result[]
     */
    public function search(query $query, int $limit): array {
        if ($query->is_empty() || $limit < 1) {
            return [];
        }
        $source = get_string('knowledge:moodledocs', 'local_ai_helpdesk');
        $results = [];
        if ($query->pagetype !== '') {
            $results[] = new result(
                get_string('knowledge:moodledocs:page', 'local_ai_helpdesk'),
                get_docs_url(str_replace('-', '/', $query->pagetype)),
                '',
                $source,
                0.0
            );
        }
        // Moodle sets arg_separator.output to &amp;, which a URL that is escaped on output must not contain.
        $results[] = new result(
            get_string('knowledge:moodledocs:search', 'local_ai_helpdesk', s($query->text)),
            get_docs_url('index.php?' . http_build_query(['search' => $query->text, 'title' => 'Special:Search'], '', '&')),
            '',
            $source,
            0.0
        );
        return array_slice($results, 0, $limit);
    }
}
