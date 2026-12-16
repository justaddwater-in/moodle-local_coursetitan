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
 * CourseTitan English strings.
 *
 * @package   local_coursetitan
 * @copyright 2026 JustAddWater <https://justaddwater.in>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['anthropickey'] = 'Anthropic API key';
$string['anthropickey_desc'] = 'Create one at console.anthropic.com. Used when the provider is Anthropic Claude.';
$string['anthropicmodel'] = 'Claude model';
$string['anthropicmodel_desc'] = 'Model ID, for example claude-sonnet-5-5 or claude-opus-5-5. It must support structured outputs.';
$string['builtsummary'] = '{$a->sections} sections, {$a->activities} activities';
$string['category'] = 'Course category';
$string['category_desc'] = 'Default category for generated courses. Teachers can pick any category where they may create courses.';
$string['coursetitan:generate'] = 'Generate courses with CourseTitan';
$string['coursevisible'] = 'Make new courses visible';
$string['coursevisible_desc'] = 'Off (recommended): generated courses stay hidden from students until a teacher reviews and shows them.';
$string['createdhidden'] = 'the course is created hidden';
$string['diag_active'] = 'Active';
$string['diag_action'] = 'Action';
$string['diag_add_key_to_test'] = 'Add API key to test';
$string['diag_configuration'] = 'Configuration';
$string['diag_configured'] = 'Configured';
$string['diag_individual_hint'] = 'Run a connection test for only the provider you choose. Each test sends a small request and may use API tokens.';
$string['diag_not_tested'] = 'Not tested';
$string['diag_test_provider'] = 'Test {$a}';
$string['diag_test'] = 'Test';
$string['diag_testing'] = 'Testing…';
$string['diag_success'] = 'Success';
$string['diag_failed'] = 'Failed';
$string['diag_response_time'] = 'Response time: {$a} s';
$string['diag_notification_success'] = '{$a} connection test completed successfully.';
$string['diag_notification_failure'] = '{$a} connection test failed. See the result for details.';
$string['invalidprovider'] = 'The selected AI provider is invalid.';
$string['diag_intro'] = 'Check the connection to your configured AI providers using the saved settings.';
$string['diag_model'] = 'Model';
$string['diag_provider'] = 'Provider';
$string['diag_nokey'] = 'No API key';
$string['diag_ok'] = 'Working';
$string['diag_result'] = 'Result';
$string['diag_run'] = 'Run test';
$string['diag_unexpected'] = 'Unexpected response: {$a}';
$string['diagnostics'] = 'Test providers';
$string['generate'] = 'Generate course';
$string['geminikey'] = 'Google Gemini API key';
$string['geminikey_desc'] = 'Create a key in Google AI Studio at aistudio.google.com. Used when the provider is Google Gemini.';
$string['geminimodel'] = 'Gemini model';
$string['geminimodel_desc'] = 'Model ID, for example gemini-3.8-flash. Choose a model that supports structured output.';
$string['generatecourse'] = 'Generate course with AI';
$string['heading_advanced'] = 'Advanced';
$string['heading_course'] = 'Generated courses';
$string['heading_provider'] = 'AI provider';
$string['heading_provider_desc'] = 'CourseTitan calls the provider directly with your own API key. After saving, use <a href="{$a}">Test providers</a> to check the connection.';
$string['instructions'] = 'Standing instructions';
$string['instructions_desc'] = 'Optional guidance added to every generation, for example language, tone, audience or curriculum standards.';
$string['js_connectionlost'] = 'The connection closed before the course was finished. Check the course list in a minute; if nothing appears, try again.';
$string['js_elapsed'] = 'Elapsed {time}';
$string['js_nosource'] = 'Add a course brief or upload a resource.';
$string['js_skipped'] = 'Skipped';
$string['js_summary'] = 'Generated with {model} · {tokens}';
$string['js_tokens'] = '{in} tokens in, {out} out, {cached} cached';
$string['maxactivities'] = 'Max activities per section';
$string['maxactivities_desc'] = 'Upper limit on activities in one section or lessons in one unit of a single SCORM course.';
$string['maxsections'] = 'Max sections';
$string['maxsections_desc'] = 'Upper limit on sections in a generated course or units inside a single SCORM course.';
$string['maxtokens'] = 'Max output tokens';
$string['maxtokens_desc'] = 'Limit for each AI response. Reasoning models count their thinking against it, so keep it generous.';
$string['nosource'] = 'Add a course brief or a readable resource.';
$string['notconfigured'] = 'CourseTitan needs an AI provider API key before it can generate courses.';
$string['openaikey'] = 'OpenAI API key';
$string['openaikey_desc'] = 'Create one at platform.openai.com. Used when the provider is OpenAI.';
$string['openaimodel'] = 'OpenAI model';
$string['openaimodel_desc'] = 'Model ID, for example gpt-5-mini or gpt-5. It must support Structured Outputs.';
$string['opencourse'] = 'Open course';
$string['outline_failed'] = 'The AI could not produce a usable course outline: {$a}';
$string['pluginname'] = 'CourseTitan';
$string['privacy:metadata:gemini'] = 'When Google Gemini is the selected provider, source material is sent to the Google Gemini API to generate the course.';
$string['privacy:metadata:anthropic'] = 'When Anthropic is the selected provider, source material is sent to the Anthropic API to generate the course.';
$string['privacy:metadata:openai'] = 'When OpenAI is the selected provider, source material is sent to the OpenAI API to generate the course.';
$string['privacy:metadata:sourcematerial'] = 'Text typed by the user and text extracted from files they upload.';
$string['progress'] = 'Progress';
$string['provider'] = 'Active provider';
$string['provider_anthropic'] = 'Anthropic Claude';
$string['provider_gemini'] = 'Google Gemini';
$string['provider_desc'] = 'Which provider generates courses. Each has its own key and model below.';
$string['provider_openai'] = 'OpenAI';
$string['providererror'] = 'AI provider error: {$a}';
$string['quizquestions'] = 'Questions per quiz';
$string['quizquestions_desc'] = 'How many questions the AI writes for each quiz.';
$string['quizpasspercent'] = 'Quiz passing score';
$string['quizpasspercent_desc'] = 'Minimum percentage needed to pass a new generated Moodle quiz. When completion tracking is enabled, quizzes are complete when the learner passes. With no passing score, receiving a grade is enough.';
$string['quizpassnone'] = 'No passing score';
$string['reviewbeforepublishing'] = 'AI-written content can contain mistakes. Review every activity before students see it.';
$string['settings'] = 'Settings';
$string['sourcefiles'] = 'Source files';
$string['sourcefiles_help'] = 'Optional. Accepted formats include {$a}. PDFs must contain selectable text.';
$string['sourcetext'] = 'Source text';
$string['sourcetext_placeholder'] = 'Lecture notes, a syllabus, an article, a manual…';
$string['sourcetoolarge'] = 'The source material is larger than {$a} of text. Split it into smaller courses.';
$string['step_build'] = 'Build your course';
$string['step_content'] = 'Write activities';
$string['step_outline'] = 'Design the outline';
$string['timeout'] = 'Request timeout (seconds)';
$string['timeout_desc'] = 'Maximum wait for a single AI response. A course uses separate requests for planning and writing activities.';
$string['usingmodel'] = 'Uses {$a}';
$string['source_material_heading'] = 'Course content';
$string['source_material_subheading'] = 'Describe the course you want to generate and add any reference materials.';
$string['generation_provider'] = 'AI provider';
$string['default_provider'] = 'default';
$string['selected_model'] = 'Model: {$a}';
$string['sourcetext_hint'] = 'Paste notes, a syllabus or other reference material.';
$string['createdvisible'] = 'The generated course will be visible immediately.';
$string['providerunavailable'] = 'The selected AI provider is not configured. Choose a configured provider or ask your administrator to add its API key.';

