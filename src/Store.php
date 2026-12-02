<?php
/**
 * FluentCart button text: replace "Buy Now" with your own words, per product or for every product,
 * wherever FluentCart prints its buy buttons (product pages, product cards, the Buy Now block).
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit;

final class Store {

	/** FluentCart's product post type. */
	public const POST_TYPE = 'fluent-products';

	public static function init(): void {
		add_filter( 'render_block', array( self::class, 'filterBlock' ), 20, 2 );
	}

	/**
	 * @param string               $html  Rendered block.
	 * @param array<string, mixed> $block Block data.
	 */
	public static function filterBlock( string $html, array $block ): string {
		if ( ! str_starts_with( (string) ( $block['blockName'] ?? '' ), 'fluent-cart/' ) || ! str_contains( $html, 'data-fluent-cart-direct-checkout-button' ) ) {
			return $html;
		}
		$labels  = (array) Settings::get( 'store_buy_labels' );
		$default = (string) Settings::get( 'store_buy_default' );
		if ( array() === $labels && '' === $default ) {
			return $html;
		}
		$fallback = self::POST_TYPE === get_post_type() ? (int) get_the_ID() : 0;
		return self::relabel(
			$html,
			static function ( int $product_id, string $current ) use ( $labels, $default, $fallback ): string {
				$id    = $product_id ?: $fallback;
				$label = $id ? (string) ( $labels[ $id ] ?? '' ) : '';
				/**
				 * The text for a FluentCart buy button. Return '' to leave it as it is.
				 *
				 * @param string $label   The label from Settings → Site Kit → Store, or ''.
				 * @param int    $id      Product (post) ID, or 0 if it isn't known.
				 * @param string $current The button's text now.
				 */
				$label = (string) apply_filters( 'rbsk_buy_button_label', $label, $id, $current );
				if ( '' !== $label ) {
					return $label;
				}
				// The store-wide default only replaces FluentCart's own wording, not text set on a block.
				return '' !== $default && self::isDefaultText( $current ) ? $default : '';
			}
		);
	}

	/** Whether a button still says FluentCart's "Buy Now". */
	public static function isDefaultText( string $text ): bool {
		$text = strtolower( trim( $text ) );
		return 'buy now' === $text || ( function_exists( '__' ) && strtolower( trim( __( 'Buy Now', 'fluent-cart' ) ) ) === $text );
	}

	/**
	 * Swap the text (and the screen-reader label) of each FluentCart direct-checkout button.
	 *
	 * @param string                       $html   Block HTML.
	 * @param callable(int, string):string $choose Given the product ID (0 if not in the HTML) and the button's
	 *                                             text, returns the new text, or '' to leave that button alone.
	 */
	public static function relabel( string $html, callable $choose ): string {
		return (string) preg_replace_callback(
			'#(<a\b[^>]*\bdata-fluent-cart-direct-checkout-button\b[^>]*>)(.*?)(</a>)#is',
			static function ( array $m ) use ( $html, $choose ): string {
				[ $whole, $offset ] = $m[0];
				$open               = $m[1][0];
				$inner              = $m[2][0];
				$current            = trim( html_entity_decode( (string) preg_replace( '#<[^>]*>#', '', $inner ), ENT_QUOTES ) );
				$label              = $choose( self::productIdBefore( $html, (int) $offset ), $current );
				if ( '' === $label ) {
					return $whole;
				}
				$text = htmlspecialchars( $label, ENT_QUOTES, 'UTF-8' );
				// "Buy Now - Supporter" → "Support Now - Supporter": keep the product name after the dash.
				$open = (string) preg_replace_callback(
					'#\baria-label="([^"]*)"#i',
					static function ( array $a ) use ( $text ): string {
						$suffix = preg_match( '#\s-\s.*$#s', $a[1], $s ) ? $s[0] : '';
						return 'aria-label="' . $text . $suffix . '"';
					},
					$open,
					1
				);
				// Replace the first run of visible text, keeping any icon markup around it.
				$inner = (string) preg_replace( '#(^|>)(\s*)[^<]*?[^<\s][^<]*?(\s*)(?=<|$)#s', '$1$2' . str_replace( array( '\\', '$' ), array( '\\\\', '\$' ), $text ) . '$3', $inner, 1 );
				return $open . $inner . $m[3][0];
			},
			$html,
			-1,
			$count,
			PREG_OFFSET_CAPTURE
		);
	}

	/** The nearest data-product-id before a point in the HTML (product cards each carry their own). */
	private static function productIdBefore( string $html, int $offset ): int {
		if ( preg_match_all( '#data-product-id="(\d+)"#', substr( $html, 0, $offset ), $m ) ) {
			return (int) end( $m[1] );
		}
		return 0;
	}

	/**
	 * FluentCart products, for the settings table.
	 *
	 * @return array<int, string> ID => title.
	 */
	public static function products(): array {
		if ( ! post_type_exists( self::POST_TYPE ) ) {
			return array();
		}
		$products = array();
		$posts    = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'private', 'future' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		foreach ( $posts as $post ) {
			$products[ (int) $post->ID ] = '' !== $post->post_title ? $post->post_title : '#' . $post->ID;
		}
		return $products;
	}
}

