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
 * Library callbacks.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Returns the block context and the course of a block instance.
 *
 * @param int $bi Block instance id.
 * @return array [context_block, stdClass course]
 */
function block_smartnoticeboard_get_context(int $bi): array {
    global $DB;
    $DB->get_record('block_instances', ['id' => $bi, 'blockname' => 'smartnoticeboard'], 'id', MUST_EXIST);
    $context = context_block::instance($bi);
    $coursectx = $context->get_course_context(false);
    $course = $coursectx ? get_course($coursectx->instanceid) : get_site();
    return [$context, $course];
}

/**
 * Serves the pictures and attached files of the news items.
 *
 * @param stdClass $course Course.
 * @param stdClass $bi Block instance record.
 * @param context $context Context.
 * @param string $filearea File area.
 * @param array $args Path arguments.
 * @param bool $forcedownload Force download.
 * @param array $options Send options.
 * @return bool False when the file cannot be served.
 */
function block_smartnoticeboard_pluginfile($course, $bi, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;
    if ($context->contextlevel != CONTEXT_BLOCK || !in_array($filearea, \block_smartnoticeboard\manager::AREAS)) {
        return false;
    }
    require_login();
    if (isguestuser() || !\block_smartnoticeboard\manager::can_view($context)) {
        return false;
    }

    $itemid = (int) array_shift($args);
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $item = $DB->get_record('block_smartnoticeboard_item', ['id' => $itemid, 'blockinstanceid' => $context->instanceid]);
    if (!$item) {
        return false;
    }
    if (\block_smartnoticeboard\manager::status($item) !== 'active' && !has_capability('block/smartnoticeboard:manage', $context)) {
        return false;
    }

    $file = get_file_storage()->get_file($context->id, 'block_smartnoticeboard', $filearea, $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, 0, 0, $forcedownload, $options);
}
