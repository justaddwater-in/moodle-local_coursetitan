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
 * Master JSON Schemas for the course template.
 *
 * These are the "templates" the LLM must fill. They describe teaching content
 * only; Moodle internals (ids, formats, grading settings) are added later by
 * course_builder. Every schema obeys the strictest common subset of OpenAI
 * strict mode and Anthropic structured outputs: all properties required,
 * additionalProperties false, no numeric/length constraints. Counts and other
 * semantic rules are enforced by validator instead.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class schema {
    /** @var string[] Module types supported in this version. */
    const MODULE_TYPES = ['page', 'quiz', 'forum', 'scorm'];

    /** @var string[] Original activity types. */
    const STANDARD_TYPES = ['page', 'quiz', 'forum'];

    /** @var string[] Question types supported in this version. */
    const QUESTION_TYPES = ['multichoice', 'truefalse'];

    /**
     * Outline: course metadata, sections, and the module list per section.
     *
     * @param array $types Allowed activity types.
     * @return array
     */
    public static function outline(array $types = self::MODULE_TYPES): array {
        return self::obj([
            'course' => self::obj([
                'fullname' => self::str('Full course title.'),
                'shortname' => self::str('Short course name, max 30 characters.'),
                'summary_html' => self::str('Course description as simple HTML (2-4 sentences).'),
            ]),
            'sections' => self::arr(self::obj([
                'title' => self::str('Section (topic) title.'),
                'summary_html' => self::str('One or two sentences describing the section, as simple HTML.'),
                'modules' => self::arr(self::obj([
                    'type' => ['type' => 'string', 'enum' => $types],
                    'title' => self::str('Activity title shown on the course page.'),
                    'brief' => self::str('What this activity must cover: key concepts, facts and learning '
                        . 'objectives drawn from the source material. 2-5 sentences.'),
                ])),
            ])),
        ]);
    }

    /**
     * Plan only the sections of a detailed course.
     *
     * @param bool $mixed Whether the plan must identify where to include SCORM.
     * @return array
     */
    public static function course_plan(bool $mixed = false): array {
        $outline = self::outline()['properties'];
        $section = [
            'title' => self::str('Section title.'),
            'summary_html' => self::str('Section description with concrete learning objectives in simple HTML.'),
            'sources' => self::arr(self::str('Exact source excerpt ID from the catalog.')),
        ];
        if ($mixed) {
            $section['include_scorm'] = ['type' => 'boolean', 'description' => 'Whether to plan a SCORM activity here.'];
        }
        return self::obj([
            'course' => $outline['course'],
            'excluded_sources' => self::arr(self::obj([
                'id' => self::str('Exact source excerpt ID outside the requested scope.'),
                'reason' => self::str('Brief explanation of which material is outside scope and why.'),
            ])),
            'sections' => self::arr(self::obj($section)),
        ]);
    }

    /**
     * Plan the activities for a single section of a detailed course.
     *
     * @param array $types Allowed activity types.
     * @param bool $sourceled Whether to request concrete source details for each lesson.
     * @return array
     */
    public static function section_plan(array $types, bool $sourceled = false): array {
        $module = self::outline($types)['properties']['sections']['items']['properties']['modules']['items']['properties'];
        $module['sources'] = self::arr(self::str('Exact source excerpt ID assigned to this section.'));
        if ($sourceled) {
            $module['source_details'] = self::arr(self::obj([
                'source' => self::str('Exact ID of the source excerpt containing this detail.'),
                'text' => self::str('Short exact excerpt carrying a significant detail the lesson must teach.'),
            ]));
        }
        return self::obj(['modules' => self::arr(self::obj($module))]);
    }

    /**
     * Compact source notes for planning.
     *
     * @return array
     */
    public static function source_notes(): array {
        return self::obj(['notes' => self::str('Concise source notes for a course planner.')]);
    }

    /**
     * Schema for one module's content.
     *
     * @param string $type One of MODULE_TYPES.
     * @param bool $fullcourse Include the in-screen activity format used by full-course SCORM.
     * @return array
     */
    public static function module(string $type, bool $fullcourse = false): array {
        switch ($type) {
            case 'page':
                return self::obj([
                    'intro' => self::str('One-sentence description of the page.'),
                    'content_html' => self::str('Full lesson content as HTML. Use h3/h4, p, ul/ol, li, strong, em, '
                        . 'table, blockquote. No scripts, styles, images or external links.'),
                ]);
            case 'quiz':
                return self::obj([
                    'intro' => self::str('One or two sentences telling learners what the quiz covers.'),
                    'questions' => self::arr(self::obj([
                        'type' => ['type' => 'string', 'enum' => self::QUESTION_TYPES],
                        'name' => self::str('Short internal name for the question bank.'),
                        'text_html' => self::str('Question text as simple HTML.'),
                        'options' => self::arr(self::obj([
                            'text' => self::str('Answer option text (plain text).'),
                            'is_correct' => ['type' => 'boolean'],
                            'feedback' => self::str('Feedback shown when this option is chosen.'),
                        ]), 'multichoice: 3-5 options with exactly one correct. truefalse: empty array.'),
                        'truefalse_answer' => ['type' => 'boolean',
                            'description' => 'truefalse: the correct answer. multichoice: ignored, use false.'],
                        'general_feedback' => self::str('Explanation shown after answering.'),
                    ])),
                ]);
            case 'scorm':
                $slide = [
                    'title' => self::str('Slide heading in plain text.'),
                    'body' => self::str($fullcourse
                        ? 'Substantial learner-facing teaching in short paragraphs separated by blank lines.'
                        : 'Teaching content in plain text, with paragraphs separated by newlines.'),
                ];
                if ($fullcourse) {
                    $slide['activities'] = self::arr(self::obj([
                        'type' => ['type' => 'string', 'enum' => \local_coursetitan\scorm\content_validator::ACTIVITY_TYPES],
                        'prompt' => self::str('Set up a worked problem, give a task, or ask for a decision. Do not give its answer.'),
                        'reveal' => self::str('Show the reasoning, expected output, or a model response learners can compare.'),
                    ]), 'Zero or one activity on this screen.');
                }
                return self::obj([
                    'intro' => self::str('Brief description in plain text.'),
                    'slides' => self::arr(self::obj($slide), '3-8 teaching slides.'),
                    'questions' => self::arr(self::obj([
                        'text' => self::str('Knowledge check question in plain text.'),
                        'options' => self::arr(self::obj([
                            'text' => self::str('Answer option in plain text.'),
                            'is_correct' => ['type' => 'boolean'],
                            'feedback' => self::str('Explanation in plain text.'),
                        ]), '3-4 distinct options, exactly one correct.'),
                    ]), '2-4 knowledge checks.'),
                ]);
            case 'forum':
                return self::obj([
                    'intro_html' => self::str('Discussion prompt as HTML: the question(s) learners should '
                        . 'discuss and what a good post includes.'),
                ]);
        }
        throw new \coding_exception('Unknown module type: ' . $type);
    }

    /**
     * Return only the teaching text for the screens that need expansion.
     *
     * @return array Structured provider response schema.
     */
    public static function scorm_screen_expansion(): array {
        return self::obj(['bodies' => self::arr(self::str('Expanded teaching text for one screen, in the requested order.'))]);
    }

    /**
     * Tiny schema used by the connection test.
     *
     * @return array
     */
    public static function ping(): array {
        return self::obj(['ok' => ['type' => 'boolean']]);
    }

    /**
     * Strict object: every property required, no extras.
     *
     * @param array $properties
     * @return array
     */
    private static function obj(array $properties): array {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }

    /**
     * String property with a description.
     *
     * @param string $description
     * @return array
     */
    private static function str(string $description): array {
        return ['type' => 'string', 'description' => $description];
    }

    /**
     * Array property.
     *
     * @param array $items
     * @param string|null $description
     * @return array
     */
    private static function arr(array $items, ?string $description = null): array {
        $a = ['type' => 'array', 'items' => $items];
        if ($description !== null) {
            $a['description'] = $description;
        }
        return $a;
    }
}
