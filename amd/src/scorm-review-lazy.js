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
 * SCORM draft editor and sandboxed learner preview.
 *
 * @module     local_coursetitan/scorm-review-lazy
 * @copyright  2026 JustAddWater <https://justaddwater.in>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    'use strict';

    const stringKeys = ['overview', 'title', 'intro', 'body', 'prompt', 'reveal', 'check', 'question', 'answer',
        'feedback', 'correct', 'navigation', 'heading', 'addcheck', 'removecheck', 'checklimit', 'checkminimum',
        'image', 'imagealt', 'imagehelp', 'imageremove', 'imageadded', 'imageinvalid', 'imagetotal',
        'bold', 'bullets', 'editing', 'askai', 'generate', 'cancel', 'keep', 'undo', 'rewrite_prompt', 'rewrite_field', 'working', 'simpler', 'detail', 'shorter', 'example', 'tone',
        'earlier', 'later', 'order', 'addoption', 'removeoption', 'alignment', 'left', 'center', 'full', 'before', 'after', 'layout_text', 'discardconfirm', 'completion', 'certificate', 'certificate_title', 'certificate_default'
    ].map(key => 'scormreview_' + key);

    /**
     * Initialise the editor's persistent controls.
     *
     * @param {HTMLElement} root Review section.
     * @param {Function} str Localised string lookup.
     * @param {Function} create Submit the accumulated edits.
     * @param {Function} close Discard the review.
     * @returns {Object} Editor controls for the generator.
     */
    function init(root, str, create, close, regenerate) {
        const region = name => root.querySelector('[data-region="review-' + name + '"]');
        const packages = region('package');
        const screens = region('screen');
        const fields = region('fields');
        const frame = region('preview');
        const error = region('error');
        const heading = root.querySelector('h3');
        const createButton = region('create');
        const imageTypes = ['image/png', 'image/jpeg', 'image/webp'];
        let draft;
        let edits;
        let groups;
        let refreshTimer;
        let revision = 0;
        let dirty = false;
        const changed = region('changed');
        const undo = new WeakMap();
        window.addEventListener('beforeunload', event => {
            if (draft && dirty) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
        const imageLoads = new Map();

        const label = (key, values) => str('scormreview_' + key, values);

        const current = () => draft.packages[packages.selectedIndex];

        const packageLabel = item => item.section ? item.section + ' · ' + item.title : item.title;

        /**
         * List edit groups in learner navigation order. Reference screens count toward
         * preview positions and retain their original source quotations.
         *
         * @param {Object} item SCORM package draft.
         * @returns {Array} Editable screens.
         */
        function screenGroups(item) {
            let position = 0;
            const result = [];

            function add(name, prefix, inputs, previewPosition = position++) {
                const group = {name, prefix, inputs, previewPosition};
                result.push(group);
                return group;
            }

            function ordered(list, path, visit) {
                const order = edits[packages.selectedIndex]['order:' + path] || list.map((_, i) => i);
                order.forEach(i => visit(list[i], i));
            }

            function lessonGroups(lesson, path, context) {
                ordered(lesson.slides, path + 'slides', (slide, index) => {
                    const inputs = [['title', label('title')], ['body', label('body'), true]];
                    if (item.player === 'course' && slide.activities && slide.activities.length) {
                        inputs.push(['activities/0/prompt', label('prompt'), true], ['activities/0/reveal', label('reveal'), true]);
                    }
                    Object.assign(add(context + slide.title, path + 'slides/' + index + '/', inputs), {slide, contextLesson: lesson});
                });
                if (lesson.source_quotes && lesson.source_quotes.length && item.player === 'course') {
                    position++;
                }
                lesson.questions.forEach((question, index) => {
                    const checkName = question.heading?.trim() || label('check', {number: index + 1});
                    const inputs = [['heading', label('heading')], ['text', label('question'), true]];
                    question.options.forEach((option, optionIndex) => {
                        const values = {number: optionIndex + 1};
                        inputs.push(['options/' + optionIndex + '/text', label('answer', values)],
                            ['options/' + optionIndex + '/feedback', label('feedback', values), true]);
                    });
                    const group = add(context + checkName, path + 'questions/' + index + '/', inputs);
                    Object.assign(group, {lesson, questionsPath: path + 'questions', questionIndex: index, answers: question.options});
                });
            }

            const overview = [['title', label('title')], ['intro', label('intro'), true]];
            if (item.player === 'course') {
                add(label('overview'), '', overview);
                ordered(item.content.units, 'units', (unit, unitIndex) => {
                    const unitPath = 'units/' + unitIndex + '/';
                    add(unit.title, unitPath, overview);
                    ordered(unit.lessons, unitPath + 'lessons', (lesson, lessonIndex) => {
                        const lessonPath = unitPath + 'lessons/' + lessonIndex + '/';
                        const context = unit.title + ' · ' + lesson.title;
                        Object.assign(add(context, lessonPath, overview), {lesson: lesson, questionsPath: lessonPath + 'questions'});
                        lessonGroups(lesson, lessonPath, context + ' · ');
                    });
                });
                add(label('completion'), 'completion/', [], position).completion = true;
            } else {
                Object.assign(add(label('overview'), '', overview, -1), {lesson: item.content, questionsPath: 'questions'});
                lessonGroups(item.content, '', '');
            }
            return result;
        }

        /**
         * Find a field within the selected package.
         *
         * @param {string} path Relative field path.
         * @param {Object} [item] SCORM package draft.
         * @returns {Array} Parent object and field key.
         */
        function locate(path, item = current()) {
            const keys = path.split('/');
            const key = keys.pop();
            const parent = path === 'title' ? item : keys.reduce((value, part) => value[part], item.content);
            return [parent, key];
        }

        /**
         * Apply one edit to the local preview and record it for submission.
         *
         * @param {string} path Relative field path.
         * @param {*} value New field value.
         * @param {number} [packageIndex] Edited package index.
         */
        function update(path, value, packageIndex = packages.selectedIndex) {
            const item = draft.packages[packageIndex];
            const [parent, key] = locate(path, item);
            parent[key] = value;
            dirty = true;
            changed.hidden = false;
            clearTimeout(refreshTimer);
            refreshTimer = setTimeout(() => { if (draft) { preview(); } }, 400);
            const changes = edits[packageIndex];
            const questionsPath = path.match(/^(.*?\bquestions)\//)?.[1];
            if (!questionsPath || !Object.prototype.hasOwnProperty.call(changes, questionsPath)) {
                changes[path] = value;
            }
            if (path === 'title') {
                packages.options[packageIndex].textContent = packageLabel(item);
            }
        }

        /**
         * Load the selected screen in the exact player used by the SCORM package.
         */
        function preview() {
            const item = current();
            const data = Object.assign({}, item.content, {
                title: item.title,
                review_revision: ++revision,
                review_labels: {editing: label('editing'), rewrite: label('askai')},
                preview_screen: groups[screens.selectedIndex].previewPosition,
            });
            const orders = Object.entries(edits[packages.selectedIndex]).filter(([key]) => key.startsWith('order:'))
                .sort(([a], [b]) => b.length - a.length);
            const view = orders.length ? JSON.parse(JSON.stringify(data)) : data;
            orders.forEach(([key, order]) => {
                const keys = key.slice(6).split('/');
                const field = keys.pop();
                const node = keys.reduce((value, part) => value[part], view);
                node[field] = order.map(i => node[field][i]);
            });
            const json = JSON.stringify(view).replace(/</g, '\\u003c');
            frame.srcdoc = draft.players[item.player].replace('COURSETITAN_CONTENT', () => json);
        }

        /**
         * Change a lesson's assessment list and rebuild its screen navigation.
         *
         * @param {Object} group Current screen group.
         * @param {boolean} remove Whether to remove the selected check.
         */
        function changeQuestions(group, remove) {
            const questions = group.lesson.questions.slice();
            const path = group.questionsPath;
            let index = questions.length;
            if (remove) {
                questions.splice(group.questionIndex, 1);
                index = Math.min(group.questionIndex, questions.length - 1);
            } else {
                questions.push({
                    heading: '',
                    text: '',
                    options: Array.from({length: 3}, (_, option) => ({text: '', feedback: '', is_correct: option === 0})),
                });
            }
            const changes = edits[packages.selectedIndex];
            Object.keys(changes).filter(key => key.startsWith(path + '/')).forEach(key => delete changes[key]);
            update(path, questions);
            showPackage(path + '/' + index + '/');
            fields.querySelector('input').focus();
        }

        /**
         * Render a teaching screen's image controls.
         *
         * @param {Object} group Current screen group.
         * @param {Function} addField Label and append a control.
         */
        function imageControls(group, addField) {
            const packageIndex = packages.selectedIndex;
            const path = group.prefix + 'image';
            const image = group.slide.image;
            const input = document.createElement('input');
            input.type = 'file';
            input.dataset.field = 'image';
            input.accept = imageTypes.join(',');
            addField(input, label('image'));

            const status = document.createElement('p');
            status.className = 'small text-muted';
            status.id = input.id + '-help';
            status.setAttribute('role', 'status');
            status.textContent = label(image ? 'imageadded' : 'imagehelp');
            input.setAttribute('aria-describedby', status.id);
            fields.append(status);
            const alt = document.createElement('input');
            alt.type = 'text';
            alt.maxLength = 300;
            alt.disabled = !image;
            alt.value = image?.alt ?? '';
            alt.addEventListener('input', () => update(path, {...group.slide.image, alt: alt.value}));
            addField(alt, label('imagealt'));
            alt.required = Boolean(image);
            if (image) {
                [['align', ['left', 'center', 'full']], ['placement', ['after', 'before']]].forEach(([key, choices]) => {
                    const control = document.createElement('select');
                    choices.forEach(choice => control.add(new Option(label(choice), choice)));
                    control.value = image[key] || choices[0];
                    control.onchange = () => update(path, {...group.slide.image, [key]: control.value});
                    addField(control, label(key === 'align' ? 'alignment' : 'order'));
                    if (key === 'placement') {
                        const blocks = document.createElement('div');
                        blocks.className = 'd-flex flex-wrap gap-2';
                        const render = () => {
                            const order = control.value === 'before' ? ['image', 'layout_text'] : ['layout_text', 'image'];
                            blocks.replaceChildren(...order.map(block => {
                                const row = action(block, () => control.focus());
                                row.draggable = true;
                                row.ondragstart = event => event.dataTransfer.setData('text/plain', block);
                                row.ondragover = event => event.preventDefault();
                                row.ondrop = event => {
                                    event.preventDefault();
                                    if (event.dataTransfer.getData('text/plain') === order.find(item => item !== block)) {
                                        control.value = control.value === 'before' ? 'after' : 'before';
                                        control.dispatchEvent(new Event('change'));
                                        render();
                                    }
                                };
                                return row;
                            }));
                        };
                        control.addEventListener('change', render);
                        fields.append(blocks);
                        render();
                    }
                });
            }
            const remove = action('imageremove', () => {
                imageLoads.delete(group.slide);
                createButton.disabled = imageLoads.size > 0;
                update(path, null);
                showScreen();
                fields.querySelector('input[type="file"]').focus();
            });
            remove.disabled = !image;
            fields.append(remove);

            function upload(file) {
                if (!file) {
                    return;
                }
                if (!imageTypes.includes(file.type) || file.size === 0 || file.size > draft.limits.imageBytes) {
                    status.textContent = label('imageinvalid');
                    input.value = '';
                    return;
                }
                const reader = new FileReader();
                imageLoads.set(group.slide, reader);
                createButton.disabled = true;
                input.disabled = true;
                reader.addEventListener('loadend', () => {
                    if (imageLoads.get(group.slide) !== reader) {
                        return;
                    }
                    imageLoads.delete(group.slide);
                    createButton.disabled = imageLoads.size > 0;
                    input.disabled = false;
                    const src = reader.result;
                    if (typeof src !== 'string') {
                        status.textContent = label('imageinvalid');
                        return;
                    }
                    let total = file.size;
                    edits.forEach((packageEdits, index) => Object.entries(packageEdits).forEach(([key, value]) => {
                        if ((key === 'image' || key.endsWith('/image')) && value && (index !== packageIndex || key !== path)) {
                            const encoded = value.src.split(',')[1];
                            total += Math.floor(encoded.replace(/=+$/, '').length * 3 / 4);
                        }
                    }));
                    if (total > draft.limits.totalImageBytes) {
                        status.textContent = label('imagetotal');
                        input.value = '';
                        return;
                    }
                    update(path, {src, alt: group.slide.image?.alt ?? ''}, packageIndex);
                    if (input.isConnected) {
                        showScreen();
                        document.getElementById(alt.id).focus();
                    }
                });
                reader.readAsDataURL(file);
            }
            input.addEventListener('change', () => upload(input.files[0]));
            const drop = input.parentElement;
            drop.addEventListener('dragover', event => event.preventDefault());
            drop.addEventListener('drop', event => {
                event.preventDefault();
                upload(event.dataTransfer.files[0]);
            });
        }

        /**
         * Make a text-labelled editor button.
         *
         * @param {string} key Button label key.
         * @param {Function} handler Click callback.
         * @returns {HTMLButtonElement} Editor button.
         */
        function action(key, handler) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-outline-secondary mb-3 me-2';
            button.textContent = label(key);
            button.addEventListener('click', handler);
            return button;
        }

        /**
         * Render the inputs belonging to the selected screen.
         */
        function showScreen(reload = true) {
            const group = groups[screens.selectedIndex];
            fields.replaceChildren();
            const addField = (input, name) => {
                const wrapper = document.createElement('div');
                const caption = document.createElement('label');
                input.id = 'coursetitan-review-field-' + fields.childElementCount;
                input.className = 'form-control';
                caption.htmlFor = input.id;
                caption.className = 'form-label';
                caption.textContent = name;
                wrapper.className = 'mb-3';
                wrapper.append(caption, input);
                fields.append(wrapper);
            };
            const addToggle = (name, checked, handler) => {
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = checked;
                checkbox.addEventListener('change', () => handler(checkbox.checked));
                addField(checkbox, label(name));
                checkbox.className = 'form-check-input ms-2';
            };
            group.inputs.forEach(([key, name, multiline]) => {
                const path = group.prefix + key;
                const input = document.createElement(multiline ? 'textarea' : 'input');
                if (multiline) {
                    input.rows = key === 'body' ? 7 : 3;
                }
                if (key === 'heading') {
                    input.maxLength = 120;
                }
                const [parent, field] = locate(path);
                input.value = parent[field] ?? '';
                input.dataset.field = key;
                input.addEventListener('input', () => update(path, input.value));
                addField(input, name);
                if (multiline && ['intro', 'body'].includes(key)) {
                    const toolbar = document.createElement('div');
                    toolbar.className = 'd-flex flex-wrap gap-2';
                    const format = transform => {
                        const {selectionStart, selectionEnd} = input;
                        const selected = input.value.slice(selectionStart, selectionEnd);
                        if (!selected.trim()) { input.focus(); return; }
                        input.setRangeText(transform(selected), selectionStart, selectionEnd, 'select');
                        input.dispatchEvent(new Event('input'));
                        input.focus();
                    };
                    toolbar.append(action('bold', () => format(text => '**' + text + '**')),
                        action('bullets', () => format(text => '\n\n' + text.split('\n').map(line => '- ' + line).join('\n') + '\n\n')));
                    fields.append(toolbar);
                }
            });
            if (group.answers) {
                const correct = document.createElement('select');
                group.answers.forEach((answer, index) => {
                    correct.add(new Option(label('answer', {number: index + 1}), index, false, answer.is_correct));
                });
                correct.addEventListener('change', () => group.answers.forEach((answer, index) => {
                    update(group.prefix + 'options/' + index + '/is_correct', index === correct.selectedIndex);
                }));
                addField(correct, label('correct'));
            }
            if (!group.prefix && (current().player === 'course' || current().content.layout === 'article')) {
                addToggle('navigation', current().content.show_navigation !== false, checked => update('show_navigation', checked));
            }
            if (group.completion) {
                const title = document.createElement('input');
                title.type = 'text';
                title.maxLength = 120;
                title.value = current().content.certificate_title ?? '';
                title.placeholder = label('certificate_default');
                title.disabled = current().content.certificate_enabled !== true;
                title.addEventListener('input', () => update('certificate_title', title.value));
                addToggle('certificate', !title.disabled, checked => {
                    title.disabled = !checked;
                    update('certificate_enabled', checked);
                });
                addField(title, label('certificate_title'));
            }
            if (!group.completion && !group.answers) {
                group.slide = group.slide || locate(group.prefix + 'image')[0];
                imageControls(group, addField);
            }
            if (group.lesson) {
                const count = group.lesson.questions.length;
                const add = action('addcheck', () => changeQuestions(group, false));
                if (count >= draft.limits.maxQuestions) {
                    add.disabled = true;
                    add.title = label('checklimit', {number: draft.limits.maxQuestions});
                }
                fields.append(add);
                if (group.answers) {
                    const remove = action('removecheck', () => changeQuestions(group, true));
                    if (count <= draft.limits.minQuestions) {
                        remove.disabled = true;
                        remove.title = label('checkminimum', {number: draft.limits.minQuestions});
                    }
                    fields.append(remove);
                }
            }
            if (!group.completion) {
                rewriteControls(group);
                if (!group.answers) {
                    group.inputs.filter(([key]) => key === 'title' || key.startsWith('activities/'))
                        .forEach(([key, name]) => rewriteControls(group, key, name));
                }
                orderControls(group);
            }
            if (reload) { preview(); }
        }

        function replaceQuestions(group, list) {
            const changes = edits[packages.selectedIndex];
            Object.keys(changes).filter(key => key.startsWith(group.questionsPath + '/')).forEach(key => delete changes[key]);
            update(group.questionsPath, list);
        }

        function rewriteControls(group, field, name) {
            const isQuestion = Boolean(group.answers);
            const key = field || (isQuestion ? 'text' : group.inputs.some(([input]) => input === 'body') ? 'body' : 'intro');
            const kind = isQuestion ? 'question' : key === 'activities/0/prompt' ? 'activityprompt' :
                key === 'activities/0/reveal' ? 'activityreveal' : key;
            const [owner, property] = locate(group.prefix + key);
            const historyKey = field || 'content';
            const history = undo.get(owner) || new Map();
            const box = document.createElement('details');
            box.dataset.field = field ? 'rewrite:' + field : 'rewrite';
            const summary = document.createElement('summary');
            summary.textContent = name ? label('rewrite_field', {field: name}) : label('askai');
            box.append(summary);
            const prompt = document.createElement('textarea');
            prompt.className = 'form-control my-2';
            prompt.placeholder = label('rewrite_prompt');
            prompt.setAttribute('aria-label', label('rewrite_prompt'));
            prompt.maxLength = 500;
            box.append(prompt);
            ['simpler', 'detail', 'shorter', 'example', 'tone'].forEach(key =>
                box.append(action(key, () => { prompt.value = label(key); prompt.focus(); })));
            const status = document.createElement('p');
            status.setAttribute('role', 'status');
            const apply = value => {
                if (isQuestion) {
                    const list = group.lesson.questions.slice();
                    list[group.questionIndex] = {...owner, text: value.text, options: value.options};
                    replaceQuestions(group, list);
                    return list[group.questionIndex];
                }
                update(group.prefix + key, value.text);
                return owner;
            };
            const go = action('generate', async() => {
                const original = isQuestion ? {text: owner.text, options: owner.options} : {text: owner[property]};
                const context = (group.lesson || group.contextLesson)?.slides?.map(slide => slide.body).join('\n\n').slice(0, 3500);
                const selected = {course: current().title, screen: group.name, current: original, context};
                region('controls').disabled = true;
                status.textContent = label('working');
                try {
                    const target = apply(await regenerate(kind, selected, prompt.value));
                    history.set(historyKey, original);
                    undo.set(target, history);
                    showPackage(group.prefix);
                } catch (err) {
                    status.textContent = err.message || String(err);
                } finally {
                    region('controls').disabled = false;
                }
            });
            box.append(go, action('cancel', () => { box.open = false; }), status);
            fields.append(box);
            if (history.has(historyKey)) {
                fields.append(action('keep', () => { history.delete(historyKey); showScreen(false); }),
                    action('undo', () => { apply(history.get(historyKey)); history.delete(historyKey); showPackage(group.prefix); }));
            }
            if (isQuestion) {
                const resize = add => {
                    const options = owner.options.slice();
                    if (add) { options.push({text: '', feedback: '', is_correct: false}); }
                    else if (options.pop().is_correct) { options[0] = {...options[0], is_correct: true}; }
                    const target = apply({text: owner.text, options});
                    if (undo.has(owner)) { undo.set(target, undo.get(owner)); }
                    showPackage(group.prefix);
                };
                fields.append(owner.options.length === 3 ? action('addoption', () => resize(true)) :
                    action('removeoption', () => resize(false)));
            }
        }

        function orderControls(group) {
            const match = group.prefix.match(/^(.*(?:units|lessons|slides|questions))\/(\d+)\/$/);
            if (!match) { return; }
            const [, path, raw] = match;
            const index = Number(raw);
            const [parent, key] = locate(path);
            const list = parent[key];
            const order = edits[packages.selectedIndex]['order:' + path] || list.map((_, i) => i);
            function move(from, to) {
                if (!Number.isInteger(from) || from >= order.length || from === to || from < 0 || to < 0 || to >= order.length) { return; }
                if (group.answers) {
                    const items = list.slice();
                    items.splice(to, 0, items.splice(from, 1)[0]);
                    replaceQuestions(group, items);
                    showPackage(path + '/' + to + '/');
                } else {
                    const next = order.slice();
                    next.splice(to, 0, next.splice(from, 1)[0]);
                    edits[packages.selectedIndex]['order:' + path] = next;
                    dirty = true;
                    changed.hidden = false;
                    showPackage(path + '/' + next[to] + '/');
                }
                fields.querySelector('[data-order-panel]').open = true;
                fields.querySelector('[data-order-panel] summary').focus();
            }
            const panel = document.createElement('details');
            panel.dataset.orderPanel = '';
            const title = document.createElement('summary');
            title.textContent = label('order');
            panel.append(title);
            const at = order.indexOf(index);
            const before = action('earlier', () => move(at, at - 1));
            const after = action('later', () => move(at, at + 1));
            before.disabled = at === 0;
            after.disabled = at === order.length - 1;
            panel.append(before, after);
            order.forEach((id, position) => {
                const row = action('order', () => showPackage(path + '/' + id + '/'));
                row.textContent = list[id].title || list[id].heading || list[id].text || label('check', {number: position + 1});
                row.classList.add('d-block');
                row.draggable = true;
                row.ondragstart = event => event.dataTransfer.setData('text/plain', path + '/' + position);
                row.ondragover = event => event.preventDefault();
                row.ondrop = event => {
                    event.preventDefault();
                    const value = event.dataTransfer.getData('text/plain');
                    if (value.startsWith(path + '/')) { move(Number(value.slice(path.length + 1)), position); }
                };
                panel.append(row);
            });
            fields.append(panel);
        }

        window.addEventListener('message', event => {
            const msg = event.data;
            if (!draft || event.source !== frame.contentWindow || event.origin !== 'null' ||
                    msg?.type !== 'coursetitan-select' || msg.revision !== revision || region('controls').disabled) { return; }
            const index = groups.findIndex(group => group.previewPosition === msg.position);
            if (index < 0) { return; }
            if (screens.selectedIndex !== index) {
                screens.selectedIndex = index;
                showScreen(false);
            }
            if (typeof msg.field === 'string') {
                const controls = Array.from(fields.querySelectorAll('[data-field]'));
                const target = controls.find(el => el.dataset.field === msg.field) ||
                    (msg.field.startsWith('rewrite:') && controls.find(el => el.dataset.field === 'rewrite'));
                if (target?.tagName === 'DETAILS') {
                    target.open = true;
                    target.querySelector('textarea').focus();
                } else {
                    target?.focus();
                }
            }
        });

        /**
         * Rebuild the navigation for the selected package.
         *
         * @param {string} [prefix] Screen path to reselect.
         */
        function showPackage(prefix) {
            groups = screenGroups(current());
            screens.replaceChildren(...groups.map(group => new Option(group.name)));
            if (typeof prefix === 'string') {
                screens.selectedIndex = Math.max(0, groups.findIndex(group => group.prefix === prefix));
            }
            showScreen();
        }

        packages.addEventListener('change', showPackage);
        screens.addEventListener('focus', () => {
            const updated = screenGroups(current());
            updated.forEach((group, index) => {
                screens.options[index].textContent = group.name;
            });
        });
        screens.addEventListener('change', showScreen);
        region('refresh').addEventListener('click', preview);
        createButton.addEventListener('click', () => create(edits));
        region('close').addEventListener('click', () => { if (!dirty || window.confirm(label('discardconfirm'))) { close(); } });

        return {
            show(data) {
                draft = data;
                dirty = false;
                changed.hidden = true;
                edits = draft.packages.map(() => ({}));
                packages.replaceChildren(...draft.packages.map(item => new Option(packageLabel(item))));
                region('packages').classList.toggle('d-none', draft.packages.length === 1);
                this.error('');
                root.classList.remove('d-none');
                showPackage();
                heading.focus();
            },
            hide() {
                clearTimeout(refreshTimer);
                imageLoads.clear();
                createButton.disabled = false;
                root.classList.add('d-none');
                frame.removeAttribute('srcdoc');
                fields.replaceChildren();
                draft = null;
                edits = null;
                groups = null;
            },
            busy(busy) {
                region('controls').disabled = busy;
                region('status').classList.toggle('d-none', !busy);
            },
            error(message) {
                error.textContent = message;
                error.classList.toggle('d-none', !message);
            },
        };
    }

    return {init, stringKeys};
});
