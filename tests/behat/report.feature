@local @local_emaillog @javascript
Feature: See the emails Moodle has sent
  In order to find out what email someone was sent
  As an administrator
  I need to search the email log and read the emails in it

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
      | student2 | Tess      | Two      | student2@example.com |
    And the following "local_emaillog > emails" exist:
      | user     | toaddress            | subject           | bodytext         | bodyhtml                 | success | errorinfo          |
      | student1 | student1@example.com | Welcome Sam       | Hello Sam plain  | <p>Hello Sam in HTML</p> | 1       |                    |
      | student2 | student2@example.com | Reminder for Tess | Hello Tess plain |                          | 0       | Connection refused |
    And I log in as "admin"
    And I navigate to "Reports > Email log" in site administration

  Scenario: The log lists every email
    Then the following should exist in the "reportbuilder-table" table:
      | Recipient    | To address           | Subject           | Status |
      | Sam Student  | student1@example.com | Welcome Sam       | Sent   |
      | Tess Two     | student2@example.com | Reminder for Tess | Failed |

  Scenario: Filter the log
    When I click on "Filters" "button"
    And I set the following fields in the "To address" "core_reportbuilder > Filter" to these values:
      | To address operator | Contains |
      | To address value    | student2 |
    And I click on "Apply" "button" in the "[data-region='report-filters']" "css_element"
    Then I should see "Filters applied"
    And I should see "Reminder for Tess" in the "reportbuilder-table" "table"
    And I should not see "Welcome Sam" in the "reportbuilder-table" "table"

  Scenario: Open an email in a popup
    When I press "View email" action in the "Welcome Sam" report row
    Then I should see "student1@example.com" in the "View email" "dialogue"
    And I should see "Sam Student" in the "View email" "dialogue"
    And "iframe[sandbox]" "css_element" should exist in the "View email" "dialogue"
    And I click on "Plain text version" "text" in the "View email" "dialogue"
    And I should see "Hello Sam plain" in the "View email" "dialogue"

  Scenario: A failed email shows why it failed
    When I press "View email" action in the "Reminder for Tess" report row
    Then I should see "Connection refused" in the "View email" "dialogue"
    And I should see "Hello Tess plain" in the "View email" "dialogue"
    And "iframe" "css_element" should not exist in the "View email" "dialogue"

  Scenario: A manager sees the details of emails but not their content
    Given the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | student2 | manager | System       |           |
    And I log out
    And I log in as "student2"
    And I navigate to "Reports > Email log" in site administration
    When I press "View email" action in the "Welcome Sam" report row
    Then I should see "student1@example.com" in the "View email" "dialogue"
    And I should see "You don't have permission to see the content of emails." in the "View email" "dialogue"
    And I should not see "Plain text version" in the "View email" "dialogue"
    And "iframe" "css_element" should not exist in the "View email" "dialogue"

  Scenario: Choose how much of each email to keep
    When I navigate to "Plugins > Local plugins > Email log" in site administration
    Then the field "Store email bodies" matches value "First 20,000 characters"
    And the field "Keep emails for" matches value "30 days"
    And the field "Keep email bodies for" matches value "7 days"
    And I set the field "Don't store bodies from" to "not a function!"
    And I press "Save changes"
    And I should see "\"not a function!\" is not a function name or Class::method."
    And I set the field "Don't store bodies from" to "\mod_example\task\send_codes::execute"
    And I press "Save changes"
    And I should see "Changes saved"
