@theme @theme_projectn
Feature: Project N administration task cockpit
  In order to find administration tasks quickly
  As a site administrator
  I need an accessible entry point to native administration areas

  Background:
    Given the following config values are set as admin:
      | theme | projectn |

  Scenario: A site administrator opens the Project N administration cockpit
    Given I log in as "admin"
    When I visit "/theme/projectn/admin.php"
    Then I should see "Administration"
    And I should see "Search administration"
    And I should see "Native administration tree"

  Scenario: A learner cannot open the platform administration cockpit
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | learner1 | Camille   | Martin   | learner1@example.com |
    And the users belong to an IOMAD company when IOMAD is installed
    And I log in as "learner1"
    When I visit "/theme/projectn/admin.php"
    Then I should see "You do not have permission to do this."
