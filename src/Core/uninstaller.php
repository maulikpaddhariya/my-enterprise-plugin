<?php
/**
 * Plugin Uninstaller.
 *
 * Called from uninstall.php when the plugin is deleted.
 *
 * This removes ALL plugin data — options, custom tables, user meta, etc.
 * Because this is destructive and permanent, we check for a "remove data"
 * setting so site admins can opt out of full cleanup.
 *
 * @package MyEnterprisePlugin\Core
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Core;

/**
 * Class Uninstaller
 */
final class Uninstaller {

	/**
	 * Run cleanup.
	 */
	public static function run(): void {
		// Respect the admin's choice: only delete data if they said so.
		$settings = get_option( 'my_ep_settings', [] );

		if ( empty( $settings['remove_data_on_uninstall'] ) ) {
			return;
		}

		if ( is_multisite() ) {
			self::cleanup_network();
		} else {
			self::cleanup_site();
		}
	}

	/**
	 * Clean up a single site.
	 */
	private static function cleanup_site(): void {
		global $wpdb;

		// Remove plugin options.
		delete_option( 'my_ep_settings' );
		delete_option( 'my_ep_version' );

		// Remove all plugin transients.
		// $wpdb->esc_like() escapes the underscore which is a wildcard in LIKE.
		$prefix = $wpdb->esc_like( '_transient_my_ep_' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$prefix . '%'
			)
		);

		// Drop our custom database table.
		// Suppressing errors with @ is acceptable here — table may not exist.
		$table = $wpdb->prefix . 'my_ep_items';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );

		// Remove user meta added by our plugin.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
				$wpdb->esc_like( 'my_ep_' ) . '%'
			)
		);
	}

	/**
	 * Clean up across all sites in a multisite network.
	 */
	private static function cleanup_network(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );

		foreach ( $blog_ids as $blog_id ) {
			switch_to_blog( (int) $blog_id );
			self::cleanup_site();
			restore_current_blog();
		}
	}
}