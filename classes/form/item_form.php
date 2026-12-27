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
 * Smart Notice Board: classes/form/item_form.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_smartnoticeboard\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Saisie d'une actualité : on colle le texte, on choisit le sujet, la palette et les dates.
 * Le titre, les boutons de liens et l'image sont détectés automatiquement (voir parser).
 */
class item_form extends \moodleform {

    /** Options de l'éditeur de texte (images insérables / collables). */
    public static function body_options(\context $context): array {
        global $CFG;
        return ['maxfiles' => 10, 'maxbytes' => $CFG->maxbytes, 'subdirs' => 0, 'context' => $context,
            'accepted_types' => ['image', 'web_image']];
    }

    public static function attachment_options(): array {
        global $CFG;
        return [
            'subdirs' => 0,
            'maxfiles' => 5,
            'maxbytes' => $CFG->maxbytes,
            'accepted_types' => ['.pdf', '.ppt', '.pptx', '.pps', '.ppsx', '.doc', '.docx', '.xls', '.xlsx', '.zip'],
        ];
    }

    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'bi', $this->_customdata['bi']);
        $mform->setType('bi', PARAM_INT);
        $mform->addElement('hidden', 'id', $this->_customdata['id']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'palette', \block_smartnoticeboard\palette::AUTO);
        $mform->setType('palette', PARAM_ALPHANUMEXT);

        // 1. Sujet et texte collé.
        $mform->addElement('header', 'hdrcontent', get_string('f_content', 'block_smartnoticeboard'));
        $cats = [];
        foreach (\block_smartnoticeboard\manager::CATEGORIES as $key => $def) {
            $cats[$key] = $def[0] . ' ' . get_string('cat_' . $key, 'block_smartnoticeboard');
        }
        $mform->addElement('select', 'category', get_string('f_category', 'block_smartnoticeboard'), $cats);
        $mform->setDefault('category', 'announcement');
        $mform->addHelpButton('category', 'f_category', 'block_smartnoticeboard');

        $mform->addElement('static', 'pastehelp', '', get_string('f_pastehelp', 'block_smartnoticeboard'));
        $mform->addElement('editor', 'body_editor', get_string('f_body', 'block_smartnoticeboard'), ['rows' => 16],
            self::body_options($this->_customdata['context']));
        $mform->setType('body_editor', PARAM_RAW);

        // Notification : juste sous le texte de l'actualité.
        if (!empty($this->_customdata['notified'])) {
            $mform->addElement('static', 'notifiedinfo', get_string('f_notifyhdr', 'block_smartnoticeboard'),
                get_string('f_notified', 'block_smartnoticeboard', $this->_customdata['who'] ?? ''));
        } else if (!empty($this->_customdata['canNotify'])) {
            $mform->addElement('advcheckbox', 'notify', get_string('f_notifyhdr', 'block_smartnoticeboard'),
                get_string('f_notify', 'block_smartnoticeboard', $this->_customdata['who'] ?? ''));
            $mform->setDefault('notify', 0);
        } else {
            $mform->addElement('static', 'notifyoff', get_string('f_notifyhdr', 'block_smartnoticeboard'),
                get_string('f_notifyoff', 'block_smartnoticeboard'));
        }

        // 2. Palette.
        $mform->addElement('header', 'hdrpalette', get_string('f_palette', 'block_smartnoticeboard'));
        $mform->addElement('static', 'palettepicker', get_string('f_palette', 'block_smartnoticeboard'),
            \block_smartnoticeboard\palette::picker_html());

        // 3. Dates d'affichage.
        $mform->addElement('header', 'hdrdisplay', get_string('f_display', 'block_smartnoticeboard'));
        $mform->addElement('date_selector', 'datestart', get_string('f_datestart', 'block_smartnoticeboard'), ['optional' => false]);
        $mform->setDefault('datestart', usergetmidnight(time()));
        $mform->addElement('date_selector', 'dateend', get_string('f_dateend', 'block_smartnoticeboard'), ['optional' => true]);
        $mform->setDefault('dateend', usergetmidnight(time()) + 30 * DAYSECS);
        $mform->addHelpButton('dateend', 'f_dateend', 'block_smartnoticeboard');

        // 4. Options : fichiers à télécharger.
        $mform->addElement('header', 'hdroptions', get_string('f_options', 'block_smartnoticeboard'));
        $mform->addElement('filemanager', 'attachment', get_string('f_attachment', 'block_smartnoticeboard'), null,
            self::attachment_options());
        $mform->setExpanded('hdroptions', false);

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $text = $data['body_editor']['text'] ?? '';
        if (trim(strip_tags($text)) === '' && stripos($text, '<img') === false) {
            $errors['body_editor'] = get_string('err_empty', 'block_smartnoticeboard');
        }
        if (!empty($data['dateend']) && $data['dateend'] < $data['datestart']) {
            $errors['dateend'] = get_string('err_dates', 'block_smartnoticeboard');
        }
        return $errors;
    }
}
