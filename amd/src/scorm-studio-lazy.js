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
 * Visual authoring for the editable fields in a generated SCORM course.
 *
 * @module local_coursetitan/scorm-studio-lazy
 */
define(['require'], function(require) {
    'use strict';

    const stringKeys = ['ai_updated', 'ai_new_badge', 'ai_updated_badge', 'ai_added_one', 'ai_added_many', 'ai_added_at',
        'ai_slide_range', 'ai_slide_item', 'ai_keep_slide', 'ai_keep_slides', 'ai_discard_slide', 'ai_discard_slides', 'ai_slides_kept','ai_image_failed', 'ai_image_missing', 'ai_image_limit', 'ai_edit_unsupported', 'ai_generate', 'ai_applies_to', 'ai_whole_slide', 'ai_insert_after', 'ai_insert_before', 'ai_insert_start', 'ai_insert_end', 'ai_insert_where', 'ai_readonly', 'ai_timeout', 'ai_content_changed', 'ai_cancelled', 'keep_one_slide', 'empty_image', 'block_image_invalid', 'block_image_placeholder', 'slide_deleted', 'slide_menu', 'copy_slide', 'delete_slide', 'earlier', 'later', 'question_edit_help', 'check_help', 'move_option', 'block_video', 'video_help', 'video_invalid', 'remove_option', 'video_file_invalid', 'video_total', 'video_unavailable', 'video_file_unavailable', 'video_loading', 'block_knowledgecheck', 'answer_label', 'cell_label', 'cell_separator', 'true_label', 'false_label', 'partner', 'quiz_order_hint', 'quiz_fill_hint', 'quiz_multi_hint', 'summary', 'bold', 'italic', 'underline', 'commands', 'command_hint', 'no_results', 'checklist', 'ready_note', 'quiz_invalid', 'slides_count', 'add_pages', 'describe', 'count', 'generate', 'cancel', 'generating', 'download_error', 'keep', 'dismiss', 'lock', 'unlock', 'hide_block', 'show_block', 'block_deleted', 'undo_delete', 'contrast_issue', 'alt_total', 'download', 'restart', 'block_up', 'block_down', 'block_remove', 'duplicate', 'block_spacer', 'block_code', 'block_takeaways', 'block_reflection', 'block_steps', 'block_flip', 'block_table', 'new_title', 'new_body', 'feedback', 'answer', 'blank_field', 'publish_ready', 'new_option', 'new_feedback', 'theme', 'suggestion', 'focus', 'exit', 'missing_image', 'missing_alt', 'inline_hint', 'block_drop', 'block_handle', 'block_heading', 'block_text', 'block_callout',
        'block_heading_seed', 'block_callout_seed', 'block_quote_seed', 'block_quote', 'block_divider', 'block_image', 'block_imagetext', 'block_columns', 'block_accordion', 'block_worked',
        'block_practice', 
        
        'block_detail', 'selection', 'screen', 'check', 'source', 'completion',
        'save', 'saved', 'saving', 'unsaved', 'preview', 'canvas', 'loading', 'load_failed', 'overview', 'content',
        'confirm', 'saving_error', 'title_block', 'rewriting', 'rewrite_error', 'image_ready'].map(key => 'studio_' + key);
    let engine;

    function coursetitanMarkText(element, marks) {
        const tags = {bold: 'strong', italic: 'em', underline: 'u', strike: 's', highlight: 'mark'};
        for (const mark of marks || []) {
            if (!mark.label || !Object.hasOwn(tags, mark.kind)) { continue; }
            const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
            const nodes = [];
            let text = '';
            while (walker.nextNode()) {
                const node = walker.currentNode;
                nodes.push({node, at: text.length});
                text += node.data;
            }
            let offset = -mark.label.length;
            for (let i = 0; i <= mark.occurrence; i++) {
                offset = text.indexOf(mark.label, offset + mark.label.length);
                if (offset < 0) { break; }
            }
            if (offset < 0) { continue; }
            for (const {node, at} of nodes) {
                const from = Math.max(0, offset - at);
                const to = Math.min(node.length, offset + mark.label.length - at);
                if (from >= to) { continue; }
                const range = document.createRange();
                range.setStart(node, from);
                range.setEnd(node, to);
                range.surroundContents(document.createElement(tags[mark.kind]));
            }
        }
    }

    function loadEngine(directory) {
        if (!engine) {
            if (!document.querySelector('[data-coursetitan-grapes]')) {
                const css = document.createElement('link');
                css.rel = 'stylesheet';
                css.href = directory + '/css/grapes.min.css';
                css.dataset.coursetitanGrapes = '';
                document.head.append(css);
            }
            engine = new Promise((resolve, reject) => require([directory + '/grapes.min.js'], resolve, reject))
                .catch(error => {
                    engine = null;
                    throw error;
                });
        }
        return engine;
    }

    const blockTags = {video: 'figure', knowledgecheck: 'section', spacer: 'div', code: 'pre', takeaways: 'aside', reflection: 'aside', steps: 'div', flip: 'div', table: 'div', heading: 'h3', text: 'div', callout: 'aside', quote: 'blockquote', divider: 'hr',
        image: 'figure', imagetext: 'div', columns: 'div', accordion: 'div', worked: 'div', practice: 'div'};
    const basicBlocks = {
        heading: 'block_heading_seed', text: 'new_body', callout: 'block_callout_seed', quote: 'block_quote_seed', divider: null,
        image: null, imagetext: 'new_body', columns: 'new_body', accordion: 'block_accordion',
        worked: 'block_worked', practice: 'block_practice',
    };
    const mediaKinds = ['image', 'imagetext'];
    const detailKinds = ['flip', 'columns', 'accordion', 'worked', 'practice'];
    const fonts = {sans: 'Arial, sans-serif', serif: 'Georgia, serif', mono: 'Consolas, monospace'};

    function textHtml(value, links = [], marks = []) {
        const node = document.createElement('span');
        value = value || '';
        const matches = links.map(link => {
            let offset = -link.label.length;
            for (let i = 0; i <= link.occurrence; i++) {
                offset = value.indexOf(link.label, offset + link.label.length);
                if (offset < 0) { break; }
            }
            return {...link, offset};
        }).filter(link => link.offset >= 0 && validUrl(link.url)).sort((a, b) => a.offset - b.offset);
        let from = 0;
        matches.forEach(({offset, label, url}) => {
            if (offset >= from) {
                node.append(document.createTextNode(value.slice(from, offset)));
                const anchor = document.createElement('a');
                anchor.href = url;
                anchor.target = '_blank';
                anchor.rel = 'noopener noreferrer';
                anchor.textContent = label;
                node.append(anchor);
                from = offset + label.length;
            }
        });
        node.append(document.createTextNode(value.slice(from)));
        coursetitanMarkText(node, marks);
        return node.innerHTML.replace(/\r?\n/g, '<br>');
    }

    function mediaStyle(image) {
        const style = {};
        if (image.width) { style.width = image.width + '%'; }
        if (image.radius !== undefined) { style['border-radius'] = image.radius + 'px'; }
        return style;
    }

    function validUrl(value) {
        if (!/^https?:\/\//i.test(value) || /[\\\s]/.test(value)) { return false; }
        try {
            const url = new URL(value);
            return Boolean(url.hostname && !url.username && !url.password);
        } catch (error) {
            return false;
        }
    }

    function locateField(data, path) {
        const parts = path.split('/');
        const key = parts.pop();
        return [parts.reduce((node, part) => node?.[part], data), key];
    }

    function screenList(packages, tr) {
        const screens = [];
        packages.forEach(({title, player, content, section}, pkg) => {
            let position = player === 'course' ? 0 : -1;
            const add = (group, type, prefix, fallback, fields, extra = {}) => {
                screens.push({pkg, position: position++, group, type, prefix, fallback, fields, key: type + ':' + prefix, ...extra});
            };
            function lessonScreens(lesson, prefix, group) {
                lesson.slides.forEach((slide, index) => {
                    const path = prefix + 'slides/' + index + '/';
                    const fields = {title: path + 'title', body: path + 'body'};
                    if (player === 'course' && slide.activities?.length) {
                        fields.prompt = path + 'activities/0/prompt';
                        fields.reveal = path + 'activities/0/reveal';
                    }
                    add(group, 'teaching', path, slide.title, fields);
                });
                if (player === 'course' && !lesson.hide_source && lesson.source_quotes?.length) {
                    add(group, 'reference', prefix, tr('source'), {}, {reference: prefix + 'source_quotes', omit: prefix + 'hide_source'});
                }
                lesson.questions.forEach((question, index) => {
                    const path = prefix + 'questions/' + index + '/';
                    add(group, 'assessment', path, tr('check', {n: index + 1}), {body: path + 'text'}, {question});
                });
            }
            const group = section || title;
            if (!content.hide_intro) {
                add(group, 'overview', '', tr('overview'), {title: 'title', body: 'intro'}, {omit: 'hide_intro'});
            }
            if (player === 'course') {
                content.units.forEach((unit, index) => {
                    const path = 'units/' + index + '/';
                    if (!unit.hide_intro) {
                        add(unit.title, 'unit', path, unit.title, {title: path + 'title', body: path + 'intro'}, {omit: path + 'hide_intro'});
                    }
                    unit.lessons.forEach((lesson, lessonIndex) => {
                        const lp = path + 'lessons/' + lessonIndex + '/';
                        if (!lesson.hide_intro) {
                            add(unit.title, 'lesson', lp, lesson.title, {title: lp + 'title', body: lp + 'intro'},
                                {omit: lp + 'hide_intro'});
                        }
                        lessonScreens(lesson, lp, unit.title);
                    });
                });
                if (!content.hide_completion) {
                    add(group, 'completion', '', tr('completion'), {}, {omit: 'hide_completion'});
                }
            } else {
                lessonScreens(content, '', group);
            }
        });
        return screens;
    }

    function init(root, str, actions, directory) {
        const ui = name => root.querySelector('[data-studio="' + name + '"]');
        const tr = (key, values) => str('studio_' + key, values);
        const canvas = ui('canvas');
        let preview = ui('preview');
        const sidebar = ui('slides');
        let editor;
        let draft;
        let selected;
        let activeBlock;
        let aiCandidate;
        let aiRequest = 0;
        let aiTarget;
        let aiTimer;
        let dragged;
        let draggedSlide;
        let slides;
        let edits;
        let activeText;
        let finishCell;
        let mode = false;
        let generation = 0;
        let dirty = false;
        let pending;
        let revision = 0;
        let autosave;
        const thumbnailSlides = new WeakMap();
        let history = [];
        let future = [];
        const nav = new Map();
        const thumbnails = new IntersectionObserver(entries => {
            for (const entry of entries) {
                if (!entry.isIntersecting) { continue; }
                const slide = thumbnailSlides.get(entry.target);
                if (slide && nav.get(slide) === entry.target) { updateThumbnail(slide, true); }
                thumbnails.unobserve(entry.target);
            }
        }, {root: sidebar, rootMargin: '200px'});
        let cache = new Map();
        const clone = data => JSON.parse(JSON.stringify(data));
        const freshId = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
        function documentFor(pkg) {
            if (cache.has(pkg)) { return cache.get(pkg); }
            const item = draft.packages[pkg];
            const data = clone(item.content);
            data.title = item.title;
            const fields = aiCandidate?.pkg === pkg ? aiCandidate.after : edits[pkg];
            Object.entries(fields).forEach(([raw, next]) => {
                if (raw.startsWith('order:')) { return; }
                const formatted = raw.startsWith('format:');
                const [target, key] = locateField(data, formatted ? raw.slice(7) : raw);
                if (!target) { return; }
                if (formatted) { (target.format ||= {})[key] = clone(next); }
                else { target[key] = clone(next); }
            });
            cache.set(pkg, data);
            return data;
        }

        function error(message) {
            const alert = ui('error');
            alert.textContent = message;
            alert.classList.toggle('d-none', !message);
        }

        function blockAddress(path) {
            return path.match(/^(.*blocks)\/([a-f0-9]{32})\/(text|detail)$/);
        }

        function value(pkg, path) {
            const content = documentFor(pkg);
            const formatting = path.startsWith('format:');
            const block = blockAddress(formatting ? path.slice(7) : path);
            if (block) {
                const entry = (value(pkg, block[1]) || []).find(entry => entry.id === block[2]);
                return formatting ? entry?.format?.[block[3]] || {} : entry?.[block[3]] ?? '';
            }
            if (formatting) {
                const [target, key] = locateField(content, path.slice(7));
                return target?.format?.[key] || {};
            }
            const [target, key] = locateField(content, path);
            return target?.[key] ?? (key === 'blocks' ? [] : null);
        }

        function title(slide) {
            return slide.type === 'overview' ? slide.fallback : (slide.fields.title && value(slide.pkg, slide.fields.title)) || slide.fallback;
        }

        function record(component, text) {
            const path = component?.getAttributes()['data-ct-field'];
            if (!path || !selected || value(selected.pkg, path) === text) {
                return;
            }
            commit(path, text);
        }

        function commit(path, text) {
            const formatting = path.startsWith('format:');
            const block = blockAddress(formatting ? path.slice(7) : path);
            if (block) {
                const entries = value(selected.pkg, block[1]) || [];
                text = entries.map(entry => {
                    if (entry.id !== block[2]) { return entry; }
                    return formatting ? {...entry, format: {...entry.format, [block[3]]: text}} : {...entry, [block[3]]: text};
                });
                path = block[1];
            }
            history.push({pkg: selected.pkg, path, hadEdit: Object.hasOwn(edits[selected.pkg], path), before: value(selected.pkg, path), after: text});
            future = [];
            apply(selected.pkg, path, text);
        }

        function apply(pkg, path, text, remove = false) {
            ui('toast').hidden = true;
            if (remove) {
                delete edits[pkg][path];
            } else {
                edits[pkg][path] = text;
            }
            cache.delete(pkg);
            if (path === 'show_navigation') { ui('navigation').checked = value(pkg, path) !== false; }
            dirty = true;
            revision++;
            ui('save-status').textContent = tr('unsaved');
            scheduleSave();
            slides.filter(slide => slide.pkg === pkg && Object.values(slide.fields).includes(path)).forEach(updateThumbnail);
            ui('title').textContent = value(selected.pkg, 'title');
            ui('undo').disabled = history.length === 0;
            ui('redo').disabled = future.length === 0;
        }

        function step(backward) {
            flush();
            const entry = (backward ? history : future).pop();
            if (!entry) {
                return;
            }
            (backward ? future : history).push(entry);
            ui('toast').hidden = true;
            if (entry.structural) {
                dirty = true;
                revision++;
                ui('save-status').textContent = tr('unsaved');
                scheduleSave();
                ui('undo').disabled = !history.length;
                ui('redo').disabled = !future.length;
            } else {
                apply(entry.pkg, entry.path, backward ? entry.before : entry.after, backward && !entry.hadEdit);
            }
            if (entry.structural) {
                edits[entry.pkg] = {...(backward ? entry.before : entry.after)};
                cache.delete(entry.pkg);
                rebuildOutline();
                const pkg = backward ? entry.fromPkg ?? entry.pkg : entry.pkg;
                const key = backward ? entry.fromKey : entry.toKey;
                const prefix = backward ? entry.from : entry.to;
                open(slides.find(slide => slide.pkg === pkg && (key ? slide.key === key : slide.prefix === prefix)) || slides[0]);
                return;
            }
            if (mode) {
                learnerPreview();
            } else {
                render();
            }
        }

        function flush() {
            finishCell?.();
            if (!activeText) {
                return;
            }
            const target = activeText;
            activeText = null;
            const element = target.getEl();
            if (!element) { return; }
            const text = element.innerText;
            element.removeAttribute('contenteditable');
            if (typeof text === 'string') { record(target, text); }
        }

        function editField(field, event) {
            const model = editor.getWrapper().find('[data-ct-field]').find(component => component.getEl() === field);
            if (!model?.get('editable')) { return; }
            event.stopImmediatePropagation();
            event.preventDefault();
            if (activeText === model) { return; }
            flush();
            editor.select(model);
            activeText = model;
            field.setAttribute('contenteditable', 'plaintext-only');
            field.focus();
            const doc = field.ownerDocument;
            const hit = event.type === 'click' ? doc.caretRangeFromPoint?.(event.clientX, event.clientY) : null;
            const caret = hit && field.contains(hit.startContainer) ? hit : doc.createRange();
            if (caret !== hit) {
                caret.selectNodeContents(field);
                caret.collapse(false);
            }
            const selection = doc.getSelection();
            selection.removeAllRanges();
            selection.addRange(caret);

        }

        function plainPaste(event) {
            if (!activeText) {
                return;
            }
            event.preventDefault();
            event.target.ownerDocument.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        }

        function updateThumbnail(slide, hydrate = false) {
            const button = nav.get(slide);
            const caption = title(slide);
            button.setAttribute('aria-label', caption);
            button.querySelector('.ct-slide-label').textContent = caption;
            if (hydrate) { button.dataset.thumbnailReady = 'true'; }
            if (!button.dataset.thumbnailReady) { return; }
            button.querySelector('strong').textContent = slide.fields.title ? value(slide.pkg, slide.fields.title) : caption;
            button.querySelector('.ct-slide-thumb span').textContent = slide.fields.body ? value(slide.pkg, slide.fields.body) : '';
        }

        function textComponent(path, tag, label, fallback) {
            const properties = path ? value(selected.pkg, 'format:' + path) : {};
            const style = {};
            if (properties.color) { style.color = properties.color; }
            if (properties.background) { style['background-color'] = properties.background; }
            if (properties.bold) { style['font-weight'] = 'bold'; }
            if (properties.italic) { style['font-style'] = 'italic'; }
            if (properties.underline) { style['text-decoration'] = 'underline'; }
            if (properties.align) { style['text-align'] = properties.align; }
            if (fonts[properties.font]) {
                style['font-family'] = fonts[properties.font];
            }
            if (properties.size) {
                style['font-size'] = properties.size + 'px';
            }
            return {type: path ? 'text' : 'default', tagName: tag, draggable: false, droppable: false, removable: false,
                copyable: false, editable: Boolean(path), attributes: path ? {'data-ct-field': path, 'data-ct-label': label, tabindex: '0'} : {},
                style, components: textHtml(path ? value(selected.pkg, path) : fallback, properties.links, properties.marks)};
        }

        function blocksOnSlide() {
            return value(selected.pkg, selected.prefix + 'blocks') || [];
        }

        function supportsBlocks() {
            return selected && !mode && (selected.fields.body || selected.question);
        }

        function blockComponents(placement) {
            if (!supportsBlocks()) { return []; }
            const list = [];
            const blocks = blocksOnSlide().filter(block => block.placement === placement);
            const drop = index => ({
                tagName: 'div', selectable: false, copyable: false, draggable: false, droppable: false,
                attributes: {'data-ct-drop': placement, 'data-ct-insert': String(index),
                    ...(blocks.length ? {} : {'data-ct-drop-empty': ''})},
                components: textHtml(tr('block_drop')),
            });
            blocks.forEach((block, index) => {
                list.push(drop(index));
                const path = selected.prefix + 'blocks/' + block.id + '/text';
                const content = layoutComponent(block, path);
                if (block.locked) {
                    const lock = component => {
                        component.editable = false;
                        component.selectable = false;
                        if (Array.isArray(component.components)) { component.components.forEach(lock); }
                    };
                    lock(content);
                }
                list.push({
                    tagName: 'div', copyable: false, draggable: false, droppable: false, removable: false,
                    classes: block.hidden ? ['ct-hidden-block'] : [],
                    attributes: {'data-ct-block': block.id, 'data-ct-label': tr('block_' + block.type)},
                    components: [{
                        tagName: 'span', selectable: false, removable: false, draggable: false,
                        attributes: {'data-ct-drag': block.id, draggable: String(!block.locked), title: tr('block_handle')},
                        components: '⠿',
                    }, content],
                });
            });
            list.push(drop(blocks.length));
            return list;
        }

        function layoutComponent(block, path) {
            const base = {tagName: blockTags[block.type], copyable: false, draggable: false, droppable: false, removable: false,
                classes: ['ct-lesson-block', 'ct-block-' + block.type]};
            const label = tr('block_' + block.type);
            if (block.type === 'table') {
                const table = textComponent(path, 'table', label);
                const rows = block.text.split(/\r?\n/).map((line, row) => ({
                    tagName: 'tr', selectable: false, hoverable: false,
                    components: line.split('|').map((cell, col) => ({
                        tagName: row === 0 ? 'th' : 'td', selectable: false, hoverable: false,
                        attributes: {...(row === 0 ? {scope: 'col'} : {}), 'data-ct-row': row, 'data-ct-col': col,
                            tabindex: block.locked ? '-1' : '0'},
                        components: textHtml(cell.trim()),
                    })),
                }));
                return {...table, type: 'default', editable: false, classes: base.classes,
                    components: [
                        {tagName: 'thead', selectable: false, hoverable: false, components: rows.slice(0, 1)},
                        {tagName: 'tbody', selectable: false, hoverable: false, components: rows.slice(1)},
                    ]};
            }
            const main = textComponent(path, 'div', label);
            if (block.type === 'video') {
                const source = block.video?.src || block.url;
                const media = source ? {tagName: 'video', type: 'default', selectable: false,
                    attributes: {src: source, preload: 'metadata', controls: true, playsinline: true, 'aria-label': block.text}} :
                    {tagName: 'p', selectable: false, components: textHtml(tr('video_help'))};
                return {...base, components: [main, media, {
                    tagName: 'p', selectable: false, classes: ['ct-video-error'], attributes: {hidden: true, role: 'status'},
                    components: textHtml(tr(block.video ? 'video_file_unavailable' : 'video_unavailable')),
                }]};
            }
            if (block.type === 'knowledgecheck') {
                const answers = block.locked ? block.options.map(option => ({
                    tagName: 'div', selectable: false, classes: ['ct-answer-preview'], components: textHtml(option.text),
                })) : [checkMount(block.id)];
                return {...base, components: [main, ...answers]};
            }
            if (!detailKinds.includes(block.type) && !mediaKinds.includes(block.type)) {
                return {...textComponent(['divider', 'spacer'].includes(block.type) ? null : path, base.tagName, label), classes: base.classes};
            }
            main.classes = ['ct-block-reading'];
            if (mediaKinds.includes(block.type)) {
                const valid = /^data:image\/(?:png|jpeg|webp);base64,[a-z0-9+/=]+$/i.test(block.image?.src || '');
                const picture = valid ? {style: mediaStyle(block.image),
                    type: 'image', draggable: false, droppable: false, removable: false, copyable: false, editable: false,
                    classes: ['teaching-image', 'image-' + (block.image.align || 'left')],
                    attributes: {src: block.image.src, alt: block.image.alt, ...(!block.locked && {'data-ct-media': block.id})},
                } : {
                    tagName: block.locked ? 'p' : 'button', draggable: false, droppable: false, removable: false, copyable: false,
                    attributes: block.locked ? {} : {type: 'button', 'data-ct-media': block.id, 'data-ct-choose-image': ''},
                    classes: ['ct-media-placeholder'],
                    components: textHtml(tr(block.locked ? 'empty_image' : 'block_image_placeholder')),
                };
                const media = {tagName: 'div', classes: ['ct-image-media'], selectable: false, draggable: false, components: [picture]};
                if (block.image?.caption) {
                    media.components.push({tagName: 'p', classes: ['ct-image-caption'], components: textHtml(block.image.caption)});
                }
                if (!block.locked) {
                    media.components.push({tagName: 'div', selectable: false, hoverable: false, draggable: false,
                        attributes: {'data-ct-image-controls': block.id}});
                }
                base.components = block.type === 'image' ? [media] : [media, main];
                return base;
            }
            const detail = textComponent(path.replace(/text$/, 'detail'), 'div', tr('block_detail'));
            detail.classes = ['ct-block-reading'];
            if (block.type !== 'columns') {
                main.classes = ['ct-block-summary'];
            }
            base.components = [main, detail];
            return base;
        }

        function editCell(cell) {
            if (mode || !cell || cell.querySelector('input')) { return; }
            const id = cell.closest('[data-ct-block]')?.dataset.ctBlock;
            const block = blocksOnSlide().find(entry => entry.id === id);
            if (!block || block.locked) { return; }
            flush();
            const path = selected.prefix + 'blocks/' + id + '/text';
            const rows = block.text.split(/\r?\n/).map(row => row.split('|'));
            const row = Number(cell.dataset.ctRow);
            const col = Number(cell.dataset.ctCol);
            const original = rows[row][col].trim();
            const component = editor.getWrapper().find('[data-ct-block="' + id + '"]')[0];
            editor.select(component);
            const input = cell.ownerDocument.createElement('input');
            input.className = 'ct-cell-input';
            input.value = original;
            input.maxLength = Math.max(original.length, 4000 - block.text.length + original.length);
            input.setAttribute('aria-label', tr('cell_label', {row: row + 1, col: col + 1}));
            cell.replaceChildren(input);
            const finish = (cancel = false) => {
                if (finishCell !== finish) { return; }
                finishCell = null;
                const text = cancel ? original : input.value.trim();
                cell.textContent = text;
                if (text === original) { return; }
                rows[row][col] = text;
                const updated = rows.map(cells => cells.join('|')).join('\n');
                commit(path, updated);
                ui('table-text').value = updated;
            };
            finishCell = finish;
            input.onblur = () => finish();
            input.onkeydown = event => {
                if (event.isComposing || !['Enter', 'Escape', 'Tab'].includes(event.key)) { return; }
                event.preventDefault();
                event.stopPropagation();
                const cells = Array.from(cell.closest('table').querySelectorAll('[data-ct-col]'));
                const next = cells[cells.indexOf(cell) + (event.shiftKey ? -1 : 1)];
                finish(event.key === 'Escape');
                if (event.key === 'Tab' && next) { editCell(next); }
                else { cell.focus(); }
            };
            // Vertical bars delimit columns in the portable table format.
            input.oninput = () => {
                if (input.value.includes('|')) {
                    input.value = input.value.replace(/\|/g, '');
                    input.setCustomValidity(tr('cell_separator'));
                    input.reportValidity();
                } else { input.setCustomValidity(''); }
            };
            input.focus();
            input.select();
        }

        function selectProperties(model) {
            if (!draft || !selected || !editor) { return; }
            const path = model?.getAttributes()['data-ct-field'];
            const element = model?.getEl();
            const id = element?.closest('[data-ct-block]')?.dataset.ctBlock || null;
            const block = blocksOnSlide().find(b => b.id === id);
            activeBlock = block?.id || null;
            if (model) {
                const at = blocksOnSlide().indexOf(block);
                const actions = block ? [
                    ['block-up', '↑', 'block_up', !block.locked && at > 0],
                    ['block-down', '↓', 'block_down', !block.locked && at < blocksOnSlide().length - 1],
                    ['duplicate', '⧉', 'duplicate', blocksOnSlide().length < 24],
                    ['block-lock', block.locked ? '◆' : '◇', block.locked ? 'unlock' : 'lock', true],
                    ['block-hide', block.hidden ? '◌' : '◉', block.hidden ? 'show_block' : 'hide_block', !block.locked],
                    ['block-remove', '×', 'block_remove', !block.locked],
                ] : [];
                model.set('toolbar', actions.filter(([, , , available]) => available).map(([key, icon, label]) => ({
                    label: icon, command: 'ct-' + key, attributes: {title: tr(label), 'aria-label': tr(label)}
                })));
            }
            ui('table-editor').hidden = mode || block?.type !== 'table' || !!block.locked;
            if (!ui('table-editor').hidden) { ui('table-text').value = block.text; }
            ui('video-editor').hidden = mode || block?.type !== 'video' || !!block.locked;
            if (!ui('video-editor').hidden) {
                ui('video-url').value = block.url || '';
                ui('video-url').setCustomValidity('');
                ui('video-file').value = '';
                ui('video-filename').textContent = block.video?.name || '';
                ui('video-filename').hidden = !block.video;
                ui('video-status').textContent = '';
            }
            const quiz = selected.question && !block ? value(selected.pkg, selected.prefix.slice(0, -1)) : null;
            ui('check-editor').hidden = mode || !quiz;
            ui('quiz').hidden = !quiz || mode;
            if (quiz) {
                ui('quiz-kind').value = quiz.kind || 'choice';
                ui('quiz-points').value = quiz.points || 1;
                ui('quiz-retry').checked = quiz.retry !== false;
            }

            closePropertyMenus();
            const open = !mode && (!ui('table-editor').hidden || !ui('video-editor').hidden || !ui('check-editor').hidden);
            ui('canvas-tools').hidden = !open;
            ui('selection').textContent = quiz ? tr('block_knowledgecheck') :
                model?.getAttributes()['data-ct-label'] || (block && tr('block_' + block.type)) ||
                tr('inline_hint');
            const blockPath = block && !block.locked && block.text?.trim() ? selected.prefix + 'blocks/' + block.id + '/text' : null;
            const field = block?.locked ? null : path || blockPath;
            setAiTarget(field && rewriteKind(field) ? field : null,
                field ? model?.getAttributes()['data-ct-label'] || (block && tr('block_' + block.type)) : null);
        }

        function canAddBasicBlock() {
            return ui('advanced').checked && !aiCandidate && supportsBlocks() && blocksOnSlide().length < 24;
        }

        function refreshBasicBlocks() {
            const enabled = ui('advanced').checked && !aiCandidate;
            ui('block-palette').hidden = !enabled;
            const canAdd = enabled && canAddBasicBlock();
            ui('block-hint').hidden = !canAdd;
            ui('block-buttons').hidden = !canAdd;
            ui('blocks-unavailable').hidden = !enabled || Boolean(supportsBlocks());
            ui('blocks-full').hidden = !enabled || !supportsBlocks() || blocksOnSlide().length < 24;
        }

        function insertBasicBlock(type, placement = 'after', index) {
            if (!canAddBasicBlock() || !Object.hasOwn(basicBlocks, type)) { return; }
            flush();
            const path = selected.prefix + 'blocks';
            const groups = {before: [], after: []};
            blocksOnSlide().forEach(block => groups[block.placement].push(block));
            const seed = basicBlocks[type];
            const entry = {id: freshId(), type, placement, text: seed ? tr(seed) : ''};
            if (detailKinds.includes(type)) { entry.detail = tr('new_body'); }
            const group = groups[placement];
            group.splice(index ?? group.length, 0, entry);
            commit(path, groups.before.concat(groups.after));
            render(path + '/' + entry.id + '/text', entry.id);
        }

        function moveBlock(to, order) {
            if (!dragged || !supportsBlocks() || !['before', 'after'].includes(to)) { return; }
            flush();
            const blocks = blocksOnSlide();
            const moving = blocks.find(block => block.id === dragged.id);
            if (!moving || moving.locked) { return; }
            const entry = {...moving, placement: to};
            const before = blocks.filter(block => block.placement === 'before' && block.id !== entry.id);
            const after = blocks.filter(block => block.placement === 'after' && block.id !== entry.id);
            const group = to === 'before' ? before : after;
            const oldIndex = blocks.filter(block => block.placement === to).findIndex(block => block.id === entry.id);
            const target = order - (oldIndex >= 0 && oldIndex < order ? 1 : 0);
            group.splice(Math.max(0, target), 0, entry);
            commit(selected.prefix + 'blocks', before.concat(after));
            render(selected.prefix + 'blocks/' + entry.id + '/text', entry.id);
            return entry.id;
        }

        function rearrange(delta) {
            flush();
            const entries = blocksOnSlide();
            const index = entries.findIndex(block => block.id === activeBlock);
            if (index < 0) { return; }
            const block = entries[index];
            if (block.locked) { return; }
            if (delta === 0) {
                commit(selected.prefix + 'blocks', entries.filter(entry => entry.id !== block.id));
                render();
                ui('toast-message').textContent = tr('block_deleted');
                ui('toast').hidden = false;
                return;
            }
            const adjacent = entries[index + delta];
            if (!adjacent) { return; }
            const reordered = entries.slice();
            reordered.splice(index, 1);
            reordered.splice(index + delta, 0, {...block, placement: adjacent.placement});
            commit(selected.prefix + 'blocks', reordered);
            render(selected.prefix + 'blocks/' + block.id + '/text', block.id);
        }

        function render(keepSelection, keepBlock) {
            // Clear the toolbar while the selection still belongs to the current canvas.
            editor.getSelected()?.set('toolbar', []);
            editor.select();
            const item = draft.packages[selected.pkg];
            const css = new DOMParser().parseFromString(draft.players[item.player], 'text/html').querySelector('style')?.textContent || '';
            editor.setStyle(css + '\nhtml,body{height:auto;min-height:100%;overflow:auto;display:block;margin:0;background:#fff}' +
                '.screen{animation:none;box-sizing:border-box;padding:clamp(1rem,5vw,3rem);width:100%;overflow-wrap:anywhere}' +
                '.reading{background:#f7f9fb;border:1px solid #e0e7ef;border-radius:1rem;padding:1.25rem;white-space:pre-wrap}' +
                '.ct-block-table [data-ct-col]{cursor:text}.ct-cell-input{width:100%;box-sizing:border-box;font:inherit;color:inherit;' +
                'background:transparent;border:0;outline:2px solid #5443aa;padding:2px}.screen h2{color:#181e36;font-weight:700;line-height:1.16}.teaching-image{max-width:100%;height:auto}' +
                '[data-ct-drop]{color:transparent;border:1px dashed transparent;border-radius:.4rem;margin:.45rem 0;padding:.34rem;' +
                'font:12px system-ui;text-align:center}' +
                '[data-ct-drop-empty]:not(.ct-drop-active){display:none}' +
                '[data-ct-drop].ct-drop-active{color:#4a3790;border-color:#7053cf;background:#eae2fc}' +
                '[data-ct-block]{position:relative;padding-inline-start:1.35rem}[data-ct-drag]{position:absolute;inset-inline-start:0;' +
                'top:.25rem;cursor:grab;color:#52617a;font:20px system-ui}.ct-drop-hover{background:#d9caff!important}' +
                '.ct-hidden-block{opacity:.5;outline:1px dashed #64748b}' +
                '[data-ct-check-controls]{margin-top:.8rem}[data-ct-check-controls] .small{font-size:.82em;color:#41526a}' +
                '.ct-check-option{min-width:0;margin:.5rem 0;padding:.55rem .7rem;border:1px solid #d5dced;border-radius:.55rem}' +
                '.ct-check-option:has(input:checked){border-color:#85b9e5;background:#eef7ff}' +
                '.ct-check-option legend.visually-hidden{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}' +
                '.ct-check-row{display:grid;grid-template-columns:auto minmax(0,1fr) auto auto;gap:.45rem;align-items:center}' +
                '.ct-check-row [data-option=text]{grid-column:2}.ct-check-pair{display:grid;gap:.25rem;margin-top:.5rem}' +
                '[data-ct-check-controls] [hidden]{display:none!important}' +
                '[data-ct-check-controls] .form-control{box-sizing:border-box;width:100%;font:inherit;padding:.42rem;border:1px solid #a9bad0;border-radius:.3rem}' +
                '[data-ct-check-controls] .ct-command{min-height:32px;min-width:32px;font:inherit;color:#174b76;background:#f1f6fa;' +
                'border:1px solid #a9bad0;border-radius:.3rem;cursor:pointer}[data-ct-check-controls] button:disabled{opacity:.45}' +
                '.ct-check-feedback{margin:.35rem 0 0 1.6rem;font-size:.85em}.ct-check-feedback summary{cursor:pointer}' +
                '[data-ct-check-controls] :focus-visible{outline:2px solid #176bb5;outline-offset:2px}' +
                '[data-ct-field]:hover{outline:1px solid #b5d8f4}' +
                '.ct-media-placeholder{width:100%;min-height:7rem;border:1px dashed #8f7ac9;background:#f4f0ff;' +
                'border-radius:.5rem;color:#4a3790;cursor:pointer;font:inherit;font-weight:600;padding:.6rem}' +
                '.ct-image-media{min-width:0}.ct-image-caption{margin:.35rem 0}' +
                '.ct-image-fields{display:flex;flex-wrap:wrap;align-items:end;gap:.5rem;margin-top:.65rem;font-size:.85rem}' +
                '.ct-image-fields[hidden],.ct-image-error[hidden]{display:none}' +
                '.ct-image-fields label{display:grid;gap:.25rem;min-width:0;flex:1 1 10rem}' +
                '.ct-image-fields input,.ct-image-fields button{box-sizing:border-box;min-height:2rem;border:1px solid #a9bad0;' +
                'border-radius:.35rem;padding:.3rem .55rem;font:inherit;color:inherit;background:#fff}' +
                '.ct-image-fields input{width:100%}.ct-image-fields button{cursor:pointer;background:#f1f6fa}' +
                '.ct-image-error{color:#9b2828;margin:.35rem 0;font-size:.85rem}.ct-choice{padding:.65rem .8rem;background:#fff;border:1px solid #d8dff0;border-radius:.55rem;margin:.45rem 0}');
            const inner = [];
            if (selected.question) {
                inner.push(textComponent(null, 'p', '', value(selected.pkg, selected.prefix + 'heading') || selected.fallback));
            } else {
                inner.push(textComponent(selected.fields.title, 'h2', tr('title_block'), selected.fallback));
            }
            inner.push(...blockComponents('before'));
            const body = [];
            if (selected.fields.body) {
                body.push(textComponent(selected.fields.body, selected.question ? 'h2' : 'div',
                    tr(selected.question ? 'block_knowledgecheck' : 'content')));
            }
            const slideImage = value(selected.pkg, selected.prefix + 'image');
            if (slideImage?.src && /^data:image\/(?:png|jpeg|webp);base64,[a-z0-9+/=]+$/i.test(slideImage.src)) {
                const image = {style: mediaStyle(slideImage), type: 'image', draggable: false, removable: false, copyable: false, editable: false,
                    classes: ['teaching-image', 'image-' + (slideImage.align || 'left')], attributes: {src: slideImage.src, alt: slideImage.alt || '', 'data-ct-slide-media': '1', tabindex: '0'}};
                const media = slideImage.caption ? {tagName: 'figure', components: [image,
                    {tagName: 'figcaption', components: textHtml(slideImage.caption)}]} : image;
                if (slideImage.placement === 'before') {
                    body.unshift(media);
                } else {
                    body.push(media);
                }
            }
            if (selected.reference) {
                value(selected.pkg, selected.reference).forEach((_, index) => {
                    body.push(textComponent(selected.reference + '/' + index, 'p', tr('source')));
                });
            }
            if (selected.question) { body.push(checkMount('assessment')); }
            if (body.length) {
                inner.push({tagName: 'div', classes: selected.question ? ['ct-block-knowledgecheck'] : ['reading'],
                    draggable: false, droppable: false, removable: false, copyable: false, components: body});
            }
            if (selected.fields.prompt) {
                inner.push({tagName: 'aside', classes: ['activity-card'], draggable: false, droppable: false,
                    components: ['prompt', 'reveal'].map(key => textComponent(selected.fields[key], 'p', tr('content')))});
            }
            inner.push(...blockComponents('after'));
            editor.Canvas.getDocument().documentElement.dataset.theme = value(selected.pkg, 'theme') || 'clean';




            editor.setComponents({tagName: 'article', classes: ['screen', 'screen--' + selected.type],
                selectable: false, draggable: false, droppable: false, removable: false, copyable: false, components: inner});
            mountAnswerEditors();
            mountImageEditors();
            editor.Canvas.getDocument().querySelectorAll('.ct-block-video video').forEach(video => {
                const showError = () => {
                    video.hidden = true;
                    video.nextElementSibling.hidden = false;
                };
                if (video.error) { showError(); }
                else { video.addEventListener('error', showError, {once: true}); }
            });
            editor.UndoManager.clear();
            selectProperties(null);
            refreshSlideTools();
            refreshBasicBlocks();

            if (keepSelection || keepBlock) {
                const component = editor.getWrapper().find('[data-ct-field]')
                    .find(item => item.getAttributes()['data-ct-field'] === keepSelection)
                    || (keepBlock && editor.getWrapper().find('[data-ct-block="' + keepBlock + '"]')[0]);
                if (component) { editor.select(component); }
            }
        }

        function learnerPreview() {
            const item = draft.packages[selected.pkg];
            const data = {...documentFor(selected.pkg)};
            data.preview_screen = selected.position;
            const dom = new DOMParser().parseFromString(draft.players[item.player], 'text/html');
            Array.from(dom.scripts).find(script => script.hasAttribute('data-ct-review-bridge') ||
                script.textContent.startsWith('/* Authoring bridge,'))?.remove();
            dom.getElementById('content').textContent = JSON.stringify(data).replace(/</g, '\\u003c');
            // A new browsing context starts the player even when srcdoc is identical to the last preview.
            const frame = preview.cloneNode(false);
            frame.srcdoc = '<!doctype html>' + dom.documentElement.outerHTML;
            preview.replaceWith(frame);
            preview = frame;
        }

        function rebuildOutline() {
            thumbnails.disconnect();
            nav.clear();
            sidebar.replaceChildren();
            slides = screenList(draft.packages.map((item, pkg) => ({...item, title: value(pkg, 'title'), content: documentFor(pkg)})), tr);
            let lastGroup;
            let list;
            slides.forEach(slide => {
                if (slide.group !== lastGroup) {
                    list = document.createElement('details');
                    list.open = true;
                    const summary = document.createElement('summary');
                    summary.textContent = slide.group;
                    list.append(summary);
                    sidebar.append(list);
                    lastGroup = slide.group;
                }
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'ct-slide';
                const number = document.createElement('span');
                number.className = 'ct-slide-number';
                number.textContent = String(nav.size + 1);
                const stack = document.createElement('span');
                stack.className = 'ct-slide-content';
                const thumb = document.createElement('span');
                thumb.className = 'ct-slide-thumb';
                thumb.dataset.kind = slide.type;
                thumb.setAttribute('aria-hidden', 'true');
                thumb.append(document.createElement('strong'), document.createElement('span'));
                const caption = document.createElement('span');
                caption.className = 'ct-slide-label';
                if (isAiReviewSlide(slide)) {
                    const badge = document.createElement('span');
                    badge.className = 'ct-slide-badge';
                    badge.textContent = tr(aiCandidate.added ? 'ai_new_badge' : 'ai_updated_badge');
                    stack.append(badge);
                    button.setAttribute('aria-description', badge.textContent);
                }
                stack.append(thumb, caption);
                button.append(number, stack);
                button.onclick = () => open(slide);
                const item = document.createElement('div');
                item.className = 'ct-slide-item';
                item.append(button);
                item.append(slideMenu(slide));
                list.append(item);
                button.ondragstart = event => {
                    if (mode || slide.type !== 'teaching') { event.preventDefault(); return; }
                    draggedSlide = slide;
                    event.dataTransfer.setData('text/plain', 'coursetitan-slide');
                    event.dataTransfer.effectAllowed = 'move';
                };
                button.ondragend = () => { draggedSlide = null; };
                item.ondragover = event => {
                    if (!slideMoveContext(draggedSlide, slide)) { return; }
                    event.preventDefault();
                    event.dataTransfer.dropEffect = 'move';
                    item.classList.toggle('ct-drop-before', event.clientY < item.getBoundingClientRect().top + item.clientHeight / 2);
                    item.classList.toggle('ct-drop-after', !item.classList.contains('ct-drop-before'));
                };
                const clearDrop = () => item.classList.remove('ct-drop-before', 'ct-drop-after');
                item.ondragleave = event => { if (!item.contains(event.relatedTarget)) { clearDrop(); } };
                item.ondrop = event => {
                    clearDrop();
                    if (event.dataTransfer.getData('text/plain') !== 'coursetitan-slide') { return; }
                    event.preventDefault();
                    const before = event.clientY < item.getBoundingClientRect().top + item.clientHeight / 2;
                    moveSlide(draggedSlide, slide, before);
                    draggedSlide = null;
                };
                nav.set(slide, button);
                thumbnailSlides.set(button, slide);
                updateThumbnail(slide);
                thumbnails.observe(button);
            });
        }

        const slideIcons = {
            copy_slide: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
            delete_slide: '<path d="M5 7h14m-9 0V4h4v3m3 0-1 13H8L7 7m3 4v5m4-5v5"/>',
            more: '<path d="M5 12h.01m7 0h.01m7 0h.01" stroke-width="3"/>',
        };

        function slideMenu(slide) {
            const tools = document.createElement('div');
            tools.className = 'ct-slide-quick';
            const icon = name => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" ' +
                'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + slideIcons[name] + '</svg>';
            const actionButton = (action, iconOnly) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = iconOnly ? 'ct-icon' : 'ct-command';
                button.dataset.slideAction = action;
                button.title = tr(action);
                button.setAttribute('aria-label', tr(action));
                if (iconOnly) { button.innerHTML = icon(action); }
                else { button.textContent = tr(action); }
                button.onclick = () => { if (!mode) { slideAction(action, undefined, slide); } };
                return button;
            };
            const more = document.createElement('details');
            more.className = 'ct-menu';
            const summary = document.createElement('summary');
            summary.className = 'ct-icon';
            summary.title = tr('slide_menu');
            summary.setAttribute('aria-label', tr('slide_menu'));
            summary.innerHTML = icon('more');
            const panel = document.createElement('div');
            panel.className = 'ct-menu-panel';
            panel.append(actionButton('earlier', false), actionButton('later', false));
            more.append(summary, panel);
            if (listContext(slide)) { tools.append(actionButton('copy_slide', true)); }
            tools.append(actionButton('delete_slide', true));
            if (listContext(slide)) { tools.append(more); }
            return tools;
        }

        const maxTeachingSlides = () => draft.limits.maxSlides || 24;

        function canUseSlideAction(context, action) {
            if (!context) { return false; }
            const {list, index, quiz} = context;
            switch (action) {
                case 'copy_slide': return list.length < (quiz ? 4 : maxTeachingSlides());
                case 'earlier': return index > 0;
                case 'later': return index < list.length - 1;
                default: return false;
            }
        }

        function slideMoveContext(from, to) {
            if (mode || !from || from === to || from.pkg !== to.pkg || from.type !== 'teaching' || to.type !== 'teaching') {
                return null;
            }
            const source = listContext(from);
            const target = listContext(to);
            if (source.path !== target.path && target.list.length >= maxTeachingSlides()) { return null; }
            return {source, target};
        }

        function moveSlide(from, to, before) {
            flush();
            const context = slideMoveContext(from, to);
            if (!context) { return; }
            const {source, target} = context;
            const sameList = source.path === target.path;
            const previous = source.list.slice();
            const [slide] = previous.splice(source.index, 1);
            const next = sameList ? previous : target.list.slice();
            const position = target.index + (before ? 0 : 1) - (sameList && source.index < target.index ? 1 : 0);
            if (sameList && source.index === position) { return; }
            next.splice(position, 0, slide);
            replaceList(target, next, position, from.pkg, sameList ? null : [source.path, previous]);
        }

        function listContext(slide = selected) {
            const match = /^(.*?)(slides|questions)\/(\d+)\/$/.exec(slide.prefix);
            if (!match) { return null; }
            const path = match[1] + match[2];
            return {path, index: Number(match[3]), list: value(slide.pkg, path), quiz: match[2] === 'questions'};
        }

        function insertionContext() {
            const current = listContext();
            if (current && !current.quiz) { return current; }
            let prefix = selected.prefix;
            if (current?.quiz) { prefix = current.path.slice(0, -'questions'.length); }
            if (selected.type === 'completion') { prefix = ''; }
            const lessonSlide = slides.find(slide => slide.pkg === selected.pkg && slide.type === 'teaching' &&
                slide.prefix.startsWith(prefix) && listContext(slide).list.length < maxTeachingSlides());
            if (lessonSlide) {
                const context = listContext(lessonSlide);
                return {...context, index: current?.quiz ? context.list.length - 1 : -1};
            }
            // An author may remove every teaching slide from a lesson and then add one back.
            const data = documentFor(selected.pkg);
            if (data.layout !== 'course') {
                return data.slides.length < maxTeachingSlides() ? {path: 'slides', index: -1, list: data.slides} : null;
            }
            for (const [unitIndex, unit] of data.units.entries()) {
                for (const [lessonIndex, lesson] of unit.lessons.entries()) {
                    const path = 'units/' + unitIndex + '/lessons/' + lessonIndex + '/';
                    if (path.startsWith(prefix) && lesson.slides.length < maxTeachingSlides()) {
                        return {path: path + 'slides', index: current?.quiz ? lesson.slides.length - 1 : -1, list: lesson.slides};
                    }
                }
            }
            return null;
        }

        function replaceList(context, list, index, pkg = selected.pkg, source = null) {
            flush();
            const {path} = context;
            const replacements = source ? [[path, list], source] : [[path, list]];
            const before = {...edits[pkg]};
            const after = Object.fromEntries(Object.entries(before).filter(([key]) => {
                const plain = key.replace(/^(format|order):/, '');
                return !replacements.some(([key]) => plain === key || plain.startsWith(key + '/'));
            }));
            replacements.forEach(([key, value]) => { after[key] = value; });
            const to = path + '/' + index + '/';
            history.push({structural: true, pkg, path, before, after, from: selected.prefix, to});
            edits[pkg] = {...after};
            future = [];
            apply(pkg, path, list);
            rebuildOutline();
            open(slides.find(s => s.pkg === pkg && s.prefix === to) || slides[0]);
        }

        function slideAction(action, generated, slide = selected) {
            flush();
            const context = action === 'new_slide' ? insertionContext() : listContext(slide);
            if (action === 'delete_slide') {
                deleteSlide(slide, context);
                return;
            }
            if (!context || (action !== 'new_slide' && !canUseSlideAction(context, action))) { return; }
            const list = context.list.slice();
            let at = context.index;
            const max = context.quiz ? 4 : maxTeachingSlides();
            if (action === 'new_slide' || action === 'copy_slide') {
                if (list.length >= max) { return; }
                const entry = action === 'copy_slide' ? clone(list[at]) : generated || {title: tr('new_title'), body: tr('new_body')};
                entry.id = freshId();
                list.splice(++at, 0, entry);
            } else {
                const next = at + (action === 'earlier' ? -1 : 1);
                if (!list[next]) { return; }
                [list[at], list[next]] = [list[next], list[at]];
                at = next;
            }
            replaceList(context, list, at, slide.pkg);
        }

        function canDeleteSlide(slide) {
            return slides.filter(screen => screen.pkg === slide.pkg).length > 1;
        }

        function deleteSlide(slide, context) {
            if (!canDeleteSlide(slide)) { return; }
            const pkg = slide.pkg;
            const from = selected;
            const packageSlides = slides.filter(screen => screen.pkg === pkg);
            const position = packageSlides.indexOf(slide);
            const before = {...edits[pkg]};
            let path = slide.omit;
            let next = true;
            if (context) {
                path = context.path;
                next = context.list.filter((_, index) => index !== context.index);
                edits[pkg] = Object.fromEntries(Object.entries(before).filter(([key]) => {
                    const plain = key.replace(/^(format|order):/, '');
                    return plain !== path && !plain.startsWith(path + '/');
                }));
            }
            future = [];
            apply(pkg, path, next);
            rebuildOutline();
            const remaining = slides.filter(screen => screen.pkg === pkg);
            const destination = remaining[Math.min(position, remaining.length - 1)];
            history.push({structural: true, pkg, path, before, after: {...edits[pkg]},
                fromPkg: from.pkg, fromKey: from.key, toKey: destination.key});
            ui('undo').disabled = false;
            open(destination);
            ui('toast-message').textContent = tr('slide_deleted');
            ui('toast').hidden = false;
        }

        function refreshSlideTools() {
            const insertion = insertionContext();
            const atLimit = !insertion || insertion.list.length >= maxTeachingSlides();
            const cannotInsert = !!aiCandidate || atLimit;
            ui('new_slide').disabled = cannotInsert;
            ui('ai_pages').disabled = cannotInsert;
            ui('slide-limit').hidden = !atLimit || !!aiCandidate;
            nav.forEach((button, slide) => {
                const menu = button.parentElement.querySelector('.ct-slide-quick');
                if (menu) { menu.hidden = mode || !!aiCandidate; }
                button.parentElement.querySelectorAll('[data-slide-action]').forEach(action => {
                    const name = action.dataset.slideAction;
                    action.disabled = mode || !(name === 'delete_slide' ? canDeleteSlide(slide) :
                        canUseSlideAction(listContext(slide), name));
                    if (name === 'delete_slide' && !canDeleteSlide(slide)) {
                        action.title = tr('keep_one_slide');
                    }
                });
                button.disabled = !!aiCandidate && !isAiReviewSlide(slide);
                button.draggable = !aiCandidate && !mode && slide.type === 'teaching';
            });
        }

        ui('navigation').onchange = () => {
            flush();
            commit('show_navigation', ui('navigation').checked);
            if (mode) { learnerPreview(); }
        };

        function open(slide) {
            if (aiCandidate && !isAiReviewSlide(slide)) { return; }
            flush();
            if (selected !== slide) {
                ui('prompt').value = '';
                aiTarget = null;
                resetAi();
            }
            selected = slide;
            ui('navigation').checked = value(slide.pkg, 'show_navigation') !== false;
            activeBlock = null;


            popovers.forEach(menu => { menu.open = false; });


            nav.forEach((button, screen) => button.setAttribute('aria-current', String(screen === slide)));
            ui('position').textContent = tr('screen', {n: slides.indexOf(slide) + 1, total: slides.length});
            const thumb = nav.get(slide);
            thumb.closest('details').open = true;
            const listBounds = sidebar.getBoundingClientRect();
            const thumbBounds = thumb.getBoundingClientRect();
            if (thumbBounds.top < listBounds.top) {
                sidebar.scrollTop += thumbBounds.top - listBounds.top;
            } else if (thumbBounds.bottom > listBounds.bottom) {
                sidebar.scrollTop += Math.min(thumbBounds.bottom - listBounds.bottom, thumbBounds.top - listBounds.top);
            }
            ui('proposal-slides').querySelectorAll('button').forEach(button => {
                button.setAttribute('aria-current', String(button.dataset.screenKey === slide.key));
            });
            ui('footer').textContent = slide.group;
            ui('title').textContent = value(slide.pkg, 'title');
            if (mode) {
                refreshSlideTools();
                learnerPreview();
            } else {
                render();
            }
        }

        function scheduleSave() {
            clearTimeout(autosave);
            if (!aiCandidate) { autosave = setTimeout(() => save(true), 1600); }
        }

        async function save(automatic = false) {
            if (!draft || !editor || pending || aiCandidate) {
                return;
            }
            if (automatic && activeText) {
                const text = activeText.getEl()?.innerText;
                if (typeof text === 'string') { record(activeText, text); }
            } else {
                flush();
            }
            if (automatic && !dirty) { return; }
            clearTimeout(autosave);
            const currentRevision = revision;
            const token = generation;
            ui('save-status').textContent = tr('saving');
            pending = actions.save(JSON.parse(JSON.stringify(edits)));
            try {
                await pending;
                if (token === generation && currentRevision === revision) {
                    dirty = false;
                    ui('save-status').textContent = tr('saved');
                }
            } catch (failure) {
                if (token === generation) {
                    error(failure.message || tr('saving_error'));
                    ui('save-status').textContent = tr('unsaved');
                }
            } finally {
                if (token === generation) {
                    pending = null;
                    const activePath = activeText?.getAttributes()['data-ct-field'];
                    const activeChanged = activePath && activeText.getEl()?.innerText !== value(selected.pkg, activePath);
                    if (revision !== currentRevision || activeChanged) { scheduleSave(); }
                }
            }
        }

        function editQuiz(action) {
            flush();
            const c = listContext();
            if (!c?.quiz) { return; }
            const list = c.list.slice();
            const q = {...list[c.index]};
            let options = q.options.map(option => ({...option}));
            if (action === 'kind') {
                q.kind = ui('quiz-kind').value;
                if (q.kind === 'binary') {
                    options = [tr('true_label'), tr('false_label')].map((text, i) => ({...options[i], text, is_correct: i === 0}));
                } else if (options.length < 3) {
                    options.push({text: tr('new_option'), feedback: tr('new_feedback'), is_correct: false});
                }
                if (q.kind === 'match') { options.forEach((o, i) => { o.pair ||= tr('partner') + ' ' + (i + 1); }); }
                if (q.kind !== 'multi') {
                    const correct = Math.max(0, options.findIndex(o => o.is_correct));
                    options.forEach((o, i) => { o.is_correct = i === correct; });
                }
            }
            if (action === 'points') { q.points = Math.min(10, Math.max(1, parseInt(ui('quiz-points').value, 10) || 1)); }
            if (action === 'retry') { q.retry = ui('quiz-retry').checked; }
            list[c.index] = {...q, options};
            replaceList(c, list, c.index);
            ui('quiz').open = true;
            ui('quiz-' + action).focus();
        }
        ['kind', 'points', 'retry'].forEach(key => { ui('quiz-' + key).onchange = () => editQuiz(key); });
        ui('new_slide').onclick = () => {
            if (mode) { ui('mode').click(); }
            slideAction('new_slide');
        };
        function rewriteKind(path) {
            if (selected.question && path === selected.fields.body) { return (selected.question.kind || 'choice') === 'choice' ? 'question' : 'intro'; }
            if (/\/source_quotes\/\d+$/.test(path)) { return 'reference'; }
            if (path === 'title' || path.endsWith('/title')) {
                return 'title';
            }
            if (path === 'intro' || path.endsWith('/intro')) {
                return 'intro';
            }
            if (path.endsWith('/body') || blockAddress(path)) {
                return 'body';
            }
            if (path.endsWith('/prompt')) {
                return 'activityprompt';
            }
            if (path.endsWith('/reveal')) {
                return 'activityreveal';
            }
            return null;
        }

        function setAiBusy(busy) {
            ui('ai-cancel').hidden = !busy;
            ui('rewrite').disabled = busy || !!aiCandidate || !aiTarget || !ui('prompt').value.trim();
            ui('rewrite').textContent = tr(busy ? 'rewriting' : 'ai_generate');
            canvas.classList.toggle('ct-ai-running', busy);
            if (busy) { canvas.setAttribute('aria-busy', 'true'); }
            else { canvas.removeAttribute('aria-busy'); }
        }

        function resetAi(message = '') {
            aiRequest++;
            clearTimeout(aiTimer);
            ui('proposal').hidden = !aiCandidate;
            ui('ai-status').textContent = message;
            setAiBusy(false);
        }

        function setAiTarget(path, label) {
            const target = path || (selected.fields.body || selected.reference ? 'whole' : null);
            if (aiTarget !== target) {
                aiTarget = target;
                resetAi();
            }
            const part = (path && label) || tr('ai_whole_slide');
            ui('ai-scope').textContent = target ? tr('ai_applies_to', {slide: title(selected), part}) : tr('ai_readonly');
            ui('prompt').disabled = !target || !!aiCandidate;
        }

        function revisedDraft(pkg, changes) {
            const after = {...edits[pkg]};
            // Apply parent list changes before individual fields when a rewrite adds media and edits an existing block.
            const sorted = Object.entries(changes).sort(([left], [right]) => left.length - right.length);
            for (const [path, replacement] of sorted) {
                const block = blockAddress(path);
                if (block) {
                    const entries = after[block[1]] || value(pkg, block[1]);
                    after[block[1]] = entries.map(entry => entry.id === block[2] ? {...entry, [block[3]]: replacement} : entry);
                    continue;
                }
                for (const key of Object.keys(after)) {
                    if (key.replace(/^(format|order):/, '').startsWith(path + '/')) { delete after[key]; }
                }
                after[path] = replacement;
            }
            return after;
        }

        function navigateAfterAi(pkg, key, prompt) {
            cache.delete(pkg);
            rebuildOutline();
            open(slides.find(slide => slide.pkg === pkg && slide.key === key) || slides[0]);
            ui('prompt').value = prompt;
            setAiBusy(false);
        }

        function setAiReviewControls(reviewing) {
            for (const name of ['save', 'download', 'create', 'mode', 'navigation']) { ui(name).disabled = reviewing; }
            for (const surface of [canvas, ui('canvas-tools'), root.querySelector('.ct-toolbar'), ui('block-palette')]) {
                surface.inert = reviewing;
            }
            ui('advanced').disabled = reviewing;
            refreshBasicBlocks();
            ui('undo').disabled = reviewing || !history.length;
            ui('redo').disabled = reviewing || !future.length;
            ui('prompt').disabled = reviewing || !aiTarget;
            ui('proposal').hidden = !reviewing;
            ui('ai-editor').hidden = reviewing;
            if (selected) { refreshSlideTools(); }
            setAiBusy(false);
        }

        function isAiReviewSlide(slide) {
            return aiCandidate?.pkg === slide.pkg && aiCandidate.keys.includes(slide.key);
        }

        function buildAiReview() {
            const {added} = aiCandidate;
            const review = slides.filter(isAiReviewSlide);
            const count = review.length;
            const first = slides.indexOf(review[0]) + 1;
            ui('proposal-title').textContent = tr(!added ? 'ai_updated' : count === 1 ? 'ai_added_one' : 'ai_added_many', {count});
            const location = ui('proposal-location');
            location.hidden = !added;
            if (added) {
                location.textContent = tr(count === 1 ? 'ai_added_at' : 'ai_slide_range',
                    {first, last: first + count - 1, group: review[0].group});
            }
            const list = ui('proposal-slides');
            list.hidden = !added;
            list.replaceChildren(...(added ? review.map((slide, index) => {
                const item = document.createElement('li');
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'ct-command';
                button.dataset.screenKey = slide.key;
                button.textContent = tr('ai_slide_item', {number: first + index, title: title(slide)});
                button.setAttribute('aria-current', String(slide === selected));
                button.onclick = () => open(slide);
                item.append(button);
                return item;
            }) : []));
            ui('keep').textContent = tr(!added ? 'keep' : count === 1 ? 'ai_keep_slide' : 'ai_keep_slides');
            ui('dismiss').textContent = tr(!added ? 'dismiss' : count === 1 ? 'ai_discard_slide' : 'ai_discard_slides');
        }

        function previewAi(changes, addedKeys = []) {
            const {pkg, key} = selected;
            const prompt = ui('prompt').value;
            const keys = addedKeys.length ? addedKeys : [key];
            aiCandidate = {pkg, fromKey: key, keys, added: !!addedKeys.length, after: revisedDraft(pkg, changes), prompt};
            navigateAfterAi(pkg, keys[0], prompt);
            buildAiReview();
            setAiReviewControls(true);
            ui('proposal-title').focus({preventScroll: true});
        }

        function finishAiReview(keep) {
            if (!aiCandidate) { return; }
            const {pkg, fromKey, after, prompt, added} = aiCandidate;
            const toKey = selected.key;
            aiCandidate = null;
            if (keep) {
                history.push({structural: true, pkg, fromKey, toKey, before: edits[pkg], after});
                edits[pkg] = after;
                future = [];
                dirty = true;
                revision++;
                ui('save-status').textContent = tr('unsaved');
            }
            navigateAfterAi(pkg, keep ? toKey : fromKey, keep ? '' : prompt);
            setAiReviewControls(false);
            if (dirty) { scheduleSave(); }
            if (keep && added) { ui('ai-status').textContent = tr('ai_slides_kept'); }
            if (added) {
                const target = nav.get(selected);
                target.focus({preventScroll: true});
            } else {
                ui('prompt').focus({preventScroll: true});
            }
        }

        function wholeSlideRequest(screen) {
            if (screen.reference) {
                return {kind: 'references', current: {references: value(screen.pkg, screen.reference)}};
            }
            if (screen.question) {
                const {text, options, kind = 'choice', heading = ''} = value(screen.pkg, screen.prefix.slice(0, -1));
                return {kind: 'quiz', current: {text, options, kind, heading}};
            }
            const current = Object.fromEntries(Object.entries(screen.fields).map(([name, path]) => [name, value(screen.pkg, path)]));
            return {kind: 'slide', current};
        }

        function quizChanges(result) {
            if (typeof result.text !== 'string' || !Array.isArray(result.options)) { throw new Error(tr('rewrite_error')); }
            const context = listContext();
            const list = context.list.slice();
            const previous = list[context.index];
            list[context.index] = {...previous, text: result.text, options: result.options,
                ...(typeof result.heading === 'string' ? {heading: result.heading} : {})};
            return {[context.path]: list};
        }

        function aiChanges(screen, kind, path, result) {
            if (kind === 'quiz' || kind === 'question') { return quizChanges(result); }
            if (kind === 'slide') {
                return Object.fromEntries(Object.entries(screen.fields).map(([name, key]) => {
                    if (typeof result[name] !== 'string' || !result[name].trim()) { throw new Error(tr('rewrite_error')); }
                    return [key, result[name]];
                }));
            }
            if (kind === 'references') {
                if (!Array.isArray(result.references) || !result.references.every(line => typeof line === 'string' && line.trim())) {
                    throw new Error(tr('rewrite_error'));
                }
                return {[screen.reference]: result.references};
            }
            if (typeof result.text !== 'string' || !result.text.trim()) { throw new Error(tr('rewrite_error')); }
            return {[path]: result.text};
        }

        function imageContext(screen) {
            const blocks = value(screen.pkg, screen.prefix + 'blocks') || [];
            const candidates = blocks.filter(block => mediaKinds.includes(block.type) && !block.locked && block.image);
            const imageBlock = candidates.find(block => block.id === activeBlock) || candidates.at(-1);
            const slideImage = value(screen.pkg, screen.prefix + 'image');
            return {blocks, imageBlock, slideImage};
        }

        function nativeAiBlock({type, placement, text, detail, options}) {
            return {id: freshId(), type, placement, text, ...(detail && {detail}), ...(options.length && {options})};
        }

        function aiScreenContext(screen, lessonPath, includeOutline = false) {
            const position = slides.indexOf(screen);
            const summarize = item => ({
                title: title(item).slice(0, 200),
                body: item.fields.body ? value(item.pkg, item.fields.body).slice(0, 360) : '',
            });
            const context = {
                unit: screen.group,
                neighbours: slides.slice(Math.max(0, position - 2), position + 3)
                    .filter(item => item !== screen && item.pkg === screen.pkg).map(summarize),
            };
            if (lessonPath) {
                context.lesson = value(screen.pkg, lessonPath + '/title');
                context.lessonIntro = (value(screen.pkg, lessonPath + '/intro') || '').slice(0, 600);
            }
            if (includeOutline) {
                const courseScreens = slides.filter(item => item.pkg === screen.pkg);
                const anchor = courseScreens.indexOf(screen);
                const start = Math.max(0, anchor - 30);
                context.outline = courseScreens.slice(start, start + 65)
                    .map(item => ({title: title(item).slice(0, 100)}));
            }
            return context;
        }

        function applyAiBlocks(changes, screen, result, selectedBlock) {
            if (!result?.blocks?.length) { return; }
            const path = screen.prefix + 'blocks';
            const existing = value(screen.pkg, path);
            if (result.replaceSelected) {
                const replacement = result.blocks[0];
                if (!selectedBlock || selectedBlock.locked || replacement.type !== selectedBlock.type) {
                    throw new Error(tr('ai_edit_unsupported'));
                }
                changes[path] = existing.map(block => block.id === selectedBlock.id ? {
                    ...block, text: replacement.text,
                    ...(replacement.detail && {detail: replacement.detail}),
                    ...(replacement.options.length && {options: replacement.options}),
                } : block);
            } else {
                const additions = result.blocks.map(nativeAiBlock);
                if (existing.length + additions.length > 24) { throw new Error(tr('ai_image_limit')); }
                changes[path] = [...existing, ...additions];
            }
        }

        function applyAiMedia(changes, screen, media, target) {
            if (!media || media.action === 'none') { return; }
            if (!['add', 'replace', 'remove'].includes(media.action) || !supportsBlocks()) {
                throw new Error(tr('ai_edit_unsupported'));
            }
            const {imageBlock, slideImage} = target;
            const blockPath = screen.prefix + 'blocks';
            const blocks = changes[blockPath] || target.blocks;
            const placement = media.placement === 'before' ? 'before' : 'after';
            if (media.action !== 'remove' && (!media.image?.alt?.trim() ||
                    !/^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(media.image.src || ''))) {
                throw new Error(tr('ai_image_failed'));
            }
            if (media.action === 'add') {
                if (blocks.length >= 24) { throw new Error(tr('ai_image_limit')); }
                changes[blockPath] = [...blocks, {type: 'image', id: freshId(), text: '', placement, image: media.image}];
            } else if (imageBlock) {
                changes[blockPath] = media.action === 'replace' ? blocks.map(block =>
                    block.id === imageBlock.id ? {...block, placement, image: media.image} : block
                ) : blocks.filter(block => block.id !== imageBlock.id || block.type === 'imagetext').map(block =>
                    block.id === imageBlock.id ? {...block, type: 'text', image: undefined} : block);
            } else if (slideImage) {
                changes[screen.prefix + 'image'] = media.action === 'replace' ? {...media.image, placement} : null;
            } else {
                throw new Error(tr('ai_image_missing'));
            }
            if (media.action !== 'remove' && screen.fields.body && !Object.hasOwn(changes, screen.fields.body)) {
                const original = value(screen.pkg, screen.fields.body);
                // Clean up the plain Markdown left by older Ask AI responses after inserting the real asset.
                const cleaned = original.replace(/!\[[^\]]*\]\s*\(\s*https?:\/\/[^)]+\)/gi, '').trim();
                if (cleaned && cleaned !== original.trim()) { changes[screen.fields.body] = cleaned; }
            }
        }

        async function rewriteSelection() {
            const prompt = ui('prompt').value.trim();
            if (!aiTarget || aiCandidate || !prompt || !ui('ai-cancel').hidden) { return; }
            flush();
            const path = aiTarget;
            const screen = selected;
            const scoped = path === 'whole' ? wholeSlideRequest(screen) : {
                kind: rewriteKind(path), current: {text: value(screen.pkg, path)},
            };
            if (scoped.kind === 'question') { scoped.current.options = value(screen.pkg, screen.prefix + 'options'); }
            const lessonPath = screen.prefix.match(/^(units\/\d+\/lessons\/\d+)\//)?.[1];
            const target = imageContext(screen);
            const selectedBlock = target.blocks.find(block => block.id === blockAddress(path)?.[2] && !block.locked);
            const startRevision = revision;
            resetAi();
            const request = aiRequest;
            setAiBusy(true);
            ui('ai-status').textContent = tr('rewriting');
            aiTimer = setTimeout(() => {
                if (request === aiRequest) { resetAi(tr('ai_timeout')); }
            }, 240000);
            try {
                const result = await actions.rewrite(scoped.kind, {
                    course: value(screen.pkg, 'title'),
                    screen: title(screen),
                    slideType: screen.type,
                    target: ui('ai-scope').textContent,
                    studioMedia: true,
                    studioBlocks: Boolean(supportsBlocks()),
                    canEmbedImage: Boolean(supportsBlocks()),
                    activityTarget: selectedBlock ? {
                        type: selectedBlock.type, text: selectedBlock.text, detail: selectedBlock.detail,
                        options: selectedBlock.options,
                    } : null,
                    existingImage: target.imageBlock?.image || target.slideImage ?
                        {alt: target.imageBlock?.image?.alt || target.slideImage?.alt || ''} : null,
                    ...aiScreenContext(screen, lessonPath),
                    current: scoped.current,
                    context: screen.fields.body ? value(screen.pkg, screen.fields.body) : '',
                    blocks: (value(screen.pkg, screen.prefix + 'blocks') || [])
                        .map(({type, text, detail}) => ({type, text: text?.slice(0, 300), detail: detail?.slice(0, 300)})),
                }, prompt);
                if (request !== aiRequest) { return; }
                flush();
                if (selected !== screen || revision !== startRevision) {
                    ui('ai-status').textContent = tr('ai_content_changed');
                    return;
                }
                const planned = result && Object.hasOwn(result, 'changes');
                const content = planned ? result.changes : result;
                const changes = content ? aiChanges(screen, scoped.kind, path, content) : {};
                applyAiBlocks(changes, screen, result, selectedBlock);
                applyAiMedia(changes, screen, result?.media, target);
                if (!Object.keys(changes).length) { throw new Error(tr('ai_edit_unsupported')); }
                previewAi(changes);
            } catch (failure) {
                if (request === aiRequest) { ui('ai-status').textContent = failure.message || tr('rewrite_error'); }
            } finally {
                if (request === aiRequest) {
                    clearTimeout(aiTimer);
                    setAiBusy(false);
                }
            }
        }

        ui('save').onclick = () => save();
        const popovers = Array.from(ui('canvas-tools').querySelectorAll('details.ct-tool'));
        const closePropertyMenus = () => popovers.forEach(menu => { menu.open = false; });
        function clearSelection() {
            if (!editor || !draft || mode) { return; }
            flush();
            editor.select();
            selectProperties(null);
        }
        canvas.parentElement.addEventListener('click', event => {
            if (event.target === canvas.parentElement || event.target === canvas) { clearSelection(); }
        });

        popovers.forEach(menu => menu.addEventListener('toggle', () => {
            if (menu.open) {
                popovers.filter(other => other !== menu).forEach(other => { other.open = false; });
            }
        }));
        ui('canvas-tools').addEventListener('keydown', event => {
            const menu = event.target.closest('details.ct-tool[open]');
            if (menu && event.key === 'Escape') {
                event.stopPropagation();
                menu.open = false;
                menu.querySelector('summary').focus();
            }
        });
        function duplicateBlock() {
            flush();
            const entries = blocksOnSlide().slice();
            const index = entries.findIndex(entry => entry.id === activeBlock);
            if (index < 0 || entries.length >= 24) { return; }
            const id = Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
            entries.splice(index + 1, 0, {...entries[index], id});
            commit(selected.prefix + 'blocks', entries);
            render(null, id);
        }
        ui('undo-delete').onclick = () => step(true);
        function toggleBlock(flag) {
            flush();
            const id = activeBlock;
            const blocks = blocksOnSlide();
            const block = blocks.find(entry => entry.id === id);
            if (!block || (flag === 'hidden' && block.locked)) { return; }
            commit(selected.prefix + 'blocks', blocks.map(entry => entry.id === id ? {...entry, [flag]: !entry[flag]} : entry));
            render(null, id);
        }

        const blockCommands = {
            'block-up': () => rearrange(-1),
            'block-down': () => rearrange(1),
            duplicate: duplicateBlock,
            'block-lock': () => toggleBlock('locked'),
            'block-hide': () => toggleBlock('hidden'),
            'block-remove': () => rearrange(0),
        };
        function updateBlock(id, changes) {
            commit(selected.prefix + 'blocks', blocksOnSlide().map(block => block.id === id ? {...block, ...changes} : block));
        }

        async function uploadBlockImage(id, file) {
            const slide = selected;
            const current = () => selected === slide && !mode && !aiCandidate &&
                blocksOnSlide().find(block => block.id === id && !block.locked && mediaKinds.includes(block.type));
            if (!file || !current()) { return; }
            const error = editor.Canvas.getDocument().querySelector('[data-ct-image-controls="' + id + '"] .ct-image-error');
            if (error) {
                error.textContent = '';
                error.hidden = true;
            }
            try {
                if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) ||
                        file.size > (draft.limits.imageBytes || 1048576)) { throw Error(); }
                const src = await new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = reject;
                    reader.readAsDataURL(file);
                });
                const sample = new Image();
                sample.src = src;
                await sample.decode();
                if (Math.max(sample.naturalWidth, sample.naturalHeight) > 4096) { throw Error(); }
                const block = current();
                if (!block) { return; }
                updateBlock(id, {image: {...block.image, src, alt: block.image?.alt || '', name: file.name.slice(0, 255)}});
                render(null, id);
            } catch {
                if (current() && error) {
                    error.hidden = false;
                    error.textContent = tr('block_image_invalid');
                }
            }
        }

        const imagePicker = ui('block-image-file');
        let imagePickerSlide;
        imagePicker.onchange = () => {
            if (selected === imagePickerSlide) {
                uploadBlockImage(imagePicker.dataset.block, imagePicker.files[0]);
            }
        };

        function mountImageEditors() {
            const doc = editor.Canvas.getDocument();
            const template = ui('canvas-image-template');
            for (const mount of doc.querySelectorAll('[data-ct-image-controls]')) {
                const id = mount.dataset.ctImageControls;
                const block = blocksOnSlide().find(item => item.id === id);
                mount.append(doc.importNode(template.content, true));
                if (block.image?.src) {
                    mount.querySelector('.ct-image-fields').hidden = false;
                    const description = mount.querySelector('input[type=text]');
                    description.value = block.image.alt;
                    description.onchange = () => {
                        const current = blocksOnSlide().find(item => item.id === id);
                        if (mode || aiCandidate || current?.locked || !current?.image) { return; }
                        updateBlock(id, {image: {...current.image, alt: description.value}});
                        mount.parentElement.querySelector('img').alt = description.value;
                    };
                }
                mount.onmousedown = event => event.stopPropagation();
            }
        }

        ui('video-url').oninput = event => event.target.setCustomValidity('');
        ui('video-apply').onclick = () => {
            const field = ui('video-url');
            const url = field.value.trim();
            const block = blocksOnSlide().find(entry => entry.id === activeBlock);
            if (block?.type !== 'video' || block.locked) { return; }
            field.setCustomValidity(validUrl(url) && /^https:/i.test(url) ? '' : tr('video_invalid'));
            if (!field.reportValidity()) { return; }
            updateBlock(block.id, {url, video: null});
            render(null, block.id);
        };

        ui('video-file').onchange = async event => {
            const input = event.currentTarget;
            const file = input.files?.[0];
            const slide = selected;
            const block = blocksOnSlide().find(entry => entry.id === activeBlock);
            if (!file || block?.type !== 'video' || block.locked) { return; }
            const mime = /\.mp4$/i.test(file.name) ? 'video/mp4' : /\.webm$/i.test(file.name) ? 'video/webm' : '';
            const status = ui('video-status');
            const stillSelected = () => selected === slide && blocksOnSlide().includes(block) && activeBlock === block.id &&
                input.files?.[0] === file && !mode;
            if (!mime || !file.size || file.size > draft.limits.videoBytes) {
                status.textContent = tr('video_file_invalid');
                input.value = '';
                return;
            }
            if (totalVideoBytes(block) + file.size > draft.limits.totalVideoBytes) {
                status.textContent = tr('video_total');
                input.value = '';
                return;
            }
            status.textContent = tr('video_loading');
            const sample = document.createElement('video');
            const blob = new Blob([file], {type: mime});
            const objectUrl = URL.createObjectURL(blob);
            try {
                await new Promise((resolve, reject) => {
                    const timeout = setTimeout(reject, 8000);
                    sample.onloadedmetadata = () => {
                        clearTimeout(timeout);
                        if (sample.videoWidth > 0) { resolve(); } else { reject(); }
                    };
                    sample.onerror = () => { clearTimeout(timeout); reject(); };
                    sample.preload = 'metadata';
                    sample.src = objectUrl;
                });
                const src = await new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = reject;
                    reader.readAsDataURL(blob);
                });
                if (!stillSelected()) { return; }
                updateBlock(block.id, {url: '', video: {src, name: file.name.slice(0, 255)}});
                render(null, block.id);
            } catch (failure) {
                if (stillSelected()) {
                    status.textContent = tr('video_file_invalid');
                    input.value = '';
                }
            } finally {
                sample.removeAttribute('src');
                sample.load();
                URL.revokeObjectURL(objectUrl);
            }
        };

        function totalVideoBytes(excluded) {
            let bytes = 0;
            slides.forEach(slide => {
                (value(slide.pkg, slide.prefix + 'blocks') || []).forEach(block => {
                    if (block === excluded || !block.video?.src) { return; }
                    const encoded = block.video.src.split(',')[1];
                    bytes += encoded.length * 3 / 4 - (encoded.endsWith('==') ? 2 : encoded.endsWith('=') ? 1 : 0);
                });
            });
            return bytes;
        }

        function checkMount(id) {
            return {tagName: 'div', selectable: false, hoverable: false, editable: false, attributes: {'data-ct-check': id}};
        }

        function mountAnswerEditors() {
            const doc = editor.Canvas.getDocument();
            for (const mount of doc.querySelectorAll('[data-ct-check]')) {
                const id = mount.dataset.ctCheck;
                const graded = id === 'assessment';
                const question = graded ? value(selected.pkg, selected.prefix.slice(0, -1)) :
                    blocksOnSlide().find(block => block.id === id);
                const controls = doc.importNode(ui('canvas-check-template').content.firstElementChild, true);
                mount.replaceChildren(controls);
                showAnswers(controls, id, question, graded);
                controls.onchange = event => editAnswer(event, mount);
                controls.onmousedown = event => event.stopPropagation();
                controls.onclick = event => {
                    event.stopPropagation();
                    editAnswer(event, mount);
                };
            }
        }

        function showAnswers(controls, id, question, graded) {
            const query = name => controls.querySelector('[data-studio="' + name + '"]');
            const list = query('check-options');
            const template = ui('check-option-template');
            const kind = question.kind || 'choice';
            const fixed = kind === 'binary';
            const canOrder = graded && !fixed;
            const canRemove = !fixed && question.options.length > 2;
            query('check-help').textContent = tr(['multi', 'fill', 'order'].includes(kind) ? 'quiz_' + kind + '_hint' :
                graded ? 'question_edit_help' : 'check_help');
            list.replaceChildren(...question.options.map((option, index) => {
                const row = list.ownerDocument.importNode(template.content.firstElementChild, true);
                const label = tr('answer_label') + ' ' + (index + 1);
                row.querySelector('legend').textContent = label;
                for (const key of ['text', 'feedback', 'pair']) {
                    const field = row.querySelector('[data-option="' + key + '"]');
                    field.setAttribute('aria-label', key === 'text' ? label : tr(key === 'pair' ? 'partner' : key) + ' · ' + label);
                    field.value = option[key] || '';
                }
                row.querySelector('.ct-check-pair').hidden = kind !== 'match';
                row.querySelector('.ct-check-correct').hidden = ['order', 'match'].includes(kind);
                const correct = row.querySelector('[data-option="is_correct"]');
                correct.type = kind === 'multi' ? 'checkbox' : 'radio';
                correct.name = 'ct-correct-' + id;
                correct.setAttribute('aria-label', tr('answer') + ' · ' + label);
                correct.checked = option.is_correct;
                const move = row.querySelector('[data-option="move"]');
                move.hidden = !canOrder;
                move.disabled = index === 0;
                move.setAttribute('aria-label', tr('move_option') + ' · ' + label);
                const remove = row.querySelector('[data-option="remove"]');
                remove.hidden = !canRemove;
                remove.setAttribute('aria-label', tr('remove_option') + ' · ' + label);
                return row;
            }));
            query('check-add').hidden = fixed;
            query('check-add').disabled = question.options.length >= 6;
        }

        function editAnswer(event, mount) {
            if (mode || !mount.isConnected) { return; }
            const id = mount.dataset.ctCheck;
            const block = blocksOnSlide().find(entry => entry.id === id);
            const context = id === 'assessment' && selected.question ? listContext() : null;
            const question = context ? context.list[context.index] : block;
            if (!question || (!context && (block.type !== 'knowledgecheck' || block.locked))) { return; }
            const target = event.target;
            const key = target.dataset.option;
            const index = Array.from(mount.querySelector('[data-studio="check-options"]').children).indexOf(target.closest('fieldset'));
            const options = question.options.map(option => ({...option}));
            const adding = target.dataset.studio === 'check-add';
            const multiple = question.kind === 'multi';
            let focusRow = index;
            if (adding) {
                if (options.length >= 6 || question.kind === 'binary') { return; }
                options.push({text: context ? tr('new_option') + ' ' + (options.length + 1) : tr('new_option'),
                    feedback: context ? tr('new_feedback') : '', is_correct: false,
                    ...(question.kind === 'match' ? {pair: tr('partner') + ' ' + (options.length + 1)} : {})});
                focusRow = options.length - 1;
            } else if (index < 0) {
                return;
            } else if (key === 'remove' && event.type === 'click') {
                if (options.length <= 2) { return; }
                options.splice(index, 1);
                if (!options.some(option => option.is_correct)) { options[0].is_correct = true; }
                focusRow = Math.min(index, options.length - 1);
            } else if (key === 'move' && event.type === 'click' && context && index > 0) {
                [options[index - 1], options[index]] = [options[index], options[index - 1]];
                focusRow = index - 1;
            } else if (key === 'is_correct' && event.type === 'change') {
                if (multiple) {
                    options[index].is_correct = target.checked;
                    if (!options.some(option => option.is_correct)) { target.checked = true; return; }
                } else {
                    options.forEach((option, i) => { option.is_correct = index === i; });
                }
                if (!context) {
                    updateBlock(block.id, {options});
                    return;
                }
            } else if (event.type === 'change' && ['text', 'feedback', 'pair'].includes(key)) {
                if (context) {
                    const path = selected.prefix + 'options/' + index + '/' + key;
                    if (value(selected.pkg, path) === target.value) { return; }
                    commit(path, target.value);
                } else {
                    options[index][key] = target.value;
                    updateBlock(block.id, {options});
                }
                return;
            } else { return; }
            if (context) {
                const list = context.list.slice();
                list[context.index] = {...question, options};
                replaceList(context, list, context.index);
            } else {
                updateBlock(block.id, {options});
                render(null, block.id);
            }
            const newMount = editor.Canvas.getDocument().querySelector('[data-ct-check="' + id + '"]');
            const row = newMount?.querySelector('[data-studio="check-options"]').children[focusRow];
            (key === 'is_correct' ? row?.querySelector('[data-option="is_correct"]') :
                row?.querySelector('[data-option="text"]'))?.focus();
        }
        ui('table-apply').onclick = () => {
            const block = blocksOnSlide().find(entry => entry.id === activeBlock);
            const field = ui('table-text');
            if (block?.type !== 'table' || block.locked || !field.reportValidity()) { return; }
            const path = selected.prefix + 'blocks/' + block.id + '/text';
            commit(path, field.value);
            render(path, block.id);
        };
        function setFullscreenLabel(expanded) {
            const label = tr(expanded ? 'exit' : 'focus');
            ui('focus').title = label;
            ui('focus').setAttribute('aria-label', label);
            ui('focus').setAttribute('aria-pressed', String(expanded));
        }

        ui('focus').onclick = () => {
            setFullscreenLabel(root.classList.toggle('ct-expanded'));
            editor?.refresh();
        };
        function dragState(next) {
            dragged = next;
            const doc = editor?.Canvas.getDocument();
            doc?.querySelectorAll('[data-ct-drop]').forEach(node => {
                node.classList.toggle('ct-drop-active', Boolean(next));
                node.classList.remove('ct-drop-hover');
            });
        }
        ui('advanced').onchange = refreshBasicBlocks;
        ui('block-buttons').querySelectorAll('[data-new-block]').forEach(button => {
            const type = button.dataset.newBlock;
            button.onclick = () => insertBasicBlock(type);
            button.ondragstart = event => {
                if (!canAddBasicBlock()) { event.preventDefault(); return; }
                event.dataTransfer.setData('text/plain', 'coursetitan-new-block');
                event.dataTransfer.effectAllowed = 'copy';
                dragState({type});
            };
            button.ondragend = () => dragState(null);
        });
        ui('keep').onclick = () => finishAiReview(true);
        ui('dismiss').onclick = () => finishAiReview(false);
        ui('rewrite').onclick = rewriteSelection;
        ui('ai-cancel').onclick = () => resetAi(tr('ai_cancelled'));
        ui('prompt').oninput = () => {
            ui('rewrite').disabled = !!aiCandidate || !ui('ai-cancel').hidden || !aiTarget || !ui('prompt').value.trim();
        };
        ui('prompt').onkeydown = event => {
            if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                rewriteSelection();
            }
        };
        ui('undo').onclick = () => step(true);
        ui('redo').onclick = () => step(false);
        const dialog = ui('dialog');
        const dialogBody = ui('dialog-body');
        const actionButton = (label, run) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'ct-command';
            button.textContent = label;
            button.onclick = run;
            return button;
        };
        function showDialog(label) {
            flush();
            ui('dialog-heading').textContent = tr(label);
            dialogBody.replaceChildren();
            if (!dialog.open) { dialog.showModal(); }
        }
        ui('dialog-close').onclick = () => dialog.close();
        function searchCommands() {
            showDialog('commands');
            const search = document.createElement('input');
            search.className = 'form-control';
            search.type = 'search';
            search.placeholder = tr('command_hint');
            search.setAttribute('aria-label', search.placeholder);
            const results = document.createElement('div');
            results.className = 'ct-dialog-results';
            const commands = slides.map(slide => [title(slide), () => open(slide)]);
            const filter = () => {
                results.replaceChildren();
                commands.filter(([label]) => label.toLowerCase().includes(search.value.trim().toLowerCase())).forEach(([name, run]) => {
                    results.append(actionButton(name, () => { dialog.close(); run(); }));
                });
                if (!results.childElementCount) { results.textContent = tr('no_results'); }
            };
            search.oninput = filter;
            dialogBody.append(search, results);
            filter();
            search.focus();
        }
        ui('commands').onclick = searchCommands;
        function readiness() {
            const issues = [];
            let imageBytes = 0;
            const luminance = hex => {
                const rgb = hex.slice(1).match(/../g).map(value => parseInt(value, 16) / 255)
                    .map(v => v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4);
                return .2126 * rgb[0] + .7152 * rgb[1] + .0722 * rgb[2];
            };
            slides.forEach(slide => {
                if (!slide.fields.body) { return; }
                const add = (message, field, block) => issues.push({slide, message: tr(message), field, block});
                const checkImage = (image, id) => {
                    if (!image?.src) { add('missing_image', null, id); return; }
                    if (!image.alt?.trim()) { add('missing_alt', null, id); }
                    const encoded = image.src.split(',')[1] || '';
                    imageBytes += encoded.length * 3 / 4 - (encoded.endsWith('==') ? 2 : encoded.endsWith('=') ? 1 : 0);
                };
                const checkFormat = (format, path, id) => {
                    if (format?.color && format.background) {
                        const a = luminance(format.color), b = luminance(format.background);
                        if ((Math.max(a, b) + .05) / (Math.min(a, b) + .05) < (format.size >= 24 ? 3 : 4.5)) {
                            add('contrast_issue', path, id);
                        }
                    }
                };
                Object.values(slide.fields).forEach(path => {
                    if (!value(slide.pkg, path)?.trim()) { add('blank_field', path); }
                    checkFormat(value(slide.pkg, 'format:' + path), path);
                });
                const image = value(slide.pkg, slide.prefix + 'image');
                if (image) { checkImage(image); }
                (value(slide.pkg, slide.prefix + 'blocks') || []).forEach(block => {
                    if (block.type === 'video' && !block.url && !block.video) { add('video_invalid', null, block.id); }
                    if (block.type === 'knowledgecheck' && block.options.some(option => !option.text.trim())) {
                        add('quiz_invalid', null, block.id);
                    }
                    if (mediaKinds.includes(block.type)) { checkImage(block.image, block.id); }
                    if (!['image', 'divider', 'spacer'].includes(block.type) && !block.text?.trim()) { add('blank_field', null, block.id); }
                    checkFormat(block.format?.text, slide.prefix + 'blocks/' + block.id + '/text', block.id);
                });
                if (slide.question) {
                    const options = value(slide.pkg, slide.prefix + 'options');
                    if ((slide.question.kind === 'multi' ? !options.some(o => o.is_correct) : options.filter(o => o.is_correct).length !== 1) || options.some(o => !o.text.trim() || !o.feedback.trim())
                            || new Set(options.map(o => o.text.trim().toLowerCase())).size !== options.length) {
                        add('quiz_invalid', slide.fields.body);
                    }
                }
            });
            if (totalVideoBytes() > draft.limits.totalVideoBytes) {
                issues.push({slide: selected, message: tr('video_total')});
            }
            if (imageBytes > (draft.limits?.totalImageBytes || 4194304)) {
                issues.push({slide: selected, message: tr('alt_total')});
            }
            return issues;
        }
        function reviewIssues(issues) {
            showDialog('checklist');
            const summary = document.createElement('p');
            summary.textContent = issues.length ? tr('ready_note') : tr('publish_ready') + ' · ' + slides.length + ' ' + tr('slides_count');
            dialogBody.append(summary);
            issues.forEach(issue => dialogBody.append(actionButton(title(issue.slide) + ' · ' + issue.message, () => {
                dialog.close();
                open(issue.slide);
                if (!mode) {
                    render(issue.field, issue.block);
                }
            })));
        }
        ui('checklist').onclick = () => { flush(); reviewIssues(readiness()); };

        ui('ai_pages').onclick = () => {
            if (mode) { ui('mode').click(); }
            flush();
            const screen = selected;
            const startRevision = revision;
            const context = insertionContext();
            if (!context) { return; }
            showDialog('add_pages');
            const form = ui('add-pages-form').content.firstElementChild.cloneNode(true);
            const {prompt, count, placement} = form.elements;
            const generate = form.querySelector('button[type="submit"]');
            const status = form.querySelector('[data-studio="add-pages-status"]');
            const local = screen.type === 'teaching';
            count.max = String(Math.min(5, maxTeachingSlides() - context.list.length));
            placement.append(new Option(tr(local ? 'ai_insert_after' : 'ai_insert_end'), 'after'),
                new Option(tr(local ? 'ai_insert_before' : 'ai_insert_start'), 'before'));
            form.querySelector('[data-studio="add-pages-cancel"]').onclick = () => dialog.close();
            form.onsubmit = async event => {
                event.preventDefault();
                if (generate.disabled) { return; }
                if (!prompt.value.trim()) { prompt.focus(); return; }
                const number = Number(count.value);
                const position = local ? context.index + (placement.value === 'after' ? 1 : 0) :
                    placement.value === 'after' ? context.list.length : 0;
                generate.disabled = count.disabled = placement.disabled = prompt.disabled = true;
                generate.textContent = tr('generating');
                form.setAttribute('aria-busy', 'true');
                status.hidden = false;
                status.classList.remove('text-danger');
                status.textContent = tr('generating');
                try {
                    const lessonPath = context.path.slice(0, -'/slides'.length);
                    const result = await actions.rewrite('pages', {
                        course: value(screen.pkg, 'title'),
                        screen: title(screen),
                        count: number,
                        ...aiScreenContext(screen, lessonPath, true),
                        insertion: {after: context.list[position - 1]?.title, before: context.list[position]?.title},
                        existingSlides: context.list.map(({title, body, blocks}) => ({
                            title, body: (body || '').slice(0, 450), activities: (blocks || []).slice(0, 2)
                                .map(({type, text}) => ({type, text: (text || '').slice(0, 100)})),
                        })),
                    }, prompt.value.trim());
                    if (!dialog.open || !generate.isConnected || selected !== screen || revision !== startRevision) { return; }
                    if (!Array.isArray(result.slides) || result.slides.length !== number ||
                            !result.slides.every(slide => typeof slide.title === 'string' && typeof slide.body === 'string' &&
                                Array.isArray(slide.blocks))) {
                        throw new Error(tr('rewrite_error'));
                    }
                    const list = context.list.slice();
                    list.splice(position, 0, ...result.slides.map(slide => ({
                        id: freshId(), title: slide.title, body: slide.body, blocks: slide.blocks.map(nativeAiBlock),
                    })));
                    dialog.close();
                    previewAi({[context.path]: list},
                        result.slides.map((_, index) => 'teaching:' + context.path + '/' + (position + index) + '/'));
                } catch (failure) {
                    status.classList.add('text-danger');
                    status.textContent = failure.message || tr('rewrite_error');
                } finally {
                    form.removeAttribute('aria-busy');
                    generate.disabled = count.disabled = placement.disabled = prompt.disabled = false;
                    generate.textContent = tr('generate');
                }
            };
            dialogBody.append(form);
            prompt.focus();
        };

        function downloadFile(blob, filename) {
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            link.click();
            setTimeout(() => URL.revokeObjectURL(url), 30000);
        }
        ui('download').onclick = async () => {
            ui('download').closest('details').open = false;
            flush();
            const issues = readiness().filter(item => item.message !== tr('contrast_issue'));
            if (issues.length) { reviewIssues(issues); return; }
            const button = ui('download');
            button.disabled = true;
            try {
                if (pending) { await pending; }
                const pkg = selected.pkg;
                const blob = await actions.download(edits, pkg);
                downloadFile(blob, value(pkg, 'title') + '.zip');
            } catch (failure) { error(failure.message || tr('download_error')); }
            finally { button.disabled = false; }
        };
        function shortcuts(event) {
            if (!draft || !editor || aiCandidate || event.defaultPrevented || dialog.open || ui('controls').disabled) { return; }
            const typing = activeText || event.target?.closest?.('input,textarea,select,[contenteditable=true]');
            if (!typing && !mode && event.key === 'Escape') { clearSelection(); return; }
            if (!typing && !mode && activeBlock && event.key === 'Delete') { event.preventDefault(); rearrange(0); return; }
            if (!typing && activeBlock && event.altKey && ['ArrowUp', 'ArrowDown'].includes(event.key)) {
                event.preventDefault(); rearrange(event.key === 'ArrowUp' ? -1 : 1); return;
            }
            if (!(event.ctrlKey || event.metaKey)) {
                return;
            }
            const key = event.key.toLowerCase();
            if (key === 'k') {
                event.preventDefault(); searchCommands();
            } else if (key === 'd' && !typing && activeBlock && !mode) {
                event.preventDefault(); duplicateBlock();
            } else if (key === 's') {
                event.preventDefault();
                save();
            } else if ((key === 'z' || key === 'y') && !typing) {
                event.preventDefault();
                step(key === 'z' && !event.shiftKey);
            }
        }
        document.addEventListener('keydown', shortcuts);
        ui('create').onclick = async () => {
            if (!editor) { return; }
            flush();
            const issues = readiness().filter(item => item.message !== tr('contrast_issue'));
            if (issues.length) { reviewIssues(issues); return; }
            if (pending) { try { await pending; } catch (failure) { error(failure.message); return; } }
            actions.create(edits);
        };
        ui('discard').onclick = () => { if (!dirty || window.confirm(tr('confirm'))) { actions.discard(); } };
        const devices = root.querySelectorAll('[data-device]');
        devices.forEach(button => {
            button.onclick = () => {
                const device = button.dataset.device;
                editor?.setDevice(device);
                preview.style.maxWidth = {Desktop: '100%', Tablet: '768px', Mobile: '390px'}[device];
                devices.forEach(option => option.setAttribute('aria-pressed', String(option === button)));
            };
        });
        ui('restart').onclick = () => open(slides.find(slide => slide.pkg === selected.pkg) || slides[0]);
        ui('mode').onclick = event => {
            if (!editor) {
                return;
            }
            flush();
            mode = !mode;
            event.target.setAttribute('aria-pressed', String(mode));
            event.target.textContent = tr(mode ? 'canvas' : 'preview');
            canvas.hidden = mode;

            ui('restart').hidden = !mode;
            preview.hidden = !mode;


            ui('advanced').closest('.ct-editor-options').hidden = mode;
            ui('inspector').hidden = mode;
            ui('canvas-tools').hidden = true;
            resetAi();
            if (mode) {
                editor.Canvas.getDocument().querySelectorAll('video').forEach(video => video.pause());
                refreshSlideTools();
                learnerPreview();
            } else {
                preview.removeAttribute('srcdoc');
                render();
                editor.refresh();
            }
        };
        window.addEventListener('beforeunload', event => {
            if (draft && (dirty || activeText)) {
                event.preventDefault();
                event.returnValue = '';
            }
        });

        return {
            async show(data) {
                const token = ++generation;
                draft = data;
                ui('advanced').closest('.ct-editor-options').hidden = false;
                ui('advanced').checked = false;
                ui('block-palette').hidden = true;
                cache.clear();
                history = [];
                future = [];
                ui('undo').disabled = true;
                ui('redo').disabled = true;
                edits = data.edits || data.packages.map(() => ({}));
                // Moodle serializes an empty PHP field map as []. Always store named edits in an object.
                edits = data.packages.map((_, i) => ({...edits[i]}));
                slides = screenList(data.packages, tr);
                root.classList.remove('d-none');
                ui('title').textContent = value(0, 'title');
                error('');
                const editorActions = ['save', 'download', 'create', 'mode'];
                editorActions.forEach(name => { ui(name).disabled = true; });
                ui('controls').disabled = true;
                canvas.setAttribute('aria-busy', 'true');
                ui('save-status').textContent = tr('loading');
                try {
                    const grapes = await loadEngine(directory);
                    if (token !== generation) {
                        return;
                    }
                    editor = grapes.init({container: canvas, height: '100%', width: '100%', storageManager: false,
                        telemetry: false, cssIcons: '', noticeOnUnload: false, allowScripts: false, nativeDnD: false, showToolbar: true, panels: {defaults: []}, richTextEditor: {actions: []},
                        deviceManager: {devices: [{id: 'Desktop', name: 'Desktop', width: ''},
                            {id: 'Tablet', name: 'Tablet', width: '768px'}, {id: 'Mobile', name: 'Mobile', width: '390px'}]}});
                    Object.entries(blockCommands).forEach(([name, run]) => {
                        editor.Commands.add('ct-' + name, run);
                    });
                    editor.on('canvas:frame:load:body', ({window: frameWindow}) => {
                        const doc = frameWindow.document;
                        doc.addEventListener('paste', plainPaste);
                        doc.addEventListener('input', event => {
                            if (event.target === activeText?.getEl()) { scheduleSave(); }
                        });
                        doc.addEventListener('focusout', event => {
                            if (event.target === activeText?.getEl()) { flush(); }
                        });
                        doc.addEventListener('keydown', shortcuts);
                        doc.addEventListener('click', event => {
                            if (event.target.closest('[data-ct-check-controls]')) { return; }
                            const chooseImage = event.target.closest('[data-ct-choose-image]');
                            if (chooseImage) {
                                event.stopImmediatePropagation();
                                const media = chooseImage.closest('.ct-image-media');
                                imagePickerSlide = selected;
                                imagePicker.dataset.block = media.querySelector('[data-ct-image-controls]').dataset.ctImageControls;
                                imagePicker.value = '';
                                imagePicker.click();
                                return;
                            }
                            const cell = event.target.closest('[data-ct-col]');
                            if (cell && !blocksOnSlide().find(b => b.id === cell.closest('[data-ct-block]')?.dataset.ctBlock)?.locked) {
                                event.stopImmediatePropagation();
                                editCell(cell);
                                return;
                            }
                            if (event.target.closest('a')) { event.preventDefault(); }
                            const field = event.target.closest('[data-ct-field]');
                            if (field && !field.isContentEditable && !event.target.closest('a')) {
                                editField(field, event);                            } else if (!event.target.closest('[data-ct-field],[data-ct-block],[data-ct-slide-media]')) {
                                flush();
                                editor.select();
                                selectProperties(null);
                            }
                        }, true);
                        doc.addEventListener('dblclick', event => {
                            if (event.target.closest('[data-ct-field]')) { event.stopImmediatePropagation(); }
                        }, true);
                        doc.addEventListener('dragstart', event => {
                            const id = event.target.closest('[data-ct-drag]')?.dataset.ctDrag;
                            if (id && !blocksOnSlide().find(b => b.id === id)?.locked) {
                                event.stopPropagation();
                                event.dataTransfer.setData('text/plain', 'coursetitan-block');
                                event.dataTransfer.effectAllowed = 'move';
                                dragState({id});
                            } else {
                                event.preventDefault();
                            }
                        }, true);
                        doc.addEventListener('dragover', event => {
                            const media = event.target.closest('[data-ct-media]');
                            if (!dragged && media && event.dataTransfer.types.includes('Files')) {
                                event.preventDefault();
                                event.dataTransfer.dropEffect = 'copy';
                                media.classList.add('ct-drop-hover');
                                return;
                            }
                            if (!dragged) { return; }
                            const zone = event.target.closest('[data-ct-drop]');
                            if (zone) {
                                event.preventDefault();
                                event.stopPropagation();
                                event.dataTransfer.dropEffect = dragged.type ? 'copy' : 'move';
                                zone.classList.add('ct-drop-hover');
                            }
                        }, true);
                        doc.addEventListener('dragleave', event => {
                            event.target.closest('[data-ct-drop],[data-ct-media],[data-ct-slide-media]')?.classList.remove('ct-drop-hover');
                        });
                        doc.addEventListener('drop', event => {
                            event.preventDefault();
                            event.stopPropagation();
                            const zone = event.target.closest('[data-ct-drop]');
                            const media = event.target.closest('[data-ct-media]');
                            if (media && event.dataTransfer.files.length) {
                                media.classList.remove('ct-drop-hover');
                                uploadBlockImage(media.dataset.ctMedia, event.dataTransfer.files[0]);
                            } else if (zone && dragged) {
                                const {ctDrop, ctInsert} = zone.dataset;
                                const transfer = event.dataTransfer.getData('text/plain');
                                if (dragged.type && transfer === 'coursetitan-new-block') {
                                    insertBasicBlock(dragged.type, ctDrop, Number(ctInsert));
                                } else if (transfer === 'coursetitan-block') {
                                    moveBlock(ctDrop, Number(ctInsert));
                                }
                            }
                            dragState(null);
                        }, true);
                        doc.addEventListener('dragend', () => dragState(null));
                        doc.addEventListener('keydown', event => {
                            if (event.key === 'Enter' && event.target.matches('[data-ct-col]')) {
                                event.preventDefault(); editCell(event.target); return;
                            }
                            if (event.key !== 'Enter' || event.target.isContentEditable || !event.target.matches('[data-ct-field]')) {
                                return;
                            }
                            editField(event.target, event);
                        });
                    });
                    editor.on('component:selected', model => selectProperties(model));
                    editor.on('component:deselected', () => {
                        if (!editor?.getSelected()) { selectProperties(null); }
                    });
                    // GrapesJS creates its iframe document asynchronously. The first render uses that document.
                    const instance = editor;
                    await new Promise((resolve, reject) => {
                        const onLoad = () => {
                            clearTimeout(timeout);
                            resolve();
                        };
                        const timeout = setTimeout(() => {
                            instance.off('load', onLoad);
                            reject(new Error(tr('load_failed')));
                        }, 10000);
                        instance.once('load', onLoad);
                    });
                    if (token !== generation) { return; }
                    rebuildOutline();
                    open(slides[0]);
                    canvas.removeAttribute('aria-busy');
                    ui('controls').disabled = false;
                    editorActions.forEach(name => { ui(name).disabled = false; });
                    ui('save-status').textContent = data.edits ? tr('saved') : '';
                    ui('title').focus();
                } catch (failure) {
                    if (token !== generation) { return; }
                    editor?.destroy();
                    editor = null;
                    canvas.removeAttribute('aria-busy');
                    error(tr('load_failed'));
                    ui('save-status').textContent = '';
                }
            },
            hide() {
                generation++;
                clearTimeout(autosave);
                thumbnails.disconnect();
                if (dialog.open) { dialog.close(); }
                cache.clear();
                devices.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.device === 'Desktop')));
                preview.style.maxWidth = '100%';
                activeText = null;
                finishCell = null;
                draft = null;
                selected = null;
                ui('advanced').closest('.ct-editor-options').hidden = false;
                ui('advanced').checked = false;
                dirty = false;
                pending = null;
                mode = false;


                ui('toast').hidden = true;
                editor?.destroy();
                editor = null;
                sidebar.replaceChildren();
                nav.clear();
                canvas.replaceChildren();
                canvas.removeAttribute('aria-busy');
                canvas.hidden = false;
                ui('canvas-tools').hidden = true;
                preview.hidden = true;
                preview.removeAttribute('srcdoc');
                ui('inspector').hidden = false;
                ui('restart').hidden = true;
                ui('mode').setAttribute('aria-pressed', 'false');
                ui('mode').textContent = tr('preview');
                error('');
                root.classList.remove('ct-expanded');
                setFullscreenLabel(false);
                aiTarget = null;
                aiCandidate = null;
                setAiReviewControls(false);
                ui('prompt').value = '';
                resetAi();
                root.classList.add('d-none');
            },
            busy(busy) {
                ui('controls').disabled = busy;
                ['save', 'download', 'create', 'mode', 'discard'].forEach(name => { ui(name).disabled = busy; });
                if (busy) {
                    ui('save-status').textContent = tr('saving');
                }
            },
            error,
        };
    }
    return {init, stringKeys};
});
