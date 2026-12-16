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

require_once(__DIR__ . '/../../config.php');

use local_coursetitan\local\generation_checkpoint;

require_login();
$search = trim(optional_param('search', '', PARAM_TEXT));
$from = optional_param('from', '', PARAM_RAW_TRIMMED);
$to = optional_param('to', '', PARAM_RAW_TRIMMED);
$statusfilter = optional_param('status', '', PARAM_ALPHA);
if (!in_array($statusfilter, ['draft', 'published'], true)) {
    $statusfilter = '';
}
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 20;
$timezone = core_date::get_user_timezone_object();
$parse = static function (string $value) use ($timezone): ?DateTimeImmutable {
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
};
$start = $parse($from);
$end = $parse($to);
$invaliddate = ($from !== '' && !$start) || ($to !== '' && !$end) || ($start && $end && $start > $end);
$url = new moodle_url('/local/coursetitan/library.php');
$filters = array_filter(compact('search', 'from', 'to') + ['status' => $statusfilter], static fn($value) => $value !== '');
$filteredurl = new moodle_url($url, $filters);
$returnurl = new moodle_url($filteredurl, $page ? ['page' => $page] : []);
$PAGE->set_url($returnurl);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('admin');
$PAGE->requires->css('/local/coursetitan/styles.css');
$title = get_string('generatedlibrary', 'local_coursetitan');
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->add_header_action(html_writer::link(
    new moodle_url('/local/coursetitan/index.php', ['new' => 1]),
    get_string('generatecourse', 'local_coursetitan'),
    ['class' => 'btn btn-primary']
));
$table = new html_table();
$table->attributes['class'] = 'table table-hover mb-0';
$table->head = [
    html_writer::span(get_string('libraryselection', 'local_coursetitan'), 'visually-hidden sr-only'), get_string('course'), get_string('status'), get_string('librarycreated', 'local_coursetitan'),
    get_string('libraryactions', 'local_coursetitan'),
];
$table->colclasses = ['ct-library-selection', 'ct-library-title', 'text-nowrap', 'text-nowrap', 'text-end text-right'];
$categories = core_course_category::make_categories_list(['local/coursetitan:generate', 'moodle/course:create']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $single = optional_param('delete', 0, PARAM_INT);
    $ids = $single ? [$single] : optional_param_array('draftids', [], PARAM_INT);
    $drafts = array_filter(
        $DB->get_records_list('local_coursetitan_library', 'id', array_unique($ids), '', 'id,userid,categoryid,job,courseid,title'),
        static fn($row) => (int)$row->userid === (int)$USER->id && !$row->courseid && isset($categories[$row->categoryid])
    );
    if (!$drafts) {
        redirect($returnurl, get_string('librarynoselection', 'local_coursetitan'), null, \core\output\notification::NOTIFY_WARNING);
    }
    if (optional_param('confirmdelete', false, PARAM_BOOL)) {
        $deleted = 0;
        foreach ($drafts as $draft) {
            $checkpoint = new generation_checkpoint($draft->job, $USER->id, $draft->categoryid);
            $deleted += (int)$checkpoint->discard_draft();
            unset($checkpoint);
        }
        $message = $deleted ? get_string('librarydeleted', 'local_coursetitan', $deleted)
            : get_string('librarynoselection', 'local_coursetitan');
        $type = $deleted ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING;
        redirect($returnurl, $message, null, $type);
    }

    echo $OUTPUT->header();
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $returnurl->out(false), 'class' => 'card card-body']);
    echo html_writer::tag('h2', get_string('libraryconfirmdelete', 'local_coursetitan'), ['class' => 'h4']);
    echo html_writer::tag('p', get_string('librarydeletepermanent', 'local_coursetitan'));
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirmdelete', 'value' => '1']);
    $titles = [];
    foreach ($drafts as $draft) {
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'draftids[]', 'value' => $draft->id]);
        $titles[] = format_string($draft->title);
    }
    echo html_writer::alist($titles);
    echo html_writer::div(
        html_writer::tag('button', get_string('delete'), ['type' => 'submit', 'class' => 'btn btn-danger']) . ' ' .
        html_writer::link($returnurl, get_string('cancel'), ['class' => 'btn btn-secondary'])
    );
    echo html_writer::end_tag('form');
    echo $OUTPUT->footer();
    exit;
}

// Recover earlier projects for this author while their temporary checkpoints still exist.
foreach (glob(make_temp_directory('local_coursetitan') . '/' . $USER->id . '-*-*.json') ?: [] as $file) {
    if (!preg_match('/^\d+-(\d+)-([a-f0-9]{32})\.json$/', basename($file), $parts) || !isset($categories[$parts[1]])) {
        continue;
    }
    $state = json_decode(file_get_contents($file), true);
    if (empty($state['draft']) && ($state['terminal']['event'] ?? '') !== 'done') {
        continue;
    }
    $checkpoint = new \local_coursetitan\local\generation_checkpoint($parts[2], $USER->id, (int)$parts[1]);
    if (!empty($checkpoint->state['draft'])) {
        \local_coursetitan\scorm\draft_media::retain($checkpoint->state['draft']['mediaitem'] ?? 0);
        $checkpoint->save();
    } else if (($checkpoint->state['terminal']['event'] ?? '') === 'done') {
        $url = new moodle_url($checkpoint->state['terminal']['url']);
        $id = (int)$url->get_param('id');
        if ($id && $DB->record_exists('course', ['id' => $id])) {
            $checkpoint->state['courseid'] = $id;
            $checkpoint->save();
        }
    }
    unset($checkpoint);
}
$projects = $DB->get_records('local_coursetitan_library', ['userid' => $USER->id], 'timemodified DESC',
    'id,job,categoryid,courseid,title,timecreated,timemodified');
