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

use local_coursetitan\provider\base;
use local_coursetitan\provider\provider_exception;

/**
 * Regression tests for course planning and recovery without external AI calls.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \local_coursetitan\generator
 */
final class generator_test extends \advanced_testcase {
    /**
     * The compact generator respects the author's design and skips the expansion pass.
     *
     * @covers \local_coursetitan\scorm\generation_preferences
     */
    public function test_form_preferences_reach_the_scorm_package(): void {
        [$instructions, $source] = scorm\generation_preferences::split_brief("Teach new clerks.\n\nSource:\nCount before recording.");
        $this->assertSame('Teach new clerks.', $instructions);
        $this->assertSame('Count before recording.', $source);
        $this->assertSame(['Teach new clerks.', ''], scorm\generation_preferences::split_brief('Teach new clerks.'));
        $preferences = ['indepth' => false];
        $this->assertStringContainsString('boundary cases', scorm\generation_preferences::guidance(
            ['indepth' => true]
        ));

        $this->assertSame(
            "\n\nAuthor-selected course approach: Organise the material around realistic decisions,"
                . " consequences, and worked scenarios."
                . " Keep the course focused and concise. Prefer a compact set of teaching screens and checks.",
            scorm\generation_preferences::guidance(['theme' => 'midnight', 'type' => 'scenario', 'indepth' => false])
        );

        $answeroptions = [
            ['text' => 'Recount', 'is_correct' => true, 'feedback' => 'Confirm the balance.'],
            ['text' => 'Guess', 'is_correct' => false, 'feedback' => 'Use evidence.'],
            ['text' => 'Skip', 'is_correct' => false, 'feedback' => 'Resolve the difference.'],
        ];
        $lesson = [
            'intro' => 'Check counts before updating the record.',
            'slides' => [
                ['title' => 'Demonstration', 'body' => 'Count every box on the shelf.', 'activities' => [[
                    'type' => 'worked_example', 'prompt' => 'Count three rows of two boxes.', 'reveal' => 'There are six boxes.',
                ]]],
                ['title' => 'Practice', 'body' => 'Check a second shelf.', 'activities' => [[
                    'type' => 'practice', 'prompt' => 'Count two rows of three boxes.', 'reveal' => 'There are still six boxes.',
                ]]],
                ['title' => 'Review', 'body' => 'Record the result after counting.', 'activities' => []],
            ],
            'questions' => [
                ['text' => 'What should you do with a discrepancy?', 'options' => $answeroptions],
                ['text' => 'How should you confirm an unexpected count?', 'options' => $answeroptions],
            ],
        ];
        $provider = $this->provider([
            ['course_plan', [
                'course' => self::course(),
                'excluded_sources' => [],
                'sections' => [self::section() + ['sources' => ['D1P1']]],
            ]],
            ['course_section_plan', ['modules' => [self::activity('scorm') + [
                'sources' => ['D1P1'], 'source_details' => [['source' => 'D1P1', 'text' => 'Count before recording']],
            ]]]],
            ['course_scorm', function (string $system, string $prompt) use ($lesson): array {
                $this->assertStringContainsString('Teach new clerks.', $system);
                $this->assertStringContainsString('Keep the course focused and concise.', $system);
                $this->assertStringNotContainsString('Author-selected course approach', $system);
                $this->assertStringContainsString('3–4 short screens', $prompt);
                return $lesson;
            }],
        ]);

        $spec = (new generator($provider))->run([$source], 'scorm', $instructions, true, $preferences);
        $this->assertCount(1, $spec['sections']);
        $this->assertCount(1, $spec['sections'][0]['modules']);
        $activity = $spec['sections'][0]['modules'][0];
        $this->assertFalse(isset($activity['content']['theme']));
        $this->assertSame($lesson['slides'], $activity['content']['units'][0]['lessons'][0]['slides']);
        $files = scorm\package_builder::files($activity['title'], $activity['content']);
        $this->assertFalse(isset(json_decode($files['content.json'], true)['theme']));
    }

