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
 * How requests reach the support team, as the administrator chose it.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\setup;

/**
 * How requests reach the support team, as the administrator chose it.
 *
 * The choice changes nothing about where a request goes: that still follows from the support forums there
 * are. It says what the administrator meant to set up, so that the setup page asks only for what that needs
 * and nobody is warned about e-mails that were wanted.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class support_model {
    /** @var string Not chosen yet. */
    public const NONE = '';

    /** @var string One central support forum for everybody, answered by the platform team. */
    public const CENTRAL = 'central';

    /** @var string Support forums in courses with first level support, and a central forum for everybody else. */
    public const COURSES = 'courses';

    /** @var string Every request is sent by e-mail. */
    public const MAIL = 'mail';

    /**
     * The models to choose from.
     *
     * @return string[]
     */
    public static function all(): array {
        return [self::CENTRAL, self::COURSES, self::MAIL];
    }

    /**
     * The model chosen.
     *
     * @return string one of the constants.
     */
    public static function get(): string {
        $model = (string) get_config('local_ai_helpdesk', 'supportmodel');
        return in_array($model, self::all(), true) ? $model : self::NONE;
    }

    /**
     * Choose a model.
     *
     * @param string $model one of the constants but NONE.
     * @return void
     */
    public static function set(string $model): void {
        if (!in_array($model, self::all(), true)) {
            throw new \coding_exception('Unknown support model: ' . $model);
        }
        set_config('supportmodel', $model, 'local_ai_helpdesk');
    }
}
