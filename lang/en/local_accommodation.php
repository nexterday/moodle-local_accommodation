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
 * English strings.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accommodation:manage'] = 'Manage accommodation passports';
$string['activity'] = 'Activity';
$string['add'] = 'Add a student';
$string['agreedday'] = '{$a} extra day for assignments';
$string['agreeddays'] = '{$a} extra days for assignments';
$string['agreedended'] = 'Ended on {$a}';
$string['agreedtime'] = '{$a}% extra time';
$string['agreeduntil'] = 'Until {$a}';
$string['allgood'] = 'All set';
$string['alreadyhasone'] = 'This student already has a passport. Please open it in the list and choose Change.';
$string['attention'] = '{$a} to check';
$string['attentionheading'] = 'Please check';
$string['attentionintro'] = 'Somebody made a decision by hand here. The passport never changes that, so please have a look.';
$string['change'] = 'Change';
$string['choosestudent'] = 'Search by name';
$string['current'] = 'This student';
$string['emptyheading'] = 'Enter it once. It applies everywhere.';
$string['emptytext'] = 'Record the extra time that was agreed with a student. Every quiz and assignment in all of their courses follows, including those that teachers add later.';
$string['end'] = 'End passport';
$string['endconfirm'] = 'The times set by the passport are taken back. Exceptions made by teachers stay, and so does everything that is already over.';
$string['ended'] = 'The passport has ended.';
$string['eventprofilechanged'] = 'Accommodation passport changed';
$string['export'] = 'Download as proof (CSV)';
$string['export_activity'] = 'Activity';
$string['export_course'] = 'Course';
$string['export_current'] = 'This student';
$string['export_normal'] = 'Everybody else';
$string['export_since'] = 'Since';
$string['export_status'] = 'Status';
$string['export_time'] = 'Time';
$string['extradays'] = 'Extra days for assignments';
$string['extradays_help'] = 'The due date and the cut-off date of every assignment move by this number of days.';
$string['extratime'] = 'Extra time';
$string['extratime_help'] = 'Applies to every quiz and assignment with a time limit. The closing time of a quiz moves too, so that a late start costs nothing. A quiz without a time limit that is open for one day at most gets a longer opening time.';
$string['extratimeoption'] = '{$a->percent}% (60 minutes become {$a->minutes})';
$string['insteadof'] = 'instead of {$a}';
$string['intro'] = 'Extra time that was agreed with a student, applied in all of their courses.';
$string['mine'] = 'My extra time';
$string['minecheck'] = 'Please ask your support office';
$string['minechecktext'] = 'In these activities the times were set by hand and may be shorter than agreed.';
$string['minenone'] = 'No extra time is recorded for you. If you think it should be, please ask your support office.';
$string['nolimit'] = 'No limit';
$string['noreason'] = 'The reason is not recorded. Teachers see the times, never why.';
$string['normal'] = 'Everybody else';
$string['notfound'] = 'No student with this name has a passport.';
$string['nothing'] = 'There is no quiz or assignment where this makes a difference yet. New ones are included automatically.';
$string['nothingagreed'] = 'Choose extra time, extra days or both.';
$string['pluginname'] = 'Accommodation Passport';
$string['privacy:applied'] = 'What the passport did for a student in each activity.';
$string['privacy:cmid'] = 'The activity.';
$string['privacy:entered'] = 'Agreements you entered or changed last';
$string['privacy:extradays'] = 'Extra days for assignments.';
$string['privacy:extratime'] = 'Extra time in percent.';
$string['privacy:profile'] = 'What was agreed with a student. The reason is not stored.';
$string['privacy:status'] = 'Whether the passport applies.';
$string['privacy:timeend'] = 'When the agreement ends.';
$string['privacy:timemodified'] = 'When this last changed.';
$string['privacy:userid'] = 'The student.';
$string['privacy:usermodified'] = 'Who last changed the agreement.';
$string['privacy:written'] = 'The times the passport set.';
$string['saveandapply'] = 'Save and apply';
$string['saved'] = 'Saved and applied in all courses.';
$string['searchstudents'] = 'Search students';
$string['status_applied'] = 'Applied';
$string['status_failed'] = 'Moodle did not accept the new times. Please check the dates of this activity.';
$string['status_manual'] = 'Set by hand, gives at least as much';
$string['status_manualless'] = 'Set by hand, gives less than agreed.';
$string['status_removed'] = 'Deleted by hand, so the agreed time is missing.';
$string['status_waiting'] = 'Changes after the running attempt';
$string['student'] = 'Student';
$string['takeover'] = 'Use the passport here';
$string['takeoverconfirm'] = 'This replaces the times that were set by hand for this student. Extra attempts and passwords stay.';
$string['takeoverdone'] = 'The passport applies here now.';
$string['takeoverrefused'] = 'Nothing was changed. The activity may be over, an attempt may be running, or a teacher granted an extension there. Please change the times in the activity itself.';
$string['taskcheck'] = 'Check accommodation passports';
$string['time_cutoffdate'] = 'Cut-off';
$string['time_duedate'] = 'Due';
$string['time_timeclose'] = 'Closes';
$string['time_timelimit'] = 'Time limit';
$string['timeend'] = 'Valid until';
$string['timeend_help'] = 'After this day the times go back to normal by themselves. Leave it off if the agreement has no end.';
$string['upload'] = 'Upload a list';
$string['uploadcolumns'] = 'The first line needs one of the columns username, email or idnumber, and extratime or extradays.';
$string['uploaddate'] = 'Line {$a->line}: the date for {$a->student} must look like 2027-07-31.';
$string['uploaded'] = '{$a} passports saved. They are applied within a few minutes.';
$string['uploadencoding'] = 'The letters of this file cannot be read. Save it as "CSV UTF-8" and upload it again.';
$string['uploaderrors'] = 'Nothing was saved. Please correct the list and upload it again.';
$string['uploadexample'] = 'Example';
$string['uploadformat'] = 'A CSV file with one line per student. An agreement that already exists is replaced. Do not include reasons or diagnoses.';
$string['uploadnumber'] = 'Line {$a->line}: the extra time or the extra days for {$a->student} are not valid.';
$string['uploadtwice'] = 'Line {$a->line}: {$a->student} is in the list twice.';
$string['uploadunknown'] = 'Line {$a->line}: no student, or more than one, was found for "{$a->student}".';
$string['you'] = 'You';