    /** A ten-screen request counts both teaching and assessment frames in the exported player. */
    public function test_compact_screen_budget(): void {
        $lesson = [
            'intro' => 'Stock counts',
            'slides' => array_fill(0, 8, ['title' => 'Count', 'body' => 'Count the items on the shelf.', 'activities' => []]),
            'questions' => array_fill(0, 2, ['text' => 'Which action comes first?', 'options' => [
                ['text' => 'Count', 'is_correct' => true, 'feedback' => 'Confirm the actual count.'],
                ['text' => 'Guess', 'is_correct' => false, 'feedback' => 'Inspect the shelf.'],
            ]]),
        ];
        $provider = $this->provider([
            ['course_outline', ['course' => self::course(),
                'sections' => [self::section() + ['modules' => [self::activity('scorm')]]]]],
            ['course_scorm', function (string $system, string $prompt) use ($lesson): array {
                $this->assertStringContainsString('Match the depth and breadth to the author brief', $system);
                $this->assertStringContainsString('Create concise explanations', $system);
                $this->assertStringNotContainsString('185–260 words', $prompt);
                $this->assertStringContainsString('Write exactly 8 teaching screens and 2 knowledge checks.', $prompt);
                return $lesson;
            }],
        ]);
        $spec = (new generator($provider))->run(['Count the stock.'], 'scorm', 'Generate a 10-slide course. Create concise explanations.', false,
            ['indepth' => null]);
        $content = $spec['sections'][0]['modules'][0]['content'];
        $unit = $content['units'][0];
        $lesson = $unit['lessons'][0];
        $this->assertTrue($content['hide_intro'] && $content['hide_completion'] && $unit['hide_intro']);
        $this->assertTrue($lesson['hide_intro'] && $lesson['hide_source']);
        $this->assertSame(10, count($lesson['slides']) + count($lesson['questions']));
    }

    /**
     * The original short-course path keeps its outline schema and produces a usable course after a bad activity.
     */
    public function test_standard_keeps_usable_activities(): void {
        $provider = $this->provider([
            ['course_outline', [
                'course' => self::course(),
                'sections' => [self::section() + ['modules' => [self::activity(), self::activity('forum')]]],
            ]],
            ['course_page', function (string $system): array {
                $this->assertStringContainsString('Reference input', $system);
                $this->assertStringContainsString('Teach beginners', $system);
                return self::page();
            }],
            ['course_forum', ['intro_html' => '']],
            ['course_forum', function (string $system, string $prompt): array {
                $this->assertStringContainsString('The previous JSON had these problems', $prompt);
                return ['intro_html' => ''];
            }],
        ]);
        $spec = (new generator($provider))->run('Reference input', 'standard', 'Teach beginners');
        $this->assertCount(1, $spec['sections'][0]['modules']);
        $this->assertSame('page', $spec['sections'][0]['modules'][0]['type']);
        $this->assertNotEmpty($spec['warnings']);
        $this->assertSame(4, $spec['usage']['out']);
    }

    /**
     * Large multi-document sources are analysed in bounded UTF-8 excerpts and routed to the right activities.
     */
    public function test_large_source_uses_detailed_planning_and_checks_coverage(): void {
        $first = str_repeat('漢', intdiv(generator::SOURCE_CHUNK_BYTES, 3) + 2) . ' FIRST TAIL';
        $notes = function (string $system, string $prompt): array {
            preg_match('~<source_excerpt>\n(.*)\n</source_excerpt>~s', $prompt, $matches);
            $this->assertTrue(mb_check_encoding($matches[1], 'UTF-8'));
            $this->assertLessThanOrEqual(generator::SOURCE_CHUNK_BYTES, strlen($matches[1]));
            return ['notes' => 'Relevant source notes'];
        };
        $plan = [
            'course' => self::course(),
            'excluded_sources' => [],
            'sections' => [
                self::section() + ['sources' => ['D1P1', 'D1P2']],
                self::section('Second section') + ['sources' => ['D2P1']],
            ],
        ];
        $incomplete = $plan;
        $incomplete['sections'][1]['sources'] = [];
        $provider = $this->provider([
            ['course_source_notes', $notes],
            ['course_source_notes', $notes],
            ['course_source_notes', $notes],
            ['course_plan', $incomplete],
            ['course_plan', function (string $system, string $prompt) use ($plan): array {
                $this->assertStringContainsString('Assign the missing catalog IDs: D2P1', $prompt);
                return $plan;
            }],
            ['course_section_plan', ['modules' => [self::activity() + ['sources' => ['D1P1', 'D1P2']]]]],
            ['course_section_plan', ['modules' => [self::activity() + ['sources' => ['D2P1']]]]],
            ['course_page', function (string $system): array {
                $this->assertStringContainsString('FIRST TAIL', $system);
                $this->assertStringNotContainsString('SECOND DOCUMENT', $system);
                return self::page();
            }],
            ['course_page', function (string $system): array {
                $this->assertStringContainsString('SECOND DOCUMENT', $system);
                $this->assertStringNotContainsString('FIRST TAIL', $system);
                return self::page();
            }],
        ]);
        $spec = (new generator($provider))->run([$first, 'SECOND DOCUMENT'], 'standard', 'Teach advanced learners');
        $this->assertCount(2, $spec['sections']);
        $this->assertSame([], $spec['warnings']);
        $this->assertSame(9, $spec['usage']['out']);
    }

