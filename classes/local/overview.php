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
 * Shows where the passport of a student applies and where a person has to look.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overview {
    /**
     * An agreement in words.
     *
     * @param stdClass $profile
     * @return string[]
     */
    public static function agreed(stdClass $profile): array {
        $words = [];
        if ($profile->extratime) {
            $words[] = get_string('agreedtime', 'local_accommodation', $profile->extratime);
        }
        if ($profile->extradays) {
            $days = (int)$profile->extradays === 1 ? 'agreedday' : 'agreeddays';
            $words[] = get_string($days, 'local_accommodation', $profile->extradays);
        }
        if ($profile->timeend) {
            $date = userdate($profile->timeend, get_string('strftimedate', 'langconfig'));
            $words[] = get_string($profile->timeend < time() ? 'agreedended' : 'agreeduntil', 'local_accommodation', $date);
        }
        return $words;
    }

    /**
     * What needs a look, and all other activities by course.
     *
     * @param int $userid
     * @param bool $forstudent only what the student can see
     * @return array
     */
    public static function activities(int $userid, bool $forstudent = false): array {
        global $DB;
        $attention = $courses = [];
        $profile = profiles::valid($userid);
        foreach ($DB->get_records('local_accommodation_applied', ['userid' => $userid], 'cmid') as $record) {
            $activity = base::create((int)$record->cmid);
            if (!$activity || ($forstudent && !$activity->is_visible_to($userid))) {
                continue;
            }
            $courseid = (int)$activity->cm->course;
            $course = format_string(get_course($courseid)->fullname, true, [
                'context' => \context_course::instance($courseid), 'escape' => false,
            ]);
            $normal = $activity->normal($userid);
            $agreed = $profile ? $activity->adjusted($normal, $profile) : $normal;
            $row = [
                'cmid' => $record->cmid,
                'name' => $activity->name(),
                'course' => $course,
                'url' => (new \moodle_url("/mod/{$activity->cm->modname}/view.php", ['id' => $record->cmid]))->out(false),
                'times' => self::times($normal, $activity->current($userid), $agreed),
                'status' => get_string('status_' . $record->status, 'local_accommodation'),
                'isapplied' => $record->status === status::APPLIED,
            ];
            if (in_array($record->status, status::ATTENTION, true) && !sync::is_over($activity, $userid)) {
                $attention[] = $row;
            } else {
                $courses[$courseid] ??= ['course' => $course, 'activities' => []];
                $courses[$courseid]['activities'][] = $row;
            }
        }
        \core_collator::asort_array_of_arrays_by_key($courses, 'course');
        return [
            'attention' => $attention,
            'hasattention' => (bool)$attention,
            'courses' => array_values($courses),
            'nothing' => !$attention && !$courses,
        ];
    }

    /**
     * What the passport did, one line per time.
     *
     * @param int $userid
     * @return string[][]
     */
    public static function export(int $userid): array {
        global $DB;
        $lines = [];
        $since = $DB->get_records_menu('local_accommodation_applied', ['userid' => $userid], '', 'cmid, timemodified');
        $activities = self::activities($userid);
        foreach (array_merge($activities['attention'], ...array_column($activities['courses'], 'activities')) as $row) {
            $date = userdate($since[$row['cmid']], get_string('strftimedatetimeshort', 'langconfig'));
            foreach ($row['times'] as $time) {
                $cells = [$row['course'], $row['name'], $time['label'], $time['normal'], $time['current'], $row['status'], $date];
                // A name must not become a formula when the file is opened in a spreadsheet.
                $lines[] = preg_replace('/^(?=[=+\-@\t\r])/', "'", $cells);
            }
        }
        return $lines;
    }

    /**
     * Times that differ from those of everybody else.
     *
     * @param int[] $normal
     * @param int[] $current
     * @param int[] $agreed
     * @return array[]
     */
    private static function times(array $normal, array $current, array $agreed): array {
        $rows = [];
        foreach (['timelimit', 'duedate', 'timeclose', 'cutoffdate'] as $field) {
            if (!empty($normal[$field])) {
                $rows[] = [
                    'label' => get_string('time_' . $field, 'local_accommodation'),
                    'normal' => self::time($field, $normal[$field]),
                    'current' => self::time($field, $current[$field]),
                    'agreed' => self::time($field, $agreed[$field]),
                    'less' => $current[$field] && $current[$field] < $agreed[$field],
                ];
            }
        }
        return $rows;
    }

    /**
     * A time in words.
     *
     * @param string $field
     * @param int $value
     * @return string
     */
    private static function time(string $field, int $value): string {
        if (!$value) {
            return get_string('nolimit', 'local_accommodation');
        }
        return $field === 'timelimit'
            ? format_time($value)
            : userdate($value, get_string('strftimedatetimeshort', 'langconfig'));
    }
}
