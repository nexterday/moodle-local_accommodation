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
 * What the passport of a student does.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_accommodation\local\overview;
use local_accommodation\local\profiles;
use local_accommodation\local\sync;

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$userid = required_param('userid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
admin_externalpage_setup('local_accommodation');
$url = new moodle_url('/local/accommodation/view.php', ['userid' => $userid]);
$index = new moodle_url('/local/accommodation/index.php');
$PAGE->set_url($url);
$user = core_user::get_user($userid, '*', MUST_EXIST);
$profile = profiles::get($userid);

if ($action !== '' && data_submitted()) {
    require_sesskey();
    if ($action === 'end') {
        profiles::delete($userid);
        redirect($index, get_string('ended', 'local_accommodation'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    if ($action === 'takeover') {
        $isdone = sync::take_over(required_param('cmid', PARAM_INT), $userid);
        redirect(
            $url,
            get_string($isdone ? 'takeoverdone' : 'takeoverrefused', 'local_accommodation'),
            null,
            $isdone ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING
        );
    }
}
if (!$profile) {
    redirect($index);
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_accommodation/view', [
    'name' => fullname($user),
    'picture' => $OUTPUT->user_picture($user, ['size' => 64, 'link' => false, 'alttext' => false]),
    'agreed' => overview::agreed($profile),
    'action' => $url->out(false),
    'sesskey' => sesskey(),
    'edit' => (new moodle_url('/local/accommodation/edit.php', ['userid' => $userid]))->out(false),
    'export' => (new moodle_url('/local/accommodation/export.php', ['userid' => $userid]))->out(false),
    'back' => $index->out(false),
] + overview::activities($userid));
echo $OUTPUT->footer();