    /**
     * Reducing a failed quiz batch retains earlier questions and still produces the configured count.
     */
    public function test_quiz_reduces_failed_batch_and_keeps_progress(): void {
        $this->resetAfterTest();
        set_config('quizquestions', 7, 'local_coursetitan');
        $truncated = function (): array {
            throw new provider_exception('Test truncation', 0, '{"questions":[');
        };
        $provider = $this->provider([
            ['course_outline', [
                'course' => self::course(),
                'sections' => [self::section() + ['modules' => [self::activity('quiz')]]],
            ]],
            ['course_quiz', self::quiz(1, 5)],
            ['course_quiz', $truncated],
            ['course_quiz', $truncated],
            ['course_quiz', function (string $system, string $prompt): array {
                $this->assertStringContainsString('starting at question 6', $prompt);
                $this->assertStringContainsString('Question 5?', $prompt);
                return self::quiz(6, 6);
            }],
            ['course_quiz', self::quiz(7, 7)],
        ]);
        $spec = (new generator($provider))->run('Source material');
        $questions = $spec['sections'][0]['modules'][0]['content']['questions'];
        $this->assertSame(array_column(self::quiz(1, 7)['questions'], 'name'), array_column($questions, 'name'));
        $this->assertSame([], $spec['warnings']);
    }

    /**
     * Detailed quizzes receive the finished lesson even when they were listed before it.
     */
    public function test_detailed_quiz_uses_generated_lesson(): void {
        $this->resetAfterTest();
        set_config('quizquestions', 2, 'local_coursetitan');
        $provider = $this->provider([
            ['course_plan', function (string $system, string $prompt): array {
                $this->assertStringContainsString('Data literacy syllabus', $prompt);
                return [
                    'course' => self::course(),
                    'excluded_sources' => [],
                    'sections' => [self::section() + ['sources' => ['D1P1']]],
                ];
            }],
            ['course_section_plan', ['modules' => [
                self::activity('quiz') + ['sources' => []],
                self::activity() + ['sources' => ['D1P1']],
            ]]],
            ['course_page', self::page()],
            ['course_quiz', function (string $system, string $prompt): array {
                $this->assertStringContainsString('Substantial teaching content.', $prompt);
                $this->assertStringContainsString('Return exactly 2 new questions', $prompt);
                return self::quiz(1, 2);
            }],
        ]);
        $spec = (new generator($provider))->run('Data literacy syllabus', 'standard', 'Teach data literacy', true);
        $this->assertSame(['quiz', 'page'], array_column($spec['sections'][0]['modules'], 'type'));
    }

