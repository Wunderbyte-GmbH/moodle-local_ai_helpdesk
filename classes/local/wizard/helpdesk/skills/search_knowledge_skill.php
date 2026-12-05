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
 * The skill of the Wizard that searches the knowledge base courses of the helpdesk.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\wizard\helpdesk\skills;

use local_ai_helpdesk\local\knowledge\query;
use local_ai_helpdesk\local\knowledge\result;
use local_ai_helpdesk\local\knowledge\search_service;
use local_ai_helpdesk\local\wizard\engine\base_skill;
use local_ai_helpdesk\local\wizard\engine\skill_risk_class;

/**
 * The skill of the Wizard (local_wizard) that searches the knowledge base courses of the helpdesk.
 *
 * Found by the Wizard in classes/local/wizard; it only loads when the Wizard is installed, which defines
 * the engine classes below local_ai_helpdesk\local\wizard\engine. It searches with the permissions of the
 * user the Wizard runs for, like the suggestions in the support form.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class search_knowledge_skill extends base_skill {
    /** @var string the name of the skill. */
    const SKILL_NAME = 'local_ai_helpdesk.search_knowledge';

    /** @var int how many results the skill returns. */
    const LIMIT = 5;

    /**
     * Create the skill: it only reads.
     */
    public function __construct() {
        parent::__construct(true, skill_risk_class::R0);
    }

    /**
     * The name of the skill.
     *
     * @return string
     */
    public function get_name(): string {
        return self::SKILL_NAME;
    }

    /**
     * What the skill does and takes.
     *
     * @return array
     */
    public function get_schema(): array {
        return [
            'version' => 1,
            'description' => 'Search the help pages of this site: the activities, pages, book chapters and glossary ' .
                'entries of the knowledge base courses of the helpdesk. Use it to answer how-to and support questions ' .
                'with the help content of this site.',
            'is' => 'The help and FAQ content of this site.',
            'not' => 'Course content in general (core.find_content), the Moodle documentation (wizard.explain_docs).',
            'readonly' => $this->is_read_only(),
            'example_utterances' => [
                'how do I reset my password',
                'is there a help page about uploading assignments',
                'search the FAQ for certificates',
            ],
            'properties' => [
                'query' => [
                    'type' => 'string',
                    'description' => 'What to search for, a few key words.',
                    'required' => true,
                ],
            ],
            'prompt_meta' => [
                'intent' => 'Search the help content of this site.',
                'anchor_fields' => ['query'],
                'input_fields_for_prompt' => ['query'],
                'context_scopes' => ['module', 'course', 'system'],
            ],
        ];
    }

    /**
     * An example input.
     *
     * @return array
     */
    public function get_example_input(): array {
        return ['query' => 'reset password'];
    }

    /**
     * The query has to be text.
     *
     * @param array $input
     * @return array
     */
    public function check_structure(array $input): array {
        $valid = is_string($input['query'] ?? null) && trim($input['query']) !== '';
        return ['valid' => $valid, 'errors' => $valid ? [] : ['query is required']];
    }

    /**
     * Search.
     *
     * @param array $preparedinput
     * @param int $contextid
     * @param int $userid
     * @return array
     */
    public function execute(array $preparedinput, int $contextid, int $userid): array {
        $query = new query((string) $preparedinput['query']);
        // Links to searches are for people; the skill returns content only.
        $results = (new search_service(null, []))->search($query, self::LIMIT);
        $items = array_map(fn(result $result): array => [
            'title' => html_entity_decode($result->title, ENT_QUOTES),
            'url' => $result->url,
            'snippet' => $result->snippet,
            'source' => html_entity_decode($result->source, ENT_QUOTES),
        ], $results);
        $lines = array_map(
            fn(array $item): string => '- ' . $item['title'] . ' (' . $item['url'] . '): ' . $item['snippet'],
            $items
        );
        return [
            'status' => 'executed',
            'detail' => count($items) . ' help pages found',
            'items' => $items,
            'observation_full' => $items ? implode("\n", $lines) : 'No help pages found for "' . $query->text . '".',
        ];
    }
}
