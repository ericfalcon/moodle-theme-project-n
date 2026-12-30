@theme @theme_projectn
Feature: Project N role-based course navigation
  In order to find the courses relevant to my role
  As a learner or a teacher
  I need to reach my enrolled courses from the Moodle navigation

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | learner1 | Camille   | Martin   | learner1@example.com |
      | teacher1 | Paul      | Durand   | teacher1@example.com |
    And the following "courses" exist:
      | fullname       | shortname | format |
      | Safety at work | SAFE      | topics |
      | Managing a team | TEAM     | topics |
    And the following "activities" exist:
      | activity | course | name        |
      | page     | SAFE   | Welcome     |
      | page     | TEAM   | Introduction |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | learner1 | SAFE   | student        |
      | teacher1 | TEAM   | editingteacher |
    And the users belong to an IOMAD company when IOMAD is installed
    And the following config values are set as admin:
      | theme | projectn |

  Scenario: A learner opens an enrolled course from the dashboard
    Given I log in as "learner1"
    When I visit "/my/"
    Then I should see "Safety at work"
    And I am on "Safety at work" course homepage
    And I should see "Welcome"

  Scenario: A teacher finds a course they teach
    Given I log in as "teacher1"
    When I visit "/my/"
    Then I should see "Managing a team"
    And I am on "Managing a team" course homepage
    And I should see "Introduction"