// Validation messages returned by the semantic output validator.
$string['validation_course_fullname_empty'] = 'The course name is empty.';
$string['validation_sections_required'] = 'The outline must contain at least one section.';
$string['validation_sections_max'] = 'The outline contains {$a->count} sections; the maximum is {$a->maximum}. Merge related topics.';
$string['validation_section_title_empty'] = '{$a} has an empty title.';
$string['validation_section_modules_empty'] = '{$a} has no learning activities. Add at least one page.';
$string['validation_section_modules_max'] = '{$a->label} contains {$a->count} activities; the maximum is {$a->maximum}.';
$string['validation_module_type_invalid'] = '{$a->label} uses the unsupported activity type "{$a->type}". Allowed types: {$a->types}.';
$string['validation_module_title_empty'] = '{$a} has an empty title.';
$string['validation_module_brief_empty'] = '{$a} has no activity description.';
$string['validation_unknown_module_type'] = 'The activity type "{$a}" is not supported.';
$string['validation_forum_intro_empty'] = 'The discussion introduction is empty.';
$string['validation_page_too_short'] = 'The lesson contains only {$a} characters of text. Write a complete lesson with several paragraphs.';
$string['validation_quiz_min_questions'] = 'The quiz contains {$a->count} questions; at least {$a->minimum} are required.';
$string['validation_question_text_empty'] = '{$a} has no question text.';
$string['validation_question_feedback_empty'] = '{$a} needs feedback explaining the correct answer.';
$string['validation_option_feedback_empty'] = '{$a->label} needs feedback for option {$a->index}.';
$string['validation_question_type_invalid'] = '{$a->label} uses the unsupported question type "{$a->type}". Allowed types: {$a->types}.';
$string['validation_option_text_empty'] = '{$a->label}, option {$a->index}: the option text is empty.';
$string['validation_duplicate_option'] = '{$a->label} contains the duplicate answer option "{$a->option}".';
$string['validation_multichoice_options_count'] = '{$a->label} contains {$a->count} answer options. Multiple-choice questions must have between 3 and 6 options.';
$string['validation_correct_option_count'] = '{$a->label} has {$a->count} correct options; exactly one must be correct.';

