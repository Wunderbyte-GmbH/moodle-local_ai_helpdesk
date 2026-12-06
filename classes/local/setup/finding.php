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
 * Something the setup check found.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\setup;

use moodle_url;

/**
 * Something the setup check found: what is missing, how bad that is and where to fix it.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class finding {
    /** @var string Requests get lost or go somewhere else than the helpdesk. */
    public const ERROR = 'error';

    /** @var string Requests arrive, but something does not work as it should. */
    public const WARNING = 'warning';

    /** @var string Works as configured, but is worth knowing. */
    public const INFO = 'info';

    /**
     * Create a finding.
     *
     * @param string $key what was checked, for example "supportforum".
     * @param string $level one of the constants.
     * @param string $message what was found, as plain text.
     * @param array $links where to fix it: [['url' => moodle_url, 'text' => string], ...].
     */
    public function __construct(
        /** @var string what was checked */
        public readonly string $key,
        /** @var string one of the constants */
        public readonly string $level,
        /** @var string what was found, as plain text */
        public readonly string $message,
        /** @var array where to fix it */
        public readonly array $links = [],
    ) {
    }

    /**
     * The data for the template local_ai_helpdesk/setup_status.
     *
     * @return array
     */
    public function export_for_template(): array {
        $alerts = [self::ERROR => 'danger', self::WARNING => 'warning', self::INFO => 'info'];
        return [
            'key' => $this->key,
            'level' => $this->level,
            'alertclass' => $alerts[$this->level],
            'message' => $this->message,
            'links' => array_map(fn(array $link): array => [
                'url' => $link['url'] instanceof moodle_url ? $link['url']->out(false) : (string) $link['url'],
                'text' => $link['text'],
            ], $this->links),
            'haslinks' => !empty($this->links),
        ];
    }
}
