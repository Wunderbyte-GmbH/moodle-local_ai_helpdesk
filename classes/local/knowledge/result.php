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
 * One piece of knowledge that may answer a support request.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\knowledge;

/**
 * One piece of knowledge that may answer a support request: a page, a book chapter, a glossary entry,
 * an activity or a page of the Moodle documentation.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class result {
    /**
     * Create a result.
     *
     * @param string $title what the result is called, ready for output.
     * @param string $url where it is.
     * @param string $snippet plain text around the words searched for, may be empty.
     * @param string $source where it comes from, for example the name of the course, ready for output.
     * @param float $score how well it matches, higher is better.
     */
    public function __construct(
        /** @var string what the result is called, ready for output. */
        public readonly string $title,
        /** @var string where it is. */
        public readonly string $url,
        /** @var string plain text around the words searched for, may be empty. */
        public readonly string $snippet,
        /** @var string where it comes from, ready for output. */
        public readonly string $source,
        /** @var float how well it matches, higher is better. */
        public readonly float $score
    ) {
    }

    /**
     * The result as context of the template local_ai_helpdesk/knowledge_suggestions and as web service result.
     *
     * @return array
     */
    public function to_array(): array {
        return [
            'title' => $this->title,
            'url' => $this->url,
            'snippet' => $this->snippet,
            'source' => $this->source,
        ];
    }
}
