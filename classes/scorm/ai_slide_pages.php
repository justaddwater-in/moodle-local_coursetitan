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

namespace local_coursetitan\scorm;

/**
 * Describe and validate a batch of new Studio slides.
 *
 * @package local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ai_slide_pages {
    /**
     * Describe the slides and their editable blocks.
     *
     * @return array Provider schema.
     */
    public static function schema(): array {
        $slide = ai_slide_blocks::schema([
            'type' => 'object',
            'properties' => ['title' => ['type' => 'string'], 'body' => ['type' => 'string']],
            'required' => ['title', 'body'],
            'additionalProperties' => false,
        ], false);
        return [
            'type' => 'object',
            'properties' => ['slides' => ['type' => 'array', 'items' => $slide]],
            'required' => ['slides'],
            'additionalProperties' => false,
        ];
    }

    /**
     * Validate the proposed sequence before sending it to the author.
     *
     * @param mixed $slides Proposed slides.
     * @param int $count Requested slide count.
     * @param array $context Existing course and lesson material.
     * @param string $prompt Author request.
     * @return string[] Validation failures for the provider to correct.
     */
    public static function errors($slides, int $count, array $context, string $prompt): array {
        if (!is_array($slides) || !array_is_list($slides) || count($slides) !== $count) {
            return ['Return the requested number of slides.'];
        }
        $seen = [];
        foreach (['outline', 'existingSlides'] as $key) {
            foreach (array_slice((array)($context[$key] ?? []), 0, 120) as $existing) {
                if (is_array($existing)) {
                    $seen[] = [self::normalize($existing['title'] ?? ''), self::normalize($existing['body'] ?? '')];
                }
            }
        }
        $hascheck = false;
        foreach ($slides as $index => $slide) {
            if (!is_array($slide) || count($slide) !== 3 || !slide_rewrite::plain_text($slide['title'] ?? null, 200)
                    || !slide_rewrite::plain_text($slide['body'] ?? null, 4000)) {
                return ['Return a valid title, body, and blocks list on every slide.'];
            }
            $errors = ai_slide_blocks::errors($slide['blocks'] ?? null, false, []);
            if ($errors) {
                return $errors;
            }
            $title = self::normalize($slide['title']);
            $body = self::normalize($slide['body']);
            foreach ($seen as [$existingtitle, $existingbody]) {
                if (($title !== '' && $title === $existingtitle) || self::overlaps($body, $existingbody)) {
                    return ['Slide ' . ($index + 1) . ' repeats existing or proposed material. '
                        . 'Replace it with a different objective, title, and example.'];
                }
            }
            $seen[] = [$title, $body];
            $check = in_array('knowledgecheck', array_column($slide['blocks'], 'type'), true);
            $hascheck = $hascheck || $check;
            if ((!$check && preg_match('/\b(?:knowledge check|quiz|multiple choice)\b/iu', $slide['title']))
                    || preg_match_all('/(?:^|\s)[A-F][).]\s+/u', $slide['body']) >= 2) {
                return ['Put the question, choices and feedback in a native knowledgecheck block. Keep its body as framing only.'];
            }
        }
        if (!$hascheck && ai_slide_blocks::requests_check($prompt)) {
            return ['The request calls for a quiz. Include a native knowledgecheck block.'];
        }
        return [];
    }

    /** Normalize editable text for comparisons. */
    private static function normalize($text): string {
        return is_string($text) ? trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', \core_text::strtolower($text)) ?? '') : '';
    }

    /** Detect copies and reused passages without rejecting shared course terminology. */
    private static function overlaps(string $body, string $existing): bool {
        if ($existing === '') {
            return false;
        }
        if ($body === $existing) {
            return true;
        }
        $phrases = static function(string $text): array {
            $words = explode(' ', $text);
            $result = [];
            for ($index = 0; $index + 4 < count($words); $index++) {
                $result[implode(' ', array_slice($words, $index, 5))] = true;
            }
            return $result;
        };
        $left = $phrases($body);
        $right = $phrases($existing);
        $shorter = min(count($left), count($right));
        return $shorter >= 8 && count(array_intersect_key($left, $right)) / $shorter >= 0.7;
    }
}
