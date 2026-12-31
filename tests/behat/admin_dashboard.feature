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
