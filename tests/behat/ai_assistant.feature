@local @local_ai_helpdesk
Feature: Replies of the AI assistant to support requests
  In order to get help without waiting for the support team
  As a user
  I need the AI assistant to answer my request, checked by a supporter or on its own

  Background:
    Given the following "users" exist:
      | username   | firstname | lastname |
      | supporter1 | Sam       | Support  |
      | student1   | Sally     | Student  |
    And the following "courses" exist:
      | fullname     | shortname |
      | Support area | SUP       |
      | Help and FAQ | FAQ       |
    And the following "course enrolments" exist:
      | user       | course | role           |
      | supporter1 | SUP    | editingteacher |
      | student1   | SUP    | student        |
      | student1   | FAQ    | student        |
    And the following "activities" exist:
      | activity | course | name           | intro           | content                                                      |
      | forum    | SUP    | Support forum  | Ask us anything |                                                              |
      | page     | FAQ    | Login problems | Logging in      | If you forgot your password, use the link on the login page. |
    And the following "local_ai_helpdesk > supportforums" exist:
      | forum         |
      | Support forum |
    And the following "local_ai_helpdesk > supporters" exist:
      | user       | course |
      | supporter1 | SUP    |
    And I log in as "admin"
    And I visit "/admin/settings.php?section=local_ai_helpdesk_settings"
    And I set the field "Knowledge base courses" to "Help and FAQ (FAQ)"
    And I press "Save changes"
    And I log out
    # After saving the settings page, which offers no choice "behat" for the engine when the Wizard is installed.
    And the following config values are set as admin:
      | aiengine | behat | local_ai_helpdesk |

  Scenario: A supporter changes the reply of the AI assistant and posts it
    Given the following config values are set as admin:
      | aimode | 1 | local_ai_helpdesk |
    And I log in as "student1"
    And I am on "Support area" course homepage
    And I add a new discussion to "Support forum" forum with:
      | Subject | Forgot my password                  |
      | Message | I cannot log in to the other site. |
    And I log out
    And I run all adhoc tasks
    When I log in as "supporter1"
    And I click on "AI replies to review (1)" "link"
    And I should see "Forgot my password"
    And I click on "Review AI reply" "link"
    Then I should see "I cannot log in to the other site."
    And I should see "Knowledge given to the AI"
    And I should see "Login problems"
    And I set the field "Reply" to "Use the **Forgotten password** link."
    And I press "Post reply"
    And I should see "The reply was posted."
    And I should see "Forgotten password"
    And I should see "This reply was written by an AI assistant and checked by Sam Support."
    And I should not see "AI replies to review"
    And I log out
    And I log in as "student1"
    And I am on "Support area" course homepage
    And I follow "Support forum"
    And I follow "Forgot my password"
    And I should see "AI Assistant"
    And I should see "This reply was written by an AI assistant and checked by Sam Support."

  Scenario: A supporter discards the reply of the AI assistant
    Given the following config values are set as admin:
      | aimode | 1 | local_ai_helpdesk |
    And I log in as "student1"
    And I am on "Support area" course homepage
    And I add a new discussion to "Support forum" forum with:
      | Subject | Something unsure happens |
      | Message | Hard to say.             |
    And I log out
    And I run all adhoc tasks
    When I log in as "supporter1"
    And I visit "/local/ai_helpdesk/aireplies.php"
    And I should see "AI unsure"
    And I click on "Review AI reply" "link"
    And I should see "The AI is not sure that this reply answers the request."
    And I press "Discard"
    Then I should see "The reply was discarded."
    And I should see "There are no AI replies waiting for your review."

  Scenario: In automatic mode the AI assistant posts a reply it is sure about
    Given the following config values are set as admin:
      | aimode | 2 | local_ai_helpdesk |
    And I log in as "student1"
    And I am on "Support area" course homepage
    And I add a new discussion to "Support forum" forum with:
      | Subject | Forgot my password                  |
      | Message | I cannot log in to the other site. |
    And I run all adhoc tasks
    When I am on "Support area" course homepage
    And I follow "Support forum"
    And I follow "Forgot my password"
    Then I should see "Automatic answer to: Forgot my password"
    And I should see "This reply was written by an AI assistant."

  @javascript
  Scenario: The support form tells people that an AI may answer
    Given the following config values are set as admin:
      | aimode | 1 | local_ai_helpdesk |
    When I log in as "student1"
    And I am on "Support area" course homepage
    And I click on "Support" "link"
    Then I should see "Your request may first be answered by an AI assistant."

  Scenario: Someone outside the support team cannot review replies
    Given the following config values are set as admin:
      | aimode | 1 | local_ai_helpdesk |
    And I log in as "student1"
    And I am on "Support area" course homepage
    And I add a new discussion to "Support forum" forum with:
      | Subject | Forgot my password |
      | Message | Help!              |
    And I run all adhoc tasks
    When I visit "/local/ai_helpdesk/aireplies.php"
    Then I should see "There are no AI replies waiting for your review."
    And I should not see "AI replies to review ("
