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
 * Apply teacher edits to the SCORM content of a server-side course draft.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class draft_editor {
    /** @var string Relative field paths that the editor can change inside a lesson. */
    private const LESSON_FIELDS = 'intro|hide_intro|hide_source|source_quotes(?:/\d+)?|image|blocks|slides|slides/\d+/(?:title|body|image|blocks|activities/\d+/(?:prompt|reveal))'
        . '|questions(?:/\d+/(?:heading|text|blocks|options/\d+/(?:text|feedback|is_correct|pair)))?';

    /**
     * Find the SCORM activities, in the same order for review and course creation.
     *
     * @param array $spec Generated course.
     * @return array Ordered pairs of section and activity indexes.
     */
    private static function locations(array $spec): array {
        $locations = [];
        foreach ($spec['sections'] as $sectionindex => $section) {
            foreach ($section['modules'] as $moduleindex => $module) {
                if ($module['type'] === 'scorm') {
                    $locations[] = [$sectionindex, $moduleindex];
                }
            }
        }
        return $locations;
    }

    /**
     * Return only the SCORM data needed by the browser.
     *
     * @param array $spec Generated course.
     * @return array Preview packages and one player template per layout.
     */
    public static function for_review(array $spec): array {
        $packages = [];
        $players = [];
        foreach (self::locations($spec) as [$sectionindex, $moduleindex]) {
            $module = $spec['sections'][$sectionindex]['modules'][$moduleindex];
            $course = ($module['content']['layout'] ?? '') === 'course';
            $player = $course ? 'course' : 'lesson';
            $players[$player] ??= package_builder::preview_template($course);
            $packages[] = [
                'section' => $course ? '' : $spec['sections'][$sectionindex]['title'],
                'title' => $module['title'],
                'content' => $module['content'],
                'player' => $player,
            ];
        }
        return [
            'packages' => $packages,
            'players' => $players,
            'limits' => [
                'imageBytes' => slide_image::MAX_BYTES,
                'videoBytes' => slide_video::MAX_BYTES,
                'totalVideoBytes' => slide_video::MAX_TOTAL_BYTES,
                'totalImageBytes' => slide_image::MAX_TOTAL_BYTES,
                'minQuestions' => content_validator::MIN_QUESTIONS,
                'maxQuestions' => content_validator::MAX_QUESTIONS,
                'maxSlides' => content_validator::MAX_AUTHORED_SLIDES,
            ],
        ];
    }

    /**
     * Update a copy of the course spec using the allowed fields of each package.
     *
     * @param array $spec Generated course.
     * @param array $edits Package index to field path/value map.
     * @return array Revised course spec.
     */
    public static function apply(array $spec, array $edits, bool $publishing = true): array {
        $locations = self::locations($spec);
        foreach ($edits as $index => $fields) {
            if (!isset($locations[$index]) || !is_array($fields)) {
                throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            [$sectionindex, $moduleindex] = $locations[$index];
            $module = &$spec['sections'][$sectionindex]['modules'][$moduleindex];
            $course = ($module['content']['layout'] ?? '') === 'course';
            $pattern = $course
                ? 'intro|hide_intro|hide_completion|image|blocks|certificate_enabled|certificate_title|units/\d+/(?:title|intro|hide_intro|image|blocks|lessons/\d+/(?:title|' . self::LESSON_FIELDS . '))'
                : self::LESSON_FIELDS;
            $orders = [];
            foreach ($fields as $path => $value) {
                if (is_string($path) && str_starts_with($path, 'order:')) {
                    $orders[substr($path, 6)] = $value;
                    continue;
                }
                $formatting = is_string($path) && str_starts_with($path, 'format:');
                if ($formatting) {
                    $path = substr($path, 7);
                    if (!preg_match('~(?:^|/)(?:title|intro|body|text|prompt|reveal)\z~', $path)
                            || str_contains($path, '/options/')) {
                        throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
                    }
                }
                if ($path === 'theme' && !$formatting) {
                    if (!in_array($value, ['clean', 'corporate', 'botanical', 'midnight'], true)) {
                        throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
                    }
                    $module['content']['theme'] = $value;
                    continue;
                }
                if ($path === 'title' && $formatting) {
                    $module['content']['format']['title'] = self::text_format($value);
                    continue;
                }
                if ($path === 'title') {
                    if (!is_string($value) || trim($value) === '' || \core_text::strlen($value) > 254) {
                        throw new \moodle_exception('scormreviewtitleinvalid', 'local_coursetitan');
                    }
                    $module['title'] = $value;
                    if ($course) {
                        $spec['course']['fullname'] = $value;
                    }
                    continue;
                }

                if (!is_string($path) || !preg_match('~\A(?:show_navigation|' . $pattern . ')\z~', $path)) {
                    throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
                }

                $keys = explode('/', $path);
                $key = array_pop($keys);
                $parent = &$module['content'];
                foreach ($keys as $part) {
                    if (!isset($parent[$part]) || !is_array($parent[$part])) {
                        throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
                    }
                    $parent = &$parent[$part];
                }
                if ($formatting) {
                    if (!is_string($parent[$key] ?? null)) {
                        throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
                    }
                    $parent['format'][$key] = self::text_format($value);
                    unset($parent);
                    continue;
                }
                if ($key === 'slides' || $key === 'questions') {
                    $value = self::screen_list($value, $key);
                }
                if ($key === 'blocks') {
                    $value = self::content_blocks($value);
                }
                if ($key === 'image' && $value !== null) {
                    $value = self::validate_image($value);
                }
                $valid = match ($key) {
                    'image' => true,
                    'heading', 'certificate_title' => is_string($value),
                    'show_navigation', 'certificate_enabled', 'hide_intro', 'hide_source', 'hide_completion' => is_bool($value),
                    'questions', 'blocks', 'source_quotes' => is_array($value),
                    default => isset($parent[$key]) && gettype($parent[$key]) === gettype($value),
                };
                if (!$valid) {
                    throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
                }
                $parent[$key] = $value;
                unset($parent);
            }
            uksort($orders, static fn($a, $b) => strlen($b) <=> strlen($a));
            foreach ($orders as $path => $order) {
                self::apply_order($module['content'], $course, $path, $order);
            }
            unset($module);
        }

        $imagebytes = 0;
        $videobytes = 0;
        foreach ($locations as [$sectionindex, $moduleindex]) {
            $module = $spec['sections'][$sectionindex]['modules'][$moduleindex];
            self::check_final_media($module['content'], $imagebytes, $videobytes, $publishing);
            $errors = content_validator::validate($module['content'], true);
            if ($errors) {
                throw new \moodle_exception('scormreviewcontentinvalid', 'local_coursetitan', '', [
                    'title' => $module['title'],
                    'errors' => implode(' ', $errors),
                ]);
            }
        }
        return $spec;
    }

    /** Check the effective media after applying list replacements and field edits. */
    private static function check_final_media(array $node, int &$bytes, int &$videobytes, bool $publishing): void {
        if ($publishing && ($node['type'] ?? '') === 'video' && empty($node['url']) && empty($node['video'])) {
            throw new \moodle_exception('studio_video_invalid', 'local_coursetitan');
        }
        if ($publishing && ($node['type'] ?? '') === 'knowledgecheck') {
            if (trim($node['text']) === '' || in_array('', array_map('trim', array_column($node['options'], 'text')), true)) {
                throw new \moodle_exception('studio_quiz_invalid', 'local_coursetitan');
            }
        }
        if (isset($node['video'])) {
            $decoded = slide_video::decode($node['video']);
            if (!$decoded) {
                throw new \moodle_exception('studio_video_file_invalid', 'local_coursetitan');
            }
            $videobytes += strlen($decoded[1]);
            if ($videobytes > slide_video::MAX_TOTAL_BYTES) {
                throw new \moodle_exception('studio_video_total', 'local_coursetitan');
            }
        }
        if (isset($node['image'])) {
            $image = $node['image'];
            $decoded = slide_image::decode($image);
            if (!$decoded) {
                throw new \moodle_exception('scormreview_imageinvalid', 'local_coursetitan');
            }
            if ($publishing && trim($image['alt']) === '') {
                throw new \moodle_exception('scormreview_imageplacement', 'local_coursetitan');
            }
            $bytes += strlen($decoded[1]);
            if ($bytes > slide_image::MAX_TOTAL_BYTES) {
                throw new \moodle_exception('scormreview_imagetotal', 'local_coursetitan');
            }
        }
        foreach (['units', 'lessons', 'slides', 'questions', 'blocks'] as $key) {
            foreach ($node[$key] ?? [] as $child) {
                if (is_array($child)) {
                    self::check_final_media($child, $bytes, $videobytes, $publishing);
                }
            }
        }
    }

    /** Accept authored screen lists while retaining the same media and style checks as individual edits. */
    private static function screen_list($list, string $key): array {
        $limit = $key === 'slides' ? content_validator::MAX_AUTHORED_SLIDES : content_validator::MAX_QUESTIONS;
        if (!is_array($list) || !array_is_list($list) || count($list) > $limit) {
            throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
        }
        foreach ($list as &$screen) {
            if (!is_array($screen)) {
                throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            $allowed = $key === 'slides' ? ['title', 'body', 'activities', 'image'] : ['heading', 'text', 'options', 'kind', 'points', 'retry'];
            $screen = array_intersect_key($screen, array_flip(array_merge($allowed, ['id', 'blocks', 'format'])));
            if (isset($screen['id']) && (!is_string($screen['id']) || !preg_match('/\A[a-f0-9]{32}\z/', $screen['id']))) {
                throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            if (isset($screen['blocks'])) {
                $screen['blocks'] = self::content_blocks($screen['blocks']);
            }
            if (isset($screen['image'])) {
                $screen['image'] = self::validate_image($screen['image']);
            }
            if (isset($screen['format'])) {
                if (!is_array($screen['format'])) {
                    throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
                }
                $screen['format'] = array_map([self::class, 'text_format'], array_intersect_key(
                    $screen['format'], array_flip(['title', 'body', 'text'])));
            }
            foreach (['activities' => ['type', 'prompt', 'reveal'], 'options' => ['text', 'feedback', 'is_correct', 'pair']] as $field => $keys) {
                if (!isset($screen[$field])) {
                    continue;
                }
                if (!is_array($screen[$field]) || !array_is_list($screen[$field])) {
                    throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
                }
                foreach ($screen[$field] as &$entry) {
                    if (!is_array($entry)) {
                        throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
                    }
                    $format = $entry['format'] ?? [];
                    $entry = array_intersect_key($entry, array_flip($keys));
                    if ($field === 'activities' && is_array($format) && $format) {
                        $entry['format'] = array_map([self::class, 'text_format'], array_intersect_key(
                            $format, array_flip(['prompt', 'reveal'])));
                    }
                }
                unset($entry);
            }
        }
        return $list;
    }

    /**
     * Validate one uploaded raster image and charge it against the draft budget.
     *
     * @param mixed $value Submitted image.
     * @return array Validated image.
     */
    private static function validate_image($value): array {
        $decoded = slide_image::decode($value);
        if ($decoded === null) {
            throw new \moodle_exception('scormreview_imageinvalid', 'local_coursetitan');
        }
        $align = $value['align'] ?? 'left';
        $placement = $value['placement'] ?? 'after';
        if (!in_array($align, ['left', 'center', 'full'], true)
                || !in_array($placement, ['before', 'after'], true)) {
            throw new \moodle_exception('scormreview_imageplacement', 'local_coursetitan');
        }
        $result = array_intersect_key($value, array_flip(['src', 'alt', 'align', 'placement']));
        foreach (['name' => 255, 'caption' => 400] as $key => $limit) {
            if (isset($value[$key])) {
                if (!is_string($value[$key]) || \core_text::strlen($value[$key]) > $limit) {
                    throw new \moodle_exception('scormreview_imageinvalid', 'local_coursetitan');
                }
                $result[$key] = $value[$key];
            }
        }
        foreach (['width' => [10, 100], 'radius' => [0, 100]] as $key => [$min, $max]) {
            if (isset($value[$key])) {
                if (!is_int($value[$key]) || $value[$key] < $min || $value[$key] > $max) {
                    throw new \moodle_exception('scormreview_imageinvalid', 'local_coursetitan');
                }
                $result[$key] = $value[$key];
            }
        }
        return $result;
    }

    /**
     * Validate typed author blocks before storing them or including them in a package.
     *
     * @param mixed $value Proposed ordered blocks.
     * @return array Validated blocks.
     */
    private static function content_blocks($value): array {
        if (!is_array($value) || $value !== array_values($value) || count($value) > 24) {
            throw new \moodle_exception('studio_invalid_blocks', 'local_coursetitan');
        }
        $seen = [];
        $blocks = [];
        foreach ($value as $block) {
            $id = $block['id'] ?? null;
            $type = $block['type'] ?? null;
            $placement = $block['placement'] ?? null;
            $text = $block['text'] ?? '';
            if (!is_string($id) || !preg_match('~\\A[a-f0-9]{32}\\z~', $id) || isset($seen[$id])
                    || !in_array($type, ['heading', 'text', 'callout', 'quote', 'divider', 'spacer', 'code', 'takeaways', 'reflection', 'steps', 'flip', 'table', 'video', 'knowledgecheck', 'image', 'imagetext', 'columns', 'accordion', 'worked', 'practice'], true)
                    || !in_array($placement, ['before', 'after'], true) || !is_string($text)
                    || \core_text::strlen($text) > 4000) {
                throw new \moodle_exception('studio_invalid_blocks', 'local_coursetitan');
            }
            $seen[$id] = true;
            $entry = ['id' => $id, 'type' => $type, 'placement' => $placement, 'text' => $text];
            foreach (['locked', 'hidden'] as $flag) {
                if (isset($block[$flag])) {
                    if (!is_bool($block[$flag])) {
                        throw new \moodle_exception('studio_invalid_blocks', 'local_coursetitan');
                    }
                    $entry[$flag] = $block[$flag];
                }
            }
            if (in_array($type, ['flip', 'columns', 'accordion', 'worked', 'practice'], true)) {
                $detail = $block['detail'] ?? '';
                if (!is_string($detail) || \core_text::strlen($detail) > 4000) {
                    throw new \moodle_exception('studio_invalid_blocks', 'local_coursetitan');
                }
                $entry['detail'] = $detail;
            }
            foreach (['text', 'detail'] as $key) {
                if (array_key_exists($key, $entry) && isset($block['format'][$key])) {
                    $entry['format'][$key] = self::text_format($block['format'][$key]);
                }
            }
            if (in_array($type, ['image', 'imagetext'], true) && isset($block['image'])) {
                $entry['image'] = self::validate_image($block['image']);
            }
            if ($type === 'video') {
                $url = $block['url'] ?? '';
                if (!is_string($url) || ($url !== '' && (strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)
                        || strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https' || str_contains($url, chr(92))
                        || parse_url($url, PHP_URL_USER) !== null))) {
                    throw new \moodle_exception('studio_video_invalid', 'local_coursetitan');
                }
                $entry['url'] = $url;
                if (isset($block['video'])) {
                    $entry['url'] = '';
                    $entry['video'] = ['src' => $block['video']['src'] ?? null, 'name' => $block['video']['name'] ?? null];
                }
            }
            if ($type === 'knowledgecheck') {
                $options = $block['options'] ?? null;
                if (!is_array($options) || array_values($options) !== $options || count($options) < 2 || count($options) > 6) {
                    throw new \moodle_exception('studio_invalid_blocks', 'local_coursetitan');
                }
                $entry['options'] = [];
                foreach ($options as $option) {
                    if (!is_string($option['text'] ?? null) || \core_text::strlen($option['text']) > 500
                            || !is_string($option['feedback'] ?? null) || \core_text::strlen($option['feedback']) > 1000
                            || !is_bool($option['is_correct'] ?? null)) {
                        throw new \moodle_exception('studio_invalid_blocks', 'local_coursetitan');
                    }
                    $entry['options'][] = array_intersect_key($option, array_flip(['text', 'feedback', 'is_correct']));
                }
                if (count(array_filter(array_column($entry['options'], 'is_correct'))) !== 1) {
                    throw new \moodle_exception('studio_quiz_invalid', 'local_coursetitan');
                }
            }
            $blocks[] = $entry;
        }
        return $blocks;
    }

    /**
     * Validate the portable formatting options for one text block.
     *
     * @param mixed $value Proposed formatting.
     * @return array Validated formatting.
     */
    private static function text_format($value): array {
        if (!is_array($value)) {
            throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
        }
        $font = $value['font'] ?? 'theme';
        $size = $value['size'] ?? 0;
        $links = $value['links'] ?? [];
        if (!in_array($font, ['theme', 'sans', 'serif', 'mono'], true) || !is_int($size)
                || ($size !== 0 && ($size < 12 || $size > 72))
                || !is_array($links) || count($links) > 20) {
            throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
        }
        $validated = [];
        foreach ($links as $link) {
            $url = $link['url'] ?? null;
            $label = $link['label'] ?? null;
            $occurrence = $link['occurrence'] ?? null;
            if (!is_string($url) || strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)
                    || !preg_match('~\\Ahttps?://~i', $url) || str_contains($url, chr(92)) || parse_url($url, PHP_URL_USER) !== null
                    || !is_string($label) || trim($label) === '' || \core_text::strlen($label) > 250 || preg_match('~\R~u', $label)
                    || !is_int($occurrence) || $occurrence < 0 || $occurrence > 4000) {
                throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
            }
            $validated[] = ['url' => $url, 'label' => $label, 'occurrence' => $occurrence];
        }
        $style = ['font' => $font, 'size' => $size, 'links' => $validated];
        foreach (['color', 'background'] as $key) {
            if (isset($value[$key])) {
                if (!is_string($value[$key]) || !preg_match('/\A#[a-f0-9]{6}\z/i', $value[$key])) {
                    throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
                }
                $style[$key] = $value[$key];
            }
        }
        foreach (['bold', 'italic', 'underline'] as $key) {
            if (isset($value[$key])) {
                if (!is_bool($value[$key])) {
                    throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
                }
                $style[$key] = $value[$key];
            }
        }
        if (isset($value['align'])) {
            if (!in_array($value['align'], ['left', 'center', 'right'], true)) {
                throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
            }
            $style['align'] = $value['align'];
        }
        if (isset($value['marks'])) {
            $marks = $value['marks'];
            if (!is_array($marks) || !array_is_list($marks) || count($marks) > 64) {
                throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
            }
            $style['marks'] = [];
            foreach ($marks as $mark) {
                if (!in_array($mark['kind'] ?? null, ['bold', 'italic', 'underline', 'strike', 'highlight'], true)
                        || !is_string($mark['label'] ?? null) || trim($mark['label']) === ''
                        || \core_text::strlen($mark['label']) > 250 || !is_int($mark['occurrence'] ?? null)
                        || $mark['occurrence'] < 0 || $mark['occurrence'] > 4000) {
                    throw new \moodle_exception('studio_invalid_format', 'local_coursetitan');
                }
                $style['marks'][] = array_intersect_key($mark, array_flip(['kind', 'label', 'occurrence']));
            }
        }
        return $style;
    }

    /**
     * Apply a permutation of the original indexes after all field edits.
     *
     * @param array $content Validated draft structure.
     * @param bool $course Whether this is a full-course package.
     * @param string $path List field path.
     * @param mixed $order Proposed permutation.
     */
    private static function apply_order(array &$content, bool $course, string $path, $order): void {
        $pattern = $course ? 'units(?:/\d+/lessons(?:/\d+/slides)?)?' : 'slides';
        if (!preg_match('~\A(?:' . $pattern . ')\z~', $path) || !is_array($order) || $order !== array_values($order)) {
            throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
        }
        $list = &$content;
        foreach (explode('/', $path) as $part) {
            if (!isset($list[$part]) || !is_array($list[$part])) {
                throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            $list = &$list[$part];
        }
        $sorted = $order;
        sort($sorted, SORT_NUMERIC);
        if ($sorted !== array_keys($list)) {
            throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
        }
        $list = array_map(static fn($index) => $list[$index], $order);
    }
}
