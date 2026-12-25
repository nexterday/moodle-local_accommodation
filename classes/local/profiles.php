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

namespace local_accommodation\local;

use stdClass;

/**
 * What was agreed with each student.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profiles {
    /** @var string */
    private const TABLE = 'local_accommodation_profile';

    /**
     * Saves the agreement with a student and applies it everywhere.
     *
     * @param int $userid
     * @param int $extratime percent
     * @param int $extradays
     * @param int $timeend 0 for no end
     * @param bool $later apply it with the next cron run, for many students at once
     */
    public static function save(int $userid, int $extratime, int $extradays, int $timeend = 0, bool $later = false): void {
        global $DB, $USER;
        if ($extratime < 0 || $extratime > 300 || $extradays < 0 || $extradays > 365) {
            throw new \invalid_parameter_exception('Extra time or extra days out of range');
        }
        $record = [
            'userid' => $userid, 'extratime' => $extratime, 'extradays' => $extradays, 'timeend' => $timeend,
            'usermodified' => $USER->id, 'timemodified' => time(),
        ];
        $id = $DB->get_field(self::TABLE, 'id', ['userid' => $userid]);
        if ($id) {
            $DB->update_record(self::TABLE, ['id' => $id] + $record);
        } else {
            $DB->insert_record(self::TABLE, $record);
        }
        self::log($userid, 'saved');
        if ($later) {
            $task = new \local_accommodation\task\apply();
            $task->set_custom_data(['userid' => $userid]);
            \core\task\manager::queue_adhoc_task($task, true);
            return;
        }
        sync::user($userid);
    }

    /**
     * The last second of a day, in the time zone of the person who entered it.
     *
     * @param int $time any moment of that day
     * @return int
     */
    public static function end_of_day(int $time): int {
        $day = usergetdate($time);
        return make_timestamp($day['year'], $day['mon'], $day['mday'], 23, 59, 59);
    }

    /**
     * Ends the agreement and takes back what the passport did, except in activities that are over.
     *
     * @param int $userid
     */
    public static function delete(int $userid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['userid' => $userid]);
        self::log($userid, 'deleted');
        sync::user($userid);
    }

    /**
     * Records that an agreement changed, but not what it says.
     *
     * @param int $userid
     * @param string $action saved or deleted
     */
    private static function log(int $userid, string $action): void {
        \local_accommodation\event\profile_changed::create([
            'context' => \context_system::instance(),
            'relateduserid' => $userid,
            'other' => ['action' => $action],
        ])->trigger();
    }

    /**
     * The agreement with a student, whether it is still valid or not.
     *
     * @param int $userid
     * @return stdClass|null
     */
    public static function get(int $userid): ?stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['userid' => $userid]) ?: null;
    }

    /**
     * Whether the current user may see the agreement on the own page. Somebody who is logged in as the student needs
     * the capability.
     *
     * @return bool
     */
    public static function can_see_own(): bool {
        return !\core\session\manager::is_loggedinas()
            || has_capability('local/accommodation:manage', \context_system::instance(), \core\session\manager::get_realuser());
    }

    /**
     * The agreement, if it is valid now.
     *
     * @param int $userid
     * @return stdClass|null
     */
    public static function valid(int $userid): ?stdClass {
        $profile = self::get($userid);
        return $profile && (!$profile->timeend || $profile->timeend > time()) ? $profile : null;
    }

    /**
     * Students the passport has to look at in a course: those with an agreement, and those with exceptions it has written.
     *
     * @param int $courseid
     * @return int[]
     */
    public static function users_in_course(int $courseid): array {
        global $DB;
        $enrolled = 'SELECT ue.userid FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid WHERE e.courseid = ?';
        return array_map('intval', array_unique(array_merge(
            $DB->get_fieldset_select(self::TABLE, 'userid', "userid IN ($enrolled)", [$courseid]),
            $DB->get_fieldset_sql(
                'SELECT DISTINCT a.userid
                   FROM {local_accommodation_applied} a
                   JOIN {course_modules} cm ON cm.id = a.cmid
                  WHERE cm.course = ?',
                [$courseid]
            )
        )));
    }

    /**
     * Agreements with the students and the number of activities that need attention.
     *
     * @param string $search part of a name
     * @param int $page
     * @param int $perpage 0 for all
     * @return stdClass[]
     */
    public static function overview(string $search = '', int $page = 0, int $perpage = 0): array {
        global $DB;
        [$in, $params] = $DB->get_in_or_equal(status::ATTENTION, SQL_PARAMS_NAMED);
        [$where, $searchparams] = self::search($search);
        $fields = \core_user\fields::for_userpic()->get_sql('u', false, '', '', false)->selects;
        return $DB->get_records_sql(
            "SELECT $fields, p.extratime, p.extradays, p.timeend,
                    (SELECT COUNT(1) FROM {local_accommodation_applied} a WHERE a.userid = p.userid AND a.closed = 0
                            AND a.status $in) AS attention
               FROM {local_accommodation_profile} p
               JOIN {user} u ON u.id = p.userid
              WHERE $where
           ORDER BY u.lastname, u.firstname, u.id",
            $params + $searchparams,
            $page * $perpage,
            $perpage
        );
    }

    /**
     * Number of agreements.
     *
     * @param string $search part of a name
     * @return int
     */
    public static function count(string $search = ''): int {
        global $DB;
        [$where, $params] = self::search($search);
        return $DB->count_records_sql(
            "SELECT COUNT(1) FROM {local_accommodation_profile} p JOIN {user} u ON u.id = p.userid WHERE $where",
            $params
        );
    }

    /**
     * Condition for a search by name.
     *
     * @param string $search
     * @return array SQL and parameters
     */
    private static function search(string $search): array {
        global $DB;
        if ($search === '') {
            return ['u.deleted = 0', []];
        }
        $name = $DB->sql_like($DB->sql_fullname('u.firstname', 'u.lastname'), ':search', false, false);
        return ["u.deleted = 0 AND $name", ['search' => '%' . $DB->sql_like_escape($search) . '%']];
    }
}
