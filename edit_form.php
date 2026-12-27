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
 * Smart Notice Board: edit_form.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Réglages de l'instance : titre, rythme du carrousel et palette de la plateforme.
 */
class block_smartnoticeboard_edit_form extends block_edit_form {

    protected function specific_definition($mform) {
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        $mform->addElement('text', 'config_title', get_string('cfg_title', 'block_smartnoticeboard'));
        $mform->setType('config_title', PARAM_TEXT);
        $mform->setDefault('config_title', get_string('defaulttitle', 'block_smartnoticeboard'));

        $mform->addElement('advcheckbox', 'config_hidetitle', get_string('cfg_hidetitle', 'block_smartnoticeboard'));
        $mform->setDefault('config_hidetitle', 0);

        $mform->addElement('advcheckbox', 'config_onmycourses', get_string('cfg_onmycourses', 'block_smartnoticeboard'));
        $mform->setDefault('config_onmycourses', 0);
        $mform->addHelpButton('config_onmycourses', 'cfg_onmycourses', 'block_smartnoticeboard');

        $mform->addElement('select', 'config_audience', get_string('cfg_audience', 'block_smartnoticeboard'), [
            'teachers' => get_string('aud_teachers', 'block_smartnoticeboard'),
            'students' => get_string('aud_students', 'block_smartnoticeboard'),
            'all' => get_string('aud_all', 'block_smartnoticeboard'),
        ]);
        $mform->setDefault('config_audience', 'teachers');
        $mform->addHelpButton('config_audience', 'cfg_audience', 'block_smartnoticeboard');
        $mform->hideIf('config_audience', 'config_onmycourses', 'notchecked');

        $mform->addElement('text', 'config_forumcmid', get_string('cfg_forumcmid', 'block_smartnoticeboard'), ['size' => 8]);
        $mform->setType('config_forumcmid', PARAM_INT);
        $mform->addHelpButton('config_forumcmid', 'cfg_forumcmid', 'block_smartnoticeboard');

        $mform->addElement('text', 'config_interval', get_string('cfg_interval', 'block_smartnoticeboard'), ['size' => 4]);
        $mform->setType('config_interval', PARAM_INT);
        $mform->setDefault('config_interval', 8);

        $mform->addElement('text', 'config_color1', get_string('cfg_color1', 'block_smartnoticeboard'), ['size' => 10]);
        $mform->setType('config_color1', PARAM_TEXT);
        $mform->setDefault('config_color1', '#312e81');
        $mform->addHelpButton('config_color1', 'cfg_color1', 'block_smartnoticeboard');

        $mform->addElement('text', 'config_color2', get_string('cfg_color2', 'block_smartnoticeboard'), ['size' => 10]);
        $mform->setType('config_color2', PARAM_TEXT);
        $mform->setDefault('config_color2', '#f59e0b');
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (['config_color1', 'config_color2'] as $f) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', trim($data[$f] ?? ''))) {
                $errors[$f] = get_string('err_color', 'block_smartnoticeboard');
            }
        }
        $forum = (int) ($data['config_forumcmid'] ?? 0);
        if ($forum < 0) {
            $errors['config_forumcmid'] = get_string('err_forum', 'block_smartnoticeboard');
        }
        $interval = (int) ($data['config_interval'] ?? 8);
        if ($interval < 3 || $interval > 30) {
            $errors['config_interval'] = get_string('err_interval', 'block_smartnoticeboard');
        }
        return $errors;
    }
}
