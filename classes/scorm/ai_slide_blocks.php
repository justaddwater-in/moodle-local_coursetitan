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
 * Describe and validate native blocks proposed by Ask AI.
 *
 * @package local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ai_slide_blocks {
    /** @var string[] Supported two-part blocks. */
    private const DETAIL_TYPES = ['accordion', 'flip', 'worked', 'practice'];

    /** @var string[] Supported text and interactive blocks. */
    private const TYPES = [
        'heading', 'text', 'callout', 'table', 'steps', 'reflection', 'takeaways',
        'accordion', 'flip', 'worked', 'practice', 'knowledgecheck',
    ];

    /**
     * Extend a rewrite schema with native blocks.
     *
     * @param array $schema Rewrite schema.
     * @return array Extended schema.
     */
    public static function schema(array $schema, bool $rewrite = true): array {
        $string = ['type' => 'string'];
        $boolean = ['type' => 'boolean'];
        $option = ['text' => $string, 'feedback' => $string, 'is_correct' => $boolean];
        $fields = [
            'type' => ['type' => 'string', 'enum' => self::TYPES],
            'placement' => ['type' => 'string', 'enum' => ['before', 'after']],
            'text' => $string,
            'detail' => $string,
            'options' => ['type' => 'array', 'items' => [
                'type' => 'object', 'properties' => $option, 'required' => array_keys($option), 'additionalProperties' => false,
            ]],
        ];
        if ($rewrite) {
            $schema['properties']['replace_selected'] = $boolean;
            $schema['required'][] = 'replace_selected';
        }
        $schema['properties']['blocks'] = ['type' => 'array', 'items' => [
            'type' => 'object', 'properties' => $fields, 'required' => array_keys($fields), 'additionalProperties' => false,
        ]];
        $schema['required'][] = 'blocks';
        return $schema;
    }

    /**
     * Give the provider the expected structure and editing behavior.
     *
     * @return string Prompt instructions.
     */
    public static function instructions(bool $rewrite = true): string {
        return ' When asked for a table, knowledge check, callout, steps, reflection, takeaways, accordion, flip card, '
            . 'worked example, or guided practice, return native blocks in the requested order. Never put those activities, '
            . 'their answers, or their feedback in the slide text. For an instructional design request with no specified '
            . 'format, choose useful native blocks only where they help. Use placement "after" by default. '
            . 'A knowledgecheck uses text for the question and options for 2–6 distinct answers, exactly one correct, '
            . 'with feedback for each. For a table, use text with one row per line, the header first, and pipe-separated '
            . 'cells. Omit outer pipes and Markdown separator rows. For steps, use one step per line. For accordion, flip, '
            . 'worked, and practice blocks, use text for the summary or prompt and detail for the revealed explanation. '
            . 'Use an empty detail and options list when they do not apply.'
            . ($rewrite ? ' To revise the selected native block, set '
            . 'replace_selected to true and return exactly one block of the same type. Otherwise set it to false. '
            . 'Use an empty blocks list when only editing ordinary text or images. '
            . 'When only adding or revising blocks, set apply_text to false.' : '');
    }

    /**
     * Validate a proposed block list before offering it to the author.
     *
     * @param mixed $blocks Proposed blocks.
     * @param mixed $replace Whether the selected block should be replaced.
     * @param array $context Authoring scope.
     * @return string[] Validation failures.
     */
    public static function errors($blocks, $replace, array $context): array {
        if (!is_bool($replace) || !is_array($blocks) || !array_is_list($blocks) || count($blocks) > 24) {
            return ['Return a valid block list and a boolean replace_selected.'];
        }
        if ($replace && (count($blocks) !== 1 || !in_array($context['activityTarget']['type'] ?? null, self::TYPES, true)
                || ($blocks[0]['type'] ?? null) !== $context['activityTarget']['type'])) {
            return ['To replace the selected block, return exactly one block with the same supported type.'];
        }
        foreach ($blocks as $block) {
            if (!is_array($block) || count($block) !== 5 || !in_array($block['type'] ?? null, self::TYPES, true)
                    || !in_array($block['placement'] ?? null, ['before', 'after'], true)
                    || !slide_rewrite::plain_text($block['text'] ?? null, 4000)) {
                return ['Return supported blocks with bounded plain text and a valid placement.'];
            }
            $detail = in_array($block['type'], self::DETAIL_TYPES, true);
            if ($detail ? !slide_rewrite::plain_text($block['detail'] ?? null, 4000) : ($block['detail'] ?? null) !== '') {
                return ['Provide plain text detail only for accordion, flip, worked, and practice blocks.'];
            }
            if ($block['type'] === 'knowledgecheck') {
                $errors = slide_rewrite::errors('quiz', [
                    'heading' => '', 'text' => $block['text'], 'options' => $block['options'] ?? null,
                ], ['current' => ['kind' => 'choice']], []);
                if ($errors) {
                    return $errors;
                }
            } else if (($block['options'] ?? null) !== []) {
                return ['Only a knowledge check can contain options.'];
            }
            if ($block['type'] === 'table' && !self::valid_table($block['text'])) {
                return ['Use a header and at least one body row with the same number of nonempty pipe-separated cells.'];
            }
        }
        return [];
    }

    /**
     * Check whether the author explicitly requests a native knowledge check.
     *
     * @param string $prompt Author request.
     * @return bool Whether to expect a knowledge check.
     */
    public static function requests_check(string $prompt): bool {
        return (bool)preg_match(
            '/\b(?:add|create|include|generate|insert|make|build|replace .* with)\b[^.!?]{0,80}'
                . '\b(?:knowledge[ -]checks?|quizzes|quiz|multiple[ -]choice)\b/iu',
            $prompt,
        ) && !preg_match('/\b(?:no|without|avoid|exclude|skip|omit)\b[^.!?]{0,40}\b(?:knowledge|quiz|multiple)/iu', $prompt);
    }

    /**
     * Check that table text can be rendered by Studio and the learner player.
     *
     * @param string $text Proposed table.
     * @return bool Whether rows are rectangular and contain usable text.
     */
    private static function valid_table(string $text): bool {
        $rows = preg_split('/\r?\n/', trim($text));
        $width = count(explode('|', $rows[0]));
        if (count($rows) < 2 || $width < 2) {
            return false;
        }
        foreach ($rows as $line) {
            $cells = array_map('trim', explode('|', $line));
            if (count($cells) !== $width || preg_grep('/^(?:|:?-{3,}:?)$/', $cells)) {
                return false;
            }
        }
        return true;
    }
}
