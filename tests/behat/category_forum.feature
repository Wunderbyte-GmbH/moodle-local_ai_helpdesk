@local @local_ai_helpdesk
Feature: A support forum for the courses of a category
  In order to look after the support of a whole faculty
  As a manager of its category
  I want its courses to share one support forum

  Background:
    Given the following "categories" exist:
      | name           | category | idnumber |
      | Faculty of Law | 0        | FAC      |
      | Institute      | FAC      | INST     |
      | Medicine       | 0        | MED      |
    And the following "courses" exist:
      | fullname    | shortname | category |
      | Law support | LAWSUP    | FAC      |
      | Civil law   | CIVIL     | INST     |
      | Anatomy     | ANAT      | MED      |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | forum    | Ask us | LAWSUP | askus    |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mandy     | Manager  | manager1@example.com |
      | teacher1 | Terry     | Teacher  | teacher1@example.com |
      | student1 | Sally     | Student  | student1@example.com |
      | student2 | Sam       | Student  | student2@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | Category     | FAC       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | LAWSUP | editingteacher |
      | student1 | CIVIL  | student        |
      | student2 | CIVIL  | student        |

  Scenario: The manager of a category chooses its support forum, which its subcategories use too
    Given I log in as "manager1"
    And I am on the "FAC" "category" page
    When I navigate to "Support forum of the category" in current page administration
    Then I should see "No support forum serves this category." in the "[data-region='categoryforum-current']" "css_element"
    When I set the field "Support forum" to "Law support: Ask us"
    And I press "Save changes"
    Then I should see "The support forum of the category is saved."
    And I should see "file their requests in Ask us in the course Law support" in the "[data-region='categoryforum-current']" "css_element"
    And the field "Support forum" matches value "Law support: Ask us"
    And I am on the "INST" "category" page
    And I navigate to "Support forum of the category" in current page administration
    And I should see "Its courses use that of the category Faculty of Law: Ask us" in the "[data-region='categoryforum-current']" "css_element"
    And I should see "There is no forum in the courses of this category yet."
    And I am on the "FAC" "category" page
    And I navigate to "Support forum of the category" in current page administration
    And I set the field "Support forum" to "None of its own"
    And I press "Save changes"
    And I should see "No support forum serves this category." in the "[data-region='categoryforum-current']" "css_element"

  @javascript
  Scenario: Students of a course in the category file requests there, each in a group of their own
    Given the following "local_ai_helpdesk > supportforums" exist:
      | forum  | category |
      | Ask us | FAC      |
    And the following "local_ai_helpdesk > supporters" exist:
      | user     | course |
      | teacher1 | LAWSUP |
    And the following config values are set as admin:
      | faqread | 0 | local_ai_helpdesk |
    And I log in as "student1"
    And I am on "Civil law" course homepage
    When I click on "Support" "link"
    And I set the field "Subject" to "Sally cannot print"
    And I set the field "Describe the problem encountered including the link to the page/course where the problem occured" to "The printer says no."
    And I click on "Contact support" "button" in the ".modal-dialog" "css_element"
    Then I should see "Success"
    And I log out
    And I log in as "student2"
    And I am on "Civil law" course homepage
    And I click on "Support" "link"
    And I set the field "Subject" to "Sam cannot log in"
    And I set the field "Describe the problem encountered including the link to the page/course where the problem occured" to "The password is wrong."
    And I click on "Contact support" "button" in the ".modal-dialog" "css_element"
    And I should see "Success"
    And I am on the "askus" "forum activity" page
    And I should see "Sam cannot log in"
    And I should not see "Sally cannot print"
    And I log out
    And I log in as "teacher1"
    And I am on the "askus" "forum activity" page
    And I should see "Sally cannot print"
    And I should see "Sam cannot log in"
