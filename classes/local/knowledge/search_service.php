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
 * Searches all knowledge sources for a support request.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\knowledge;

/**
 * Searches all knowledge sources for a support request, with the permissions of the current user.
 *
 * Used for the suggestions in the support form and as the knowledge the AI agent answers with.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class search_service {
    /** @var int the most results from the content of the site. */
    const DEFAULT_LIMIT = 5;

    /** @var source[] the sources of content on the site, searched in this order. */
    protected array $contentsources;

    /** @var source[] the sources pointing elsewhere, appended after the content. */
    protected array $linksources;

    /**
     * Create the service.
     *
     * @param source[]|null $contentsources the sources of content on the site, null for the default ones.
     * @param source[]|null $linksources the sources pointing elsewhere, null for the default ones.
     */
    public function __construct(?array $contentsources = null, ?array $linksources = null) {
        $this->contentsources = $contentsources ?? [new course_source()];
        $this->linksources = $linksources ?? [new moodle_docs_source()];
    }

    /**
     * Whether the suggestions in the support form are switched on and there is anything to search.
     *
     * @return bool
     */
    public function is_enabled(): bool {
        if (empty(get_config('local_ai_helpdesk', 'knowledgesuggestions'))) {
            return false;
        }
        foreach (array_merge($this->contentsources, $this->linksources) as $source) {
            if ($source->is_available()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Search every available source.
     *
     * @param query $query what is searched for.
     * @param int $limit the most results from the content of the site; links elsewhere come on top of it.
     * @return result[] the content of the site best first, then the links elsewhere.
     */
    public function search(query $query, int $limit = self::DEFAULT_LIMIT): array {
        if ($query->is_empty()) {
            return [];
        }
        $content = [];
        foreach ($this->contentsources as $source) {
            if ($source->is_available()) {
                array_push($content, ...$source->search($query, $limit));
            }
        }
        usort($content, fn(result $a, result $b): int => $b->score <=> $a->score);

        // The same thing found twice, for example a page by its name and by its text, is shown once.
        $results = [];
        foreach ($content as $result) {
            $results[$result->url] ??= $result;
        }
        $results = array_slice(array_values($results), 0, $limit);

        foreach ($this->linksources as $source) {
            if ($source->is_available()) {
                array_push($results, ...$source->search($query, $limit));
            }
        }
        return $results;
    }
}
