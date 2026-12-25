<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Changelog

## 0.1.1 - 2026-12-25

- A list that is not saved as UTF-8 is refused. Letters such as "Ü" were dropped before, so an ID number could match another student.
- The last day of a passport now ends at midnight in the time zone of the person who entered it, not in that of the server.
- A list can no longer give a passport to the guest user.
- The overview no longer fails with a negative page number in the address.

## 0.1.0

First public release, for testing.

- One passport per student: extra time in percent, extra days for assignments and an optional end date.
- Applied to every quiz and assignment in all courses, now and later.
- Follows changed dates, time limits, groups, enrolments and course resets.
- Exceptions made by people are never changed. Those that give less than agreed are shown.
- List upload, download as proof, and a page where students see their own times.
