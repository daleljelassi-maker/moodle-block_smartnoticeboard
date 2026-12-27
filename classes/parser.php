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
 * Smart Notice Board: classes/parser.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_smartnoticeboard;

defined('MOODLE_INTERNAL') || die();

/**
 * Analyse le texte collé dans l'éditeur et en tire : le titre, les boutons de liens,
 * les images et le texte restant. Les libellés par défaut des boutons viennent des fichiers de langue.
 *
 * Règles :
 *  - le titre est la première ligne (ou le premier titre) du texte collé ;
 *  - un lien seul sur sa ligne, ou précédé d'un libellé (« Inscription : https://… »),
 *    devient un bouton ; une adresse nue dans une phrase devient un bouton et disparaît de la phrase ;
 *    un lien à texte descriptif au milieu d'une phrase reste dans le texte ;
 *  - la première image devient l'image de la carte, les suivantes restent dans le texte.
 *
 * @package    block_smartnoticeboard
 */
class parser {

    /** Nombre maximal de boutons générés. */
    const MAXBUTTONS = 4;

    /** Longueur maximale d'un titre. */
    const MAXTITLE = 150;

    /** Balises « bloc » dans lesquelles on cherche titre et liens. */
    const BLOCKS = ['p', 'div', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'td', 'th'];

    /**
     * @param string $html Contenu HTML de l'éditeur.
     * @return array ['title' => string, 'body' => string, 'buttons' => [[label, url], …], 'images' => [[src, alt], …]]
     */
    public static function parse(string $html): array {
        $result = ['title' => '', 'body' => '', 'buttons' => [], 'images' => []];
        $html = trim($html);
        if ($html === '') {
            return $result;
        }

        $doc = self::load($html);
        $root = $doc->getElementById('snb-root');
        if (!$root) {
            return $result;
        }
        $xp = new \DOMXPath($doc);

        self::strip_unsafe($xp);
        self::wrap_inline_runs($doc, $root);
        self::split_line_breaks($doc, $xp);
        self::linkify($doc, $xp);

        // 1. Titre.
        $result['title'] = self::extract_title($doc, $xp, $root);

        // 2. Boutons.
        $result['buttons'] = self::extract_buttons($doc, $xp);

        // 3. Images : la première est retirée du texte.
        $imgs = $xp->query('//div[@id="snb-root"]//img');
        $first = true;
        foreach (iterator_to_array($imgs) as $img) {
            $src = trim($img->getAttribute('src'));
            if ($src === '') {
                continue;
            }
            if ($first) {
                $result['images'][] = [$src, trim($img->getAttribute('alt'))];
                self::remove_with_empty_parents($img, $root);
                $first = false;
            } else {
                $result['images'][] = [$src, trim($img->getAttribute('alt'))];
            }
        }

        // 4. Nettoyage et sortie.
        self::remove_empty_blocks($xp, $root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        $result['body'] = trim($out);
        if ($result['title'] === '') {
            $result['title'] = self::shorten(self::text_of($root), 80);
        }
        return $result;
    }

    /** Titre seul (enregistré dans la base pour la liste de gestion et le forum). */
    public static function title_of(string $html): string {
        return self::parse($html)['title'];
    }

    /** Adresse sûre (http, https, mailto) ou chaîne vide. */
    public static function safe_url(string $url): string {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '' || preg_match('/[\x00-\x1f\s]/u', $url)) {
            return '';
        }
        if (preg_match('#^(https?://|mailto:)#i', $url)) {
            return $url;
        }
        return '';
    }

    // ------------------------------------------------------------------ DOM.

    protected static function load(string $html): \DOMDocument {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?><html><body><div id="snb-root">' . $html . '</div></body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        return $doc;
    }

    /** Supprime scripts, styles, iframes et attributs dangereux (la suite est nettoyée par Moodle). */
    protected static function strip_unsafe(\DOMXPath $xp): void {
        foreach (iterator_to_array($xp->query('//script|//style|//iframe|//object|//embed|//form')) as $n) {
            $n->parentNode->removeChild($n);
        }
        // Liens dangereux (javascript:, data:…) : on garde le texte, on retire le lien.
        foreach (iterator_to_array($xp->query('//a')) as $a) {
            if (self::safe_url($a->getAttribute('href')) === '') {
                while ($a->firstChild) {
                    $a->parentNode->insertBefore($a->firstChild, $a);
                }
                $a->parentNode->removeChild($a);
            }
        }
        foreach (iterator_to_array($xp->query('//*[@style or @class or @id or @onclick]')) as $n) {
            if ($n instanceof \DOMElement && $n->getAttribute('id') !== 'snb-root') {
                $n->removeAttribute('style');
                $n->removeAttribute('class');
                $n->removeAttribute('id');
                $n->removeAttribute('onclick');
            }
        }
    }

