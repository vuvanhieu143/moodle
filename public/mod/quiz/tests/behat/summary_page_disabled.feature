@mod @mod_quiz
Feature: Submit a quiz without its summary page
  As a student
  I want to submit a quiz without an intermediate summary page
  So that short quizzes have a simpler workflow while retaining confirmation

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | T1        | Teacher1 | teacher1@example.com |
      | student1 | S1        | Student1 | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | quiz1     | Questions 1    |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext    |
      | Questions 1      | truefalse | Q1   | First question  |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Q1       | 1    |

  @javascript
  Scenario: Save summary page content from the Questions page
    Given I am on the "Quiz 1" "mod_quiz > Edit" page logged in as "teacher1"
    When I click on "Edit summary of attempt" "button"
    And I set the field "Summary page text" to "Review your answers before submitting."
    And I click on "Save changes" "button" in the "Edit summary of attempt" "dialogue"
    Then I should see "Review your answers before submitting."
    And "Help with Summary of attempt" "help_icon" should exist in the "#quiz-summary-page-settings" "css_element"
    And I reload the page
    And I should see "Review your answers before submitting."
    And I press "Don't use summary page"
    And I should see "Summary of attempt (currently not used)"
    And I should not see "Review your answers before submitting."
    And I press "Use summary page"
    And I should see "Review your answers before submitting."

  @javascript
  Scenario: Show encoded markup as plain text in the summary settings
    Given I am on the "Quiz 1" "mod_quiz > Edit" page logged in as "teacher1"
    When I click on "Edit summary of attempt" "button"
    And I set the field "Summary page text" to "&lt;em&gt;Literal example&lt;/em&gt;"
    And I click on "Save changes" "button" in the "Edit summary of attempt" "dialogue"
    Then ".quiz-summary-page-settings em" "css_element" should not exist
    And I should see "Literal example"
    And I reload the page
    And ".quiz-summary-page-settings em" "css_element" should not exist

  @javascript
  Scenario: Student sees saved content on the summary page before confirming submission
    Given I am on the "Quiz 1" "mod_quiz > Edit" page logged in as "teacher1"
    When I click on "Edit summary of attempt" "button"
    And I set the field "Summary page text" to "Review your answers before submitting."
    And I click on "Save changes" "button" in the "Edit summary of attempt" "dialogue"
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student1"
    And I press "Attempt quiz"
    And I click on "True" "radio" in the "First question" "question"
    And I press "Finish attempt ..."
    Then I should see "Summary of attempt"
    And "Review your answers before submitting." "text" should appear before ".quizsummaryofattempt" "css_element"
    And I press "Submit all and finish"
    And I should see "Submit all your answers and finish?"
    And I should not see "Questions without a response"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "Attempt submitted."
    And I should see "Correct" in the "First question" "question"

  @javascript @editor_tiny
  Scenario: Student can view an image embedded in the summary page
    Given the following "user private files" exist:
      | user     | filepath                                |
      | teacher1 | mod/quiz/tests/fixtures/moodle_logo.jpg |
    And I am on the "Quiz 1" "mod_quiz > Edit" page logged in as "teacher1"
    When I click on "Edit summary of attempt" "button"
    And I click on the "Image" button for the "Summary page text" TinyMCE editor
    And I click on "Browse repositories" "button" in the "Insert image" "dialogue"
    And I click on "Private files" "link" in the ".fp-repo-area" "css_element"
    And I click on "moodle_logo.jpg" "link"
    And I click on "Select this file" "button"
    And I set the field "How would you describe this image to someone who cannot see it?" to "Quiz logo"
    And I click on "Save" "button" in the "Image details" "dialogue"
    And I click on "Save changes" "button" in the "Edit summary of attempt" "dialogue"
    And the image at ".quiz-summary-page-settings img[alt='Quiz logo']" "css_element" should be identical to "mod/quiz/tests/fixtures/moodle_logo.jpg"
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student1"
    And I press "Attempt quiz"
    And I press "Finish attempt ..."
    Then the image at "img[alt='Quiz logo']" "css_element" should be identical to "mod/quiz/tests/fixtures/moodle_logo.jpg"

  @javascript
  Scenario: Confirm submission directly from the last question page
    Given I am on the "Quiz 1" "mod_quiz > Edit" page logged in as "teacher1"
    When I press "Don't use summary page"
    Then I should see "Summary of attempt (currently not used)"
    And I should not see "No additional content"
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student1"
    And I press "Attempt quiz"
    And I click on "True" "radio" in the "First question" "question"
    And I press "Submit all and finish"
    And I should see "Submit all your answers and finish?"
    And I should not see "Questions without a response"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "Attempt submitted."
    And I should see "Correct" in the "First question" "question"
    And ".quizsummaryofattempt" "css_element" should not exist

  @javascript
  Scenario: Cancel direct submission and keep the attempt active
    Given I am on the "Quiz 1" "mod_quiz > Edit" page logged in as "teacher1"
    And I press "Don't use summary page"
    When I am on the "Quiz 1" "mod_quiz > View" page logged in as "student1"
    And I press "Attempt quiz"
    And I click on "True" "radio" in the "First question" "question"
    And I press "Submit all and finish"
    Then I should see "Submit all your answers and finish?"
    And I click on "Cancel" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "Submit all and finish"
    And I should not see "Attempt submitted."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "Attempt submitted."

  @javascript
  Scenario: Confirm submission from the navigation panel and save the current page
    Given the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 2 | C1     | quiz2    |
    And the following "question categories" exist:
      | contextlevel    | reference | name        |
      | Activity module | quiz2     | Questions 2 |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext    |
      | Questions 2      | truefalse | Q2   | Second question |
      | Questions 2      | truefalse | Q3   | Third question  |
    And quiz "Quiz 2" contains the following questions:
      | question | page |
      | Q2       | 1    |
      | Q3       | 2    |
    And I am on the "Quiz 2" "mod_quiz > Edit" page logged in as "teacher1"
    And I press "Don't use summary page"
    When I am on the "Quiz 2" "mod_quiz > View" page logged in as "student1"
    And I press "Attempt quiz"
    And I press "Next page"
    And I click on "Question 1" "link" in the "Quiz navigation" "block"
    And I click on "True" "radio" in the "Second question" "question"
    And I follow "Submit all and finish"
    Then I should see "Submit all your answers and finish?"
    And I should see "Questions without a response: 1"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "Attempt submitted."
    And I should see "Correct" in the "Second question" "question"
    And ".quizsummaryofattempt" "css_element" should not exist

  Scenario: Confirm submission without JavaScript
    Given I am on the "Quiz 1" "mod_quiz > Edit" page logged in as "teacher1"
    And I press "Don't use summary page"
    When I am on the "Quiz 1" "mod_quiz > View" page logged in as "student1"
    And I press "Attempt quiz"
    And I set the field "True" to "1"
    And I press "Submit all and finish"
    Then I should see "Submit your attempt"
    And ".quizsummaryofattempt" "css_element" should not exist
    And I should not see "Attempt submitted."
    And I press "Submit all and finish"
    And I should see "Attempt submitted."
    And I should see "Correct" in the "First question" "question"
