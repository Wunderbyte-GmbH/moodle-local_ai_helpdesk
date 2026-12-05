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
 * The states of a reply of the AI assistant.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\local\ai;

/**
 * The states of a reply of the AI assistant (field status of local_ai_helpdesk_aireplies).
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reply_status {
    /** @var int written, waits for a supporter to post or discard it. */
    const PENDING = 0;

    /** @var int posted in the discussion, after review or straight away in automatic mode. */
    const POSTED = 1;

    /** @var int discarded by a supporter. */
    const DISCARDED = 2;

    /** @var int the AI could not be asked or gave no usable answer, see the field error. */
    const FAILED = 3;

    /** @var int not used: the person asked again or a supporter answered before it was posted. */
    const OUTDATED = 4;

    /** @var int waits for the AI to write it, see the task generate_ai_reply. */
    const QUEUED = 5;
}
