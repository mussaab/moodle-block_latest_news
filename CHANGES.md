# Changes

## 1.0 (2026122305)

First version under the name Sitastic News. The plugin was called Latest News before, and its component
name is now `block_sitastic_news` (before: `block_latest_news`).

* Moodle treats it as a new plugin: Latest News is not updated automatically. Install Sitastic News, add the block again
  where it is needed, then uninstall `block_latest_news`.
* The heading above the news is still "Latest News" unless another title is set.
* The Sitastic filter and the Sitastic Builder need their versions of 23 December 2026 or later. The placeholder in content is
  still `[[latest_news ...]]`.

# Earlier versions, named Latest News

## 1.1.1 (2026122304)

Privacy and permissions:

* Showing the block no longer creates an announcements forum in courses that have none.
* Images are only used if they were uploaded to Moodle. Some addresses could make the browser contact another server.
* Blog posts that the blog page would not open for a person, such as drafts of others, are not shown in the block either.
* After restoring a course on another site, a block that was limited to one blog tag shows no posts until a tag is chosen,
  instead of all posts.

Moving news:

* Tickers have previous and next buttons, and a paused headline bar can be scrolled, so every item can be reached.
* News can be scrolled when scripts are not available.
* A paused ticker always starts again.
* The icon in the header stops moving after a few seconds.

Other fixes:

* Summaries that contain "<" or ">" are shortened correctly.
* The settings form and category blocks are fast on sites with thousands of courses.
* Editing an old announcement no longer marks it as "New".
* The help tells which views show fewer items than the chosen number.
* The licence of Swiper is included.

## 1.1.0 (2026122303)

Works with Moodle 5.0 or later. Tested on 5.0, 5.1, 5.2 and 5.3.

New options, all off by default:

* Summary: the start of the text under each title.
* Topic label: the first tag of an announcement or blog post, or the category of a course.
* "New" label for items from the last days.
* Pinned announcements first.
* Link to all items.

## 1.0.0 (2026122302)

* First stable release, tested on Moodle 5.0 and 5.1.

## 0.4.0 (2026122301)

* Layouts adapt to the width of the block, so all of them fit in a sidebar.
* "Display dates" and "Display author" can be switched off again.
* The image / text ratio works, and is only offered for the transitions that use it.
* A blank font size means the normal size, and sizes outside the allowed range are reported.
* Course and category choices are kept when another content type is selected.
* Images on other servers are no longer loaded, so readers' addresses are not shared with those servers.
* Restoring a course on another site no longer keeps course, category and tag choices that belong to the old site.
* Screen readers no longer read every title twice.
* The settings form no longer uses inline scripts.
* Automated tests run on every push.

## 0.3.0 (2026122300)

* Announcement links open the right discussion.
* Pause, previous and next buttons for moving news, and no automatic movement for people who prefer reduced motion.
* Courses are shown to everyone who may see them in the course list, enrolled or not.
