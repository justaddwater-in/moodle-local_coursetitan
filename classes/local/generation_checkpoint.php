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

namespace local_coursetitan\local;

use local_coursetitan\provider\provider_exception;

/**
 * Keeps a detailed generation moving across short, authenticated requests.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class generation_checkpoint {
    /** @var string Checkpoint file in Moodle's private temporary directory. */
    private string $path;
    private array $owner;
    private int $libraryid = 0;
    private ?int $legacyupdated = null;

    /** @var \core\lock\lock Job lock held for one HTTP request. */
    private \core\lock\lock $lock;

    /** @var array Saved inputs, responses and result. */
    public array $state = [];

    /** @var int Number of provider calls encountered on this pass. */
    private int $calls = 0;

    /** @var bool Whether this pass contacted the provider. */
    public bool $advanced = false;

    /** @var int Number of deterministic progress events encountered on this pass. */
    public int $events = 0;

    /**
     * Open a checkpoint scoped to the caller and target course category.
     *
     * @param string $id Random browser-generated job ID.
     * @param int $userid User ID.
     * @param int $categoryid Category ID.
     */
    public function __construct(string $id, int $userid, int $categoryid) {
        if (!preg_match('/\A[a-f0-9]{32}\z/', $id)) {
            throw new \moodle_exception('job_unavailable', 'local_coursetitan');
        }
        global $DB;
        $this->owner = ['userid' => $userid, 'categoryid' => $categoryid, 'job' => $id];
        $key = $userid . '-' . $categoryid . '-' . $id;
        $directory = make_temp_directory('local_coursetitan');
        $this->path = $directory . '/' . $key . '.json';
        $lock = \core\lock\lock_config::get_lock_factory('local_coursetitan')->get_lock($key, 10);
        if (!$lock) {
            throw new \moodle_exception('job_busy', 'local_coursetitan');
        }
        $this->lock = $lock;
        $project = $DB->get_record('local_coursetitan_library', $this->owner, 'id,state');
        if ($project) {
            $this->libraryid = $project->id;
            $this->state = json_decode($project->state, true, 512, JSON_THROW_ON_ERROR);
        } else if (is_file($this->path)) {
            $this->state = json_decode(file_get_contents($this->path), true, 512, JSON_THROW_ON_ERROR);
            if (isset($this->state['draft']) || ($this->state['terminal']['event'] ?? '') === 'done') {
                $this->legacyupdated = filemtime($this->path) ?: null;
            }
        }
    }

    /**
     * Save validated server-side state before returning control to the browser.
     */
    public function save(): void {
        global $DB;
        $temporary = $this->path . '.tmp';
        $json = json_encode($this->state, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $draft = $this->state['draft'] ?? null;
        $published = ($this->state['terminal']['event'] ?? '') === 'done';
        if ($draft || $published) {
            $row = (object)($this->owner + [
                'state' => $json, 'timemodified' => time(), 'courseid' => $this->state['courseid'] ?? 0,
                'title' => $draft['edits'][0]['title'] ?? $draft['spec']['course']['fullname'] ?? $this->state['terminal']['title'],
            ]);
            if ($this->libraryid) {
                $row->id = $this->libraryid;
                $DB->update_record('local_coursetitan_library', $row);
            } else {
                $row->timecreated = $this->legacyupdated === null ? $row->timemodified : 0;
                $row->timemodified = $this->legacyupdated ?? $row->timemodified;
                $this->libraryid = $DB->insert_record('local_coursetitan_library', $row);
            }
            if (is_file($this->path)) {
                unlink($this->path);
            }
            return;
        }
        if (file_put_contents($temporary, $json) !== strlen($json) || !rename($temporary, $this->path)) {
            throw new \moodle_exception('job_unavailable', 'local_coursetitan');
        }
        if ($this->libraryid && ($this->state['terminal']['event'] ?? '') === 'discarded') {
            $DB->delete_records('local_coursetitan_library', ['id' => $this->libraryid]);
        }
    }

    /**
     * Discard an unpublished draft while holding the job lock.
     *
     * @return bool Whether a draft was discarded.
     */
    public function discard_draft(): bool {
        if (empty($this->state['draft']) || !empty($this->state['courseid']) || !empty($this->state['building'])) {
            return false;
        }
        $mediaitem = $this->state['draft']['mediaitem'] ?? 0;
        $this->state = ['terminal' => ['event' => 'discarded']];
        $this->save();
        \local_coursetitan\scorm\draft_media::prune($mediaitem);
        return true;
    }

    /**
     * Replay previous provider responses and make at most one new request.
     *
     * @param callable $request Provider request.
     * @param array $arguments System, messages, name and schema.
     * @return array Provider result.
     */
    public function request(callable $request, array $arguments): array {
        $fingerprint = hash('sha256', serialize($arguments));
        if (isset($this->state['responses'][$this->calls])) {
            $saved = $this->state['responses'][$this->calls++];
            if ($saved['fingerprint'] !== $fingerprint) {
                throw new \moodle_exception('job_changed', 'local_coursetitan');
            }
        } else {
            if ($this->advanced) {
                throw new generation_yield();
            }
            $this->advanced = true;
            $saved = ['fingerprint' => $fingerprint];
            try {
                $saved['result'] = $request(...$arguments);
            } catch (provider_exception $e) {
                if ($e->rawoutput === null) {
                    throw $e;
                }
                // The generator only needs to know this response can be retried.
                $saved['error'] = (string) $e->a;
            }
            $this->state['responses'][$this->calls++] = $saved;
            unset($this->state['provider_retries']);
            $this->save();
        }
        if (isset($saved['error'])) {
            throw new provider_exception($saved['error'], 0, '');
        }
        return $saved['result'];
    }

    /**
     * Allow a temporarily unavailable provider to resume the same unfinished step.
     *
     * @param provider_exception $error Provider failure after its own HTTP retries.
     * @return int Delay in milliseconds, or 0 for a terminal failure.
     */
    public function retry_delay(provider_exception $error): int {
        $status = $error->httpstatus;
        $attempt = $this->state['provider_retries'] ?? 0;
        if (($status !== 408 && $status !== 429 && $status < 500) || $attempt >= 2) {
            return 0;
        }
        $this->state['provider_retries'] = $attempt + 1;
        return 15000 * ($attempt + 1);
    }

    /**
     * Release the Moodle lock after the response is committed.
     */
    public function __destruct() {
        if (isset($this->lock)) {
            $this->lock->release();
        }
    }
}
