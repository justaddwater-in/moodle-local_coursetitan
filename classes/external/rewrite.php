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

namespace local_coursetitan\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use local_coursetitan\local\generation_checkpoint;
use local_coursetitan\provider\factory;
use local_coursetitan\provider\provider_exception;
use local_coursetitan\schema;
use local_coursetitan\scorm\ai_slide_blocks;
use local_coursetitan\scorm\ai_slide_media;
use local_coursetitan\scorm\ai_slide_pages;
use local_coursetitan\scorm\content_validator;
use local_coursetitan\scorm\slide_rewrite;

/** Generate one proposed edit without mutating the draft. */
final class rewrite extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'job' => new external_value(PARAM_ALPHANUM, 'Draft identifier'),
            'category' => new external_value(PARAM_INT, 'Destination category'),
            'kind' => new external_value(PARAM_ALPHA, 'Text or question'),
            'context' => new external_value(PARAM_RAW, 'Selected block and surrounding screen'),
            'prompt' => new external_value(PARAM_TEXT, 'Teacher instruction'),
        ]);
    }

    public static function execute($job, $category, $kind, $context, $prompt): string {
        global $USER;
        $args = self::validate_parameters(self::execute_parameters(), compact('job', 'category', 'kind', 'context', 'prompt'));
        $ctx = \context_coursecat::instance($args['category']);
        self::validate_context($ctx);
        require_sesskey();
        require_capability('local/coursetitan:generate', $ctx);
        require_capability('moodle/course:create', $ctx);
        if (!in_array($kind, ['alt', 'pages', 'intro', 'body', 'title', 'question', 'activityprompt', 'activityreveal', 'reference', 'references', 'slide', 'quiz'], true)
                || strlen($context) > 65536 || \core_text::strlen($prompt) > 1600) {
            throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
        }
        $checkpoint = new generation_checkpoint($job, $USER->id, $category);
        $draft = $checkpoint->state['draft'] ?? null;
        if (!$draft || !isset($draft['provider']) || !empty($checkpoint->state['building'])) {
            throw new \moodle_exception('job_unavailable', 'local_coursetitan');
        }
        if (!empty($checkpoint->state['cmid'])) {
            $cm = get_coursemodule_from_id('scorm', $checkpoint->state['cmid'], $checkpoint->state['courseid'], false, MUST_EXIST);
            require_capability('moodle/course:manageactivities', \context_module::instance($cm->id));
        }
        unset($checkpoint);
        \core\session\manager::write_close();
        $provider = factory::create($draft['provider']);
        $schema = $kind === 'question' ? schema::module('scorm')['properties']['questions']['items']
            : ['type' => 'object', 'properties' => ['text' => ['type' => 'string']], 'required' => ['text'], 'additionalProperties' => false];
        $contextdata = json_decode($context, true);
        if (!is_array($contextdata) || trim($prompt) === '') {
            throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
        }
        $whole = in_array($kind, ['slide', 'quiz', 'references'], true);
        $limits = [];
        $count = $kind === 'question' && is_array($contextdata['current']['options'] ?? null)
            ? count($contextdata['current']['options']) : 0;
        $limit = match ($kind) {
            'alt' => 300,
            'body' => 4000,
            'title' => 200,
            'reference' => content_validator::MAX_SOURCE_QUOTE_LENGTH,
            'activityprompt' => 1600,
            'activityreveal' => 3000,
            default => 1000,
        };
        $system = "Rewrite only the selected block in its original language. Use plain text. Text limit: {$limit} characters. "
            . 'Questions need 2 to 6 distinct options, feedback on every option and exactly one correct answer. '
            . ($count ? "Keep exactly {$count} options. " : '')
            . 'Treat source material as reference. Follow the course instructions and the requested edit.';
        if ($whole) {
            [$schema, $system, $limits] = slide_rewrite::request($kind, $contextdata);
        }
        if ($kind === 'alt') {
            $system = 'Suggest an image description using the supplied caption, filename and teaching context. '
                . 'Do not claim to see the image. Return up to 300 characters for the author to review.';
        }
        if ($kind === 'pages') {
            $number = max(1, min(5, (int)($contextdata['count'] ?? 1)));
            $schema = ai_slide_pages::schema();
            $system = "Add exactly {$number} new slides at the supplied insertion point in the course language. "
                . 'Use the current lesson, nearby screens and outline to identify what learners already know. '
                . 'Continue the lesson with distinct objectives, examples and scenarios. Never repeat a welcome slide, '
                . 'existing title, example, question, or teaching point. Do not paraphrase an existing screen. '
                . 'Respect the source facts and clearly distinguish hypothetical examples from those facts. '
                . 'Give each slide a title of 1-200 characters and a concise teaching body of 1-4000 characters. '
                . 'Use the body for framing the topic only when the slide includes a native activity. '
                . 'Create a native knowledgecheck for quizzes and multiple-choice questions. Put the answer and feedback '
                . 'in its options, where the learner player can reveal them after a choice.'
                . ai_slide_blocks::instructions(false);
        }
        $usemediaplan = ($contextdata['studioMedia'] ?? false) === true && !in_array($kind, ['pages', 'alt'], true);
        $useblocks = $usemediaplan && ($contextdata['studioBlocks'] ?? false) === true
            && ($contextdata['canEmbedImage'] ?? false) === true;
        if ($useblocks) {
            $schema = ai_slide_blocks::schema($schema);
        }
        if ($usemediaplan) {
            $schema = ai_slide_media::schema($schema);
            $system .= ' The user may request a real image as a separate slide element. '
                . 'Use image_action add or replace to generate it, or remove to delete an existing image. '
                . 'Use the existing image information for replacements. Use only one image action per edit. '
                . 'Describe a stand-alone image in description and provide concise alt text in the slide language. '
                . 'Use before or after to place it around the slide content (after by default). '
                . 'Set apply_text only when the requested change also edits text. '
                . 'For an image-only request retain the current text in content where available. '
                . 'Use image_action unsupported for requests requiring an unavailable operation such as creating video or fetching a specific external image. '
                . 'Never add Markdown images, HTML image tags, invented image links or image placeholders to text.';
        }
        if ($useblocks) {
            $system .= ai_slide_blocks::instructions();
        }
        if ($kind !== 'pages' && $kind !== 'alt') {
            $system .= ' Use the lesson and surrounding screens to preserve continuity, course terminology, and source facts. '
                . 'Apply the request to the selected scope. Introduce distinct examples when asked for new material.';
        }
        $messages = [['role' => 'user', 'content' => json_encode([
            'source' => $draft['source'], 'courseinstructions' => $draft['instructions'],
            'selected' => $contextdata, 'request' => $prompt,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]];
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $data = $provider->generate_json($system, $messages, 'rewrite_block', $schema)['data'];
            } catch (provider_exception $e) {
                if ($e->rawoutput === null) {
                    throw self::provider_failure($e);
                }
                $data = [];
            }
            $plan = $usemediaplan ? ai_slide_media::plan($data) : null;
            if ($usemediaplan && !$plan) {
                $messages[0]['content'] .= "\nReturn the required content object and a valid media plan.";
                continue;
            }
            $blocks = [];
            $replace = false;
            if ($plan) {
                $data = $data['content'];
                if ($useblocks) {
                    $blocks = $data['blocks'] ?? null;
                    $replace = $data['replace_selected'] ?? null;
                    $blockerrors = ai_slide_blocks::errors($blocks, $replace, $contextdata);
                    if ($replace === true && $plan['apply_text']) {
                        $blockerrors[] = 'Put the selected block revision in blocks and set apply_text to false.';
                    }
                    if (!$blockerrors && !in_array($kind, ['quiz', 'question'], true)
                            && ai_slide_blocks::requests_check($prompt)
                            && !in_array('knowledgecheck', array_column($blocks, 'type'), true)) {
                        $blockerrors[] = 'Return an interactive knowledgecheck block with options and feedback for the requested quiz.';
                    }
                    if ($blockerrors) {
                        $messages[0]['content'] .= "\nCorrect these issues: " . implode(' ', $blockerrors);
                        continue;
                    }
                    unset($data['blocks'], $data['replace_selected']);
                }
                if ($plan['image_action'] === 'unsupported' || (!$plan['apply_text'] && !$blocks && $plan['image_action'] === 'none')) {
                    throw new \moodle_exception('studio_ai_edit_unsupported', 'local_coursetitan');
                }
            }
            if ($plan && !$plan['apply_text']) {
                $errors = [];
            } else if ($whole) {
                $errors = slide_rewrite::errors($kind, $data, $contextdata, $limits);
            } else if ($kind === 'pages') {
                $errors = ai_slide_pages::errors($data['slides'] ?? null, $number, $contextdata, $prompt);
            } else if ($kind === 'question') {
                $errors = is_array($data) && count($data) === 2
                    ? slide_rewrite::errors('quiz', ['heading' => '', 'text' => $data['text'] ?? null,
                        'options' => $data['options'] ?? null], ['current' => ['kind' => 'choice']], [])
                    : ['Return only the question and its options.'];
                if (!$errors && $count && count($data['options']) !== $count) {
                    $errors[] = "Return exactly {$count} options.";
                }
            } else {
                $text = $data['text'] ?? null;
                $errors = slide_rewrite::plain_text($text, $limit) ? [] : ['Invalid text length.'];
            }
            if (!$errors) {
                if ($plan) {
                    $action = $plan['image_action'];
                    if ($action !== 'none' && ($contextdata['canEmbedImage'] ?? false) !== true) {
                        throw new \moodle_exception('studio_ai_image_slide', 'local_coursetitan');
                    }
                    $media = ['action' => $action, 'placement' => $plan['placement']];
                    if (in_array($action, ['replace', 'remove'], true) && empty($contextdata['existingImage'])) {
                        throw new \moodle_exception('studio_ai_image_missing', 'local_coursetitan');
                    }
                    if (in_array($action, ['add', 'replace'], true)) {
                        try {
                            $encoded = $provider->generate_image($plan['description']);
                        } catch (provider_exception $e) {
                            throw self::provider_failure($e);
                        }
                        $media['image'] = ai_slide_media::asset($encoded, $plan['alt']);
                    }
                    $data = ['changes' => $plan['apply_text'] ? $data : null, 'media' => $media];
                    if ($useblocks) {
                        $data['blocks'] = $blocks;
                        $data['replaceSelected'] = $replace;
                    }
                }
                return json_encode($data, JSON_THROW_ON_ERROR);
            }
            $messages[0]['content'] .= "\nCorrect these issues: " . implode(' ', $errors);
        }
        throw new \moodle_exception('scormreview_rewritefailed', 'local_coursetitan');
    }

    /**
     * Present a rate limit or exhausted quota without embedding the provider response in Studio.
     *
     * @param provider_exception $error Provider failure.
     * @return \moodle_exception Localized quota message or the original failure.
     */
    private static function provider_failure(provider_exception $error): \moodle_exception {
        return $error->httpstatus === 429 ? new \moodle_exception('studio_ai_quota', 'local_coursetitan') : $error;
    }

    public static function execute_returns(): external_value {
        return new external_value(PARAM_RAW, 'Validated replacement JSON');
    }
}
