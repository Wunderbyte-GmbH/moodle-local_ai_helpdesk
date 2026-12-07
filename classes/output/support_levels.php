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
 * How a request travels through the support levels, as a diagram.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\output;

use local_ai_helpdesk\local\setup\support_model;
use renderable;
use renderer_base;
use templatable;

/**
 * How a request travels through the support levels, as a diagram.
 *
 * The pages that set up one of the levels show it, with that level marked, so that whoever sets it up sees
 * where it sits: who answers first, who gets what is forwarded and what an area in the platform team means.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class support_levels implements renderable, templatable {
    /** @var string Somebody files a request. */
    public const REQUEST = 'request';

    /** @var string The support of a course. */
    public const FIRSTLEVEL = 'firstlevel';

    /** @var string The platform team, members without an area. */
    public const SECONDLEVEL = 'secondlevel';

    /** @var string The platform team, members with an area. */
    public const THIRDLEVEL = 'thirdlevel';

    /** @var string[] the levels the page sets up. */
    private array $highlight;

    /** @var bool whether the diagram is shown at once rather than folded. */
    private bool $open;

    /**
     * Constructor.
     *
     * @param string[] $highlight the levels the page sets up, see the constants.
     * @param bool $open show the diagram at once rather than folded.
     */
    public function __construct(array $highlight = [], bool $open = false) {
        $this->highlight = $highlight;
        $this->open = $open;
    }

    /**
     * Export the levels for the template local_ai_helpdesk/support_levels.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $model = support_model::get();
        // With one central forum nobody answers in a course, so the first level is shown, but as not used.
        $central = $model === support_model::CENTRAL;
        // The arrow in front of each level, with what moves the request there.
        $arrows = [
            self::REQUEST => null,
            self::FIRSTLEVEL => '',
            self::SECONDLEVEL => 'forwards',
            self::THIRDLEVEL => 'assigns',
        ];
        $levels = [];
        foreach ($arrows as $level => $arrow) {
            $unused = $central && $level === self::FIRSTLEVEL;
            $levels[] = [
                'key' => $level,
                'name' => get_string('supportlevels:' . $level, 'local_ai_helpdesk'),
                'title' => get_string('supportlevels:' . $level . ':title', 'local_ai_helpdesk'),
                'text' => get_string('supportlevels:' . $level . ($unused ? ':central' : ':text'), 'local_ai_helpdesk'),
                'unused' => $unused,
                'highlight' => in_array($level, $this->highlight, true),
                'arrow' => $arrow ? get_string('supportlevels:' . $arrow, 'local_ai_helpdesk') : '',
                'hasarrow' => $arrow !== null,
            ];
        }
        return [
            'levels' => $levels,
            'note' => $model === support_model::COURSES ? get_string('supportlevels:note', 'local_ai_helpdesk') : '',
            'open' => $this->open,
        ];
    }
}
