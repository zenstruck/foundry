Feature: Table values converted with the Doctrine type of the property

  Scenario: Can create and assert a value object mapped with a custom Doctrine type
    Given there is an "entity with value object" named "account" with:
      | currency | secondaryCurrency |
      | USD      | null              |
    When I am on "/"
    Then "entity with value object" named "account" should have properties:
      | currency | secondaryCurrency |
      | USD      | null              |
    And an "entity with value object" should exist with:
      | currency |
      | USD      |
    And no "entity with value object" should exist with:
      | currency |
      | GBP      |

  Scenario: Can create several objects with value objects
    Given there are "entities with value object" with:
      | _ref | currency | secondaryCurrency |
      | A    | USD      | EUR               |
      | B    | JPY      | null              |
    Then 2 "entities with value object" should exist
    And "entity with value object" named B should have properties:
      | currency | secondaryCurrency |
      | JPY      | null              |

  Scenario: Wrong assertion on a value object correctly handled (!)
    Given there is an "entity with value object" named "account" with:
      | currency |
      | USD      |
    Then "entity with value object" named "account" should have properties:
      | currency |
      | EUR      |
    Then an "AssertionFailedError" exception should be thrown matching pattern "/USD(.*)EUR|EUR(.*)USD/s"

  Scenario: Invalid value for a custom Doctrine type is handled (!)
    Given there is an "entity with value object" with:
      | currency |
      | usd      |
    Then an "InvalidObjectParameter" exception should be thrown containing message "Invalid value given \"usd\" for Doctrine type \"currency\", at column \"currency\": Invalid currency code \"usd\"."

  Scenario: Can create and assert uids mapped with the Symfony Doctrine types
    Given there is an "entity with uid columns" named "uids" with:
      | uuid                                 | ulid                       |
      | 0190e2c6-4d8a-7c1e-9b3a-2f6d8e1a4b5c | 01J3HCCKCA7Y0N5MJYFQ0FCFSA |
    When I am on "/"
    Then "entity with uid columns" named "uids" should have properties:
      | uuid                                 | ulid                       |
      | 0190e2c6-4d8a-7c1e-9b3a-2f6d8e1a4b5c | 01J3HCCKCA7Y0N5MJYFQ0FCFSA |
    And an "entity with uid columns" should exist with:
      | uuid                                 |
      | 0190e2c6-4d8a-7c1e-9b3a-2f6d8e1a4b5c |
