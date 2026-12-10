@aiplacement @aiplacement_coursetutor @javascript
Feature: Ask the course tutor
  In order to study a course
  As a student
  I need to ask questions and get answers from the course content

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Lucía     | Ruiz     | student1@example.com |
      | teacher1 | Pablo     | Gómez    | teacher1@example.com |
    And the following "courses" exist:
      | fullname                 | shortname | format |
      | Auxiliar administrativo  | AUX       | topics |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | AUX    | student        |
      | teacher1 | AUX    | editingteacher |
    And the following "activities" exist:
      | activity | course | name                     | content                                                    |
      | page     | AUX    | Recursos administrativos | El recurso de alzada se interpone en el plazo de un mes.   |
    And the following config values are set as admin:
      | enabled | 1 | aiplacement_coursetutor |

  Scenario: A student gets course passages when no AI provider is configured
    Given I am on the "Auxiliar administrativo" course page logged in as student1
    When I click on "Ask the course" "button"
    And I set the field "Your question" to "¿Qué plazo tiene el recurso de alzada?"
    And I click on "Ask" "button" in the "#aiplacement-coursetutor-drawer" "css_element"
    Then I should see "These parts of the course match your question" in the "#aiplacement-coursetutor-drawer" "css_element"
    And I should see "Recursos administrativos" in the "#aiplacement-coursetutor-drawer" "css_element"

  Scenario: A teacher reviews the questions asked in the course
    Given I am on the "Auxiliar administrativo" course page logged in as student1
    And I click on "Ask the course" "button"
    And I set the field "Your question" to "¿Qué plazo tiene el recurso de alzada?"
    And I click on "Ask" "button" in the "#aiplacement-coursetutor-drawer" "css_element"
    And I wait until "Recursos administrativos" "link" exists
    And I log out
    When I am on the "Auxiliar administrativo" course page logged in as teacher1
    And I navigate to "Course tutor questions" in current page administration
    Then I should see "¿Qué plazo tiene el recurso de alzada?"
    And I should see "Lucía Ruiz"
    And I should see "Course passages"

  Scenario: The tutor is not offered when the placement is disabled
    Given the following config values are set as admin:
      | enabled | 0 | aiplacement_coursetutor |
    When I am on the "Auxiliar administrativo" course page logged in as student1
    Then "Ask the course" "button" should not exist
