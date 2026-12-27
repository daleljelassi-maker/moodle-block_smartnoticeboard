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
 * Smart Notice Board: edit.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use block_smartnoticeboard\manager;
use block_smartnoticeboard\palette;
use block_smartnoticeboard\parser;
use block_smartnoticeboard\form\item_form;

$bi = required_param('bi', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);

[$context, $course] = block_smartnoticeboard_get_context($bi);
require_login($course);
require_capability('block/smartnoticeboard:manage', $context);

$manageurl = new moodle_url('/blocks/smartnoticeboard/manage.php', ['bi' => $bi]);
$PAGE->set_url('/blocks/smartnoticeboard/edit.php', ['bi' => $bi, 'id' => $id]);
$PAGE->set_title(get_string($id ? 'editnews' : 'addnews', 'block_smartnoticeboard'));
$PAGE->set_heading($course->fullname);
$PAGE->set_pagelayout('standard');

$instance = $DB->get_record('block_instances', ['id' => $bi], '*', MUST_EXIST);
$config = manager::instance_config($instance);

$item = $id ? $DB->get_record('block_smartnoticeboard_item', ['id' => $id, 'blockinstanceid' => $bi], '*', MUST_EXIST) : null;

$form = new item_form($PAGE->url, ['bi' => $bi, 'id' => $id, 'context' => $context,
    'notified' => $item && !empty($item->forumdiscussionid), 'canNotify' => manager::notify_ready($config), 'who' => manager::audience_word($config)]);

if ($form->is_cancelled()) {
    redirect($manageurl);
}

if ($data = $form->get_data()) {
    $now = time();
    $rec = new stdClass();
    $rec->blockinstanceid = $bi;
    $rec->category = array_key_exists($data->category, manager::CATEGORIES) ? $data->category : 'information';
    // Palette : valeur du champ caché ; à défaut (ou si le formulaire ne la renvoie pas), valeur postée brute.
    $palettekey = !empty($data->palette) ? $data->palette : optional_param('palette', palette::AUTO, PARAM_ALPHANUMEXT);
    $rec->palette = palette::valid($palettekey);
    $rec->bodyformat = FORMAT_HTML;
    $rec->datestart = (int) $data->datestart;
    // Fin d'affichage inclusive : la journée choisie est affichée en entier.
    $rec->dateend = empty($data->dateend) ? 0 : (int) $data->dateend + DAYSECS - 1;
    $rec->timemodified = $now;
    if ($item) {
        $rec->id = $item->id;
        $rec->title = $item->title;
        $DB->update_record('block_smartnoticeboard_item', $rec);
        $itemid = $item->id;
    } else {
        $rec->title = '-';
        $rec->visible = 1;
        $rec->timecreated = $now;
        $itemid = $DB->insert_record('block_smartnoticeboard_item', $rec);
    }

    // Texte collé : enregistre les images insérées, puis déduit le titre (première ligne).
    $data = file_postupdate_standard_editor($data, 'body', item_form::body_options($context),
        $context, 'block_smartnoticeboard', 'body', $itemid);
    $title = parser::title_of((string) $data->body);
    if ($title === '') {
        $title = get_string('cat_' . $rec->category, 'block_smartnoticeboard');
    }
    $DB->update_record('block_smartnoticeboard_item', (object) ['id' => $itemid, 'body' => $data->body,
        'bodyformat' => FORMAT_HTML, 'title' => core_text::substr($title, 0, 255)]);

    file_save_draft_area_files($data->attachment, $context->id, 'block_smartnoticeboard', 'attachment', $itemid,
        item_form::attachment_options());

    $msg = get_string('saved', 'block_smartnoticeboard');
    $type = \core\output\notification::NOTIFY_SUCCESS;
    if (!empty($data->notify) && !($item && $item->forumdiscussionid) && manager::notify_ready($config)) {
        try {
            $did = manager::notify_forum($DB->get_record('block_smartnoticeboard_item', ['id' => $itemid], '*', MUST_EXIST), $context, $course, $config);
            $DB->set_field('block_smartnoticeboard_item', 'forumdiscussionid', $did, ['id' => $itemid]);
            $msg .= ' ' . get_string('notified', 'block_smartnoticeboard', ucfirst(manager::audience_word($config)));
        } catch (\Throwable $e) {
            $msg .= ' ' . get_string('notifyfailed', 'block_smartnoticeboard', $e->getMessage());
            $type = \core\output\notification::NOTIFY_WARNING;
        }
    }
    redirect($manageurl, $msg, null, $type);
}

// Préremplissage.
$toform = new stdClass();
if ($item) {
    $toform = clone $item;
    $toform->palette = palette::valid($item->palette ?? palette::AUTO);
}
$toform->bi = $bi;
$toform->id = $id;

$draftatt = file_get_submitted_draft_itemid('attachment');
file_prepare_draft_area($draftatt, $context->id, 'block_smartnoticeboard', 'attachment', $id ?: null,
    item_form::attachment_options());
$toform->attachment = $draftatt;

if (!isset($toform->body)) {
    $toform->body = '';
    $toform->bodyformat = FORMAT_HTML;
}
$toform = file_prepare_standard_editor($toform, 'body', item_form::body_options($context),
    $context, 'block_smartnoticeboard', 'body', $id ?: null);
$form->set_data($toform);

$PAGE->requires->js_call_amd('block_smartnoticeboard/palette', 'init');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string($id ? 'editnews' : 'addnews', 'block_smartnoticeboard'));
$form->display();
echo $OUTPUT->footer();
