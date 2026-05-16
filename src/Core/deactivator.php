<?php
/**
 * Plugin Deactivator.
 *
 * Runs when the admin deactivates the plugin.
 *
 * IMPORTANT DISTINCTION:
 *  - Deactivation = plugin is turned off but NOT deleted. Data should be KEPT.
 *  - Uninstall     = plugin is deleted.       Data SHOULD be cleaned up.
 *
 * Only do light cleanup here: clear scheduled cron events, clear transients.
 * Never delete user data on deactivation — the admin may reactivate later.
 *
 * @package MyEnterprisePlugin\Core
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Core;

/**
 * Class Deactivator
 */
final class Deactivator {

	/**
	 * Entry point called by register_deactivation_hook().
	 */
	public static function run(): void {
		// Clear any custom cron events we scheduled.
		$timestamp = wp_next_scheduled( 'my_ep_daily_cleanup' );
		if ( false !== $timestamp ) {
			wp_unschedule_event( $timestamp, 'my_ep_daily_cleanup' );
		}

		// Clear all transients our plugin may have stored.
		// Transients are temporary cached values — safe to remove.
		delete_transient( 'my_ep_dashboard_stats' );

		// Flush rewrite rules to remove any CPT/taxonomy slugs.
		flush_rewrite_rules();
	}
}