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

use local_accommodation\local\activity\base;
use stdClass;

/**
 * Brings the exceptions of students in line with their passports. It only ever touches exceptions it has written itself.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync {
    /** @var string */
    private const TABLE = 'local_accommodation_applied';

    /** @var bool True while the passport writes, so that it does not react to itself. */
    private static bool $writing = false;

    /**
     * Whether the passport is writing now.
     *
     * @return bool
     */
    public static function is_writing(): bool {
        return self::$writing;
    }

    /**
     * All activities of a student, in one course or everywhere.
     *
     * @param int $userid
     * @param int $courseid 0 for all courses
     */
    public static function user(int $userid, int $courseid = 0): void {
        global $DB;
        $known = $DB->get_fieldset_sql(
            'SELECT a.cmid
               FROM {local_accommodation_applied} a
          LEFT JOIN {course_modules} cm ON cm.id = a.cmid
              WHERE a.userid = :user' . ($courseid ? ' AND cm.course = :course' : ''),
            ['user' => $userid] + ($courseid ? ['course' => $courseid] : [])
        );
        if (!$known && !profiles::get($userid)) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal(base::TYPES, SQL_PARAMS_NAMED);
        $course = $courseid ? 'AND cm.course = :course' : '';
        $current = $DB->get_fieldset_sql(
            "SELECT cm.id
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE m.name $in $course AND cm.course IN (
                    SELECT e.courseid FROM {enrol} e JOIN {user_enrolments} ue ON ue.enrolid = e.id WHERE ue.userid = :user)
           ORDER BY cm.id",
            $params + ['course' => $courseid, 'user' => $userid]
        );
        foreach (array_unique(array_merge($current, $known)) as $cmid) {
            self::one((int)$cmid, $userid);
        }
    }

    /**
     * All students in an activity.
     *
     * @param int $cmid
     */
    public static function activity(int $cmid): void {
        global $DB;
        $courseid = $DB->get_field('course_modules', 'course', ['id' => $cmid]);
        foreach ($courseid ? profiles::users_in_course((int)$courseid) : [] as $userid) {
            self::one($cmid, $userid);
        }
    }

    /**
     * All students in a course.
     *
     * @param int $courseid
     */
    public static function course(int $courseid): void {
        foreach (profiles::users_in_course($courseid) as $userid) {
            self::user($userid, $courseid);
        }
    }

    /**
     * One student in one activity. Never throws, because it runs while somebody saves something else.
     *
     * @param int $cmid
     * @param int $userid
     */
    public static function one(int $cmid, int $userid): void {
        self::locked($cmid, $userid, function () use ($cmid, $userid): void {
            $activity = base::create($cmid);
            if ($activity) {
                self::reconcile($activity, $userid);
            } else {
                self::forget_activity($cmid);
            }
        });
    }

    /**
     * Makes sure that only one process works on a student in an activity.
     *
     * @param int $cmid
     * @param int $userid
     * @param callable $callback
     */
    private static function locked(int $cmid, int $userid, callable $callback): void {
        $lock = \core\lock\lock_config::get_lock_factory('local_accommodation')->get_lock("$cmid-$userid", 10);
        if (!$lock) {
            debugging('An activity is busy. The nightly check will catch up.', DEBUG_DEVELOPER);
            return;
        }
        $previous = self::$writing;
        self::$writing = true;
        try {
            $callback();
        } catch (\Throwable $e) {
            debugging('Times could not be updated: ' . $e->getMessage(), DEBUG_DEVELOPER, $e->getTrace());
            self::remember($cmid, $userid, status::FAILED);
        } finally {
            self::$writing = $previous;
            $lock->release();
        }
    }

    /**
     * Decides what to do.
     *
     * @param base $activity
     * @param int $userid
     */
    private static function reconcile(base $activity, int $userid): void {
        $cmid = (int)$activity->cm->id;
        $record = self::record($cmid, $userid);
        $exception = $activity->exception($userid);
        $profile = $activity->is_student($userid) ? profiles::valid($userid) : null;
        $normal = $activity->normal($userid);
        $wanted = $profile ? $activity->adjusted($normal, $profile) : $normal;
        $isours = self::is_ours($activity, $record, $exception);

        if (self::is_over($activity, $userid)) {
            self::close($record);
            return;
        }
        if ($record && $record->overrideid && !$exception) {
            // Somebody deleted what the passport had written. That is a decision too, but staff must see it.
            self::remember_or_forget($cmid, $userid, $wanted !== $normal, status::REMOVED, $record);
            return;
        }
        if ($exception && !$isours) {
            $less = base::gives_less($activity->current($userid), $wanted);
            self::remember_or_forget($cmid, $userid, $wanted !== $normal, $less ? status::MANUALLESS : status::MANUAL, $record);
            return;
        }
        $current = $activity->current($userid);
        if ($wanted !== $normal && $current !== $activity->excepted($userid) && self::is_extension_shorter($current, $wanted)) {
            // Moodle 5.3 refuses an exception that goes beyond an extension.
            self::remember($cmid, $userid, status::MANUALLESS, $exception, $activity);
            return;
        }
        self::write($activity, $userid, $wanted, $normal, $exception);
    }

    /**
     * Whether a teacher granted an extension that ends before the date of the passport.
     *
     * @param int[] $current
     * @param int[] $wanted
     * @return bool
     */
    private static function is_extension_shorter(array $current, array $wanted): bool {
        return $current['duedate'] < $wanted['duedate'];
    }

    /**
     * Writes, changes or deletes the exception of the passport.
     *
     * @param base $activity
     * @param int $userid
     * @param int[] $wanted
     * @param int[] $normal
     * @param stdClass|null $exception
     */
    private static function write(base $activity, int $userid, array $wanted, array $normal, ?stdClass $exception): void {
        $cmid = (int)$activity->cm->id;
        if ($exception && base::gives_less($wanted, $activity->excepted($userid)) && $activity->is_running($userid)) {
            self::remember($cmid, $userid, status::WAITING, $exception, $activity);
            return;
        }
        if ($activity->exception($userid) != $exception) {
            // Somebody was faster. The event of that change starts the next round.
            return;
        }
        $extras = self::extras($activity, $exception, $normal);
        if ($wanted === $normal) {
            if ($exception && $extras) {
                // More attempts or a password were granted by a person and stay.
                $activity->save($userid, $normal, $normal, (int)$exception->id);
            } else if ($exception) {
                $activity->delete($exception);
            }
            self::forget($cmid, $userid);
            return;
        }
        if (!$exception || $activity->excepted($userid) !== $wanted) {
            $activity->save($userid, $wanted, $normal, (int)($exception->id ?? 0));
        }
        $saved = $activity->exception($userid);
        if ($activity->excepted($userid) !== $wanted || self::extras($activity, $saved, $normal) !== $extras) {
            // Somebody changed it at the same moment, so it is not the exception of the passport any more.
            return;
        }
        self::remember($cmid, $userid, status::APPLIED, $saved, $activity);
    }

    /**
     * What an exception contains besides times.
     *
     * @param base $activity
     * @param stdClass|null $exception
     * @param int[] $times
     * @return array
     */
    private static function extras(base $activity, ?stdClass $exception, array $times): array {
        $extras = $exception ? array_diff_key($activity->values($exception), $times) : [];
        return array_filter($extras, fn($value): bool => $value !== null);
    }

    /**
     * Whether the student cannot gain anything any more. The past stays as it was, or work handed in on time would become late.
     *
     * @param base $activity
     * @param int $userid
     * @return bool
     */
    public static function is_over(base $activity, int $userid): bool {
        foreach ([$activity->normal($userid), $activity->current($userid)] as $times) {
            $end = $activity->end($times);
            if (!$end || $end >= time()) {
                return false;
            }
        }
        return true;
    }

    /**
     * Notes that an activity is over, so that nobody is asked to check it any more.
     *
     * @param stdClass|null $record
     */
    private static function close(?stdClass $record): void {
        global $DB;
        if ($record && !$record->closed) {
            $DB->set_field(self::TABLE, 'closed', 1, ['id' => $record->id]);
        }
    }

    /**
     * Whether the exception is exactly as the passport wrote it.
     *
     * @param base $activity
     * @param stdClass|null $record
     * @param stdClass|null $exception
     * @return bool
     */
    private static function is_ours(base $activity, ?stdClass $record, ?stdClass $exception): bool {
        if (!$record || !$exception || !$record->written || (int)$record->overrideid !== (int)$exception->id) {
            return false;
        }
        $written = json_decode($record->written, true);
        foreach ($activity->values($exception) as $field => $value) {
            // A field that came with a Moodle upgrade is not in the record. It is unchanged as long as it is empty.
            $before = $written[$field] ?? null;
            if (($value === null) !== ($before === null) || (string)$value !== (string)$before) {
                return false;
            }
        }
        return true;
    }

    /**
     * What the passport did for a student in an activity.
     *
     * @param int $cmid
     * @param int $userid
     * @return stdClass|null
     */
    public static function record(int $cmid, int $userid): ?stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['cmid' => $cmid, 'userid' => $userid]) ?: null;
    }

    /**
     * Remembers a decision of a person as long as there is an agreement it concerns.
     *
     * @param int $cmid
     * @param int $userid
     * @param bool $relevant
     * @param string $status
     * @param stdClass|null $record
     */
    private static function remember_or_forget(int $cmid, int $userid, bool $relevant, string $status, ?stdClass $record): void {
        if (!$relevant) {
            self::forget($cmid, $userid);
            return;
        }
        $overrideid = $status === status::REMOVED ? (int)$record->overrideid : 0;
        self::store($cmid, $userid, ['status' => $status, 'overrideid' => $overrideid, 'written' => null]);
    }

    /**
     * Remembers what the passport did.
     *
     * @param int $cmid
     * @param int $userid
     * @param string $status
     * @param stdClass|null $exception
     * @param base|null $activity
     */
    private static function remember(
        int $cmid,
        int $userid,
        string $status,
        ?stdClass $exception = null,
        ?base $activity = null,
    ): void {
        $values = ['status' => $status];
        if ($exception) {
            $values += ['overrideid' => $exception->id, 'written' => json_encode($activity->values($exception))];
        }
        self::store($cmid, $userid, $values);
    }

    /**
     * Saves a record if it changed.
     *
     * @param int $cmid
     * @param int $userid
     * @param array $values
     */
    private static function store(int $cmid, int $userid, array $values): void {
        global $DB;
        $values['closed'] = 0;
        $record = self::record($cmid, $userid);
        if (!$record) {
            $new = ['cmid' => $cmid, 'userid' => $userid, 'timemodified' => time()] + $values;
            $DB->insert_record(self::TABLE, $new + ['overrideid' => 0, 'written' => null]);
        } else if (array_diff_assoc($values, (array)$record)) {
            $DB->update_record(self::TABLE, ['id' => $record->id, 'timemodified' => time()] + $values);
        }
    }

    /**
     * Forgets a student in an activity.
     *
     * @param int $cmid
     * @param int $userid
     */
    private static function forget(int $cmid, int $userid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['cmid' => $cmid, 'userid' => $userid]);
    }

    /**
     * Forgets a deleted activity.
     *
     * @param int $cmid
     */
    public static function forget_activity(int $cmid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['cmid' => $cmid]);
    }

    /**
     * After a course reset, exceptions that are gone were not removed by a decision about one student.
     *
     * @param int $courseid
     */
    public static function forget_missing(int $courseid): void {
        global $DB;
        $records = $DB->get_records_sql(
            'SELECT a.id, a.cmid, a.userid
               FROM {local_accommodation_applied} a
               JOIN {course_modules} cm ON cm.id = a.cmid
              WHERE cm.course = ?',
            [$courseid]
        );
        foreach ($records as $record) {
            $activity = base::create((int)$record->cmid);
            if (!$activity || !$activity->exception((int)$record->userid)) {
                self::forget((int)$record->cmid, (int)$record->userid);
            }
        }
    }

    /**
     * Replaces the times that a person has set by those of the passport. Only on request.
     *
     * @param int $cmid
     * @param int $userid
     * @return bool false if that is not possible, then nothing has changed
     */
    public static function take_over(int $cmid, int $userid): bool {
        $isdone = false;
        self::locked($cmid, $userid, function () use ($cmid, $userid, &$isdone): void {
            $activity = base::create($cmid);
            $profile = $activity?->is_student($userid) ? profiles::valid($userid) : null;
            if (!$profile) {
                return;
            }
            $normal = $activity->normal($userid);
            $wanted = $activity->adjusted($normal, $profile);
            $exception = $activity->exception($userid);
            if (!self::can_take_over($activity, $userid, $wanted, $normal)) {
                return;
            }
            self::write($activity, $userid, $wanted, $normal, $exception);
            $record = self::record($cmid, $userid);
            $isdone = $record && $record->status === status::APPLIED;
        });
        return $isdone;
    }

    /**
     * Whether the times of the passport can replace those of a person without taking away anything the student needs.
     *
     * @param base $activity
     * @param int $userid
     * @param int[] $wanted
     * @param int[] $normal
     * @return bool
     */
    private static function can_take_over(base $activity, int $userid, array $wanted, array $normal): bool {
        $end = $activity->end($wanted);
        $current = $activity->current($userid);
        return $wanted !== $normal
            && (!$end || $end > time())
            && !($activity->is_running($userid) && base::gives_less($wanted, $activity->excepted($userid)))
            && !($current !== $activity->excepted($userid) && self::is_extension_shorter($current, $wanted));
    }
}