    /** Du texte posé directement sous la racine (sans <p>) est regroupé en paragraphes. */
    protected static function wrap_inline_runs(\DOMDocument $doc, \DOMElement $root): void {
        $run = [];
        $flush = function () use (&$run, $doc, $root) {
            if (!$run) {
                return;
            }
            $has = false;
            foreach ($run as $n) {
                if (($n instanceof \DOMText && trim($n->textContent) !== '') || $n instanceof \DOMElement) {
                    $has = true;
                }
            }
            if ($has) {
                $p = $doc->createElement('p');
                $root->insertBefore($p, $run[0]);
                foreach ($run as $n) {
                    $p->appendChild($n);
                }
            } else {
                foreach ($run as $n) {
                    $root->removeChild($n);
                }
            }
            $run = [];
        };
        foreach (iterator_to_array($root->childNodes) as $n) {
            $isblock = $n instanceof \DOMElement && (in_array($n->nodeName, self::BLOCKS) || in_array($n->nodeName, ['ul', 'ol', 'table', 'hr', 'section', 'article', 'header', 'figure']));
            if ($isblock) {
                $flush();
            } else {
                $run[] = $n;
            }
        }
        $flush();
    }

    /** Un paragraphe contenant des retours à la ligne est découpé en un paragraphe par ligne. */
    protected static function split_line_breaks(\DOMDocument $doc, \DOMXPath $xp): void {
        foreach (iterator_to_array($xp->query('//p[.//br]')) as $p) {
            if (!$p->parentNode) {
                continue;
            }
            $lines = [[]];
            foreach (iterator_to_array($p->childNodes) as $n) {
                if ($n instanceof \DOMElement && $n->nodeName === 'br') {
                    $lines[] = [];
                } else {
                    $lines[count($lines) - 1][] = $n;
                }
            }
            if (count($lines) < 2) {
                continue;
            }
            foreach ($lines as $nodes) {
                $np = $doc->createElement('p');
                foreach ($nodes as $n) {
                    $np->appendChild($n);
                }
                $p->parentNode->insertBefore($np, $p);
            }
            $p->parentNode->removeChild($p);
        }
    }

