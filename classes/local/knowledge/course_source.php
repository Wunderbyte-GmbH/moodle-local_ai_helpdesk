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
 * Searches the courses chosen as knowledge base.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\knowledge;

use context_course;
use context_system;
use core_component;
use moodle_url;

/**
 * Searches the courses chosen as knowledge base (setting knowledgecourses).
 *
 * With global search on and the permission to use it, the search engine of the site is asked. Otherwise the
 * names of the activities, the pages, the chapters of books and the entries of glossaries are searched directly.
 * Either way only what the current user may see is returned.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_source implements source {
    /** @var float share of the words searched for that a result has to contain at least. */
    const MIN_RATIO = 0.5;

    /** @var int the most records read per table and course before they are ranked. */
    const CANDIDATES = 100;

    /** @var float weight of a match in the title, compared to one in the text. */
    const TITLE_WEIGHT = 2.0;

    /**
     * The ids of the courses chosen as knowledge base.
     *
     * @return int[]
     */
    public static function get_courseids(): array {
        $ids = array_filter(array_map('intval', explode(',', (string) get_config('local_ai_helpdesk', 'knowledgecourses'))));
        return array_values(array_unique($ids));
    }

    /**
     * Whether the source is switched on and can search at all.
     *
     * @return bool
     */
    public function is_available(): bool {
        return !empty(self::get_courseids());
    }

    /**
     * Search the knowledge courses the current user can access.
     *
     * @param query $query what is searched for.
     * @param int $limit the most results to return.
     * @return result[] best first.
     */
    public function search(query $query, int $limit): array {
        global $DB;
        if ($query->is_empty() || $limit < 1) {
            return [];
        }

        $courses = [];
        foreach (self::get_courseids() as $courseid) {
            $course = $DB->get_record('course', ['id' => $courseid]);
            if ($course && $course->id != SITEID && can_access_course($course, null, '', true)) {
                $courses[$course->id] = $course;
            }
        }
        if (!$courses) {
            return [];
        }

        if (self::can_use_global_search()) {
            return $this->search_with_global_search($query, $courses, $limit);
        }

        $results = [];
        foreach ($courses as $course) {
            array_push($results, ...$this->search_course($query, $course));
        }
        usort($results, fn(result $a, result $b): int => $b->score <=> $a->score);
        return array_slice($results, 0, $limit);
    }

    /**
     * Whether the search engine of the site can be asked for the current user.
     *
     * @return bool
     */
    protected static function can_use_global_search(): bool {
        if (!\core_search\manager::is_global_search_enabled()) {
            return false;
        }
        if (!has_capability('moodle/search:query', context_system::instance())) {
            return false;
        }
        try {
            return \core_search\manager::instance(true, true)->get_engine()->is_server_ready() === true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ask the search engine of the site.
     *
     * @param query $query what is searched for.
     * @param \stdClass[] $courses the courses to search, by id.
     * @param int $limit the most results to return.
     * @return result[]
     */
    protected function search_with_global_search(query $query, array $courses, int $limit): array {
        try {
            $documents = \core_search\manager::instance(true, true)->search(
                (object) ['q' => implode(' ', $query->words), 'courseids' => array_keys($courses)],
                $limit
            );
        } catch (\Throwable $e) {
            debugging('Searching the knowledge courses failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [];
        }

        $results = [];
        $rank = count($documents);
        foreach ($documents as $document) {
            $courseid = (int) $document->get('courseid');
            $course = $courses[$courseid] ?? null;
            $results[] = new result(
                format_string($document->get('title'), true, ['context' => $document->get('contextid')]),
                $document->get_doc_url()->out(false),
                $query->snippet(self::html_to_plain((string) $document->get('content'))),
                $course ? format_string($course->fullname, true, ['context' => context_course::instance($course->id)]) : '',
                (float) $rank--
            );
        }
        return $results;
    }

    /**
     * Search one course directly.
     *
     * @param query $query what is searched for.
     * @param \stdClass $course
     * @return result[]
     */
    protected function search_course(query $query, \stdClass $course): array {
        $modinfo = get_fast_modinfo($course);
        $coursename = format_string($course->fullname, true, ['context' => context_course::instance($course->id)]);
        $results = [];
        // The cms that already gave a result for their content, so that their name does not give a second one.
        $found = [];

        $add = function (string $title, string $text, moodle_url $url) use ($query, $coursename, &$results): bool {
            $titleratio = $query->match_ratio($title);
            $ratio = max($titleratio, $query->match_ratio($title . ' ' . $text));
            if ($ratio < self::MIN_RATIO) {
                return false;
            }
            $results[] = new result(
                $title,
                $url->out(false),
                $query->snippet($text),
                $coursename,
                $ratio + $titleratio * (self::TITLE_WEIGHT - 1)
            );
            return true;
        };

        foreach ($this->get_records($query, $course, 'page', ['name', 'content', 'intro']) as $page) {
            $cm = $this->get_visible_cm($modinfo, 'page', $page->id);
            if ($cm && $add($cm->get_formatted_name(), $this->plain($page->content . ' ' . $page->intro, $cm), $cm->url)) {
                $found[$cm->id] = true;
            }
        }

        foreach ($this->get_chapters($query, $course) as $chapter) {
            $cm = $this->get_visible_cm($modinfo, 'book', $chapter->bookid);
            if (!$cm) {
                continue;
            }
            $title = format_string($chapter->title, true, ['context' => $cm->context]);
            $url = new moodle_url('/mod/book/view.php', ['id' => $cm->id, 'chapterid' => $chapter->id]);
            if ($add($title, $this->plain($chapter->content, $cm), $url)) {
                $found[$cm->id] = true;
            }
        }

        foreach ($this->get_glossary_entries($query, $course) as $entry) {
            $cm = $this->get_visible_cm($modinfo, 'glossary', $entry->glossaryid);
            if (!$cm) {
                continue;
            }
            $title = format_string($entry->concept, true, ['context' => $cm->context]);
            $url = new moodle_url('/mod/glossary/showentry.php', ['eid' => $entry->id, 'displayformat' => 'dictionary']);
            if ($add($title, $this->plain($entry->definition, $cm), $url)) {
                $found[$cm->id] = true;
            }
        }

        // Any other activity counts by its name.
        foreach ($modinfo->get_cms() as $cm) {
            if (isset($found[$cm->id]) || !$cm->uservisible || !$cm->has_view() || !$cm->url) {
                continue;
            }
            $add($cm->get_formatted_name(), '', $cm->url);
        }
        return $results;
    }

    /**
     * Records of an activity table of a course that contain one of the words in one of the fields.
     *
     * @param query $query
     * @param \stdClass $course
     * @param string $modname the activity module, also its table.
     * @param string[] $fields the text fields to search.
     * @return \stdClass[]
     */
    protected function get_records(query $query, \stdClass $course, string $modname, array $fields): array {
        global $DB;
        if (!core_component::get_component_directory('mod_' . $modname)) {
            return [];
        }
        [$where, $params] = $this->get_word_condition($query, $fields);
        $params['course'] = $course->id;
        return $DB->get_records_select($modname, "course = :course AND ($where)", $params, 'id', '*', 0, self::CANDIDATES);
    }

    /**
     * Visible chapters of the books of a course that contain one of the words.
     *
     * @param query $query
     * @param \stdClass $course
     * @return \stdClass[]
     */
    protected function get_chapters(query $query, \stdClass $course): array {
        global $DB;
        if (!core_component::get_component_directory('mod_book')) {
            return [];
        }
        [$where, $params] = $this->get_word_condition($query, ['bc.title', 'bc.content']);
        $params['course'] = $course->id;
        $sql = "SELECT bc.id, bc.bookid, bc.title, bc.content
                  FROM {book_chapters} bc
                  JOIN {book} b ON b.id = bc.bookid
                 WHERE b.course = :course AND bc.hidden = 0 AND ($where)
              ORDER BY bc.id";
        return $DB->get_records_sql($sql, $params, 0, self::CANDIDATES);
    }

    /**
     * Approved entries of the glossaries of a course that contain one of the words.
     *
     * @param query $query
     * @param \stdClass $course
     * @return \stdClass[]
     */
    protected function get_glossary_entries(query $query, \stdClass $course): array {
        global $DB;
        if (!core_component::get_component_directory('mod_glossary')) {
            return [];
        }
        [$where, $params] = $this->get_word_condition($query, ['ge.concept', 'ge.definition']);
        $params['course'] = $course->id;
        $sql = "SELECT ge.id, ge.glossaryid, ge.concept, ge.definition
                  FROM {glossary_entries} ge
                  JOIN {glossary} g ON g.id = ge.glossaryid
                 WHERE g.course = :course AND ge.approved = 1 AND ($where)
              ORDER BY ge.id";
        return $DB->get_records_sql($sql, $params, 0, self::CANDIDATES);
    }

    /**
     * SQL that is true when one of the fields contains one of the words, case insensitive.
     *
     * @param query $query
     * @param string[] $fields
     * @return array the condition and its parameters.
     */
    protected function get_word_condition(query $query, array $fields): array {
        global $DB;
        $conditions = [];
        $params = [];
        foreach ($query->words as $i => $word) {
            foreach ($fields as $j => $field) {
                $name = 'w' . $i . 'f' . $j;
                $conditions[] = $DB->sql_like($field, ':' . $name, false, false);
                $params[$name] = '%' . $DB->sql_like_escape($word) . '%';
            }
        }
        return [implode(' OR ', $conditions), $params];
    }

    /**
     * The cm of an activity instance, if the current user can see it.
     *
     * @param \course_modinfo $modinfo
     * @param string $modname
     * @param int $instanceid
     * @return \cm_info|null
     */
    protected function get_visible_cm(\course_modinfo $modinfo, string $modname, int $instanceid): ?\cm_info {
        $cm = $modinfo->get_instances_of($modname)[$instanceid] ?? null;
        return $cm && $cm->uservisible ? $cm : null;
    }

    /**
     * Rich text of an activity as plain text.
     *
     * @param string $text
     * @param \cm_info $cm
     * @return string
     */
    protected function plain(string $text, \cm_info $cm): string {
        // Filters (multilang above all) decide which text the person reads, so they run before the match.
        return self::html_to_plain(format_text($text, FORMAT_HTML, ['context' => $cm->context, 'para' => false]));
    }

    /**
     * HTML as plain text, as it reads: tags become spaces, entities characters.
     *
     * html_to_text() is not used, as it writes bold text in capitals and adds the targets of links.
     *
     * @param string $html
     * @return string
     */
    public static function html_to_plain(string $html): string {
        $text = strip_tags(str_replace('<', ' <', $html));
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