    /**
     * Standard quizzes use the finished lesson and repair incomplete or repeated questions.
     */
    public function test_standard_quiz_uses_generated_lesson_and_repairs_short_quiz(): void {
        $this->resetAfterTest();
        set_config('quizquestions', 4, 'local_coursetitan');
        $duplicate = self::quiz(1, 4);
        $duplicate['questions'][3]['text_html'] = '<p>question 1?</p>';
        $provider = $this->provider([
            ['course_outline', [
                'course' => self::course(),
                'sections' => [self::section() + ['modules' => [self::activity('quiz'), self::activity()]]],
            ]],
            ['course_page', function (string $system, string $prompt): array {
                $this->assertStringContainsString('Section objectives and context: Explain the source concepts.', $prompt);
                $page = self::page();
                $page['content_html'] .= '<p>' . str_repeat('Background and supporting examples. ', 160) . '</p>'
                    . '<p>The practice task calculates the final rate.</p>';
                return $page;
            }],
            ['course_quiz', function (string $system, string $prompt): array {
                $this->assertStringContainsString('Substantial teaching content.', $prompt);
                $this->assertStringContainsString('The practice task calculates the final rate.', $prompt);
                return self::quiz(1, 3);
            }],
            ['course_quiz', function (string $system, string $prompt) use ($duplicate): array {
                $this->assertStringContainsString('Return exactly 4 questions.', $prompt);
                return $duplicate;
            }],
            ['course_quiz', self::quiz(1, 2)],
            ['course_quiz', function (string $system, string $prompt): array {
                $this->assertStringContainsString('Question 2?', $prompt);
                return self::quiz(2, 3);
            }],
            ['course_quiz', function (string $system, string $prompt): array {
                $this->assertStringContainsString('Avoid questions with duplicate wording.', $prompt);
                return self::quiz(3, 4);
            }],
        ]);
        $spec = (new generator($provider))->run('Data literacy syllabus');
        $this->assertSame(['quiz', 'page'], array_column($spec['sections'][0]['modules'], 'type'));
        $this->assertSame(self::quiz(1, 4), $spec['sections'][0]['modules'][0]['content']);
        $this->assertSame([], $spec['warnings']);
    }

    /**
     * An explicitly detailed course stops before returning a buildable spec when a required activity fails.
     */
    public function test_detailed_mode_rejects_incomplete_course(): void {
        $provider = $this->provider([
            ['course_plan', ['course' => self::course(), 'sections' => [self::section() + ['sources' => []]]]],
            ['course_section_plan', ['modules' => [self::activity() + ['sources' => []]]]],
            ['course_page', ['content_html' => 'Short']],
            ['course_page', ['content_html' => 'Still short']],
        ]);
        $this->expectExceptionMessage('The AI could not complete');
        (new generator($provider))->run([], 'standard', 'Teach the foundations of data literacy', true);
    }

