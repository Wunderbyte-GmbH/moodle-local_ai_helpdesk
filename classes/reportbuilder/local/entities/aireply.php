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
 * Report builder entity for the replies of the AI assistant.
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
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;
use local_ai_helpdesk\local\ai\reply_status;

/**
 * Report builder entity for the replies of the AI assistant: written, posted, discarded or failed.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class aireply extends base {
    /**
     * Database tables that this entity uses.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [
            'local_ai_helpdesk_aireplies',
        ];
    }

    /**
     * The default title for this entity.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('report:aireply', 'local_ai_helpdesk');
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
     * The labels of the states of a reply.
     *
     * @return string[] status => label
     */
    public static function get_status_options(): array {
        $options = [];
        foreach (
            [reply_status::QUEUED => 'queued', reply_status::PENDING => 'pending', reply_status::POSTED => 'posted',
                reply_status::DISCARDED => 'discarded', reply_status::OUTDATED => 'outdated',
                reply_status::FAILED => 'failed'] as $value => $key
        ) {
            $options[$value] = get_string('report:aireplystatus:' . $key, 'local_ai_helpdesk');
        }
        return $options;
    }

    /**
     * The labels of the engines.
     *
     * @return string[] engine => label
     */
    public static function get_engine_options(): array {
        return [
            'coreai' => get_string('report:engine:coreai', 'local_ai_helpdesk'),
            'wizard' => get_string('report:engine:wizard', 'local_ai_helpdesk'),
        ];
    }

    /**
     * All available columns.
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $replies = $this->get_table_alias('local_ai_helpdesk_aireplies');
        $name = $this->get_entity_name();
        $columns = [];

        $columns[] = (new column('status', new lang_string('status', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$replies}.status")
            ->set_is_sortable(true)
            ->set_disabled_aggregation_all()
            ->add_callback(static function (?int $value): string {
                return self::get_status_options()[$value] ?? '';
            });

        $columns[] = (new column('engine', new lang_string('aiengine', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$replies}.engine")
            ->set_is_sortable(true)
            ->add_callback(static function (?string $value): string {
                return self::get_engine_options()[$value] ?? s((string) $value);
            });

        $columns[] = (new column('confident', new lang_string('report:confident', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_BOOLEAN)
            ->add_field("{$replies}.confident")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'boolean_as_text']);

        $columns[] = (new column('message', new lang_string('aireply:message', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_LONGTEXT)
            ->add_field("{$replies}.message")
            ->add_callback(static function (?string $value): string {
                return $value === null ? '' : format_text($value, FORMAT_MARKDOWN, ['context' => \context_system::instance()]);
            });

        $columns[] = (new column('error', new lang_string('report:error', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_LONGTEXT)
            ->add_field("{$replies}.error")
            ->add_callback(static function (?string $value): string {
                return s((string) $value);
            });

        $columns[] = (new column('timecreated', new lang_string('aireply:written', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("{$replies}.timecreated")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate']);

        $columns[] = (new column('timereviewed', new lang_string('report:timereviewed', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("CASE WHEN {$replies}.timereviewed > 0 THEN {$replies}.timereviewed ELSE NULL END", 'timereviewed')
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate']);

        $columns[] = (new column('reviewtime', new lang_string('report:reviewtime', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("CASE WHEN {$replies}.timereviewed > 0 THEN {$replies}.timereviewed - {$replies}.timecreated
                         ELSE NULL END", 'reviewtime')
            ->set_is_sortable(true)
            ->add_callback([format::class, 'format_time']);

        return $columns;
    }

    /**
     * All available filters.
     *
     * @return filter[]
     */
    protected function get_all_filters(): array {
        $replies = $this->get_table_alias('local_ai_helpdesk_aireplies');
        $name = $this->get_entity_name();
        $filters = [];

        $filters[] = (new filter(
            select::class,
            'status',
            new lang_string('status', 'local_ai_helpdesk'),
            $name,
            "{$replies}.status"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback([self::class, 'get_status_options']);

        $filters[] = (new filter(
            select::class,
            'engine',
            new lang_string('aiengine', 'local_ai_helpdesk'),
            $name,
            "{$replies}.engine"
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback([self::class, 'get_engine_options']);

        $filters[] = (new filter(
            boolean_select::class,
            'confident',
            new lang_string('report:confident', 'local_ai_helpdesk'),
            $name,
            "{$replies}.confident"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            date::class,
            'timecreated',
            new lang_string('aireply:written', 'local_ai_helpdesk'),
            $name,
            "{$replies}.timecreated"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            date::class,
            'timereviewed',
            new lang_string('report:timereviewed', 'local_ai_helpdesk'),
            $name,
            "CASE WHEN {$replies}.timereviewed > 0 THEN {$replies}.timereviewed ELSE NULL END"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            duration::class,
            'reviewtime',
            new lang_string('report:reviewtime', 'local_ai_helpdesk'),
            $name,
            "CASE WHEN {$replies}.timereviewed > 0 THEN {$replies}.timereviewed - {$replies}.timecreated
                    ELSE NULL END"
        ))
            ->add_joins($this->get_joins());

        return $filters;
    }
}
