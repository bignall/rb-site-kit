<?php
/**
 * Wires the plugin's parts together once WP Foundation says requirements are met.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit;

use RBSiteKit\Vendor\Bignall\WPFoundation\Plugin;

final class App {

	private static ?Plugin $plugin = null;

	public static function boot( Plugin $plugin ): void {
		self::$plugin = $plugin;
		Share::init();
		Support::init();
		Store::init();
		Legal\LegalPages::init();
		Blocks::init();
		Social\Poster::init();
		add_action( 'init', array( self::class, 'registerStyles' ) );
		add_action( 'wp_loaded', array( Settings::class, 'renameItemType' ) );
		if ( is_admin() ) {
			// The page's labels are translated, so build it at init, not at plugins_loaded.
			add_action( 'init', static fn () => Admin\SettingsPage::init( $plugin ), 1 );
			add_filter( 'plugin_action_links_' . $plugin->basename(), array( self::class, 'actionLinks' ) );
		}
	}

	public static function plugin(): ?Plugin {
		return self::$plugin;
	}

	public static function url( string $path ): string {
		return plugins_url( $path, RBSK_FILE );
	}

	public static function version(): string {
		return null !== self::$plugin ? self::$plugin->currentVersion() : '0';
	}

	/** The front-end styles, registered here and added by whatever prints plugin markup. */
	public static function registerStyles(): void {
		wp_register_style( 'rb-site-kit', self::url( 'assets/front.css' ), array(), self::version() );
	}

	/** Add the plugin's styles, unless they're turned off. */
	public static function styles(): void {
		if ( ! Settings::get( 'load_styles' ) ) {
			return;
		}
		if ( ! wp_style_is( 'rb-site-kit', 'registered' ) ) {
			self::registerStyles();
		}
		wp_enqueue_style( 'rb-site-kit' );
	}

	/**
	 * @param array<int|string, string> $links Plugin row links.
	 * @return array<int|string, string>
	 */
	public static function actionLinks( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( Admin\SettingsPage::url() ) . '">' . esc_html__( 'Settings', 'rb-site-kit' ) . '</a>' );
		return $links;
	}
}
