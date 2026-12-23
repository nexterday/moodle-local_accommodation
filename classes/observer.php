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

namespace local_accommodation;

use core\event\base;
use local_accommodation\local\sync;

/**
 * Keeps the passports up to date when something changes.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * An activity or an exception for a group changed.
     *
     * @param base $event
     */
    public static function activity(base $event): void {
        self::run(fn() => sync::activity((int)$event->contextinstanceid));
    }

    /**
     * An activity was deleted.
     *
     * @param base $event
     */
    public static function activity_deleted(base $event): void {
        self::run(fn() => sync::forget_activity((int)$event->objectid));
    }

    /**
     * A course was restored or a group deleted.
     *
     * @param base $event
     */
    public static function course(base $event): void {
        self::run(fn() => sync::course((int)$event->courseid));
    }

    /**
     * A course was reset.
     *
     * @param base $event
     */
    public static function course_reset(base $event): void {
        self::run(function () use ($event): void {
            sync::forget_missing((int)$event->courseid);
            sync::course((int)$event->courseid);
        });
    }

    /**
     * Something changed for one student in one activity.
     *
     * @param base $event
     */
    public static function user_in_activity(base $event): void {
        self::run(function () use ($event): void {
            $userid = (int)($event->relateduserid ?: $event->userid);
            if (local\profiles::get($userid) || sync::record((int)$event->contextinstanceid, $userid)) {
                sync::one((int)$event->contextinstanceid, $userid);
            }
        });
    }

    /**
     * Enrolment, role or group of a student changed.
     *
     * @param base $event
     */
    public static function user(base $event): void {
        self::run(fn() => sync::user((int)$event->relateduserid, (int)$event->courseid));
    }

    /**
     * A user was deleted.
     *
     * @param base $event
     */
    public static function user_deleted(base $event): void {
        global $DB;
        $DB->delete_records('local_accommodation_profile', ['userid' => $event->objectid]);
        $DB->delete_records('local_accommodation_applied', ['userid' => $event->objectid]);
    }

    /**
     * Reacts to changes by others. A problem here must never stop them.
     *
     * @param callable $callback
     */
    private static function run(callable $callback): void {
        if (sync::is_writing()) {
            return;
        }
        try {
            $callback();
        } catch (\Throwable $e) {
            debugging('Accommodation Passport: ' . $e->getMessage(), DEBUG_DEVELOPER, $e->getTrace());
        }
    }
}
