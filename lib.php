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
 * Callbacks.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds a link to the profile page: students see their own times, the support office the passport.
 *
 * @param \core_user\output\myprofile\tree $tree
 * @param stdClass $user
 * @param bool $iscurrentuser
 * @param stdClass|null $course
 */
function local_accommodation_myprofile_navigation(
    \core_user\output\myprofile\tree $tree,
    $user,
    $iscurrentuser,
    $course
): void {
    $canmanage = has_capability('local/accommodation:manage', context_system::instance());
    $canopen = $iscurrentuser ? \local_accommodation\local\profiles::can_see_own() : $canmanage;
    if (!$canopen || !\local_accommodation\local\profiles::get((int)$user->id)) {
        return;
    }
    $url = $iscurrentuser
        ? new moodle_url('/local/accommodation/mine.php')
        : new moodle_url('/local/accommodation/view.php', ['userid' => $user->id]);
    $title = get_string($iscurrentuser ? 'mine' : 'pluginname', 'local_accommodation');
    $tree->add_node(new \core_user\output\myprofile\node('miscellaneous', 'local_accommodation', $title, null, $url));
}
