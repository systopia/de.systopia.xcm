<?php

declare(strict_types = 1);

/**
 * Repeats the dedupe rule tests with core's legacydedupefinder extension, which
 * replaces the search for duplicates and is enabled on sites upgraded to 6.0
 *
 * @group headless
 * @covers CRM_Xcm_Matcher_DedupeRule
 */
class CRM_Xcm_LegacyDedupeRuleTest extends CRM_Xcm_DedupeRuleTest {

  public function setUpHeadless() {
    $headless = \Civi\Test::headless()->installMe(__DIR__);
    if ($this->isLegacyFinderAvailable()) {
      $headless->install('legacydedupefinder');
    }
    return $headless->apply();
  }

  protected function setUp(): void {
    parent::setUp();
    if (!$this->isLegacyFinderAvailable()) {
      static::markTestSkipped('The legacydedupefinder extension is not available.');
    }
  }

  private function isLegacyFinderAvailable(): bool {
    return in_array('legacydedupefinder', CRM_Extension_System::singleton()->getFullContainer()->getKeys(), TRUE);
  }

}
