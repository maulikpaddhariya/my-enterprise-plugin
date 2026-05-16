<?php
/**
 * Database Migrator.
 *
 * Manages our custom database tables using WordPress's dbDelta() function.
 *
 * Why custom tables?
 * Sometimes wp_postmeta or wp_options are not the right home for data.
 * For large, queryable datasets (thousands of rows with complex WHERE clauses)
 * a proper relational table is far more efficient.
 *
 * dbDelta() is WordPress's built-in function that compares the SQL schema you
 * provide against what actually exists in the database, and applies only the
 * differences. This means running run() on an existing install is SAFE —
 * it won't break existing data, it only adds what's missing.
 *
 * IMPORTANT SQL FORMATTING RULES for dbDelta():
 *  1. Two spaces between field name and type.
 *  2. PRIMARY KEY on its own line.
 *  3. INDEX lines must have no trailing comma on the last one.
 *
 * @package MyEnterprisePlugin\Database
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Database;

/**
 * Class Migrator
 */
final class Migrator {

	/**
	 * Run all migrations.
	 *
	 * Called on activation and also when the plugin detects a version bump.
	 */
	public function run(): void {
		// dbDelta() lives in upgrade.php, which is NOT loaded by default.
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$this->create_items_table();

		// Bump the stored DB version so we don't re-run migrations unnecessarily.
		update_option( 'my_ep_db_version', '1.0.0', autoload: false );
	}

	/**
	 * Checks whether migrations should run.
	 *
	 * Call this on each plugin load to auto-upgrade without waiting for
	 * the admin to deactivate/reactivate the plugin.
	 */
	public function maybe_upgrade(): void {
		$current = get_option( 'my_ep_db_version', '0.0.0' );

		if ( version_compare( $current, '1.0.0', '<' ) ) {
			$this->run();
		}
	}

	/**
	 * Create (or update) the wp_my_ep_items table.
	 *
	 * dbDelta() handles both CREATE and ALTER automatically.
	 */
	private function create_items_table(): void {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'my_ep_items';
		$charset_collate = $wpdb->get_charset_collate(); // e.g. "DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

		// NOTE: Two spaces before data type (dbDelta requirement).
		// NOTE: No trailing comma after the last KEY line.
		$sql = "CREATE TABLE {$table_name} (
			id  BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id  BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			title  VARCHAR(255) NOT NULL DEFAULT '',
			content  LONGTEXT NOT NULL,
			status  VARCHAR(20) NOT NULL DEFAULT 'active',
			meta  JSON NULL,
			created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql );
	}
}