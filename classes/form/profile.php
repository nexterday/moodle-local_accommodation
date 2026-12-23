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

use local_accommodation\local\profiles;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The agreement with a student.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profile extends \moodleform {
    /** @var int[] Usual agreements in percent. */
    private const PERCENT = [0, 10, 15, 20, 25, 30, 33, 40, 50, 75, 100, 150, 200];

    /** @var int[] Usual agreements in days. */
    private const DAYS = [0, 1, 2, 3, 4, 5, 6, 7, 10, 14, 21, 28];

    #[\Override]
    protected function definition(): void {
        $mform = $this->_form;
        $component = 'local_accommodation';
        $profile = $this->_customdata['profile'];
        if ($profile) {
            $mform->addElement('hidden', 'userid');
        } else {
            $mform->addElement('autocomplete', 'userid', get_string('student', $component), [], [
                'ajax' => 'core_user/form_user_selector',
                'noselectionstring' => get_string('choosestudent', $component),
                'valuehtmlcallback' => fn($userid): string => fullname(\core_user::get_user($userid, '*', MUST_EXIST)),
            ]);
            $mform->addRule('userid', null, 'required', null, 'client');
        }
        $mform->setType('userid', PARAM_INT);

        $options = [];
        foreach (self::choices(self::PERCENT, (int)($profile->extratime ?? 0)) as $value) {
            $example = (object)['percent' => $value, 'minutes' => 60 + (int)ceil(60 * $value / 100)];
            $options[$value] = $value ? get_string('extratimeoption', $component, $example) : get_string('none');
        }
        $mform->addElement('select', 'extratime', get_string('extratime', $component), $options);
        $mform->setDefault('extratime', 25);
        $mform->addHelpButton('extratime', 'extratime', $component);

        $options = [];
        foreach (self::choices(self::DAYS, (int)($profile->extradays ?? 0)) as $value) {
            $options[$value] = $value ? get_string($value === 1 ? 'numday' : 'numdays', 'core', $value) : get_string('none');
        }
        $mform->addElement('select', 'extradays', get_string('extradays', $component), $options);
        $mform->addHelpButton('extradays', 'extradays', $component);

        $mform->addElement('date_selector', 'timeend', get_string('timeend', $component), ['optional' => true]);
        $mform->addHelpButton('timeend', 'timeend', $component);
        $mform->addElement('static', 'privacy', '', get_string('noreason', $component));
        $this->add_action_buttons(true, get_string('saveandapply', $component));
    }

    /**
     * The usual choices and the one that is already set.
     *
     * @param int[] $usual
     * @param int $current
     * @return int[]
     */
    private static function choices(array $usual, int $current): array {
        $choices = array_unique([...$usual, $current]);
        sort($choices);
        return $choices;
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (empty($data['userid']) || !\core_user::is_real_user($data['userid'], true)) {
            $errors['userid'] = get_string('required');
        }
        if (!$this->_customdata['profile'] && !empty($data['userid']) && profiles::get((int)$data['userid'])) {
            $errors['userid'] = get_string('alreadyhasone', 'local_accommodation');
        }
        if (!$data['extratime'] && !$data['extradays']) {
            $errors['extratime'] = get_string('nothingagreed', 'local_accommodation');
        }
        return $errors;
    }
}
