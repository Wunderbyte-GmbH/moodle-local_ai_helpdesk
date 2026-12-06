@local @local_ai_helpdesk
Feature: Tell whether the helpdesk is set up
  In order not to lose support requests
  As an administrator
  I need to be told what is missing for requests to reach the support team

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sally     | Student  |
    And the following "courses" exist:
      | fullname     | shortname |
      | Support area | SUP       |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | SUP    | student |
    And the following config values are set as admin:
      | requestemail | helpdesk@example.com | local_ai_helpdesk |

  Scenario: Without a support forum the administration says that requests go by e-mail
    Given I log in as "admin"
    When I navigate to "Users > Accounts > Browse list of users" in site administration
    Then I should see "AI Helpdesk is not set up yet"
    When I click on "See what is missing" "link"
    Then I should see "There is no support forum yet. Requests are sent by e-mail to helpdesk@example.com"
    And I should see "Nobody is in the platform team"

  Scenario: Once there is a support forum the warning is gone
    Given the following "activities" exist:
      | activity | course | name          |
      | forum    | SUP    | Support forum |
    And the following "local_ai_helpdesk > supportforums" exist:
      | forum         |
      | Support forum |
    When I log in as "admin"
    And I navigate to "Users > Accounts > Browse list of users" in site administration
    Then I should not see "AI Helpdesk is not set up yet"
    And I navigate to "Plugins > Local plugins > AI Helpdesk" in site administration
    And I should see "There is no central support forum"
    And I should see "These support courses have no first level support"
    And "Support area" "link" should exist in the "[data-finding='firstlevel']" "css_element"

  @javascript
  Scenario: The request form says beforehand that the request goes by e-mail
    Given I log in as "student1"
    And I am on "Support area" course homepage
    When I click on "Support" "link"
    Then the field "forum_group" matches value "Send mail to helpdesk@example.com"
    And I should see "There is no support forum for you, so your request is sent by e-mail"
