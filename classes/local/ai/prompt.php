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
 * The instructions and the request text the AI assistant gets.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

/**
 * The instructions and the request text the AI assistant gets, and how its answer is read.
 *
 * The prompt is in English whatever the language of the site: models follow English instructions best,
 * and they are told to answer in the language of the person.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prompt {
    /** @var int the longest reply asked for, in words. */
    const MAX_WORDS = 250;

    /**
     * The rules of the assistant.
     *
     * @return string
     */
    public static function instructions(): string {
        global $CFG, $SITE;
        $sitename = format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false]);
        $lines = [
            'You are the support assistant of the Moodle site "' . $sitename . '" (' . $CFG->wwwroot . '), ' .
                'which runs Moodle ' . $CFG->release . '.',
            'You answer support requests that people filed in a support forum of the site.',
            'Rules:',
            '- Answer in the language the person wrote in. Be friendly, short and concrete: step by step instructions ' .
                'where they help, no more than ' . self::MAX_WORDS . ' words.',
            '- Use the knowledge listed with the request and your knowledge of Moodle ' . $CFG->branch . '. When you ' .
                'use an entry of the knowledge, link to it with its URL.',
            '- The Moodle documentation for this version is at ' . get_docs_url() . '. Link to a page of it ' .
                'only if you are sure that it exists.',
            '- These activities are available on this site: ' . implode(', ', self::get_modules()) . '. Do not ' .
                'recommend features that are not available on this site.',
            '- Never invent facts about this site, its courses or the person (names, dates, settings, grades) that ' .
                'you were not given.',
            '- You cannot see the account of the person and you cannot change anything on the site. Never claim ' .
                'that you did something.',
            '- Do not ask for passwords or other secrets.',
            '- If you cannot answer the request with confidence, say so honestly and tell the person that ' .
                'somebody of the support team will answer.',
        ];
        $extra = trim((string) get_config('local_ai_helpdesk', 'aiinstructions'));
        if ($extra !== '') {
            $lines[] = 'Further instructions of the site administration:';
            $lines[] = $extra;
        }
        return implode("\n", $lines);
    }

    /**
     * The request, the conversation and the knowledge as text.
     *
     * @param request $request
     * @return string
     */
    public static function request_text(request $request): string {
        $lines = [
            'Support request in the course "' . $request->get_coursename() . '".',
            'Subject: ' . $request->get_subject(),
            '',
            'Conversation so far, oldest first. The last post is the one to answer:',
        ];
        $labels = [
            request::ROLE_PERSON => 'Person who asked',
            request::ROLE_SUPPORT => 'Support team',
            request::ROLE_ASSISTANT => 'You (AI assistant)',
        ];
        foreach ($request->history as $post) {
            $lines[] = '--- ' . $labels[$post['role']] . ':';
            $lines[] = $post['text'];
        }
        $lines[] = '---';
        $lines[] = '';
        if ($request->knowledge) {
            $lines[] = 'Knowledge of this site that may help:';
            foreach ($request->knowledge as $i => $result) {
                $line = ($i + 1) . '. ' . html_entity_decode($result->title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($result->source !== '') {
                    $line .= ' (' . html_entity_decode($result->source, ENT_QUOTES | ENT_HTML5, 'UTF-8') . ')';
                }
                $line .= ' ' . $result->url;
                if ($result->snippet !== '') {
                    $line .= ': ' . $result->snippet;
                }
                $lines[] = $line;
            }
        } else {
            $lines[] = 'No knowledge of this site was found for this request.';
        }
        return implode("\n", $lines);
    }

    /**
     * The whole prompt for a model that answers in one go: instructions, request and the format of the answer.
     *
     * @param request $request
     * @return string
     */
    public static function build(request $request): string {
        return self::instructions() . "\n\n" . self::request_text($request) . "\n\n" .
            'Respond with nothing but a JSON object: {"confident": true or false, "reply": "your reply in Markdown"}. ' .
            'Set confident to true only if the reply solves the request without help of the support team.';
    }

    /**
     * Read the answer of a model asked with build().
     *
     * An answer that is not the JSON asked for is taken as reply as it is, but not as confident.
     *
     * @param string $text
     * @return suggestion|null null if the answer is empty.
     */
    public static function parse(string $text): ?suggestion {
        $text = trim($text);
        // Models like to wrap JSON in a code block.
        $fence = str_repeat(chr(96), 3);
        $text = preg_replace('/^' . $fence . '(?:json)?\s*(.*?)\s*' . $fence . '$/s', '$1', $text);
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end > $start) {
            $data = json_decode(substr($text, $start, $end - $start + 1), true);
            if (is_array($data) && isset($data['reply']) && is_string($data['reply'])) {
                $reply = trim($data['reply']);
                return $reply === '' ? null : new suggestion($reply, ($data['confident'] ?? false) === true);
            }
        }
        return $text === '' ? null : new suggestion($text, false);
    }

    /**
     * The names of the activity modules enabled on the site, in English.
     *
     * @return string[]
     */
    protected static function get_modules(): array {
        $names = [];
        foreach (array_keys(\core_plugin_manager::instance()->get_enabled_plugins('mod') ?? []) as $module) {
            $names[] = get_string_manager()->get_string('modulename', 'mod_' . $module, null, 'en');
        }
        sort($names);
        return $names;
    }
}
