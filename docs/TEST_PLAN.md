# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Browser: ______

## Setup

A Moodle site from 4.5 to 5.3 with cron every minute. Moodle's own settings are enough, nothing has to be configured.

| Test data | |
|---|---|
| Sara Müller | in three courses, member of the group "Evening" in one of them |
| Tom O'Hara | in one course |
| Support office | a system role with `local/accommodation:manage`, `moodle/site:configview` and `moodle/user:viewalldetails` |
| Quiz "Midterm" | 60 minutes, open tomorrow from 9:00 to 11:00 |
| Quiz "Slot" | no limit, open tomorrow from 9:00 to 10:00 |
| Quiz "Practice" | no limit, open for two weeks |
| Assignment "Essay" | due in 7 days, cut-off in 9 days |
| Assignment "Old essay" | was due last week |

## Automatic tests

From the Moodle root:

```
vendor/bin/phpunit --testsuite local_accommodation_testsuite
vendor/bin/behat --config <behat.yml of the site> --tags @local_accommodation
```

## Short round

- [ ] TP-01 Open *Site administration > Users > Accounts > Accommodation Passport* and add Sara: 25% extra time, 2 extra days.
- [ ] TP-02 "Midterm" for Sara: 75 minutes, closes at 11:15.
- [ ] TP-03 "Slot" for Sara: closes at 10:15.
- [ ] TP-04 "Practice" has no exception.
- [ ] TP-05 "Essay" for Sara: due in 9 days, cut-off in 11 days. "Old essay" is unchanged.
- [ ] TP-06 As Sara, open *Profile > My extra time*. The same times are listed.
- [ ] TP-07 As a teacher, open the user overrides of "Midterm": the time is there, no reason.
- [ ] TP-08 As a teacher, open the address of the passport list. No access.
- [ ] TP-09 *Download as proof (CSV)* opens in a spreadsheet with the letter ü intact.
- [ ] TP-10 *End passport*. The exceptions are gone, "Old essay" is still unchanged.

## Following changes

- [ ] TP-20 The teacher moves "Midterm" by a day and gives it 90 minutes. After cron: 113 minutes for Sara, on the new day.
- [ ] TP-21 A new quiz with a time limit gets its exception without any action.
- [ ] TP-22 Enrol Sara in a fourth course. Its quizzes follow after cron.
- [ ] TP-23 The group "Evening" gets its own closing time. Sara's time is added to that of the group.
- [ ] TP-24 Reset a course with new dates. The exceptions match the new dates.
- [ ] TP-25 Raise the agreement to 50% while Sara is in an attempt: the timer has more time after the next page. Lower it to 10%: nothing
  changes until the attempt is finished, and the passport says so.

## Decisions of people

- [ ] TP-30 The teacher gives Sara 65 minutes in "Midterm". The passport leaves it, and the support office sees *Set by hand, gives less
  than agreed*.
- [ ] TP-31 *Use the passport here* sets 75 minutes. A password and the number of attempts in the exception stay.
- [ ] TP-32 The teacher deletes the exception. It does not come back, and *Please check* names it.
- [ ] TP-33 The teacher grants an extension in "Essay". The passport does not overwrite it.

## Lists

- [ ] TP-40 Upload two correct lines: two passports.
- [ ] TP-41 A list with an unknown user in line 3 saves nothing and names the line.
- [ ] TP-42 The same list saved by a spreadsheet in an old Windows encoding is refused with a hint, or read correctly.
- [ ] TP-43 The date `31.07.2027` is refused with the expected form.

## Real test

1. Restore 10 courses of a past semester with at least 40 quizzes and assignments. 300 students.
2. Upload a list with 30 students, each with an own percentage. Wait for cron.
3. For five of them, calculate every time by hand and compare it with what Moodle shows the student.
4. Teachers change 10 dates, add 3 activities and edit 2 exceptions by hand.
5. Two of the students take a timed quiz and use the additional time.
6. Pass: every time is right or named under *Please check*, and no exception made by a person has changed.

## Figures

Version 0.1.1, Moodle 5.3 with PostgreSQL: 13 comparisons of quizzes and assignments with times calculated by hand, no difference.
They included a changed limit, a group with its own time, an exception set by a teacher and a passport that ended.

## Tracing a problem

- The times do not follow: run the ad hoc task `\local_accommodation\task\apply` and read its output. The scheduled task *Check
  accommodation passports* repairs what was missed.
- *Moodle did not accept the new times*: the dates of the activity contradict each other, for example a due date after the cut-off.
- The table `local_accommodation_applied` shows what the passport has set last.
- In a report, describe the times of the activity, of the group and of the student. Leave out the name and the reason.
