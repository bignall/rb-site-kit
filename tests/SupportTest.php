<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use RBSiteKit\Support;

final class SupportTest extends TestCase {

	private const HOME = 'https://example.com/';

	public function test_links_to_this_site_are_not_external(): void {
		$this->assertFalse( Support::isExternal( 'https://example.com/item/tip/', self::HOME ) );
		$this->assertFalse( Support::isExternal( 'https://www.example.com/item/tip/', self::HOME ) );
		$this->assertFalse( Support::isExternal( 'HTTPS://Example.com/item/tip/', self::HOME ) );
		$this->assertFalse( Support::isExternal( '/item/tip/', self::HOME ) );
	}

	public function test_links_to_other_sites_are_external(): void {
		$this->assertTrue( Support::isExternal( 'https://www.supportnow.org/someone', self::HOME ) );
		$this->assertTrue( Support::isExternal( 'https://shop.example.com/', self::HOME ) );
		$this->assertTrue( Support::isExternal( 'https://example.com.evil.test/', self::HOME ) );
	}
}
