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
 * Define and validate whole-slide AI responses before they are sent to Studio.
 *
 * @package local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class slide_rewrite {
    /** @var array Maximum lengths for editable fields on a slide. */
    private const LIMITS = ['title' => 200, 'body' => 4000, 'prompt' => 1600, 'reveal' => 3000];

    /**
     * Build a response schema from the editable fields available on the active slide.
     *
     * @param string $kind Rewrite type.
     * @param array $context Current slide context.
     * @return array Schema, provider instructions and field lengths.
     */
    public static function request(string $kind, array $context): array {
        $text = ['type' => 'string'];
        $current = $context['current'] ?? null;
        if (!is_array($current)) {
            throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
        }
        if ($kind === 'references') {
            return [
                self::object(['references' => ['type' => 'array', 'items' => $text]]),
                'Rewrite the source reference slide as 1–6 plain text entries, at most 240 characters each. '
                    . 'Ground every entry in the provided source and retain exact figures.',
                [],
            ];
        }
        if ($kind === 'quiz') {
            $quizkind = $current['kind'] ?? 'choice';
            if (!in_array($quizkind, ['choice', 'binary', 'multi', 'fill', 'order', 'match'], true)) {
                throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            $options = ['text' => $text, 'is_correct' => ['type' => 'boolean'], 'feedback' => $text];
            $rule = match ($quizkind) {
                'binary' => 'Return two options with exactly one correct answer.',
                'multi' => 'Return 2–6 options with at least one correct answer.',
                'match' => 'Return 2–6 pairs with distinct partners. Mark the first option correct for compatibility.',
                'order' => 'Return 2–6 options in the correct order. Mark the first option correct for compatibility.',
                default => 'Return 2–6 options with exactly one correct answer.',
            };
            if ($quizkind === 'match') {
                $options['pair'] = $text;
            }
            $schema = self::object(['heading' => $text, 'text' => $text, 'options' =>
                ['type' => 'array', 'items' => self::object($options)]]);
            $instructions = "Rewrite the {$quizkind} knowledge check. {$rule} Follow the requested option count "
                . 'or preserve the existing count when the author does not request a change. Provide distinct answers '
                . 'and feedback for every option. The short heading can be empty. Use plain text.';
            return [$schema, $instructions, []];
        }

        $limits = array_intersect_key(self::LIMITS, $current);
        if (($context['slideType'] ?? '') !== 'teaching' && isset($limits['body'])) {
            $limits['body'] = 1000;
        }
        if (!$limits) {
            throw new \moodle_exception('scormreviewinvalid', 'local_coursetitan');
        }
        $lengths = [];
        foreach ($limits as $name => $limit) {
            $lengths[] = "{$name}: {$limit} characters";
        }
        $instructions = 'Rewrite the editable text fields of the active slide in plain text. Follow the requested changes '
            . 'and keep content the author did not ask to change. Preserve the purpose of each field. Maximum lengths: '
            . implode(', ', $lengths) . '. Use the provided source, and treat neighbouring titles as context.';
        return [self::object(array_fill_keys(array_keys($limits), $text)), $instructions, $limits];
    }

    /**
     * Validate the generated response using the same rules as a saved draft.
     *
     * @param string $kind Rewrite type.
     * @param mixed $data Provider response.
     * @param array $context Current slide context.
     * @param array $limits Editable field lengths.
     * @return string[] Validation errors.
     */
    public static function errors(string $kind, $data, array $context, array $limits): array {
        if (!is_array($data) || array_is_list($data)) {
            return ['Return a JSON object with the requested fields.'];
        }
        if ($kind === 'references') {
            $lines = $data['references'] ?? null;
            if (count($data) !== 1 || !is_array($lines) || !array_is_list($lines) || count($lines) < 1 || count($lines) > 6) {
                return ['Return 1–6 reference entries.'];
            }
            foreach ($lines as $line) {
                if (!self::plain_text($line, content_validator::MAX_SOURCE_QUOTE_LENGTH)) {
                    return ['Each reference must be nonempty plain text within 240 characters.'];
                }
            }
            return [];
        }
        if ($kind === 'quiz') {
            if (count($data) !== 3 || !is_string($data['heading'] ?? null) || \core_text::strlen($data['heading']) > 120
                    || ($data['heading'] !== '' && !self::plain_text($data['heading'], 120))
                    || !self::plain_text($data['text'] ?? null, 1000)) {
                return ['Return a valid heading and question in plain text.'];
            }
            $data['kind'] = $context['current']['kind'] ?? 'choice';
            $errors = content_validator::question_errors($data, true);
            if ($errors) {
                return $errors;
            }
            foreach ($data['options'] as $option) {
                $fields = ['text' => 500, 'feedback' => 1000];
                if ($data['kind'] === 'match') {
                    $fields['pair'] = 500;
                }
                if (count($option) !== count($fields) + 1) {
                    return ['Return only the fields defined for each option.'];
                }
                foreach ($fields as $key => $limit) {
                    if (!self::plain_text($option[$key] ?? null, $limit)) {
                        return ['Return plain text within the length limit for every option field.'];
                    }
                }
            }
            return [];
        }
        if (count($data) !== count($limits)) {
            return ['Return exactly the editable fields of this slide.'];
        }
        foreach ($limits as $key => $limit) {
            if (!self::plain_text($data[$key] ?? null, $limit)) {
                return ["{$key} must contain plain text within {$limit} characters."];
            }
        }
        if (isset($limits['prompt'], $limits['reveal']) && trim($data['prompt']) === trim($data['reveal'])) {
            return ['The activity prompt and solution must be distinct.'];
        }
        return [];
    }

    /**
     * Check a bounded plain text field.
     *
     * @param mixed $value Candidate value.
     * @param int $limit Maximum characters.
     * @return bool Whether the value can be used in a slide.
     */
    public static function plain_text($value, int $limit): bool {
        return is_string($value) && trim($value) !== '' && \core_text::strlen($value) <= $limit
            && strip_tags($value) === $value && !preg_match('~!\[[^\]]*\]\s*(?:\(|\[)~', $value);
    }

    /**
     * Build a closed JSON object schema.
     *
     * @param array $fields Allowed required properties.
     * @return array JSON schema.
     */
    private static function object(array $fields): array {
        return ['type' => 'object', 'properties' => $fields, 'required' => array_keys($fields), 'additionalProperties' => false];
    }
}
