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

/**
 * Runs a generation and reports progress to the browser as Server-Sent Events.
 *
 * POST: sesskey, category, provider, brief, detailed, sources[] (files),
 *       job and resume (for checkpointed requests), publish and edits (for SCORM drafts).
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_once(__DIR__ . '/classes/local/generation_checkpoint.php');
require_once(__DIR__ . '/classes/local/generation_yield.php');

use local_coursetitan\course_builder;
use local_coursetitan\generator;
use local_coursetitan\local\event_stream;
use local_coursetitan\local\generation_checkpoint;
use local_coursetitan\local\generation_yield;
use local_coursetitan\provider\factory;
use local_coursetitan\provider\provider_exception;
use local_coursetitan\scorm\activity_builder;
use local_coursetitan\scorm\draft_editor;
use local_coursetitan\scorm\draft_media;
use local_coursetitan\scorm\generation_preferences;
use local_coursetitan\source_extractor;

/** Maximum combined extracted text (bytes). */
const LOCAL_COURSETITAN_MAX_INPUT = 524288;
/** Maximum teacher instructions (bytes). */
const LOCAL_COURSETITAN_MAX_INSTRUCTIONS = 8192;
/** Maximum uploaded files per request. */
const LOCAL_COURSETITAN_MAX_FILES = 10;
/** Maximum combined upload size (bytes), before extraction. */
const LOCAL_COURSETITAN_MAX_UPLOAD_BYTES = 26214400;
/** Maximum individual upload size (bytes). */
const LOCAL_COURSETITAN_MAX_FILE_BYTES = 10485760;
/** Maximum encoded edits per review request (bytes). */
const LOCAL_COURSETITAN_MAX_EDITS = 25165824;

/**
 * Create the course under the job lock and save the result for retries.
 *
 * @param event_stream $stream Browser progress stream.
 * @param array $spec Validated course spec.
 * @param int $categoryid Destination category.
 * @param array $result Model, usage and warnings for the result.
 * @param generation_checkpoint|null $checkpoint Saved job, if any.
 */
function local_coursetitan_build_course(
    event_stream $stream,
    array $spec,
    int $categoryid,
    array $result,
    ?generation_checkpoint $checkpoint
): void {
    ignore_user_abort(true);
    if ($checkpoint) {
        $checkpoint->state['building'] = true;
        $checkpoint->save();
    }
    $stream->send(['event' => 'stage_start', 'stage' => 'build']);
    $started = microtime(true);
    $existingid = $checkpoint->state['courseid'] ?? 0;
    if ($existingid) {
        $course = get_course($existingid);
        $cm = get_coursemodule_from_id('scorm', $checkpoint->state['cmid'], $course->id, false, MUST_EXIST);
        require_capability('moodle/course:manageactivities', context_module::instance($cm->id));
        $module = $spec['sections'][0]['modules'][0];
        $renamed = $spec['course']['fullname'] !== $checkpoint->state['draft']['spec']['course']['fullname'];
        if ($renamed) {
            require_capability('moodle/course:changefullname', context_course::instance($course->id));
        }
        activity_builder::update($course, $cm, $module);
        if ($renamed) {
            update_course((object)['id' => $course->id, 'fullname' => $spec['course']['fullname']]);
            $course = get_course($existingid);
        }
    } else {
        $course = (new course_builder())->build($spec, $categoryid, (bool) get_config('local_coursetitan', 'coursevisible'));
    }
    $activities = array_sum(array_map(fn($s) => count($s['modules']), $spec['sections']));
    $stream->send([
        'event' => 'stage_done',
        'stage' => 'build',
        'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
        'detail' => get_string(
            'builtsummary',
            'local_coursetitan',
            ['sections' => count($spec['sections']), 'activities' => $activities]
        ),
    ]);

    $result = [
        'event' => 'done',
        'title' => format_string($course->fullname),
        'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
    ] + $result;
    if ($checkpoint) {
        $oldmediaitem = $checkpoint->state['draft']['mediaitem'] ?? 0;
        $draft = $checkpoint->state['draft'] ?? null;
        $checkpoint->state = ['terminal' => $result, 'courseid' => (int)$course->id];
        if ($draft && ($spec['sections'][0]['modules'][0]['content']['layout'] ?? '') === 'course') {
            $cms = get_fast_modinfo($course)->get_instances_of('scorm');
            $checkpoint->state['cmid'] = $existingid ? $cm->id : reset($cms)->id;
            $draft['spec'] = $spec;
            unset($draft['edits'], $draft['mediaitem']);
            $draft['revision'] = ($draft['revision'] ?? 0) + 1;
            $checkpoint->state['draft'] = $draft;
        }
        $checkpoint->save();
        draft_media::prune($oldmediaitem);
    }
    $stream->send($result);
}

