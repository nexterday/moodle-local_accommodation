<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Accommodation Passport

Extra time for students in Moodle, entered once and kept right in every course.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="Sara has a right to extra time. By hand, 5 courses with 8 activities each need 40 entries, and some go wrong. With this plugin the office enters 25 percent more time and 2 more days once, and all 40 activities follow."></picture>

Some students have a right to extra time, for example because of dyslexia, an illness or a disability. In Moodle, somebody has to add
this by hand to every quiz and every assignment. With this plugin, the support office enters the agreement once, and the plugin sets the
times in all courses of the student. Teachers see them as usual exceptions in their activities.

> [!IMPORTANT]
> This is an early release (alpha). Try it on a test site first, and check the times before important exams.

## Four things that happen in a term

Sara has a right to 25% more time. A grey bar is the time everybody has, the coloured end is her extra time. Name and numbers are examples.

### Sara joins a course late

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-1-dark.svg"><img src="docs/images/scene-1-light.svg" width="100%" alt="Three steps. Sara joins a course with quizzes of 60, 40 and 20 minutes. The plugin adds a quarter, so she has 75, 50 and 25 minutes. The teacher adds a fourth quiz of 30 minutes, and Sara has 38 minutes there."></picture>

**Office and teacher:** nothing to do. Extra time is rounded up to a full minute.

### A teacher changes the exam

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-2-dark.svg"><img src="docs/images/scene-2-light.svg" width="100%" alt="Three steps. The quiz takes 60 minutes, and Sara has 75. The teacher gives everybody 90 minutes, so 75 would now be too short. The plugin sets 113 minutes for Sara."></picture>

**Teacher:** changes only the quiz. The same happens when a date moves or a group gets its own times.

### A teacher sets another time by hand

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-3-dark.svg"><img src="docs/images/scene-3-light.svg" width="100%" alt="Three steps. A teacher gives Sara 65 minutes by hand, although 75 were agreed. The plugin changes nothing and shows the support office a notice: less than agreed. The office talks to the teacher or uses the agreed 75 minutes with one click."></picture>

**Office:** looks at *Please check* and talks to the teacher. The button *Use the passport here* sets the agreed time. Without it, an exception
made by a person is never changed.

### The agreement was entered wrong, and the exam is running

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-4-dark.svg"><img src="docs/images/scene-4-light.svg" width="100%" alt="Three steps. Sara is in minute 30 of an exam with 75 minutes. The office corrects the agreement from 25 to 50 percent. Sara now has 90 minutes in the same attempt."></picture>

**Office:** corrects the entry. More time counts at once. Less time waits until the attempt is finished.

## What teachers and students see

- **Teachers** see that a student has other times, but not why. The plugin never asks for a reason.
- **Students** find their own times under *Profile > My extra time*.
- **When the agreement ends,** the times go back to normal by themselves. What is already over stays as it was.

Extra time alone can say something about a person's health. Decide with your data protection officer who gets access.

## What it does not do

- Quizzes and assignments are covered. Lessons, forums, workshops and activities of other plugins are not.
- A quiz without a time limit gets extra time only if it is open for one day at most.
- The plugin does not decide who gets extra time, and it does not replace legal duties.
- **Correct answers can become visible too early.** Moodle can show them when a quiz closes, but a student with extra time may still be
  working. For exams, show answers only after everybody has finished.

## Set it up

1. Install a [release](https://github.com/nexterday/moodle-local_accommodation/releases) under *Site administration > Plugins >
   Install plugins*.
2. Open *Site administration > Users > Accounts > Accommodation Passport*.
3. Add a student, or [upload a list](docs/reference.md#upload-a-list).
4. Open the page of the student. It lists the times in every course. Compare a few of them before the first exam.

Moodle's background tasks (cron) must be running. If the plugin is removed, the times it has set stay.

## Evidence

Version 0.1.1 passes 31 unit tests and 5 browser scenarios on Moodle 4.5, 5.0 and 5.3. On a running site, 13 times were compared with
a calculation by hand, without a difference.

Not tested: a whole exam period with real students, and MySQL. The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Read more

| You want to | Page |
|:--|:--|
| Know the exact rules | [Rules](docs/reference.md#the-rules), [design](docs/reference.md#design) |
| Enter many students at once | [Upload a list](docs/reference.md#upload-a-list) |
| Give the office access | [Who can do what](docs/reference.md#who-can-do-what) |
| See the pages | [Screenshots](docs/reference.md#screenshots) |
| Compare it with other tools | [Comparison](docs/reference.md#comparison-with-other-tools) |
| Get help, or join the work | [Support](SUPPORT.md), [contributing](CONTRIBUTING.md), [changes](CHANGELOG.md), [security policy](SECURITY.md) |

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-local_accommodation/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_accommodation/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-local_accommodation?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_accommodation/releases) | 4.5 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Provided without warranty. Use at your own risk.
