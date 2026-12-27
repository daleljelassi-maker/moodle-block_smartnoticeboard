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
 * Smart Notice Board: block_smartnoticeboard.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Block class.
 *
 * @package    block_smartnoticeboard
 */
class block_smartnoticeboard extends block_base {

    public function init() {
        $this->title = get_string('defaulttitle', 'block_smartnoticeboard');
    }

    public function specialization() {
        if (!empty($this->config->title)) {
            $this->title = format_string($this->config->title);
        }
    }

    public function hide_header() {
        return !empty($this->config->hidetitle);
    }

    public function applicable_formats() {
        return ['site' => true, 'course-view' => true, 'my' => true];
    }

    public function instance_allow_multiple() {
        return true;
    }

    public function has_config() {
        return true;
    }

    public function get_content() {
        global $PAGE;

        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        $canmanage = has_capability('block/smartnoticeboard:manage', $this->context);
        $items = \block_smartnoticeboard\manager::get_active($this->instance->id);
        $config = $this->config ?? new stdClass();

        $html = '';
        if ($items) {
            $html .= \block_smartnoticeboard\manager::render_board($items, $config, $this->context);
            $PAGE->requires->js_call_amd('block_smartnoticeboard/carousel', 'init');
        } else if ($canmanage) {
            $html .= html_writer::div(get_string('noactive', 'block_smartnoticeboard'), 'alert alert-info');
        }

        if ($canmanage) {
            $manage = new moodle_url('/blocks/smartnoticeboard/manage.php', ['bi' => $this->instance->id]);
            $add = new moodle_url('/blocks/smartnoticeboard/edit.php', ['bi' => $this->instance->id]);
            $html .= html_writer::div(
                html_writer::link($add, get_string('addnews', 'block_smartnoticeboard'), ['class' => 'btn btn-primary btn-sm me-2 mr-2']) .
                html_writer::link($manage, get_string('managenews', 'block_smartnoticeboard'), ['class' => 'btn btn-secondary btn-sm']),
                'snb-admin mt-2');
        }

        $this->content->text = $html;
        return $this->content;
    }

    public function instance_delete() {
        \block_smartnoticeboard\manager::delete_instance_items($this->instance->id);
        return true;
    }
}
