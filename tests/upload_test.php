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

namespace local_accommodation;

use advanced_testcase;
use local_accommodation\local\overview;
use local_accommodation\local\profiles;
use local_accommodation\local\upload;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(upload::class)]
/**
 * Lists: upload and download.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_accommodation\local\upload
 * @covers     \local_accommodation\local\overview
 * @covers     \local_accommodation\task\apply
 */
final class upload_test extends advanced_testcase {
    public function test_upload(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $sara = $generator->create_user(['idnumber' => 'S1']);
        $tom = $generator->create_user(['idnumber' => 'S2']);
        $course = $generator->create_course();
        $generator->enrol_user($sara->id, $course->id, 'student');
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'timelimit' => HOURSECS]);

        $upload = new upload("IDnumber;extratime;extradays;until\nS1;25;2;2099-07-31\nS2;;3;\n");
        $this->assertSame([], $upload->errors);
        $this->assertSame(2, $upload->save());
        $this->assertSame('2099-07-31', userdate(profiles::get((int)$sara->id)->timeend, '%Y-%m-%d'));
        $this->assertEquals(0, profiles::get((int)$tom->id)->extratime);
        $this->assertNull(local\sync::record((int)$quiz->cmid, (int)$sara->id));
        $this->runAdhocTasks(task\apply::class);
        $this->assertSame('applied', local\sync::record((int)$quiz->cmid, (int)$sara->id)->status);
        $this->assertSame([1, 2], [profiles::count('') - 1, count(profiles::overview())]);
        $this->assertSame(1, profiles::count(fullname($tom)));
    }

    public function test_wrong_lines(): void {
        $this->resetAfterTest();
        $this->getDataGenerator()->create_user(['username' => 'sara']);
        $list = "username,extratime,extradays,until\nsara,25,0,31.7.2027\nnobody,25,0,\n" .
            "sara,-5,0,\nsara,0,0,\nsara,20,,\nsara,30,,\n";
        $upload = new upload($list);
        $this->assertCount(5, $upload->errors);
        $this->assertStringContainsString('nobody', $upload->errors[1]);
        $this->assertCount(1, (new upload("name,extratime\nsara,25\n"))->errors);
        $this->expectException(\coding_exception::class);
        $upload->save();
    }

    public function test_list_in_another_encoding(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $generator->create_user(['idnumber' => 'ÜX1']);
        $other = $generator->create_user(['idnumber' => 'X1']);
        $list = "idnumber,extratime\nÜX1,25\n";
        $this->assertArrayNotHasKey((int)$other->id, (new upload($list))->agreements);
        $upload = new upload(mb_convert_encoding($list, 'ISO-8859-1', 'UTF-8'));
        $this->assertSame([], $upload->agreements);
        $this->assertSame([get_string('uploadencoding', 'local_accommodation')], $upload->errors);
    }

    public function test_guest_gets_no_passport(): void {
        $this->resetAfterTest();
        $upload = new upload("username,extratime\nguest,25\n");
        $this->assertSame([], $upload->agreements);
        $this->assertCount(1, $upload->errors);
    }

    public function test_last_day_in_the_time_zone_of_the_user(): void {
        $this->resetAfterTest();
        $this->setTimezone('Europe/Zurich', 'Europe/Zurich');
        foreach (['Pacific/Auckland', 'America/New_York', 'Europe/Zurich'] as $timezone) {
            $this->setUser($this->getDataGenerator()->create_user(['timezone' => $timezone]));
            $end = profiles::end_of_day(make_timestamp(2027, 7, 31));
            $local = date_create("@$end")->setTimezone(new \DateTimeZone($timezone));
            $this->assertSame('2027-07-31 23:59:59', $local->format('Y-m-d H:i:s'));
        }
    }

    public function test_students_do_not_see_hidden_activities(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $hidden = $generator->create_course(['visible' => 0]);
        $student = $generator->create_and_enrol($course, 'student');
        $generator->enrol_user($student->id, $hidden->id, 'student');
        foreach ([[$course, 'Open', 1], [$course, 'Surprise', 0], [$hidden, 'Next year', 1]] as [$where, $name, $visible]) {
            $generator->create_module('quiz', [
                'course' => $where->id, 'name' => $name, 'visible' => $visible, 'timelimit' => HOURSECS,
            ]);
        }
        profiles::save((int)$student->id, 25, 0);
        $this->assertCount(3, overview::export((int)$student->id));
        $courses = overview::activities((int)$student->id, true)['courses'];
        $this->assertCount(1, $courses);
        $this->assertSame(['Open'], array_column($courses[0]['activities'], 'name'));
    }

    public function test_export(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => '=1+1']);
        $student = $generator->create_and_enrol($course, 'student');
        $generator->create_module('quiz', ['course' => $course->id, 'name' => 'Q & A', 'timelimit' => HOURSECS]);
        profiles::save((int)$student->id, 25, 0);
        $lines = overview::export((int)$student->id);
        $this->assertCount(1, $lines);
        $this->assertSame([], overview::activities((int)$student->id, true)['attention']);
        $this->assertSame(["'=1+1", 'Q & A', 'Time limit', '1 hour', '1 hour 15 mins', 'Applied'], array_slice($lines[0], 0, 6));
    }
}
