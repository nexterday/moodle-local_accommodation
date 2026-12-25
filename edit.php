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
 * Creates or changes a passport.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_accommodation\local\profiles;

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$userid = optional_param('userid', 0, PARAM_INT);
admin_externalpage_setup('local_accommodation');
$PAGE->set_url('/local/accommodation/edit.php', $userid ? ['userid' => $userid] : []);

$profile = $userid ? profiles::get($userid) : null;
$form = new \local_accommodation\form\profile($PAGE->url->out(false), ['profile' => $profile]);
if ($profile) {
    $form->set_data($profile);
}
if ($form->is_cancelled()) {
    redirect($profile
        ? new moodle_url('/local/accommodation/view.php', ['userid' => $userid])
        : new moodle_url('/local/accommodation/index.php'));
}
$data = $form->get_data();
if ($data) {
    // The last day still counts.
    $timeend = $data->timeend ? profiles::end_of_day((int)$data->timeend) : 0;
    profiles::save((int)$data->userid, (int)$data->extratime, (int)$data->extradays, $timeend);
    redirect(
        new moodle_url('/local/accommodation/view.php', ['userid' => $data->userid]),
        get_string('saved', 'local_accommodation'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading($profile ? fullname(core_user::get_user($userid)) : get_string('add', 'local_accommodation'));
$form->display();
echo $OUTPUT->footer();
