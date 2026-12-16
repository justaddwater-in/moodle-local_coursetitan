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
 * Validate and decode a video uploaded to a course draft.
 *
 * @package local_coursetitan
 */
final class slide_video {
    /** @var int Maximum decoded bytes per video. */
    public const MAX_BYTES = 5242880;

    /** @var int Maximum combined decoded video bytes per draft. */
    public const MAX_TOTAL_BYTES = 12582912;

    /**
     * Decode an upload after checking its size, encoding and container signature.
     *
     * @param mixed $video Video data and original filename.
     * @return array|null Extension and decoded bytes.
     */
    public static function decode($video): ?array {
        if (!is_string($video['src'] ?? null) || !is_string($video['name'] ?? null)
                || \core_text::strlen($video['name']) > 255 || strlen($video['src']) > 4 * intdiv(self::MAX_BYTES + 2, 3) + 24
                || !preg_match('~\Adata:video/(mp4|webm);base64,~', $video['src'], $format)) {
            return null;
        }
        $encoded = substr($video['src'], strlen($format[0]));
        $bytes = base64_decode($encoded, true);
        if (!$bytes || strlen($bytes) > self::MAX_BYTES || base64_encode($bytes) !== $encoded) {
            return null;
        }
        if ($format[1] === 'mp4') {
            $valid = strlen($bytes) >= 16 && substr($bytes, 4, 4) === 'ftyp';
        } else {
            $valid = str_starts_with($bytes, "\x1a\x45\xdf\xa3") && str_contains(substr($bytes, 0, 256), "\x42\x82\x84webm");
        }
        return $valid ? [$format[1], $bytes] : null;
    }
}
