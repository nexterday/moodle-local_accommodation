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

use stdClass;

/**
 * Assignment.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign extends base {
    /** @var string[] */
    private const FIELDS = ['allowsubmissionsfromdate', 'duedate', 'cutoffdate', 'timelimit'];

    #[\Override]
    protected function capability(): string {
        return 'mod/assign:submit';
    }

    #[\Override]
    public function normal(int $userid): array {
        global $DB;
        $group = null;
        $groups = groups_get_user_groups($this->cm->course, $userid)[0] ?? [];
        if ($groups) {
            [$in, $params] = $DB->get_in_or_equal(array_values($groups));
            $params[] = $this->instance->id;
            // The same choice as in assign::override_exists(): only the first group counts.
            $rows = $DB->get_records_select('assign_overrides', "groupid $in AND assignid = ?", $params, 'sortorder', '*', 0, 1);
            $group = reset($rows) ?: null;
        }
        return $this->merge($group);
    }

    /**
     * Settings of the assignment with one exception on top.
     *
     * @param stdClass|null $exception
     * @return int[]
     */
    private function merge(?stdClass $exception): array {
        $times = [];
        foreach (self::FIELDS as $field) {
            $times[$field] = (int)($exception->$field ?? $this->instance->$field);
        }
        return $times;
    }

    #[\Override]
    public function adjusted(array $normal, stdClass $profile): array {
        $times = $normal;
        foreach (['duedate', 'cutoffdate'] as $field) {
            if ($normal[$field]) {
                // Calendar days, so that the hour stays the same when the clocks change.
                $times[$field] = strtotime("+{$profile->extradays} days", $normal[$field]);
            }
        }
        if ($normal['timelimit'] && get_config('assign', 'enabletimelimit')) {
            $times['timelimit'] += self::extra($normal['timelimit'], (int)$profile->extratime);
        }
        return $times;
    }

    #[\Override]
    public function end(array $times): int {
        return $times['cutoffdate'] ?: $times['duedate'];
    }

    #[\Override]
    public function exception(int $userid): ?stdClass {
        global $DB;
        return $DB->get_record('assign_overrides', ['assignid' => $this->instance->id, 'userid' => $userid]) ?: null;
    }

    #[\Override]
    public function values(stdClass $exception): array {
        return array_intersect_key((array)$exception, array_flip(self::FIELDS)) + self::reason($exception);
    }

    /**
     * An extension granted by a teacher.
     *
     * @param int $userid
     * @return int 0 for none
     */
    private function extension(int $userid): int {
        global $DB;
        $where = ['assignment' => $this->instance->id, 'userid' => $userid];
        return (int)$DB->get_field('assign_user_flags', 'extensionduedate', $where);
    }

    #[\Override]
    public function excepted(int $userid): array {
        // A personal exception replaces the group setting completely.
        $exception = $this->exception($userid);
        return $exception ? $this->merge($exception) : $this->normal($userid);
    }

    #[\Override]
    public function current(int $userid): array {
        $times = $this->excepted($userid);
        $extension = $this->extension($userid);
        if ($extension) {
            // Moodle takes the extension as the new due date, even if it is earlier. It never shortens the cut-off date.
            $times['duedate'] = $extension;
            $times['cutoffdate'] = $times['cutoffdate'] ? max($times['cutoffdate'], $extension) : 0;
        }
        return $times;
    }

    #[\Override]
    public function is_running(int $userid): bool {
        global $DB;
        // Only as long as the time limit has not run out. Without a limit there is no clock.
        return $DB->record_exists_select(
            'assign_submission',
            "assignment = ? AND userid = ? AND latest = 1 AND timestarted > ? AND status <> 'submitted'",
            [$this->instance->id, $userid, time() - $this->excepted($userid)['timelimit']]
        );
    }

    /**
     * The core object.
     *
     * @return \assign
     */
    private function api(): \assign {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/lib.php');
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        return new \assign($this->context, null, null);
    }

    #[\Override]
    public function save(int $userid, array $times, array $normal, int $id): void {
        $assign = $this->api();
        // All fields, because the group setting no longer applies.
        $data = ['assignid' => $this->instance->id, 'userid' => $userid] + $times + ($id ? ['id' => $id] : []);
        if (class_exists(\mod_assign\override_manager::class)) {
            (new \mod_assign\override_manager($this->instance, $this->context))->save_overrides([$data]);
            return;
        }
        $this->save_before_managers($assign, (object)$data);
    }

    /**
     * Moodle 4.5 has no function for this. These are the steps of mod/assign/overrideedit.php.
     *
     * @param \assign $assign
     * @param stdClass $data
     */
    private function save_before_managers(\assign $assign, stdClass $data): void {
        global $DB;
        foreach (self::FIELDS as $field) {
            if ($data->$field === (int)$this->instance->$field) {
                $data->$field = null;
            }
        }
        $isnew = empty($data->id);
        if ($isnew) {
            $data->id = $DB->insert_record('assign_overrides', $data);
        } else {
            $DB->update_record('assign_overrides', $data);
        }
        \cache::make('mod_assign', 'overrides')->delete("{$data->assignid}_u_{$data->userid}");
        $params = [
            'context' => $this->context,
            'objectid' => $data->id,
            'relateduserid' => $data->userid,
            'other' => ['assignid' => $data->assignid],
        ];
        $event = $isnew
            ? \mod_assign\event\user_override_created::create($params)
            : \mod_assign\event\user_override_updated::create($params);
        $event->trigger();
        assign_update_events($assign, $data);
    }

    #[\Override]
    public function delete(stdClass $exception): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/calendar/lib.php');
        // Dates of the whole course can carry the id of the user who saved the assignment, so only personal dates go.
        // Moodle 5.3 refuses to delete an exception if the acting teacher cannot see the group of the student.
        $DB->delete_records('assign_overrides', ['id' => $exception->id]);
        \cache::make('mod_assign', 'overrides')->delete("{$exception->assignid}_u_{$exception->userid}");
        $dates = $DB->get_records_select(
            'event',
            "modulename = 'assign' AND instance = ? AND userid = ?
                AND courseid = 0 AND groupid = 0 AND eventtype <> 'extension'",
            [$exception->assignid, $exception->userid]
        );
        foreach ($dates as $date) {
            \calendar_event::load($date)->delete();
        }
        $event = \mod_assign\event\user_override_deleted::create([
            'context' => $this->context,
            'objectid' => $exception->id,
            'relateduserid' => $exception->userid,
            'other' => ['assignid' => $exception->assignid],
        ]);
        $event->add_record_snapshot('assign_overrides', $exception);
        $event->trigger();
    }
}