// Provider and transport errors.
$string['provider_not_configured'] = 'The selected AI provider requires both an API key and a model.';
$string['provider_no_choices'] = 'The AI provider returned no response choices.';
$string['provider_refusal'] = 'The AI provider declined to complete this request.';
$string['provider_refusal_detail'] = 'The AI provider declined to complete this request: {$a}';
$string['provider_output_truncated'] = 'The response was cut off at the output token limit. Increase the maximum output tokens or request shorter activities.';
$string['provider_empty_response'] = 'The AI provider returned an empty response.';
$string['provider_request_encode_failed'] = 'The request could not be encoded: {$a}';
$string['provider_request_blocked'] = 'The site blocked the request to {$a->url}: {$a->error} Check the site security settings for blocked hosts and allowed ports, and verify the server DNS settings.';
$string['provider_network_error'] = 'A network error occurred while contacting {$a->provider} (cURL {$a->code}): {$a->error}';
$string['provider_http_error'] = '{$a->provider} returned HTTP {$a->status}: {$a->message}';
$string['provider_non_json_response'] = '{$a} returned a response that was not valid JSON.';
$string['provider_invalid_json'] = 'The AI response was not valid JSON: {$a}';
$string['gemini_prompt_blocked'] = 'Google Gemini blocked the prompt: {$a}';
$string['gemini_no_candidates'] = 'Google Gemini did not return any response candidates.';
$string['gemini_finish_reason'] = 'Google Gemini stopped generation: {$a}';

// Client-side request feedback.
$string['js_http_error'] = 'The server returned HTTP {status}.';
$string['job_unavailable'] = 'Course generation progress could not be loaded or saved.';
$string['job_busy'] = 'This course generation is still processing. Wait for the current step before retrying.';
$string['job_changed'] = 'The course generation settings changed during this run. Start a new run.';
$string['job_build_interrupted'] = 'Moodle did not confirm the build. Check the course list before starting another run.';
$string['js_request_failed'] = 'The request could not be completed. Check your connection and try again.';

$string['generation_unexpected_error'] = 'An unexpected error occurred while generating the course. Please try again. If the problem continues, contact your site administrator.';
$string['diag_unexpected_error'] = 'An unexpected error occurred while testing this provider. Check the server logs for details.';

$string['sourceuploadlimits'] = 'Upload no more than 10 files and 25 MB combined per generation request.';
$string['sourcefilelimits'] = 'Each uploaded file must be non-empty and no larger than 10 MB.';
$string['activity_skipped'] = 'Skipped “{$a}” because the AI could not generate valid content.';
$string['analysing_source'] = 'Reading source excerpt {$a->current} of {$a->total}';
$string['course_instructions'] = 'Course instructions';
$string['course_instructions_help'] = 'Optional when source material is supplied. Use this field to tailor the audience, level, scope or language.';
$string['detailed_activity_failed'] = 'The AI could not complete “{$a->title}”. The course was not created. {$a->reason}';
$string['detailed_generation'] = 'Generate an in-depth course';
$string['detailed_generation_help'] = 'Adds deeper explanations, worked examples, and practice.';
$string['detailed_section_failed'] = 'The AI could not plan “{$a->title}”. {$a->reason}';
$string['generated_activities'] = 'Activities generated: {$a}';
$string['instructions_too_large'] = 'Course instructions are larger than {$a}. Move reference material to the source text field or upload it as a file.';
$string['no_generated_activities'] = 'The AI did not produce any usable activities. The course was not created.';
$string['planning_section'] = 'Planning section {$a->current} of {$a->total}';
$string['source_analysis_failed'] = 'The AI could not analyse source excerpt {$a->id}. The course was not created. {$a->reason}';
$string['source_outside_scope'] = 'Source material left out of the course: {$a}';
$string['source_unreadable'] = 'Could not read text from “{$a}”.';

