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
 * Uploads a list of agreements.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_accommodation\local\upload;

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_accommodation');
$index = new moodle_url('/local/accommodation/index.php');
$PAGE->set_url('/local/accommodation/upload.php');

$form = new \local_accommodation\form\upload();
if ($form->is_cancelled()) {
    redirect($index);
}
$errors = [];
if ($form->get_data()) {
    $upload = new upload($form->get_file_content('list'));
    $errors = $upload->errors;
    if (!$errors) {
        $message = get_string('uploaded', 'local_accommodation', $upload->save());
        redirect($index, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('upload', 'local_accommodation'));
if ($errors) {
    $text = get_string('uploaderrors', 'local_accommodation') . html_writer::alist(array_map('s', array_slice($errors, 0, 50)));
    echo $OUTPUT->notification($text, \core\output\notification::NOTIFY_ERROR, false);
}
$form->display();
echo $OUTPUT->footer();
