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
 * Tests for the query of a knowledge search.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\knowledge;

use basic_testcase;

/**
 * Tests for the query of a knowledge search.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\knowledge\query
 */
final class query_test extends basic_testcase {
    /**
     * Only the words that say something about the problem are searched for, each once and in lower case.
     *
     * @return void
     */
    public function test_words(): void {
        $query = new query('How can I reset my PASSWORD? Reset does not work, ich kann das Passwort nicht ändern');
        $this->assertSame(['reset', 'password', 'work', 'passwort', 'ändern'], $query->words);
        $this->assertFalse($query->is_empty());

        $this->assertTrue((new query('How can I do it?'))->is_empty());
        $this->assertCount(query::MAX_WORDS, (new query('alpha bravo charlie delta echo foxtrot golf hotel india juliet'))->words);
    }

    /**
     * Only a page type made of the characters Moodle uses for them is kept.
     *
     * @return void
     */
    public function test_pagetype(): void {
        $this->assertSame('mod-forum-view', (new query('x', 'mod-forum-view'))->pagetype);
        $this->assertSame('', (new query('x', '../../etc'))->pagetype);
    }

    /**
     * The match ratio is the share of the words a text contains.
     *
     * @return void
     */
    public function test_match_ratio(): void {
        $query = new query('reset password email');
        $this->assertEqualsWithDelta(1.0, $query->match_ratio('Reset your Password by E-Mail or email'), 0.001);
        $this->assertEqualsWithDelta(2 / 3, $query->match_ratio('Reset your password'), 0.001);
        $this->assertEqualsWithDelta(0.0, $query->match_ratio('Something else'), 0.001);
    }

    /**
     * The snippet shows the text around the first word found.
     *
     * @return void
     */
    public function test_snippet(): void {
        $query = new query('password');
        $this->assertSame('Short text', $query->snippet("Short \n  text"));

        $text = str_repeat('Lorem ipsum dolor sit amet. ', 20) . 'Your password can be reset on the login page. ' .
            str_repeat('Consectetur adipiscing elit. ', 20);
        $snippet = $query->snippet($text, 80);
        $this->assertStringContainsString('password', $snippet);
        $this->assertStringStartsWith('…', $snippet);
        $this->assertStringEndsWith('…', $snippet);
    }
}
