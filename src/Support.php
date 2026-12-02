<?php
/**
 * "Support my work": a box with a heading, a sentence, a button per support option and a note,
 * after posts (optional) and through [rbsk_support], [rbsk_support_link] and the block.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit;

use RBSiteKit\Vendor\Bignall\WPFoundation\Share\Icons;

final class Support {

	public static function init(): void {
		add_filter( 'the_content', array( self::class, 'addToContent' ), 25 );
		add_shortcode( 'rbsk_support', array( self::class, 'shortcode' ) );
		add_shortcode( 'rbsk_support_link', array( self::class, 'linkShortcode' ) );
	}

	/**
	 * The support options to show: label, amount, url, icon. Options without a link are left
	 * out when "hide empty" is on; otherwise they show as "Link coming soon".
	 *
	 * @return list<array{label: string, amount: string, url: string, icon: string}>
	 */
	public static function links(): array {
		$links = array();
		foreach ( (array) Settings::get( 'support_links' ) as $row ) {
			if ( ! is_array( $row ) || '' === (string) ( $row['label'] ?? '' ) ) {
				continue;
			}
			if ( '' === (string) ( $row['url'] ?? '' ) && Settings::get( 'support_hide_empty' ) ) {
				continue;
			}
			$links[] = array(
				'label'  => (string) $row['label'],
				'amount' => (string) ( $row['amount'] ?? '' ),
				'url'    => (string) ( $row['url'] ?? '' ),
				'icon'   => (string) ( $row['icon'] ?? '' ),
			);
		}
		/**
		 * The support options shown in the box.
		 *
		 * @param list<array{label: string, amount: string, url: string, icon: string}> $links Options.
		 */
		return (array) apply_filters( 'rbsk_support_links', $links );
	}

	/**
	 * The support box.
	 *
	 * @param array<string, mixed> $args heading, text, note (strings; '' hides), compact (bool: buttons only).
	 */
	public static function render( array $args = array() ): string {
		$links = self::links();
		$page  = (string) Settings::get( 'support_page_url' );
		if ( ! $links && '' === $page ) {
			return '';
		}
		App::styles();
		$compact = ! empty( $args['compact'] );
		$heading = (string) ( $args['heading'] ?? Settings::get( 'support_heading' ) );
		$text    = (string) ( $args['text'] ?? Settings::get( 'support_text' ) );
		$note    = (string) ( $args['note'] ?? Settings::get( 'support_note' ) );

		$titled = ! $compact && '' !== $heading;
		$id     = wp_unique_id( 'rbsk-support-' );
		$html   = '<aside class="rbsk-support' . ( $compact ? ' rbsk-support--compact' : '' ) . '"'
			. ( $titled ? ' aria-labelledby="' . esc_attr( $id ) . '"' : ' aria-label="' . esc_attr__( 'Support', 'rb-site-kit' ) . '"' ) . '>';
		if ( ! $compact ) {
			if ( $titled ) {
				$html .= '<h2 class="rbsk-support__heading" id="' . esc_attr( $id ) . '">' . esc_html( $heading ) . '</h2>';
			}
			if ( '' !== $text ) {
				$html .= '<p class="rbsk-support__text">' . nl2br( esc_html( $text ) ) . '</p>';
			}
		}
		if ( $links ) {
			$html .= '<ul class="rbsk-support__links">';
			foreach ( $links as $link ) {
				$inner = ( '' !== $link['icon'] ? Icons::svg( $link['icon'], 'rbsk-support__icon', 18 ) : '' )
					. '<span class="rbsk-support__label">' . esc_html( $link['label'] ) . '</span>'
					. ( '' !== $link['amount'] ? '<span class="rbsk-support__amount">' . esc_html( $link['amount'] ) . '</span>' : '' );
				$class = 'rbsk-support__link' . ( '' !== $link['icon'] ? ' rbsk-support__link--icon' : '' );
				if ( '' === $link['url'] ) {
					$html .= '<li><span class="' . $class . ' rbsk-support__link--soon" aria-disabled="true">' . $inner
						. '<span class="rbsk-support__soon">' . esc_html__( 'Link coming soon', 'rb-site-kit' ) . '</span></span></li>';
					continue;
				}
				// Links to this site open in the same tab; other sites (a fundraiser, a tip jar) in a new one.
				if ( self::isExternal( $link['url'], home_url( '/' ) ) ) {
					$html .= '<li><a class="' . $class . '" href="' . esc_url( $link['url'] ) . '" target="_blank" rel="noopener">' . $inner
						. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'rb-site-kit' ) . '</span></a></li>';
					continue;
				}
				$html .= '<li><a class="' . $class . '" href="' . esc_url( $link['url'] ) . '">' . $inner . '</a></li>';
			}
			$html .= '</ul>';
		}
		if ( '' !== $page && ! $compact ) {
			$html .= '<p class="rbsk-support__more"><a href="' . esc_url( $page ) . '">' . esc_html( self::pageLabel() ) . ' <span aria-hidden="true">→</span></a></p>';
		}
		if ( '' !== $note && ! $compact ) {
			$html .= '<p class="rbsk-support__note">' . esc_html( $note ) . '</p>';
		}
		return $html . '</aside>';
	}

	/**
	 * Whether a link goes to another site. Relative links and links to this site's host
	 * (with or without "www.") are not external.
	 *
	 * @param string $url  The link.
	 * @param string $home This site's address.
	 */
	public static function isExternal( string $url, string $home ): bool {
		$host = strtolower( (string) parse_url( $url, PHP_URL_HOST ) );
		if ( '' === $host ) {
			return false;
		}
		$strip = static fn ( string $h ): string => (string) preg_replace( '#^www\.#', '', $h );
		return $strip( $host ) !== $strip( strtolower( (string) parse_url( $home, PHP_URL_HOST ) ) );
	}

	/** Text of the link to the support page. */
	private static function pageLabel(): string {
		$label = (string) Settings::get( 'support_page_label' );
		return '' !== $label ? $label : __( 'More ways to support', 'rb-site-kit' );
	}

	/**
	 * After the content of the chosen post types, on their own pages, when turned on.
	 *
	 * @param string $content Post content.
	 */
	public static function addToContent( string $content ): string {
		if ( ! Settings::get( 'support_after' ) || ! is_singular() || is_feed() || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		$post_id = (int) get_the_ID();
		if ( $post_id !== (int) get_queried_object_id() || ! in_array( get_post_type( $post_id ), (array) Settings::get( 'support_post_types' ), true ) ) {
			return $content;
		}
		/**
		 * Whether to add the support box after this post.
		 *
		 * @param bool $show    Show it.
		 * @param int  $post_id Post.
		 */
		if ( ! apply_filters( 'rbsk_support_show', true, $post_id ) ) {
			return $content;
		}
		return $content . self::render();
	}

	/**
	 * [rbsk_support heading="" text="" note="" compact="1"]
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function shortcode( $atts ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$args = array();
		foreach ( array( 'heading', 'text', 'note' ) as $key ) {
			if ( isset( $atts[ $key ] ) ) {
				$args[ $key ] = sanitize_text_field( (string) $atts[ $key ] );
			}
		}
		$args['compact'] = isset( $atts['compact'] ) && ! in_array( strtolower( (string) $atts['compact'] ), array( '0', 'no', 'false' ), true );
		return self::render( $args );
	}

	/**
	 * [rbsk_support_link label="Support my work"]: one link to the support page.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function linkShortcode( $atts ): string {
		$url = (string) Settings::get( 'support_page_url' );
		if ( '' === $url ) {
			return '';
		}
		$atts  = is_array( $atts ) ? $atts : array();
		$label = isset( $atts['label'] ) ? sanitize_text_field( (string) $atts['label'] ) : (string) Settings::get( 'support_heading' );
		return '<a class="rbsk-support-link" href="' . esc_url( $url ) . '">' . esc_html( '' !== $label ? $label : __( 'Support my work', 'rb-site-kit' ) ) . '</a>';
	}
}
