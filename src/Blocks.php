<?php
/**
 * Blocks: Share links, Support box and Legal links. All three are drawn on the server, so they
 * match the shortcodes exactly.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit;

final class Blocks {

	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
	}

	public static function register(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'rbsk-blocks',
			App::url( 'assets/blocks.js' ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			App::version(),
			true
		);
		wp_set_script_translations( 'rbsk-blocks', 'rb-site-kit' );
		register_block_type(
			'rb-site-kit/share',
			array(
				'api_version'     => 3,
				'title'           => __( 'Share links', 'rb-site-kit' ),
				'category'        => 'widgets',
				'editor_script'   => 'rbsk-blocks',
				'editor_style'    => 'rb-site-kit',
				'attributes'      => array(
					'label'    => array( 'type' => 'string' ),
					'networks' => array( 'type' => 'string', 'default' => '' ),
				),
				'render_callback' => static function ( array $attrs ): string {
					$args = array();
					if ( isset( $attrs['label'] ) ) {
						$args['label'] = sanitize_text_field( (string) $attrs['label'] );
					}
					if ( '' !== (string) ( $attrs['networks'] ?? '' ) ) {
						$args['networks'] = (string) $attrs['networks'];
					}
					App::styles();
					$id = (int) get_the_ID();
					return self::wrap( Share::render( $id ? $id : (int) get_queried_object_id(), $args ) );
				},
			)
		);
		register_block_type(
			'rb-site-kit/support',
			array(
				'api_version'     => 3,
				'title'           => __( 'Support box', 'rb-site-kit' ),
				'category'        => 'widgets',
				'editor_script'   => 'rbsk-blocks',
				'editor_style'    => 'rb-site-kit',
				'attributes'      => array(
					'compact' => array( 'type' => 'boolean', 'default' => false ),
				),
				'render_callback' => static fn ( array $attrs ): string => self::wrap( Support::render( array( 'compact' => ! empty( $attrs['compact'] ) ) ) ),
			)
		);
		register_block_type(
			'rb-site-kit/legal-links',
			array(
				'api_version'     => 3,
				'title'           => __( 'Legal links', 'rb-site-kit' ),
				'category'        => 'widgets',
				'editor_script'   => 'rbsk-blocks',
				'editor_style'    => 'rb-site-kit',
				'attributes'      => array(),
				'render_callback' => static fn (): string => self::wrap( Legal\LegalPages::render() ),
			)
		);
	}

	/**
	 * The block wrapper with the editor's classes and spacing, or '' when there's nothing to show.
	 *
	 * @param string $html Block content.
	 */
	private static function wrap( string $html ): string {
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
