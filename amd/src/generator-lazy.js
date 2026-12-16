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
 * CourseTitan generator page: posts the form and renders the progress stream.
 *
 * @module     local_coursetitan/generator
 * @copyright  2026 JustAddWater <https://justaddwater.in>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/str', 'local_coursetitan/scorm-studio-lazy', 'core/ajax'], function(Str, ScormStudio, Ajax) {
    'use strict';

    var ICON = {
        pending: '○',
        running: '<span class="spinner-border spinner-border-sm text-primary" role="status"></span>',
        done: '<span class="text-success">✓</span>',
        failed: '<span class="text-danger">✕</span>'
    };

    var STEPS = ['outline', 'content', 'build'];

    /**
     * Page controller.
     *
     * @param {HTMLElement} root
     * @param {Object} config
     */
    function Generator(root, config) {
        this.root = root;
        this.config = config;
        this.form = root.querySelector('[data-region="form"]');
        this.button = root.querySelector('[data-action="generate"]');
        this.providerselect = this.region('providerselect');
        this.providermodel = this.region('providermodel');
        this.placeIntroBelowHeading();
        if (this.providerselect) {
            this.providerselect.addEventListener('change', this.updateProviderModel.bind(this));
            this.updateProviderModel();
        }
        this.timer = null;
        this.finished = false;
        this.strings = {};
        this.draftRequest = null;
        this.draftKey = 'coursetitan.studio.' + config.userid;
        this.review = ScormStudio.init(this.region('review'), this.str.bind(this), {
            create: this.publish.bind(this),
            download: async (edits, pkg) => {
                const payload = new FormData();
                Object.entries({job: this.job, category: this.category, sesskey: config.sesskey, download: 1,
                    revision: this.draftRevision, package: pkg, edits: JSON.stringify(edits)}).forEach(([key, val]) => payload.set(key, val));
                const response = await fetch(config.streamUrl, {method: 'POST', body: payload, credentials: 'same-origin'});
                if (response.headers.get('Content-Type')?.includes('json')) { throw new Error((await response.json()).message); }
                if (!response.ok || !response.headers.has('Content-Disposition')) { throw new Error(this.strings.js_request_failed); }
                return response.blob();
            },
            discard: this.closeReview.bind(this),
            save: this.saveReview.bind(this),
            rewrite: (kind, context, prompt) => Ajax.call([{methodname: 'local_coursetitan_rewrite', args: {
                job: this.job, category: Number(this.category), kind, context: JSON.stringify(context), prompt
            }}])[0].then(JSON.parse),
        }, config.studioAssets);
        this.form.addEventListener('submit', this.submit.bind(this));
        if (!config.fresh) { this.resumeReview(); }
    }

    /**
     * Place the introduction between the page heading and secondary navigation.
     *
     * Moodle renders secondary navigation before plugin page content, so move
     * the existing accessible introduction into the page header after rendering.
     */
    Generator.prototype.placeIntroBelowHeading = function() {
        var intro = this.region('intro');
        var secondaryNavigation = document.querySelector('.secondary-navigation');
        if (!intro || !secondaryNavigation || !secondaryNavigation.parentNode) {
            return;
        }
        secondaryNavigation.parentNode.insertBefore(intro, secondaryNavigation);
        intro.classList.add('mt-2', 'mb-3');
    };

    /**
     * Keep the selected model visible when the teacher changes provider.
     */
    Generator.prototype.updateProviderModel = function() {
        if (!this.providerselect || !this.providermodel) {
            return;
        }
        var option = this.providerselect.options[this.providerselect.selectedIndex];
        this.providermodel.textContent = option && option.dataset.model ?
            this.providermodel.dataset.template.replace('__MODEL__', option.dataset.model) : '';
    };

    /**
     * Find an element by data-region inside an optional parent.
     *
     * @param {string} name
     * @param {HTMLElement} [parent]
     * @returns {HTMLElement}
     */
    Generator.prototype.region = function(name, parent) {
        return (parent || this.root).querySelector('[data-region="' + name + '"]');
    };

    /**
     * Show or hide an element.
     *
     * @param {HTMLElement} el
     * @param {boolean} visible
     */
    Generator.prototype.toggle = function(el, visible) {
        el.classList.toggle('d-none', !visible);
    };

    /**
     * Set a step's state, and optionally its detail text.
     *
     * @param {string} step
     * @param {string} state pending|running|done|failed
     * @param {string} [detail]
     */
    Generator.prototype.setStep = function(step, state, detail) {
        var li = this.root.querySelector('[data-step="' + step + '"]');
        if (!li) {
            return;
        }
        this.region('icon', li).innerHTML = ICON[state];
        li.dataset.state = state;
        if (detail !== undefined) {
            this.region('detail', li).textContent = detail;
        }
    };

    /**
     * Load the strings the stream handler needs.
     *
     * @returns {Promise}
     */
    Generator.prototype.loadStrings = function() {
        var keys = ['js_nosource', 'js_connectionlost', 'js_elapsed', 'js_tokens', 'js_summary', 'js_skipped',
            'js_http_error', 'js_request_failed'].concat(ScormStudio.stringKeys);
        var self = this;
        return Str.get_strings(keys.map(function(k) {
            return {key: k, component: 'local_coursetitan'};
        })).then(function(values) {
            keys.forEach(function(k, i) {
                self.strings[k] = values[i];
            });
            return null;
        });
    };

    /**
     * Fill {name} placeholders.
     *
     * @param {string} key
     * @param {Object} values
     * @returns {string}
     */
    Generator.prototype.str = function(key, values) {
        return (this.strings[key] || key).replace(/\{(\w+)\}/g, function(m, name) {
            return values && values[name] !== undefined ? values[name] : m;
        });
    };

    /**
     * Form submit handler.
     *
     * @param {Event} e
     */
    Generator.prototype.submit = function(e) {
        e.preventDefault();
        if (this.button.disabled || !this.form.reportValidity()) {
            return;
        }
        this.button.disabled = true;
        var self = this;
        var data = new FormData(this.form);
        var files = this.form.querySelector('input[type="file"]').files;
        var formError = this.region('formerror');

        this.loadStrings().then(function() {
            if (!String(data.get('brief') || '').trim() && files.length === 0) {
                formError.textContent = self.strings.js_nosource;
                self.toggle(formError, true);
                self.button.disabled = false;
                return null;
            }
            self.toggle(formError, false);
            data.append('sesskey', self.config.sesskey);
            self.start(data);
            return null;
        }).catch(function(err) {
            self.fail(String(err));
        });
    };

    /**
     * Reset the UI and open the stream.
     *
     * @param {FormData} data
     */
    Generator.prototype.start = function(data) {
        var self = this;
        this.finished = false;
        this.draftRequest = null;
        this.button.disabled = true;
        this.toggle(this.region('progress'), true);
        this.toggle(this.region('result'), false);
        this.toggle(this.region('error'), false);
        this.toggle(this.region('bar'), false);
        this.region('current').textContent = '';
        STEPS.forEach(function(s) {
            self.setStep(s, 'pending', '');
        });

        var started = Date.now();
        var elapsed = this.region('elapsed');
        clearInterval(this.timer);
        this.timer = setInterval(function() {
            var s = Math.round((Date.now() - started) / 1000);
            elapsed.textContent = self.str('js_elapsed', {time: Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2)});
        }, 1000);

        var bytes = window.crypto.getRandomValues(new Uint8Array(16));
        var job = Array.from(bytes, function(byte) {
            return ('0' + byte.toString(16)).slice(-2);
        }).join('');
        data.append('job', job);
        var resume = new FormData();
        resume.append('job', job);
        resume.append('resume', '1');
        resume.append('category', data.get('category'));
        resume.append('sesskey', this.config.sesskey);
        this.job = job;
        this.category = data.get('category');

        var advance = function(payload, retry) {
            self.continueJob = false;
            self.continueDelay = 0;
            return self.request(payload).then(function() {
                    if (self.finished || self.draftRequest || self.continueJob) {
                        return null;
                    }
                    throw new Error(self.strings.js_connectionlost);
                }).catch(function(err) {
                    if (retry && !self.finished && !self.draftRequest) {
                        return advance(payload, false);
                    }
                    throw err;
                }).then(function() {
                    if (!self.finished && !self.draftRequest && self.continueJob) {
                        if (self.continueDelay > 0) {
                            return new Promise(function(resolve) {
                                setTimeout(resolve, self.continueDelay);
                            }).then(function() {
                                return advance(resume, true);
                            });
                        }
                        return advance(resume, true);
                    }
                    return null;
                });
        };
        advance(data, true)
            .catch(function(err) {
                self.fail(err && err.message ? err.message : self.strings.js_request_failed);
            });
    };

    /**
     * Submit a generation or publishing request and consume the stream.
     *
     * @param {FormData} payload Request parameters.
     * @returns {Promise}
     */
    Generator.prototype.request = function(payload) {
        var self = this;
        return fetch(this.config.streamUrl, {method: 'POST', body: payload, credentials: 'same-origin'})
            .then(function(response) {
                if (!response.ok || !response.body) {
                    throw new Error(self.str('js_http_error', {status: response.status}));
                }
                return self.read(response.body.getReader());
            });
    };

    /**
     * Create the course from the reviewed draft and associated edits.
     *
     * @param {Object[]} edits Changed fields, grouped by package.
     */
    Generator.prototype.publish = function(edits) {
        var self = this;
        var payload = this.draftRequest;
        payload.set('edits', JSON.stringify(edits));
        payload.set('revision', this.draftRevision);
        this.finished = false;
        this.review.error('');
        this.review.busy(true);

        var attempt = function() {
            return self.request(payload).then(function() {
                if (!self.finished) {
                    throw new Error(self.strings.js_connectionlost);
                }
                return null;
            });
        };
        attempt().catch(function() {
            return self.finished ? null : attempt();
        }).catch(function(err) {
            self.reviewError(err && err.message ? err.message : self.strings.js_request_failed);
        });
    };

    /**
     * Leave the draft editor, making the source form available again.
     */
    Generator.prototype.saveReview = async function(edits) {
        var payload = new FormData();
        payload.append('job', this.job);
        payload.append('category', this.category);
        payload.append('sesskey', this.config.sesskey);
        payload.append('savedraft', '1');
        payload.append('revision', this.draftRevision);
        payload.append('edits', JSON.stringify(edits));
        var response = await fetch(this.config.streamUrl, {method: 'POST', body: payload, credentials: 'same-origin'});
        var result = await response.json();
        if (!response.ok || result.saved !== true) {
            throw new Error(result.message || this.strings.js_request_failed);
        }
        this.draftRevision = result.revision;
        this.rememberReview({job: this.job, category: this.category});
    };

    Generator.prototype.rememberReview = function(pointer) {
        try {
            if (pointer) {
                window.sessionStorage.setItem(this.draftKey, JSON.stringify(pointer));
            } else {
                window.sessionStorage.removeItem(this.draftKey);
            }
        } catch (error) {
            // The draft is still saved on Moodle when browser storage is disabled.
        }
    };

    Generator.prototype.resumeReview = function() {
        var pointer;
        try {
            pointer = this.config.draft || JSON.parse(window.sessionStorage.getItem(this.draftKey));
        } catch (error) {
            return;
        }
        if (!pointer?.job || !pointer.category) {
            return;
        }
        this.button.disabled = true;
        this.job = pointer.job;
        this.category = pointer.category;
        var payload = new FormData();
        payload.append('job', this.job);
        payload.append('category', this.category);
        payload.append('sesskey', this.config.sesskey);
        payload.append('resume', '1');
        this.loadStrings().then(() => this.request(payload)).then(() => {
            if (!this.draftRequest) {
                this.rememberReview(null);
                this.button.disabled = false;
            }
        }).catch(error => this.fail(error.message));
    };

    Generator.prototype.closeReview = function() {
        var payload = new FormData();
        payload.append('category', this.category);
        payload.append('job', this.job);
        payload.append('sesskey', this.config.sesskey);
        payload.append('discard', '1');
        this.review.busy(true);
        this.request(payload).then(() => {
            if (this.draftRequest) {
                this.reviewError(this.strings.js_connectionlost);
            }
        }).catch(err => this.reviewError(err.message));
    };

    Generator.prototype.finishDiscard = function() {
        this.rememberReview(null);
        this.draftRequest = null;
        this.form.hidden = false;
        this.review.busy(false);
        this.review.hide();
        this.button.disabled = false;
        this.toggle(this.region('progress'), false);
        this.button.focus();
    };

    /**
     * Return control to the editor with its current edits preserved.
     *
     * @param {string} message Error shown to the teacher.
     */
    Generator.prototype.reviewError = function(message) {
        this.finished = true;
        this.review.busy(false);
        this.review.error(message);
        this.setStep('build', 'pending', '');
    };

    /**
     * Read Server-Sent Events from the response body.
     *
     * @param {ReadableStreamDefaultReader} reader
     * @returns {Promise}
     */
    Generator.prototype.read = function(reader) {
        var self = this;
        var decoder = new TextDecoder();
        var pending = '';

        var readNextChunk = function() {
            return reader.read().then(function(chunk) {
                if (chunk.done) {
                    return null;
                }
                pending += decoder.decode(chunk.value, {stream: true});
                var events = pending.split(/\r?\n\r?\n/);
                pending = events.pop();
                events.forEach(function(raw) {
                    var payload = raw.split(/\r?\n/)
                        .filter(function(line) {
                            return line.indexOf('data:') === 0;
                        })
                        .map(function(line) {
                            return line.slice(5).trim();
                        })
                        .join('');
                    if (payload) {
                        try {
                            self.handle(JSON.parse(payload));
                        } catch (err) {
                            window.console.warn('CourseTitan: bad event', err);
                        }
                    }
                });
                return readNextChunk();
            });
        };
        return readNextChunk();
    };

    /**
     * Apply one event to the UI.
     *
     * @param {Object} ev
     */
    Generator.prototype.handle = function(ev) {
        switch (ev.event) {
            case 'stage_start':
                this.setStep(ev.stage, 'running', ev.detail);
                if (ev.stage === 'content' && ev.total) {
                    this.progress(0, ev.total);
                }
                break;
            case 'stage_progress':
                this.progress(ev.done, ev.total);
                this.region('current').textContent = ev.label || '';
                break;
            case 'stage_done':
                if (ev.stage === 'content') {
                    this.toggle(this.region('bar'), false);
                    this.region('current').textContent = '';
                }
                this.setStep(ev.stage, 'done', this.describe(ev));
                break;
            case 'done':
                this.complete(ev);
                break;
            case 'draft':
                this.draftRevision = ev.revision || 0;
                this.finished = true;
                clearInterval(this.timer);
                this.draftRequest = new FormData();
                this.draftRequest.append('job', this.job);
                this.draftRequest.append('category', this.category);
                this.draftRequest.append('sesskey', this.config.sesskey);
                this.draftRequest.append('publish', '1');
                this.form.hidden = true;
                this.root.querySelector('[data-studio="discard"]').hidden = !!ev.published;
                this.root.querySelector('[data-studio="create"]').textContent = ev.published ? this.config.updateLabel : this.config.createLabel;
                this.review.show(ev);
                break;
            case 'discarded':
                this.finishDiscard();
                break;
            case 'continue':
                this.continueJob = true;
                this.continueDelay = ev.delay_ms || 0;
                break;
            case 'error':
                if (this.draftRequest) {
                    this.reviewError(ev.message);
                } else {
                    this.fail(ev.message);
                }
                break;
            case 'review_error':
                this.reviewError(ev.message);
                break;
        }
    };

    /**
     * Update the activity progress bar.
     *
     * @param {number} done
     * @param {number} total
     */
    Generator.prototype.progress = function(done, total) {
        var bar = this.region('bar');
        this.toggle(bar, true);
        bar.firstElementChild.style.width = Math.round(100 * done / Math.max(1, total)) + '%';
        this.setStep('content', 'running', done + ' / ' + total);
    };

    /**
     * Detail text for a finished step.
     *
     * @param {Object} ev
     * @returns {string}
     */
    Generator.prototype.describe = function(ev) {
        var parts = [];
        if (ev.detail) {
            parts.push(ev.detail);
        }
        parts.push((ev.elapsed_ms / 1000).toFixed(1) + 's');
        return parts.join(' · ');
    };

    /**
     * Show the finished course.
     *
     * @param {Object} ev
     */
    Generator.prototype.complete = function(ev) {
        this.rememberReview(null);
        this.form.hidden = false;
        if (this.draftRequest) {
            this.draftRequest = null;
            this.review.busy(false);
            this.review.hide();
        }
        this.finished = true;
        clearInterval(this.timer);
        this.button.disabled = false;

        // The final event confirms that course creation succeeded. Reconcile the
        // build step here as a safeguard if its stage_done event was not rendered.
        this.setStep('build', 'done');
        this.toggle(this.region('bar'), false);
        this.region('current').textContent = '';

        this.region('title').textContent = ev.title;
        this.region('open').href = ev.url;
        var usage = ev.usage || {};
        this.region('summary').textContent = this.str('js_summary', {
            model: ev.model,
            tokens: this.str('js_tokens', {'in': usage.in || 0, out: usage.out || 0, cached: usage.cache || 0})
        });

        this.showWarnings(this.region('warnings'), ev.warnings);
        this.toggle(this.region('result'), true);
        this.region('result').scrollIntoView({behavior: 'smooth', block: 'nearest'});
    };

    /**
     * Show generation notes in the draft or result.
     *
     * @param {HTMLElement} list Warnings list.
     * @param {string[]} [warnings] Notes from the generator.
     */
    Generator.prototype.showWarnings = function(list, warnings) {
        list.textContent = '';
        (warnings || []).forEach(function(w) {
            var li = document.createElement('li');
            li.textContent = w;
            list.appendChild(li);
        });
        this.toggle(list, list.children.length > 0);
    };

    /**
     * Show an error and mark the running step as failed.
     *
     * @param {string} message
     */
    Generator.prototype.fail = function(message) {
        var self = this;
        this.finished = true;
        clearInterval(this.timer);
        this.button.disabled = false;
        STEPS.forEach(function(s) {
            var li = self.root.querySelector('[data-step="' + s + '"]');
            if (li && li.dataset.state === 'running') {
                self.setStep(s, 'failed');
            }
        });
        var box = this.region('error');
        box.textContent = message;
        this.toggle(box, true);
    };

    return {
        /**
         * Initialise the page.
         *
         * @param {Object} config
         * @param {string} config.streamUrl
         * @param {string} config.sesskey
         */
        init: function(config) {
            var root = document.querySelector('[data-region="coursetitan"]');
            if (root) {
                new Generator(root, config);
            }
        }
    };
});
