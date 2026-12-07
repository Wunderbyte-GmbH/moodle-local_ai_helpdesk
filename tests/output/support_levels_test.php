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

namespace local_ai_helpdesk\output;

use advanced_testcase;
use local_ai_helpdesk\local\setup\support_model;

/**
 * Tests of the diagram of the support levels.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\output\support_levels
 */
final class support_levels_test extends advanced_testcase {
    /**
     * The levels of the diagram, keyed by level.
     *
     * @param support_levels $levels
     * @return array
     */
    private function export(support_levels $levels): array {
        global $PAGE;
        $data = $levels->export_for_template($PAGE->get_renderer('core'));
        return array_column($data['levels'], null, 'key') + ['data' => $data];
    }

    /**
     * Every level in order, with arrows between them and the levels of the page marked.
     *
     * @return void
     */
    public function test_levels(): void {
        $this->resetAfterTest();
        support_model::set(support_model::COURSES);

        $levels = $this->export(new support_levels([support_levels::FIRSTLEVEL], true));
        $data = $levels['data'];
        $this->assertSame(
            [support_levels::REQUEST, support_levels::FIRSTLEVEL, support_levels::SECONDLEVEL, support_levels::THIRDLEVEL],
            array_column($data['levels'], 'key')
        );
        $this->assertTrue($data['open']);
        $this->assertNotEmpty($data['note']);
        $this->assertFalse($levels[support_levels::REQUEST]['hasarrow']);
        $this->assertSame(get_string('supportlevels:assigns', 'local_ai_helpdesk'), $levels[support_levels::THIRDLEVEL]['arrow']);
        $this->assertTrue($levels[support_levels::FIRSTLEVEL]['highlight']);
        $this->assertFalse($levels[support_levels::SECONDLEVEL]['highlight']);
        $this->assertFalse($levels[support_levels::FIRSTLEVEL]['unused']);
    }

    /**
     * With one central forum the first level is shown as not used, and nothing is said about other courses.
     *
     * @return void
     */
    public function test_central_forum_has_no_first_level(): void {
        $this->resetAfterTest();
        support_model::set(support_model::CENTRAL);

        $levels = $this->export(new support_levels());
        $this->assertTrue($levels[support_levels::FIRSTLEVEL]['unused']);
        $this->assertSame(
            get_string('supportlevels:firstlevel:central', 'local_ai_helpdesk'),
            $levels[support_levels::FIRSTLEVEL]['text']
        );
        $this->assertSame('', $levels['data']['note']);
        $this->assertFalse($levels['data']['open']);
    }
}
