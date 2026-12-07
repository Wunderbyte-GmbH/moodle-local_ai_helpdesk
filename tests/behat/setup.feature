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
    When I click on "Set up AI Helpdesk" "link" in the ".alert-warning" "css_element"
    Then I should see "There is no support forum yet. Requests are sent by e-mail to helpdesk@example.com"
    And I should see "Nobody is in the platform team"
    And I should see "0 of 4 steps done"

  Scenario: The setup creates a support course and fills the platform team
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > AI Helpdesk" in site administration
    When I click on "Start the setup" "link"
    And I press "Use a central forum"
    Then I should see "Saved how requests reach the support team"
    And I should see "Done" in the "[data-step='model']" "css_element"
    When I press "Create a support course"
    Then I should see "The support course is created"
    And "Requests" "link" should exist in the "[data-region='supportforums']" "css_element"
    And I should see "Central" in the "[data-region='supportforums']" "css_element"
    And I should see "Done" in the "[data-step='forum']" "css_element"
    When I press "Add"
    Then I should see "People added to the platform team: 1"
    And I should see "Admin User" in the "[data-region='platformteam']" "css_element"
    And I should see "Not needed" in the "[data-step='firstlevel']" "css_element"
    And I should see "3 of 4 steps done"
    And I navigate to "Users > Accounts > Browse list of users" in site administration
    And I should not see "AI Helpdesk is not set up yet"

  Scenario: Requests going by e-mail on purpose need nothing else
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Set up AI Helpdesk" in site administration
    When I press "Use e-mail only"
    Then I should see "AI Helpdesk is set up."
    And I should see "Not needed: requests are sent by e-mail to helpdesk@example.com"
    And I navigate to "Users > Accounts > Browse list of users" in site administration
    And I should not see "AI Helpdesk is not set up yet"

  @javascript
  Scenario: The setup leads to the forums of an existing course and files a test request
    Given the following "activities" exist:
      | activity | course | name          |
      | forum    | SUP    | Support forum |
    And I log in as "admin"
    And I visit "/local/ai_helpdesk/setup.php"
    And I press "Use forums in courses"
    When I click on "Use a forum of an existing course" "text"
    And I set the field "Course" to "Support area"
    And I press "Choose a forum"
    Then I should see "Choose forums for Helpdesk"
    And I should see "Support forum"
    When I visit "/local/ai_helpdesk/setup.php"
    And I press "File a test request"
    Then I should see "Contact support" in the ".modal-dialog" "css_element"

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
