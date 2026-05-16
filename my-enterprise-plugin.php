<?php
/**
 * Plugin Name:       My Enterprise Plugin
 * Plugin URI:        https://example.com/my-enterprise-plugin
 * Description:       A clean, secure, enterprise-grade WordPress plugin.
 * Version:           1.0.0
 * Requires at least: 6.9
 * Requires PHP:      8.2
 * Author:            Your Name
 * Author URI:        https://example.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       my-enterprise-plugin
 * Domain Path:       /languages
 *
 * @package MyEnterprisePlugin
 */

declare( strict_types=1 );

// ─── 1. Prevent Direct File Access ──────────────────────────────────────────
// If someone types this file's URL directly into their browser, WordPress will
// not have defined ABSPATH, so we kill execution immediately.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─── 2. PHP & WordPress Version Guard ───────────────────────────────────────
// We check versions before loading ANY of our code. If requirements are not
// met, we show an admin notice and bail out cleanly.
if ( ! function_exists( 'my_ep_check_requirements' ) ) {

	/**
	 * Checks PHP and WordPress version requirements.
	 * Hooked into 'admin_notices' when requirements fail.
	 */
	function my_ep_check_requirements(): void {
		$php_ok = version_compare( PHP_VERSION, '8.2', '>=' );
		$wp_ok  = version_compare( get_bloginfo( 'version' ), '6.9', '>=' );

		if ( ! $php_ok ) {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__(
					'My Enterprise Plugin requires PHP 8.2 or higher. Please upgrade PHP.',
					'my-enterprise-plugin'
				)
			);
		}

		if ( ! $wp_ok ) {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__(
					'My Enterprise Plugin requires WordPress 6.9 or higher. Please upgrade WordPress.',
					'my-enterprise-plugin'
				)
			);
		}
	}
}

if ( version_compare( PHP_VERSION, '8.2', '<' ) || version_compare( get_bloginfo( 'version' ), '6.9', '<' ) ) {
	add_action( 'admin_notices', 'my_ep_check_requirements' );
	return; // Stop loading the plugin.
}

// ─── 3. Plugin Constants ─────────────────────────────────────────────────────
// Constants are defined ONCE here and used everywhere else.
// This prevents magic strings scattered across the codebase.
define( 'MY_EP_VERSION',     '1.0.0' );
define( 'MY_EP_FILE',        __FILE__ );                        // Absolute path to this file.
define( 'MY_EP_PATH',        plugin_dir_path( __FILE__ ) );    // /wp-content/plugins/my-enterprise-plugin/
define( 'MY_EP_URL',         plugin_dir_url( __FILE__ ) );     // https://example.com/wp-content/plugins/my-enterprise-plugin/
define( 'MY_EP_BASENAME',    plugin_basename( __FILE__ ) );    // my-enterprise-plugin/my-enterprise-plugin.php
define( 'MY_EP_ASSETS_URL',  MY_EP_URL  . 'assets/dist/' );   // URL to compiled assets.
define( 'MY_EP_ASSETS_PATH', MY_EP_PATH . 'assets/dist/' );   // File path to compiled assets.

// ─── 4. Autoloader ───────────────────────────────────────────────────────────
// Composer generates an autoloader that automatically finds and loads our PHP
// classes when we use them. We just include it once here.
require_once MY_EP_PATH . 'vendor/autoload.php';

// ─── 5. Bootstrap the Plugin ─────────────────────────────────────────────────
// We delay initialisation until 'plugins_loaded' so all plugins are available
// before we start hooking into WordPress.
add_action( 'plugins_loaded', static function (): void {
	\MyEnterprisePlugin\Core\Plugin::get_instance()->boot();
} );

// ─── 6. Activation / Deactivation / Uninstall Hooks ─────────────────────────
// register_activation_hook MUST be called in the main plugin file.
// It runs our Activator class when the plugin is activated via the admin.
register_activation_hook(
	MY_EP_FILE,
	[ \MyEnterprisePlugin\Core\Activator::class, 'run' ]
);

register_deactivation_hook(
	MY_EP_FILE,
	[ \MyEnterprisePlugin\Core\Deactivator::class, 'run' ]
);
// Note: Uninstall logic lives in uninstall.php (see that file).