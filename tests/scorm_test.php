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
 * Tests for SCORM generation and native activity creation.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \local_coursetitan\scorm\content_validator
 * @covers    \local_coursetitan\scorm\package_builder
 * @covers    \local_coursetitan\scorm\activity_builder
 * @covers    \local_coursetitan\scorm\draft_editor
 * @covers    \local_coursetitan\scorm\slide_image
 * @covers    \local_coursetitan\course_builder
 */
final class scorm_test extends \advanced_testcase {
    /**
     * Make a minimal valid lesson.
     *
     * @return array
     */
    private function content(): array {
        $question = ['text' => 'Which answer is correct?', 'options' => [
            ['text' => 'A', 'is_correct' => true, 'feedback' => 'Correct answer.'],
            ['text' => 'B', 'is_correct' => false, 'feedback' => 'Try again.'],
            ['text' => 'C', 'is_correct' => false, 'feedback' => 'Try again.'],
        ]];
        return [
            'intro' => 'Learn the topic.',
            'slides' => array_fill(0, 3, ['title' => 'Topic', 'body' => 'Explanation of the topic.']),
            'questions' => [$question, $question],
        ];
    }

    /**
     * Generated images use validated raster bytes and stay separate from learner text.
     *
     * @covers \local_coursetitan\scorm\ai_slide_media
     */
    public function test_ai_media_uses_embedded_image_data(): void {
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lC0AAAAASUVORK5CYII=';
        $plan = ['apply_text' => false, 'image_action' => 'add', 'description' => 'Illustrate the example',
            'alt' => 'Associate counting boxes', 'placement' => 'after'];
        $response = ['content' => ['text' => 'Count the stock.'], 'plan' => $plan];
        $this->assertSame($plan, scorm\ai_slide_media::plan($response));
        $image = scorm\ai_slide_media::asset($png, $plan['alt']);
        $this->assertSame(['png', base64_decode($png)], scorm\slide_image::decode($image));
        $response['plan']['alt'] = '';
        $this->assertNull(scorm\ai_slide_media::plan($response));
        $this->assertFalse(scorm\slide_rewrite::plain_text("![Image]\n(https://example.org/image.png)", 240));
    }

    /**
     * Invalid AI slide replacements are rejected before they reach Studio.
     *
     * @covers \local_coursetitan\scorm\slide_rewrite
     */
    public function test_whole_slide_rewrite_validation(): void {
        $context = ['slideType' => 'teaching', 'current' => ['title' => 'Stock', 'body' => 'Count the stock.']];
        [$schema, , $limits] = scorm\slide_rewrite::request('slide', $context);
        $this->assertSame(['title', 'body'], $schema['required']);
        $this->assertSame([], scorm\slide_rewrite::errors('slide', $context['current'], $context, $limits));
        $this->assertNotEmpty(scorm\slide_rewrite::errors('slide', ['title' => 'Stock', 'body' => '<b>Count</b>'], $context, $limits));
        $this->assertNotEmpty(scorm\slide_rewrite::errors('slide', ['body' => 'Count'], $context, $limits));

        $quiz = ['current' => ['kind' => 'choice']];
        $question = ['heading' => '', 'text' => 'How many?', 'options' => [
            ['text' => '24', 'feedback' => 'Correct.', 'is_correct' => true],
            ['text' => '12', 'feedback' => 'Recount the stock.', 'is_correct' => false],
        ]];
        $this->assertSame([], scorm\slide_rewrite::errors('quiz', $question, $quiz, []));
        $question['options'][1]['is_correct'] = true;
        $this->assertNotEmpty(scorm\slide_rewrite::errors('quiz', $question, $quiz, []));
        $this->assertNotEmpty(scorm\slide_rewrite::errors('references', ['references' => [str_repeat('a', 241)]], [], []));
    }

    /**
     * Old mode stays unchanged and SCORM is explicitly selectable.
     */
    public function test_activity_modes(): void {
        $this->assertSame(['page', 'quiz', 'forum'], scorm\activity_builder::types_for_mode('standard'));
        $this->assertSame(['scorm'], scorm\activity_builder::types_for_mode('scorm'));
        $this->assertSame(schema::MODULE_TYPES, scorm\activity_builder::types_for_mode('mixed'));
    }

    /**
     * Invalid assessment content is rejected.
     */
    public function test_validation(): void {
        $content = $this->content();
        $this->assertSame([], validator::module('scorm', $content));
        $content['questions'][0]['options'][1]['is_correct'] = true;
        $this->assertNotEmpty(validator::module('scorm', $content));
        $content['slides'] = [];
        $this->assertNotEmpty(validator::module('scorm', $content));
    }