    /** Transforme les adresses nues (https://…) en liens. */
    protected static function linkify(\DOMDocument $doc, \DOMXPath $xp): void {
        foreach (iterator_to_array($xp->query('//text()[not(ancestor::a)]')) as $t) {
            $text = $t->nodeValue;
            if (!preg_match_all('~(?:https?://|www\.)[^\s<>"\']+~iu', $text, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            $frag = $doc->createDocumentFragment();
            $pos = 0;
            foreach ($m[0] as [$raw, $off]) {
                $url = rtrim($raw, '.,;:!?)]»');
                $end = $off + strlen($url);
                if ($off > $pos) {
                    $frag->appendChild($doc->createTextNode(substr($text, $pos, $off - $pos)));
                }
                $a = $doc->createElement('a');
                $a->setAttribute('href', stripos($url, 'www.') === 0 ? 'https://' . $url : $url);
                $a->appendChild($doc->createTextNode($url));
                $frag->appendChild($a);
                $pos = $end;
            }
            if ($pos < strlen($text)) {
                $frag->appendChild($doc->createTextNode(substr($text, $pos)));
            }
            $t->parentNode->replaceChild($frag, $t);
        }
    }

    // ------------------------------------------------------------------ Titre.

    protected static function extract_title(\DOMDocument $doc, \DOMXPath $xp, \DOMElement $root): string {
        foreach (iterator_to_array($xp->query('//div[@id="snb-root"]//*[self::p or self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::li or self::blockquote or self::pre or self::div]')) as $b) {
            if ($b instanceof \DOMElement && $b->nodeName === 'div' && $b->getAttribute('id') === 'snb-root') {
                continue;
            }
            if (self::has_block_child($b)) {
                continue;
            }
            $text = self::text_of($b);
            if ($text === '') {
                continue;
            }
            // Un bloc qui ne contient qu'un lien n'est pas un titre.
            if (self::is_link_only($b)) {
                continue;
            }
            if (mb_strlen($text) <= self::MAXTITLE) {
                self::remove_with_empty_parents($b, $root);
                return $text;
            }
            return self::first_sentence($text);
        }
        return '';
    }

    protected static function first_sentence(string $text): string {
        if (preg_match('/^(.{20,110}?[.!?:])(\s|$)/us', $text, $m)) {
            return trim($m[1], " :");
        }
        return self::shorten($text, 100);
    }

    // ------------------------------------------------------------------ Boutons.

    /** @return array<int, array{0:string,1:string}> */
    protected static function extract_buttons(\DOMDocument $doc, \DOMXPath $xp): array {
        $buttons = [];
        $seen = [];
        $add = function (string $label, string $url) use (&$buttons, &$seen) {
            $key = rtrim(strtolower($url), '/');
            if ($url === '' || isset($seen[$key]) || count($buttons) >= self::MAXBUTTONS) {
                return false;
            }
            $seen[$key] = 1;
            $buttons[] = [self::shorten($label, 45), $url];
            return true;
        };

        $blocks = iterator_to_array($xp->query('//div[@id="snb-root"]//*[self::p or self::li or self::div or self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::td or self::blockquote]'));
        foreach ($blocks as $block) {
            if (!$block->parentNode || self::has_block_child($block)) {
                continue;
            }
            $anchors = [];
            foreach ($block->getElementsByTagName('a') as $a) {
                if ($a->getElementsByTagName('img')->length > 0) {
                    continue; // Image cliquable : on ne touche pas.
                }
                $anchors[] = $a;
            }
            if (!$anchors) {
                continue;
            }
            $blocktext = self::text_of($block);
            $rest = $blocktext;
            foreach ($anchors as $a) {
                $at = self::text_of($a);
                if ($at !== '') {
                    $pos = mb_strpos($rest, $at);
                    if ($pos !== false) {
                        $rest = mb_substr($rest, 0, $pos) . ' ' . mb_substr($rest, $pos + mb_strlen($at));
                    }
                }
            }
            $rest = trim(preg_replace('/\s+/u', ' ', $rest));
            $restclean = trim($rest, " \t:–—-→>»•·*()[].,;!?");
            $resttrim = rtrim($rest, " \t.,;!?");

            // Lien(s) seul(s) sur leur ligne, ou précédés d'un libellé court (« Inscription : url »).
            if ($restclean === '' || (mb_strlen($restclean) <= 60 && preg_match('/[:–—\-→>»]$/u', $resttrim) && count($anchors) === 1)
                || (count($anchors) > 1 && mb_strlen($restclean) <= 3)) {
                foreach ($anchors as $a) {
                    $url = self::safe_url($a->getAttribute('href'));
                    if ($url === '') {
                        continue;
                    }
                    $prefix = (count($anchors) === 1 && $restclean !== '') ? $restclean : '';
                    $add(self::button_label($a, $url, $prefix, $blocktext), $url);
                }
                $parent = $block->parentNode;
                $parent->removeChild($block);
                continue;
            }

            // Adresse nue au milieu d'une phrase : bouton, et l'adresse quitte la phrase.
            foreach ($anchors as $a) {
                $url = self::safe_url($a->getAttribute('href'));
                if ($url === '' || !self::is_urlish(self::text_of($a))) {
                    continue; // Lien descriptif : reste dans le texte.
                }
                if ($add(self::button_label($a, $url, '', $blocktext), $url)) {
                    $a->parentNode->removeChild($a);
                }
            }
        }
        return $buttons;
    }

    protected static function button_label(\DOMElement $a, string $url, string $prefix, string $context = ''): string {
        $text = self::text_of($a);
        $generic = '/^(ici|cliquez ici|clic ici|lien|link|ce lien|le lien|click here|here|this link|more|voir|plus|suite)$/iu';
        if ($prefix !== '' && (self::is_urlish($text) || preg_match($generic, $text) || $text === '')) {
            return self::ucfirst($prefix);
        }
        if ($text !== '' && !self::is_urlish($text) && !preg_match($generic, $text)) {
            return $text;
        }
        if ($prefix !== '') {
            return self::ucfirst($prefix);
        }
        return self::smart_label($url, $context);
    }

    /** Libellé déduit de l'adresse (et de la phrase qui l'entoure) quand le texte du lien n'en dit rien. */
    public static function smart_label(string $url, string $context = ''): string {
        $u = strtolower($url);
        if ($context !== '') {
            if (preg_match('/inscri|regist|sign.?up/iu', $context)) {
                return get_string('btn_register', 'block_smartnoticeboard');
            }
            if (preg_match('/rejoin|connect|join/iu', $context)) {
                return get_string('btn_join', 'block_smartnoticeboard');
            }
            if (preg_match('/télécharg|telecharg|download/iu', $context)) {
                return get_string('btn_download', 'block_smartnoticeboard');
            }
            if (preg_match('/candidat|postul|dépos|depos|apply|submission/iu', $context)) {
                return get_string('btn_apply', 'block_smartnoticeboard');
            }
        }
        $host = (string) parse_url($u, PHP_URL_HOST);
        $path = (string) parse_url($u, PHP_URL_PATH);
        if (strpos($u, 'mailto:') === 0) {
            return get_string('btn_email', 'block_smartnoticeboard');
        }
        if (preg_match('/forms\.(gle|office\.com|microsoft\.com)|docs\.google\.com\/forms|typeform|surveymonkey|limesurvey|inscription/', $u)) {
            return get_string('btn_register', 'block_smartnoticeboard');
        }
        if (preg_match('/teams\.(microsoft|live)\.com|zoom\.us|meet\.google\.com|webex|bigbluebutton|bbb/', $host . $path)) {
            return get_string('btn_meeting', 'block_smartnoticeboard');
        }
        if (preg_match('/youtube\.com|youtu\.be|vimeo\.com/', $host)) {
            return get_string('btn_video', 'block_smartnoticeboard');
        }
        if (preg_match('/\.pdf$/', $path)) {
            return get_string('btn_pdf', 'block_smartnoticeboard');
        }
        if (preg_match('/\.(pptx?|ppsx?)$/', $path)) {
            return get_string('btn_slides', 'block_smartnoticeboard');
        }
        if (preg_match('/\.(docx?|xlsx?|zip)$/', $path)) {
            return get_string('btn_file', 'block_smartnoticeboard');
        }
        return get_string('btn_more', 'block_smartnoticeboard');
    }

    // ------------------------------------------------------------------ Utilitaires.

    protected static function is_urlish(string $text): bool {
        return (bool) preg_match('~^(https?://|www\.|mailto:)\S+$~iu', trim($text));
    }

    protected static function has_block_child(\DOMElement $el): bool {
        foreach ($el->childNodes as $c) {
            if ($c instanceof \DOMElement && (in_array($c->nodeName, self::BLOCKS) || in_array($c->nodeName, ['ul', 'ol', 'table']))) {
                return true;
            }
        }
        return false;
    }

    protected static function is_link_only(\DOMElement $b): bool {
        if ($b->getElementsByTagName('a')->length === 0) {
            return false;
        }
        $t = self::text_of($b);
        foreach ($b->getElementsByTagName('a') as $a) {
            $at = self::text_of($a);
            if ($at !== '') {
                $pos = mb_strpos($t, $at);
                if ($pos !== false) {
                    $t = mb_substr($t, 0, $pos) . mb_substr($t, $pos + mb_strlen($at));
                }
            }
        }
        return trim($t, " \t:–—-→>»•·*()[]") === '';
    }

    public static function text_of(\DOMNode $n): string {
        return trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $n->textContent));
    }

