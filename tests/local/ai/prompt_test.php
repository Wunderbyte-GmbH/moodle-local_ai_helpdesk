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
 * Tests for the prompt of the AI assistant.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use advanced_testcase;

/**
 * Tests for the prompt of the AI assistant and how its answers are read.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\ai\prompt
 */
final class prompt_test extends advanced_testcase {
    /**
     * The answers models give are read as well as possible.
     *
     * @return void
     */
    public function test_parse(): void {
        $suggestion = prompt::parse('{"confident": true, "reply": "Click **Forgotten password**."}');
        $this->assertSame('Click **Forgotten password**.', $suggestion->reply);
        $this->assertTrue($suggestion->confident);

        $fence = str_repeat(chr(96), 3);
        $suggestion = prompt::parse($fence . "json\n{\"confident\": false, \"reply\": \"Ask your teacher.\"}\n" . $fence);
        $this->assertSame('Ask your teacher.', $suggestion->reply);
        $this->assertFalse($suggestion->confident);

        // Text instead of JSON is a reply, but not a sure one.
        $suggestion = prompt::parse('Just text.');
        $this->assertSame('Just text.', $suggestion->reply);
        $this->assertFalse($suggestion->confident);

        // The string "true" does not count as sure.
        $this->assertFalse(prompt::parse('{"confident": "true", "reply": "x"}')->confident);

        $this->assertNull(prompt::parse(''));
        $this->assertNull(prompt::parse('{"confident": true, "reply": " "}'));
    }

    /**
     * The instructions name the site, the enabled activities and the instructions of the administration.
     *
     * @return void
     */
    public function test_instructions(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('aiinstructions', 'Never discuss grades.', 'local_ai_helpdesk');
        $instructions = prompt::instructions();
        $this->assertStringContainsString($CFG->wwwroot, $instructions);
        $this->assertStringContainsString('Forum', $instructions);
        $this->assertStringContainsString('Never discuss grades.', $instructions);

        $DB = $GLOBALS['DB'];
        $DB->set_field('modules', 'visible', 0, ['name' => 'forum']);
        \core_plugin_manager::reset_caches();
        $this->assertStringNotContainsString('Forum,', prompt::instructions());
    }
}
