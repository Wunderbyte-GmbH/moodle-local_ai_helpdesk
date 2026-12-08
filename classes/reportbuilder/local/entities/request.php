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
 * Report builder entity for support requests.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\boolean_select;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\duration;
use core_reportbuilder\local\filters\number;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;
use local_ai_helpdesk\local\ai\agent_user;
use local_ai_helpdesk\local\issue\status;
use stdClass;

/**
 * Report builder entity for support requests.
 *
 * A request is a discussion in a support forum (table local_ai_helpdesk_requests), with the issue it became
 * when it was forwarded to the platform team. The datasource provides the request and its discussion:
 * the tables local_ai_helpdesk_requests and forum_discussions, under the aliases of this entity.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request extends base {
    /**
     * Database tables that this entity uses.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [
            'local_ai_helpdesk_requests',
            'forum_discussions',
            'local_ai_helpdesk_issues',
            'forum',
            'forum_posts',
            'local_ai_helpdesk',
            'course_categories',
        ];
    }

    /**
     * The default title for this entity.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('report:request', 'local_ai_helpdesk');
    }

    /**
     * Initialise the entity.
     *
     * @return base
     */
    public function initialise(): base {
        foreach ($this->get_all_columns() as $column) {
            $this->add_column($column);
        }
        // Every filter is a condition, too.
        foreach ($this->get_all_filters() as $filter) {
            $this->add_filter($filter)->add_condition($filter);
        }
        return $this;
    }

    /**
     * The join of the issue, for requests that went to the platform team.
     *
     * @return string
     */
    public function get_issue_join(): string {
        $requests = $this->get_table_alias('local_ai_helpdesk_requests');
        $issues = $this->get_table_alias('local_ai_helpdesk_issues');
        return "LEFT JOIN {local_ai_helpdesk_issues} {$issues} ON {$issues}.discussionid = {$requests}.discussionid";
    }

    /**
     * The join of the post that answered the request first.
     *
     * @return string
     */
    public function get_firstreply_join(): string {
        $requests = $this->get_table_alias('local_ai_helpdesk_requests');
        $posts = $this->get_table_alias('forum_posts');
        return "LEFT JOIN {forum_posts} {$posts} ON {$posts}.id = {$requests}.firstreplyid";
    }

    /**
     * The labels of the levels.
     *
     * @return string[] level => label
     */
    public static function get_level_options(): array {
        return [
            1 => get_string('level:first', 'local_ai_helpdesk'),
            2 => get_string('level:second', 'local_ai_helpdesk'),
        ];
    }

    /**
     * The labels of the states of an issue.
     *
     * @return string[] status => label
     */
    public static function get_status_options(): array {
        $options = [];
        foreach (
            [status::NOT_STARTED, status::ONGOING, status::AWAITING_SUPPORT_ACTION,
                status::AWAITING_USER_REPLY, status::CLOSED] as $value
        ) {
            $options[$value] = status::to_template($value)['status'];
        }
        return $options;
    }

    /**
     * The labels of the priorities of an issue.
     *
     * @return string[] priority => label
     */
    public static function get_priority_options(): array {
        return [
            1 => get_string('prioritylvl:low', 'local_ai_helpdesk'),
            2 => get_string('prioritylvl:mid', 'local_ai_helpdesk'),
            3 => get_string('prioritylvl:high', 'local_ai_helpdesk'),
        ];
    }

    /**
     * SQL of a time that is 0 while it did not happen, as null then.
     *
     * @param string $field
     * @return string
     */
    protected static function time_sql(string $field): string {
        return "CASE WHEN {$field} > 0 THEN {$field} ELSE NULL END";
    }

    /**
     * SQL of the seconds from filing the request to a time, null while that did not happen.
     *
     * @param string $field
     * @return string
     */
    protected function duration_sql(string $field): string {
        $requests = $this->get_table_alias('local_ai_helpdesk_requests');
        return "CASE WHEN {$field} > 0 THEN {$field} - {$requests}.timecreated ELSE NULL END";
    }

    /**
     * SQL of whether the AI assistant answered first, with its parameters.
     *
     * @return array [sql, params]
     */
    protected function firstreplybyai_sql(): array {
        $posts = $this->get_table_alias('forum_posts');
        $param = database::generate_param_name();
        $agent = agent_user::find();
        return ["CASE WHEN {$posts}.userid = :{$param} THEN 1 ELSE 0 END", [$param => $agent ? (int) $agent->id : 0]];
    }

    /**
     * The subject of the discussion, as text.
     *
     * @param string|null $value
     * @param stdClass $row with the field course.
     * @return string
     */
    public static function format_subject(?string $value, stdClass $row): string {
        if ($value === null) {
            return '';
        }
        $context = \context_course::instance((int) $row->course, IGNORE_MISSING) ?: \context_system::instance();
        return format_string($value, true, ['context' => $context]);
    }

    /**
     * All available columns.
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $requests = $this->get_table_alias('local_ai_helpdesk_requests');
        $discussions = $this->get_table_alias('forum_discussions');
        $issues = $this->get_table_alias('local_ai_helpdesk_issues');
        $forums = $this->get_table_alias('forum');
        $posts = $this->get_table_alias('forum_posts');
        $name = $this->get_entity_name();
        $columns = [];

        $columns[] = (new column('requestid', new lang_string('report:requestid', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$discussions}.id")
            ->set_is_sortable(true)
            ->set_disabled_aggregation_all();

        $columns[] = (new column('subject', new lang_string('subject', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$discussions}.name")
            ->add_field("{$discussions}.course")
            ->set_is_sortable(true)
            ->add_callback([self::class, 'format_subject']);

        // Requests that went to the platform team link to their issue, the others to the forum.
        $columns[] = (new column('subjectwithlink', new lang_string('report:subjectwithlink', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join($this->get_issue_join())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$discussions}.name")
            ->add_fields("{$discussions}.course, {$discussions}.id AS discussionid, {$issues}.id AS issueid")
            ->set_is_sortable(true, ["{$discussions}.name"])
            ->add_callback(static function (?string $value, stdClass $row): string {
                if ($value === null) {
                    return '';
                }
                $url = $row->issueid
                    ? new \moodle_url('/local/ai_helpdesk/issue.php', ['d' => $row->discussionid])
                    : new \moodle_url('/mod/forum/discuss.php', ['d' => $row->discussionid]);
                return \html_writer::link($url, self::format_subject($value, $row));
            });

        $columns[] = (new column('forum', new lang_string('report:forum', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join("JOIN {forum} {$forums} ON {$forums}.id = {$discussions}.forum")
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$forums}.name")
            ->add_field("{$forums}.course")
            ->set_is_sortable(true)
            ->add_callback([self::class, 'format_subject']);

        // The category whose courses file their requests in the forum, if it serves one.
        $supportforums = $this->get_table_alias('local_ai_helpdesk');
        $categories = $this->get_table_alias('course_categories');
        $columns[] = (new column('servedcategory', new lang_string('report:servedcategory', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join("LEFT JOIN {local_ai_helpdesk} {$supportforums} ON {$supportforums}.forumid = {$discussions}.forum")
            ->add_join("LEFT JOIN {course_categories} {$categories} ON {$categories}.id = {$supportforums}.servedcategory")
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$categories}.name")
            ->add_field("{$categories}.id", 'servedcategoryid')
            ->set_is_sortable(true)
            ->add_callback(static function (?string $value, stdClass $row): string {
                if ($value === null) {
                    return '';
                }
                $context = \context_coursecat::instance((int) $row->servedcategoryid, IGNORE_MISSING);
                return format_string($value, true, ['context' => $context ?: \context_system::instance()]);
            });

        $columns[] = (new column('level', new lang_string('level', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join($this->get_issue_join())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("CASE WHEN {$issues}.id IS NULL THEN 1 ELSE 2 END", 'level')
            ->set_is_sortable(true)
            ->set_disabled_aggregation_all()
            ->add_callback(static function (?int $value): string {
                return self::get_level_options()[$value] ?? '';
            });

        $columns[] = (new column('status', new lang_string('status', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join($this->get_issue_join())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$issues}.status")
            ->set_is_sortable(true)
            ->set_disabled_aggregation_all()
            ->add_callback(static function (?int $value): string {
                return self::get_status_options()[$value] ?? '';
            });

        $columns[] = (new column('priority', new lang_string('report:priority', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join($this->get_issue_join())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$issues}.priority")
            ->set_is_sortable(true)
            ->set_disabled_aggregation_all()
            ->add_callback(static function (?int $value): string {
                return self::get_priority_options()[$value] ?? '';
            });

        foreach (['timecreated', 'timefirstreply', 'timeforwarded', 'timeclosed'] as $field) {
            $columns[] = (new column($field, new lang_string('report:' . $field, 'local_ai_helpdesk'), $name))
                ->add_joins($this->get_joins())
                ->set_type(column::TYPE_TIMESTAMP)
                ->add_field(self::time_sql("{$requests}.{$field}"), $field)
                ->set_is_sortable(true)
                ->add_callback([format::class, 'userdate']);
        }

        foreach (['responsetime' => 'timefirstreply', 'resolutiontime' => 'timeclosed'] as $column => $field) {
            $columns[] = (new column($column, new lang_string('report:' . $column, 'local_ai_helpdesk'), $name))
                ->add_joins($this->get_joins())
                ->set_type(column::TYPE_INTEGER)
                ->add_field($this->duration_sql("{$requests}.{$field}"), $column)
                ->set_is_sortable(true)
                ->add_callback([format::class, 'format_time']);
        }

        [$sql, $params] = $this->firstreplybyai_sql();
        $columns[] = (new column('firstreplybyai', new lang_string('report:firstreplybyai', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join($this->get_firstreply_join())
            ->set_type(column::TYPE_BOOLEAN)
            ->add_field($sql, 'firstreplybyai', $params)
            ->set_is_sortable(true)
            ->add_callback([format::class, 'boolean_as_text']);

        $columns[] = (new column('replies', new lang_string('report:replies', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field(
                "(SELECT COUNT(1) FROM {forum_posts} rp WHERE rp.discussion = {$discussions}.id AND rp.parent <> 0)",
                'replies'
            )
            ->set_is_sortable(true);

        return $columns;
    }

    /**
     * All available filters.
     *
     * @return filter[]
     */
    protected function get_all_filters(): array {
        $requests = $this->get_table_alias('local_ai_helpdesk_requests');
        $discussions = $this->get_table_alias('forum_discussions');
        $issues = $this->get_table_alias('local_ai_helpdesk_issues');
        $name = $this->get_entity_name();
        $filters = [];

        $filters[] = (new filter(
            text::class,
            'subject',
            new lang_string('subject', 'local_ai_helpdesk'),
            $name,
            "{$discussions}.name"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            select::class,
            'level',
            new lang_string('level', 'local_ai_helpdesk'),
            $name,
            "CASE WHEN {$issues}.id IS NULL THEN 1 ELSE 2 END"
        ))
            ->add_joins($this->get_joins())
            ->add_join($this->get_issue_join())
            ->set_options_callback([self::class, 'get_level_options']);

        $filters[] = (new filter(
            select::class,
            'status',
            new lang_string('status', 'local_ai_helpdesk'),
            $name,
            "{$issues}.status"
        ))
            ->add_joins($this->get_joins())
            ->add_join($this->get_issue_join())
            ->set_options_callback([self::class, 'get_status_options']);

        $filters[] = (new filter(
            select::class,
            'priority',
            new lang_string('report:priority', 'local_ai_helpdesk'),
            $name,
            "{$issues}.priority"
        ))
            ->add_joins($this->get_joins())
            ->add_join($this->get_issue_join())
            ->set_options_callback([self::class, 'get_priority_options']);

        foreach (['timecreated', 'timefirstreply', 'timeforwarded', 'timeclosed'] as $field) {
            $filters[] = (new filter(
                date::class,
                $field,
                new lang_string('report:' . $field, 'local_ai_helpdesk'),
                $name,
                self::time_sql("{$requests}.{$field}")
            ))
                ->add_joins($this->get_joins());
        }

        foreach (['responsetime' => 'timefirstreply', 'resolutiontime' => 'timeclosed'] as $filter => $field) {
            $filters[] = (new filter(
                duration::class,
                $filter,
                new lang_string('report:' . $filter, 'local_ai_helpdesk'),
                $name,
                $this->duration_sql("{$requests}.{$field}")
            ))
                ->add_joins($this->get_joins());
        }

        [$sql, $params] = $this->firstreplybyai_sql();
        $filters[] = (new filter(
            boolean_select::class,
            'firstreplybyai',
            new lang_string('report:firstreplybyai', 'local_ai_helpdesk'),
            $name,
            $sql,
            $params
        ))
            ->add_joins($this->get_joins())
            ->add_join($this->get_firstreply_join());

        $filters[] = (new filter(
            number::class,
            'replies',
            new lang_string('report:replies', 'local_ai_helpdesk'),
            $name,
            "(SELECT COUNT(1) FROM {forum_posts} rp WHERE rp.discussion = {$discussions}.id AND rp.parent <> 0)"
        ))
            ->add_joins($this->get_joins());

        return $filters;
    }
}
