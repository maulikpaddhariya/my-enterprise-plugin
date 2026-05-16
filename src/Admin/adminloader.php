<?php
/**
 * Admin Loader.
 *
 * This class is the "traffic controller" for the WordPress admin area.
 * It instantiates and registers every admin-specific component:
 *  - Admin menu pages
 *  - Settings pages
 *  - Admin notices
 *  - Admin AJAX handlers
 *  - Plugin action links
 *
 * We load admin code ONLY when is_admin() is true. This means all these classes
 * are never instantiated, never autoloaded, and never waste any memory on
 * the public-facing frontend. This is called conditional loading.
 *
 * @package MyEnterprisePlugin\Admin
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Admin;

use MyEnterprisePlugin\Interfaces\Hookable;

/**
 * Class AdminLoader
 */
final class AdminLoader implements Hookable {

	/**
	 * Register all admin hooks.
	 *
	 * Called from Plugin::boot() when is_admin() is true.
	 */
	public function register(): void {
		// Admin menu and pages.
		( new AdminMenu() )->register();

		// Plugin settings via the Settings API.
		( new SettingsPage() )->register();

		// Admin notices (e.g. "Don't forget to configure your API key").
		( new AdminNotices() )->register();

		// Add a "Settings" link to the plugin on the Plugins screen.
		( new PluginActionLinks() )->register();

		// Handle database auto-upgrades silently.
		add_action( 'admin_init', static function (): void {
			( new \MyEnterprisePlugin\Database\Migrator() )->maybe_upgrade();
		} );
	}
}