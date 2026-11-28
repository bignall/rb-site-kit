<?php
/**
 * Plugin definition: lifecycle handled by WP Foundation.
 *
 * @package RBSiteKit
 */

declare(strict_types=1);

namespace RBSiteKit;

use RBSiteKit\Vendor\Bignall\WPFoundation\Plugin;

final class Bootstrap {

	public const PREFIX = 'rbsk';

	public static function plugin( string $file ): Plugin {
		return Plugin::create( $file, self::PREFIX )
			->requires( php: '8.1', wp: '6.4' )
			->settings( Settings::store() )
			->cron( Social\Poster::job()->checkHook(), 'hourly' )
			->options( array( Social\Poster::LOG => array() ) )
			->deactivationSurvey()
			->deleteDataOnUninstall( static fn (): bool => (bool) Settings::get( 'remove_data' ) )
			->onReady( static fn ( Plugin $plugin ) => App::boot( $plugin ) );
	}
}
