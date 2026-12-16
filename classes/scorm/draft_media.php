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

/** Store media assets in a user-owned Moodle draft area. The final SCORM activity owns the published ZIP. */
final class draft_media {
    public static function transform(array $fields, int $itemid, bool $store): array {
        global $USER;
        $fs = get_file_storage();
        $contextid = \context_user::instance($USER->id)->id;
        $walk = static function (&$node) use (&$walk, $fs, $contextid, $itemid, $store) {
            if (!is_array($node)) {
                return;
            }
            if ($store && isset($node['src']) && (isset($node['alt']) || isset($node['name']))) {
                $isvideo = isset($node['name']) && !isset($node['alt']);
                $decoded = $isvideo ? slide_video::decode($node) : slide_image::decode($node);
                if (!$decoded) {
                    throw new \moodle_exception($isvideo ? 'studio_video_file_invalid' : 'scormreview_imageinvalid',
                        'local_coursetitan');
                }
                [$ext, $bytes] = $decoded;
                $name = hash('sha256', $bytes) . '.' . $ext;
                if (!$fs->file_exists($contextid, 'local_coursetitan', 'studioassets', $itemid, '/', $name)) {
                    $fs->create_file_from_string(['contextid' => $contextid, 'component' => 'local_coursetitan', 'filearea' => 'studioassets',
                        'itemid' => $itemid, 'filepath' => '/', 'filename' => $name], $bytes);
                }
                $node['src'] = 'asset:' . $name;
            } else if (!$store && is_string($node['src'] ?? null) && str_starts_with($node['src'], 'asset:')) {
                $name = substr($node['src'], 6);
                $file = $fs->get_file($contextid, 'local_coursetitan', 'studioassets', $itemid, '/', $name);
                $file = $file ?: $fs->get_file($contextid, 'user', 'draft', $itemid, '/', $name);
                if (!$file) {
                    throw new \moodle_exception('studio_missing_asset', 'local_coursetitan');
                }
                $mime = match (pathinfo($name, PATHINFO_EXTENSION)) {
                    'mp4' => 'video/mp4',
                    'webm' => 'video/webm',
                    default => $file->get_mimetype(),
                };
                $node['src'] = 'data:' . $mime . ';base64,' . base64_encode($file->get_content());
            } else {
                foreach ($node as &$child) {
                    $walk($child);
                }
            }
        };
        $walk($fields);
        return $fields;
    }

    /** Move surviving media from older, temporary Moodle drafts into project storage. */
    public static function retain(int $itemid): void {
        global $USER;
        if (!$itemid) {
            return;
        }
        $fs = get_file_storage();
        $ctx = \context_user::instance($USER->id)->id;
        foreach ($fs->get_area_files($ctx, 'user', 'draft', $itemid, '', false) as $file) {
            if (!$fs->file_exists($ctx, 'local_coursetitan', 'studioassets', $itemid, '/', $file->get_filename())) {
                $fs->create_file_from_storedfile(['component' => 'local_coursetitan', 'filearea' => 'studioassets'], $file);
            }
        }
    }

    public static function prune(int $itemid, array $stored = []): void {
        global $USER;
        if (!$itemid) {
            return;
        }
        $fs = get_file_storage();
        $contextid = \context_user::instance($USER->id)->id;
        if (!$stored) {
            $fs->delete_area_files($contextid, 'local_coursetitan', 'studioassets', $itemid);
            return;
        }
        $json = json_encode($stored, JSON_THROW_ON_ERROR);
        foreach ($fs->get_area_files($contextid, 'local_coursetitan', 'studioassets', $itemid, '', false) as $file) {
            if (!str_contains($json, '"asset:' . $file->get_filename() . '"')) {
                $file->delete();
            }
        }
    }
}
