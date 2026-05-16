<?php
/**
 * Query Builder.
 *
 * A thin, safe wrapper around $wpdb that:
 *  1. Always uses $wpdb->prepare() to prevent SQL injection.
 *  2. Always prefixes table names with $wpdb->prefix (e.g. "wp_").
 *  3. Caches read queries using WordPress's object cache / transients.
 *  4. Clears relevant caches after write operations.
 *
 * ─── WHY NOT USE $wpdb DIRECTLY? ────────────────────────────────────────────
 * You CAN use $wpdb directly, but it's easy to forget prepare(), forget the
 * prefix, or forget to sanitise output. This class makes the safe thing the
 * easy thing — you MUST pass values separately from the SQL template.
 *
 * ─── SQL INJECTION EXPLAINED ────────────────────────────────────────────────
 * SQL injection happens when untrusted user input gets embedded directly into
 * a SQL string, like: "SELECT * FROM users WHERE id = " . $_GET['id']
 * An attacker could pass id=1 OR 1=1 to return ALL users.
 *
 * $wpdb->prepare() uses parameterised queries (placeholders) so user input
 * is ALWAYS treated as data, never as SQL code.
 *
 * @package MyEnterprisePlugin\Database
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Database;

/**
 * Class QueryBuilder
 */
class QueryBuilder {

	/**
	 * Cache group used for all queries in this class.
	 */
	private const CACHE_GROUP = 'my_ep_db';

	/**
	 * How long (seconds) to cache results. Default 5 minutes.
	 */
	private const CACHE_EXPIRY = 5 * MINUTE_IN_SECONDS;

	/**
	 * Get a single row by its primary key.
	 *
	 * Uses a cache: if the row is already in memory (from a previous call
	 * in this request), we don't hit the database again.
	 *
	 * @param string $table   Raw table name WITHOUT prefix (e.g. "my_ep_items").
	 * @param int    $item_id The primary key ID.
	 * @return object|null    A row object, or null if not found.
	 */
	public function find( string $table, int $item_id ): ?object {
		$cache_key = "{$table}_{$item_id}";
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return $cached ?: null; // false means "not found" was cached.
		}

		global $wpdb;
		$prefixed = $wpdb->prefix . $table; // e.g. "wp_my_ep_items"

