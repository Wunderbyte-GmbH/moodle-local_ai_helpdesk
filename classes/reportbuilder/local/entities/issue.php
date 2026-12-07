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
 * Report builder entity for the issues of the platform team.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use html_writer;
use lang_string;
use local_ai_helpdesk\local\issue\status;
use moodle_url;
use stdClass;

/**
 * Report builder entity for the issues of the platform team.
 *
 * An issue is a request forwarded to the platform team (table local_ai_helpdesk_issues), with its discussion.
 * The report provides the issue and its discussion: the tables local_ai_helpdesk_issues and forum_discussions,
 * under the aliases of this entity.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue extends base {
    /**
     * Database tables that this entity uses.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [
            'local_ai_helpdesk_issues',
            'forum_discussions',
            'forum',
        ];
    }

    /**
     * The default title for this entity.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('issue', 'local_ai_helpdesk');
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
        foreach ($this->get_all_filters() as $filter) {
            $this->add_filter($filter)->add_condition($filter);
        }
        return $this;
    }

    /**
     * The status of an issue as a badge.
     *
     * @param int|null $value
     * @return string HTML
     */
    public static function format_status(?int $value): string {
        if ($value === null) {
            return '';
        }
        $status = status::to_template($value);
        return html_writer::span($status['status'], $status['class']);
    }

    /**
     * The priority of an issue as a badge, the higher the louder.
     *
     * @param int|null $value
     * @return string HTML
     */
    public static function format_priority(?int $value): string {
        $options = request::get_priority_options();
        if ($value === null || !isset($options[$value])) {
            return '';
        }
        $classes = [
            1 => 'bg-light text-dark badge-light border',
            2 => 'bg-warning text-dark badge-warning',
            3 => 'bg-danger badge-danger',
        ];
        return html_writer::span($options[$value], 'badge ' . $classes[$value]);
    }

    /**
     * All available columns.
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $issues = $this->get_table_alias('local_ai_helpdesk_issues');
        $discussions = $this->get_table_alias('forum_discussions');
        $forums = $this->get_table_alias('forum');
        $name = $this->get_entity_name();
        $columns = [];

        $columns[] = (new column('subject', new lang_string('subject', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$discussions}.name")
            ->add_fields("{$discussions}.course, {$discussions}.id AS discussionid")
            ->set_is_sortable(true, ["{$discussions}.name"])
            ->add_callback(static function (?string $value, stdClass $row): string {
                if ($value === null) {
                    return '';
                }
                $url = new moodle_url('/local/ai_helpdesk/issue.php', ['d' => $row->discussionid]);
                return html_writer::link($url, request::format_subject($value, $row), ['class' => 'fw-bold font-weight-bold']);
            });

        $columns[] = (new column('forum', new lang_string('report:forum', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join("JOIN {forum} {$forums} ON {$forums}.id = {$discussions}.forum")
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$forums}.name")
            ->add_field("{$forums}.course")
            ->set_is_sortable(true)
            ->add_callback([request::class, 'format_subject']);

        $columns[] = (new column('status', new lang_string('status', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$issues}.status")
            ->set_is_sortable(true)
            ->set_disabled_aggregation_all()
            ->add_callback([self::class, 'format_status']);

        $columns[] = (new column('priority', new lang_string('report:priority', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$issues}.priority")
            ->set_is_sortable(true)
            ->set_disabled_aggregation_all()
            ->add_callback([self::class, 'format_priority']);

        // Issues of earlier versions were stored without the time they were forwarded.
        $columns[] = (new column('timecreated', new lang_string('issues:forwarded', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("CASE WHEN {$issues}.timecreated > 0 THEN {$issues}.timecreated ELSE NULL END", 'timecreated')
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate'], get_string('strftimedatetimeshort', 'core_langconfig'));

        $columns[] = (new column('lastactivity', new lang_string('issues:lastactivity', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("{$discussions}.timemodified", 'lastactivity')
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate'], get_string('strftimedatetimeshort', 'core_langconfig'));

        return $columns;
    }

    /**
     * All available filters.
     *
     * @return filter[]
     */
    protected function get_all_filters(): array {
        $issues = $this->get_table_alias('local_ai_helpdesk_issues');
        $discussions = $this->get_table_alias('forum_discussions');
        $name = $this->get_entity_name();
        $filters = [];

        $filters[] = (new filter(
            text::class,
            'subject',
            new lang_string('subject', 'local_ai_helpdesk'),
            $name,
            "{$discussions}.name"
        ))->add_joins($this->get_joins());

        $filters[] = (new filter(
            select::class,
            'status',
            new lang_string('status', 'local_ai_helpdesk'),
            $name,
            "{$issues}.status"
        ))->add_joins($this->get_joins())
            ->set_options_callback([request::class, 'get_status_options']);

        $filters[] = (new filter(
            select::class,
            'priority',
            new lang_string('report:priority', 'local_ai_helpdesk'),
            $name,
            "{$issues}.priority"
        ))->add_joins($this->get_joins())
            ->set_options_callback([request::class, 'get_priority_options']);

        $filters[] = (new filter(
            date::class,
            'lastactivity',
            new lang_string('issues:lastactivity', 'local_ai_helpdesk'),
            $name,
            "{$discussions}.timemodified"
        ))->add_joins($this->get_joins());

        return $filters;
    }
}
