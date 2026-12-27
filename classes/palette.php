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
 * Smart Notice Board: classes/palette.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_smartnoticeboard;

defined('MOODLE_INTERNAL') || die();

/**
 * Palettes de couleurs d'une actualité (une palette par actualité).
 *
 * Chaque palette donne : fond de la carte (bg), couleur du texte (ink), couleur d'accent
 * du titre, de l'étiquette et du bouton (acc), fond du panneau latéral (side), couleur
 * du texte du panneau (sidetxt) et couleur du texte des boutons (btntxt).
 * Les contrastes sont vérifiés (texte ≥ 4,5:1).
 *
 * @package    block_smartnoticeboard
 */
class palette {

    /** Palette par défaut : couleur du sujet de l'actualité sur fond blanc. */
    const AUTO = 'auto';

    /** @var array clé => [bg, ink, acc, side, sidetxt, btntxt] */
    const ALL = [
        // Light.
        'ocean'     => ['#ffffff', '#1f2430', '#1d4ed8', '#1d4ed8', '#ffffff', '#ffffff'],
        'red'       => ['#ffffff', '#1f2430', '#b91c1c', '#b91c1c', '#ffffff', '#ffffff'],
        'sky'       => ['#eaf5fc', '#17313f', '#0a6ebd', '#0a6ebd', '#ffffff', '#ffffff'],
        'turquoise' => ['#e7f6f5', '#133533', '#0b7a77', '#0b7a77', '#ffffff', '#ffffff'],
        'green'     => ['#edf7ee', '#17331d', '#2b7a3e', '#2b7a3e', '#ffffff', '#ffffff'],
        'gold'      => ['#fff8dc', '#3a2d00', '#8a5d00', '#ffc400', '#3a2d00', '#ffffff'],
        'orange'    => ['#fff1e6', '#3d1d0b', '#c2410c', '#c2410c', '#ffffff', '#ffffff'],
        'pink'      => ['#fdeef4', '#3d1024', '#b3124f', '#b3124f', '#ffffff', '#ffffff'],
        'violet'    => ['#f3eefd', '#24164d', '#5b34c9', '#5b34c9', '#ffffff', '#ffffff'],
        'pearl'     => ['#f3f5f6', '#1f2430', '#37474f', '#37474f', '#ffffff', '#ffffff'],
        // Dark.
        'midnight'  => ['#1e1b4b', '#ffffff', '#ffc400', '#12102f', '#ffffff', '#1b1500'],
        'burgundy'  => ['#7f1d35', '#ffffff', '#ffffff', '#5a1426', '#ffffff', '#7f1d35'],
        'emerald'   => ['#0f5132', '#ffffff', '#b7f5cf', '#093a24', '#ffffff', '#093a24'],
        'slate'     => ['#263238', '#ffffff', '#7fd4ff', '#1b2428', '#ffffff', '#10222c'],
        'plum'      => ['#3b1f7a', '#ffffff', '#d6c2ff', '#2a1556', '#ffffff', '#2a1556'],
        'copper'    => ['#5a2a0c', '#ffffff', '#ffc999', '#401d07', '#ffffff', '#401d07'],
    ];

    /** @return string[] Clés des palettes, « auto » en premier. */
    public static function keys(): array {
        return array_merge([self::AUTO], array_keys(self::ALL));
    }

    public static function valid(?string $key): string {
        return ($key === self::AUTO || isset(self::ALL[(string) $key])) ? (string) $key : self::AUTO;
    }

    /**
     * Couleurs d'une palette.
     *
     * @param string $key Clé de palette.
     * @param string $catcolor Couleur du sujet (utilisée par la palette « auto »).
     * @return array ['bg','ink','acc','side','sidetxt','btntxt']
     */
    public static function colors(string $key, string $catcolor = '#00698f'): array {
        $key = self::valid($key);
        if ($key === self::AUTO) {
            return ['bg' => '#ffffff', 'ink' => '#1f2430', 'acc' => $catcolor, 'side' => $catcolor,
                'sidetxt' => '#ffffff', 'btntxt' => '#ffffff'];
        }
        return array_combine(['bg', 'ink', 'acc', 'side', 'sidetxt', 'btntxt'], self::ALL[$key]);
    }

    /** Variables CSS d'une palette, à poser en style sur l'actualité. */
    public static function css_vars(string $key, string $catcolor = '#00698f'): string {
        $c = self::colors($key, $catcolor);
        return "--acc:{$c['acc']};--pbg:{$c['bg']};--pink:{$c['ink']};--pside:{$c['side']};" .
            "--psidetxt:{$c['sidetxt']};--pbtntxt:{$c['btntxt']};";
    }

    /**
     * Sélecteur visuel de palettes (boutons) pour le formulaire de saisie.
     * Le choix est recopié dans le champ caché « palette » (voir picker_js()).
     */
    public static function picker_html(): string {
        $html = '<div class="snb-pick" role="radiogroup" aria-label="' . s(get_string('f_palette', 'block_smartnoticeboard')) . '">';
        foreach (self::keys() as $k) {
            if ($k === self::AUTO) {
                $style = '--sb:#ffffff;--sl:#1f2430;--sa:linear-gradient(90deg,#0a6ebd,#2b7a3e,#c2185b,#6a3fc2);--ss:linear-gradient(180deg,#0a6ebd,#c2185b);';
            } else {
                $c = self::colors($k);
                $style = "--sb:{$c['bg']};--sa:{$c['acc']};--ss:{$c['side']};--sl:{$c['ink']};";
            }
            $name = get_string('pal_' . $k, 'block_smartnoticeboard');
            $html .= '<button type="button" class="snb-swb" role="radio" aria-checked="false" data-palette="' . $k .
                '" style="' . $style . '"><span class="snb-sw"><span class="snb-sw-main"><i class="snb-sw-t"></i>' .
                '<i class="snb-sw-l"></i><i class="snb-sw-l snb-sw-s"></i><i class="snb-sw-b"></i></span>' .
                '<span class="snb-sw-side"></span></span><span class="snb-swn">' . s($name) . '</span></button>';
        }
        return $html . '</div>';
    }
}
