# Changes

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
