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
 * Smart Notice Board: classes/manager.php.
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_smartnoticeboard;

defined('MOODLE_INTERNAL') || die();

/**
 * Accès aux actualités et rendu du tableau d'affichage.
 *
 * @package    block_smartnoticeboard
 */
class manager {

    /** Sujets : icône et couleur (étiquette et palette « auto »). Tous les contrastes avec le blanc sont ≥ 4,5:1. */
    const CATEGORIES = [
        'webinar'      => ['🎥', '#0a6ebd'],
        'training'     => ['🎓', '#4338ca'],
        'event'        => ['📅', '#2b7a3e'],
        'announcement' => ['📣', '#c2185b'],
        'information'  => ['📢', '#00698f'],
        'important'    => ['⚠️', '#b3261e'],
        'news'         => ['✨', '#6a3fc2'],
        'call'         => ['📝', '#9a4b00'],
        'reminder'     => ['⏰', '#a3360b'],
        'maintenance'  => ['🛠️', '#455a64'],
        'partnership'  => ['🤝', '#00796b'],
        'resource'     => ['🤖', '#c2410c'],
        'guide'        => ['📘', '#5b34c9'],
    ];

    /** Nombre de jours pendant lesquels une actualité porte l'étiquette « Nouveau ». */
    const NEWDAYS = 3;

    /** Zones de fichiers. */
    const AREAS = ['attachment', 'body'];

    /** Toutes les actualités d'une instance (y compris masquées / expirées). */
    public static function get_all(int $bi): array {
        global $DB;
        return $DB->get_records('block_smartnoticeboard_item', ['blockinstanceid' => $bi], 'datestart DESC, id DESC');
    }

    /** Actualités actuellement visibles. */
    public static function get_active(int $bi): array {
        global $DB;
        $now = time();
        $sql = 'blockinstanceid = :bi AND visible = 1 AND datestart <= :n1 AND (dateend = 0 OR dateend >= :n2)';
        return $DB->get_records_select('block_smartnoticeboard_item', $sql,
            ['bi' => $bi, 'n1' => $now, 'n2' => $now], 'datestart DESC, id DESC');
    }

    /** Statut : active, scheduled, expired (masquée automatiquement) ou hidden (masquée à la main). */
    public static function status(\stdClass $i, ?int $now = null): string {
        $now = $now ?? time();
        if (!$i->visible) {
            return 'hidden';
        }
        if ($i->datestart > $now) {
            return 'scheduled';
        }
        if ($i->dateend != 0 && $i->dateend < $now) {
            return 'expired';
        }
        return 'active';
    }

    public static function delete_item(\stdClass $i, \context $ctx): void {
        global $DB;
        $fs = get_file_storage();
        foreach (self::AREAS as $area) {
            $fs->delete_area_files($ctx->id, 'block_smartnoticeboard', $area, $i->id);
        }
        $DB->delete_records('block_smartnoticeboard_item', ['id' => $i->id]);
    }

    public static function delete_instance_items(int $bi): void {
        global $DB;
        $DB->delete_records('block_smartnoticeboard_item', ['blockinstanceid' => $bi]);
    }

    public static function file_url(\stored_file $f, bool $forcedownload = false): \moodle_url {
        return \moodle_url::make_pluginfile_url($f->get_contextid(), $f->get_component(), $f->get_filearea(),
            $f->get_itemid(), $f->get_filepath(), $f->get_filename(), $forcedownload);
    }

    public static function clean_color(?string $c, string $default): string {
        $c = trim((string) $c);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? $c : $default;
    }

    public static function category_key(\stdClass $i): string {
        return isset(self::CATEGORIES[$i->category ?? '']) ? $i->category : 'information';
    }

    public static function category(\stdClass $i): array {
        return self::CATEGORIES[self::category_key($i)];
    }

    /**
     * Announcements forum used for notifications: the block setting, otherwise the site setting.
     *
     * @param \stdClass|null $config Block instance configuration.
     * @return int Course module id, or 0 when not configured.
     */
    public static function notify_forumcmid(?\stdClass $config = null): int {
        $cmid = (int) ($config->forumcmid ?? 0);
        return $cmid > 0 ? $cmid : (int) get_config('block_smartnoticeboard', 'forumcmid');
    }

    /** Is a notification forum configured? */
    public static function notify_ready(?\stdClass $config = null): bool {
        return self::notify_forumcmid($config) > 0;
    }

