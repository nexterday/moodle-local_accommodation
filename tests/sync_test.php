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
use local_accommodation\local\profiles;
use local_accommodation\local\status;
use local_accommodation\local\sync;
use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;

#[CoversClass(sync::class)]
/**
 * The promise of the passport: the right time everywhere, and no decision of a person is lost.
 *
 * @package    local_accommodation
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_accommodation\local\sync
 * @covers     \local_accommodation\local\profiles
 * @covers     \local_accommodation\observer
 */
final class sync_test extends advanced_testcase {
    /** @var stdClass */
    private stdClass $course;

    /** @var stdClass The student with the passport. */
    private stdClass $student;

    /** @var stdClass Another student in the same course. */
    private stdClass $other;

    /** @var int Tomorrow, at a full hour. */
    private int $start;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        set_config('enabletimelimit', 1, 'assign');
        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->start = strtotime('tomorrow 10:00');
    }

    /**
     * Creates a quiz: one hour, open for one week.
     *
     * @param array $settings
     * @return stdClass
     */
    private function quiz(array $settings = []): stdClass {
        return $this->getDataGenerator()->create_module('quiz', $settings + [
            'course' => $this->course->id, 'timeopen' => $this->start, 'timeclose' => $this->start + WEEKSECS,
            'timelimit' => HOURSECS,
        ]);
    }

    /**
     * Creates an assignment: due in one week, cut off a day later.
     *
     * @param array $settings
     * @return stdClass
     */
    private function assign(array $settings = []): stdClass {
        return $this->getDataGenerator()->create_module('assign', $settings + [
            'course' => $this->course->id, 'duedate' => $this->start + WEEKSECS, 'cutoffdate' => $this->start + 8 * DAYSECS,
        ]);
    }

    /**
     * What Moodle itself gives a user in a quiz.
     *
     * @param stdClass $quiz
     * @param stdClass|null $user
     * @return int[] time limit and closing time
     */
    private function in_quiz(stdClass $quiz, ?stdClass $user = null): array {
        $settings = quiz_settings::create($quiz->id, ($user ?? $this->student)->id)->get_quiz();
        return [(int)$settings->timelimit, (int)$settings->timeclose];
    }

    /**
     * What Moodle itself gives a user in an assignment.
     *
     * @param stdClass $assign
     * @param stdClass|null $user
     * @return int[] due date and cut-off date
     */
    private function in_assign(stdClass $assign, ?stdClass $user = null): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        $userid = (int)($user ?? $this->student)->id;
        $object = new \assign(\context_module::instance($assign->cmid), null, null);
        $object->update_effective_access($userid);
        $instance = $object->get_instance($userid);
        return [(int)$instance->duedate, (int)$instance->cutoffdate];
    }

    /**
     * Status of the student in an activity.
     *
     * @param stdClass $module
     * @return string|null
     */
    private function state(stdClass $module): ?string {
        return sync::record((int)$module->cmid, (int)$this->student->id)?->status;
    }

    /**
     * Saves the settings of an activity as the form does.
     *
     * @param stdClass $module
     * @param array $settings
     */
    private function change(stdClass $module, array $settings): void {
        global $DB;
        $cm = get_coursemodule_from_id('', $module->cmid);
        $DB->update_record($cm->modname, ['id' => $module->id] + $settings);
        \core\event\course_module_updated::create_from_cm($cm)->trigger();
    }

    /**
     * Saves an exception as a teacher does.
     *
     * @param stdClass $quiz
     * @param array $values
     * @return int
     */
    private function override_quiz(stdClass $quiz, array $values): int {
        return quiz_settings::create($quiz->id)->get_override_manager()->save_override($values);
    }

    public function test_three_courses_and_twenty_activities(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $courses = [$this->course, $generator->create_course(), $generator->create_course()];
        $quizzes = $assigns = [];
        foreach ($courses as $i => $course) {
            $generator->enrol_user($this->student->id, $course->id, 'student');
            for ($n = 1; $n <= 4; $n++) {
                $quizzes[] = [$n * 10 * MINSECS, $this->quiz(['course' => $course->id, 'timelimit' => $n * 10 * MINSECS])];
            }
            for ($n = 1; $n <= ($i ? 3 : 2); $n++) {
                $assigns[] = $this->assign(['course' => $course->id]);
            }
        }
        $this->assertCount(20, [...$quizzes, ...$assigns]);

        $queries = $DB->perf_get_queries();
        profiles::save((int)$this->student->id, 25, 2);
        $this->assertLessThan(20 * 120, $DB->perf_get_queries() - $queries);

        foreach ($quizzes as [$limit, $quiz]) {
            $extra = (int)ceil($limit / 4 / MINSECS) * MINSECS;
            $this->assertSame([$limit + $extra, $this->start + WEEKSECS + $extra], $this->in_quiz($quiz));
            $this->assertSame(status::APPLIED, $this->state($quiz));
        }
        foreach ($assigns as $assign) {
            $this->assertSame([$this->start + 9 * DAYSECS, $this->start + 10 * DAYSECS], $this->in_assign($assign));
        }
        // Nobody else gets anything.
        $this->assertSame([10 * MINSECS, $this->start + WEEKSECS], $this->in_quiz($quizzes[0][1], $this->other));
        $this->assertSame(12, $DB->count_records('quiz_overrides'));
        $this->assertSame(8, $DB->count_records('assign_overrides'));
        // A second run changes nothing.
        $before = [$DB->get_records('quiz_overrides'), $DB->get_records('assign_overrides')];
        $sink = $this->redirectEvents();
        (new task\check())->execute();
        $this->assertSame([], $sink->get_events());
        $this->assertEquals($before, [$DB->get_records('quiz_overrides'), $DB->get_records('assign_overrides')]);
    }

    public function test_follows_changes(): void {
        profiles::save((int)$this->student->id, 50, 1);
        // Activities that come later.
        $quiz = $this->quiz();
        $assign = $this->assign();
        $this->assertSame([90 * MINSECS, $this->start + WEEKSECS + 30 * MINSECS], $this->in_quiz($quiz));
        $this->assertSame($this->start + 8 * DAYSECS, $this->in_assign($assign)[0]);

        // Other times.
        $this->change($quiz, ['timelimit' => 2 * HOURSECS, 'timeclose' => $this->start + 2 * WEEKSECS]);
        $this->change($assign, ['duedate' => $this->start + 2 * DAYSECS]);
        $this->assertSame([3 * HOURSECS, $this->start + 2 * WEEKSECS + HOURSECS], $this->in_quiz($quiz));
        $this->assertSame([$this->start + 3 * DAYSECS, $this->start + 9 * DAYSECS], $this->in_assign($assign));

        // The new limit equals the time the student had. Moodle treats that as no exception, the passport must not.
        $this->change($quiz, ['timelimit' => 3 * HOURSECS]);
        $this->assertSame(270 * MINSECS, $this->in_quiz($quiz)[0]);

        // No limit and no dates: nothing to adjust, and nothing is left behind.
        $this->change($quiz, ['timelimit' => 0]);
        $this->assertNull($this->state($quiz));
        $this->assertSame([0, $this->start + 2 * WEEKSECS], $this->in_quiz($quiz));
        $this->change($assign, ['duedate' => 0, 'cutoffdate' => 0]);
        $this->assertSame([0, 0], $this->in_assign($assign));

        // A later enrolment.
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->quiz(['course' => $course->id]);
        $this->assertSame(HOURSECS, $this->in_quiz($quiz)[0]);
        $this->getDataGenerator()->enrol_user($this->student->id, $course->id, 'student');
        $this->assertSame(90 * MINSECS, $this->in_quiz($quiz)[0]);
    }

    public function test_exam_slot_without_time_limit(): void {
        profiles::save((int)$this->student->id, 25, 0);
        $slot = $this->quiz(['timelimit' => 0, 'timeclose' => $this->start + 2 * HOURSECS]);
        $week = $this->quiz(['timelimit' => 0]);
        $this->assertSame([0, $this->start + 150 * MINSECS], $this->in_quiz($slot));
        $this->assertSame([0, $this->start + WEEKSECS], $this->in_quiz($week));
    }

    public function test_follows_groups(): void {
        global $DB;
        $quiz = $this->quiz();
        $assign = $this->assign();
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        profiles::save((int)$this->student->id, 25, 2);

        // The group has 48 minutes, so 60 minutes are right. That is what the quiz gives everybody.
        $this->override_quiz($quiz, ['groupid' => $group->id, 'timelimit' => 48 * MINSECS]);
        $DB->insert_record('assign_overrides', [
            'assignid' => $assign->id, 'groupid' => $group->id, 'sortorder' => 1, 'duedate' => $this->start + 3 * DAYSECS,
        ]);
        groups_add_member($group->id, $this->student->id);
        groups_add_member($group->id, $this->other->id);
        $this->assertSame(48 * MINSECS, $this->in_quiz($quiz, $this->other)[0]);
        $this->assertEqualsWithDelta(60 * MINSECS, $this->in_quiz($quiz)[0], 1);
        $this->assertSame([$this->start + 5 * DAYSECS, $this->start + 10 * DAYSECS], $this->in_assign($assign));

        // The group gets other times.
        $id = $DB->get_field('quiz_overrides', 'id', ['groupid' => $group->id]);
        $this->override_quiz($quiz, ['id' => $id, 'groupid' => $group->id, 'timelimit' => 80 * MINSECS]);
        $this->assertSame(100 * MINSECS, $this->in_quiz($quiz)[0]);

        groups_remove_member($group->id, $this->student->id);
        $this->assertSame(75 * MINSECS, $this->in_quiz($quiz)[0]);
        $this->assertSame($this->start + 9 * DAYSECS, $this->in_assign($assign)[0]);
    }

    public function test_manual_exceptions_are_never_changed(): void {
        global $DB;
        $generous = $this->quiz();
        $strict = $this->quiz();
        $userid = $this->student->id;
        $this->override_quiz($generous, ['userid' => $userid, 'timelimit' => 2 * HOURSECS, 'timeclose' => 0]);
        $this->override_quiz($strict, ['userid' => $userid, 'timelimit' => 65 * MINSECS, 'attempts' => 3]);
        $before = $DB->get_records('quiz_overrides');

        profiles::save((int)$userid, 25, 2);
        $this->assertEquals($before, $DB->get_records('quiz_overrides'));
        $this->assertSame(status::MANUALLESS, $this->state($strict));

        // A teacher edits an exception that the passport has written.
        $quiz = $this->quiz();
        $assign = $this->assign();
        $id = $DB->get_field('quiz_overrides', 'id', ['quiz' => $quiz->id, 'userid' => $userid]);
        $close = $this->start + 3 * WEEKSECS;
        $edit = ['id' => $id, 'userid' => $userid, 'timelimit' => 100 * MINSECS, 'timeclose' => $close];
        $this->override_quiz($quiz, $edit);
        $DB->set_field('assign_overrides', 'cutoffdate', $close, ['assignid' => $assign->id, 'userid' => $userid]);
        $this->change($quiz, ['timelimit' => 30 * MINSECS]);
        $this->change($assign, ['duedate' => $this->start + DAYSECS]);
        profiles::save((int)$userid, 100, 5);
        $this->assertSame([100 * MINSECS, $close], $this->in_quiz($quiz));
        $this->assertSame(status::MANUAL, $this->state($quiz));
        $this->assertSame([$this->start + 9 * DAYSECS, $close], $this->in_assign($assign));

        // The end of the passport does not take away what people have granted.
        profiles::delete((int)$userid);
        $this->assertSame([100 * MINSECS, $close], $this->in_quiz($quiz));
        $this->assertEquals($before, array_intersect_key($DB->get_records('quiz_overrides'), $before));
        $this->assertSame(0, $DB->count_records('local_accommodation_applied'));
    }

    public function test_deleted_exceptions_and_take_over(): void {
        global $DB;
        profiles::save((int)$this->student->id, 25, 2);
        $quiz = $this->quiz();
        $manager = quiz_settings::create($quiz->id)->get_override_manager();
        $manager->delete_overrides($DB->get_records('quiz_overrides', ['quiz' => $quiz->id]));
        $this->change($quiz, ['timelimit' => 2 * HOURSECS]);
        $this->assertSame(2 * HOURSECS, $this->in_quiz($quiz)[0]);
        $this->assertSame(status::REMOVED, $this->state($quiz));
        $this->assertSame(1, (int)current(profiles::overview())->attention);

        sync::take_over((int)$quiz->cmid, (int)$this->student->id);
        $this->assertSame(150 * MINSECS, $this->in_quiz($quiz)[0]);
        $this->assertSame(status::APPLIED, $this->state($quiz));

        // Also in place of a manual exception that gives less.
        $id = $DB->get_field('quiz_overrides', 'id', ['quiz' => $quiz->id]);
        $this->override_quiz($quiz, ['id' => $id, 'userid' => $this->student->id, 'timelimit' => 121 * MINSECS]);
        $this->assertSame(status::MANUALLESS, $this->state($quiz));
        sync::take_over((int)$quiz->cmid, (int)$this->student->id);
        $this->assertSame(150 * MINSECS, $this->in_quiz($quiz)[0]);
    }

    public function test_extensions(): void {
        profiles::save((int)$this->student->id, 25, 2);
        $longer = $this->assign();
        $shorter = $this->assign();
        $object = $this->in_api($longer);
        $object->save_user_extension($this->student->id, $this->start + 20 * DAYSECS);
        $this->in_api($shorter)->save_user_extension($this->student->id, $this->start + 8 * DAYSECS);
        $this->assertSame(status::APPLIED, $this->state($longer));
        $this->assertSame(status::MANUALLESS, $this->state($shorter));
        $this->assertSame($this->start + 20 * DAYSECS, (int)$object->get_user_flags($this->student->id, false)->extensionduedate);

        profiles::delete((int)$this->student->id);
        $this->assertSame([$this->start + WEEKSECS, $this->start + 8 * DAYSECS], $this->in_assign($shorter));
        $this->assertNull($this->state($longer));
    }

    /**
     * The assignment object.
     *
     * @param stdClass $assign
     * @return \assign
     */
    private function in_api(stdClass $assign): \assign {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        return new \assign(\context_module::instance($assign->cmid), null, null);
    }

    public function test_what_is_over_stays(): void {
        global $DB;
        $quiz = $this->quiz();
        $assign = $this->assign();
        $late = $this->quiz(['timeopen' => time() - WEEKSECS, 'timeclose' => time() - DAYSECS]);
        profiles::save((int)$this->student->id, 25, 2);
        $this->assertNull($this->state($late));
        $this->assertSame(HOURSECS, $this->in_quiz($late)[0]);

        // Time passes: everything moves into the past, the exceptions included.
        foreach (['quiz' => ['timeopen', 'timeclose'], 'assign' => ['duedate', 'cutoffdate']] as $table => $fields) {
            foreach ($fields as $field) {
                $DB->execute("UPDATE {{$table}} SET $field = $field - ?", [30 * DAYSECS]);
                $DB->execute("UPDATE {{$table}_overrides} SET $field = $field - ?", [30 * DAYSECS]);
            }
        }
        \cache_helper::purge_all();
        foreach (['quiz' => $quiz, 'assign' => $assign] as $type => $module) {
            $activity = local\activity\base::create((int)$module->cmid);
            $written = json_encode($activity->values($activity->exception((int)$this->student->id)));
            $DB->set_field('local_accommodation_applied', 'written', $written, ['cmid' => $module->cmid]);
        }
        $before = [$this->in_quiz($quiz), $this->in_assign($assign)];
        profiles::delete((int)$this->student->id);
        $this->assertSame($before, [$this->in_quiz($quiz), $this->in_assign($assign)]);
        $this->assertSame(75 * MINSECS, $before[0][0]);
    }

    public function test_running_attempt(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $quiz = $this->quiz(['timeopen' => time() - HOURSECS, 'sumgrades' => 1, 'grade' => 100]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        quiz_add_quiz_question($questions->create_question('truefalse', null, ['category' => $category->id])->id, $quiz);
        $settings = quiz_settings::create($quiz->id, $this->student->id);
        $this->setUser($this->student);
        $attempt = quiz_prepare_and_start_new_attempt($settings, 1, null);
        $this->setAdminUser();
        $check = fn(): int => (int)$DB->get_field('quiz_attempts', 'timecheckstate', ['id' => $attempt->id]);
        $start = (int)$DB->get_field('quiz_attempts', 'timestart', ['id' => $attempt->id]);

        // More time counts at once.
        profiles::save((int)$this->student->id, 50, 0);
        $this->assertSame(90 * MINSECS, $this->in_quiz($quiz)[0]);
        $this->assertSame($start + 90 * MINSECS, $check());

        // Less time waits.
        profiles::delete((int)$this->student->id);
        $this->assertSame(90 * MINSECS, $this->in_quiz($quiz)[0]);
        $this->assertSame(status::WAITING, $this->state($quiz));

        $object = \mod_quiz\quiz_attempt::create($attempt->id);
        if (method_exists($object, 'process_submit')) {
            $object->process_submit(time(), false);
            $object->process_grade_submission(time());
        } else {
            $object->process_finish(time(), false);
        }
        $this->assertSame(HOURSECS, $this->in_quiz($quiz)[0]);
        $this->assertNull($this->state($quiz));
    }

    public function test_end_of_agreement_and_enrolment(): void {
        global $DB;
        $quiz = $this->quiz();
        profiles::save((int)$this->student->id, 25, 0, time() + DAYSECS);
        $this->assertSame(75 * MINSECS, $this->in_quiz($quiz)[0]);
        $DB->set_field('local_accommodation_profile', 'timeend', time() - 1, []);
        (new task\check())->execute();
        $this->assertSame(HOURSECS, $this->in_quiz($quiz)[0]);

        profiles::save((int)$this->student->id, 25, 0);
        $instance = $DB->get_record('enrol', ['courseid' => $this->course->id, 'enrol' => 'manual']);
        enrol_get_plugin('manual')->unenrol_user($instance, $this->student->id);
        $this->assertSame(0, $DB->count_records('quiz_overrides', ['userid' => $this->student->id]));
        $this->assertNull($this->state($quiz));
    }

    public function test_course_reset(): void {
        $quiz = $this->quiz();
        profiles::save((int)$this->student->id, 25, 0);
        reset_course_userdata((object)[
            'id' => $this->course->id, 'courseid' => $this->course->id, 'reset_start_date' => 0, 'reset_start_date_old' => 0,
            'reset_quiz_user_overrides' => 1, 'reset_quiz_group_overrides' => 0, 'reset_end_date' => 0,
        ]);
        $this->assertSame(75 * MINSECS, $this->in_quiz($quiz)[0]);
        $this->assertSame(status::APPLIED, $this->state($quiz));
    }

    public function test_works_for_a_teacher_with_separate_groups(): void {
        global $DB;
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        profiles::save((int)$this->student->id, 25, 2);
        $quiz = $this->quiz(['groupmode' => SEPARATEGROUPS]);
        $assign = $this->assign(['groupmode' => SEPARATEGROUPS]);
        $this->setUser($teacher);
        $this->change($quiz, ['timelimit' => 0]);
        $this->change($assign, ['duedate' => 0, 'cutoffdate' => 0]);
        $this->assertSame(0, $DB->count_records('quiz_overrides') + $DB->count_records('assign_overrides'));
    }

    public function test_a_failure_never_blocks_others(): void {
        global $DB;
        $quiz = $this->quiz();
        // A damaged activity that points to a course that does not exist.
        $DB->set_field('quiz', 'course', 0, ['id' => $quiz->id]);
        $DB->insert_record('local_accommodation_profile', [
            'userid' => $this->student->id, 'extratime' => 25, 'usermodified' => 0, 'timemodified' => 0,
        ]);
        sync::one((int)$quiz->cmid, (int)$this->student->id);
        $this->assertDebuggingCalled();
        $this->assertSame(status::FAILED, $this->state($quiz));
        $DB->set_field('quiz', 'course', $this->course->id, ['id' => $quiz->id]);
        sync::one((int)$quiz->cmid, (int)$this->student->id);
        $this->assertSame(status::APPLIED, $this->state($quiz));
    }

    public function test_deleted_activity_and_user(): void {
        global $DB;
        $quiz = $this->quiz();
        $this->assign();
        profiles::save((int)$this->student->id, 25, 2);
        $actions = \core_courseformat\formatactions::cm($this->course);
        method_exists($actions, 'delete') ? $actions->delete($quiz->cmid) : course_delete_module($quiz->cmid);
        $this->assertSame(1, $DB->count_records('local_accommodation_applied'));
        delete_user($this->student);
        $this->assertSame(0, $DB->count_records('local_accommodation_applied'));
        $this->assertSame(0, $DB->count_records('local_accommodation_profile'));
    }

    public function test_take_over_never_leaves_a_student_with_less(): void {
        global $DB;
        $userid = (int)$this->student->id;
        // The quiz closed yesterday. A teacher gave this student until next week, but not the longer time limit.
        $quiz = $this->quiz(['timeopen' => time() - WEEKSECS, 'timeclose' => time() - DAYSECS]);
        $this->override_quiz($quiz, ['userid' => $userid, 'timeclose' => time() + WEEKSECS]);
        $open = $this->quiz();
        $this->override_quiz($open, ['userid' => $userid, 'timelimit' => 61 * MINSECS, 'attempts' => 3, 'password' => 'x']);
        profiles::save($userid, 25, 0);
        $this->assertSame(status::MANUALLESS, $this->state($quiz));
        $before = $DB->get_records('quiz_overrides');
        $this->assertFalse(sync::take_over((int)$quiz->cmid, $userid));
        $this->assertEquals($before, $DB->get_records('quiz_overrides'));

        // Attempts and password of the teacher stay, also after the end of the passport.
        $quiz = $open;
        $this->assertTrue(sync::take_over((int)$quiz->cmid, $userid));
        $this->assertSame(75 * MINSECS, $this->in_quiz($quiz)[0]);
        $this->assertSame(status::APPLIED, $this->state($quiz));
        profiles::delete($userid);
        $exception = $DB->get_record('quiz_overrides', ['quiz' => $quiz->id, 'userid' => $userid]);
        $this->assertEquals([3, 'x', null], [$exception->attempts, $exception->password, $exception->timelimit]);
        $this->assertSame(HOURSECS, $this->in_quiz($quiz)[0]);
    }

    public function test_nobody_has_to_check_what_is_over(): void {
        global $DB;
        $quiz = $this->quiz();
        $this->override_quiz($quiz, ['userid' => $this->student->id, 'timelimit' => 61 * MINSECS]);
        profiles::save((int)$this->student->id, 25, 0);
        $this->assertEquals(1, current(profiles::overview())->attention);
        $DB->execute('UPDATE {quiz} SET timeopen = timeopen - ?, timeclose = timeclose - ?', [MINSECS + 9 * DAYSECS, 9 * DAYSECS]);
        (new task\check())->execute();
        $this->assertEquals(0, current(profiles::overview())->attention);
        $this->assertSame([], local\overview::activities((int)$this->student->id)['attention']);
    }

    public function test_survives_a_moodle_upgrade_and_respects_a_reason(): void {
        global $DB;
        profiles::save((int)$this->student->id, 25, 0);
        $quiz = $this->quiz();
        // A record from a Moodle version whose exceptions had fewer fields.
        $record = sync::record((int)$quiz->cmid, (int)$this->student->id);
        $written = array_diff_key(json_decode($record->written, true), ['duedate' => 1, 'password' => 1]);
        $DB->set_field('local_accommodation_applied', 'written', json_encode($written), ['id' => $record->id]);
        $this->change($quiz, ['timelimit' => 2 * HOURSECS]);
        $this->assertSame(150 * MINSECS, $this->in_quiz($quiz)[0]);
        $this->assertSame(status::APPLIED, $this->state($quiz));

        if ($DB->get_manager()->field_exists('quiz_overrides', 'reason')) {
            $DB->set_field('quiz_overrides', 'reason', 'Agreed by phone', ['quiz' => $quiz->id]);
            profiles::delete((int)$this->student->id);
            $this->assertSame(1, $DB->count_records('quiz_overrides', ['quiz' => $quiz->id]));
        }
    }

    public function test_calendar_of_the_course_stays(): void {
        global $DB;
        profiles::save((int)$this->student->id, 0, 2);
        $assign = $this->assign();
        $where = ['modulename' => 'assign', 'instance' => $assign->id, 'eventtype' => 'due', 'courseid' => $this->course->id];
        $this->assertSame(1, $DB->count_records('event', $where));
        // The student has saved the assignment, for example as an assistant.
        $DB->set_field('event', 'userid', $this->student->id, $where);
        profiles::delete((int)$this->student->id);
        $this->assertSame(1, $DB->count_records('event', $where));
        unset($where['courseid']);
        $this->assertSame(1, $DB->count_records('event', $where));
    }

    public function test_an_expired_attempt_does_not_keep_the_time(): void {
        global $DB;
        profiles::save((int)$this->student->id, 50, 1);
        $assign = $this->assign(['timelimit' => HOURSECS]);
        $id = $DB->insert_record('assign_submission', [
            'assignment' => $assign->id, 'userid' => $this->student->id, 'status' => 'new', 'latest' => 1,
            'timestarted' => time() - 80 * MINSECS, 'timecreated' => time(), 'timemodified' => time(),
        ]);
        profiles::delete((int)$this->student->id);
        $this->assertSame(status::WAITING, $this->state($assign));
        $DB->set_field('assign_submission', 'timestarted', time() - 100 * MINSECS, ['id' => $id]);
        (new task\check())->execute();
        $this->assertNull($this->state($assign));
        $this->assertSame($this->start + WEEKSECS, $this->in_assign($assign)[0]);
    }

    public function test_logged_in_as_a_student(): void {
        $this->setUser($this->student);
        $this->assertTrue(profiles::can_see_own());
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        \core\session\manager::loginas($this->student->id, \context_course::instance($this->course->id));
        $this->assertFalse(profiles::can_see_own());
    }

    public function test_only_managers_can_open_the_passport(): void {
        $context = \context_system::instance();
        $generator = $this->getDataGenerator();
        $teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $manager = $generator->create_user();
        $generator->role_assign('manager', $manager->id);
        $this->assertFalse(has_capability('local/accommodation:manage', $context, $teacher));
        $this->assertFalse(has_capability('local/accommodation:manage', $context, $this->student));
        $this->assertTrue(has_capability('local/accommodation:manage', $context, $manager));
    }

    public function test_limits_are_checked(): void {
        $this->expectException(\invalid_parameter_exception::class);
        profiles::save((int)$this->student->id, 301, 0);
    }
}
