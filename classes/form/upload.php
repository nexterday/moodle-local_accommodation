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

namespace local_accommodation\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * A list of agreements.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload extends \moodleform {
    #[\Override]
    protected function definition(): void {
        $mform = $this->_form;
        $mform->addElement('static', 'format', '', get_string('uploadformat', 'local_accommodation'));
        $mform->addElement('static', 'example', get_string('uploadexample', 'local_accommodation'), \html_writer::tag(
            'pre',
            "username,extratime,extradays,until\nsara,25,2,2027-07-31\ntom,50,0,",
            ['class' => 'mb-0']
        ));
        $mform->addElement('filepicker', 'list', get_string('file'), null, ['accepted_types' => ['.csv']]);
        $mform->addRule('list', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string('saveandapply', 'local_accommodation'));
    }
}