require_login(null, false);
require_sesskey();

$categoryid = required_param('category', PARAM_INT);
$requestedprovider = optional_param('provider', '', PARAM_ALPHA);
$jobid = optional_param('job', '', PARAM_ALPHANUM);
$resume = optional_param('resume', false, PARAM_BOOL);
$publish = optional_param('publish', false, PARAM_BOOL);
$discard = optional_param('discard', false, PARAM_BOOL);
$download = optional_param('download', false, PARAM_BOOL);
$savedraft = optional_param('savedraft', false, PARAM_BOOL);
$catcontext = context_coursecat::instance($categoryid);
require_capability('local/coursetitan:generate', $catcontext);
require_capability('moodle/course:create', $catcontext);

$stream = new event_stream();
$checkpoint = null;

try {
    if ($jobid === '') {
        throw new moodle_exception('job_unavailable', 'local_coursetitan');
    }
    // Release the Moodle session before taking the job lock or contacting the provider.
    \core\session\manager::write_close();
    $checkpoint = new generation_checkpoint($jobid, $USER->id, $categoryid);
    if ($discard && empty($checkpoint->state['courseid']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $checkpoint->discard_draft();
        $stream->send(['event' => 'discarded']);
        return;
    }
    if ($resume && !$checkpoint?->state) {
        throw new moodle_exception('job_unavailable', 'local_coursetitan');
    }
    if (!empty($checkpoint->state['courseid']) && !empty($checkpoint->state['draft'])) {
        $cm = get_coursemodule_from_id('scorm', $checkpoint->state['cmid'], $checkpoint->state['courseid'], false, MUST_EXIST);
        require_capability('moodle/course:manageactivities', context_module::instance($cm->id));
    }
    if (!empty($checkpoint?->state['terminal']) && !(isset($checkpoint->state['draft'])
            && ($resume || $savedraft || $download || $publish))) {
        $stream->send($checkpoint->state['terminal']);
        return;
    }
    if (!empty($checkpoint?->state['building'])) {
        throw new moodle_exception('job_build_interrupted', 'local_coursetitan');
    }
    if ($savedraft || $download) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            $draft = $checkpoint->state['draft'] ?? null;
            if (!$draft || $_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new moodle_exception('job_unavailable', 'local_coursetitan');
            }
            $json = required_param('edits', PARAM_RAW);
            if (strlen($json) > LOCAL_COURSETITAN_MAX_EDITS) {
                throw new moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            $edits = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
            if (!is_array($edits)) {
                throw new moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            $version = $draft['revision'] ?? 0;
            if (optional_param('revision', $version, PARAM_INT) !== $version) {
                throw new moodle_exception('studio_conflict', 'local_coursetitan');
            }
            if ($download) {
                $spec = draft_editor::apply($draft['spec'], $edits);
                $index = required_param('package', PARAM_INT);
                $package = draft_editor::for_review($spec)['packages'][$index] ?? null;
                if (!$package) {
                    throw new moodle_exception('scormreviewinvalid', 'local_coursetitan');
                }
                $path = make_request_directory() . '/course.zip';
                \local_coursetitan\scorm\package_builder::build($path, $package['title'], $package['content']);
                send_temp_file($path, clean_filename($package['title']) . '.zip');
                return;
            }
            draft_editor::apply($draft['spec'], $edits, false);
            $checkpoint->state['draft']['revision'] = $version + 1;
            $itemid = $draft['mediaitem'] ?? file_get_unused_draft_itemid();
            $stored = draft_media::transform($edits, $itemid, true);
            $checkpoint->state['draft']['mediaitem'] = $itemid;
            $checkpoint->state['draft']['edits'] = $stored;
            $checkpoint->save();
            draft_media::prune($itemid, $stored);
            echo json_encode(['saved' => true, 'revision' => $version + 1]);
        } catch (JsonException | moodle_exception $e) {
            http_response_code(400);
            $message = $e instanceof moodle_exception ? $e->getMessage() : get_string('scormreviewinvalid', 'local_coursetitan');
            echo json_encode(['message' => $message], JSON_INVALID_UTF8_SUBSTITUTE);
        }
        return;
    }
    if ($publish) {
        $draft = $checkpoint->state['draft'] ?? null;
        if (!$draft || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $stream->send(['event' => 'review_error', 'message' => get_string('job_unavailable', 'local_coursetitan')]);
            return;
        }
        try {
            $json = required_param('edits', PARAM_RAW);
            if (strlen($json) > LOCAL_COURSETITAN_MAX_EDITS) {
                throw new moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            $edits = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
            if (!is_array($edits)) {
                throw new moodle_exception('scormreviewinvalid', 'local_coursetitan');
            }
            if (optional_param('revision', $draft['revision'] ?? 0, PARAM_INT) !== ($draft['revision'] ?? 0)) {
                throw new moodle_exception('studio_conflict', 'local_coursetitan');
            }
            $spec = draft_editor::apply($draft['spec'], $edits);
        } catch (JsonException | moodle_exception $e) {
            $message = $e instanceof moodle_exception ? $e->getMessage() : get_string('scormreviewinvalid', 'local_coursetitan');
            $stream->send(['event' => 'review_error', 'message' => $message]);
            return;
        }
        core_php_time_limit::raise(3600);
        raise_memory_limit(MEMORY_EXTRA);
        local_coursetitan_build_course($stream, $spec, $categoryid, $draft['result'], $checkpoint);
        return;
    }
    if (!empty($checkpoint?->state['draft'])) {
        $draft = $checkpoint->state['draft'];
        $stream->send([
            'event' => 'draft',
            'published' => !empty($checkpoint->state['courseid']),
            'warnings' => $draft['result']['warnings'],
            'revision' => $draft['revision'] ?? 0,
            'edits' => isset($draft['edits']) ? draft_media::transform($draft['edits'], $draft['mediaitem'] ?? 0, false) : null,
        ] + draft_editor::for_review($draft['spec']));
        return;
    }
    if (!empty($checkpoint?->state['input'])) {
        [$parts, $activitymode, $instructions, $requestedprovider, $detailed, $preferences] =
            $checkpoint->state['input'] + [4 => true, 5 => []];
        $sourcewarnings = $checkpoint->state['sourcewarnings'] ?? [];
    } else {
        $activitymode = 'scorm';
        $detailed = false;
        // A null depth delegates the scope and detail to the author brief.
        $preferences = ['indepth' => null];
        $brief = optional_param('brief', null, PARAM_RAW);
        if ($brief !== null) {
            [$instructions, $text] = generation_preferences::split_brief($brief);
        } else {
            // Let already-open forms submit after an upgrade. New forms send a combined brief.
            $instructions = trim(optional_param('instructions', '', PARAM_RAW));
            $text = trim(optional_param('text', '', PARAM_RAW));
        }
        if (strlen($instructions) > LOCAL_COURSETITAN_MAX_INSTRUCTIONS) {
            $stream->error(get_string('instructions_too_large', 'local_coursetitan', display_size(LOCAL_COURSETITAN_MAX_INSTRUCTIONS)));
            die;
        }

        // Build the source material: typed text first, then each uploaded file under its own heading.
        $parts = $text !== '' ? [$text] : [];
        $sourcebytes = strlen($text);
        $sourcewarnings = [];
        $files = $_FILES['sources'] ?? null;
        if ($files && is_array($files['tmp_name'])) {
            $filecount = count($files['tmp_name']);
            $totalsize = array_sum(array_map('intval', $files['size'] ?? []));
            if ($filecount > LOCAL_COURSETITAN_MAX_FILES || $totalsize > LOCAL_COURSETITAN_MAX_UPLOAD_BYTES) {
                $stream->error(get_string('sourceuploadlimits', 'local_coursetitan'));
                die;
            }
            foreach ($files['tmp_name'] as $i => $tmp) {
                $error = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $name = clean_param($files['name'][$i], PARAM_FILE);
                if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                    $sourcewarnings[] = get_string('source_unreadable', 'local_coursetitan', $name);
                    continue;
                }
                $filesize = (int) ($files['size'][$i] ?? 0);
                if ($filesize <= 0 || $filesize > LOCAL_COURSETITAN_MAX_FILE_BYTES) {
                    $stream->error(get_string('sourcefilelimits', 'local_coursetitan'));
                    die;
                }
                $content = source_extractor::extract($tmp, $name);
                if ($content === '') {
                    $sourcewarnings[] = get_string('source_unreadable', 'local_coursetitan', $name);
                    continue;
                }
                $document = "## Source file: {$name}\n\n{$content}";
                $sourcebytes += strlen($document) + ($parts ? 2 : 0);
                if ($sourcebytes > LOCAL_COURSETITAN_MAX_INPUT) {
                    $stream->error(get_string('sourcetoolarge', 'local_coursetitan', display_size(LOCAL_COURSETITAN_MAX_INPUT)));
                    die;
                }
                $parts[] = $document;
            }
        }
        if (!$parts && ($instructions === '' || $sourcewarnings)) {
            $stream->error(get_string('nosource', 'local_coursetitan') . ' ' . implode(' ', $sourcewarnings));
            die;
        }
        if ($sourcebytes > LOCAL_COURSETITAN_MAX_INPUT) {
            $stream->error(get_string('sourcetoolarge', 'local_coursetitan', display_size(LOCAL_COURSETITAN_MAX_INPUT)));
            die;
        }
        if ($sourcewarnings) {
            $stream->error(implode(' ', $sourcewarnings));
            die;
        }
        // Resolve the provider once so a later default change cannot switch providers mid-course.
        $requestedprovider = $requestedprovider ?: factory::create()->get_name();
        $checkpoint->state = [
            'input' => [$parts, $activitymode, $instructions, $requestedprovider, $detailed, $preferences],
            'events' => 0,
            'sourcewarnings' => $sourcewarnings,
        ];
        $checkpoint->save();
        $stream->send(['event' => 'source', 'chars' => core_text::strlen(implode("\n\n", $parts))]);
    }
    if ($activitymode === 'scorm' && !activity_builder::available()) {
        throw new moodle_exception('generation_scorm_unavailable', 'local_coursetitan');
    }
    if ($requestedprovider !== '' && !array_key_exists($requestedprovider, factory::get_choices())) {
        throw new moodle_exception('invalidprovider', 'local_coursetitan');
    }
    $provider = $requestedprovider === '' ? factory::create() : factory::create($requestedprovider);
    if (!$provider->is_configured()) {
        throw new moodle_exception('providerunavailable', 'local_coursetitan');
    }

    // Commit the current step even if the connection closes.
    ignore_user_abort(true);
    core_php_time_limit::raise(3600);
    raise_memory_limit(MEMORY_EXTRA);

    $provider->set_heartbeat([$stream, 'keepalive']);

    $emit = [$stream, 'send'];
    $request = null;
    if ($checkpoint) {
        $emit = static function (array $event) use ($checkpoint, $stream): void {
            if (++$checkpoint->events > $checkpoint->state['events']) {
                $stage = $event['stage'];
                if ($event['event'] === 'stage_start') {
                    $checkpoint->state['started'][$stage] ??= microtime(true);
                } else if ($event['event'] === 'stage_done' && isset($checkpoint->state['started'][$stage])) {
                    $event['elapsed_ms'] = (int) round(1000 * (microtime(true) - $checkpoint->state['started'][$stage]));
                }
                $stream->send($event);
            }
        };
        $request = static fn(...$args) => $checkpoint->request([$provider, 'generate_json'], $args);
    }
    $spec = (new generator($provider, $emit, $request))->run($parts, $activitymode, $instructions, $detailed, $preferences);
    if ($checkpoint?->advanced) {
        throw new generation_yield();
    }
    $result = [
        'model' => $provider->get_model(),
        'usage' => $spec['usage'],
        'warnings' => array_merge($sourcewarnings, $spec['warnings']),
    ];
    if (in_array($activitymode, ['mixed', 'scorm'], true)) {
        // Retain authoring context for targeted rewrites until publication or temporary-file cleanup.
        $checkpoint->state = ['draft' => ['spec' => $spec, 'result' => $result,
            'source' => $parts, 'instructions' => $instructions . generation_preferences::guidance($preferences),
            'provider' => $provider->get_name()]];
        $checkpoint->save();
        $stream->send(['event' => 'draft', 'warnings' => $result['warnings']] + draft_editor::for_review($spec));
        return;
    }
    local_coursetitan_build_course($stream, $spec, $categoryid, $result, $checkpoint);
} catch (generation_yield $e) {
    $checkpoint->state['events'] = $checkpoint->events;
    $checkpoint->save();
    $stream->send(['event' => 'continue']);
} catch (\Throwable $e) {
    if ($checkpoint && $e instanceof provider_exception && ($delay = $checkpoint->retry_delay($e)) > 0) {
        $checkpoint->state['events'] = $checkpoint->events;
        $checkpoint->save();
        $stream->send(['event' => 'continue', 'delay_ms' => $delay]);
        return;
    }
    debugging('local_coursetitan: ' . $e->getMessage() . "\n" . $e->getTraceAsString(), DEBUG_DEVELOPER);
    $message = $e instanceof \moodle_exception
        ? $e->getMessage()
        : get_string('generation_unexpected_error', 'local_coursetitan');
    if ($checkpoint && isset($checkpoint->state['draft'])) {
        // Only this build attempt may clear its own marker.
        if (($e instanceof moodle_exception) && $e->errorcode === 'job_build_interrupted') {
            $stream->error($message);
            return;
        }
        unset($checkpoint->state['building']);
        $checkpoint->save();
        $stream->send(['event' => 'review_error', 'message' => $message]);
        return;
    }
    if ($checkpoint) {
        $checkpoint->state = ['terminal' => ['event' => 'error', 'message' => $message]];
        try {
            $checkpoint->save();
        } catch (\Throwable $saveerror) {
            debugging('local_coursetitan: ' . $saveerror->getMessage(), DEBUG_DEVELOPER);
        }
    }
    $stream->error($message);
}
