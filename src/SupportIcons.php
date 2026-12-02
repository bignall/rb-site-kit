<?php
/**
 * Icons for the support buttons: WP Foundation's icons plus a gift, which replaces the old coffee cup.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit;

use RBSiteKit\Vendor\Bignall\WPFoundation\Share\Icons;

final class SupportIcons {

	/** Icons offered for support buttons, in menu order. */
	public const KEYS = array( 'heart', 'gift', 'star', 'link', 'share' );

	/** A wrapped present: box, lid, ribbon and bow (24px outline). */
	private const GIFT = 'M4 11h16v9H4z M3 7h18v4H3z M12 7v13 M12 7C10.5 4 7 3.5 7 5.5 7 7 9.5 7 12 7z M12 7c1.5-3 5-3.5 5-1.5C17 7 14.5 7 12 7z';

	/**
	 * The icon to use for a saved key. Settings saved before 0.2.6 may still say "coffee"; it shows as the gift.
	 *
	 * @param string $key Saved icon key.
	 */
	public static function normalize( string $key ): string {
		$key = 'coffee' === $key ? 'gift' : $key;
		return in_array( $key, self::KEYS, true ) ? $key : '';
	}

	/**
	 * An inline SVG icon, hidden from screen readers, or '' when there's none for the key.
	 *
	 * @param string $key   Icon key.
	 * @param string $class Class on the svg element.
	 * @param int    $size  Width and height in pixels.
	 */
	public static function svg( string $key, string $class, int $size ): string {
		$key = self::normalize( $key );
		if ( 'gift' === $key ) {
			return sprintf(
				'<svg class="%1$s" viewBox="0 0 24 24" width="%2$d" height="%2$d" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="%3$s"/></svg>',
				esc_attr( $class ),
				$size,
				self::GIFT
			);
		}
		return '' !== $key ? Icons::svg( $key, $class, $size ) : '';
	}
}
