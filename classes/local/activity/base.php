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

namespace local_accommodation\local\activity;

use context_module;
use stdClass;

/**
 * One activity with times that can differ per student.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /** @var string[] Activity types the passport covers. */
    public const TYPES = ['quiz', 'assign'];

    /** @var context_module */
    protected readonly context_module $context;

    /**
     * Constructor.
     *
     * @param stdClass $cm course module record with modname
     * @param stdClass $instance row of the activity table
     */
    public function __construct(
        /** @var stdClass course module record with modname */
        public readonly stdClass $cm,
        /** @var stdClass row of the activity table */
        protected readonly stdClass $instance,
    ) {
        $this->context = context_module::instance($cm->id);
    }

    /**
     * The activity of a course module, or null if its type is not covered or it is being deleted.
     *
     * @param int $cmid
     * @return self|null
     */
    public static function create(int $cmid): ?self {
        global $DB;
        $cm = get_coursemodule_from_id('', $cmid);
        if (!$cm || $cm->deletioninprogress || !in_array($cm->modname, self::TYPES, true)) {
            return null;
        }
        $class = __NAMESPACE__ . '\\' . $cm->modname;
        return new $class($cm, $DB->get_record($cm->modname, ['id' => $cm->instance], '*', MUST_EXIST));
    }

    /**
     * Name for the overview. Not escaped, templates do that.
     *
     * @return string
     */
    public function name(): string {
        return format_string($this->instance->name, true, ['context' => $this->context, 'escape' => false]);
    }

    /**
     * Whether a user works here as a student.
     *
     * @param int $userid
     * @return bool
     */
    public function is_student(int $userid): bool {
        return is_enrolled($this->context->get_course_context(), $userid, $this->capability(), true);
    }

    /**
     * Whether a user can see the activity. Names of hidden activities must not become known.
     *
     * @param int $userid
     * @return bool
     */
    public function is_visible_to(int $userid): bool {
        $course = get_course($this->cm->course);
        return can_access_course($course, $userid, '', true)
            && get_fast_modinfo($course, $userid)->get_cm($this->cm->id)->uservisible;
    }

    /**
     * Extra time in seconds, rounded up to a full minute.
     *
     * @param int $seconds
     * @param int $percent
     * @return int
     */
    protected static function extra(int $seconds, int $percent): int {
        return (int)ceil($seconds * $percent / 100 / MINSECS) * MINSECS;
    }

    /**
     * Whether some times are less generous than others. No time at all means no limit.
     *
     * @param int[] $a
     * @param int[] $b
     * @return bool true if $a gives less than $b in any respect
     */
    public static function gives_less(array $a, array $b): bool {
        foreach ($b as $field => $value) {
            $own = $a[$field] ?? 0;
            $isstart = in_array($field, ['timeopen', 'allowsubmissionsfromdate'], true);
            if ($isstart ? $own > $value : $own && (!$value || $own < $value)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Capability of a student in this activity.
     *
     * @return string
     */
    abstract protected function capability(): string;

    /**
     * Times without a personal exception, that is from the groups of the student or from the activity.
     *
     * @param int $userid
     * @return int[] field => seconds or timestamp, 0 for none
     */
    abstract public function normal(int $userid): array;

    /**
     * Times with the passport.
     *
     * @param int[] $normal
     * @param stdClass $profile
     * @return int[]
     */
    abstract public function adjusted(array $normal, stdClass $profile): array;

    /**
     * When the activity is over for a student with these times. 0 means never.
     *
     * @param int[] $times
     * @return int
     */
    abstract public function end(array $times): int;

    /**
     * The personal exception of a student.
     *
     * @param int $userid
     * @return stdClass|null
     */
    abstract public function exception(int $userid): ?stdClass;

    /**
     * Values of an exception that a person could have edited.
     *
     * @param stdClass $exception
     * @return array
     */
    abstract public function values(stdClass $exception): array;

    /**
     * The reason that a person has entered, possible since Moodle 5.3. The passport never writes one.
     *
     * @param stdClass $exception
     * @return string[]
     */
    protected static function reason(stdClass $exception): array {
        return ($exception->reason ?? '') === '' ? [] : ['reason' => $exception->reason];
    }

    /**
     * Times with the personal exception of a student.
     *
     * @param int $userid
     * @return int[]
     */
    abstract public function excepted(int $userid): array;

    /**
     * Times that count for a student now, with everything that people have granted.
     *
     * @param int $userid
     * @return int[]
     */
    public function current(int $userid): array {
        return $this->excepted($userid);
    }

    /**
     * Whether the student is working against the clock now.
     *
     * @param int $userid
     * @return bool
     */
    abstract public function is_running(int $userid): bool;

    /**
     * Saves the personal exception.
     *
     * @param int $userid
     * @param int[] $times
     * @param int[] $normal
     * @param int $id existing exception or 0
     */
    abstract public function save(int $userid, array $times, array $normal, int $id): void;

    /**
     * Deletes the personal exception.
     *
     * @param stdClass $exception
     */
    abstract public function delete(stdClass $exception): void;
}
