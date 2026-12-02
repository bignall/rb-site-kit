<?php
/**
 * Plugin Name:       RB Site Kit
 * Plugin URI:        https://rbcreativesolutions.net
 * Description:       Share links, automatic social posts, support links and legal pages for your site: share buttons after posts, a "Support my work" box, and draft Privacy, Terms, Affiliate Disclosure and Accessibility pages with footer links.
 * Version:           0.2.4
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            RB Creative Solutions
 * Author URI:        https://rbcreativesolutions.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rb-site-kit
 *
 * @package RBSiteKit
 */

defined( 'ABSPATH' ) || exit;

// Keep this file PHP 5.6-compatible so old hosts get a notice instead of a parse error.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'RB Site Kit requires PHP 8.1 or newer.', 'rb-site-kit' ) . '</p></div>';
		}
	);
	return;
}

if ( ! file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'RB Site Kit is missing its dependencies. Run "composer install" in the plugin folder, or install a release zip.', 'rb-site-kit' ) . '</p></div>';
		}
	);
	return;
}

if ( file_exists( __DIR__ . '/vendor-prefixed/autoload.php' ) ) {
	require_once __DIR__ . '/vendor-prefixed/autoload.php';
}
require_once __DIR__ . '/vendor/autoload.php';

define( 'RBSK_FILE', __FILE__ );

RBSiteKit\Bootstrap::plugin( __FILE__ )->boot();
