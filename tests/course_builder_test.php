<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_coursetitan;

/**
 * Tests ready-to-teach Moodle course settings.
 *
 * @package    local_coursetitan
 * @copyright  2026 JustAddWater <https://justaddwater.in>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_coursetitan\course_builder
 */
final class course_builder_test extends \advanced_testcase {
    /**
     * Native activities receive completion rules, and quiz pass marks respect the site setting.
     */
    public function test_native_activity_completion(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablecompletion', 1);
        set_config('enablecompletion', 1, 'moodlecourse');
        $spec = [
            'course' => ['fullname' => 'Data literacy', 'shortname' => 'data-literacy'],
            'sections' => [[
                'title' => 'Compare measures',
                'modules' => [
                    ['type' => 'page', 'title' => 'Mean and median', 'content' => [
                        'intro' => 'Compare two measures.',
                        'content_html' => '<p>Sort the values before finding the median.</p>',
                    ]],
                    ['type' => 'forum', 'title' => 'Choose a measure', 'content' => [
                        'intro_html' => '<p>Post which measure you would use and explain why.</p>',
                    ]],
                    ['type' => 'quiz', 'title' => 'Check your reasoning', 'content' => [
                        'intro' => 'Check your understanding.',
                        'questions' => [[
                            'type' => 'truefalse',
                            'name' => 'Median',
                            'text_html' => 'The median is the middle value of a sorted list with an odd number of values.',
                            'truefalse_answer' => true,
                            'general_feedback' => 'With an odd number of values, there is one middle value.',
                        ]],
                    ]],
                ],
            ]],
        ];

        $builder = new course_builder();
        $course = $builder->build($spec);
        $modinfo = get_fast_modinfo($course);
        $page = array_values($modinfo->get_instances_of('page'))[0];
        $discussion = $DB->get_record('forum', ['course' => $course->id, 'type' => 'general'], 'id,completionposts', MUST_EXIST);
        $forum = $modinfo->get_instances_of('forum')[$discussion->id];
        $quiz = array_values($modinfo->get_instances_of('quiz'))[0];
        $this->assertEquals(1, $course->enablecompletion);
        $this->assertEquals(0, $course->visible);
        $this->assertEquals(COMPLETION_TRACKING_AUTOMATIC, $page->completion);
        $this->assertEquals(COMPLETION_VIEW_REQUIRED, $page->completionview);
        $this->assertEquals(COMPLETION_TRACKING_AUTOMATIC, $forum->completion);
        $this->assertEquals(1, $discussion->completionposts);
        $this->assertEquals(COMPLETION_TRACKING_AUTOMATIC, $quiz->completion);
        $this->assertEquals(0, $quiz->completiongradeitemnumber ?? -1);
        $this->assertEquals(1, $quiz->completionpassgrade);
        $this->assertEquals(7.0, $DB->get_field('grade_items', 'gradepass', [
            'itemmodule' => 'quiz', 'iteminstance' => $quiz->instance, 'itemnumber' => 0,
        ]));

        set_config('quizpasspercent', 0, 'local_coursetitan');
        $practice = $builder->build($spec);
        $quiz = array_values(get_fast_modinfo($practice)->get_instances_of('quiz'))[0];
        $this->assertEquals(COMPLETION_TRACKING_AUTOMATIC, $quiz->completion);
        $this->assertEquals(0, $quiz->completiongradeitemnumber ?? -1);
        $this->assertEquals(0, $quiz->completionpassgrade);
        $this->assertEquals(0, $DB->get_field('grade_items', 'gradepass', [
            'itemmodule' => 'quiz', 'iteminstance' => $quiz->instance, 'itemnumber' => 0,
        ]));
    }
}
