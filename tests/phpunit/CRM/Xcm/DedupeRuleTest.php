<?php

declare(strict_types = 1);

use Civi\Api4\DedupeRule;
use Civi\Api4\DedupeRuleGroup;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;

/**
 * Tests matching with CiviCRM's dedupe rules
 *
 * @group headless
 * @covers CRM_Xcm_Matcher_DedupeRule
 */
class CRM_Xcm_DedupeRuleTest extends CRM_Xcm_TestBase implements HeadlessInterface, TransactionalInterface {

  protected function setUp(): void {
    parent::setUp();
    if (version_compare(CRM_Utils_System::version(), '6.0', '<')) {
      static::markTestSkipped('Dedupe rules need the "match_params" parameter of CiviCRM 6.0.');
    }
  }

  protected function tearDown(): void {
    CRM_Core_Config::singleton()->userPermissionClass->permissions = NULL;
    parent::tearDown();
  }

  /**
   * Contacts the current user isn't allowed to see are matched, too.
   */
  public function testPermissions(): void {
    $ruleId = $this->createRule(['first_name' => 'civicrm_contact', 'last_name' => 'civicrm_contact']);
    $this->setXCMRules(["DEDUPE_$ruleId"]);
    $contact = $this->createContactWithRandomEmail(['first_name' => 'Aaron', 'last_name' => 'Aaronson']);

    CRM_Core_Config::singleton()->userPermissionClass->permissions = ['access CiviCRM'];
    $this->assertXCMLookup(['first_name' => 'Aaron', 'last_name' => 'Aaronson'], $contact['id']);
  }

  /**
   * Without any data for the rule nothing is matched.
   */
  public function testNoData(): void {
    $ruleId = $this->createRule(['first_name' => 'civicrm_contact', 'last_name' => 'civicrm_contact']);
    $this->setXCMRules(["DEDUPE_$ruleId"]);
    $this->createContactWithRandomEmail(['first_name' => 'Aaron', 'last_name' => 'Aaronson']);
    $this->createContactWithRandomEmail(['first_name' => 'Aaron', 'last_name' => 'Aaronson']);

    $result = $this->assertAPI3('Contact', 'createifnotexists', ['contact_type' => 'Individual', 'match_only' => 1]);
    static::assertNull(reset($result['values'])['contact_id']);
  }

  /**
   * The rule gets the normalised number, not the submitted one.
   */
  public function testPhoneNumeric(): void {
    $this->setXCMRules(['DEDUPE_' . $this->createRule(['phone_numeric' => 'civicrm_phone'])]);
    $contact = $this->createContactWithRandomEmail();
    $this->assertAPI3('Phone', 'create', ['contact_id' => $contact['id'], 'phone' => '+43 680 1337199']);

    $this->assertXCMLookup(['phone' => '0680 1337199', 'phone_numeric' => '436801337199'], $contact['id']);
  }

  public function testBirthDate(): void {
    $this->setXCMRules(['DEDUPE_' . $this->createRule(['birth_date' => 'civicrm_contact'])]);
    $contact = $this->createContactWithRandomEmail(['birth_date' => '1980-05-17']);

    $this->assertXCMLookup(['birth_date' => '17.05.1980'], $contact['id']);
  }

  /**
   * @param array<string, string> $fields
   *   Field name => table name
   *
   * @return int
   *   ID of a rule group that requires all fields to match
   */
  private function createRule(array $fields): int {
    $ruleGroupId = DedupeRuleGroup::create(FALSE)
      ->setValues([
        'contact_type' => 'Individual',
        'used' => 'General',
        'threshold' => 10 * count($fields),
        'name' => 'xcm_test',
        'title' => 'XCM Test',
      ])
      ->execute()
      ->single()['id'];
    foreach ($fields as $field => $table) {
      DedupeRule::create(FALSE)
        ->setValues([
          'dedupe_rule_group_id' => $ruleGroupId,
          'rule_table' => $table,
          'rule_field' => $field,
          'rule_weight' => 10,
        ])
        ->execute();
    }

    return $ruleGroupId;
  }

}
