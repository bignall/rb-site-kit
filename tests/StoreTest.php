<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use RBSiteKit\Store;

final class StoreTest extends TestCase {

	/** As FluentCart 2.3 prints the buy section on a product page. */
	private const BUY_SECTION = '<div data-fluent-cart-product-pricing-section="" data-product-id="199" class="fct_buy_section"><div class="fct-product-buttons-wrap">
		<a class="fluent-cart-direct-checkout-button wp-block-fluent-cart-buy-section" data-fluent-cart-direct-checkout-button="" data-cart-id="1" href="https://example.com/?fluent-cart=instant_checkout&amp;item_id=1&amp;quantity=1" aria-label="Buy Now - Supporter"> Buy Now </a>
		<button class="fluent-cart-add-to-cart-button" aria-label="Add To Cart - Supporter"><span>Add To Cart</span></button></div></div>';

	public function test_product_label_replaces_text_and_aria_label(): void {
		$seen = array();
		$html = Store::relabel(
			self::BUY_SECTION,
			static function ( int $id, string $current ) use ( &$seen ): string {
				$seen[] = array( $id, $current );
				return 'Support Now';
			}
		);
		$this->assertSame( array( array( 199, 'Buy Now' ) ), $seen );
		$this->assertStringContainsString( 'aria-label="Support Now - Supporter"> Support Now </a>', $html );
		// Add to Cart is left alone.
		$this->assertStringContainsString( 'aria-label="Add To Cart - Supporter"><span>Add To Cart</span>', $html );
		$this->assertStringContainsString( 'item_id=1&amp;quantity=1', $html );
	}

	public function test_empty_label_leaves_button_unchanged(): void {
		$this->assertSame( self::BUY_SECTION, Store::relabel( self::BUY_SECTION, static fn (): string => '' ) );
	}

	public function test_label_is_escaped(): void {
		$html = Store::relabel( self::BUY_SECTION, static fn (): string => 'Tip $5 <now> & "thanks"' );
		$this->assertStringContainsString( '> Tip $5 &lt;now&gt; &amp; &quot;thanks&quot; </a>', $html );
		$this->assertStringContainsString( 'aria-label="Tip $5 &lt;now&gt; &amp; &quot;thanks&quot; - Supporter"', $html );
	}

	public function test_each_card_gets_its_own_product(): void {
		$cards = '<div data-product-id="5"><a data-fluent-cart-direct-checkout-button="" aria-label="Buy Now - A">Buy Now</a></div>'
			. '<div data-product-id="7"><a data-fluent-cart-direct-checkout-button="" aria-label="Buy Now - B"><svg></svg> Buy Now</a></div>';
		$html  = Store::relabel( $cards, static fn ( int $id ): string => 7 === $id ? 'Sponsor' : '' );
		$this->assertStringContainsString( 'aria-label="Buy Now - A">Buy Now</a>', $html );
		$this->assertStringContainsString( 'aria-label="Sponsor - B"><svg></svg> Sponsor</a>', $html );
	}

	public function test_no_product_id_in_html_passes_zero(): void {
		$ids = array();
		Store::relabel(
			'<a class="wp-block-fluent-cart-buy-now-button" data-fluent-cart-direct-checkout-button="" aria-label="Get it">Get it</a>',
			static function ( int $id ) use ( &$ids ): string {
				$ids[] = $id;
				return '';
			}
		);
		$this->assertSame( array( 0 ), $ids );
	}

	public function test_default_text_check(): void {
		$this->assertTrue( Store::isDefaultText( ' Buy Now ' ) );
		$this->assertTrue( Store::isDefaultText( 'buy now' ) );
		$this->assertFalse( Store::isDefaultText( 'Get it' ) );
	}
}
