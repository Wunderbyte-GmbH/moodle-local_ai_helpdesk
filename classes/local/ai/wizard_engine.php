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
 * The AI assistant writing replies with the Wizard (local_wizard).
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

use core\session\manager;

/**
 * The AI assistant writing replies with the Wizard (local_wizard), the AI agent of Wunderbyte.
 *
 * The Wizard does not only write text: it can look things up with its skills, for example search the
 * content of the site, the Moodle documentation or the knowledge base courses, and diagnose why
 * somebody cannot see something. It runs as the account of the AI assistant, so it may do what the role
 * of that account allows (see assistant_role) and nothing that changes the site: a reply that proposes a
 * change is not used.
 *
 * Every reply has a conversation of its own in the Wizard, so nothing of one request reaches the next.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wizard_engine implements engine {
    /** @var string the plugin. */
    const COMPONENT = 'local_wizard';

    /** @var string the channel of the conversations in the Wizard, followed by the id of the reply. */
    const CHANNEL = 'aihelpdesk-';

    /** @var string what the Wizard is asked to end a reply with that answers the request. */
    const SURE = '[SURE]';

    /** @var string what the Wizard is asked to end a reply with that may not answer the request. */
    const UNSURE = '[UNSURE]';

    /**
     * Create the engine.
     *
     * @param int $replyid the reply to write, for the conversation in the Wizard.
     */
    public function __construct(
        /** @var int the reply to write, for the conversation in the Wizard. */
        protected int $replyid = 0
    ) {
    }

    /**
     * A short name of the engine.
     *
     * @return string
     */
    public function get_name(): string {
        return 'wizard';
    }

    /**
     * Whether the Wizard is installed.
     *
     * @return bool
     */
    public static function is_installed(): bool {
        return \core_component::get_component_directory(self::COMPONENT) !== null
            && class_exists(\local_wizard\local\wizard\agent_runtime::class);
    }

    /**
     * Whether the Wizard is installed and switched on.
     *
     * @return bool
     */
    public function is_available(): bool {
        return self::is_installed()
            && \local_wizard\local\wizard\services\security\authorization_service::is_agent_engine_active();
    }

    /**
     * Write a reply with the Wizard, as the account of the AI assistant.
     *
     * @param request $request
     * @return suggestion
     * @throws \moodle_exception when no reply could be written.
     */
    public function generate(request $request): suggestion {
        global $USER;
        $agent = agent_user::get();
        assistant_role::ensure($agent);

        // The skills of the Wizard act as the current user.
        $previous = $USER;
        manager::set_user($agent);
        try {
            return $this->run($request, (int) $agent->id);
        } finally {
            manager::set_user($previous);
        }
    }

    /**
     * Ask the Wizard.
     *
     * @param request $request
     * @param int $agentid the account of the AI assistant, the current user.
     * @return suggestion
     * @throws \moodle_exception when no reply could be written.
     */
    protected function run(request $request, int $agentid): suggestion {
        // The Wizard works in the course of the support forum, not in the forum itself: with a module
        // context, local_wizard 1.0.6 looks the activity up as a booking (mod_booking), which fails with
        // a database error on sites without mod_booking. The course is also where the content is that
        // its skills look for.
        $contextid = (int) $request->context->get_course_context()->id;
        $authz = new \local_wizard\local\wizard\services\security\authorization_service();
        if ($problem = $authz->check_use_readiness($agentid, $contextid)) {
            throw new \moodle_exception('aireply:wizardunavailable', 'local_ai_helpdesk', '', $problem['message']);
        }

        $registry = \local_wizard\local\wizard\skill_registry::make_default();
        $store = new \local_wizard\local\wizard\conversation_store();
        $runtime = \local_wizard\local\wizard\agent_runtime::create_default($registry, $store, $authz);

        // A conversation of its own for every reply; the channel keeps it out of the chat of the account.
        $thread = $store->get_or_create_channel_thread($agentid, $contextid, self::CHANNEL . $this->replyid);
        $threadid = (int) $thread->id;
        // Names and addresses in the request are replaced as the privacy mode of the Wizard says.
        $anonymizer = new \local_wizard\local\wizard\privacy_anonymizer($store);
        $message = self::message($request);
        $message = (string) ($anonymizer->precheck_user_message($threadid, $message)['sanitizedmessage'] ?? $message);
        $store->add_message($threadid, 'user', $message);

        $result = $runtime->run_loop($threadid, $contextid, $agentid);

        self::check_result($result);
        $text = trim((string) $result['message']);
        $text = (string) ($anonymizer->deanonymize_message_for_display($threadid, $text)['message'] ?? $text);
        return self::parse($text, $result['response_type'] === 'sufficient');
    }

    /**
     * Make sure the Wizard answered or asked back.
     *
     * @param array $result what the runtime of the Wizard returned.
     * @return void
     * @throws \moodle_exception for an error, and when the Wizard wants to change something.
     */
    public static function check_result(array $result): void {
        $type = (string) ($result['response_type'] ?? '');
        if ($type === 'error') {
            $reason = trim((string) ($result['message'] ?? '')) ?: implode(', ', (array) ($result['issue_codes'] ?? []));
            throw new \moodle_exception('aireply:providererror', 'local_ai_helpdesk', '', $reason);
        }
        if (!in_array($type, ['sufficient', 'clarification'], true)) {
            // A confirmation request: the Wizard wants to change something, which the assistant never does.
            throw new \moodle_exception('aireply:wizardaction', 'local_ai_helpdesk');
        }
    }

    /**
     * The message the Wizard gets: the rules of the assistant and the request.
     *
     * @param request $request
     * @return string
     */
    public static function message(request $request): string {
        return implode("\n\n", [
            prompt::instructions(),
            'Use your skills to look up what you need, but never change anything on the site. Write the reply ' .
                'to the person in Markdown, not about them. End it with a last line that is exactly ' . self::SURE .
                ' if the reply answers the request, or ' . self::UNSURE . ' if it does not.',
            prompt::request_text($request),
        ]);
    }

    /**
     * Read the reply of the Wizard.
     *
     * @param string $text the reply, with the line that says whether the Wizard is sure.
     * @param bool $final false if the Wizard asks something back instead of answering.
     * @return suggestion
     * @throws \moodle_exception when the reply is empty.
     */
    public static function parse(string $text, bool $final): suggestion {
        $sure = false;
        $pattern = '/\s*(' . preg_quote(self::SURE, '/') . '|' . preg_quote(self::UNSURE, '/') . ')\s*$/i';
        if (preg_match($pattern, $text, $matches)) {
            $sure = strtoupper($matches[1]) === self::SURE;
            $text = trim(substr($text, 0, -strlen($matches[0])));
        }
        if ($text === '') {
            throw new \moodle_exception('aireply:empty', 'local_ai_helpdesk');
        }
        // A question back is a reply, but it does not answer the request yet.
        return new suggestion($text, $sure && $final);
    }
}
