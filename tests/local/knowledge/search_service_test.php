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
 * Tests for the search of all knowledge sources.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\knowledge;

use advanced_testcase;

/**
 * Tests for the search of all knowledge sources and the links to the Moodle documentation.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\knowledge\search_service
 * @covers     \local_ai_helpdesk\local\knowledge\moodle_docs_source
 */
final class search_service_test extends advanced_testcase {
    /**
     * A source that returns fixed results.
     *
     * @param result[] $results
     * @return source
     */
    private function fixed_source(array $results): source {
        return new class ($results) implements source {
            /**
             * Create the source.
             *
             * @param result[] $results
             */
            public function __construct(
                /** @var result[] the results returned for every query. */
                private array $results
            ) {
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
             * The fixed results.
             *
             * @param query $query
             * @param int $limit
             * @return result[]
             */
            public function search(query $query, int $limit): array {
                return array_slice($this->results, 0, $limit);
            }
        };
    }

    /**
     * Content is ranked across sources, found once, limited, and followed by the links elsewhere.
     *
     * @return void
     */
    public function test_search_merges_sources(): void {
        $this->resetAfterTest();
        $a = new result('A', 'https://example.com/a', '', 'One', 0.6);
        $b = new result('B', 'https://example.com/b', '', 'One', 1.5);
        $bagain = new result('B again', 'https://example.com/b', '', 'Two', 0.7);
        $c = new result('C', 'https://example.com/c', '', 'Two', 0.9);
        $link = new result('Docs', 'https://docs.example.com', '', 'Docs', 0.0);

        $service = new search_service(
            [$this->fixed_source([$a, $b]), $this->fixed_source([$bagain, $c])],
            [$this->fixed_source([$link])]
        );
        $titles = array_map(fn(result $r): string => $r->title, $service->search(new query('anything'), 2));
        $this->assertSame(['B', 'C', 'Docs'], $titles);

        $this->assertSame([], $service->search(new query('how')));
    }

    /**
     * The suggestions are on when the setting is on and a source can search.
     *
     * @return void
     */
    public function test_is_enabled(): void {
        $this->resetAfterTest();
        set_config('knowledgecourses', '', 'local_ai_helpdesk');
        set_config('knowledgemoodledocs', 0, 'local_ai_helpdesk');
        set_config('knowledgesuggestions', 1, 'local_ai_helpdesk');
        $this->assertFalse((new search_service())->is_enabled());

        set_config('knowledgemoodledocs', 1, 'local_ai_helpdesk');
        $this->assertTrue((new search_service())->is_enabled());

        set_config('knowledgesuggestions', 0, 'local_ai_helpdesk');
        $this->assertFalse((new search_service())->is_enabled());
    }

    /**
     * The Moodle documentation is linked for the page and searched for the text, if a documentation is set.
     *
     * @return void
     */
    public function test_moodle_docs(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('knowledgemoodledocs', 1, 'local_ai_helpdesk');
        $CFG->docroot = 'https://docs.moodle.org';
        $source = new moodle_docs_source();
        $this->assertTrue($source->is_available());

        $results = $source->search(new query('Forum <b>posts</b>', 'mod-forum-view'), 5);
        $this->assertCount(2, $results);
        $this->assertStringEndsWith('/mod/forum/view', $results[0]->url);
        $this->assertStringContainsString('index.php?search=Forum+%3Cb%3Eposts%3C%2Fb%3E&title=Special', $results[1]->url);
        // The text is escaped, because the title is output as it is.
        $this->assertStringContainsString('Forum &lt;b&gt;posts&lt;/b&gt;', $results[1]->title);

        $this->assertCount(1, $source->search(new query('Forum posts'), 5));

        $CFG->docroot = '';
        $this->assertFalse($source->is_available());
        $CFG->docroot = 'https://docs.moodle.org';
        set_config('knowledgemoodledocs', 0, 'local_ai_helpdesk');
        $this->assertFalse($source->is_available());
    }
}
