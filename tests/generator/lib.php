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

/**
 * Creates passports.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_accommodation_generator extends component_generator_base {
    /**
     * Creates a passport.
     *
     * @param array $data userid, extratime, extradays
     */
    public function create_passport(array $data): void {
        \local_accommodation\local\profiles::save(
            (int)$data['userid'],
            (int)($data['extratime'] ?? 0),
            (int)($data['extradays'] ?? 0)
        );
    }
}