$string['advancedoptions'] = 'Advanced options';
$string['privacy:metadata:projects'] = 'Generated course projects, authoring materials, media and publication status.';
$string['screenlimit'] = 'The requested slide count exceeds the site generation limits.';
$string['generatedlibrary'] = 'My generated courses';
$string['libraryselection'] = 'Draft selection';
$string['libraryselectdraft'] = 'Select draft {$a}';
$string['librarydeletedraft'] = 'Delete draft';
$string['librarydeletedraftnamed'] = 'Delete draft {$a}';
$string['librarydeleteselected'] = 'Delete selected drafts';
$string['libraryconfirmdelete'] = 'Delete these drafts?';
$string['librarydeletepermanent'] = 'This permanently removes the listed drafts and their uploaded media.';
$string['librarydeleted'] = 'Drafts deleted: {$a}';
$string['librarynoselection'] = 'Select at least one available draft.';
$string['librarysearch'] = 'Search by course title';
$string['libraryfrom'] = 'From date';
$string['libraryto'] = 'To date';
$string['libraryclearfilters'] = 'Clear filters';
$string['libraryinvaliddate'] = 'Enter valid dates with the From date on or before the To date.';
$string['librarynomatches'] = 'No courses match your filters.';
$string['librarycreated'] = 'Created';
$string['libraryupdated'] = 'Last saved';
$string['libraryactions'] = 'Actions';
$string['libraryeditcourse'] = 'Edit {$a}';
$string['libraryempty'] = 'Your generated courses will appear here.';
$string['librarystatusdraft'] = 'Draft';
$string['librarystatuspublished'] = 'Published';
$string['activitymode'] = 'Activity generation';
$string['activitymodemixed'] = 'Mixed activities (include SCORM)';
$string['activitymodescorm'] = 'Single SCORM course (full-page)';
$string['scorm_course_section'] = 'Start the course';
$string['scorm_course_outline'] = '{$a->units} units, {$a->lessons} lessons in one package';
$string['scorm_course_lessons'] = 'SCORM lessons generated: {$a}';
$string['activitymodestandard'] = 'Standard (pages, quizzes and forums)';
$string['scorminvalidcontent'] = 'Invalid SCORM content: {$a}';
$string['scorminvalidmode'] = 'Invalid activity generation mode.';
$string['scormnotavailable'] = 'The Moodle SCORM activity is not available.';
$string['scormpackagefailed'] = 'The generated SCORM package could not be created or imported.';
$string['scormrequired'] = 'At least one valid SCORM activity is required for this generation mode.';
$string['scormreview'] = 'Review SCORM content';
$string['scormreview_notes'] = 'Generation notes';
$string['scorm_short_screens'] = 'Review the teaching depth in “{$a->lesson}” on these screens — {$a->screens}.';
$string['scormreview_help'] = 'Click a block in the preview or choose a screen to edit. Your changes appear in the preview as you work.';
$string['scormreview_package'] = 'SCORM activity';
$string['scormreview_screen'] = 'Screen to edit';
$string['scormreview_refresh'] = 'Refresh preview';
$string['scormreview_preview'] = 'SCORM learner preview';
$string['scormreview_create'] = 'Create course';
$string['scormreview_close'] = 'Discard review';
$string['scormreview_creating'] = 'Creating course…';
$string['scormreview_overview'] = 'Overview';
$string['scormreview_title'] = 'Title';
$string['scormreview_intro'] = 'Introduction';
$string['scormreview_body'] = 'Teaching text';
$string['scormreview_prompt'] = 'Activity prompt';
$string['scormreview_reveal'] = 'Activity reveal';
$string['scormreview_check'] = 'Knowledge check {number}';
$string['scormreview_question'] = 'Question';
$string['scormreview_answer'] = 'Answer {number}';
$string['scormreview_feedback'] = 'Feedback for answer {number}';
$string['scormreview_correct'] = 'Correct answer';
$string['scormreview_navigation'] = 'Show learner contents navigation';
$string['scormreview_heading'] = 'Knowledge check title (optional)';
$string['scormreview_headinginvalid'] = 'Keep knowledge check titles within 120 characters.';
$string['scormreview_addcheck'] = 'Add knowledge check';
$string['scormreview_removecheck'] = 'Remove this knowledge check';
$string['scormreview_checklimit'] = 'A lesson can have up to {number} knowledge checks.';
$string['scormreview_checkminimum'] = 'A lesson needs at least {number} knowledge checks.';
$string['scormreview_image'] = 'Teaching image';
$string['scormreview_imagealt'] = 'Image description (required)';
$string['scormreview_imagehelp'] = 'Choose a PNG, JPEG or WebP image up to 1 MB and 4096 pixels per side.';
$string['scormreview_imageremove'] = 'Remove image';
$string['scormreview_imageadded'] = 'An image is attached to this screen.';
$string['scormreview_imageinvalid'] = 'Choose a valid PNG, JPEG or WebP image up to 1 MB and 4096 pixels per side.';
$string['scormreview_imagetotal'] = 'The combined size of teaching images must be 4 MB or less.';
$string['scormreview_completion'] = 'Course completion';
$string['scormreview_certificate'] = 'Include a printable completion certificate';
$string['scormreview_certificate_title'] = 'Certificate title (optional)';
$string['scormreview_certificate_default'] = 'Certificate of Completion';
$string['scormreview_certificate_invalid'] = 'Use a certificate title of up to 120 characters and an on or off setting.';
$string['scormreviewinvalid'] = 'The SCORM edits could not be read. Check the content and try again.';
$string['scormreviewtitleinvalid'] = 'Enter a SCORM title between 1 and 254 characters.';
$string['scormreviewcontentinvalid'] = '{$a->title}: {$a->errors}';
$string['scormreview_changed'] = 'Unsaved changes';
$string['scormreview_discardconfirm'] = 'Discard your changes and close this draft?';
$string['scormreview_editing'] = 'Editing';
$string['scormreview_askai'] = 'Ask AI to rewrite';
$string['scormreview_generate'] = 'Regenerate';
$string['scormreview_cancel'] = 'Cancel';
$string['scormreview_keep'] = 'Keep rewrite';
$string['scormreview_undo'] = 'Undo rewrite';
$string['scormreview_rewrite_prompt'] = 'Describe what you want to change';
$string['scormreview_layout_text'] = 'Screen text';
$string['scormreview_working'] = 'Generating a replacement…';
$string['scormreview_simpler'] = 'Make it simpler';
$string['scormreview_detail'] = 'Add more detail';
$string['scormreview_shorter'] = 'Make it shorter';
$string['scormreview_example'] = 'Add an example';
$string['scormreview_tone'] = 'Use a more conversational tone';
$string['scormreview_earlier'] = 'Move up';
$string['scormreview_later'] = 'Move down';
$string['scormreview_order'] = 'Order and placement';
$string['scormreview_addoption'] = 'Add answer option';
$string['scormreview_removeoption'] = 'Remove last answer option';
$string['scormreview_alignment'] = 'Image alignment';
$string['scormreview_left'] = 'Left';
$string['scormreview_center'] = 'Center';
$string['scormreview_full'] = 'Full width';
$string['scormreview_before'] = 'Above text';
$string['scormreview_after'] = 'Below text';
$string['scormreview_imageplacement'] = 'Enter an image description and choose a supported placement.';
$string['scormreview_rewritefailed'] = 'The AI did not return a valid replacement. Your original content is available.';
$string['scormreview_bold'] = 'Bold selection';
$string['scormreview_bullets'] = 'Make bullet list';
$string['scormreview_rewrite_field'] = 'Ask AI to rewrite {field}';
$string['studio_studio'] = 'Course studio';
$string['studio_save'] = 'Save draft';
$string['studio_preview'] = 'Learner preview';
$string['studio_canvas'] = 'Back to editor';
$string['studio_slides'] = 'Slides';
$string['studio_undo'] = 'Undo';
$string['studio_redo'] = 'Redo';
$string['studio_device'] = 'Preview size';
$string['studio_desktop'] = 'Desktop';
$string['studio_tablet'] = 'Tablet';
$string['studio_mobile'] = 'Mobile';
$string['studio_properties'] = 'Block properties';
$string['studio_hint'] = 'Click text on the page to edit it.';
$string['studio_edit'] = 'Edit text';
$string['studio_selection'] = 'Select a block';
$string['studio_read_only'] = 'Read-only block';
$string['studio_screen'] = 'Screen {n} of {total}';
$string['studio_check'] = 'Knowledge check {n}';
$string['studio_source'] = 'Source reference';
$string['studio_completion'] = 'Course completion';
$string['studio_saved'] = 'Draft saved';
$string['studio_saving'] = 'Saving…';
$string['studio_unsaved'] = 'Unsaved changes';
$string['studio_loading'] = 'Loading visual editor…';
$string['studio_load_failed'] = 'The visual editor could not load. Reload the page to try again.';
$string['studio_overview'] = 'Course overview';
$string['studio_content'] = 'Screen content';
$string['studio_confirm'] = 'Discard this course draft?';
$string['studio_saving_error'] = 'The draft could not be saved.';
$string['studio_title_block'] = 'Screen title';
$string['studio_rewriting'] = 'Rewriting selected text…';
$string['studio_rewritten'] = 'Rewrite applied. Use Undo to restore the original.';
$string['studio_rewrite_error'] = 'The AI could not rewrite the selected text.';
$string['studio_typography'] = 'Typography';
$string['studio_font'] = 'Font family';
$string['studio_theme_font'] = 'Theme default';
$string['studio_font_size'] = 'Font size (px)';
$string['studio_links'] = 'External links';
$string['studio_link_text'] = 'Text to link';
$string['studio_link_url'] = 'External URL';
$string['studio_apply_link'] = 'Apply link';
$string['studio_remove_link'] = 'Remove link';
$string['studio_invalid_format'] = 'Choose a valid font, font size, and external HTTP or HTTPS link.';
$string['studio_invalid_link'] = 'Enter an HTTP or HTTPS URL and text from the selected block.';
$string['studio_link_limit'] = 'This block supports up to 20 links.';
$string['studio_images'] = 'Slide image';
$string['studio_image_file'] = 'Upload image';
$string['studio_image_help'] = 'PNG, JPEG or WebP up to 1 MB.';
$string['studio_image_alt'] = 'Image description';
$string['studio_image_position'] = 'Image position';
$string['studio_image_apply'] = 'Apply image';
$string['studio_image_remove'] = 'Remove image';
$string['studio_image_invalid'] = 'Select a valid image and provide a description.';
$string['studio_image_ready'] = 'Image applied.';
$string['studio_link_help'] = 'Double-click the block and highlight text, or enter the exact text below.';
$string['studio_basic_blocks'] = 'Blocks';
$string['studio_basic_blocks_help'] = 'Drag a block onto the slide or click to add it.';
$string['studio_basic_blocks_unavailable'] = 'Select a slide with editable content to add blocks.';
$string['studio_block_heading_seed'] = 'New heading';
$string['studio_block_callout_seed'] = 'Add a tip or important point.';
$string['studio_block_quote_seed'] = 'Add a quotation.';
$string['studio_block_heading'] = 'Heading';
$string['studio_block_text'] = 'Text';
$string['studio_block_callout'] = 'Callout';
$string['studio_block_quote'] = 'Quote';
$string['studio_block_divider'] = 'Divider';
$string['studio_block_up'] = 'Move block up';
$string['studio_block_down'] = 'Move block down';
$string['studio_block_remove'] = 'Remove block';
$string['studio_block_drop'] = 'Drop a block here';
$string['studio_block_untitled'] = 'Content block';
$string['studio_invalid_blocks'] = 'This screen contains invalid content blocks.';
$string['studio_inline_hint'] = 'Click text to edit';
$string['studio_block_handle'] = 'Drag to move this block';
$string['studio_block_image'] = 'Image';
$string['studio_block_imagetext'] = 'Image + text';
$string['studio_block_columns'] = 'Two columns';
$string['studio_block_accordion'] = 'Accordion';
$string['studio_block_worked'] = 'Worked example';
$string['studio_block_practice'] = 'Guided practice';
$string['studio_block_image_placeholder'] = 'Choose an image or drop an image file here.';
$string['studio_block_image_replace'] = 'Replace image';
$string['studio_block_image_invalid'] = 'Choose a PNG, JPEG or WebP image up to 1 MB and 4096 pixels per side.';
$string['studio_block_media_chosen'] = 'Image selected. Add a description, then apply it.';
$string['studio_block_detail'] = 'Block details';

