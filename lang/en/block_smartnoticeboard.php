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
 * Language strings (en).
 *
 * @package    block_smartnoticeboard
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['act_delete'] = 'Delete';
$string['act_extend'] = 'Reactivate 30 days';
$string['act_hide'] = 'Hide';
$string['act_notify'] = 'Notify';
$string['act_permanent'] = 'Make permanent';
$string['act_show'] = 'Show again';
$string['addnews'] = 'Add news';
$string['aud_all'] = 'Teachers and students';
$string['aud_students'] = 'Students';
$string['aud_teachers'] = 'Teachers';
$string['aud_w_all'] = 'teachers and students';
$string['aud_w_students'] = 'students';
$string['aud_w_teachers'] = 'teachers';
$string['backtocourse'] = 'Back to course';
$string['btn_apply'] = 'Apply';
$string['btn_download'] = 'Download';
$string['btn_email'] = 'Send an email';
$string['btn_file'] = 'Download the file';
$string['btn_join'] = 'Join';
$string['btn_meeting'] = 'Join the meeting';
$string['btn_more'] = 'Read more';
$string['btn_pdf'] = 'Download the PDF';
$string['btn_register'] = 'Register';
$string['btn_slides'] = 'Download the slides';
$string['btn_video'] = 'Watch the video';
$string['cat_announcement'] = 'Announcement';
$string['cat_call'] = 'Call for applications';
$string['cat_event'] = 'Event';
$string['cat_guide'] = 'Guide and tutorial';
$string['cat_important'] = 'Important';
$string['cat_information'] = 'Information';
$string['cat_maintenance'] = 'Maintenance';
$string['cat_news'] = 'What\'s new';
$string['cat_partnership'] = 'Partnership';
$string['cat_reminder'] = 'Reminder and deadline';
$string['cat_resource'] = 'Tool and resource';
$string['cat_training'] = 'Training';
$string['cat_webinar'] = 'Webinar';
$string['cfg_audience'] = 'Audience on "My courses"';
$string['cfg_audience_help'] = 'Who sees this board on their "My courses" page: teachers (roles from the "Teacher roles" setting), students ("Student roles" setting) or both. For a student board and a teacher board, add one block per audience, each with its own news.';
$string['cfg_color1'] = 'Main colour (board background)';
$string['cfg_color1_help'] = 'Hexadecimal code, e.g. #312e81. Card colours are chosen for each news item with the palettes.';
$string['cfg_color2'] = 'Default accent colour';
$string['cfg_forumcmid'] = 'Announcements forum of this board (id)';
$string['cfg_forumcmid_help'] = 'Id of the forum (the "id" in the forum address) where this board\'s notification message is posted, e.g. the Announcements forum of the student space. Leave empty to use the forum from the plugin settings.';
$string['cfg_hidetitle'] = 'Hide the block title';
$string['cfg_interval'] = 'Display time per news item (seconds, 3 to 30)';
$string['cfg_onmycourses'] = 'Also show this board on teachers\' "My courses" page';
$string['cfg_onmycourses_help'] = 'Teachers (roles chosen in the plugin settings) see this board\'s news at the top of their "My courses" page. Managers also get the "Add" and "Manage" buttons there. Nothing is shown while no news item is active.';
$string['cfg_title'] = 'Block title';
$string['confirmdelete'] = 'Permanently delete the news "{$a}"? This cannot be undone. To remove it without losing it, use "Hide" instead.';
$string['confirmnotify'] = 'Send the news "{$a->title}" to {$a->who}? A message will be posted in the Announcements forum of this board and sent to its subscribers.';
$string['defaulttitle'] = 'Notice board';
$string['displayfrom'] = 'Displayed from {$a}, no end date';
$string['displayperiod'] = 'Displayed from {$a->from} to {$a->to}';
$string['editnews'] = 'Edit news';
$string['err_color'] = 'Enter a valid hexadecimal colour code, e.g. #312e81.';
$string['err_dates'] = 'The end date must be the same as or later than the start date.';
$string['err_empty'] = 'Paste the text of the news item.';
$string['err_forum'] = 'Enter a valid forum id.';
$string['err_interval'] = 'The duration must be between 3 and 30 seconds.';
$string['err_notifyconfig'] = 'Notification is not configured (no Announcements forum).';
$string['err_notifyfail'] = 'The message could not be created in the Announcements forum.';
$string['f_attachment'] = 'Files to download (PDF, PowerPoint, Word, Excel; 5 maximum)';
$string['f_body'] = 'News text';
$string['f_category'] = 'Subject';
$string['f_category_help'] = 'The subject adds the label and icon of the news item (Webinar, Training, Announcement…). With no palette chosen, the card colour is the subject\'s colour.';
$string['f_content'] = 'Your news item';
$string['f_dateend'] = 'Display until';
$string['f_dateend_help'] = 'Last day of display (included). After that the news item is hidden automatically, never deleted: find it in "Manage news". Untick for no end date.';
$string['f_datestart'] = 'Display from';
$string['f_display'] = 'Display';
$string['f_notified'] = '{$a} have already been notified for this news item.';
$string['f_notify'] = 'Notify {$a} (message in this board\'s Announcements forum)';
$string['f_notifyhdr'] = 'Notification';
$string['f_notifyoff'] = 'Notification not configured: set an Announcements forum in the block or plugin settings.';
$string['f_options'] = 'Options (files to download, notification)';
$string['f_palette'] = 'Colour palette';
$string['f_pastehelp'] = 'Paste your news item as it is, nothing else to fill in. <strong>The first line becomes the title</strong>, every <strong>link becomes a button</strong> ("Registration: https://…" gives a "Registration" button), the <strong>first image</strong> becomes the card image. Pasted colours and fonts are ignored: the palette decides.';
$string['managenews'] = 'Manage news';
$string['new'] = 'New';
$string['next'] = 'Next news';
$string['noactive'] = 'No news item is currently displayed.';
$string['noitems'] = 'No news yet. Click "Add news" to create the first one.';
$string['notified'] = '{$a} have been notified (Announcements forum).';
$string['notifiedshort'] = 'Notification sent';
$string['notifyfailed'] = 'Notification failed: {$a}';
$string['pal_auto'] = 'Auto (subject colour)';
$string['pal_burgundy'] = 'Burgundy';
$string['pal_copper'] = 'Copper';
$string['pal_emerald'] = 'Emerald';
$string['pal_gold'] = 'Gold';
$string['pal_green'] = 'Green';
$string['pal_midnight'] = 'Midnight blue';
$string['pal_ocean'] = 'Ocean blue';
$string['pal_orange'] = 'Orange';
$string['pal_pearl'] = 'Pearl grey';
$string['pal_pink'] = 'Pink';
$string['pal_plum'] = 'Plum';
$string['pal_red'] = 'Red';
$string['pal_sky'] = 'Sky blue';
$string['pal_slate'] = 'Slate';
$string['pal_turquoise'] = 'Turquoise';
$string['pal_violet'] = 'Violet';
$string['pluginname'] = 'Smart Notice Board';
$string['previous'] = 'Previous news';
$string['privacy:metadata'] = 'The Smart Notice Board block stores news items and their files; it does not store any personal data.';
$string['publishedon_label'] = 'Published on';
$string['saved'] = 'Saved.';
$string['seeonboard'] = 'See on the notice board';
$string['set_authoruser'] = 'Notification sender account';
$string['set_authoruser_desc'] = 'Optional username of a dedicated sender account. When empty, the message is posted by the person who sends the notification.';
$string['set_forumcmid'] = 'Announcements forum (course module id)';
$string['set_forumcmid_desc'] = 'Default forum used for notifications: the "id" number in the forum address. Leave empty to disable notification.';
$string['set_studentroles'] = 'Student roles ("My courses" page)';
$string['set_studentroles_desc'] = 'Users who hold one of these roles in at least one course see the boards meant for students on their "My courses" page. Default: Student.';
$string['set_teacherroles'] = 'Teacher roles ("My courses" page)';
$string['set_teacherroles_desc'] = 'Users who hold one of these roles in at least one course see the board on their "My courses" page (when the option is ticked in the block). Default: Teacher and Non-editing teacher.';
$string['slidex'] = 'Go to news {$a}';
$string['smartnoticeboard:addinstance'] = 'Add a Smart Notice Board block';
$string['smartnoticeboard:manage'] = 'Manage notice board news';
$string['status_active'] = 'Displayed';
$string['status_expired'] = 'Hidden (ended)';
$string['status_hidden'] = 'Hidden';
$string['status_scheduled'] = 'Scheduled';
$string['today'] = 'Today: {$a}';
$string['until'] = 'Until';
