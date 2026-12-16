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
 * Build a portable SCORM 1.2 package using trusted local assets.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class package_builder {
    /**
     * Generate package files without executing model output.
     *
     * @param string $title Activity title.
     * @param array $content Learning content.
     * @return array Filename to file content map.
     */
    public static function files(string $title, array $content): array {
        $errors = content_validator::validate($content, true);
        if ($errors) {
            throw new \moodle_exception('scorminvalidcontent', 'local_coursetitan', '', implode(' ', $errors));
        }
        $images = [];
        self::pack_screen_media($content, $images);
        if (($content['layout'] ?? '') === 'course') {
            foreach ($content['units'] as &$unit) {
                self::pack_screen_media($unit, $images);
                foreach ($unit['lessons'] as &$lesson) {
                    self::pack_screen_media($lesson, $images);
                    self::pack_lesson_images($lesson, $images);
                }
                unset($lesson);
            }
            unset($unit);
        } else {
            self::pack_lesson_images($content, $images);
        }
        $imagefiles = '';
        foreach (array_keys($images) as $filename) {
            $imagefiles .= "\n            <file href=\"{$filename}\"/>";
        }
        $titlexml = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
        $manifest = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="COURSETITAN" version="1.0"
    xmlns="http://www.imsproject.org/xsd/imscp_rootv1p1p2"
    xmlns:adlcp="http://www.adlnet.org/xsd/adlcp_rootv1p2">
    <metadata><schema>ADL SCORM</schema><schemaversion>1.2</schemaversion></metadata>
    <organizations default="ORG">
        <organization identifier="ORG"><title>{$titlexml}</title>
            <item identifier="ITEM" identifierref="SCO"><title>{$titlexml}</title></item>
        </organization>
    </organizations>
    <resources>
        <resource identifier="SCO" type="webcontent" adlcp:scormtype="sco" href="index.html">
            <file href="index.html"/><file href="player.js"/><file href="format.js"/><file href="styles.css"/><file href="content.json"/>{$imagefiles}
        </resource>
    </resources>
</manifest>
XML;
        // Embed JSON in a non-executable element, avoiding runtime fetch dependencies in Moodle's player.
        $json = json_encode(['title' => $title] + $content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $files = self::player_files(($content['layout'] ?? '') === 'course');
        $files['index.html'] = str_replace('COURSETITAN_CONTENT', $json, $files['index.html']);
        return [
            'imsmanifest.xml' => $manifest,
            'content.json' => $json,
        ] + $files + $images;
    }

    /**
     * Store lesson images as portable package files and replace their data URLs.
     *
     * @param array $lesson Validated lesson content.
     * @param array $images Filename to binary content map.
     */
    private static function pack_lesson_images(array &$lesson, array &$images): void {
        foreach ($lesson['slides'] as &$slide) {
            self::pack_screen_media($slide, $images);
        }
        unset($slide);
        foreach ($lesson['questions'] as &$question) {
            self::pack_screen_media($question, $images);
        }
        unset($question);
    }

    /**
     * Package the screen image and images inside author blocks.
     *
     * @param array $screen Screen content.
     * @param array $images Filename to binary content map.
     */
    private static function pack_screen_media(array &$screen, array &$images): void {
        self::pack_image($screen, $images);
        if (!empty($screen['blocks'])) {
            foreach ($screen['blocks'] as &$block) {
                self::pack_image($block, $images);
                if (!isset($block['video'])) {
                    continue;
                }
                $decoded = slide_video::decode($block['video']);
                if (!$decoded) {
                    throw new \moodle_exception('studio_video_file_invalid', 'local_coursetitan');
                }
                [$extension, $bytes] = $decoded;
                $filename = 'media/' . hash('sha256', $bytes) . '.' . $extension;
                $images[$filename] = $bytes;
                $block['video']['src'] = $filename;
            }
            unset($block);
        }
    }

    /**
     * Store the image attached to one screen.
     *
     * @param array $screen Screen content.
     * @param array $images Filename to binary content map.
     */
    private static function pack_image(array &$screen, array &$images): void {
        if (!isset($screen['image'])) {
            return;
        }
        $decoded = slide_image::decode($screen['image']);
        if ($decoded === null) {
            throw new \moodle_exception('scormreview_imageinvalid', 'local_coursetitan');
        }
        [$extension, $bytes] = $decoded;
        $imagecount = count(preg_grep('~^images/~', array_keys($images)));
        $filename = 'images/screen-' . ($imagecount + 1) . '.' . $extension;
        $images[$filename] = $bytes;
        $screen['image']['src'] = $filename;
    }

    /**
     * Inline the same player and stylesheet for the sandboxed draft preview.
     *
     * @param bool $course Whether to use the full-course player.
     * @return string HTML template with a placeholder for the preview data.
     */
    public static function preview_template(bool $course): string {
        $files = self::player_files($course);
        $policy = "default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data:; media-src https: data:";
        return strtr($files['index.html'], [
            '<head>' => '<head><meta http-equiv="Content-Security-Policy" content="' . $policy . '">',
            '<link rel="stylesheet" href="styles.css">' => '<style>' . $files['styles.css'] . '</style>',
            '<script src="format.js"></script>' => '<script>' . $files['format.js'] . '</script>',
            '<script src="player.js"></script>' => '<script>' . $files['player.js'] . '</script><script data-ct-review-bridge>'
                . file_get_contents(__DIR__ . '/../../scormassets/review.js.txt') . '</script>',
        ]);
    }

    /**
     * Load the trusted assets shared by the package and the draft preview.
     *
     * @param bool $course Whether to use the full-course player.
     * @return array Filename to file content map.
     */
    private static function player_files(bool $course): array {
        $assets = __DIR__ . '/../../scormassets/';
        return [
            'format.js' => file_get_contents($assets . 'format.js.txt'),
            'index.html' => file_get_contents($assets . ($course ? 'course.html' : 'index.html')),
            'player.js' => file_get_contents($assets . ($course ? 'course.js.txt' : 'player.js.txt')),
            'styles.css' => file_get_contents($assets . ($course ? 'course.css.txt' : 'styles.css.txt'))
                . "\n" . file_get_contents($assets . 'studio.css.txt'),
        ];
    }

    /**
     * Write the package as a ZIP archive.
     *
     * @param string $path Destination path.
     * @param string $title Activity title.
     * @param array $content Learning content.
     */
    public static function build(string $path, string $title, array $content): void {
        $files = self::files($title, $content);
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \moodle_exception('scormpackagefailed', 'local_coursetitan');
        }
        try {
            foreach ($files as $name => $data) {
                if (!$zip->addFromString($name, $data)) {
                    throw new \moodle_exception('scormpackagefailed', 'local_coursetitan');
                }
            }
        } finally {
            $closed = $zip->close();
        }
        if (!$closed) {
            throw new \moodle_exception('scormpackagefailed', 'local_coursetitan');
        }
    }
}
