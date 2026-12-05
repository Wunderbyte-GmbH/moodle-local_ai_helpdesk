@local @local_ai_helpdesk
Feature: Suggesting knowledge while a support request is typed
  In order to solve my problem without waiting for an answer
  As a user
  I need to see content that may answer my question while I type its subject

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sally     | Student  |
    And the following "courses" exist:
      | fullname     | shortname |
      | Support area | SUP       |
      | Help and FAQ | FAQ       |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | SUP    | student |
      | student1 | FAQ    | student |
    And the following "activities" exist:
      | activity | course | name           | intro           | content                                                         |
      | forum    | SUP    | Support forum  | Ask us anything |                                                                 |
      | page     | FAQ    | Login problems | Logging in      | If you forgot your password, use the link on the login page. |
    And the following "local_ai_helpdesk > supportforums" exist:
      | forum         |
      | Support forum |
    And I log in as "admin"
    And I visit "/admin/settings.php?section=local_ai_helpdesk_settings"
    And I set the field "Knowledge base courses" to "Help and FAQ (FAQ)"
    And I press "Save changes"
    And I log out

  @javascript
  Scenario: Typing the subject shows matching content and the Moodle documentation
    Given I log in as "student1"
    And I am on "Support area" course homepage
    When I click on "Support" "link"
    And I set the field "Subject" to "I forgot my password"
    Then I should see "Maybe one of these answers your question:"
    And I should see "Login problems"
    And I should see "use the link on the login page"
    And I should see "Search the Moodle documentation for \"I forgot my password\""

  @javascript
  Scenario: Without suggestions the support form shows none
    Given the following config values are set as admin:
      | knowledgesuggestions | 0 | local_ai_helpdesk |
    And I log in as "student1"
    And I am on "Support area" course homepage
    When I click on "Support" "link"
    And I set the field "Subject" to "I forgot my password"
    Then I should not see "Maybe one of these answers your question:"