$string['studio_missing_asset'] = 'This draft image has expired. Reopen the editor and replace the image.';

$string['studio_image_pending'] = 'Reading image…';

$string['studio_image_alt_needed'] = 'Image added. Describe it before creating the course.';

$string['studio_caption'] = 'Caption';

$string['studio_width'] = 'Width (%)';

$string['studio_radius'] = 'Corner radius (px)';

$string['studio_align'] = 'Alignment';

$string['studio_left'] = 'Left';

$string['studio_center'] = 'Center';

$string['studio_full'] = 'Full width';

$string['studio_duplicate'] = 'Duplicate';

$string['studio_copy_style'] = 'Copy style';

$string['studio_paste_style'] = 'Paste style';

$string['studio_image_name'] = 'Course image';

$string['studio_focus'] = 'Full screen';

$string['studio_exit'] = 'Exit full screen';

$string['studio_color'] = 'Text color';

$string['studio_background'] = 'Background color';

$string['studio_bold'] = 'Bold';

$string['studio_italic'] = 'Italic';

$string['studio_underline'] = 'Underline';

$string['studio_keep'] = 'Keep change';

$string['studio_dismiss'] = 'Discard suggestion';

$string['studio_suggestion'] = 'Suggested revision';

$string['studio_simpler'] = 'Simplify';

