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
 * Report builder datasource of the replies of the AI assistant.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ai_helpdesk\reportbuilder\datasource;

use core_reportbuilder\datasource;
use core_reportbuilder\local\entities\course;
use core_reportbuilder\local\entities\user;
use lang_string;
use local_ai_helpdesk\reportbuilder\local\entities\aireply;
use local_ai_helpdesk\reportbuilder\local\entities\request;

/**
 * Report builder datasource of the replies of the AI assistant.
 *
 * One row is one reply the AI assistant wrote or tried to write: how many were posted, discarded or
 * failed, how sure the AI was and how long the review took.
 *
 * @package    local_ai_helpdesk
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class aireplies extends datasource {
    /**
     * The name of the datasource.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('report:aireplies', 'local_ai_helpdesk');
    }

    /**
     * Set up the tables and entities.
     *
     * @return void
     */
    protected function initialise(): void {
        $aireply = new aireply();
        $replies = $aireply->get_table_alias('local_ai_helpdesk_aireplies');
        $this->set_main_table('local_ai_helpdesk_aireplies', $replies);
        $this->add_entity($aireply);

        $request = new request();
        $requests = $request->get_table_alias('local_ai_helpdesk_requests');
        $discussions = $request->get_table_alias('forum_discussions');
        $this->add_join("JOIN {forum_discussions} {$discussions} ON {$discussions}.id = {$replies}.discussionid");
        $this->add_join("LEFT JOIN {local_ai_helpdesk_requests} {$requests} ON {$requests}.discussionid = {$discussions}.id");
        $this->add_entity($request);

        $course = new course();
        $courses = $course->get_table_alias('course');
        $this->add_entity($course->add_join("JOIN {course} {$courses} ON {$courses}.id = {$discussions}.course"));

        $requester = self::user_entity('requester', 'report:requester');
        $users = $requester->get_table_alias('user');
        $this->add_entity($requester->add_join("LEFT JOIN {user} {$users} ON {$users}.id = {$replies}.userid"));

        $reviewer = self::user_entity('reviewer', 'report:reviewer');
        $users = $reviewer->get_table_alias('user');
        $this->add_entity($reviewer->add_join("LEFT JOIN {user} {$users} ON {$users}.id = {$replies}.reviewerid"));

        $this->add_all_from_entities();
    }

    /**
     * The columns of a new report.
     *
     * @return string[]
     */
    public function get_default_columns(): array {
        return [
            'request:subjectwithlink',
            'aireply:timecreated',
            'aireply:engine',
            'aireply:confident',
            'aireply:status',
            'reviewer:fullname',
            'aireply:reviewtime',
        ];
    }

    /**
     * The sorting of a new report.
     *
     * @return int[]
     */
    public function get_default_column_sorting(): array {
        return [
            'aireply:timecreated' => SORT_DESC,
        ];
    }

    /**
     * The filters of a new report.
     *
     * @return string[]
     */
    public function get_default_filters(): array {
        return [
            'aireply:timecreated',
            'aireply:status',
            'aireply:confident',
        ];
    }

    /**
     * The conditions of a new report.
     *
     * @return string[]
     */
    public function get_default_conditions(): array {
        return [];
    }

    /**
     * A user entity under another name.
     *
     * @param string $name
     * @param string $title the string of the title in local_ai_helpdesk.
     * @return user
     */
    protected static function user_entity(string $name, string $title): user {
        return (new user())
            ->set_entity_name($name)
            ->set_entity_title(new lang_string($title, 'local_ai_helpdesk'));
    }
}
