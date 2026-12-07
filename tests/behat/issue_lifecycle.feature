@local @local_ai_helpdesk
Feature: Handling a support issue from creation to closing
  In order to keep track of support requests
  As a supporter
  I need to see, react to, close and reopen issues consistently on every page

  Background:
    Given the following "users" exist:
      | username   | firstname | lastname |
      | supporter1 | Sam       | Support  |
      | student1   | Sally     | Student  |
    And the following "courses" exist:
      | fullname     | shortname |
      | Support area | SUP       |
    And the following "course enrolments" exist:
      | user       | course | role           |
      | supporter1 | SUP    | editingteacher |
      | student1   | SUP    | student        |
    And the following "activities" exist:
      | activity | course | name          | intro          |
      | forum    | SUP    | Support forum | Ask us anything |
    And the following "local_ai_helpdesk > supportforums" exist:
      | forum         |
      | Support forum |
    And the following "local_ai_helpdesk > supporters" exist:
      | user       |
      | supporter1 |
    And the following "local_ai_helpdesk > issues" exist:
      | forum         | user     | subject             |
      | Support forum | student1 | Printer is broken   |

  Scenario: A supporter sees an open issue in the issue list
    Given I log in as "supporter1"
    When I visit "/local/ai_helpdesk/issues.php"
    Then I should see "Printer is broken"

  Scenario: Closing an issue from the issue list moves it to the closed issues
    Given I log in as "supporter1"
    And I visit "/local/ai_helpdesk/issues.php"
    When I press "Close issue" action in the "Printer is broken" report row
    Then I should see "There are no open issues."
    When I click on "Closed" "link" in the "[data-region='issues-tabs']" "css_element"
    Then I should see "🔒 Printer is broken"

  Scenario: A closed issue can be reopened from the issue list
    Given I log in as "supporter1"
    And I visit "/local/ai_helpdesk/issues.php"
    And I press "Close issue" action in the "Printer is broken" report row
    And I click on "Closed" "link" in the "[data-region='issues-tabs']" "css_element"
    When I press "Reopen issue" action in the "Printer is broken" report row
    Then I should see "There are no closed issues."
    When I click on "All open" "link" in the "[data-region='issues-tabs']" "css_element"
    Then I should see "Printer is broken"
    And I should not see "🔒 Printer is broken"

  Scenario: Taking over an issue puts it among the own issues
    Given I log in as "supporter1"
    And I visit "/local/ai_helpdesk/issues.php"
    When I press "Assign to me" action in the "Printer is broken" report row
    And I click on "My issues" "link" in the "[data-region='issues-tabs']" "css_element"
    Then I should see "Sam Support" in the "Printer is broken" "table_row"

  Scenario: A site administrator is let into the issue list the navigation offers them
    # The button and the page used to disagree: an admin who had not also been added to the
    # platform team saw the button and was then refused by the page behind it.
    Given I log in as "admin"
    And "#helpdesk-issues-toggle" "css_element" should exist
    When I click on "#helpdesk-issues-toggle" "css_element"
    Then I should see "Printer is broken"
    And I should not see "Missing required permission"

  Scenario: Someone outside the support team is offered no way in
    Given I log in as "student1"
    Then "#helpdesk-issues-toggle" "css_element" should not exist

  Scenario: Someone outside the support team cannot see the issue list
    Given I log in as "student1"
    When I visit "/local/ai_helpdesk/issues.php"
    Then I should see "Missing required permission"
    And I should not see "Printer is broken"

  @javascript
  Scenario: Closing an issue from the issue page marks it the same way
    Given I log in as "supporter1"
    When I visit "/local/ai_helpdesk/issues.php"
    And I click on "Printer is broken" "link"
    And I click on "Close issue" "link"
    And I click on "Closed" "link" in the "[data-region='issues-tabs']" "css_element"
    And I click on "🔒 Printer is broken" "link"
    Then I should see "Closed" in the "[data-region='issue-summary']" "css_element"
    When I click on "Reopen issue" "link"
    Then I should see "Close issue" in the "[data-region='issue-summary']" "css_element"

  @javascript @accessibility
  Scenario: The issue page shows the facts of the issue and lets the supporter watch it
    Given I log in as "supporter1"
    And I visit "/local/ai_helpdesk/issues.php"
    And the "[data-region='issues-tabs']" "css_element" should meet accessibility standards with "wcag143" extra tests
    When I click on "Printer is broken" "link"
    Then the "[data-region='issue-summary']" "css_element" should meet accessibility standards with "wcag143" extra tests
    Then I should see "Sally Student" in the "[data-region='issue-summary']" "css_element"
    And I should see "Platform support team" in the "[data-region='issue-summary']" "css_element"
    And I should see "Support area" in the "[data-region='issue-summary']" "css_element"
    When I click on "Watch" "link" in the "[data-region='issue-summary']" "css_element"
    Then I should see "Stop watching" in the "[data-region='issue-summary']" "css_element"

  @javascript
  Scenario: A user files a support request through the support form
    Given I log in as "student1"
    And I am on "Support area" course homepage
    When I click on "Support" "link"
    And I set the field "faqread" to "1"
    And I set the field "Subject" to "My screen stays black"
    And I set the field "Describe the problem encountered including the link to the page/course where the problem occured" to "Nothing happens when I log in."
    And I click on "Contact support" "button"
    Then I should see "Success"

  @javascript
  Scenario: The status filter hides the issues that do not match
    Given I log in as "supporter1"
    And I visit "/local/ai_helpdesk/issues.php"
    And I should see "Printer is broken" in the "reportbuilder-table" "table"
    When I click on "Filters" "button"
    And I set the following fields in the "Status" "core_reportbuilder > Filter" to these values:
      | Status operator | Is equal to |
      | Status value    | Ongoing     |
    And I click on "Apply" "button" in the "[data-region='report-filters']" "css_element"
    Then I should not see "Printer is broken"
    When I set the following fields in the "Status" "core_reportbuilder > Filter" to these values:
      | Status value | Not yet started |
    And I click on "Apply" "button" in the "[data-region='report-filters']" "css_element"
    Then I should see "Printer is broken" in the "reportbuilder-table" "table"

  @javascript
  Scenario: A supporter changes the status of an issue from the issue page
    Given I log in as "supporter1"
    And I visit "/local/ai_helpdesk/issues.php"
    And I click on "Printer is broken" "link"
    When I set the field "Change status" to "Ongoing"
    And I wait until the page is ready
    And I visit "/local/ai_helpdesk/issues.php"
    Then I should see "Ongoing" in the "Printer is broken" "table_row"
    And I should not see "Not yet started" in the "Printer is broken" "table_row"

  Scenario: An administrator picks the support forum of a course
    Given the following "activities" exist:
      | activity | course | name             | intro          |
      | forum    | SUP    | Second forum     | Not for support |
    And I log in as "admin"
    And I am on "Support area" course homepage
    When I navigate to "Choose forums for Helpdesk" in current page administration
    Then I should see "Second forum"
    And I should see "Course Supportforum"
    When I click on "enable" "link" in the "Second forum" "table_row"
    Then I should see "disable" in the "Second forum" "table_row"
    When I click on "disable" "link" in the "Second forum" "table_row"
    Then I should not see "disable" in the "Second forum" "table_row"

  Scenario: The person handling an issue links to their profile
    Given the following "users" exist:
      | username  | firstname | lastname |
      | platform1 | Paula     | Platform |
    And the following "local_ai_helpdesk > supporters" exist:
      | user      |
      | platform1 |
    And the following "local_ai_helpdesk > issues" exist:
      | forum         | user     | subject        | supporter  |
      | Support forum | student1 | Mouse is stuck | supporter1 |
    # Somebody other than the assigned person looks at the issue, so the name on the page
    # can only be the link to the assigned person.
    And I log in as "platform1"
    And I visit "/local/ai_helpdesk/issues.php"
    And I click on "Mouse is stuck" "link"
    When I click on "Sam Support" "link"
    Then I should see "User details"
    And I should see "Sam Support"

  @javascript
  Scenario: A supporter hands an issue over through the dialogue
    Given the following "users" exist:
      | username  | firstname | lastname |
      | platform1 | Paula     | Platform |
    And the following "local_ai_helpdesk > supporters" exist:
      | user      |
      | platform1 |
    And I log in as "supporter1"
    And I visit "/local/ai_helpdesk/issues.php"
    And I click on "Printer is broken" "link"
    When I click on "Assign issue" "link"
    And I set the field with xpath "//div[contains(@class, 'modal-body')]//select" to "Paula Platform"
    And I click on "Save changes" "button" in the "Select" "dialogue"
    Then I should see "Paula Platform"

  @javascript
  Scenario: Somebody supporting a course forwards a discussion to the platform team
    Given the following "mod_forum > discussions" exist:
      | forum         | course | user     | name           | message      |
      | Support forum | SUP    | student1 | Beamer is dark | Please help. |
    And I am on the "Support forum" "forum activity" page logged in as "supporter1"
    And I click on "Beamer is dark" "link"
    When I click on "Forward to the platform-support team" "link"
    And I click on "Save changes" "button" in the "Confirm" "dialogue"
    And I visit "/local/ai_helpdesk/issues.php"
    Then I should see "Beamer is dark"
