<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Contributing

Bug reports, ideas and pull requests are welcome. Please open an issue before you start on something larger.

- Follow the Moodle coding style. `moodle-plugin-ci phpcs --max-warnings 0` and `phpdoc` must pass.
- Add or update tests: `vendor/bin/phpunit --testsuite local_accommodation_testsuite` and `--tags=@local_accommodation`.
- A change to a time rule needs a test that compares with what Moodle itself calculates.
- An exception made by a person must never be changed. This rule is not up for discussion.
- Put every text for users in the language file, sorted alphabetically. Keep it short and plain.

What to try by hand is in the [test plan](docs/TEST_PLAN.md). Every fixed bug adds or changes a case there.

## Another activity type

Add a class to `classes/local/activity/` that extends `base`, and its name to `base::TYPES`. Add its override events to
`db/events.php`.

## Releases

Update [CHANGELOG.md](CHANGELOG.md) and `version.php` in the same pull request. When it is merged, the release
workflow creates the tag, the zip and the GitHub release.
