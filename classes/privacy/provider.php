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

namespace local_accommodation\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_accommodation\local\activity\base;

/**
 * Privacy. Agreements are health-related, so everything about a student can be exported and deleted.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $fields = ['userid', 'extratime', 'extradays', 'timeend', 'usermodified', 'timemodified'];
        $collection->add_database_table(
            'local_accommodation_profile',
            array_combine($fields, array_map(fn(string $field): string => "privacy:$field", $fields)),
            'privacy:profile'
        );
        $fields = ['userid', 'cmid', 'status', 'written', 'timemodified'];
        $collection->add_database_table(
            'local_accommodation_applied',
            array_combine($fields, array_map(fn(string $field): string => "privacy:$field", $fields)),
            'privacy:applied'
        );
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $list = new contextlist();
        $isknown = $DB->record_exists('local_accommodation_profile', ['userid' => $userid])
            || $DB->record_exists('local_accommodation_profile', ['usermodified' => $userid])
            || $DB->record_exists('local_accommodation_applied', ['userid' => $userid]);
        if ($isknown) {
            $list->add_system_context();
        }
        return $list;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context()->contextlevel == CONTEXT_SYSTEM) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_accommodation_profile}', []);
            $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_accommodation_profile}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_accommodation_applied}', []);
        }
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_SYSTEM) {
                continue;
            }
            $profile = $DB->get_record('local_accommodation_profile', ['userid' => $userid], 'extratime, extradays, timeend');
            if ($profile) {
                $profile->timeend = $profile->timeend ? transform::date($profile->timeend) : null;
            }
            $applied = array_filter(
                $DB->get_records('local_accommodation_applied', ['userid' => $userid], 'cmid', 'cmid, status, written'),
                fn($row): bool => (bool)base::create((int)$row->cmid)?->is_visible_to($userid)
            );
            // Dates only: the agreements belong to other people.
            $entered = $DB->get_fieldset_select('local_accommodation_profile', 'timemodified', 'usermodified = ?', [$userid]);
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_accommodation')],
                (object)[
                    'agreement' => $profile ?: null,
                    'activities' => array_values($applied),
                    get_string('privacy:entered', 'local_accommodation') => array_map([transform::class, 'datetime'], $entered),
                ]
            );
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->delete_records('local_accommodation_profile');
            $DB->delete_records('local_accommodation_applied');
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                self::delete_users([$contextlist->get_user()->id]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context()->contextlevel == CONTEXT_SYSTEM) {
            self::delete_users($userlist->get_userids());
        }
    }

    /**
     * Deletes everything about some users.
     *
     * @param int[] $userids
     */
    private static function delete_users(array $userids): void {
        global $DB;
        foreach ($userids as $userid) {
            $DB->set_field('local_accommodation_profile', 'usermodified', 0, ['usermodified' => $userid]);
        }
        $DB->delete_records_list('local_accommodation_profile', 'userid', $userids);
        $DB->delete_records_list('local_accommodation_applied', 'userid', $userids);
    }
}
