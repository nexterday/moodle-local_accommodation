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
 * Event observers.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Not internal: the observers run after the change was committed.
$observers = [
    [
        'eventname' => '\core\event\course_module_created',
        'callback' => '\local_accommodation\observer::activity',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\course_module_updated',
        'callback' => '\local_accommodation\observer::activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\group_override_created',
        'callback' => '\local_accommodation\observer::activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\group_override_updated',
        'callback' => '\local_accommodation\observer::activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\group_override_deleted',
        'callback' => '\local_accommodation\observer::activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_assign\event\group_override_created',
        'callback' => '\local_accommodation\observer::activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_assign\event\group_override_updated',
        'callback' => '\local_accommodation\observer::activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_assign\event\group_override_deleted',
        'callback' => '\local_accommodation\observer::activity',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\course_module_deleted',
        'callback' => '\local_accommodation\observer::activity_deleted',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\course_restored',
        'callback' => '\local_accommodation\observer::course',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\group_deleted',
        'callback' => '\local_accommodation\observer::course',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\course_reset_ended',
        'callback' => '\local_accommodation\observer::course_reset',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\user_override_created',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\user_override_updated',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\user_override_deleted',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\attempt_submitted',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\attempt_abandoned',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_assign\event\user_override_created',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_assign\event\user_override_updated',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_assign\event\user_override_deleted',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_assign\event\extension_granted',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_assign\event\assessable_submitted',
        'callback' => '\local_accommodation\observer::user_in_activity',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback' => '\local_accommodation\observer::user',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_enrolment_updated',
        'callback' => '\local_accommodation\observer::user',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_enrolment_deleted',
        'callback' => '\local_accommodation\observer::user',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_assigned',
        'callback' => '\local_accommodation\observer::user',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_unassigned',
        'callback' => '\local_accommodation\observer::user',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\group_member_added',
        'callback' => '\local_accommodation\observer::user',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\group_member_removed',
        'callback' => '\local_accommodation\observer::user',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => '\local_accommodation\observer::user_deleted',
        'internal' => false,
    ],
];
