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
 * Tests for the search of the knowledge base courses.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\knowledge;

use advanced_testcase;

/**
 * Tests for the search of the knowledge base courses, without global search.
 *
 * @package    local_ai_helpdesk
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ai_helpdesk\local\knowledge\course_source
 */
final class course_source_test extends advanced_testcase {
    /** @var \stdClass the knowledge base course. */
    private \stdClass $course;

    /** @var \stdClass a student of the knowledge base course. */
    private \stdClass $student;

    /**
     * A knowledge base course with a page, a book, a glossary and a forum.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();

        $this->course = $generator->create_course(['fullname' => 'Help and FAQ']);
        set_config('knowledgecourses', $this->course->id, 'local_ai_helpdesk');
        $this->student = $generator->create_and_enrol($this->course, 'student');

        $generator->create_module('page', [
            'course' => $this->course->id,
            'name' => 'Login problems',
            'content' => '<p>If you forgot your password, use the link <b>Forgotten password</b> on the login page.</p>',
        ]);
        $book = $generator->create_module('book', ['course' => $this->course->id, 'name' => 'Manual']);
        $generator->get_plugin_generator('mod_book')->create_chapter([
            'bookid' => $book->id,
            'title' => 'Uploading assignments',
            'content' => 'Drag the file into the submission area and save.',
        ]);
        $glossary = $generator->create_module('glossary', ['course' => $this->course->id]);
        $generator->get_plugin_generator('mod_glossary')->create_content($glossary, [
            'concept' => 'Enrolment key',
            'definition' => 'A password the teacher gives you to enrol yourself in a course.',
        ]);
        $generator->create_module('forum', ['course' => $this->course->id, 'name' => 'Questions about grades']);
    }

    /**
     * Without knowledge base courses the source is not available.
     *
     * @return void
     */
    public function test_not_available_without_courses(): void {
        $this->assertTrue((new course_source())->is_available());
        set_config('knowledgecourses', '', 'local_ai_helpdesk');
        $this->assertFalse((new course_source())->is_available());
    }

    /**
     * Pages, book chapters, glossary entries and activity names are found, best match first.
     *
     * @return void
     */
    public function test_finds_content(): void {
        $this->setUser($this->student);
        $source = new course_source();

        $results = $source->search(new query('forgot password'), 5);
        $this->assertSame('Login problems', $results[0]->title);
        $this->assertStringContainsString('/mod/page/view.php', $results[0]->url);
        $this->assertStringContainsString('Forgotten password', $results[0]->snippet);
        $this->assertSame('Help and FAQ', $results[0]->source);

        $results = $source->search(new query('uploading an assignment'), 5);
        $this->assertSame('Uploading assignments', $results[0]->title);
        $this->assertStringContainsString('chapterid=', $results[0]->url);

        $results = $source->search(new query('enrolment key'), 5);
        $this->assertSame('Enrolment key', $results[0]->title);
        $this->assertStringContainsString('/mod/glossary/showentry.php', $results[0]->url);

        $results = $source->search(new query('my grades are wrong'), 5);
        $this->assertSame('Questions about grades', $results[0]->title);
        $this->assertStringContainsString('/mod/forum/view.php', $results[0]->url);

        // A word in the text is enough: the page and the glossary entry both mention passwords.
        $titles = array_map(fn(result $r): string => $r->title, $source->search(new query('password'), 5));
        $this->assertContains('Login problems', $titles);
        $this->assertContains('Enrolment key', $titles);

        $this->assertSame([], $source->search(new query('nothing matches this'), 5));
        $this->assertCount(1, $source->search(new query('password'), 1));
    }

    /**
     * Hidden activities and chapters and courses the person cannot enter are left out.
     *
     * @return void
     */
    public function test_respects_visibility(): void {
        $generator = $this->getDataGenerator();
        $generator->create_module('page', [
            'course' => $this->course->id,
            'name' => 'Hidden secrets',
            'content' => 'Secret answer',
            'visible' => 0,
        ]);
        $book = $generator->create_module('book', ['course' => $this->course->id]);
        $generator->get_plugin_generator('mod_book')->create_chapter([
            'bookid' => $book->id,
            'title' => 'Hidden chapter secrets',
            'content' => 'Secret',
            'hidden' => 1,
        ]);
        $other = $generator->create_course();
        $generator->create_module('page', ['course' => $other->id, 'name' => 'Secrets elsewhere', 'content' => 'Secret']);
        set_config('knowledgecourses', $this->course->id . ',' . $other->id, 'local_ai_helpdesk');

        $this->setUser($this->student);
        $this->assertSame([], (new course_source())->search(new query('secrets'), 5));

        // A person who is not enrolled finds nothing at all.
        $this->setUser($generator->create_user());
        $this->assertSame([], (new course_source())->search(new query('password'), 5));

        // The admin sees hidden activities, but only in the knowledge base courses. Hidden chapters are drafts
        // and are left out for everybody.
        $this->setAdminUser();
        $titles = array_map(fn(result $r): string => $r->title, (new course_source())->search(new query('secrets'), 5));
        sort($titles);
        $this->assertSame(['Hidden secrets', 'Secrets elsewhere'], $titles);
        set_config('knowledgecourses', $this->course->id, 'local_ai_helpdesk');
        $titles = array_map(fn(result $r): string => $r->title, (new course_source())->search(new query('secrets'), 5));
        $this->assertNotContains('Secrets elsewhere', $titles);
    }

    /**
     * The text is filtered before it is searched, so the language a person reads is the one searched.
     *
     * @return void
     */
    public function test_multilang(): void {
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);
        $this->getDataGenerator()->create_module('page', [
            'course' => $this->course->id,
            'name' => '<span lang="en" class="multilang">Calendar</span><span lang="de" class="multilang">Kalender</span>',
            'content' => '<span lang="en" class="multilang">Export dates</span><span lang="de" class="multilang">Termine</span>',
        ]);
        $this->setUser($this->student);
        $results = (new course_source())->search(new query('calendar export'), 5);
        $this->assertSame('Calendar', $results[0]->title);
        $this->assertSame([], (new course_source())->search(new query('termine kalender'), 5));
    }

    /**
     * With global search on, the search engine of the site is asked, restricted to the knowledge base courses.
     *
     * @return void
     */
    public function test_global_search(): void {
        global $CFG;
        $CFG->enableglobalsearch = true;
        $CFG->searchengine = 'simpledb';
        $other = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_module('page', [
            'course' => $other->id,
            'name' => 'Password policy elsewhere',
            'content' => 'Not in the knowledge base.',
        ]);
        \core_search\manager::instance(false, true)->index(true);

        $this->setAdminUser();
        $method = new \ReflectionMethod(course_source::class, 'can_use_global_search');
        $this->assertTrue($method->invoke(null));
        $results = (new course_source())->search(new query('password'), 5);
        $titles = array_map(fn(result $r): string => $r->title, $results);
        $this->assertContains('Login problems', $titles);
        $this->assertNotContains('Password policy elsewhere', $titles);
        $this->assertSame('Help and FAQ', $results[0]->source);
    }
}
