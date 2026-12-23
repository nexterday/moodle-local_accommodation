<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_accommodation\task;

use local_accommodation\local\sync;

/**
 * Checks all passports, for ended agreements and for changes that no event announced.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check extends \core\task\scheduled_task {
    #[\Override]
    public function get_name(): string {
        return get_string('taskcheck', 'local_accommodation');
    }

    #[\Override]
    public function execute(): void {
        global $DB;
        $users = $DB->get_fieldset_sql(
            'SELECT userid FROM {local_accommodation_profile} UNION SELECT userid FROM {local_accommodation_applied}'
        );
        foreach ($users as $userid) {
            sync::user((int)$userid);
        }
    }
}
