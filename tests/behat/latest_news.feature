@block @block_latest_news
Feature: Latest News block
  In order to keep up with a course
  As a student
  I can open announcements from the Latest News block and stop it from moving

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | One      |
      | student1 | Student   | One      |
    And the following "courses" exist:
      | fullname | shortname | newsitems |
      | Course 1 | C1        | 5         |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "mod_forum > discussions" exist:
      | user     | forum         | name         | message              |
      | teacher1 | Announcements | First story  | Body of first story  |
    And the following "mod_forum > posts" exist:
      | user     | parentsubject | subject | message |
      | teacher1 | First story   | Reply 1 | Reply 1 |
      | teacher1 | First story   | Reply 2 | Reply 2 |
    And the following "mod_forum > discussions" exist:
      | user     | forum         | name         | message              |
      | teacher1 | Announcements | Second story | Body of second story |
    And the following "blocks" exist:
      | blockname   | contextlevel | reference | pagetypepattern | defaultregion |
      | latest_news | Course       | C1        | course-view-*   | side-pre      |

  Scenario: An announcement in the block opens its own discussion
    When I am on the "Course 1" course page logged in as "student1"
    And I click on "Second story" "link" in the "Latest News" "block"
    Then I should see "Body of second story"

  @javascript
  Scenario: Moving news can be paused and started again
    When I am on the "Course 1" course page logged in as "student1"
    And I click on "Pause moving news" "button" in the "Latest News" "block"
    Then "Play moving news" "button" should exist in the "Latest News" "block"
    And I click on "Play moving news" "button" in the "Latest News" "block"
    And "Pause moving news" "button" should exist in the "Latest News" "block"

  @javascript
  Scenario: A teacher changes how the news looks and turns the author on and off
    Given I am on the "Course 1" course page logged in as "teacher1"
    And I turn editing mode on
    When I configure the "Latest News" block
    And I expand all fieldsets
    And I press "Thumbnail list (static)"
    And I set the field "Display Author" to "1"
    And I press "Save changes"
    Then I should see "Teacher One" in the "Latest News" "block"
    And "Pause moving news" "button" should not exist in the "Latest News" "block"
    And I configure the "Latest News" block
    And I set the field "Display Author" to "0"
    And I press "Save changes"
    And I should not see "Teacher One" in the "Latest News" "block"

  @javascript
  Scenario: A teacher adds summaries and a link to all announcements
    Given I am on the "Course 1" course page logged in as "teacher1"
    And I turn editing mode on
    When I configure the "Latest News" block
    And I expand all fieldsets
    And I press "Thumbnail list (static)"
    And I set the following fields to these values:
      | Summary           | Short  |
      | Mark as new for   | 7 days |
      | Link to all items | 1      |
    And I press "Save changes"
    Then I should see "Body of second story" in the "Latest News" "block"
    And I should see "New" in the ".news-badge--new" "css_element"
    And I click on "View all" "link" in the "Latest News" "block"
    And I should see "First story" in the "region-main" "region"

  @javascript
  Scenario: A paused ticker still lets people reach every story
    Given I am on the "Course 1" course page logged in as "teacher1"
    And I turn editing mode on
    And I configure the "Latest News" block
    And I expand all fieldsets
    And I press "Ticker (horizontal, continuous)"
    And I press "Save changes"
    When I click on "Next news item" "button" in the "Latest News" "block"
    Then "Play moving news" "button" should exist in the "Latest News" "block"
    And "Previous news item" "button" should be visible

  @javascript
  Scenario: A teacher searches for a course to show
    Given I am on the "Course 1" course page logged in as "teacher1"
    And I turn editing mode on
    When I configure the "Latest News" block
    And I expand all fieldsets
    And I press "Thumbnail list (static)"
    And I click on "Courses" "radio"
    And I set the field "Courses" in the "#fitem_id_config_courses" "css_element" to "Course 1"
    And I press "Save changes"
    Then I should see "Course 1" in the "Latest News" "block"
    And I configure the "Latest News" block
    And I expand all fieldsets
    And I should see "Course 1" in the "#id_configcontentheader" "css_element"
