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
 * Validate the AI media proposal and turn provider bytes into a portable slide asset.
 *
 * @package local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ai_slide_media {
    /**
     * Extend a text-response schema with an optional action on one image.
     *
     * @param array $content Text response schema.
     * @return array Combined response schema.
     */
    public static function schema(array $content): array {
        $fields = [
            'apply_text' => ['type' => 'boolean'],
            'image_action' => ['type' => 'string', 'enum' => ['none', 'add', 'replace', 'remove', 'unsupported']],
            'description' => ['type' => 'string'],
            'alt' => ['type' => 'string'],
            'placement' => ['type' => 'string', 'enum' => ['before', 'after']],
        ];
        return [
            'type' => 'object',
            'properties' => [
                'content' => $content,
                'plan' => [
                    'type' => 'object', 'properties' => $fields, 'required' => array_keys($fields), 'additionalProperties' => false,
                ],
            ],
            'required' => ['content', 'plan'],
            'additionalProperties' => false,
        ];
    }

    /**
     * Independently validate the provider's proposed operation.
     *
     * @param mixed $result Response envelope.
     * @return array|null Validated plan or null for an invalid response.
     */
    public static function plan($result): ?array {
        $plan = $result['plan'] ?? null;
        if (!is_array($result) || count($result) !== 2 || !is_array($result['content'] ?? null)
                || !is_array($plan) || count($plan) !== 5 || !is_bool($plan['apply_text'] ?? null)
                || !in_array($plan['image_action'] ?? null, ['none', 'add', 'replace', 'remove', 'unsupported'], true)
                || !in_array($plan['placement'] ?? null, ['before', 'after'], true)
                || !is_string($plan['description'] ?? null) || !is_string($plan['alt'] ?? null)
                || \core_text::strlen($plan['description']) > 1600 || \core_text::strlen($plan['alt']) > 300) {
            return null;
        }
        if (in_array($plan['image_action'], ['add', 'replace'], true)
                && (!slide_rewrite::plain_text($plan['description'], 1600) || !slide_rewrite::plain_text($plan['alt'], 300))) {
            return null;
        }
        return $plan;
    }

    /**
     * Construct a validated, self-contained image from the provider response.
     *
     * @param string $encoded Base64 image data.
     * @param string $alt Alternative text.
     * @return array Moodle draft image.
     */
    public static function asset(string $encoded, string $alt): array {
        if (strlen($encoded) > 12 * 1024 * 1024) {
            throw new \moodle_exception('studio_ai_image_failed', 'local_coursetitan');
        }
        $bytes = base64_decode($encoded, true);
        $info = $bytes ? @getimagesizefromstring($bytes) : false;
        if (!$info || !in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)
                || min($info[0], $info[1]) < 1 || max($info[0], $info[1]) > 4096) {
            throw new \moodle_exception('studio_ai_image_failed', 'local_coursetitan');
        }

        $mime = $info['mime'];
        if (strlen($bytes) > slide_image::MAX_BYTES && function_exists('imagecreatefromstring')) {
            $source = @imagecreatefromstring($bytes);
            if ($source) {
                $scale = min(1, 1280 / max($info[0], $info[1]));
                $target = imagescale($source, max(1, (int) ($info[0] * $scale)), max(1, (int) ($info[1] * $scale)));
                if ($target) {
                    ob_start();
                    try {
                        imagejpeg($target, null, 75);
                        $bytes = ob_get_contents();
                        $mime = 'image/jpeg';
                    } finally {
                        ob_end_clean();
                    }
                }
            }
        }
        $image = ['src' => 'data:' . $mime . ';base64,' . base64_encode($bytes), 'alt' => trim($alt), 'align' => 'center'];
        if (!slide_image::decode($image)) {
            throw new \moodle_exception('studio_ai_image_failed', 'local_coursetitan');
        }
        return $image;
    }
}
