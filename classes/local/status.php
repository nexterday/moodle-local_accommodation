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
 * What the passport did in an activity.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class status {
    /** @var string The passport wrote the exception of the student. */
    public const APPLIED = 'applied';

    /** @var string A less generous exception waits until the running attempt is finished. */
    public const WAITING = 'waiting';

    /** @var string A person decided, and the student gets at least what was agreed. */
    public const MANUAL = 'manual';

    /** @var string A person decided, and the student gets less than agreed. */
    public const MANUALLESS = 'manualless';

    /** @var string A person deleted the exception of the passport. */
    public const REMOVED = 'removed';

    /** @var string Moodle refused the exception. */
    public const FAILED = 'failed';

    /** @var string[] What somebody has to look at. */
    public const ATTENTION = [self::MANUALLESS, self::REMOVED, self::FAILED];
}
