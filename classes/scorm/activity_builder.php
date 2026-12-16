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
 * Create a native Moodle SCORM activity from validated content.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_builder {
    /** Replace the generated package in the existing Moodle activity. */
    public static function update(\stdClass $course, \stdClass $cm, array $module): void {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->libdir . '/filelib.php');
        require_once($CFG->dirroot . '/course/lib.php');
        [, , , $data] = get_moduleinfo_data($cm, $course);
        $data->name = $module['title'];
        $data->packagefile = file_get_unused_draft_itemid();
        $context = \context_user::instance($USER->id);
        $file = make_request_directory() . '/coursetitan.zip';
        package_builder::build($file, $module['title'], $module['content']);
        $fs = get_file_storage();
        try {
            $fs->create_file_from_pathname(['contextid' => $context->id, 'component' => 'user', 'filearea' => 'draft',
                'itemid' => $data->packagefile, 'filepath' => '/', 'filename' => 'coursetitan.zip'], $file);
            update_moduleinfo($cm, $data, $course);
        } finally {
            $fs->delete_area_files($context->id, 'user', 'draft', $data->packagefile);
        }
    }

    /**
     * Check whether SCORM is enabled on this site.
     *
     * @return bool
     */
    public static function available(): bool {
        global $DB;
        return $DB->record_exists('modules', ['name' => 'scorm', 'visible' => 1]);
    }

    /**
     * Resolve supported activity types for the requested mode.
     *
     * @param string $mode Generation mode.
     * @return array
     */
    public static function types_for_mode(string $mode): array {
        if ($mode === 'standard') {
            return \local_coursetitan\schema::STANDARD_TYPES;
        }
        if (!in_array($mode, ['mixed', 'scorm'], true)) {
            throw new \moodle_exception('scorminvalidmode', 'local_coursetitan');
        }
        if (!self::available()) {
            throw new \moodle_exception('scormnotavailable', 'local_coursetitan');
        }
        return $mode === 'scorm' ? ['scorm'] : \local_coursetitan\schema::MODULE_TYPES;
    }

    /**
     * Package content and import it through Moodle's module and draft file APIs.
     *
     * @param \stdClass $info Common module settings.
     * @param array $content Validated learning content.
     */
    public static function create(\stdClass $info, array $content): void {
        global $CFG, $USER, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/scorm/locallib.php');
        require_once($CFG->libdir . '/filelib.php');
        if (!self::available()) {
            throw new \moodle_exception('scormnotavailable', 'local_coursetitan');
        }
        $context = \context_course::instance($info->course);
        require_capability('mod/scorm:addinstance', $context);
        $course = $DB->get_record('course', ['id' => $info->course], '*', MUST_EXIST);
        if (!empty($CFG->enablecompletion) && !empty($course->enablecompletion)) {
            $info->completion = COMPLETION_TRACKING_AUTOMATIC;
            $info->completionstatusrequired = 4; // SCORM completed status.
        }
        $directory = make_request_directory();
        $path = $directory . '/coursetitan.zip';
        package_builder::build($path, $info->name, $content);
        $draftid = file_get_unused_draft_itemid();
        $usercontext = \context_user::instance($USER->id);
        $fs = get_file_storage();
        try {
            $fs->create_file_from_pathname([
                'contextid' => $usercontext->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftid,
                'filepath' => '/',
                'filename' => 'coursetitan.zip',
            ], $path);
            $config = get_config('scorm');
            $singlepackage = ($content['layout'] ?? '') === 'course';
            $defaults = [
                'scormtype' => SCORM_TYPE_LOCAL, 'packagefile' => $draftid, 'updatefreq' => 0,
                'popup' => 0, 'width' => 100, 'height' => 500,
                'skipview' => $singlepackage ? SCORM_SKIPVIEW_ALWAYS : SCORM_SKIPVIEW_NEVER, 'hidebrowse' => 1,
                'displaycoursestructure' => 0, 'hidetoc' => SCORM_TOC_DISABLED, 'nav' => SCORM_NAV_DISABLED,
                'navpositionleft' => 0, 'navpositiontop' => 0, 'displayattemptstatus' => 1,
                'timeopen' => 0, 'timeclose' => 0, 'grademethod' => GRADEHIGHEST, 'maxgrade' => 100,
                'maxattempt' => $config->maxattempt, 'whatgrade' => $config->whatgrade,
                'forcenewattempt' => 0, 'lastattemptlock' => 0, 'forcecompleted' => 0,
                'masteryoverride' => 0, 'auto' => 0, 'timemodified' => time(),
            ];
            foreach ($defaults as $key => $value) {
                $info->$key = $value;
            }
            $created = create_module($info);
            // Moodle stores the launch path as TEXT, so look up the default SCO by ID.
            $scoid = $DB->get_field('scorm', 'launch', ['id' => $created->instance], MUST_EXIST);
            $launch = $DB->get_field('scorm_scoes', 'launch', ['id' => $scoid, 'scorm' => $created->instance]);
            if ($launch !== 'index.html') {
                throw new \moodle_exception('scormpackagefailed', 'local_coursetitan');
            }
        } finally {
            $fs->delete_area_files($usercontext->id, 'user', 'draft', $draftid);
            unlink($path);
        }
    }
}
