@local @local_emaillog @local_emaillog_screenshots @javascript
Feature: Walk through the email log
  In order to document how the email log is used
  As an administrator
  I need to find, filter and read the emails Moodle has sent

  # This feature doubles as the source of the screenshots in the documentation. To regenerate them, run it with the
  # LOCAL_EMAILLOG_SCREENSHOT_DIR environment variable set to the folder the images should be saved in.
  # Without the variable it runs as a normal test and no images are saved.

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                  |
      | pshah    | Priya     | Shah     | p.shah@example.com     |
      | treid    | Tom       | Reid     | t.reid@example.com     |
      | slearner | Sam       | Learner  | s.learner@example.com  |
      | amorgan  | Alex      | Morgan   | a.morgan@example.com   |
    And the following "local_emaillog > emails" exist:
      | user     | sender   | toaddress             | fromname                  | fromaddress           | subject                                           | bodyhtml                                                                                                                                                                                                                       | bodytext                                                                                                                       | success | errorinfo                                                                              | origin                               | timesent         |
      | amorgan  | pshah    | a.morgan@example.com  | Priya Shah (via Northfield) | noreply@example.com | Fire Safety Induction: Welcome to the course      | <p>Hi Alex,</p><p>Welcome to <strong>Fire Safety Induction</strong>. Please complete the course by the end of the month.</p>                                                                                                    | Hi Alex, Welcome to Fire Safety Induction. Please complete the course by the end of the month.                                 | 0       | SMTP Error: The following recipients failed: a.morgan@example.com: 550 Mailbox unavailable | enrol/manual/lib.php:745             | ##-5 minutes##   |
      | slearner | pshah    | s.learner@example.com | Priya Shah (via Northfield) | noreply@example.com | Fire Safety Induction: Your quiz has been graded | <p>Hi Sam,</p><p>Your attempt at <strong>Fire Safety Quiz</strong> has been graded. You scored <strong>9 out of 10</strong>.</p><p>Priya Shah said: <em>Great work on the evacuation questions.</em></p><p><a href="https://example.com/mod/quiz/review.php">Review your attempt</a></p> | Hi Sam, Your attempt at Fire Safety Quiz has been graded. You scored 9 out of 10. Priya Shah said: Great work on the evacuation questions. | 1 |                                                                                        | mod/quiz/classes/grade_calculator.php:204 | ##-20 minutes## |
      | treid    |          | t.reid@example.com    | Northfield College        | noreply@example.com   | Northfield College: Password reset request        | <p>Hi Tom,</p><p>A password reset was requested for your account. To confirm it, follow the link below.</p><p><a href="https://example.com/login/forgot_password.php">Reset your password</a></p>                              | Hi Tom, A password reset was requested for your account. To confirm it, follow the link below.                                 | 1       |                                                                                        | login/lib.php:116                    | ##-1 hour##      |
      | slearner | pshah    | s.learner@example.com | Priya Shah (via Northfield) | noreply@example.com | Fire Safety Induction: Fire drill on Friday       | <p>There will be a fire drill on Friday at 10am. Please make your way to the assembly point in car park B.</p>                                                                                                                 | There will be a fire drill on Friday at 10am. Please make your way to the assembly point in car park B.                        | 1       |                                                                                        | mod/forum/classes/task/send_user_notifications.php:445 | ##-3 hours## |
      | pshah    |          | p.shah@example.com    | Northfield College        | noreply@example.com   | Northfield College: Assignment submissions        | <p>Hi Priya,</p><p>Sam Learner has submitted <strong>Risk assessment</strong> in Fire Safety Induction.</p>                                                                                                                     | Hi Priya, Sam Learner has submitted Risk assessment in Fire Safety Induction.                                                  | 1       |                                                                                        | mod/assign/locallib.php:8016         | ##-1 day##       |
    And the site is named "Northfield College" for email log screenshots
    And I prepare the browser for email log screenshots

  Scenario: Find, filter and read emails
    # Settings.
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Email log" in site administration
    And I save an email log screenshot "settings" of "#region-main" "css_element"

    # The report.
    When I navigate to "Reports > Email log" in site administration
    Then the following should exist in the "reportbuilder-table" table:
      | Recipient   | Subject                                          | Status |
      | Alex Morgan | Fire Safety Induction: Welcome to the course     | Failed |
      | Sam Learner | Fire Safety Induction: Your quiz has been graded | Sent   |
    And I save an email log screenshot "report" of "#region-main" "css_element"

    # Filtering.
    And I click on "Filters" "button"
    And I set the following fields in the "To address" "core_reportbuilder > Filter" to these values:
      | To address operator | Contains  |
      | To address value    | s.learner |
    And I click on "Apply" "button" in the "[data-region='report-filters']" "css_element"
    And I should see "Fire Safety Induction: Fire drill on Friday" in the "reportbuilder-table" "table"
    And I should not see "Password reset request" in the "reportbuilder-table" "table"
    And I save an email log screenshot "filters" of "#region-main" "css_element"
    And I click on "Filters" "button"

    # Reading an email.
    And I press "View email" action in the "Fire Safety Induction: Your quiz has been graded" report row
    And I should see "Sam Learner" in the "View email" "dialogue"
    And I save an email log screenshot "email" of ".modal-dialog" "css_element"
    And I click on "Close" "button" in the "View email" "dialogue"

    # A failed email.
    And I click on "Filters" "button"
    And I set the following fields in the "To address" "core_reportbuilder > Filter" to these values:
      | To address operator | Contains |
      | To address value    | a.morgan |
    And I click on "Apply" "button" in the "[data-region='report-filters']" "css_element"
    And I click on "Filters" "button"
    And I press "View email" action in the "Fire Safety Induction: Welcome to the course" report row
    And I should see "550 Mailbox unavailable" in the "View email" "dialogue"
    And I save an email log screenshot "failed" of ".modal-dialog" "css_element"