    /**
     * May the current user see the files of the news shown by this block?
     *
     * @param \context $ctx Block context.
     * @return bool
     */
    public static function can_view(\context $ctx): bool {
        global $DB, $USER;
        if (has_capability('block/smartnoticeboard:manage', $ctx)) {
            return true;
        }
        $instance = $DB->get_record('block_instances', ['id' => $ctx->instanceid], '*', MUST_EXIST);
        $config = self::instance_config($instance);
        if (!empty($config->onmycourses) && self::audience_matches($config, (int) $USER->id)) {
            return true;
        }
        if (!has_capability('moodle/block:view', $ctx)) {
            return false;
        }
        $parent = $ctx->get_parent_context();
        if ($parent->contextlevel == CONTEXT_USER) {
            return (int) $parent->instanceid === (int) $USER->id;
        }
        $coursectx = $ctx->get_course_context(false);
        if ($coursectx && $coursectx->instanceid != SITEID) {
            return can_access_course(get_course($coursectx->instanceid));
        }
        return true;
    }

    /** Configuration d'une instance de bloc (objet vide si absente). */
    public static function instance_config(\stdClass $instance): \stdClass {
        if (!empty($instance->configdata)) {
            $c = unserialize_object(base64_decode($instance->configdata));
            if ($c instanceof \stdClass) {
                return $c;
            }
        }
        return new \stdClass();
    }

    // ------------------------------------------------------------------ Contenu d'une actualité.

    /**
     * Prépare une actualité pour l'affichage : titre, texte nettoyé, boutons, image.
     * Le texte collé dans l'éditeur est analysé (voir parser) ; une actualité saisie avec l'ancien
     * formulaire est d'abord recomposée à partir de ses champs.
     */
    public static function prepare(\stdClass $i, \context $ctx): array {
        $raw = (string) $i->body;
        $raw = file_rewrite_pluginfile_urls($raw, 'pluginfile.php', $ctx->id, 'block_smartnoticeboard', 'body', $i->id);
        $p = parser::parse($raw);

        $bodyhtml = '';
        if ($p['body'] !== '') {
            $bodyhtml = format_text($p['body'], FORMAT_HTML, ['context' => $ctx, 'overflowdiv' => false]);
        }

        // Image de la carte : première image collée, sinon image de l'ancien formulaire.
        $image = '';
        foreach ($p['images'] as [$src]) {
            if (preg_match('#^https?://#i', $src)) {
                $image = $src;
                break;
            }
        }
        $title = $p['title'] !== '' ? $p['title'] : (string) $i->title;
        return ['title' => $title, 'body' => $bodyhtml, 'buttons' => $p['buttons'], 'image' => $image];
    }

    // ------------------------------------------------------------------ Rendu.

    /** Rendu complet du carrousel. */
    public static function render_board(array $items, \stdClass $config, \context $ctx): string {
        $c1 = self::clean_color($config->color1 ?? null, '#312e81');
        $c2 = self::clean_color($config->color2 ?? null, '#f59e0b');
        $interval = max(3, min(30, (int) ($config->interval ?? 8)));
        $n = count($items);

        $out = \html_writer::start_div('snb', [
            'style' => "--snb-c1:$c1;--snb-c2:$c2;",
            'data-snb' => 1,
            'data-interval' => $interval,
            'role' => 'region',
            'aria-roledescription' => 'carousel',
            'aria-label' => get_string('pluginname', 'block_smartnoticeboard'),
        ]);
        $out .= \html_writer::div('📅 ' . get_string('today', 'block_smartnoticeboard',
            userdate(time(), get_string('strftimedaydate', 'langconfig'))), 'snb-today');
        $k = 0;
        foreach ($items as $i) {
            $out .= self::render_slide($i, $ctx, $k === 0, $k + 1, $n);
            $k++;
        }
        if ($n > 1) {
            $out .= \html_writer::tag('button', '‹', ['type' => 'button', 'class' => 'snb-nav snb-prev',
                'aria-label' => get_string('previous', 'block_smartnoticeboard')]);
            $out .= \html_writer::tag('button', '›', ['type' => 'button', 'class' => 'snb-nav snb-next',
                'aria-label' => get_string('next', 'block_smartnoticeboard')]);
            $dots = '';
            for ($d = 0; $d < $n; $d++) {
                $dots .= \html_writer::tag('button', '', ['type' => 'button',
                    'class' => 'snb-dot' . ($d === 0 ? ' is-active' : ''),
                    'aria-label' => get_string('slidex', 'block_smartnoticeboard', $d + 1)]);
            }
            $out .= \html_writer::div($dots, 'snb-dots');
            $out .= \html_writer::div(\html_writer::span('', 'snb-bar'), 'snb-progress');
        }
        $out .= \html_writer::end_div();
        return $out;
    }