    /**
     * File-only SCORM generation preserves units and teaches verified details from every source across the course.
     */
    public function test_scorm_only_packages_all_units_and_lessons(): void {
        $course = self::course();
        $course['summary_html'] = '<p>Course summary.</p><p>What learners will practise.</p>';
        $paragraph = str_repeat('Explain the procedure and justify the decision with evidence from the lab. ', 6);
        $body = $paragraph . "\n\n" . $paragraph;
        $lesson = [
            'intro' => 'Start here.',
            'slides' => [
                ['title' => 'Demonstration', 'body' => $body, 'activities' => [[
                    'type' => 'worked_example', 'prompt' => 'Read the latest log entry.', 'reveal' => 'The last status is terminal.',
                ]]],
                ['title' => 'Diagnosis', 'body' => $body, 'activities' => [[
                    'type' => 'practice', 'prompt' => 'Identify the failure.', 'reveal' => 'J103 is terminal.',
                ]]],
                ['title' => 'Verification', 'body' => $body, 'activities' => []],
            ],
            'questions' => array_fill(0, 2, ['text' => 'What works?', 'options' => [
                ['text' => 'First', 'is_correct' => true, 'feedback' => 'Correct answer.'],
                ['text' => 'Second', 'is_correct' => false, 'feedback' => 'Try again.'],
                ['text' => 'Third', 'is_correct' => false, 'feedback' => 'Try again.'],
            ]]),
        ];
        $lesson['questions'][1]['text'] = 'Which evidence would change the decision?';
        $incomplete = $lesson;
        $incomplete['slides'][0]['activities'] = [];
        $thin = $lesson;
        $thin['slides'][1]['body'] = $paragraph;
        $partiallyexpanded = $lesson;
        $partiallyexpanded['slides'][0]['body'] = 'Start by reading the latest log entry.';
        $partiallyexpanded['slides'][1]['body'] = 'Identify the cause before correcting the job record.';
        $partiallyexpanded['slides'][2]['body'] = 'Check the final status against the log.';
        $first = ['title' => 'Foundations'] + self::activity('scorm') + [
            'sources' => ['D1P1'], 'source_details' => [['source' => 'D1P1', 'text' => 'acceptance ledger']],
        ];
        $second = ['title' => 'Practice'] + $first;
        $last = ['title' => 'Capstone'] + self::activity('scorm') + [
            'sources' => ['D2P1'], 'source_details' => [['source' => 'D2P1', 'text' => 'J103']],
        ];
        $incorrectplan = $first;
        $incorrectplan['source_details'][0]['text'] = 'Invented metric';
        $last['source_details'][] = ['source' => 'D2P1', 'text' => 'Invented conclusion'];
        $uncoveredplan = $first;
        $uncoveredplan['sources'][] = 'D2P1';
        $provider = $this->provider([
            ['course_plan', [
                'course' => $course,
                'excluded_sources' => [],
                'sections' => [
                    self::section('First unit') + ['sources' => ['D1P1', 'D2P1']],
                    self::section('Second unit') + ['sources' => ['D1P1', 'D2P1']],
                ],
            ]],
            ['course_section_plan', ['modules' => [$incorrectplan, $second]]],
            ['course_section_plan', function (string $system, string $prompt) use ($first, $second): array {
                $this->assertStringContainsString('Use only exact short phrases', $prompt);
                return ['modules' => [$first, $second]];
            }],
            ['course_section_plan', function (string $system, string $prompt) use ($uncoveredplan): array {
                $this->assertStringContainsString('IDs that still need coverage: D2P1.', $prompt);
                return ['modules' => [$uncoveredplan]];
            }],
            ['course_section_plan', function (string $system, string $prompt) use ($last): array {
                $this->assertStringContainsString('Include exact source_details for these catalog IDs: D2P1.', $prompt);
                return ['modules' => [$last]];
            }],
            ['course_scorm', $incomplete],
            ['course_scorm', function (string $system, string $prompt) use ($thin): array {
                $this->assertStringContainsString('visible, learner-facing prose', $prompt);
                $this->assertStringContainsString('Include a worked_example and a practice activity', $prompt);
                return $thin;
            }],
            ['scorm_screen_expansion', function (string $system, string $prompt) use ($body): array {
                $this->assertStringContainsString('"screen":2', $prompt);
                $this->assertStringNotContainsString('"screen":1', $prompt);
                return ['bodies' => [$body]];
            }],
            ['course_scorm', $lesson],
            ['course_scorm', $partiallyexpanded],
            ['scorm_screen_expansion', ['bodies' => [$body, 'Too short.', 'Too short.']]],
            ['scorm_screen_expansion', function (string $system, string $prompt) use ($body): array {
                $this->assertStringContainsString('Replacement 2 needs at least', $prompt);
                return ['bodies' => ['Too short.', 'Still too short.', $body]];
            }],
        ]);
        $spec = (new generator($provider))->run([
            "Unit 1 — First unit\nReview the acceptance ledger.",
            "Unit 2 — Second unit\nJ103 is terminal.",
        ], 'scorm');
        $this->assertCount(1, $spec['sections']);
        $this->assertCount(1, $spec['sections'][0]['modules']);
        $module = $spec['sections'][0]['modules'][0];
        $this->assertSame('scorm', $module['type']);
        $content = $module['content'];
        $this->assertSame('course', $content['layout']);
        $this->assertSame("Course summary.\nWhat learners will practise.", $content['intro']);
        $this->assertSame(['First unit', 'Second unit'], array_column($content['units'], 'title'));
        $this->assertSame(['Foundations', 'Practice'], array_column($content['units'][0]['lessons'], 'title'));
        $this->assertSame(['acceptance ledger'], $content['units'][0]['lessons'][0]['source_quotes']);
        $this->assertSame($lesson['slides'], $content['units'][0]['lessons'][0]['slides']);
        $this->assertSame('Capstone', $content['units'][1]['lessons'][0]['title']);
        $this->assertSame(['J103'], $content['units'][1]['lessons'][0]['source_quotes']);
        $capstone = $content['units'][1]['lessons'][0];
        $this->assertSame($lesson['questions'], $capstone['questions']);
        $this->assertSame([$body, $partiallyexpanded['slides'][1]['body'], $body], array_column($capstone['slides'], 'body'));
        $this->assertSame(array_column($partiallyexpanded['slides'], 'activities'), array_column($capstone['slides'], 'activities'));
        $this->assertSame([get_string('scorm_short_screens', 'local_coursetitan', [
            'lesson' => 'Capstone', 'screens' => 'Diagnosis',
        ])], $spec['warnings']);
        $this->assertSame([], scorm\content_validator::validate($content));
        $this->assertFalse(scorm\content_validator::contains_detail('There are 1240 jobs.', '240'));
        $this->assertFalse(scorm\content_validator::has_screen_depth($paragraph . "\n\nCode example: " . $paragraph));
        $this->assertTrue(scorm\content_validator::has_screen_depth(str_repeat('检索教学文本示例内容。', 16)
            . "\n\n" . str_repeat('根据关键词计算查询结果。', 16)));
    }

