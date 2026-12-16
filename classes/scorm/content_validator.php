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
 * Validate structured SCORM learning content.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content_validator {
    /** @var int Maximum characters per verified source quote. */
    public const MAX_SOURCE_QUOTE_LENGTH = 240;

    /** @var string[] Supported in-screen activities. */
    public const ACTIVITY_TYPES = ['worked_example', 'practice', 'reflection'];

    /** @var int Minimum visible prose words on a new teaching screen. */
    public const MIN_SCREEN_WORDS = 135;

    /** @var int Minimum knowledge checks per lesson. */
    public const MIN_QUESTIONS = 2;

    /** @var int Maximum knowledge checks per lesson. */
    public const MAX_QUESTIONS = 4;

    /** @var int Maximum teaching screens per lesson after editing. */
    public const MAX_AUTHORED_SLIDES = 24;

    /** @var int Maximum characters per teaching screen. */
    private const MAX_SCREEN_LENGTH = 4000;

    /**
     * Validate content before rendering.
     *
     * @param array $data Learning content.
     * @param bool $authored Allow slide removal and the editor option limits.
     * @return array Validation errors.
     */
    public static function validate(array &$data, bool $authored = false): array {
        if (array_key_exists('show_navigation', $data) && !is_bool($data['show_navigation'])) {
            return ['The navigation setting must be on or off.'];
        }
        if (($data['layout'] ?? '') === 'course') {
            return self::validate_course($data, $authored);
        }
        $errors = self::validate_lesson($data, $authored);
        if (!$errors && !empty($data['hide_intro']) && !$data['slides'] && !$data['questions']) {
            $errors[] = \get_string('studio_keep_one_slide', 'local_coursetitan');
        }
        return $errors;
    }

    /**
     * Check whole-course teaching requirements after structural lesson validation.
     *
     * @param array $data Validated lesson.
     * @return string[] Problems.
     */
    public static function validate_teaching(array $data): array {
        $errors = [];
        $activities = [];
        foreach ($data['slides'] as $slide) {
            $activity = $slide['activities'][0] ?? null;
            if ($activity !== null) {
                $activities[] = $activity['type'];
            }
        }
        if (!in_array('worked_example', $activities, true) || !in_array('practice', $activities, true)) {
            $errors[] = 'Include a worked_example and a practice activity on separate screens, with prompts and reveals.';
        }
        $questions = array_map(fn($question) => self::normalise_detail($question['text']), $data['questions']);
        if (count(array_unique($questions)) !== count($questions)) {
            $errors[] = 'Use a distinct question for each knowledge check.';
        }
        return $errors;
    }

    /**
     * Check the narrative visible before opening an activity or a code example.
     *
     * @param mixed $body Proposed teaching text.
     * @return bool Whether the screen has enough substantial prose.
     */
    public static function has_screen_depth($body): bool {
        if (!self::valid_text($body, self::MAX_SCREEN_LENGTH)) {
            return false;
        }
        $paragraphs = preg_split('/\R[\t ]*\R+/u', trim($body));
        $prose = array_filter($paragraphs, static fn($paragraph) =>
            !preg_match('/^\s*(?:(?:Code example|Worked example|Try it)\s*:|[-*]\s|\d+[.)]\s)/i', $paragraph)
            && preg_match_all('/\p{L}/u', $paragraph) >= 45);
        if (count($prose) < 2) {
            return false;
        }
        $text = implode(' ', $prose);
        // These scripts can express multiple words without intervening spaces.
        $unspaced = '/[\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}]/u';
        $densecharacters = preg_match_all($unspaced, $text);
        $words = preg_match_all('/\p{L}[\p{L}\p{M}\p{N}\x{2019}\'-]*/u', preg_replace($unspaced, ' ', $text));
        return $words + intdiv($densecharacters, 2) >= self::MIN_SCREEN_WORDS;
    }

    /**
     * Verify a short source phrase, ignoring case and line wrapping.
     *
     * @param string $text Original source or teaching text.
     * @param string $detail Exact phrase.
     * @return bool
     */
    public static function contains_detail(string $text, string $detail): bool {
        $detail = self::normalise_detail($detail);
        $before = preg_match('/^[\p{L}\p{N}_]/u', $detail) ? '(?<![\p{L}\p{N}_])' : '';
        $after = preg_match('/[\p{L}\p{N}_]$/u', $detail) ? '(?![\p{L}\p{N}_])' : '';
        return $detail !== '' && preg_match('~' . $before . preg_quote($detail, '~') . $after . '~u', self::normalise_detail($text));
    }

    /**
     * Normalise text for source detail comparison.
     *
     * @param string $text Text to compare.
     * @return string
     */
    private static function normalise_detail(string $text): string {
        return \core_text::strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
    }

    /**
     * Validate a course package and apply the normal lesson checks to every lesson.
     *
     * @param array $data Learning content.
     * @return string[] Validation errors.
     */
    private static function validate_course(array $data, bool $authored): array {
        $errors = [];
        if ((array_key_exists('certificate_enabled', $data) && !is_bool($data['certificate_enabled']))
                || (array_key_exists('certificate_title', $data)
                    && (!is_string($data['certificate_title']) || \core_text::strlen($data['certificate_title']) > 120))) {
            $errors[] = \get_string('scormreview_certificate_invalid', 'local_coursetitan');
        }
        if (!self::valid_text($data['intro'] ?? null, 1000)) {
            $errors[] = 'Provide a nonempty course introduction of at most 1000 characters.';
        }
        $units = $data['units'] ?? null;
        if (!is_array($units) || $units !== array_values($units) || count($units) < 1 || count($units) > 8) {
            return array_merge($errors, ['Provide 1–8 units in the course.']);
        }
        $visible = empty($data['hide_intro']) || empty($data['hide_completion']);
        foreach ($units as $i => $unit) {
            $unitlabel = 'Unit ' . ($i + 1);
            if (!is_array($unit) || !self::valid_text($unit['title'] ?? null, 255)
                    || !self::valid_text($unit['intro'] ?? null, 1000)) {
                $errors[] = "{$unitlabel} needs a title and an introduction.";
                continue;
            }
            $visible = $visible || empty($unit['hide_intro']);
            $lessons = $unit['lessons'] ?? null;
            if (!is_array($lessons) || $lessons !== array_values($lessons) || count($lessons) < 1 || count($lessons) > 5) {
                $errors[] = "{$unitlabel} needs 1–5 lessons.";
                continue;
            }
            foreach ($lessons as $j => $lesson) {
                $label = $unitlabel . ', lesson ' . ($j + 1);
                if (!is_array($lesson) || !self::valid_text($lesson['title'] ?? null, 255)) {
                    $errors[] = "{$label} needs a title.";
                    continue;
                }
                foreach (self::validate_lesson($lesson, $authored) as $error) {
                    $errors[] = "{$label}: {$error}";
                }
                $quotes = $lesson['source_quotes'] ?? [];
                $visible = $visible || empty($lesson['hide_intro']) || !empty($lesson['slides'])
                    || !empty($lesson['questions']) || (!empty($quotes) && empty($lesson['hide_source']));
                if (!is_array($quotes) || $quotes !== array_values($quotes) || count($quotes) > 6) {
                    $errors[] = "{$label}: Provide up to six source quotes.";
                    continue;
                }
                foreach ($quotes as $quote) {
                    if (!self::valid_text($quote, self::MAX_SOURCE_QUOTE_LENGTH)) {
                        $errors[] = "{$label}: Each source quote needs valid teaching text within the length limit.";
                        break;
                    }
                }
            }
        }
        if (!$visible) {
            $errors[] = \get_string('studio_keep_one_slide', 'local_coursetitan');
        }
        return $errors;
    }

    /**
     * Validate a lesson used on its own or inside the course package.
     *
     * @param array $data Lesson content.
     * @return string[] Validation errors.
     */
    private static function validate_lesson(array $data, bool $authored): array {
        $errors = [];
        if (!self::valid_text($data['intro'] ?? null, 1000)) {
            $errors[] = 'Provide a nonempty introduction of at most 1000 characters.';
        }
        $slides = $data['slides'] ?? null;
        $maxslides = $authored ? self::MAX_AUTHORED_SLIDES : 8;
        if (!is_array($slides) || (!$authored && count($slides) < 3) || count($slides) > $maxslides) {
            $errors[] = $authored ? "Provide up to {$maxslides} teaching slides per lesson." : 'Provide 3-8 slides.';
        } else {
            foreach ($slides as $slide) {
                if (!is_array($slide) || !self::valid_text($slide['title'] ?? null, 200)
                        || !self::valid_text($slide['body'] ?? null, self::MAX_SCREEN_LENGTH)) {
                    $errors[] = 'Each slide needs a title and teaching text (maximum 4000 characters).';
                    continue;
                }
                if (isset($slide['image']) && slide_image::decode($slide['image']) === null) {
                    $errors[] = \get_string('scormreview_imageinvalid', 'local_coursetitan');
                }
                $activities = $slide['activities'] ?? [];
                if (!is_array($activities) || $activities !== array_values($activities) || count($activities) > 1) {
                    $errors[] = 'Use at most one in-screen activity per teaching screen.';
                    continue;
                }
                foreach ($activities as $activity) {
                    if (!is_array($activity) || !in_array($activity['type'] ?? '', self::ACTIVITY_TYPES, true)
                            || !self::valid_text($activity['prompt'] ?? null, 1600)
                            || !self::valid_text($activity['reveal'] ?? null, 3000)
                            || self::normalise_detail($activity['prompt']) === self::normalise_detail($activity['reveal'])) {
                        $errors[] = 'Each in-screen activity needs a supported type, a prompt, and a distinct reveal.';
                    }
                }
            }
        }
        $questions = $data['questions'] ?? null;
        if (!is_array($questions) || $questions !== array_values($questions)
                || (!$authored && count($questions) < self::MIN_QUESTIONS) || count($questions) > self::MAX_QUESTIONS) {
            $errors[] = 'Provide 2-4 knowledge checks.';
        } else {
            foreach ($questions as $question) {
                $errors = array_merge($errors, self::question_errors($question, $authored));
            }
        }
        return $errors;
    }

    /** Validate one existing or regenerated SCORM question. */
    public static function question_errors($question, bool $authored = false): array {
        $errors = [];
        if (!is_array($question) || !self::valid_text($question['text'] ?? null, 1000)) {
            $errors[] = 'Each knowledge check needs question text.';
            return $errors;
        }
        if (isset($question['heading']) && (!is_string($question['heading']) || \core_text::strlen($question['heading']) > 120)) {
            $errors[] = \get_string('scormreview_headinginvalid', 'local_coursetitan');
        }
        $kind = $question['kind'] ?? 'choice';
        if (!in_array($kind, ['choice', 'binary', 'multi', 'fill', 'order', 'match'], true)
                || !is_int($question['points'] ?? 1) || ($question['points'] ?? 1) < 1 || ($question['points'] ?? 1) > 10
                || !is_bool($question['retry'] ?? true)) {
            return ['Invalid question settings.'];
        }
        $options = $question['options'] ?? null;
        $minimum = $kind === 'binary' || $authored ? 2 : 3;
        $maximum = $kind === 'binary' ? 2 : ($authored ? 6 : 4);
        if (!is_array($options) || !array_is_list($options) || count($options) < $minimum || count($options) > $maximum) {
            $errors[] = "Each knowledge check needs {$minimum}–{$maximum} options.";
            return $errors;
        }
        $correct = 0;
        $seen = [];
        foreach ($options as $option) {
            if (!is_array($option) || !self::valid_text($option['text'] ?? null, 500)
                    || !self::valid_text($option['feedback'] ?? null, 1000)
                    || !is_bool($option['is_correct'] ?? null)) {
                $errors[] = 'Each option needs text, feedback and a boolean correctness value.';
                continue;
            }
            $key = \core_text::strtolower(trim($option['text']));
            if (isset($seen[$key])) {
                $errors[] = 'Answer options must be distinct.';
            }
            $seen[$key] = true;
            $correct += $option['is_correct'] ? 1 : 0;
        }
        if ($kind === 'match' && (count(array_filter($options, static fn($o) => self::valid_text($o['pair'] ?? null, 500))) !== count($options)
                || count(array_unique(array_column($options, 'pair'))) !== count($options))) {
            $errors[] = 'Each matching item needs a distinct partner.';
        }
        if ($kind === 'multi' ? $correct < 1 : $correct !== 1) {
            $errors[] = 'Exactly one answer per question must be correct.';
        }
        return $errors;
    }

    /**
     * Check a plain text field.
     *
     * @param mixed $value Field value.
     * @param int $limit Maximum length.
     * @return bool
     */
    private static function valid_text($value, int $limit): bool {
        return is_string($value) && trim($value) !== '' && \core_text::strlen($value) <= $limit;
    }
}
