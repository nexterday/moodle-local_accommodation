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
 * Shows students their own times.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_accommodation\local\overview;
use local_accommodation\local\profiles;

require_once('../../config.php');

require_login(null, false);
if (!profiles::can_see_own()) {
    throw new moodle_exception('accessdenied', 'admin');
}
$profile = isguestuser() ? null : profiles::get((int)$USER->id);
$PAGE->set_context(context_user::instance($USER->id));
$PAGE->set_url('/local/accommodation/mine.php');
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('mine', 'local_accommodation'));
$PAGE->set_heading(fullname($USER));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('mine', 'local_accommodation'));
echo $OUTPUT->render_from_template('local_accommodation/mine', [
    'forstudent' => true,
    'hasprofile' => (bool)$profile,
    'agreed' => $profile ? overview::agreed($profile) : [],
] + overview::activities((int)$USER->id, true));
echo $OUTPUT->footer();
