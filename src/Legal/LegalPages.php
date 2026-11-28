<?php
/**
 * Legal pages: which page is which (Settings → Legal), a button that makes draft pages from the
 * templates for any that are missing, and footer links through [rbsk_legal_links].
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit\Legal;

use RBSiteKit\App;
use RBSiteKit\Settings;

final class LegalPages {

	public const ACTION = 'rbsk_make_legal_pages';

	public const KEYS = array( 'privacy', 'terms', 'affiliate', 'accessibility' );

	public static function init(): void {
		add_shortcode( 'rbsk_legal_links', array( self::class, 'shortcode' ) );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'make' ) );
		if ( Settings::get( 'legal_footer_auto' ) ) {
			add_action( 'wp_footer', array( self::class, 'printFooter' ), 5 );
		}
	}

	/**
	 * The page chosen for a key, if it still exists (any status but trash), else 0.
	 *
	 * @param string $key privacy, terms, affiliate or accessibility.
	 */
	public static function pageId( string $key ): int {
		$pages = (array) Settings::get( 'legal_pages' );
		$id    = (int) ( $pages[ $key ] ?? 0 );
		if ( $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return $id;
		}
		if ( 'privacy' === $key ) {
			$wp = (int) get_option( 'wp_page_for_privacy_policy' );
			if ( $wp && 'page' === get_post_type( $wp ) && 'trash' !== get_post_status( $wp ) ) {
				return $wp;
			}
		}
		return 0;
	}

	/**
	 * An existing page with the template's slug, so a page made by hand is used, not duplicated.
	 *
	 * @param string $slug Slug.
	 */
	public static function findBySlug( string $slug ): int {
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'name'           => $slug,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Use existing pages where they can be found, and make drafts of the rest. Never changes a
	 * page that already exists. With $only, makes a new draft of that one page from the template
	 * even when it has a page. The old page is kept and stays linked until you pick the new one
	 * under Settings → Legal, so the footer never loses a link to an unpublished draft.
	 *
	 * @param string $only One key to remake, or '' for every missing page.
	 * @return array{made: list<int>, found: list<int>}
	 */
	public static function makeMissing( string $only = '' ): array {
		$pages  = (array) Settings::get( 'legal_pages' );
		$result = array( 'made' => array(), 'found' => array() );
		foreach ( Templates::pages() as $key => $page ) {
			if ( '' !== $only && $only !== $key ) {
				continue;
			}
			if ( '' === $only && self::pageId( $key ) ) {
				$pages[ $key ] = self::pageId( $key );
				continue;
			}
			$id = '' === $only ? self::findBySlug( $page['slug'] ) : 0;
			if ( $id ) {
				$result['found'][] = $id;
			} else {
				$id = wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'draft',
						'post_title'   => $page['title'],
						'post_name'    => $page['slug'],
						'post_content' => Templates::content( $key ),
					),
					true
				);
				if ( is_wp_error( $id ) ) {
					continue;
				}
				$result['made'][] = (int) $id;
			}
			$current = self::pageId( $key );
			if ( ! $current || 'publish' !== get_post_status( $current ) ) {
				$pages[ $key ] = (int) $id;
			}
			if ( 'privacy' === $key && ! get_option( 'wp_page_for_privacy_policy' ) ) {
				update_option( 'wp_page_for_privacy_policy', (int) $id );
			}
		}
		Settings::store()->update( array( 'legal_pages' => $pages ) );
		return $result;
	}

	/** The "Make draft pages" button. */
	public static function make(): void {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'rb-site-kit' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$only   = isset( $_POST['only'] ) ? sanitize_key( wp_unslash( $_POST['only'] ) ) : '';
		$result = self::makeMissing( in_array( $only, self::KEYS, true ) ? $only : '' );
		$plugin = App::plugin();
		if ( null !== $plugin ) {
			$items = array();
			foreach ( array_merge( $result['made'], $result['found'] ) as $id ) {
				$items[] = array(
					'text' => get_the_title( $id ) . ( in_array( $id, $result['made'], true ) ? ' ' . __( '(new draft)', 'rb-site-kit' ) : ' ' . __( '(existing page)', 'rb-site-kit' ) ),
					'url'  => (string) get_edit_post_link( $id, 'raw' ),
				);
			}
			$plugin->notices()->flash(
				'success',
				$result['made']
					? __( 'Draft pages made. Read each one and change anything that doesn\'t fit your site before you publish it. They are a starting point, not legal advice.', 'rb-site-kit' )
					: __( 'Every legal page already has a page. Nothing new was made.', 'rb-site-kit' ),
				$items
			);
		}
		wp_safe_redirect( \RBSiteKit\Admin\SettingsPage::url( 'rbsk-legal' ) );
		exit;
	}

	/**
	 * Published legal pages, in order, plus the support link when turned on.
	 *
	 * @return list<array{key: string, title: string, url: string, current?: bool}>
	 */
	public static function links(): array {
		$links = array();
		foreach ( self::KEYS as $key ) {
			$id = self::pageId( $key );
			if ( $id && 'publish' === get_post_status( $id ) ) {
				$links[] = array(
					'key'     => $key,
					'title'   => wp_strip_all_tags( get_the_title( $id ) ),
					'url'     => (string) get_permalink( $id ),
					'current' => is_page( $id ),
				);
			}
		}
		$support = (string) Settings::get( 'support_page_url' );
		if ( Settings::get( 'legal_footer_support' ) && '' !== $support ) {
			$label   = (string) Settings::get( 'support_heading' );
			$links[] = array(
				'key'   => 'support',
				'title' => '' !== $label ? $label : __( 'Support my work', 'rb-site-kit' ),
				'url'   => $support,
			);
		}
		/**
		 * The footer links: key, title, url.
		 *
		 * @param list<array{key: string, title: string, url: string}> $links Links.
		 */
		return (array) apply_filters( 'rbsk_legal_links', $links );
	}

	/**
	 * The footer links as a list in a nav.
	 *
	 * @param string $class Extra class.
	 */
	public static function render( string $class = '' ): string {
		$links = self::links();
		if ( ! $links ) {
			return '';
		}
		App::styles();
		$html = '<nav class="rbsk-legal' . ( '' !== $class ? ' ' . esc_attr( $class ) : '' ) . '" aria-label="' . esc_attr__( 'Legal', 'rb-site-kit' ) . '"><ul class="rbsk-legal__list">';
		foreach ( $links as $link ) {
			$html .= '<li class="rbsk-legal__item rbsk-legal__item--' . esc_attr( (string) $link['key'] ) . '"><a href="' . esc_url( (string) $link['url'] ) . '"' . ( ! empty( $link['current'] ) ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) $link['title'] ) . '</a></li>';
		}
		return $html . '</ul></nav>';
	}

	/**
	 * Just the list items, for a footer list you built yourself: <li><a class="…">…</a></li>.
	 *
	 * @param string $link_class Class on each link.
	 * @param string $item_class Class on each list item.
	 */
	public static function items( string $link_class = '', string $item_class = '' ): string {
		$html = '';
		foreach ( self::links() as $link ) {
			$html .= '<li' . ( '' !== $item_class ? ' class="' . esc_attr( $item_class ) . '"' : '' ) . '><a'
				. ( '' !== $link_class ? ' class="' . esc_attr( $link_class ) . '"' : '' )
				. ' href="' . esc_url( (string) $link['url'] ) . '"' . ( ! empty( $link['current'] ) ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) $link['title'] ) . '</a></li>';
		}
		return $html;
	}

	/**
	 * [rbsk_legal_links class=""], or [rbsk_legal_links items="1" link_class="" item_class=""] for
	 * only the <li> items, to put inside a footer list you built yourself.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function shortcode( $atts ): string {
		$atts    = is_array( $atts ) ? $atts : array();
		$classes = static fn ( string $key ): string => implode( ' ', array_filter( array_map( 'sanitize_html_class', explode( ' ', (string) ( $atts[ $key ] ?? '' ) ) ) ) );
		if ( ! empty( $atts['items'] ) && ! in_array( strtolower( (string) $atts['items'] ), array( '0', 'no', 'false' ), true ) ) {
			return self::items( $classes( 'link_class' ), $classes( 'item_class' ) );
		}
		return self::render( $classes( 'class' ) );
	}

	/** For themes whose footer can't be edited: the links at the very end of the page. */
	public static function printFooter(): void {
		$html = self::render( 'rbsk-legal--footer' );
		if ( '' !== $html ) {
			echo '<div class="rbsk-legal-footer">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render().
		}
	}
}
