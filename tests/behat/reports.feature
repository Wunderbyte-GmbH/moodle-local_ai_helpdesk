@local @local_ai_helpdesk @core_reportbuilder
Feature: Reports of the support requests
  In order to know how fast and how well support requests are answered
  As a manager
  I need custom reports of the requests, their posts and the replies of the AI assistant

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
      | activity | course | name          | intro           |
      | forum    | SUP    | Support forum | Ask us anything |
    And the following "local_ai_helpdesk > supportforums" exist:
      | forum         |
      | Support forum |
    And the following "local_ai_helpdesk > supporters" exist:
      | user       |
      | supporter1 |
    And the following "local_ai_helpdesk > issues" exist:
      | forum         | user     | subject        | description               | supporter  |
      | Support forum | student1 | Printer broken | The printer prints blank. | supporter1 |

  @javascript
  Scenario: A manager creates a report of the support requests
    Given I log in as "admin"
    And I change window size to "large"
    When I navigate to "Reports > Report builder > Custom reports" in site administration
    And I click on "New report" "button"
    And I set the following fields in the "New report" "dialogue" to these values:
      | Name                  | Requests         |
      | Report source         | Support requests |
      | Include default setup | 1                |
    And I click on "Save" "button" in the "New report" "dialogue"
    Then I should see "Printer broken" in the "reportbuilder-table" "table"
    And I should see "Sally Student" in the "reportbuilder-table" "table"
    And I should see "Second level, the platform" in the "reportbuilder-table" "table"
    And I should see "Not yet started" in the "reportbuilder-table" "table"

  Scenario: The posts report exports the conversation of a request
    Given the following "core_reportbuilder > Reports" exist:
      | name  | source                                           | default |
      | Posts | local_ai_helpdesk\reportbuilder\datasource\posts | 1       |
    When I am on the "Posts" "reportbuilder > View" page logged in as "admin"
    Then I should see "Printer broken" in the "reportbuilder-table" "table"
    And I should see "The printer prints blank." in the "reportbuilder-table" "table"
    And I should see "Person who asked" in the "reportbuilder-table" "table"
    And "Download table data as" "select" should exist

  @javascript
  Scenario: The helpdesk menu leads the platform team to the reports
    Given I log in as "supporter1"
    When I click on "AI Helpdesk" "link" in the ".popover-region-helpdesk" "css_element"
    Then "Reports" "link" should exist in the ".popover-region-helpdesk" "css_element"
    And "//div[contains(@class, 'popover-region-helpdesk')]//a[contains(@href, '/reportbuilder/index.php')]" "xpath_element" should exist
