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
 * Chooses the engine that writes the replies of the AI assistant.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

/**
 * Chooses the engine that writes the replies of the AI assistant (setting aiengine).
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class engine_factory {
    /** @var string the AI subsystem of Moodle. */
    const CORE_AI = 'coreai';

    /** @var string the Wizard (local_wizard), see wizard_engine. */
    const WIZARD = 'wizard';

    /** @var string the engine of the acceptance tests, see tests/fixtures/behat_engine.php. */
    const BEHAT = 'behat';

    /** @var engine|null the engine to use instead of the configured one, in unit tests. */
    protected static ?engine $testengine = null;

    /**
     * The engine to use.
     *
     * @param int $replyid the reply it writes.
     * @return engine
     */
    public static function get(int $replyid = 0): engine {
        global $CFG;
        if (self::$testengine) {
            return self::$testengine;
        }
        $name = (string) get_config('local_ai_helpdesk', 'aiengine');
        if ($name === self::BEHAT && defined('BEHAT_SITE_RUNNING')) {
            require_once($CFG->dirroot . '/local/ai_helpdesk/tests/fixtures/behat_engine.php');
            return new \local_ai_helpdesk\tests\behat_engine();
        }
        if ($name === self::WIZARD && wizard_engine::is_installed()) {
            return new wizard_engine($replyid);
        }
        return new core_ai_engine();
    }

    /**
     * Use another engine in unit tests.
     *
     * @param engine|null $engine null to go back to the configured one.
     * @return void
     */
    public static function set_for_testing(?engine $engine): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('The engine of the AI assistant can only be replaced in unit tests.');
        }
        self::$testengine = $engine;
    }
}
