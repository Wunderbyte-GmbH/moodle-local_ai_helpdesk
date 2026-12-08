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
 * Database upgrade steps for local_ai_helpdesk.
 *
 * @package    local_ai_helpdesk
 * @copyright  2019 Digital Education Society (http://www.dibig.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Bring the database up to date with the current version of the plugin.
 *
 * @param int $oldversion the version the site is upgrading from.
 * @return bool
 */
function xmldb_local_ai_helpdesk_upgrade(int $oldversion): bool {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026120600) {
        // When requests were filed, answered, forwarded and closed, for the reports.
        $table = new xmldb_table('local_ai_helpdesk_requests');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('discussionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('firstreplyid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timefirstreply', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeforwarded', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeclosed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('discussionid', XMLDB_INDEX_UNIQUE, ['discussionid']);
        $table->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // The requests filed so far, with the times read from the forums.
        \local_ai_helpdesk\local\request\request_times::backfill();

        upgrade_plugin_savepoint(true, 2026120600, 'local', 'ai_helpdesk');
    }

    if ($oldversion < 2026120800) {
        // A support forum can serve a course category: the courses in it file their requests there.
        $table = new xmldb_table('local_ai_helpdesk');
        $field = new xmldb_field('servedcategory', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'dedicatedsupporter');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('servedcategory', XMLDB_INDEX_NOTUNIQUE, ['servedcategory']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        upgrade_plugin_savepoint(true, 2026120800, 'local', 'ai_helpdesk');
    }

    return true;
}
