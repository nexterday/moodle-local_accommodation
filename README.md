<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Accommodation Passport

Extra time for students in Moodle, entered once and kept right in every course.

Some students have a right to extra time, for example because of dyslexia, an illness or a disability. In Moodle, somebody has to
add this by hand to every quiz and every assignment. A student with 5 courses and 8 activities in each needs 40 entries. When a
teacher later moves a date, some of them are wrong, and often nobody notices before the exam.

With this plugin, the support office enters the agreement once. The plugin then sets the times in all courses of the student, and
corrects them when something changes.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/figure-1-dark.svg"><img src="docs/images/figure-1-light.svg" width="100%" alt="Figure 1. One agreement for Sara, 25 percent extra time and 2 extra days, gives three results. A quiz of 60 minutes becomes 75 minutes, a quiz of 40 minutes becomes 50 minutes, and an assignment due on 12 May is due on 14 May."></picture>

*Figure 1. One entry gives the right time in every course. Extra time is rounded up to a full minute. The data are an example.*

> [!IMPORTANT]
> This is an early release (alpha). Try it on a test site first, and check the times before important exams.

## Design

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-design-dark.svg"><img src="docs/images/table-design-light.svg" width="100%" alt="Use Moodle's own exceptions: Quiz, calendar and timeline work as usual. Cost: Teachers can see that a student has other times. Never change an exception made by a person: Teachers keep the last word. Cost: It may give less than agreed; the office sees a notice. Do not store a reason: Teachers need the times, not the cause. Cost: The office must record it elsewhere. Leave finished activities alone: Work handed in on time must not become late. Cost: A late agreement does not change the past."></picture>

New activities, changed dates, group changes and late enrolments are followed too. The [exact rules](docs/reference.md#the-rules)
are short.

## Scope

- Quizzes and assignments are covered. Lessons, forums, workshops and activities of other plugins are not.
- A quiz without a time limit gets extra time only if it is open for one day at most.
- The plugin does not decide who gets extra time, and it does not replace legal duties.
- **Correct answers can become visible too early.** Moodle can show them when a quiz closes, but a student with extra time may still be
  working. For exams, show answers only after everybody has finished.

Extra time alone can say something about a person's health. Decide with your data protection officer who gets access.

## Evidence

Version 0.1.1 passes 31 unit tests and 5 browser scenarios on Moodle 4.5, 5.0 and 5.3. On a running site, 13 times were compared with
a calculation by hand, without a difference.

Not tested: a whole exam period with real students, and MySQL. The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Operation

1. Install a [release](https://github.com/nexterday/moodle-local_accommodation/releases) under *Site administration > Plugins >
   Install plugins*.
2. Open *Site administration > Users > Accounts > Accommodation Passport*.
3. Add a student, or [upload a list](docs/reference.md#upload-a-list).

Moodle's background tasks (cron) must be running. Students find their own times under *Profile > My extra time*. If the plugin is
removed, the times it has set stay.

Further reading: [reference, access rights and screenshots](docs/reference.md), [changes](CHANGELOG.md), [support](SUPPORT.md),
[contributing](CONTRIBUTING.md), [security policy](SECURITY.md).

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-local_accommodation/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_accommodation/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-local_accommodation?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_accommodation/releases) | 4.5 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Provided without warranty. Use at your own risk.
