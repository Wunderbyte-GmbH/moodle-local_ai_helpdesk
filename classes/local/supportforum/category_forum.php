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
 * The support forums of course categories.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\supportforum;

use local_ai_helpdesk\local\setup\support_course;
use stdClass;

/**
 * The support forums of course categories.
 *
 * A support forum can serve a course category: whoever is enrolled in a course of the category, or of one of
 * its subcategories, files their requests there. A subcategory with a forum of its own uses that one instead,
 * the nearest category wins. The forum is in a course inside the category, and the first level support of that
 * course answers. People who file a request are enrolled in that course and get a group of their own, like in
 * the central support forum.
 *
 * Which forum serves a category is kept in the field servedcategory of the support forum.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class category_forum {
    /**
     * The support forum that serves exactly this category.
     *
     * @param int $categoryid
     * @return stdClass|null the row of local_ai_helpdesk with the forum's name, null if there is none.
     */
    public static function get_for_category(int $categoryid): ?stdClass {
        if ($categoryid <= 0) {
            return null;
        }
        return self::get_served([$categoryid])[$categoryid] ?? null;
    }

    /**
     * The support forum the courses of a category file their requests in: its own or that of the nearest parent.
     *
     * @param int $categoryid
     * @return stdClass|null the row of local_ai_helpdesk with the forum's name, null if no category up the tree has one.
     */
    public static function find_for_category(int $categoryid): ?stdClass {
        global $DB;
        $path = $DB->get_field('course_categories', 'path', ['id' => $categoryid]);
        if (!$path) {
            return null;
        }
        $ids = self::path_to_ids($path);
        $served = self::get_served($ids);
        foreach ($ids as $id) {
            if (isset($served[$id])) {
                return $served[$id];
            }
        }
        return null;
    }

    /**
     * The support forums the courses file their requests in, as far as their categories have one.
     *
     * @param int[] $courseids
     * @return stdClass[] rows of local_ai_helpdesk with the forum's name, keyed by course id.
     */
    public static function find_for_courses(array $courseids): array {
        global $DB;
        if (!$courseids) {
            return [];
        }
        $served = self::get_served();
        if (!$served) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $paths = $DB->get_records_sql_menu(
            "SELECT c.id, cc.path
               FROM {course} c
               JOIN {course_categories} cc ON cc.id = c.category
              WHERE c.id $insql",
            $params
        );
        $result = [];
        foreach ($paths as $courseid => $path) {
            foreach (self::path_to_ids($path) as $id) {
                if (isset($served[$id])) {
                    $result[$courseid] = $served[$id];
                    break;
                }
            }
        }
        return $result;
    }

    /**
     * The category a support forum serves.
     *
     * @param int $forumid
     * @return int the category, 0 if the forum serves none.
     */
    public static function get_served_category(int $forumid): int {
        global $DB;
        return (int) $DB->get_field('local_ai_helpdesk', 'servedcategory', ['forumid' => $forumid]);
    }

    /**
     * The forums that can serve a category: the forums for general use in the courses of the category and its
     * subcategories, but not the central support forum or a forum that serves another category.
     *
     * @param int $categoryid
     * @return stdClass[] forumid, name, courseid, coursename, cmid and whether it is a support forum, keyed by forum id.
     */
    public static function get_choices(int $categoryid): array {
        global $DB;
        $path = $DB->get_field('course_categories', 'path', ['id' => $categoryid]);
        if (!$path) {
            return [];
        }
        $sql = "SELECT f.id AS forumid, f.name, c.id AS courseid, c.fullname AS coursename, cm.id AS cmid,
                       s.id AS supportforumid, COALESCE(s.servedcategory, 0) AS servedcategory
                  FROM {forum} f
                  JOIN {course} c ON c.id = f.course
                  JOIN {course_categories} cc ON cc.id = c.category
                  JOIN {modules} m ON m.name = 'forum'
                  JOIN {course_modules} cm ON cm.instance = f.id AND cm.module = m.id AND cm.course = c.id
             LEFT JOIN {local_ai_helpdesk} s ON s.forumid = f.id
                 WHERE f.type = 'general'
                   AND cm.deletioninprogress = 0
                   AND (cc.id = :categoryid OR " . $DB->sql_like('cc.path', ':path') . ")
              ORDER BY c.fullname ASC, f.name ASC, f.id ASC";
        $forums = $DB->get_records_sql($sql, ['categoryid' => $categoryid, 'path' => $DB->sql_like_escape($path) . '/%']);

        $centralforumid = (int) get_config('local_ai_helpdesk', 'centralforum');
        $choices = [];
        foreach ($forums as $forum) {
            $served = (int) $forum->servedcategory;
            if ((int) $forum->forumid === $centralforumid || ($served && $served !== $categoryid)) {
                continue;
            }
            $choices[(int) $forum->forumid] = $forum;
        }
        return $choices;
    }

    /**
     * Make a forum the support forum of a category, in place of the one it had.
     *
     * The forum becomes a support forum if it is not one yet, and is put into separate groups.
     *
     * @param int $categoryid
     * @param int $forumid one of get_choices().
     * @return bool false if the forum cannot serve the category.
     */
    public static function set(int $categoryid, int $forumid): bool {
        global $DB;
        if (!isset(self::get_choices($categoryid)[$forumid])) {
            return false;
        }
        if (!registry::enable($forumid)) {
            return false;
        }
        $DB->set_field('local_ai_helpdesk', 'servedcategory', 0, ['servedcategory' => $categoryid]);
        $DB->set_field('local_ai_helpdesk', 'servedcategory', $categoryid, ['forumid' => $forumid]);
        // Requests of people from many courses come together there, and nobody should read those of others.
        support_course::separate_forum($forumid);
        return true;
    }

    /**
     * The category has no support forum of its own anymore. The forum stays a support forum of its course.
     *
     * @param int $categoryid
     * @return void
     */
    public static function clear(int $categoryid): void {
        global $DB;
        $DB->set_field('local_ai_helpdesk', 'servedcategory', 0, ['servedcategory' => $categoryid]);
    }

    /**
     * Whether a course lies in a category or one of its subcategories.
     *
     * @param int $courseid
     * @param int $categoryid
     * @return bool
     */
    public static function is_course_in(int $courseid, int $categoryid): bool {
        global $DB;
        $path = $DB->get_field_sql(
            "SELECT cc.path FROM {course} c JOIN {course_categories} cc ON cc.id = c.category WHERE c.id = ?",
            [$courseid]
        );
        return $path && in_array($categoryid, self::path_to_ids($path), true);
    }

    /**
     * The support forums that serve a category, whose forum still exists.
     *
     * @param int[]|null $categoryids only these categories, null for all.
     * @return stdClass[] rows of local_ai_helpdesk with the forum's name, keyed by the category they serve.
     */
    private static function get_served(?array $categoryids = null): array {
        global $DB;
        $where = 's.servedcategory > 0';
        $params = [];
        if ($categoryids !== null) {
            if (!$categoryids) {
                return [];
            }
            [$insql, $params] = $DB->get_in_or_equal($categoryids, SQL_PARAMS_NAMED);
            $where = "s.servedcategory $insql";
        }
        $rows = $DB->get_records_sql(
            "SELECT s.*, f.name, f.course
               FROM {local_ai_helpdesk} s
               JOIN {forum} f ON f.id = s.forumid
              WHERE $where",
            $params
        );
        $served = [];
        foreach ($rows as $row) {
            $served[(int) $row->servedcategory] = $row;
        }
        return $served;
    }

    /**
     * The categories of a category path, the category itself first and the top category last.
     *
     * @param string $path such as /1/5/9.
     * @return int[]
     */
    private static function path_to_ids(string $path): array {
        return array_reverse(array_map('intval', array_filter(explode('/', $path), 'strlen')));
    }
}
