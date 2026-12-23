# Sitastic News #

A Moodle block that shows the latest course announcements, blog posts or a selection of courses.

## Features ##

* **35 views**: sliders and tickers, 3D effects, card grids, lists, a timeline, a mosaic and hero layouts, all chosen
  from a gallery of previews.
* **Three sources**: announcements of the course, blog posts (optionally with one tag), or courses chosen one by one
  or by category.
* **Magazine details**: optional summaries, topic, "New" and "Pinned" labels, pinned announcements first, and a link
  to all items.
* **Per-block settings**: number of items, columns, colours, font size, image size, dates and authors.
* **Fits anywhere**: each view adapts to the width of the block, from a sidebar to the full page, in left-to-right and
  right-to-left languages.
* **Accessible movement**: everything that moves can be paused, and nothing starts by itself for people who ask their
  device for reduced motion.
* **Respects permissions**: people only see announcements, posts and courses they are allowed to see.

The block stores no personal data and does not load images or scripts from other servers.

## Requirements ##

Moodle 5.0 or later.

## Using the block ##

See the [illustrated user guide](https://github.com/mussaab/moodle-block_sitastic_news/wiki). In short:

1. Turn editing on, open the block drawer and add **Sitastic News**.
2. Open **Configure Latest News block** from the block's menu.
3. Choose a transition and what to show, then save.

Items without an image use a placeholder. Only images that were uploaded to Moodle are used.

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can be also installed by putting the contents of this directory to

    {your/moodle/dirroot}/blocks/sitastic_news

From Moodle 5.1 on, that is `public/blocks/sitastic_news` in the Moodle directory.

Afterwards, log in to your Moodle site as an admin and go to _Site administration >
Notifications_ to complete the installation.

Alternatively, you can run

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

## Tests ##

    $ vendor/bin/phpunit --testsuite block_sitastic_news_testsuite
    $ php admin/tool/behat/cli/run.php --tags=@block_sitastic_news

GitHub Actions runs these and the Moodle code checks on every push, see `.github/workflows/moodle-ci.yml`.

## License ##

2025 Mossaab Mohamed Ali <mosab@mussaab.com>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
