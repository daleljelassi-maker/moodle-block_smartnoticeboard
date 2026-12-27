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
 * Smart Notice Board: manage.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use block_smartnoticeboard\manager;
use block_smartnoticeboard\palette;

$bi = required_param('bi', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

[$context, $course] = block_smartnoticeboard_get_context($bi);
require_login($course);
require_capability('block/smartnoticeboard:manage', $context);

$url = new moodle_url('/blocks/smartnoticeboard/manage.php', ['bi' => $bi]);
$PAGE->set_url($url);
$PAGE->set_title(get_string('managenews', 'block_smartnoticeboard'));
$PAGE->set_heading($course->fullname);
$PAGE->set_pagelayout('standard');

$instance = $DB->get_record('block_instances', ['id' => $bi], '*', MUST_EXIST);
$config = manager::instance_config($instance);

if ($action !== '' && $id) {
    require_sesskey();
    $item = $DB->get_record('block_smartnoticeboard_item', ['id' => $id, 'blockinstanceid' => $bi], '*', MUST_EXIST);
    $now = time();
    $done = false;

    switch ($action) {
        case 'hide':
            $DB->update_record('block_smartnoticeboard_item', (object) ['id' => $id, 'visible' => 0, 'timemodified' => $now]);
            $done = true;
            break;
        case 'show':
            $DB->update_record('block_smartnoticeboard_item', (object) ['id' => $id, 'visible' => 1, 'timemodified' => $now]);
            $done = true;
            break;
        case 'extend':
            // Réactive une actualité terminée : +30 jours à partir d'aujourd'hui.
            $DB->update_record('block_smartnoticeboard_item', (object) ['id' => $id, 'visible' => 1,
                'dateend' => max($now, (int) $item->dateend) + 30 * DAYSECS, 'timemodified' => $now]);
            $done = true;
            break;
        case 'permanent':
            $DB->update_record('block_smartnoticeboard_item', (object) ['id' => $id, 'visible' => 1, 'dateend' => 0,
                'timemodified' => $now]);
            $done = true;
            break;
        case 'notify':
            if ($item->forumdiscussionid || !manager::notify_ready($config)) {
                break;
            }
            if ($confirm) {
                try {
                    $did = manager::notify_forum($item, $context, $course, $config);
                    $DB->set_field('block_smartnoticeboard_item', 'forumdiscussionid', $did, ['id' => $id]);
                    redirect($url, get_string('notified', 'block_smartnoticeboard', ucfirst(manager::audience_word($config))), null, \core\output\notification::NOTIFY_SUCCESS);
                } catch (\Throwable $e) {
                    redirect($url, get_string('notifyfailed', 'block_smartnoticeboard', $e->getMessage()), null,
                        \core\output\notification::NOTIFY_ERROR);
                }
            } else {
                echo $OUTPUT->header();
                echo $OUTPUT->confirm(get_string('confirmnotify', 'block_smartnoticeboard', (object) ['title' => s($item->title), 'who' => manager::audience_word($config)]),
                    new moodle_url($url, ['action' => 'notify', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]), $url);
                echo $OUTPUT->footer();
                exit;
            }
            break;
        case 'delete':
            if ($confirm) {
                manager::delete_item($item, $context);
                $done = true;
            } else {
                echo $OUTPUT->header();
                echo $OUTPUT->confirm(get_string('confirmdelete', 'block_smartnoticeboard', s($item->title)),
                    new moodle_url($url, ['action' => 'delete', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]), $url);
                echo $OUTPUT->footer();
                exit;
            }
            break;
    }
    if ($done) {
        redirect($url, get_string('saved', 'block_smartnoticeboard'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managenews', 'block_smartnoticeboard'));

echo html_writer::div(
    html_writer::link(new moodle_url('/blocks/smartnoticeboard/edit.php', ['bi' => $bi]),
        get_string('addnews', 'block_smartnoticeboard'), ['class' => 'btn btn-primary me-2 mr-2']) .
    html_writer::link(new moodle_url('/course/view.php', ['id' => $course->id]),
        get_string('backtocourse', 'block_smartnoticeboard'), ['class' => 'btn btn-secondary']),
    'mb-3');

$items = manager::get_all($bi);
if (!$items) {
    echo $OUTPUT->notification(get_string('noitems', 'block_smartnoticeboard'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

$badges = ['active' => 'success', 'scheduled' => 'info', 'expired' => 'secondary', 'hidden' => 'warning'];
$fmt = get_string('strftimedate', 'langconfig');
$sk = sesskey();
$link = function (string $act, int $itemid, string $label, string $class = 'btn-outline-secondary') use ($url, $sk) {
    return html_writer::link(new moodle_url($url, ['action' => $act, 'id' => $itemid, 'sesskey' => $sk]),
        $label, ['class' => "btn btn-sm $class me-1 mr-1 mb-1"]);
};

// Chaque actualité telle qu'elle apparaît sur le tableau, avec son statut, ses dates et ses actions.
foreach ($items as $i) {
    $st = manager::status($i);
    $actions = html_writer::link(new moodle_url('/blocks/smartnoticeboard/edit.php', ['bi' => $bi, 'id' => $i->id]),
        get_string('edit'), ['class' => 'btn btn-sm btn-outline-primary me-1 mr-1 mb-1']);
    if ($st === 'expired') {
        $actions .= $link('extend', $i->id, get_string('act_extend', 'block_smartnoticeboard'), 'btn-outline-success');
        $actions .= $link('permanent', $i->id, get_string('act_permanent', 'block_smartnoticeboard'));
    } else if ($st === 'hidden') {
        $actions .= $link('show', $i->id, get_string('act_show', 'block_smartnoticeboard'), 'btn-outline-success');
    } else {
        $actions .= $link('hide', $i->id, get_string('act_hide', 'block_smartnoticeboard'));
    }
    if (!$i->forumdiscussionid && manager::notify_ready($config)) {
        $actions .= $link('notify', $i->id, get_string('act_notify', 'block_smartnoticeboard'), 'btn-outline-primary');
    }
    $actions .= $link('delete', $i->id, get_string('act_delete', 'block_smartnoticeboard'), 'btn-outline-danger');

    $period = $i->dateend
        ? get_string('displayperiod', 'block_smartnoticeboard', ['from' => userdate($i->datestart, $fmt), 'to' => userdate($i->dateend, $fmt)])
        : get_string('displayfrom', 'block_smartnoticeboard', userdate($i->datestart, $fmt));
    $head = html_writer::span(get_string('status_' . $st, 'block_smartnoticeboard'), 'badge badge-' . $badges[$st] . ' bg-' . $badges[$st] . ' me-2 mr-2') .
        html_writer::span(s($period), 'text-muted') .
        ($i->forumdiscussionid ? html_writer::span(' · ✉ ' . get_string('notifiedshort', 'block_smartnoticeboard'), 'text-muted') : '');

    $classes = 'snb-manage-item mb-4' . ($st === 'active' ? '' : ' snb-is-off');
    echo html_writer::div(
        html_writer::div($head, 'mb-2') .
        manager::render_single($i, $config, $context) .
        html_writer::div($actions, 'mt-2'),
        $classes);
}
echo $OUTPUT->footer();
