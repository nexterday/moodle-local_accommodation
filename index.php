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
 * Students with a passport.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_accommodation\local\profiles;

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$search = trim(optional_param('search', '', PARAM_TEXT));
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 25;
admin_externalpage_setup('local_accommodation');
$url = new moodle_url('/local/accommodation/index.php', $search === '' ? [] : ['search' => $search]);
$total = profiles::count();
$found = $search === '' ? $total : profiles::count($search);

$students = [];
foreach (profiles::overview($search, $page, $perpage) as $row) {
    $students[] = [
        'name' => fullname($row),
        'picture' => $OUTPUT->user_picture($row, ['size' => 50, 'link' => false, 'alttext' => false]),
        'agreed' => \local_accommodation\local\overview::agreed($row),
        'attention' => (int)$row->attention,
        'url' => (new moodle_url('/local/accommodation/view.php', ['userid' => $row->id]))->out(false),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'local_accommodation'));
echo $OUTPUT->render_from_template('local_accommodation/index', [
    'any' => $total > 0,
    'cansearch' => $total > $perpage || $search !== '',
    'search' => $search,
    'searchurl' => (new moodle_url('/local/accommodation/index.php'))->out(false),
    'found' => $found > 0,
    'students' => $students,
    'upload' => (new moodle_url('/local/accommodation/upload.php'))->out(false),
    'add' => (new moodle_url('/local/accommodation/edit.php'))->out(false),
]);
echo $OUTPUT->paging_bar($found, $page, $perpage, $url);
echo $OUTPUT->footer();