$matches = [];
$needle = core_text::strtolower($search);
foreach ($projects as $project) {
    $title = format_string($project->title);
    $plaintext = html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($needle !== '' && !str_contains(core_text::strtolower($plaintext), $needle)) {
        continue;
    }
    $published = (bool)$project->courseid;
    if ($statusfilter !== '' && $statusfilter !== ($published ? 'published' : 'draft')) {
        continue;
    }
    $studio = isset($categories[$project->categoryid]);
    $created = (int)$project->timecreated;
    if ($published) {
        $course = $DB->get_record('course', ['id' => $project->courseid], 'id,timecreated');
        if (!$course) {
            continue;
        }
        $created = $created ?: (int)$course->timecreated;
        $context = context_course::instance($project->courseid);
        if (!has_capability('moodle/course:manageactivities', $context)) {
            continue;
        }
    } else if (!$studio) {
        continue;
    }
    $timestamp = $created ?: (int)$project->timemodified;
    if (!$invaliddate && (($start && $timestamp < $start->getTimestamp())
            || ($end && $timestamp >= $end->modify('+1 day')->getTimestamp()))) {
        continue;
    }
    $matches[] = compact('project', 'title', 'plaintext', 'published', 'studio', 'created', 'timestamp');
}
$total = count($matches);
$page = min($page, max(0, (int)ceil($total / $perpage) - 1));
$returnurl = new moodle_url($filteredurl, $page ? ['page' => $page] : []);
$hasdrafts = false;
foreach (array_slice($matches, $page * $perpage, $perpage) as $match) {
    ['project' => $project, 'title' => $title, 'plaintext' => $plaintext, 'published' => $published,
        'studio' => $studio, 'created' => $created, 'timestamp' => $timestamp] = $match;
    if ($published && $studio) {
        $state = json_decode($DB->get_field('local_coursetitan_library', 'state', ['id' => $project->id]), true);
        $studio = isset($state['cmid']);
    }
    $editurl = $studio ? new moodle_url('/local/coursetitan/index.php', ['category' => $project->categoryid, 'job' => $project->job])
        : new moodle_url('/course/view.php', ['id' => $project->courseid, 'edit' => 1, 'sesskey' => sesskey()]);
    $status = get_string($published ? 'librarystatuspublished' : 'librarystatusdraft', 'local_coursetitan');
    $date = html_writer::tag('time', userdate($timestamp, get_string('strftimedatetime', 'langconfig')),
        ['datetime' => gmdate(DATE_ATOM, $timestamp)]);
    if (!$created) {
        $date .= html_writer::div(get_string('libraryupdated', 'local_coursetitan'), 'small text-muted');
    }
    $badge = $published ? 'badge-success bg-success text-white' : 'badge-light bg-light text-body border';
    $selection = '';
    $delete = '';
    if (!$published) {
        $hasdrafts = true;
        $selection = html_writer::empty_tag('input', [
            'type' => 'checkbox', 'name' => 'draftids[]', 'value' => $project->id,
            'aria-label' => get_string('libraryselectdraft', 'local_coursetitan', $plaintext),
        ]);
        $delete = ' ' . html_writer::tag('button', get_string('librarydeletedraft', 'local_coursetitan'), [
            'type' => 'submit', 'name' => 'delete', 'value' => $project->id, 'class' => 'btn btn-outline-danger btn-sm',
            'aria-label' => get_string('librarydeletedraftnamed', 'local_coursetitan', $plaintext),
        ]);
    }
    $table->data[] = [
        $selection,
        html_writer::span($title, 'fw-semibold font-weight-bold'),
        html_writer::span($status, 'badge rounded-pill badge-pill px-3 py-2 ' . $badge),
        $date,
        html_writer::link($editurl, get_string('edit'), [
            'class' => 'btn btn-outline-primary btn-sm',
            'aria-label' => get_string('libraryeditcourse', 'local_coursetitan', $plaintext),
        ]) . $delete,
    ];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_coursetitan/library_filters', [
    'url' => $url->out(false), 'search' => $search, 'from' => $from, 'to' => $to,
    'filtered' => (bool)$filters, 'draft' => $statusfilter === 'draft', 'published' => $statusfilter === 'published',
]);
if ($invaliddate) {
    echo $OUTPUT->notification(get_string('libraryinvaliddate', 'local_coursetitan'), 'warning');
}
if ($table->data) {
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $returnurl->out(false)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::div(html_writer::div(html_writer::table($table), 'table-responsive'), 'ct-library card shadow-sm');
    if ($hasdrafts) {
        echo html_writer::div(html_writer::tag('button', get_string('librarydeleteselected', 'local_coursetitan'),
            ['type' => 'submit', 'class' => 'btn btn-outline-danger btn-sm']), 'd-flex justify-content-end mt-3');
    }
    echo html_writer::end_tag('form');
    if ($total > $perpage) {
        echo $OUTPUT->paging_bar($total, $page, $perpage, $filteredurl);
    }
} else {
    $key = $filters ? 'librarynomatches' : 'libraryempty';
    echo $OUTPUT->notification(get_string($key, 'local_coursetitan'), 'info');
}
echo $OUTPUT->footer();
