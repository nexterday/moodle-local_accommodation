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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_accommodation\local\profiles;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(provider::class)]
/**
 * Privacy.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_accommodation\privacy\provider
 * @covers     \local_accommodation\event\profile_changed
 */
final class provider_test extends provider_testcase {
    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = \context_system::instance();
        [$first, $second] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        global $USER;
        profiles::save((int)$first->id, 25, 2);
        profiles::save((int)$second->id, 50, 0);

        $this->assertEquals([$context->id], provider::get_contexts_for_userid((int)$first->id)->get_contextids());
        $userlist = new userlist($context, 'local_accommodation');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$first->id, $second->id, $USER->id], $userlist->get_userids());

        provider::export_user_data(new approved_contextlist($first, 'local_accommodation', [$context->id]));
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_accommodation')]);
        $this->assertEquals(25, $data->agreement->extratime);

        provider::delete_data_for_user(new approved_contextlist($first, 'local_accommodation', [$context->id]));
        provider::export_user_data(new approved_contextlist($USER, 'local_accommodation', [$context->id]));
        provider::delete_data_for_user(new approved_contextlist($USER, 'local_accommodation', [$context->id]));
        $this->assertEquals(0, $DB->get_field('local_accommodation_profile', 'usermodified', ['userid' => $second->id]));
        $this->assertEquals([$second->id], $DB->get_fieldset_select('local_accommodation_profile', 'userid', ''));
        provider::delete_data_for_users(new approved_userlist($context, 'local_accommodation', [$second->id]));
        $this->assertSame(0, $DB->count_records('local_accommodation_profile'));
    }

    public function test_the_log_says_nothing_about_the_agreement(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $sink = $this->redirectEvents();
        profiles::save((int)$user->id, 37, 0);
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertStringNotContainsString('37', json_encode($events[0]->other) . $events[0]->get_name());
        $this->assertEquals(\context_system::instance(), $events[0]->get_context());
    }
}
