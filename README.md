# Smart Notice Board (block_smartnoticeboard)

A Moodle block that shows the news of a space as a colourful carousel, and can also show it at the top of the **My courses** page.

## Features
- One text box: paste your news. The first line becomes the title, links become buttons, the first picture becomes the card image.
- 13 subjects (webinar, training, event, announcement...) and 16 colour palettes plus an automatic one, chosen per news item.
- Display dates: news is hidden automatically after its end date, never deleted.
- Attached files (PDF, PowerPoint, Word, Excel, ZIP).
- Separate boards for teachers and students on the My courses page.
- Optional notification through an Announcements forum.
- English and French.

## Requirements
Moodle 5.0 to 5.2.

## Installation
Install the ZIP in *Site administration > Plugins > Install plugins*, or copy the folder to `blocks/smartnoticeboard` (`public/blocks/smartnoticeboard` on Moodle 5.1+).

## Usage
1. Turn editing on and add the **Smart Notice Board** block.
2. Click **Add news**, paste the text, choose a subject, a palette and dates.
3. Optional: in the block settings, tick the option to show the board on **My courses** and choose the audience.

## Notifications
Set the Announcements forum (the `id` in its address) in the plugin or block settings. The message is posted by the person who sends it, or by the account chosen by the site administrator. The sender must be allowed to post in that forum.

## Capabilities
- `block/smartnoticeboard:addinstance`: add the block.
- `block/smartnoticeboard:manage`: create, hide, notify and delete news.

## Known limitations
News items are not included in course backup and restore.

## Licence
GNU GPL v3 or later.
