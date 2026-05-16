<?php
/**
 * Plugin Activator.
 *
 * WordPress calls this class's run() method when the site admin activates
 * our plugin by clicking "Activate" in the Plugins screen.
 *
 * This is the right place to:
 *  - Create custom database tables.
 *  - Set default plugin options.
 *  - Flush rewrite rules (needed if the plugin adds custom post types).
 *  - Run migration checks.
 *
 * IMPORTANT: Activation runs in a separate request context, not during a
 * normal page load. Anything you do here should be idempotent (safe to run
 * multiple times), because some hosts re-activate plugins on upgrades.
 *
 * @package MyEnterprisePlugin\Core
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Core;

use MyEnterprisePlugin\Database\Migrator;

/**
 * Class Activator
 */
final class Activator {

	/**
	 * Entry point called by register_activation_hook().
	 *
	 * @param bool $network_wide True if activated for the whole multisite network.
	 */
	public static function run( bool $network_wide = false ): void {
		// Network-wide activation: loop over every site in the network.
		if ( $network_wide && is_multisite() ) {
			self::activate_network();
			return;
		}

		self::activate_site();
	}

	/**
	 * Activate on a single site (or the current site in multisite).
	 */
	private static function activate_site(): void {
		// 1. Run database migrations (creates / updates our custom tables).
		( new Migrator() )->run();

		// 2. Store the plugin version in wp_options so future activations
		//    can detect upgrades and run the appropriate migrations.
		update_option( 'my_ep_version', MY_EP_VERSION, autoload: false );

		// 3. Set sensible defaults only if they haven't been set before.
		//    add_option() does nothing if the key already exists — perfect.
		add_option(
			'my_ep_settings',
			[
				'enable_feature_x' => true,
				'items_per_page'   => 20,
			],
			autoload: false
		);

		// 4. Flush rewrite rules AFTER registering any custom post types / taxonomies.
		//    We schedule this for shutdown so all CPTs are registered first.
		add_action( 'shutdown', 'flush_rewrite_rules' );
	}

	/**
	 * Network-wide multisite activation: activate on every blog.
	 */
	private static function activate_network(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );

		foreach ( $blog_ids as $blog_id ) {
			switch_to_blog( (int) $blog_id );
			self::activate_site();
			restore_current_blog();
		}
	}
}