@local @local_accommodation @javascript
Feature: Accommodation Passport
  In order to give students the time that was agreed
  As the support office
  I enter it once and it applies in every course

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | sara     | Sara      | Example  |
      | tina     | Tina      | Teacher  |
    And the following "courses" exist:
      | fullname | shortname |
      | Biology  | BIO       |
      | History  | HIS       |
    And the following "course enrolments" exist:
      | user | course | role           |
      | sara | BIO    | student        |
      | sara | HIS    | student        |
      | tina | BIO    | editingteacher |
    And the following "activities" exist:
      | activity | name    | course | idnumber | timelimit | duedate         |
      | quiz     | Midterm | BIO    | quiz1    | 3600      |                 |
      | assign   | Essay   | HIS    | assign1  |           | ##tomorrow noon## |

  Scenario: Enter an agreement once, then change and end it
    Given I log in as "admin"
    And I navigate to "Users > Accounts > Accommodation Passport" in site administration
    And I should see "Enter it once. It applies everywhere."
    When I click on "Add a student" "link"
    And I set the field "Student" to "Sara Example"
    And I set the field "Extra time" to "25% (60 minutes become 75)"
    And I set the field "Extra days for assignments" to "2 days"
    And I press "Save and apply"
    Then I should see "Saved and applied in all courses."
    And "Midterm" row "This student" column of "Biology" table should contain "1 hour 15 mins"
    And I should see "Essay"
    # A quiz that a teacher adds later.
    And the following "activities" exist:
      | activity | name  | course | timelimit |
      | quiz     | Final | BIO    | 7200      |
    And I reload the page
    And I should see "2 hours 30 mins"
    And I click on "Change" "link"
    And I set the field "Extra time" to "50% (60 minutes become 90)"
    And I press "Save and apply"
    And I should see "3 hours"
    And I press "End passport"
    And I click on "End passport" "button" in the "End passport" "dialogue"
    And I should see "The passport has ended."
    And I should see "Enter it once. It applies everywhere."

  Scenario: A decision of a teacher stays and the support office sees it
    Given the following "mod_quiz > user overrides" exist:
      | quiz    | user | timelimit |
      | Midterm | sara | 3900      |
    And I log in as "admin"
    And I navigate to "Users > Accounts > Accommodation Passport" in site administration
    And I click on "Add a student" "link"
    And I set the field "Student" to "Sara Example"
    And I press "Save and apply"
    Then I should see "gives less than agreed"
    And I should see "Time limit: 1 hour 5 mins instead of 1 hour 15 mins"
    And I press "Use the passport here"
    And I click on "Use the passport here" "button" in the "Use the passport here" "dialogue"
    And I should not see "gives less than agreed"
    And I should see "1 hour 15 mins"

  Scenario: Teachers see the times but not the passport
    Given the following "local_accommodation > passports" exist:
      | user | extratime | extradays |
      | sara | 25        | 2         |
    When I am on the "Midterm" "mod_quiz > User overrides" page logged in as "tina"
    Then "Sara Example" row "Overrides" column of "generaltable" table should contain "Time limit"
    And I should see "1 hour 15 mins"
    And I am on the "BIO" "enrolled users" page
    And I click on "Sara Example" "link"
    And I should not see "Accommodation Passport"

  Scenario: A student sees the own times
    Given the following "local_accommodation > passports" exist:
      | user | extratime | extradays |
      | sara | 25        | 2         |
    When I log in as "sara"
    And I follow "Profile" in the user menu
    And I click on "My extra time" "link"
    Then I should see "25% extra time"
    And I should see "1 hour 15 mins"

  @_file_upload
  Scenario: Upload a list
    Given I log in as "admin"
    And I navigate to "Users > Accounts > Accommodation Passport" in site administration
    And I click on "Upload a list" "link"
    And I upload "local/accommodation/tests/fixtures/wrong.csv" file to "File" filemanager
    And I press "Save and apply"
    And I should see "Nothing was saved."
    And I should see "Line 3"
    When I upload "local/accommodation/tests/fixtures/list.csv" file to "File" filemanager
    And I press "Save and apply"
    Then I should see "1 passports saved."
    And I run all adhoc tasks
    And I click on "Sara Example" "link"
    And I should see "1 hour 30 mins"
