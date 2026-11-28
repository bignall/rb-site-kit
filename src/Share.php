<?php
/**
 * Share links on posts (and any chosen post type), the [rbsk_share] shortcode, and share tags.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit;

use RBSiteKit\Vendor\Bignall\WPFoundation\Share\ShareLinks;
use RBSiteKit\Vendor\Bignall\WPFoundation\Share\ShareTags;

final class Share {

	public static function init(): void {
		add_filter( 'the_content', array( self::class, 'addToContent' ), 20 );
		add_shortcode( 'rbsk_share', array( self::class, 'shortcode' ) );
		if ( Settings::get( 'share_tags' ) ) {
			( new ShareTags( array( self::class, 'tagData' ), 'RB Site Kit' ) )->register();
		}
	}

	/**
	 * Share links for a post, with the settings' networks and label unless overridden.
	 *
	 * @param int                  $post_id Post.
	 * @param array<string, mixed> $args    networks (list or comma list), label, icons.
	 */
	public static function render( int $post_id, array $args = array() ): string {
		$post = get_post( $post_id );
		if ( ! $post || ( 'publish' !== get_post_status( $post ) && ! is_preview() ) ) {
			return '';
		}
		$networks = $args['networks'] ?? Settings::get( 'share_networks' );
		if ( is_string( $networks ) ) {
			$networks = array_filter( array_map( 'trim', explode( ',', strtolower( $networks ) ) ) );
		}
		$label = isset( $args['label'] ) ? (string) $args['label'] : (string) Settings::get( 'share_label' );
		$icons = isset( $args['icons'] ) ? (bool) $args['icons'] : (bool) Settings::get( 'share_icons' );

		$image = (string) get_the_post_thumbnail_url( $post, 'large' );
		/**
		 * The image shared to Pinterest. Defaults to the featured image.
		 *
		 * @param string $image   Image address.
		 * @param int    $post_id Post.
		 */
		$image = (string) apply_filters( 'rbsk_share_image', $image, $post->ID );

		$links = ( new ShareLinks() )
			->networks( array_values( array_map( 'strval', (array) $networks ) ) )
			->label( $label )
			->icons( $icons )
			->copyLink( (bool) Settings::get( 'share_copy' ) )
			->nativeShare( (bool) Settings::get( 'share_native' ) )
			->addClass( 'rbsk-share' );
		return $links->render( (string) get_permalink( $post ), get_the_title( $post ), $image );
	}

	/**
	 * Add share links before and/or after the content of the chosen post types, on their own
	 * pages only (not in lists, feeds or excerpts), and only to the page's own post.
	 *
	 * @param string $content Post content.
	 */
	public static function addToContent( string $content ): string {
		$position = (string) Settings::get( 'share_position' );
		// Not in_the_loop(): page builders such as Etch print the content outside the loop.
		if ( 'none' === $position || ! is_singular() || is_feed() || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		$post_id = (int) get_the_ID();
		if ( $post_id !== (int) get_queried_object_id() || ! in_array( get_post_type( $post_id ), (array) Settings::get( 'share_post_types' ), true ) ) {
			return $content;
		}
		/**
		 * Whether to add share links to this post's content.
		 *
		 * @param bool $show    Show them.
		 * @param int  $post_id Post.
		 */
		if ( ! apply_filters( 'rbsk_share_show', true, $post_id ) ) {
			return $content;
		}
		$links = self::render( $post_id );
		if ( '' === $links ) {
			return $content;
		}
		App::styles();
		if ( 'before' === $position || 'both' === $position ) {
			$content = $links . $content;
		}
		if ( 'after' === $position || 'both' === $position ) {
			$content .= $links;
		}
		return $content;
	}

	/**
	 * [rbsk_share id="" networks="facebook,x,email" label="Share this" icons="1"]
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'       => '',
				'networks' => '',
				'label'    => null,
				'icons'    => '',
			),
			is_array( $atts ) ? $atts : array(),
			'rbsk_share'
		);
		$post_id = '' !== $atts['id'] ? absint( $atts['id'] ) : (int) get_the_ID();
		if ( ! $post_id ) {
			$post_id = (int) get_queried_object_id();
		}
		$args = array();
		if ( '' !== $atts['networks'] ) {
			$args['networks'] = $atts['networks'];
		}
		if ( null !== $atts['label'] ) {
			$args['label'] = sanitize_text_field( (string) $atts['label'] );
		}
		if ( '' !== $atts['icons'] ) {
			$args['icons'] = ! in_array( strtolower( (string) $atts['icons'] ), array( '0', 'no', 'false' ), true );
		}
		App::styles();
		return self::render( $post_id, $args );
	}

	/**
	 * Share tag data on the chosen post types' own pages.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function tagData(): ?array {
		$types = (array) Settings::get( 'share_post_types' );
		if ( ! $types || ! is_singular( $types ) ) {
			return null;
		}
		$data = ShareTags::forPost( (int) get_queried_object_id() );
		if ( null !== $data && empty( $data['image'] ) ) {
			$icon = (int) get_option( 'site_icon' );
			$src  = $icon ? wp_get_attachment_image_src( $icon, 'full' ) : false;
			if ( $src ) {
				$data['image'] = array( 'url' => (string) $src[0], 'width' => (int) $src[1], 'height' => (int) $src[2], 'alt' => (string) get_bloginfo( 'name' ) );
			}
		}
		/**
		 * Share tag data for a page: title, description, url, type, image.
		 *
		 * @param array<string, mixed>|null $data    Data, or null for no tags.
		 * @param int                       $post_id Post.
		 */
		return apply_filters( 'rbsk_share_tags', $data, (int) get_queried_object_id() );
	}
}