$string['studio_shorter'] = 'Shorten';

$string['studio_example'] = 'Add an example';

$string['studio_missing_image'] = 'Add an image or remove the empty image block.';

$string['studio_missing_alt'] = 'Add an image description.';

$string['studio_block_spacer'] = 'Spacer';

$string['studio_block_code'] = 'Code snippet';

$string['studio_block_takeaways'] = 'Key takeaways';

$string['studio_block_reflection'] = 'Reflection';

$string['studio_block_steps'] = 'Steps';

$string['studio_block_flip'] = 'Flip card';

$string['studio_block_video'] = 'Video';
$string['studio_video_url'] = 'Video URL';
$string['studio_video_help'] = 'Use a direct HTTPS link to an MP4 or WebM file.';
$string['studio_video_upload'] = 'Upload video';
$string['studio_video_limit'] = 'MP4 or WebM, up to 5 MB per video and 12 MB per draft.';
$string['studio_video_file_invalid'] = 'Choose a playable MP4 or WebM file up to 5 MB.';
$string['studio_video_total'] = 'Uploaded videos can use up to 12 MB per draft.';
$string['studio_video_unavailable'] = 'Video could not load. Check that the URL points directly to a publicly playable MP4 or WebM, or upload a file.';
$string['studio_video_file_unavailable'] = 'Video could not load. Try a different MP4 or WebM file.';
$string['studio_video_loading'] = 'Checking video…';
$string['studio_video_apply'] = 'Apply video';
$string['studio_video_invalid'] = 'Enter a direct HTTPS video URL.';
$string['studio_block_knowledgecheck'] = 'Knowledge check';
$string['studio_quiz_settings'] = 'Question settings';
$string['studio_question_edit_help'] = 'Click the question or an answer to edit it.';
$string['studio_check_help'] = 'Edit the question on the slide. Select the correct answer using the circle beside it.';
$string['studio_answer_label'] = 'Answer';
$string['studio_block_table'] = 'Table';









$string['studio_theme'] = 'Course theme';

$string['studio_clean'] = 'Clean';

$string['studio_corporate'] = 'Corporate';

$string['studio_botanical'] = 'Botanical';

$string['studio_midnight'] = 'Midnight';

$string['studio_settings'] = 'Course settings';

$string['studio_right'] = 'Right';

$string['studio_navigation'] = 'Show learner navigation';
$string['studio_slide_limit'] = 'This lesson has reached its teaching slide limit. Select another lesson or remove a teaching slide.';

$string['studio_certificate'] = 'Completion certificate';



$string['studio_commands'] = 'Find a slide or command';

