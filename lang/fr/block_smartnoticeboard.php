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
 * Language strings (fr).
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['act_delete'] = 'Supprimer';
$string['act_extend'] = 'Réactiver 30 jours';
$string['act_hide'] = 'Masquer';
$string['act_notify'] = 'Notifier';
$string['act_permanent'] = 'Rendre permanente';
$string['act_show'] = 'Réafficher';
$string['addnews'] = 'Ajouter une actualité';
$string['aud_all'] = 'Enseignants et étudiants';
$string['aud_students'] = 'Étudiants';
$string['aud_teachers'] = 'Enseignants';
$string['aud_w_all'] = 'enseignants et étudiants';
$string['aud_w_students'] = 'étudiants';
$string['aud_w_teachers'] = 'enseignants';
$string['backtocourse'] = 'Retour au cours';
$string['btn_apply'] = 'Déposer ma candidature';
$string['btn_download'] = 'Télécharger';
$string['btn_email'] = 'Écrire un message';
$string['btn_file'] = 'Télécharger le fichier';
$string['btn_join'] = 'Rejoindre';
$string['btn_meeting'] = 'Rejoindre la réunion';
$string['btn_more'] = 'En savoir plus';
$string['btn_pdf'] = 'Télécharger le PDF';
$string['btn_register'] = 'S\'inscrire';
$string['btn_slides'] = 'Télécharger la présentation';
$string['btn_video'] = 'Voir la vidéo';
$string['cat_announcement'] = 'Annonce';
$string['cat_call'] = 'Appel à candidatures';
$string['cat_event'] = 'Événement';
$string['cat_guide'] = 'Guide et tutoriel';
$string['cat_important'] = 'Important';
$string['cat_information'] = 'Information';
$string['cat_maintenance'] = 'Maintenance';
$string['cat_news'] = 'Nouveauté';
$string['cat_partnership'] = 'Partenariat';
$string['cat_reminder'] = 'Rappel et échéance';
$string['cat_resource'] = 'Outil et ressource';
$string['cat_training'] = 'Formation';
$string['cat_webinar'] = 'Webinaire';
$string['cfg_audience'] = 'Public sur « Mes cours »';
$string['cfg_audience_help'] = 'Qui voit ce tableau sur sa page « Mes cours » : les enseignants (rôles du réglage « Rôles des enseignants »), les étudiants (réglage « Rôles des étudiants ») ou les deux. Pour un tableau d\'étudiants et un d\'enseignants, ajoutez un bloc par public, chacun avec ses propres actualités.';
$string['cfg_color1'] = 'Couleur principale (fond du tableau)';
$string['cfg_color1_help'] = 'Code hexadécimal, par ex. #312e81. Les couleurs des cartes se choisissent pour chaque actualité avec les palettes.';
$string['cfg_color2'] = 'Couleur d\'accent par défaut';
$string['cfg_forumcmid'] = 'Forum Annonces de ce tableau (numéro)';
$string['cfg_forumcmid_help'] = 'Numéro du forum (le « id » dans l\'adresse du forum) où est publié le message de notification de ce tableau, par exemple le forum Annonces de l\'espace étudiants. Laisser vide pour utiliser le forum des réglages du plugin.';
$string['cfg_hidetitle'] = 'Masquer le titre du bloc';
$string['cfg_interval'] = 'Durée d\'affichage de chaque actualité (secondes, 3 à 30)';
$string['cfg_onmycourses'] = 'Afficher aussi ce tableau sur la page « Mes cours » des enseignants';
$string['cfg_onmycourses_help'] = 'Les enseignants (rôles choisis dans les réglages du plugin) voient les actualités de ce tableau en haut de leur page « Mes cours ». Les gestionnaires y voient aussi les boutons « Ajouter » et « Gérer ». Rien ne s\'affiche tant qu\'aucune actualité n\'est active.';
$string['cfg_title'] = 'Titre du bloc';
$string['confirmdelete'] = 'Supprimer définitivement l\'actualité « {$a} » ? Cette action est irréversible. Pour la retirer sans la perdre, utilisez plutôt « Masquer ».';
$string['confirmnotify'] = 'Envoyer l\'actualité « {$a->title} » aux {$a->who} ? Un message sera publié dans le forum Annonces de ce tableau et envoyé aux abonnés.';
$string['defaulttitle'] = 'Tableau d\'affichage';
$string['displayfrom'] = 'Affichée à partir du {$a}, sans date de fin';
$string['displayperiod'] = 'Affichée du {$a->from} au {$a->to}';
$string['editnews'] = 'Modifier l\'actualité';
$string['err_color'] = 'Saisissez un code couleur hexadécimal valide, par ex. #312e81.';
$string['err_dates'] = 'La date de fin doit être égale ou postérieure à la date de début.';
$string['err_empty'] = 'Collez le texte de l\'actualité.';
$string['err_forum'] = 'Saisissez un numéro de forum valide.';
$string['err_interval'] = 'La durée doit être comprise entre 3 et 30 secondes.';
$string['err_notifyconfig'] = 'La notification n\'est pas configurée (aucun forum Annonces).';
$string['err_notifyfail'] = 'Le message n\'a pas pu être créé dans le forum Annonces.';
$string['f_attachment'] = 'Fichiers à télécharger (PDF, PowerPoint, Word, Excel ; 5 maximum)';
$string['f_body'] = 'Texte de l\'actualité';
$string['f_category'] = 'Sujet';
$string['f_category_help'] = 'Le sujet ajoute l\'étiquette et l\'icône de l\'actualité (Webinaire, Formation, Annonce…). Sans palette choisie, la couleur de la carte est celle du sujet.';
$string['f_content'] = 'Votre actualité';
$string['f_dateend'] = 'Afficher jusqu\'au';
$string['f_dateend_help'] = 'Dernier jour d\'affichage (inclus). Ensuite l\'actualité est masquée automatiquement, jamais supprimée : on la retrouve dans « Gérer les actualités ». Décochez pour un affichage sans date de fin.';
$string['f_datestart'] = 'Afficher à partir du';
$string['f_display'] = 'Affichage';
$string['f_notified'] = 'Les {$a} ont déjà été notifiés pour cette actualité.';
$string['f_notify'] = 'Notifier les {$a} (message dans le forum Annonces de ce tableau)';
$string['f_notifyhdr'] = 'Notification';
$string['f_notifyoff'] = 'Notification non configurée : indiquez un forum Annonces dans les réglages du bloc ou du plugin.';
$string['f_options'] = 'Options (fichiers à télécharger)';
$string['f_palette'] = 'Palette de couleurs';
$string['f_pastehelp'] = 'Collez votre actualité telle quelle, rien d\'autre à remplir. <strong>La première ligne devient le titre</strong>, chaque <strong>lien devient un bouton</strong> (« Inscription : https://… » donne un bouton « Inscription »), la <strong>première image</strong> devient l\'image de la carte. Les couleurs et polices collées sont ignorées : c\'est la palette qui décide.';
$string['managenews'] = 'Gérer les actualités';
$string['new'] = 'Nouveau';
$string['next'] = 'Actualité suivante';
$string['noactive'] = 'Aucune actualité n\'est affichée actuellement.';
$string['noitems'] = 'Aucune actualité pour le moment. Cliquez sur « Ajouter une actualité » pour créer la première.';
$string['notified'] = 'Les {$a} ont été notifiés (forum Annonces).';
$string['notifiedshort'] = 'Notification envoyée';
$string['notifyfailed'] = 'La notification a échoué : {$a}';
$string['pal_auto'] = 'Auto (couleur du sujet)';
$string['pal_burgundy'] = 'Bordeaux';
$string['pal_copper'] = 'Cuivre';
$string['pal_emerald'] = 'Émeraude';
$string['pal_gold'] = 'Or';
$string['pal_green'] = 'Vert';
$string['pal_midnight'] = 'Bleu nuit';
$string['pal_ocean'] = 'Bleu océan';
$string['pal_orange'] = 'Orange';
$string['pal_pearl'] = 'Gris perle';
$string['pal_pink'] = 'Rose';
$string['pal_plum'] = 'Prune';
$string['pal_red'] = 'Rouge';
$string['pal_sky'] = 'Bleu ciel';
$string['pal_slate'] = 'Ardoise';
$string['pal_turquoise'] = 'Turquoise';
$string['pal_violet'] = 'Violet';
$string['pluginname'] = 'Tableau d\'affichage';
$string['previous'] = 'Actualité précédente';
$string['privacy:metadata'] = 'Le bloc Tableau d\'affichage enregistre des actualités et leurs fichiers ; il n\'enregistre aucune donnée personnelle.';
$string['publishedon_label'] = 'Publié le';
$string['saved'] = 'Enregistré.';
$string['seeonboard'] = 'Voir sur le tableau d\'affichage';
$string['set_authoruser'] = 'Compte expéditeur des notifications';
$string['set_authoruser_desc'] = 'Nom d\'utilisateur d\'un compte expéditeur dédié (facultatif). S\'il est vide, le message est publié au nom de la personne qui notifie.';
$string['set_forumcmid'] = 'Forum Annonces (identifiant du module de cours)';
$string['set_forumcmid_desc'] = 'Forum utilisé par défaut pour les notifications : le numéro « id » dans l\'adresse du forum. Laisser vide pour désactiver.';
$string['set_studentroles'] = 'Rôles des étudiants (page « Mes cours »)';
$string['set_studentroles_desc'] = 'Les utilisateurs qui ont l\'un de ces rôles, dans au moins un cours, voient les tableaux destinés aux étudiants sur leur page « Mes cours ». Par défaut : Étudiant.';
$string['set_teacherroles'] = 'Rôles des enseignants (page « Mes cours »)';
$string['set_teacherroles_desc'] = 'Les utilisateurs qui ont l\'un de ces rôles, dans au moins un cours, voient le tableau sur leur page « Mes cours » (si l\'option est cochée dans le bloc). Par défaut : Enseignant et Enseignant non éditeur.';
$string['slidex'] = 'Aller à l\'actualité {$a}';
$string['smartnoticeboard:addinstance'] = 'Ajouter un bloc Tableau d\'affichage';
$string['smartnoticeboard:manage'] = 'Gérer les actualités du tableau d\'affichage';
$string['status_active'] = 'Affichée';
$string['status_expired'] = 'Masquée (terminée)';
$string['status_hidden'] = 'Masquée';
$string['status_scheduled'] = 'Programmée';
$string['today'] = 'Aujourd\'hui : {$a}';
$string['until'] = 'Jusqu\'au';