    /**
     * Package files are portable and model text cannot escape the JSON element.
     */
    public function test_package_files(): void {
        $content = $this->content();
        $content['slides'][0]['body'] = '</script><script>alert(1)</script>';
        $files = scorm\package_builder::files('A & B', $content);
        $this->assertArrayHasKey('imsmanifest.xml', $files);
        $this->assertArrayHasKey('player.js', $files);
        $this->assertStringContainsString('A &amp; B', $files['imsmanifest.xml']);
        $this->assertStringNotContainsString($content['slides'][0]['body'], $files['index.html']);
        $decoded = json_decode($files['content.json'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($content['slides'], $decoded['slides']);
    }

    /**
     * A whole-course package has one launch and includes all nested lessons.
     */
    public function test_whole_course_package(): void {
        $lesson = ['title' => 'First lesson', 'source_quotes' => ['Verify the published counts.']] + $this->content();
        $unit = ['title' => 'Units in order', 'intro' => 'Read the objectives.', 'lessons' => [$lesson, $lesson]];
        $content = ['layout' => 'course', 'intro' => 'Course introduction', 'units' => [$unit, $unit]];
        $files = scorm\package_builder::files('My course', $content);
        $this->assertSame(1, substr_count($files['imsmanifest.xml'], 'adlcp:scormtype="sco"'));
        $this->assertStringContainsString('id="contents-toggle"', $files['index.html']);
        $this->assertStringContainsString('scrollbar-width: none', $files['styles.css']);
        $this->assertSame($content['units'], json_decode($files['content.json'], true, 512, JSON_THROW_ON_ERROR)['units']);

        $content['units'][1]['lessons'][1]['slides'] = [];
        $errors = scorm\content_validator::validate($content);
        $this->assertStringContainsString('Unit 2, lesson 2', $errors[0]);
        $content['units'][0]['lessons'][0]['source_quotes'] = ['missing' => 'Invalid list'];
        $errors = scorm\content_validator::validate($content);
        $this->assertContains('Unit 1, lesson 1: Provide up to six source quotes.', $errors);
    }

    /**
     * Review edits populate the actual package and preserve other course data.
     */
    public function test_review_edits_reach_the_package(): void {
        $lesson = ['title' => 'First lesson', 'source_quotes' => ['Original source.']] + $this->content();
        $unit = ['title' => 'First unit', 'intro' => 'Read the objectives.', 'lessons' => [$lesson]];
        $course = [
            'type' => 'scorm', 'title' => 'Original course',
            'content' => ['layout' => 'course', 'intro' => 'Introduction.', 'units' => [$unit]],
        ];
        $page = ['type' => 'page', 'title' => 'Page', 'content' => ['body' => 'Original page.']];
        $spec = [
            'course' => ['fullname' => 'Original course'],
            'sections' => [['title' => 'Activities', 'modules' => [$page, $course]]],
        ];
        $review = scorm\draft_editor::for_review($spec);
        $this->assertSame(['Original course'], array_column($review['packages'], 'title'));
        $this->assertStringContainsString('COURSETITAN_CONTENT', $review['players']['course']);
        $this->assertStringContainsString('Content-Security-Policy', $review['players']['course']);

        $text = "An updated paragraph.\n\nCode example:\n</script>";
        $edited = scorm\draft_editor::apply($spec, [[
            'title' => 'Revised course',
            'units/0/lessons/0/slides/0/body' => $text,
            'units/0/lessons/0/questions/0/options/0/is_correct' => false,
            'units/0/lessons/0/questions/0/options/1/is_correct' => true,
            'units/0/lessons/0/questions/0/options/1/feedback' => 'Correct!',
        ]]);
        $this->assertSame('Revised course', $edited['course']['fullname']);
        $this->assertSame($page, $edited['sections'][0]['modules'][0]);
        $package = $edited['sections'][0]['modules'][1];
        $files = scorm\package_builder::files($package['title'], $package['content']);
        $data = json_decode($files['content.json'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Revised course', $data['title']);
        $this->assertSame($text, $data['units'][0]['lessons'][0]['slides'][0]['body']);
        $this->assertSame(['Original source.'], $data['units'][0]['lessons'][0]['source_quotes']);
        $answer = $data['units'][0]['lessons'][0]['questions'][0]['options'][1];
        $this->assertTrue($answer['is_correct']);
        $this->assertSame('Correct!', $answer['feedback']);
        $this->assertStringNotContainsString($text, $files['index.html']);
    }

    /**
     * Invalid edits must leave the original SCORM draft available for correction.
     */
    public function test_review_rejects_structure_changes_and_invalid_answers(): void {
        $spec = [
            'course' => ['fullname' => 'Mixed course'],
            'sections' => [['title' => 'Activities', 'modules' => [[
                'type' => 'scorm', 'title' => 'Interactive lesson', 'content' => $this->content(),
            ]]]],
        ];
        foreach ([
            ['layout' => 'course'],
            ['blocks' => [['id' => str_repeat('a', 32), 'type' => 'script', 'placement' => 'after', 'text' => 'test']]],
            ['slides/3/title' => 'New slide'],
            ['questions/0/options/1/is_correct' => true],
            ['format:intro' => ['links' => [['label' => 'Intro', 'occurrence' => 0, 'url' => 'javascript:alert(1)']]]],
        ] as $fields) {
            try {
                scorm\draft_editor::apply($spec, [$fields]);
                $this->fail('Expected invalid SCORM edits to be rejected.');
            } catch (\moodle_exception $e) {
                $this->assertContains($e->errorcode, [
                    'scormreviewinvalid', 'scormreviewcontentinvalid', 'studio_invalid_format', 'studio_invalid_blocks',
                ]);
            }
        }
        $edited = scorm\draft_editor::apply($spec, [['title' => 'Revised lesson']]);
        $this->assertSame('Mixed course', $edited['course']['fullname']);
        $this->assertSame('Revised lesson', $edited['sections'][0]['modules'][0]['title']);
    }

    /**
     * Course options, edited assessments and uploaded images reach the portable ZIP.
     */
    public function test_review_authoring_options_reach_the_zip(): void {
        $lesson = ['title' => 'First lesson'] + $this->content();
        $unit = ['title' => 'First unit', 'intro' => 'Read the objectives.', 'lessons' => [$lesson]];
        $module = [
            'type' => 'scorm', 'title' => 'Interactive course',
            'content' => ['layout' => 'course', 'intro' => 'Introduction.', 'units' => [$unit]],
        ];
        $spec = ['sections' => [['title' => 'Activities', 'modules' => [$module]]]];
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lC0AAAAASUVORK5CYII=';
        $questions = $lesson['questions'];
        $questions[] = ['heading' => 'Final check', 'text' => 'What happens next?'] + $questions[0];
        $blocks = [
            ['id' => str_repeat('a', 32), 'type' => 'callout', 'placement' => 'before', 'text' => 'Check the queue.'],
            ['id' => str_repeat('b', 32), 'type' => 'divider', 'placement' => 'after', 'text' => ''],
            [
                'id' => str_repeat('c', 32), 'type' => 'image', 'placement' => 'after', 'text' => '',
                'image' => ['src' => 'data:image/png;base64,' . $png, 'alt' => 'Block image'],
            ],
            ['id' => str_repeat('d', 32), 'type' => 'accordion', 'placement' => 'after', 'text' => 'Open it', 'detail' => 'Explanation.'],
            ['id' => str_repeat('e', 32), 'type' => 'video', 'placement' => 'after', 'text' => 'Watch',
                'url' => 'https://media.example.org/lesson.mp4'],
            ['id' => str_repeat('f', 32), 'type' => 'knowledgecheck', 'placement' => 'before', 'text' => 'Choose one',
                'options' => $questions[0]['options']],
        ];
        $revised = scorm\draft_editor::apply($spec, [[
            'show_navigation' => false,
            'units/0/lessons/0/slides/0/blocks' => $blocks,
            'certificate_enabled' => true,
            'certificate_title' => 'Training completed',
            'image' => ['src' => 'data:image/png;base64,' . $png, 'alt' => 'Overview diagram', 'align' => 'full'],
            'order:units/0/lessons/0/slides' => [2, 1, 0],
            'units/0/lessons/0/slides/0/title' => 'Last screen',
            'format:units/0/lessons/0/slides/0/title' => [
                'font' => 'serif',
                'size' => 24,
                'links' => [['label' => 'Last', 'occurrence' => 0, 'url' => 'https://example.org/reference']],
            ],
            'units/0/lessons/0/questions' => $questions,
            'units/0/lessons/0/slides/0/image' => ['src' => 'data:image/png;base64,' . $png, 'alt' => 'Queue diagram'],
        ]]);
        $content = $revised['sections'][0]['modules'][0]['content'];
        $path = make_request_directory() . '/review.zip';
        scorm\package_builder::build($path, $module['title'], $content);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        try {
            $data = json_decode($zip->getFromName('content.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame(false, $data['show_navigation']);
            $this->assertTrue($data['certificate_enabled']);
            $this->assertSame('Training completed', $data['certificate_title']);
            $lesson = $data['units'][0]['lessons'][0];
            $this->assertSame($questions, $lesson['questions']);
            $this->assertSame('Last screen', $lesson['slides'][2]['title']);
            $blocks[2]['image']['src'] = 'images/screen-3.png';
            $this->assertSame($blocks, $lesson['slides'][2]['blocks']);
            $this->assertSame(base64_decode($png), $zip->getFromName('images/screen-3.png'));
            $this->assertStringContainsString('<file href="images/screen-3.png"/>', $zip->getFromName('imsmanifest.xml'));
            $this->assertStringContainsString('coursetitanBlocks', $zip->getFromName('format.js'));
            $this->assertSame([
                'font' => 'serif',
                'size' => 24,
                'links' => [['url' => 'https://example.org/reference', 'label' => 'Last', 'occurrence' => 0]],
            ], $lesson['slides'][2]['format']['title']);
            $this->assertSame(['src' => 'images/screen-2.png', 'alt' => 'Queue diagram'], $lesson['slides'][2]['image']);
            $this->assertSame(['src' => 'images/screen-1.png', 'alt' => 'Overview diagram', 'align' => 'full'], $data['image']);
            $this->assertSame(base64_decode($png), $zip->getFromName('images/screen-1.png'));
            $this->assertStringContainsString('<file href="images/screen-1.png"/>', $zip->getFromName('imsmanifest.xml'));
        } finally {
            $zip->close();
        }
    }

    /** An image description corrected after duplicating a slide reaches the published ZIP. */
    public function test_image_validation_after_structural_edits(): void {
        $lesson = $this->content();
        $module = ['type' => 'scorm', 'title' => 'Lesson', 'content' => $lesson];
        $spec = ['sections' => [['modules' => [$module]]]];
        $slides = $lesson['slides'];
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lC0AAAAASUVORK5CYII=';
        $image = ['src' => 'data:image/png;base64,' . $png, 'alt' => ''];
        $slides[0]['image'] = $image;
        $image['alt'] = 'Stock record';
        $updated = scorm\draft_editor::apply($spec, [['slides' => $slides, 'slides/0/image' => $image]]);
        $files = scorm\package_builder::files('Lesson', $updated['sections'][0]['modules'][0]['content']);
        $export = json_decode($files['content.json'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Stock record', $export['slides'][0]['image']['alt']);
        $this->assertSame(base64_decode($png), $files[$export['slides'][0]['image']['src']]);
        $this->expectException(\moodle_exception::class);
        scorm\draft_editor::apply($spec, [['slides' => $slides]]);
    }

    /**
     * Image metadata cannot be used to package another file type.
     */
    public function test_review_rejects_an_image_with_spoofed_bytes(): void {
        $spec = ['sections' => [['title' => 'Activities', 'modules' => [[
            'type' => 'scorm', 'title' => 'Interactive lesson', 'content' => $this->content(),
        ]]]]];
        $this->expectException(\moodle_exception::class);
        scorm\draft_editor::apply($spec, [[
            'slides/0/image' => ['src' => 'data:image/png;base64,' . base64_encode('<script>bad()</script>'), 'alt' => ''],
        ]]);
    }

    /**
     * Moodle imports the generated package into a real course section.
     */
    public function test_native_activity_creation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $spec = [
            'course' => ['fullname' => 'SCORM course', 'shortname' => 'SCORM', 'summary_html' => ''],
            'sections' => [[
                'title' => 'Lesson', 'summary_html' => '', 'modules' => [[
                    'type' => 'scorm', 'title' => 'Interactive lesson', 'content' => $this->content(),
                ]],
            ]],
        ];
        $course = (new course_builder())->build($spec);
        $scorm = $DB->get_record('scorm', ['course' => $course->id], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('scorm', $scorm->id, $course->id, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        $sco = $DB->get_record('scorm_scoes', ['id' => $scorm->launch, 'scorm' => $scorm->id], '*', MUST_EXIST);
        $this->assertSame('index.html', $sco->launch);
        $this->assertSame('sco', $sco->scormtype);
        $fs = get_file_storage();
        $this->assertTrue($fs->file_exists($context->id, 'mod_scorm', 'package', 0, '/', 'coursetitan.zip'));
        $this->assertTrue($fs->file_exists($context->id, 'mod_scorm', 'content', 0, '/', 'index.html'));
        $this->assertTrue($fs->file_exists($context->id, 'mod_scorm', 'content', 0, '/', 'content.json'));
    }
}