    /** Rendu d'une seule actualité (page de gestion), dans son cadre. */
    public static function render_single(\stdClass $i, \stdClass $config, \context $ctx): string {
        $c1 = self::clean_color($config->color1 ?? null, '#312e81');
        $c2 = self::clean_color($config->color2 ?? null, '#f59e0b');
        return \html_writer::div(self::render_slide($i, $ctx, true, 1, 1), 'snb snb-single',
            ['style' => "--snb-c1:$c1;--snb-c2:$c2;"]);
    }

    protected static function render_slide(\stdClass $i, \context $ctx, bool $first, int $pos, int $total): string {
        global $CFG;

        $v = self::prepare($i, $ctx);
        $files = self::get_files($ctx, 'attachment', $i->id);
        [$icon, $catcolor] = self::category($i);
        $catname = get_string('cat_' . self::category_key($i), 'block_smartnoticeboard');
        $style = palette::css_vars((string) ($i->palette ?? palette::AUTO), $catcolor);

        // Étiquette : icône + sujet (+ précision des anciennes actualités) (+ « Nouveau »).
        $label = $icon . ' ' . $catname;
        $badge = \html_writer::span(s($label), 'snb-badge');
        if (time() - (int) $i->datestart < self::NEWDAYS * DAYSECS) {
            $badge .= \html_writer::span(s(get_string('new', 'block_smartnoticeboard')), 'snb-new');
        }
        $main = \html_writer::div($badge, 'snb-tags');
        $main .= \html_writer::tag('h3', s($v['title']), ['class' => 'snb-title']);
        if ($v['body'] !== '') {
            $main .= \html_writer::div($v['body'], 'snb-body');
        }

        // Boutons : liens détectés dans le texte, puis fichiers joints.
        $btns = '';
        foreach ($v['buttons'] as [$blabel, $url]) {
            $attrs = ['class' => 'snb-btn' . ($btns === '' ? '' : ' snb-btn-ghost')];
            if (strpos($url, $CFG->wwwroot) !== 0 && stripos($url, 'mailto:') !== 0) {
                $attrs['target'] = '_blank';
                $attrs['rel'] = 'noopener noreferrer';
            }
            $btns .= \html_writer::link($url, s($blabel), $attrs);
        }
        foreach ($files as $f) {
            $btns .= \html_writer::link(self::file_url($f, true),
                self::file_icon($f->get_filename()) . ' ' . s(shorten_text($f->get_filename(), 38)) .
                ' (' . display_size($f->get_filesize()) . ')', ['class' => 'snb-btn snb-btn-ghost snb-file']);
        }
        if ($btns !== '') {
            $main .= \html_writer::div($btns, 'snb-actions');
        }

        // Panneau latéral : image (ou icône du sujet), sujet, dates d'affichage.
        $fmt = get_string('strftimedate', 'langconfig');
        $side = '';
        if ($v['image'] !== '') {
            $side .= \html_writer::empty_tag('img', ['src' => $v['image'], 'alt' => '',
                'class' => 'snb-side-img', 'loading' => 'lazy']);
        } else {
            $side .= \html_writer::div($icon, 'snb-side-icon');
        }
        $side .= \html_writer::div(s($catname), 'snb-side-label') .
            \html_writer::div(s(get_string('publishedon_label', 'block_smartnoticeboard')), 'snb-side-small') .
            \html_writer::div(s(userdate($i->datestart, $fmt)), 'snb-side-date');
        if ($i->dateend) {
            $side .= \html_writer::div(s(get_string('until', 'block_smartnoticeboard') . ' ' . userdate($i->dateend, $fmt)), 'snb-side-small');
        }

        $hasimg = $v['image'] !== '';
        $card = \html_writer::div($main, 'snb-main') . \html_writer::div($side, 'snb-side');
        return \html_writer::div(\html_writer::div($card, 'snb-card' . ($hasimg ? ' has-img' : '')),
            'snb-slide' . ($first ? ' is-active' : ''), [
                'style' => $style,
                'role' => 'group',
                'aria-roledescription' => 'slide',
                'aria-label' => $pos . ' / ' . $total,
            ]);
    }

    /** Fichiers d'une zone (plusieurs pièces jointes). */
    public static function get_files(\context $ctx, string $area, int $itemid): array {
        return array_values(get_file_storage()->get_area_files($ctx->id, 'block_smartnoticeboard', $area, $itemid,
            'filename', false));
    }

