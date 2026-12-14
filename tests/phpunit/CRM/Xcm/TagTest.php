<?php

declare(strict_types = 1);

use Civi\Api4\EntityTag;
use Civi\Api4\Tag;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;

/**
 * Tests tagging created and matched contacts
 *
 * @group headless
 * @covers CRM_Xcm_MatchingEngine
 */
class CRM_Xcm_TagTest extends CRM_Xcm_TestBase implements HeadlessInterface, TransactionalInterface {

  public function testTagIsAddedOnce(): void {
    $tagId = Tag::create(FALSE)
      ->setValues(['name' => 'XCM Test', 'used_for' => ['civicrm_contact']])
      ->execute()
      ->single()['id'];
    $this->setXCMRules(['CRM_Xcm_Matcher_EmailOnlyMatcher']);
    $this->setPostprocessing(['created_add_tag' => $tagId, 'matched_add_tag' => $tagId]);

    $contactId = $this->assertAPI3('Contact', 'getorcreate', ['email' => 'tag@example.org'])['id'];
    $this->assertXCMLookup(['email' => 'tag@example.org'], $contactId);

    $tags = EntityTag::get(FALSE)
      ->addWhere('entity_table', '=', 'civicrm_contact')
      ->addWhere('entity_id', '=', $contactId)
      ->execute()
      ->column('tag_id');
    static::assertSame([$tagId], $tags);
  }

  private function setPostprocessing(array $postprocessing): void {
    $config = CRM_Xcm_Configuration::getConfigProfile();
    $config->setPostprocessing($postprocessing);
    $config->store();
  }

}
