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
 * Smart Notice Board: classes/hook_callbacks.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_smartnoticeboard;

defined('MOODLE_INTERNAL') || die();

/**
 * Crochets de rendu (Moodle 4.4 et plus).
 *
 * @package    block_smartnoticeboard
 */
class hook_callbacks {

    /** Ajoute le tableau d'affichage à la page « Mes cours » des enseignants. */
    public static function before_top_of_body(\core\hook\output\before_standard_top_of_body_html_generation $hook): void {
        $html = manager::mycourses_html();
        if ($html !== '') {
            $hook->add_html($html);
        }
    }
}
