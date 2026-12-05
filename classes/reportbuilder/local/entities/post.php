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
 * Report builder entity for the posts of support requests.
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
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;
use local_ai_helpdesk\local\ai\agent_user;
use stdClass;

/**
 * Report builder entity for the posts of support requests: the request itself and every reply.
 *
 * The datasource provides the post and its discussion: the tables forum_posts and forum_discussions,
 * under the aliases of this entity.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class post extends base {
    /** @var string a post of the person who asked. */
    const AUTHOR_PERSON = 'person';

    /** @var string a post of the support team. */
    const AUTHOR_SUPPORT = 'support';

    /** @var string a post of the AI assistant. */
    const AUTHOR_ASSISTANT = 'assistant';

    /**
     * Database tables that this entity uses.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [
            'forum_posts',
            'forum_discussions',
            'course_modules',
            'modules',
        ];
    }

    /**
     * The default title for this entity.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('report:post', 'local_ai_helpdesk');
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
     * The labels of who wrote a post.
     *
     * @return string[] kind => label
     */
    public static function get_author_options(): array {
        return [
            self::AUTHOR_PERSON => get_string('aireply:role:person', 'local_ai_helpdesk'),
            self::AUTHOR_SUPPORT => get_string('aireply:role:support', 'local_ai_helpdesk'),
            self::AUTHOR_ASSISTANT => get_string('aireply:role:assistant', 'local_ai_helpdesk'),
        ];
    }

    /**
     * SQL of who wrote the post, with its parameters.
     *
     * @return array [sql, params]
     */
    protected function author_sql(): array {
        $posts = $this->get_table_alias('forum_posts');
        $discussions = $this->get_table_alias('forum_discussions');
        [$agent, $person, $assistant, $support] = database::generate_param_names(4);
        $agentuser = agent_user::find();
        return [
            "CASE WHEN {$posts}.userid = {$discussions}.userid THEN :{$person}
                  WHEN {$posts}.userid = :{$agent} THEN :{$assistant}
                  ELSE :{$support} END",
            [
                $agent => $agentuser ? (int) $agentuser->id : 0,
                $person => self::AUTHOR_PERSON,
                $assistant => self::AUTHOR_ASSISTANT,
                $support => self::AUTHOR_SUPPORT,
            ],
        ];
    }

    /**
     * All available columns.
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $posts = $this->get_table_alias('forum_posts');
        $discussions = $this->get_table_alias('forum_discussions');
        $cms = $this->get_table_alias('course_modules');
        $modules = $this->get_table_alias('modules');
        $name = $this->get_entity_name();
        $columns = [];

        $columns[] = (new column('subject', new lang_string('subject', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$posts}.subject")
            ->add_field("{$discussions}.course")
            ->set_is_sortable(true)
            ->add_callback([request::class, 'format_subject']);

        // The images and files in the message are served from the forum.
        $columns[] = (new column('message', new lang_string('report:message', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->add_join("LEFT JOIN {modules} {$modules} ON {$modules}.name = 'forum'")
            ->add_join("LEFT JOIN {course_modules} {$cms}
                        ON {$cms}.instance = {$discussions}.forum AND {$cms}.module = {$modules}.id")
            ->set_type(column::TYPE_LONGTEXT)
            ->add_field("{$posts}.message")
            ->add_fields("{$posts}.messageformat, {$posts}.id AS postid, {$cms}.id AS cmid")
            ->add_callback(static function (?string $value, stdClass $row): string {
                if ($value === null) {
                    return '';
                }
                $context = $row->cmid ? \context_module::instance((int) $row->cmid, IGNORE_MISSING) : false;
                if (!$context) {
                    return format_text($value, (int) $row->messageformat, ['context' => \context_system::instance()]);
                }
                $value = file_rewrite_pluginfile_urls(
                    $value,
                    'pluginfile.php',
                    $context->id,
                    'mod_forum',
                    'post',
                    (int) $row->postid
                );
                return format_text($value, (int) $row->messageformat, ['context' => $context]);
            });

        $columns[] = (new column('created', new lang_string('report:created', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("{$posts}.created")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate']);

        [$sql, $params] = $this->author_sql();
        $columns[] = (new column('author', new lang_string('report:writtenby', 'local_ai_helpdesk'), $name))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field($sql, 'author', $params)
            ->set_is_sortable(true)
            ->add_callback(static function (?string $value): string {
                return self::get_author_options()[$value] ?? '';
            });

        return $columns;
    }

    /**
     * All available filters.
     *
     * @return filter[]
     */
    protected function get_all_filters(): array {
        $posts = $this->get_table_alias('forum_posts');
        $name = $this->get_entity_name();
        $filters = [];

        $filters[] = (new filter(
            text::class,
            'subject',
            new lang_string('subject', 'local_ai_helpdesk'),
            $name,
            "{$posts}.subject"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            text::class,
            'message',
            new lang_string('report:message', 'local_ai_helpdesk'),
            $name,
            "{$posts}.message"
        ))
            ->add_joins($this->get_joins());

        $filters[] = (new filter(
            date::class,
            'created',
            new lang_string('report:created', 'local_ai_helpdesk'),
            $name,
            "{$posts}.created"
        ))
            ->add_joins($this->get_joins());

        [$sql, $params] = $this->author_sql();
        $filters[] = (new filter(
            select::class,
            'author',
            new lang_string('report:writtenby', 'local_ai_helpdesk'),
            $name,
            $sql,
            $params
        ))
            ->add_joins($this->get_joins())
            ->set_options_callback([self::class, 'get_author_options']);

        return $filters;
    }
}
