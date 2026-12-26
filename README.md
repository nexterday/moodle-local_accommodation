<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Accommodation Passport for Moodle

[![Moodle Plugin CI](https://github.com/Nexterday/moodle-local_accommodation/actions/workflows/ci.yml/badge.svg)](https://github.com/Nexterday/moodle-local_accommodation/actions/workflows/ci.yml)
[![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)](https://moodle.org)
[![License: GPL v3+](https://img.shields.io/badge/License-GPL%20v3%2B-blue)](LICENSE)

**Enter a student's extra time once. It is right in every quiz and assignment, in every course, all year.**

![The passport of a student: what was agreed, what needs a look, and the times in every course](docs/screenshots/passport.png)

## The problem

Many students have a right to extra time, for example because of dyslexia, an illness or a disability. Moodle can
give it to them, but only one activity at a time. Somebody has to open every quiz and every assignment, in every
course, and add an exception by hand. For a student with 5 courses and 8 activities in each, that is 40 exceptions.

Then a teacher moves a date, adds a quiz or puts the student in another group, and the exceptions are wrong or
missing. Usually nobody notices until the student is sitting in the exam.

## What the passport does

The support office enters once: *25% extra time, 2 extra days for assignments*. From then on:

- **Every quiz and assignment follows**, in all courses of the student, including those that teachers add next month.
- **Changes are followed too:** new dates, new time limits, group changes, late enrolments, course resets.
- **Teachers keep the last word.** An exception made or edited by a person is never changed. If it gives the student
  less than agreed, the support office sees that and can decide.
- **The reason stays private.** There is no field for it. Teachers see the times, never why.
- **There is proof.** For every student you can download which times applied where, and since when.

It uses Moodle's own exceptions (user overrides), so quizzes, the calendar and the timeline work as they always do.
If you uninstall the plugin, the times that were set stay.

## What makes it different

The other tools make it faster to create exceptions. **The passport makes sure they stay right.**

| | Accommodation Passport | Moodle itself | [Accommodation Manager][am] | [Course Quiz Overrides][cq] | [Activity overrides][ao] | [Automatic extension][ae] |
|---|---|---|---|---|---|---|
| Enter it once for **all courses** | **Yes** | No | No, per course | No, per course | No, per activity | No, per request |
| Quizzes | **Yes** | Yes, one by one | Yes | Yes | Through a web service | No |
| Assignments | **Yes** | Yes, one by one | No | No | Through a web service | Yes |
| New activities get it by themselves | **Yes** | No | No, sync by hand | No | No | No |
| Follows changed dates and limits | **Yes** | No | No, sync by hand | No | No | No |
| Shows where a student gets **less than agreed** | **Yes** | No | No | No | No | No |
| Extra attempts | No | Yes | Yes | No | Through a web service | No |
| Forums and workshops | No | No | No | No | Yes | No |
| Students can ask for more time themselves | No | No | No | No | No | Yes |

[am]: https://github.com/YorkUITInnovation/moodle-local_accommodationmanager
[cq]: https://github.com/wilenius/moodle-local_course_overrides
[ao]: https://github.com/didactika/moodle-local_modoverrides
[ae]: https://github.com/catalyst/moodle-assignsubmission_automaticextension

Taken from the public documentation of these plugins in December 2026. Please open an issue if something is wrong or
has changed. They solve different problems well, and you can use them next to the passport: it treats what they create
like any other decision of a person and leaves it alone.

## How it looks

| Everybody at a glance | One short form |
|---|---|
| ![List of students with their agreements](docs/screenshots/students.png) | ![Form with student, extra time, extra days and end date](docs/screenshots/form.png) |
| **What students see** | **In dark mode** |
| ![The own times of a student](docs/screenshots/student.png) | ![The passport in dark mode](docs/screenshots/dark.png) |

All people and courses in the pictures are made up.

## The rules

| Activity | What changes |
|---|---|
| Quiz with a time limit | The limit grows by the percentage, rounded up to a full minute. The closing time moves by the same amount, so a late start costs nothing. |
| Quiz without a limit, open for one day at most | Counts as an exam slot: it closes later by the percentage. |
| Quiz without a limit, open for longer | Nothing. There is time enough for everybody. |
| Assignment | The due date and the cut-off date move by the extra days. A time limit grows by the percentage. |

- If the student's group has its own times, the extra time is added to those.
- What is already over is never changed, or work that was handed in on time could become late.
- More time counts at once, even during a running attempt. Less time waits until the attempt is finished.
- When the agreement ends, the times go back to normal by themselves.

## Installation

Moodle 4.5 or later is required.

1. Download the zip from the [releases](https://github.com/Nexterday/moodle-local_accommodation/releases) and install it under
   *Site administration > Plugins > Install plugins*, or copy the folder to `local/accommodation`
   (`public/local/accommodation` on Moodle 5.1 and later).
2. Open *Site administration > Users > Accounts > Accommodation Passport*.
3. Add a student, or upload a list. Cron must be running, as for every Moodle site.

### Upload a list

```csv
username,extratime,extradays,until
sara,25,2,2027-07-31
tom,50,0,
```

Instead of `username` you can use `email` or `idnumber`. If one line is wrong, nothing is saved, and you see which
line it is. A student who already has a passport gets the new values.

## Who can do what

| | |
|---|---|
| Support office | Needs `local/accommodation:manage` in the system context. Managers have it. For others, create a system role with this capability, `moodle/site:configview` (to find the page) and `moodle/user:viewalldetails` (to search for students). |
| Teachers | See the exceptions in their quizzes and assignments, as always. They cannot open the passport. |
| Students | See their own times under *Profile > My extra time*. |

## Privacy

The plugin stores the percentage, the days, the end date, who entered them, and what was applied where. It does not
store or ask for a reason. But extra time alone can already say something about a person's health. Decide with your data
protection officer who gets access. Export and deletion through Moodle's privacy tools are supported. The log only
says *that* a passport was changed, not what it says. If you delete only the data of this plugin, the times it has set stay in
the quizzes and assignments. To take them back, end the passport first.

## Quality

| What | How much (version 0.1.1) |
| --- | --- |
| Unit tests | 31 tests with up to 161 checks, on Moodle 4.5 with MariaDB, 5.0 and 5.3 with PostgreSQL |
| Browser tests | 5 scenarios with 80 steps in Chrome, on Moodle 4.5, 5.0 and 5.3 |
| Trial on a running site | 13 times compared with a calculation by hand, no difference |

Not tested: a whole exam period with real students, MySQL. These numbers do not replace a trial on your own site. The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Please know before you use it

- **This is an early release (alpha).** Try it on a test site first, and check the times before important exams.
- It covers quizzes and assignments. Lessons, forums, workshops and activities from other plugins are not covered.
- It does not decide who gets extra time, and it does not replace your legal duties.
- An exception for quizzes or assignments made by a person always wins, even if it gives less. Look at *Please check*.
- **Correct answers can become visible too early.** Moodle shows them "after the quiz is closed", and it closes later for
  a student with extra time. Others could then see the answers while that student is still working. This is the same with
  exceptions made by hand. For exams, show the answers only after everybody has finished.
- The course log names the person whose action led to an update, for example a teacher who moved a date.
- If you restore a course together with its users, the copied exceptions count as made by a person.
- Teachers can see that a student has different times. Moodle shows them the exceptions.

Use at your own risk.

## Help and contributing

Questions: [SUPPORT.md](SUPPORT.md). Security: [SECURITY.md](SECURITY.md). Code: [CONTRIBUTING.md](CONTRIBUTING.md).
Changes: [CHANGELOG.md](CHANGELOG.md).

## License

2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