$string['studio_search'] = 'Find';

$string['studio_slide_menu'] = 'Slide tools';

$string['studio_new_slide'] = 'Add teaching slide';

$string['studio_copy_slide'] = 'Duplicate slide';

$string['studio_delete_slide'] = 'Delete slide';

$string['studio_earlier'] = 'Move earlier';

$string['studio_later'] = 'Move later';

$string['studio_new_title'] = 'New slide';

$string['studio_new_body'] = 'Add your teaching content here.';

$string['studio_answer'] = 'Correct answer';

$string['studio_feedback'] = 'Feedback';

$string['studio_theme_style'] = 'Text style';

$string['studio_ready'] = 'Review course';

$string['studio_publish_ready'] = 'Ready to create';

$string['studio_blank_field'] = 'Complete the empty field.';

$string['studio_ai_pages'] = 'Draft a teaching slide';

$string['studio_ai_question'] = 'Rewrite knowledge check';

$string['studio_block_flip_seed_label'] = 'Front';

$string['studio_download'] = 'Download SCORM';

$string['studio_checklist'] = 'Course readiness';


$string['studio_new_option'] = 'New answer';

$string['studio_new_feedback'] = 'Explain this answer.';

$string['studio_add_option'] = 'Add answer';

$string['studio_remove_option'] = 'Remove answer';

$string['studio_conflict'] = 'A newer version of this draft was saved in another tab. Reopen the draft to load that version.';

$string['studio_add_pages'] = 'Add teaching slides with AI';

$string['studio_describe'] = 'What should these slides teach?';

$string['studio_count'] = 'Number of slides';

$string['studio_generate'] = 'Generate suggestions';

$string['studio_cancel'] = 'Cancel';

$string['studio_generating'] = 'Generating suggestions…';

$string['studio_ready_note'] = 'Review these items before publication. Select an item to open its slide.';

$string['studio_slides_count'] = 'Slides';

$string['studio_command_hint'] = 'Search slides';

$string['studio_no_results'] = 'No matching slides or blocks.';

$string['studio_download_error'] = 'The SCORM package could not be downloaded.';

$string['studio_quiz_invalid'] = 'Choose one correct answer and give each answer distinct text and feedback.';

$string['studio_lock'] = 'Lock';

$string['studio_unlock'] = 'Unlock';

$string['studio_hide_block'] = 'Hide from learners';

$string['studio_show_block'] = 'Show to learners';

$string['studio_block_deleted'] = 'Block removed.';

$string['studio_undo_delete'] = 'Undo removal';

$string['studio_find_replace'] = 'Find and replace';

$string['studio_replace'] = 'Replace';

$string['studio_replace_all'] = 'Replace all';

$string['studio_contrast_issue'] = 'Increase the contrast between the text and its background.';

$string['studio_alt_total'] = 'Images exceed the draft size limit.';

$string['studio_draft_json'] = 'Download draft JSON';

$string['studio_import_json'] = 'Restore draft JSON';

$string['studio_import_invalid'] = 'Choose a CourseTitan draft backup for this course.';

$string['studio_save_first'] = 'Save the draft to create a backup.';

$string['studio_restart'] = 'Restart preview';

$string['studio_highlight'] = 'Highlight';

$string['studio_strike'] = 'Strikethrough';

$string['studio_clear_format'] = 'Clear formatting';

$string['studio_style_limit'] = 'This text field already has 64 styled selections.';

$string['studio_select_words'] = 'Select words on the slide to format them.';

$string['studio_revisions'] = 'Saved versions';

$string['studio_backup'] = 'Draft backup';

$string['studio_backup_error'] = 'This backup belongs to another draft or has invalid content.';

$string['studio_brand'] = 'Brand color';

$string['studio_templates'] = 'Slide template';

$string['studio_comparison'] = 'Comparison';

$string['studio_case_study'] = 'Case study';

$string['studio_summary'] = 'Summary';

$string['studio_topic'] = 'Teaching slide';

$string['studio_scenario'] = 'Scenario';

$string['studio_key_points'] = 'Key points';

$string['studio_design'] = 'Design';

$string['studio_settings_tab'] = 'Settings';

$string['studio_ai_tab'] = 'AI';

$string['studio_copilot'] = 'AI assistant';

$string['studio_rewrite_text'] = 'Rewrite selected text';

$string['studio_describe_change'] = 'Describe a change to this slide';


$string['studio_image_alt_ai'] = 'Suggest description from slide text';

$string['studio_caption_hint'] = 'Suggested image description';

$string['studio_accept'] = 'Accept';

$string['studio_asset_list'] = 'Images on this slide';

$string['studio_resume'] = 'Restart learner preview';

$string['studio_choice'] = 'Multiple choice';

$string['studio_binary'] = 'True or false';

$string['studio_multi'] = 'Select multiple';

$string['studio_fill'] = 'Fill in the blank';

$string['studio_order'] = 'Put in order';

$string['studio_match'] = 'Match pairs';

$string['studio_quiz_kind'] = 'Question type';

$string['studio_points'] = 'Points';