    protected static function shorten(string $text, int $max): string {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);
        $sp = mb_strrpos($cut, ' ');
        if ($sp !== false && $sp > $max * 0.6) {
            $cut = mb_substr($cut, 0, $sp);
        }
        return rtrim($cut, " ,;:.-") . '…';
    }

    protected static function ucfirst(string $s): string {
        return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
    }

    /** Retire un nœud, puis ses parents devenus vides (jusqu'à la racine). */
    protected static function remove_with_empty_parents(\DOMNode $n, \DOMElement $root): void {
        while ($n && $n !== $root && $n->parentNode) {
            $parent = $n->parentNode;
            $parent->removeChild($n);
            if ($parent === $root || self::text_of($parent) !== '' || $parent->getElementsByTagName('img')->length > 0) {
                break;
            }
            $n = $parent;
        }
    }

    /** Supprime les blocs vides (paragraphes d'espaces, &nbsp;, <br> seuls). */
    protected static function remove_empty_blocks(\DOMXPath $xp, \DOMElement $root): void {
        for ($pass = 0; $pass < 3; $pass++) {
            foreach (iterator_to_array($xp->query('//div[@id="snb-root"]//*[self::p or self::div or self::li or self::ul or self::ol or self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::blockquote or self::span or self::strong or self::em or self::b or self::i]')) as $b) {
                if (!$b->parentNode) {
                    continue;
                }
                if (self::text_of($b) === '' && $b->getElementsByTagName('img')->length === 0
                    && $b->getElementsByTagName('a')->length === 0) {
                    $b->parentNode->removeChild($b);
                }
            }
        }
        foreach (iterator_to_array($root->childNodes) as $c) {
            if ($c instanceof \DOMElement && $c->nodeName === 'br') {
                $root->removeChild($c);
            } else if ($c instanceof \DOMText && trim($c->textContent) === '') {
                $root->removeChild($c);
            }
        }
    }
}
