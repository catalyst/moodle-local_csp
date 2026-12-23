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

namespace local_csp\task;

use core\task\adhoc_task;
use local_csp\helper;

/**
 * Ad-hoc task to depulicate local_csp records that have matching sha1 hash's.
 *
 * @package    local_csp
 * @author     Andrew Madden <andrewmadden@catalyst-au.net>
 * @copyright  2022 Catalyst IT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class merge_duplicate_records_task extends adhoc_task {
    /**
     * Get task name.
     */
    public function get_name() {
        return get_string('merge_duplicate_records_task', 'local_csp');
    }

    /**
     * Execute the task.
     */
    public function execute() {
        global $DB;

        $hashes = $DB->get_fieldset_sql($this->get_duplicate_hash_sql());

        foreach ($hashes as $hash) {
            $set = $DB->get_records('local_csp', ['sha1hash' => $hash], 'id ASC');

            // Skip it if the set is no longer a duplicate.
            if (count($set) < 2) {
                continue;
            }

            helper::merge_duplicate_records(array_values($set));
        }
    }

    /**
     * SQL returning one row per sha1hash that has duplicates.
     *
     * @return string
     */
    public function get_duplicate_hash_sql(): string {
        return "SELECT sha1hash
                  FROM {local_csp}
              GROUP BY sha1hash
                HAVING COUNT(1) > 1
              ORDER BY sha1hash";
    }

    /**
     * Get SQL that will fetch all records that have a duplicate sha1hash in local_csp table.
     *
     * @return string
     */
    public function get_duplicate_list_sql(): string {
        return "SELECT *
                  FROM {local_csp}
                 WHERE (sha1hash)
                    IN (
                        SELECT sha1hash
                          FROM {local_csp}
                      GROUP BY sha1hash
                        HAVING count(*) > 1
                    )
                 ORDER BY sha1hash, id";
    }
}
