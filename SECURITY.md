<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Security

Please report security problems privately through GitHub's
[private vulnerability reporting](https://github.com/Nexterday/moodle-local_accommodation/security/advisories/new), not in public issues.

Only the latest release is supported with security fixes.

## Design notes

- All pages of the support office need `local/accommodation:manage` in the system context.
- Changes need a session key and a POST request.
- No reason for an agreement is stored. Events never contain what was agreed.
- Cells of the CSV download are protected against formulas.
