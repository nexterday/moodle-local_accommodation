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

/**
 * Reads a list of agreements. Either all lines are right, or nothing is saved.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload {
    /** @var string[] Columns that can identify a student. */
    private const IDENTITY = ['username', 'email', 'idnumber'];

    /** @var array[] Agreements that were read: userid, extratime, extradays, timeend. */
    public array $agreements = [];

    /** @var string[] What is wrong. */
    public array $errors = [];

    /**
     * Constructor.
     *
     * @param string $content CSV with a header line
     */
    public function __construct(string $content) {
        global $CFG;
        require_once($CFG->libdir . '/csvlib.class.php');
        if (!mb_check_encoding($content, 'UTF-8')) {
            // Moodle drops letters it cannot read, and the rest of a number can belong to another student.
            $this->errors[] = get_string('uploadencoding', 'local_accommodation');
            return;
        }
        $id = \csv_import_reader::get_new_iid('local_accommodation');
        $reader = new \csv_import_reader($id, 'local_accommodation');
        $first = strtok($content, "\n");
        $separator = substr_count($first, ';') > substr_count($first, ',') ? 'semicolon' : 'comma';
        if (!$reader->load_csv_content($content, 'utf-8', $separator)) {
            $this->errors[] = (string)$reader->get_error();
            return;
        }
        $columns = array_map(fn($name): string => \core_text::strtolower(trim($name)), $reader->get_columns());
        $identity = array_values(array_intersect(self::IDENTITY, $columns))[0] ?? null;
        if (!$identity || !array_intersect(['extratime', 'extradays'], $columns)) {
            $this->errors[] = get_string('uploadcolumns', 'local_accommodation');
        } else {
            $reader->init();
            for ($line = 2; $values = $reader->next(); $line++) {
                $this->line($line, $identity, array_map('trim', array_combine($columns, $values)));
            }
            $reader->close();
        }
        $reader->cleanup();
    }

    /**
     * Reads one line.
     *
     * @param int $line
     * @param string $identity
     * @param string[] $row
     */
    private function line(int $line, string $identity, array $row): void {
        global $DB;
        $users = $row[$identity] === '' ? [] : $DB->get_records('user', [$identity => $row[$identity], 'deleted' => 0], '', 'id');
        $extratime = self::number($row['extratime'] ?? '', 300);
        $extradays = self::number($row['extradays'] ?? '', 365);
        $timeend = self::date($row['until'] ?? '');
        $error = match (true) {
            count($users) !== 1 || isguestuser(key($users)) => 'uploadunknown',
            $extratime === null || $extradays === null || !($extratime + $extradays) => 'uploadnumber',
            $timeend === null => 'uploaddate',
            isset($this->agreements[key($users)]) => 'uploadtwice',
            default => null,
        };
        if ($error) {
            $this->errors[] = get_string($error, 'local_accommodation', (object)['line' => $line, 'student' => $row[$identity]]);
            return;
        }
        $this->agreements[key($users)] = [key($users), $extratime, $extradays, $timeend];
    }

    /**
     * A whole number.
     *
     * @param string $value
     * @param int $max
     * @return int|null null if it is not valid
     */
    private static function number(string $value, int $max): ?int {
        if ($value === '') {
            return 0;
        }
        return ctype_digit($value) && strlen($value) < 4 && (int)$value <= $max ? (int)$value : null;
    }

    /**
     * The end of a day.
     *
     * @param string $value YYYY-MM-DD
     * @return int|null null if it is not valid
     */
    private static function date(string $value): ?int {
        if ($value === '') {
            return 0;
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $part) || !checkdate((int)$part[2], (int)$part[3], (int)$part[1])) {
            return null;
        }
        return profiles::end_of_day(make_timestamp((int)$part[1], (int)$part[2], (int)$part[3]));
    }

    /**
     * Saves all agreements. Cron applies them.
     *
     * @return int number of students
     */
    public function save(): int {
        if ($this->errors) {
            throw new \coding_exception('A list with errors cannot be saved');
        }
        foreach ($this->agreements as $agreement) {
            profiles::save(...[...$agreement, true]);
        }
        return count($this->agreements);
    }
}
