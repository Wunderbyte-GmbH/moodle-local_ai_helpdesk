@local @local_ai_helpdesk
Feature: Explain the support levels where they are set up
  In order to put people in the right support level
  As an administrator
  I need to see how a request travels from the first level to the platform team

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | manager1 | Mandy     | Manager  |
    And the following "courses" exist:
      | fullname     | shortname |
      | Support area | SUP       |
      | Other school | OTH       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | SUP    | editingteacher |
    And the following "activities" exist:
      | activity | course | name               |
      | forum    | SUP    | Support forum      |
      | forum    | OTH    | Other support desk |
    And the following "local_ai_helpdesk > supportforums" exist:
      | forum              |
      | Support forum      |
      | Other support desk |
    And the following "local_ai_helpdesk > supporters" exist:
      | user     | course |
      | teacher1 | SUP    |
    And the following config values are set as admin:
      | supportmodel | courses | local_ai_helpdesk |

  @javascript @accessibility
  Scenario: The setup shows the levels and the first level support of every support course
    Given I log in as "admin"
    When I visit "/local/ai_helpdesk/setup.php"
    Then I should see "How support works"
    And the "[data-region='support-levels']" "css_element" should meet accessibility standards with "wcag143" extra tests
    And I should see "Support of the course" in the "[data-region='support-levels']" "css_element"
    And I should see "Specialists" in the "[data-region='support-levels']" "css_element"
    And I should see "Terry Teacher" in the "Support area" "table_row"
    And I should see "Nobody: requests go straight to the platform team" in the "Other school" "table_row"
    When I click on "Assign" "link" in the "Other school" "table_row"
    Then I should see "These people answer the support requests filed in this course"
    And I should see "How support works"

  Scenario: The forums of a course explain where their requests go
    Given I log in as "admin"
    When I am on "Support area" course homepage
    And I navigate to "Choose forums for Helpdesk" in current page administration
    Then I should see "A support forum takes the requests of the people enrolled in its course"
    And I should see "How support works"
    When I click on "First level support of this course" "link"
    Then I should see "Terry Teacher"

  Scenario: An area that reads like a level is pointed out
    Given the following "local_ai_helpdesk > supporters" exist:
      | user     | supportlevel |
      | manager1 | 1st Level    |
    And I log in as "admin"
    When I visit "/local/ai_helpdesk/setup.php"
    Then I should see "reads like a support level: Mandy Manager (\"1st Level\")"
    And I should see "Mandy Manager (3rd level: 1st Level)"
    When I visit "/local/ai_helpdesk/choosesupporters.php"
    Then I should see "3rd level" in the "Mandy Manager" "table_row"
    And I should see "This reads like a support level." in the "Mandy Manager" "table_row"
    When I set the field "Area of Mandy Manager" to ""
    And I click on "Save" "button" in the "Mandy Manager" "table_row"
    Then I should see "2nd level" in the "Mandy Manager" "table_row"
    And I should not see "This reads like a support level."
