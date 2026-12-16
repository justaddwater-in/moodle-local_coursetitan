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
 * Parse the author brief and assemble guidance for SCORM generation.
 *
 * @package local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class generation_preferences {
    /** @var array Teaching approaches saved in earlier generation checkpoints. */
    private const TYPES = [
        'tutorial' => 'Teach skills in a step-by-step sequence with demonstrations and guided practice.',
        'scenario' => 'Organise the material around realistic decisions, consequences, and worked scenarios.',
        'reference' => 'Organise the material for quick lookup, with concise definitions and practical examples.',
        'assessment' => 'Focus on diagnostic practice and checks with feedback that explains the skills being assessed.',
    ];

    /**
     * Read the combined brief. A Source heading can separate pasted reference notes.
     *
     * @param string $brief Text from the generation form.
     * @return array Teacher instructions and source text.
     */
    public static function split_brief(string $brief): array {
        $parts = preg_split('/^\h*Source:\h*/mi', $brief, 2);
        return [trim($parts[0]), trim($parts[1] ?? '')];
    }

    /**
     * Return independent authoring guidance without changing the user's source material.
     *
     * @param array $preferences Course depth and any saved teaching approach.
     * @return string Guidance for the generation provider.
     */
    public static function guidance(array $preferences): string {
        if (!$preferences) {
            return '';
        }
        $type = self::TYPES[$preferences['type'] ?? ''] ?? '';
        $depth = match ($preferences['indepth'] ?? null) {
            true => 'Develop multi-step examples and practice with explanations. Cover boundary cases where they matter.',
            false => 'Keep the course focused and concise. Prefer a compact set of teaching screens and checks.',
            null => 'Match the depth and breadth to the author brief and source material. '
                . 'If the brief leaves depth open, use enough explanation and practice to meet the learning objectives.',
        };
        // Keep the original prompt for jobs resuming from an earlier checkpoint.
        $heading = isset($preferences['type']) ? 'Author-selected course approach: ' : 'Course generation guidance: ';
        return "\n\n" . $heading . trim($type . ' ' . $depth);
    }
}