    /**
     * Return a fake provider with an ordered sequence of expected requests.
     *
     * @param array $responses Pairs of schema names and responses or callbacks.
     * @return base
     */
    private function provider(array $responses): base {
        return new class ($responses) extends base {
            /** @var array Unconsumed request fixtures. */
            private array $responses;

            /**
             * @param array $responses Request fixtures.
             */
            public function __construct(array $responses) {
                parent::__construct('test', 'test');
                $this->responses = $responses;
            }

            /**
             * @return string Provider name.
             */
            public function get_name(): string {
                return 'test';
            }

            /**
             * @param string $system System prompt.
             * @param array $messages Request messages.
             * @param string $schemaname Expected schema name.
             * @param array $schema Request schema.
             * @return array Provider response.
             */
            public function generate_json(string $system, array $messages, string $schemaname, array $schema): array {
                [$expected, $data] = array_shift($this->responses) ?? [null, null];
                \PHPUnit\Framework\Assert::assertSame($expected, $schemaname);
                if (is_callable($data)) {
                    $data = $data($system, $messages[0]['content']);
                }
                return ['data' => $data, 'usage' => ['in' => 1, 'out' => 1, 'cache' => 0]];
            }
        };
    }

    /**
     * @return array Course metadata.
     */
    private static function course(): array {
        return ['fullname' => 'Course', 'shortname' => 'course', 'summary_html' => 'Course summary'];
    }

    /**
     * @param string $title Section title.
     * @return array Section metadata.
     */
    private static function section(string $title = 'First section'): array {
        return ['title' => $title, 'summary_html' => 'Explain the source concepts.'];
    }

    /**
     * @param string $type Activity type.
     * @return array Activity plan.
     */
    private static function activity(string $type = 'page'): array {
        return ['type' => $type, 'title' => 'Topic ' . $type, 'brief' => 'Explain the main topic.'];
    }

    /**
     * @return array A valid page.
     */
    private static function page(): array {
        return ['intro' => 'Lesson', 'content_html' => '<p>' . str_repeat('Substantial teaching content. ', 10) . '</p>'];
    }

    /**
     * @param int $from First question number.
     * @param int $to Last question number.
     * @return array A batch of unique quiz questions.
     */
    private static function quiz(int $from, int $to): array {
        return ['intro' => 'Check your understanding.', 'questions' => array_map(fn($n) => [
            'type' => 'truefalse', 'name' => "Q{$n}", 'text_html' => "Question {$n}?",
            'truefalse_answer' => true, 'options' => [], 'general_feedback' => 'Answer explanation.',
        ], range($from, $to))];
    }
}