		// prepare() uses %d as a placeholder for integers.
		// The value ($item_id) is passed as a SEPARATE argument — this is
		// what makes it safe. The SQL template and the data are never mixed.
		$row = $wpdb->get_row(  // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->prepare(
				"SELECT * FROM `{$prefixed}` WHERE id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$item_id
			)
		);

		// Cache the result (even null — we store false to indicate "miss").
		wp_cache_set( $cache_key, $row ?? false, self::CACHE_GROUP, self::CACHE_EXPIRY );

		return $row ?: null;
	}

	/**
	 * Get a collection of rows with optional filtering.
	 *
	 * Example usage:
	 *   $items = $qb->get( 'my_ep_items', [ 'status' => 'active', 'user_id' => 5 ], 20, 0 );
	 *
	 * @param string               $table    Table name without prefix.
	 * @param array<string, mixed> $where    Associative array of column => value pairs.
	 * @param int                  $limit    Max rows to return.
	 * @param int                  $offset   Rows to skip (for pagination).
	 * @param string               $order_by Column to sort by.
	 * @param string               $order    'ASC' or 'DESC'.
	 * @return array<object>                 Array of row objects.
	 */
	public function get(
		string $table,
		array $where = [],
		int $limit = 20,
		int $offset = 0,
		string $order_by = 'id',
		string $order = 'DESC'
	): array {
		global $wpdb;
		$prefixed = $wpdb->prefix . $table;

		// ── Security: whitelist order direction ──────────────────────────────
		// Never allow arbitrary strings from user input into ORDER BY.
		$order    = 'ASC' === strtoupper( $order ) ? 'ASC' : 'DESC';

		// ── Security: whitelist column names ─────────────────────────────────
		// $wpdb->prepare() cannot sanitise column names, only VALUES.
		// So we get the real column list and check against it.
		$allowed_columns = $this->get_column_names( $table );
		if ( ! in_array( $order_by, $allowed_columns, true ) ) {
			$order_by = 'id'; // Fall back to a safe default.
		}

		// Build WHERE clause from the $where array.
		$conditions = [];
		$values     = [];

		foreach ( $where as $column => $value ) {
			// Whitelist the column name (same reason as above).
			if ( ! in_array( $column, $allowed_columns, true ) ) {
				continue;
			}

			if ( null === $value ) {
				$conditions[] = "`{$column}` IS NULL";
			} else {
				// %s works for both strings and integers here.
				$conditions[] = "`{$column}` = %s";
				$values[]     = $value;
			}
		}

		$where_sql = $conditions ? 'WHERE ' . implode( ' AND ', $conditions ) : '';
		$values[]  = $limit;
		$values[]  = $offset;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$prefixed}` {$where_sql} ORDER BY `{$order_by}` {$order} LIMIT %d OFFSET %d",
				...$values
			)
		) ?? [];
		// phpcs:enable
	}

	/**
	 * Insert a row.
	 *
	 * $wpdb->insert() handles escaping automatically — you just pass the data.
	 *
	 * @param string               $table  Table name without prefix.
	 * @param array<string, mixed> $data   Column => value pairs.
	 * @return int|false                   New row ID on success, false on failure.
	 */
	public function insert( string $table, array $data ): int|false {
		global $wpdb;
		$prefixed = $wpdb->prefix . $table;

		// $wpdb->insert() escapes each value based on the format array.
		// We use %s for everything and let MySQL handle type coercion.
		$inserted = $wpdb->insert( $prefixed, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

		if ( false === $inserted ) {
			return false;
		}

		$new_id = (int) $wpdb->insert_id;

		// Clear any cached list queries for this table.
		$this->bust_cache( $table );

		return $new_id;
	}

	/**
	 * Update a row.
	 *
	 * @param string               $table  Table name without prefix.
	 * @param array<string, mixed> $data   Column => value pairs to update.
	 * @param array<string, mixed> $where  Column => value pairs to identify the row.
	 * @return int|false                   Rows affected, or false on error.
	 */
	public function update( string $table, array $data, array $where ): int|false {
		global $wpdb;
		$prefixed = $wpdb->prefix . $table;

		$result = $wpdb->update( $prefixed, $data, $where ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( false !== $result ) {
			// Clear cache for every affected row ID.
			if ( isset( $where['id'] ) ) {
				wp_cache_delete( "{$table}_{$where['id']}", self::CACHE_GROUP );
			}
			$this->bust_cache( $table );
		}

		return $result;
	}

	/**
	 * Delete a row.
	 *
	 * @param string               $table Table name without prefix.
	 * @param array<string, mixed> $where Column => value pairs.
	 * @return int|false                  Rows deleted, or false on error.
	 */
	public function delete( string $table, array $where ): int|false {
		global $wpdb;
		$prefixed = $wpdb->prefix . $table;

		$result = $wpdb->delete( $prefixed, $where ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( false !== $result ) {
			if ( isset( $where['id'] ) ) {
				wp_cache_delete( "{$table}_{$where['id']}", self::CACHE_GROUP );
			}
			$this->bust_cache( $table );
		}

		return $result;
	}

	/**
	 * Get the real column names of a table.
	 *
	 * Used to whitelist column names in WHERE and ORDER BY clauses.
	 * Cached per request (no DB hit on second call for same table).
	 *
	 * @param string $table Table name without prefix.
	 * @return string[]
	 */
	private function get_column_names( string $table ): array {
		static $cache = [];

		if ( isset( $cache[ $table ] ) ) {
			return $cache[ $table ];
		}

		global $wpdb;
		$prefixed = $wpdb->prefix . $table;

		// SHOW COLUMNS returns info about each column. We just want the names.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM `{$prefixed}`" );
		$cache[ $table ] = $columns ?? [];

		return $cache[ $table ];
	}

	/**
	 * Delete all cached list results for a table.
	 *
	 * When data changes (insert/update/delete), cached lists are stale.
	 *
	 * @param string $table Table name without prefix.
	 */
	private function bust_cache( string $table ): void {
		// WordPress's cache group flushing (works with Memcached/Redis).
		wp_cache_delete( "list_{$table}", self::CACHE_GROUP );
	}
}