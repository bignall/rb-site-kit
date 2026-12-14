<?php
/**
 * Plugin settings, in one option (WP Foundation's Settings).
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit;

use RBSiteKit\Vendor\Bignall\WPFoundation\Settings\Settings as Store;
use RBSiteKit\Vendor\Bignall\WPFoundation\Share\ShareLinks;

final class Settings {

	public const OPTION = 'rbsk_settings';

	/** Rows on the support links table. */
	public const SUPPORT_ROWS = 8;

	public const POSITIONS = array( 'after', 'before', 'both', 'none' );

	private static ?Store $store = null;

	public static function store(): Store {
		if ( null === self::$store ) {
			self::$store = new Store( self::OPTION, self::defaults(), array( self::class, 'sanitize' ) );
		}
		return self::$store;
	}

	/**
	 * Where to Buy became Recommendation Shelf, and its wtb_item post type became bignall_rs_item. Once
	 * Recommendation Shelf is running, saved choices that named the old type name the new one.
	 */
	public static function renameItemType(): void {
		$saved = get_option( self::OPTION );
		if ( ! is_array( $saved ) || ! post_type_exists( 'bignall_rs_item' ) ) {
			return;
		}
		$changes = array();
		foreach ( array( 'share_post_types', 'social_post_types' ) as $key ) {
			$types = $saved[ $key ] ?? null;
			if ( is_array( $types ) && in_array( 'wtb_item', $types, true ) ) {
				$types[ array_search( 'wtb_item', $types, true ) ] = 'bignall_rs_item';
				$changes[ $key ]                                    = array_values( array_unique( $types ) );
			}
		}
		if ( $changes ) {
			self::store()->update( $changes );
		}
	}

	public static function get( string $key ): mixed {
		return self::store()->get( $key );
	}

	/**
	 * Plain strings, not translated: this runs before translations can load.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			// Sharing.
			'share_post_types'        => array( 'post', 'bignall_rs_item', 'wtb_item' ),
			'share_position'          => 'after',
			'share_label'             => 'Share this',
			'share_networks'          => array( 'facebook', 'x', 'bluesky', 'threads', 'linkedin', 'pinterest', 'email' ),
			'share_icons'             => 1,
			'share_copy'              => 1,
			'share_native'            => 1,
			'share_tags'              => 1,
			// Support.
			'support_heading'         => 'Support my work',
			'support_text'            => 'Everything here is free. If it helps you, you can support my work with a one-time tip or a few dollars a month.',
			'support_note'            => 'Support payments are not donations and are not tax-deductible.',
			'support_links'           => array(
				array( 'label' => 'Tip', 'amount' => '$1 or more, one time', 'url' => '', 'icon' => 'gift' ),
				array( 'label' => 'Supporter', 'amount' => '$3 a month', 'url' => '', 'icon' => 'heart' ),
				array( 'label' => 'Sponsor', 'amount' => '$10 a month', 'url' => '', 'icon' => 'star' ),
				array( 'label' => 'Patron', 'amount' => '$25 a month', 'url' => '', 'icon' => 'star' ),
			),
			'support_page_url'        => '',
			'support_page_label'      => 'More ways to support',
			'support_hide_empty'      => 0,
			'support_after'           => 0,
			'support_post_types'      => array( 'post' ),
			// Legal pages.
			'legal_owner'             => '',
			'legal_business'          => '',
			'legal_contact_email'     => '',
			'legal_contact_url'       => '',
			'legal_location'          => 'the United States',
			'legal_mailing_list'      => '',
			'legal_analytics'         => '',
			'legal_payments'          => '',
			'legal_affiliates'        => '',
			'legal_amazon'            => 0,
			'legal_comments'          => 1,
			'legal_pages'             => array( 'privacy' => 0, 'terms' => 0, 'affiliate' => 0, 'accessibility' => 0 ),
			'legal_footer_support'    => 1,
			'legal_footer_auto'       => 0,
			// Social posting.
			'social_enabled'          => 0,
			'social_new'              => 1,
			'social_daily'            => 1,
			'social_time'             => '10:00',
			'social_post_types'       => array( 'post' ),
			'social_items'            => 1,
			'social_avoid_days'       => 30,
			'social_disclosure'       => '#ad: I may earn a commission from this link.',
			'bluesky_handle'          => '',
			'bluesky_password'        => '',
			'bluesky_server'          => '',
			'mastodon_server'         => 'https://mastodon.social',
			'mastodon_token'          => '',
			'webhook_url'             => '',
			// Store (FluentCart).
			'store_buy_default'       => '',
			'store_buy_labels'        => array(),
			// General.
			'load_styles'             => 1,
			'remove_data'             => 0,
		);
	}

	/**
	 * @param array<string, mixed> $input   Submitted settings.
	 * @param Store                $current Current settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input, Store $current ): array {
		$flag  = static fn ( string $key ): int => empty( $input[ $key ] ) ? 0 : 1;
		$text  = static fn ( string $key ): string => sanitize_text_field( (string) ( $input[ $key ] ?? '' ) );
		$url   = static fn ( string $key ): string => esc_url_raw( trim( (string) ( $input[ $key ] ?? '' ) ), array( 'https', 'http' ) );
		$types = static function ( string $key ) use ( $input ): array {
			$list = is_array( $input[ $key ] ?? null ) ? $input[ $key ] : array();
			return array_values( array_filter( array_map( 'sanitize_key', $list ), static fn ( string $t ): bool => '' !== $t && post_type_exists( $t ) ) );
		};

		$networks = is_array( $input['share_networks'] ?? null ) ? array_map( 'sanitize_key', $input['share_networks'] ) : array();
		$networks = array_values( array_intersect( ShareLinks::NETWORKS, $networks ) );

		$links = array();
		foreach ( is_array( $input['support_links'] ?? null ) ? $input['support_links'] : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = sanitize_text_field( (string) ( $row['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}
			$icon    = SupportIcons::normalize( sanitize_key( (string) ( $row['icon'] ?? '' ) ) );
			$links[] = array(
				'label'  => $label,
				'amount' => sanitize_text_field( (string) ( $row['amount'] ?? '' ) ),
				'url'    => esc_url_raw( trim( (string) ( $row['url'] ?? '' ) ), array( 'https', 'http' ) ),
				'icon'   => $icon,
			);
		}

		// Button text per FluentCart product. Kept as it was if the Store tab wasn't on the form.
		$buy_labels = (array) $current->get( 'store_buy_labels' );
		if ( is_array( $input['store_buy_labels'] ?? null ) ) {
			$buy_labels = array();
			foreach ( $input['store_buy_labels'] as $id => $label ) {
				$label = sanitize_text_field( (string) $label );
				if ( absint( $id ) && '' !== $label ) {
					$buy_labels[ absint( $id ) ] = $label;
				}
			}
		}

		$position = (string) ( $input['share_position'] ?? 'after' );

		$pages = array();
		foreach ( array( 'privacy', 'terms', 'affiliate', 'accessibility' ) as $key ) {
			$id            = absint( $input['legal_pages'][ $key ] ?? 0 );
			$pages[ $key ] = $id && 'page' === get_post_type( $id ) ? $id : 0;
		}

		return array(
			'share_post_types'     => $types( 'share_post_types' ),
			'share_position'       => in_array( $position, self::POSITIONS, true ) ? $position : 'after',
			'share_label'          => $text( 'share_label' ),
			'share_networks'       => $networks,
			'share_icons'          => $flag( 'share_icons' ),
			'share_copy'           => $flag( 'share_copy' ),
			'share_native'         => $flag( 'share_native' ),
			'share_tags'           => $flag( 'share_tags' ),
			'support_heading'      => $text( 'support_heading' ),
			'support_text'         => sanitize_textarea_field( (string) ( $input['support_text'] ?? '' ) ),
			'support_note'         => sanitize_textarea_field( (string) ( $input['support_note'] ?? '' ) ),
			'support_links'        => $links,
			'support_page_url'     => $url( 'support_page_url' ),
			'support_page_label'   => $text( 'support_page_label' ),
			'support_hide_empty'   => $flag( 'support_hide_empty' ),
			'support_after'        => $flag( 'support_after' ),
			'support_post_types'   => $types( 'support_post_types' ),
			'legal_owner'          => $text( 'legal_owner' ),
			'legal_business'       => $text( 'legal_business' ),
			'legal_contact_email'  => sanitize_email( (string) ( $input['legal_contact_email'] ?? '' ) ),
			'legal_contact_url'    => $url( 'legal_contact_url' ),
			'legal_location'       => $text( 'legal_location' ),
			'legal_mailing_list'   => $text( 'legal_mailing_list' ),
			'legal_analytics'      => $text( 'legal_analytics' ),
			'legal_payments'       => $text( 'legal_payments' ),
			'legal_affiliates'     => $text( 'legal_affiliates' ),
			'legal_amazon'         => $flag( 'legal_amazon' ),
			'legal_comments'       => $flag( 'legal_comments' ),
			'legal_pages'          => $pages,
			'legal_footer_support' => $flag( 'legal_footer_support' ),
			'legal_footer_auto'    => $flag( 'legal_footer_auto' ),
			'social_enabled'       => $flag( 'social_enabled' ),
			'social_new'           => $flag( 'social_new' ),
			'social_daily'         => $flag( 'social_daily' ),
			'social_time'          => preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) ( $input['social_time'] ?? '' ) ) ? (string) $input['social_time'] : '10:00',
			'social_post_types'    => $types( 'social_post_types' ),
			'social_items'         => $flag( 'social_items' ),
			'social_avoid_days'    => max( 1, min( 365, (int) ( $input['social_avoid_days'] ?? 30 ) ) ),
			'social_disclosure'    => $text( 'social_disclosure' ),
			'bluesky_handle'       => self::blueskyHandle( $text( 'bluesky_handle' ), $url( 'bluesky_server' ) ),
			'bluesky_password'     => $current->secret( $input, 'bluesky_password' ),
			'bluesky_server'       => $url( 'bluesky_server' ),
			'mastodon_server'      => $url( 'mastodon_server' ) ?: ( '' !== $text( 'mastodon_server' ) ? esc_url_raw( 'https://' . $text( 'mastodon_server' ) ) : 'https://mastodon.social' ),
			'mastodon_token'       => $current->secret( $input, 'mastodon_token' ),
			'webhook_url'          => esc_url_raw( trim( (string) ( $input['webhook_url'] ?? '' ) ), array( 'https' ) ),
			'store_buy_default'    => array_key_exists( 'store_buy_default', $input ) ? $text( 'store_buy_default' ) : (string) $current->get( 'store_buy_default' ),
			'store_buy_labels'     => $buy_labels,
			'load_styles'          => $flag( 'load_styles' ),
			'remove_data'          => $flag( 'remove_data' ),
		);
	}

	/**
	 * A Bluesky handle as Bluesky expects it: "@name" or "name" on bsky.social becomes
	 * "name.bsky.social". Email addresses and custom-domain handles are kept.
	 *
	 * @param string $handle Handle as typed.
	 * @param string $server Bluesky server, '' for bsky.social.
	 */
	public static function blueskyHandle( string $handle, string $server = '' ): string {
		$handle = strtolower( ltrim( trim( $handle ), '@' ) );
		if ( '' !== $handle && ! str_contains( $handle, '.' ) && ! str_contains( $handle, '@' ) && ( '' === $server || str_contains( $server, 'bsky.social' ) ) ) {
			$handle .= '.bsky.social';
		}
		return $handle;
	}

	/** The site owner's name for the legal pages: the setting, or the site title. */
	public static function owner(): string {
		$owner = (string) self::get( 'legal_owner' );
		return '' !== $owner ? $owner : wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
	}
}
