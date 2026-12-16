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
 * Validate and decode a raster image uploaded for a teaching screen.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class slide_image {
    /** @var int Maximum decoded size of one image in bytes. */
    public const MAX_BYTES = 1048576;

    /** @var int Maximum combined image size in a course draft in bytes. */
    public const MAX_TOTAL_BYTES = 4194304;

    /**
     * Decode an image only if its declared and detected formats match.
     *
     * @param mixed $image Image data and alternative text.
     * @return array|null File extension and raw bytes, or null for an invalid image.
     */
    public static function decode($image): ?array {
        if (!is_array($image) || !is_string($image['src'] ?? null) || !is_string($image['alt'] ?? null)
                || \core_text::strlen($image['alt']) > 300 || strlen($image['src']) > 4 * intdiv(self::MAX_BYTES + 2, 3) + 24
                || !preg_match('~\Adata:image/(png|jpeg|webp);base64,~', $image['src'], $format)) {
            return null;
        }
        $encoded = substr($image['src'], strlen($format[0]));
        $bytes = base64_decode($encoded, true);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES || base64_encode($bytes) !== $encoded) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if (!$info || $info['mime'] !== 'image/' . $format[1] || min($info[0], $info[1]) < 1 || max($info[0], $info[1]) > 4096) {
            return null;
        }
        return [$format[1] === 'jpeg' ? 'jpg' : $format[1], $bytes];
    }
}