    public static function file_icon(string $name): string {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            return '📕';
        }
        if (in_array($ext, ['ppt', 'pptx', 'pps', 'ppsx'])) {
            return '📊';
        }
        if (in_array($ext, ['doc', 'docx'])) {
            return '📝';
        }
        if (in_array($ext, ['xls', 'xlsx'])) {
            return '📈';
        }
        return '📎';
    }

    // ------------------------------------------------------------------ Page « Mes cours ».

    /** Liste de rôles (noms courts) d'un réglage du plugin, ou valeur par défaut. */
    protected static function role_setting(string $name, string $default): array {
        $cfg = get_config('block_smartnoticeboard', $name);
        $list = ($cfg === false || trim((string) $cfg) === '') ? $default : (string) $cfg;
        return array_values(array_filter(array_map('trim', explode(',', $list))));
    }

    /** Rôles qui voient les tableaux « enseignants » sur « Mes cours » (noms courts). */
    public static function teacher_roles(): array {
        return self::role_setting('teacherroles', 'editingteacher,teacher');
    }

    /** Rôles qui voient les tableaux « étudiants » sur « Mes cours » (noms courts). */
    public static function student_roles(): array {
        return self::role_setting('studentroles', 'student');
    }

    /** L'utilisateur a-t-il l'un de ces rôles quelque part sur la plateforme ? */
    public static function has_any_role(int $userid, array $roles): bool {
        global $DB;
        static $cache = [];
        if (!$roles) {
            return false;
        }
        $key = $userid . '|' . implode(',', $roles);
        if (!isset($cache[$key])) {
            [$insql, $params] = $DB->get_in_or_equal($roles, SQL_PARAMS_NAMED, 'rl');
            $params['uid'] = $userid;
            $cache[$key] = $DB->record_exists_sql(
                "SELECT 1 FROM {role_assignments} ra JOIN {role} r ON r.id = ra.roleid
                  WHERE ra.userid = :uid AND r.shortname $insql", $params);
        }
        return $cache[$key];
    }

    /** L'utilisateur a-t-il un rôle d'enseignant quelque part sur la plateforme ? */
    public static function is_teacher(int $userid): bool {
        return self::has_any_role($userid, self::teacher_roles());
    }

    /** L'utilisateur a-t-il un rôle d'étudiant quelque part sur la plateforme ? */
    public static function is_student(int $userid): bool {
        return self::has_any_role($userid, self::student_roles());
    }

    /** Public d'un tableau sur « Mes cours » : teachers (défaut), students ou all. */
    public static function audience(\stdClass $config): string {
        $a = (string) ($config->audience ?? 'teachers');
        return in_array($a, ['teachers', 'students', 'all'], true) ? $a : 'teachers';
    }

    /** Public du tableau en toutes lettres (« enseignants », « étudiants »…), pour les libellés de notification. */
    public static function audience_word(\stdClass $config): string {
        return get_string('aud_w_' . self::audience($config), 'block_smartnoticeboard');
    }

    /** Ce tableau est-il destiné à cet utilisateur ? */
    public static function audience_matches(\stdClass $config, int $userid): bool {
        switch (self::audience($config)) {
            case 'students':
                return self::is_student($userid);
            case 'all':
                return self::is_teacher($userid) || self::is_student($userid);
            default:
                return self::is_teacher($userid);
        }
    }

    /**
     * HTML du tableau pour la page « Mes cours » (vide si ce n'est pas cette page ou si l'utilisateur
     * n'est pas du public du tableau : enseignants, étudiants ou tous). Appelé par le crochet de rendu (voir hook_callbacks et lib.php).
     */
    public static function mycourses_html(): string {
        global $DB, $USER, $PAGE;
        static $done = false;

        if ($done || !isloggedin() || isguestuser() || !$PAGE->has_set_url()) {
            return '';
        }
        if (!$PAGE->url->compare(new \moodle_url('/my/courses.php'), URL_MATCH_BASE)) {
            return '';
        }
        $done = true;

        $html = '';
        foreach ($DB->get_records('block_instances', ['blockname' => 'smartnoticeboard'], 'id') as $inst) {
            $config = self::instance_config($inst);
            if (empty($config->onmycourses)) {
                continue;
            }
            try {
                $ctx = \context_block::instance($inst->id);
            } catch (\Throwable $e) {
                continue;
            }
            $canmanage = has_capability('block/smartnoticeboard:manage', $ctx);
            if (!$canmanage && !self::audience_matches($config, (int) $USER->id)) {
                continue;
            }
            $items = self::get_active((int) $inst->id);
            if (!$items) {
                continue;
            }
            $board = self::render_board($items, $config, $ctx);
            if ($canmanage) {
                $board .= \html_writer::div(
                    \html_writer::link(new \moodle_url('/blocks/smartnoticeboard/edit.php', ['bi' => $inst->id]),
                        get_string('addnews', 'block_smartnoticeboard'), ['class' => 'btn btn-primary btn-sm me-2 mr-2']) .
                    \html_writer::link(new \moodle_url('/blocks/smartnoticeboard/manage.php', ['bi' => $inst->id]),
                        get_string('managenews', 'block_smartnoticeboard'), ['class' => 'btn btn-secondary btn-sm']),
                    'snb-admin mt-2');
            }
            $title = trim((string) ($config->title ?? ''));
            $head = '';
            if (empty($config->hidetitle)) {
                $head = \html_writer::tag('h3', s($title !== '' ? $title : get_string('pluginname', 'block_smartnoticeboard')),
                    ['class' => 'snb-mc-title']);
            }
            $html .= \html_writer::div($head . $board, 'snb-mycourses-item');
        }
        if ($html === '') {
            return '';
        }
        $PAGE->requires->js_call_amd('block_smartnoticeboard/carousel', 'init');
        $PAGE->requires->js_call_amd('block_smartnoticeboard/mycourses', 'init');
        return '<div class="snb-mycourses d-none" data-snb-mc="1">' . $html . '</div>';
    }

    // ------------------------------------------------------------------ Notification des enseignants.

    /** Posts the news item in the Announcements forum of the board. */
    public static function notify_forum(\stdClass $i, \context $ctx, \stdClass $course, ?\stdClass $config = null): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        global $USER;
        $forumcmid = self::notify_forumcmid($config);
        if (!$forumcmid) {
            throw new \moodle_exception('err_notifyconfig', 'block_smartnoticeboard');
        }
        [$fcourse, $cm] = get_course_and_cm_from_cmid($forumcmid, 'forum');
        $forum = $DB->get_record('forum', ['id' => $cm->instance], '*', MUST_EXIST);
        $modctx = \context_module::instance($cm->id);
        // The person who sends must be allowed to start a discussion in the target forum.
        require_capability($forum->type === 'news' ? 'mod/forum:addnews' : 'mod/forum:startdiscussion', $modctx);
        // Only the site administrator can choose a dedicated sender account.
        $authorname = trim((string) get_config('block_smartnoticeboard', 'authoruser'));
        $author = $authorname === '' ? $USER : $DB->get_record('user', ['username' => $authorname, 'deleted' => 0], '*', MUST_EXIST);

        $v = self::prepare($i, $ctx);
        [$icon] = self::category($i);
        $catname = get_string('cat_' . self::category_key($i), 'block_smartnoticeboard');
        $html = '<p><strong>' . s($icon . ' ' . mb_strtoupper($catname)) . '</strong></p>';
        $bodyhtml = trim(preg_replace('#<img[^>]*>#i', '', $v['body']));
        if ($bodyhtml !== '') {
            $html .= $bodyhtml;
        }
        foreach ($v['buttons'] as [$blabel, $url]) {
            $html .= '<p>🔗 <a href="' . s($url) . '">' . s($blabel) . '</a></p>';
        }
        $html .= '<p>📌 <a href="' . (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(true) . '">' .
            s(get_string('seeonboard', 'block_smartnoticeboard')) . '</a></p>';

        $d = new \stdClass();
        $d->course = $fcourse->id;
        $d->forum = $forum->id;
        $d->name = $v['title'];
        $d->message = $html;
        $d->messageformat = FORMAT_HTML;
        $d->messagetrust = 0;
        $d->mailnow = 1;
        $d->groupid = -1;
        $d->timestart = 0;
        $d->timeend = 0;
        $d->pinned = FORUM_DISCUSSION_UNPINNED;
        $d->itemid = 0;
        $d->attachments = 0;
        $discussionid = forum_add_discussion($d, null, null, $author->id);
        if (!$discussionid) {
            throw new \moodle_exception('err_notifyfail', 'block_smartnoticeboard');
        }

        // Pièces jointes de l'actualité recopiées dans le message du forum.
        $files = self::get_files($ctx, 'attachment', $i->id);
        if ($files) {
            $postid = $DB->get_field('forum_discussions', 'firstpost', ['id' => $discussionid], MUST_EXIST);
            $fs = get_file_storage();
            foreach ($files as $f) {
                $fs->create_file_from_storedfile(['contextid' => $modctx->id, 'component' => 'mod_forum',
                    'filearea' => 'attachment', 'itemid' => $postid, 'filepath' => '/'], $f);
            }
            $DB->set_field('forum_posts', 'attachment', 1, ['id' => $postid]);
        }
        return (int) $discussionid;
    }
}
