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

use mod_quiz\quiz_settings;
use stdClass;

/**
 * Quiz.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quiz extends base {
    /** @var int A quiz without a time limit that is open no longer than this is an exam slot. */
    private const SLOT = DAYSECS;

    #[\Override]
    protected function capability(): string {
        return 'mod/quiz:attempt';
    }

    /**
     * Fields with times. The due date came with Moodle 5.3.
     *
     * @return string[]
     */
    private function fields(): array {
        $fields = ['timeopen', 'timeclose', 'timelimit'];
        return property_exists($this->instance, 'duedate') ? [...$fields, 'duedate'] : $fields;
    }

    #[\Override]
    public function normal(int $userid): array {
        global $DB;
        $rows = [];
        $groups = groups_get_user_groups($this->cm->course, $userid)[0] ?? [];
        if ($groups) {
            [$in, $params] = $DB->get_in_or_equal(array_values($groups));
            $rows = $DB->get_records_select('quiz_overrides', "groupid $in AND quiz = ?", [...$params, $this->instance->id]);
        }
        $times = [];
        foreach ($this->fields() as $field) {
            $values = array_filter(array_column($rows, $field), fn($value): bool => $value !== null);
            // The same choice as in quiz_update_effective_access(): the most generous group wins.
            $times[$field] = (int)match (true) {
                !$values => $this->instance->$field,
                $field === 'timeopen' => min($values),
                in_array(0, $values) => 0,
                default => max($values),
            };
        }
        return $times;
    }

    #[\Override]
    public function adjusted(array $normal, stdClass $profile): array {
        $times = $normal;
        $window = $normal['timeopen'] && $normal['timeclose'] ? $normal['timeclose'] - $normal['timeopen'] : 0;
        if ($normal['timelimit']) {
            $extra = self::extra($normal['timelimit'], (int)$profile->extratime);
            $times['timelimit'] += $extra;
        } else {
            $extra = $window > 0 && $window <= self::SLOT ? self::extra($window, (int)$profile->extratime) : 0;
        }
        // Whoever starts at the last moment still gets the full time.
        foreach (['timeclose', 'duedate'] as $field) {
            if (!empty($normal[$field])) {
                $times[$field] += $extra;
            }
        }
        foreach ($times as $field => $value) {
            // Moodle drops a value that equals the setting of the quiz. A shorter group setting would then apply again.
            if ($value !== $normal[$field] && $value === (int)$this->instance->$field) {
                $times[$field]++;
            }
        }
        return $times;
    }

    #[\Override]
    public function end(array $times): int {
        return $times['timeclose'];
    }

    #[\Override]
    public function exception(int $userid): ?stdClass {
        global $DB;
        return $DB->get_record('quiz_overrides', ['quiz' => $this->instance->id, 'userid' => $userid]) ?: null;
    }

    #[\Override]
    public function values(stdClass $exception): array {
        return array_intersect_key((array)$exception, array_flip([...$this->fields(), 'attempts', 'password']))
            + self::reason($exception);
    }

    #[\Override]
    public function excepted(int $userid): array {
        $times = $this->normal($userid);
        $exception = (array)$this->exception($userid);
        foreach (array_keys($times) as $field) {
            $times[$field] = (int)($exception[$field] ?? $times[$field]);
        }
        return $times;
    }

    #[\Override]
    public function is_running(int $userid): bool {
        global $DB;
        return $DB->record_exists_select(
            'quiz_attempts',
            "quiz = ? AND userid = ? AND preview = 0 AND state IN ('inprogress', 'overdue')",
            [$this->instance->id, $userid]
        );
    }

    #[\Override]
    public function save(int $userid, array $times, array $normal, int $id): void {
        $data = ['quiz' => $this->instance->id, 'userid' => $userid] + ($id ? ['id' => $id] : []);
        foreach ($times as $field => $value) {
            // Null keeps the setting of the group or the quiz, also when an earlier exception had a value.
            $data[$field] = $value === $normal[$field] ? null : $value;
        }
        if ($id) {
            // Moodle would empty what is not mentioned.
            $data += array_intersect_key((array)$this->exception($userid), ['attempts' => 1, 'password' => 1]);
        }
        quiz_settings::create($this->instance->id)->get_override_manager()->save_override($data);
    }

    #[\Override]
    public function delete(stdClass $exception): void {
        quiz_settings::create($this->instance->id)->get_override_manager()->delete_overrides([$exception]);
        quiz_update_open_attempts(['quizid' => $this->instance->id, 'userid' => $exception->userid]);
    }
}
