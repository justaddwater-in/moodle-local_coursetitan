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

namespace local_coursetitan\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Privacy metadata for CourseTitan.
 *
 * Created courses are handled by Moodle core. In-flight generation checkpoints live in
 * Moodle's private temporary directory and are removed as generation finishes or by
 * core's temporary-file cleanup. Teacher source material is sent to the selected AI provider.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe data sent to external AI providers.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        foreach (['openai', 'anthropic', 'gemini'] as $vendor) {
            $collection->add_external_location_link($vendor, [
                'sourcematerial' => 'privacy:metadata:sourcematerial',
            ], 'privacy:metadata:' . $vendor);
        }
        $collection->add_database_table('local_coursetitan_library', array_fill_keys(
            ['userid', 'categoryid', 'job', 'courseid', 'title', 'state', 'timecreated', 'timemodified'], 'privacy:metadata:projects'
        ), 'privacy:metadata:projects');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:projects');
        return $collection;
    }

    /**
     * Identify authors with stored projects.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql('SELECT ctx.id FROM {context} ctx JOIN {local_coursetitan_library} p ON p.userid = ctx.instanceid
            WHERE ctx.contextlevel = :level AND p.userid = :userid', ['level' => CONTEXT_USER, 'userid' => $userid]);
        return $list;
    }

    /**
     * Export course projects and media.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && $context->instanceid == $contextlist->get_user()->id) {
                $writer = \core_privacy\local\request\writer::with_context($context);
                foreach ($DB->get_records('local_coursetitan_library', ['userid' => $context->instanceid]) as $project) {
                    $path = ['CourseTitan', $project->job];
                    $writer->export_data($path, $project);
                    $item = json_decode($project->state, true)['draft']['mediaitem'] ?? 0;
                    if ($item) {
                        $writer->export_area_files($path, 'local_coursetitan', 'studioassets', $item);
                    }
                }
            }
        }
    }

    /**
     * Delete project data within the approved scope.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel == CONTEXT_USER) {
            $DB->delete_records('local_coursetitan_library', ['userid' => $context->instanceid]);
            get_file_storage()->delete_area_files($context->id, 'local_coursetitan', 'studioassets');
        }
    }

    /**
     * Delete project data within the approved scope.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->instanceid == $contextlist->get_user()->id) {
                self::delete_data_for_all_users_in_context($context);
            }
        }
    }

    /**
     * Identify authors with stored projects.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel == CONTEXT_USER) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_coursetitan_library} WHERE userid = :id',
                ['id' => $context->instanceid]);
        }
    }

    /**
     * Delete project data within the approved scope.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        if (in_array($context->instanceid, $userlist->get_userids())) {
            self::delete_data_for_all_users_in_context($context);
        }
    }
}
