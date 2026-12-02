<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use RBSiteKit\SupportIcons;

final class SupportIconsTest extends TestCase {

	public function test_old_coffee_setting_becomes_gift(): void {
		$this->assertSame( 'gift', SupportIcons::normalize( 'coffee' ) );
		$this->assertSame( 'gift', SupportIcons::normalize( 'gift' ) );
	}

	public function test_coffee_is_not_offered(): void {
		$this->assertNotContains( 'coffee', SupportIcons::KEYS );
		$this->assertContains( 'gift', SupportIcons::KEYS );
	}

	public function test_unknown_or_empty_key_has_no_icon(): void {
		$this->assertSame( '', SupportIcons::normalize( 'rocket' ) );
		$this->assertSame( '', SupportIcons::normalize( '' ) );
	}
}