$string['studio_retry'] = 'Allow another attempt';

$string['studio_true_label'] = 'True';

$string['studio_false_label'] = 'False';

$string['studio_partner'] = 'Matching answer';

$string['studio_option_order'] = 'Answer order';

$string['studio_quiz_order_hint'] = 'Put the answers in their correct sequence.';

$string['studio_quiz_fill_hint'] = 'The correct option is the accepted answer. Capitalization is ignored.';

$string['studio_quiz_multi_hint'] = 'Select all correct answers.';

$string['studio_move_option'] = 'Move answer earlier';

$string['studio_block_actions'] = 'Block actions';

$string['studio_table_edit'] = 'Edit table';
$string['studio_table_rows'] = 'Table rows';
$string['studio_table_help'] = 'Put each row on its own line and separate cells with |. The first row contains the headings.';
$string['studio_table_apply'] = 'Apply table changes';

$string['studio_cell_label'] = 'Row {row}, column {col}';

$string['studio_cell_separator'] = 'Use Edit table to add columns with the vertical bar.';

$string['studio_add_label'] = 'Add slide';

$string['studio_ai_label'] = 'Add with AI';

$string['studio_copy_label'] = 'Copy';

$string['studio_delete_label'] = 'Delete';

$string['studio_up_label'] = 'Up';

$string['studio_down_label'] = 'Down';

$string['studio_more_actions'] = 'More course actions';
$string['studio_select_content'] = 'Select content on the slide to edit its properties.';
$string['studio_slide_deleted'] = 'Slide removed.';

$string['studio_empty_image'] = 'No image on this block.';
$string['studio_keep_one_slide'] = 'Keep at least one slide in each SCORM activity.';

$string['studio_export'] = 'Export';
$string['studio_export_zip'] = 'SCORM package (.zip)';
$string['studio_export_story'] = 'Articulate Storyline (.story)';
$string['studio_export_story_help'] = 'Native Storyline project export is unavailable.';
$string['studio_ask_ai'] = 'Ask AI';
$string['studio_ai_generate'] = 'Generate';
$string['studio_ai_placeholder'] = 'Describe what to change. For example, simplify this explanation, add a decision table, or create an interactive knowledge check.';
$string['studio_ai_applies_to'] = 'Applies to: {slide} · {part}';
$string['studio_ai_whole_slide'] = 'Whole slide';
$string['studio_ai_new_badge'] = 'New';
$string['studio_ai_updated_badge'] = 'Updated';
$string['studio_ai_added_one'] = '1 new slide';
$string['studio_ai_added_many'] = '{count} new slides';
$string['studio_ai_added_at'] = 'Added at slide {first} in {group}.';
$string['studio_ai_slide_range'] = 'Added at slides {first}–{last} in {group}.';
$string['studio_ai_slide_item'] = '{number}. {title}';
$string['studio_ai_keep_slide'] = 'Keep slide';
$string['studio_ai_keep_slides'] = 'Keep all slides';
$string['studio_ai_discard_slide'] = 'Discard slide';
$string['studio_ai_discard_slides'] = 'Discard all slides';
$string['studio_ai_slides_kept'] = 'AI slides kept.';
$string['studio_ai_updated'] = 'AI updated this slide';
$string['studio_ai_readonly'] = 'Choose a slide with editable content.';
$string['studio_ai_timeout'] = 'The request timed out. Try again.';
$string['studio_ai_cancelled'] = 'Generation cancelled.';
$string['studio_ai_content_changed'] = 'The slide changed during generation. Try again with its current content.';

$string['studio_ai_insert_where'] = 'Insert slides';
$string['studio_ai_insert_before'] = 'Before the current slide';
$string['studio_ai_insert_after'] = 'After the current slide';
$string['studio_ai_insert_start'] = 'At the start of the lesson';
$string['studio_ai_insert_end'] = 'At the end of the lesson';

$string['generation_brief'] = 'Course brief and source notes';
$string['generation_brief_placeholder'] = 'Describe what learners should learn. Paste any source notes here too.';
$string['generation_brief_help'] = 'Include your audience, goals, and any instructions for AI. Start a “Source:” section on its own line to separate longer notes.';
$string['generation_resources'] = 'Upload files and resources';
$string['generation_scorm_unavailable'] = 'SCORM is unavailable. Choose a Moodle activities course under Advanced options.';

$string['studio_ai_image_provider'] = 'The provider for this draft cannot generate images. Image generation is available with OpenAI and Gemini.';
$string['studio_ai_image_failed'] = 'No usable image was returned. Try a different image description.';
$string['studio_ai_image_missing'] = 'There is no editable image on this slide. Ask AI to add one.';
$string['studio_ai_image_limit'] = 'This slide already has the maximum number of content blocks.';
$string['studio_ai_image_slide'] = 'Images can be added to teaching screens, introductions, and knowledge checks.';
$string['studio_ai_edit_unsupported'] = 'This change is unavailable. Ask AI to edit text, update a knowledge check, or generate an image for the slide.';

$string['studio_ai_quota'] = 'The AI provider reached its request or usage limit. Check your provider quota or try again later.';
