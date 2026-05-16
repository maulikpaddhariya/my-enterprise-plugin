<?php
/**
 * Item Service.
 *
 * The Service Layer contains your BUSINESS LOGIC — the rules of your
 * application that aren't about HTTP, databases, or user interfaces.
 *
 * ─── WHY DO WE NEED A SERVICE LAYER? ────────────────────────────────────────
 * Imagine you want to create an item. You need to:
 *  1. Validate the data.
 *  2. Insert it into the database.
 *  3. Send a notification email.
 *  4. Fire a WordPress action so other plugins can hook in.
 *
 * Where does this logic go? NOT in the REST controller (that would make it
 * impossible to reuse via AJAX or WP-CLI). NOT in the database layer (that
 * should only know about SQL, not emails or hooks).
 *
 * The Service layer is that middle tier. It takes clean data in, applies
 * business rules, coordinates between other classes, and returns results.
 *
 * ─── DEPENDENCY INJECTION ────────────────────────────────────────────────────
 * The service receives its dependencies through the constructor, not by
 * creating them internally. This is called Dependency Injection (DI).
 *
 * Why? Because in tests, we can pass a FAKE QueryBuilder that doesn't touch
 * a real database. This makes testing fast and reliable.
 *
 * @package MyEnterprisePlugin\Services
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Services;

use MyEnterprisePlugin\Database\QueryBuilder;

/**
 * Class ItemService
 */
class ItemService {

	/**
	 * The database table this service works with (without prefix).
	 */
	private const TABLE = 'my_ep_items';

	/**
	 * @param QueryBuilder $db Database query builder (injected).
	 */
	public function __construct(
		private readonly QueryBuilder $db = new QueryBuilder()
	) {}

	/**
	 * Find a single item by ID.
	 *
	 * @param int $id Item ID.
	 * @return object|null
	 */
	public function find( int $id ): ?object {
		return $this->db->find( self::TABLE, $id );
	}

	/**
	 * Get a list of items.
	 *
	 * @param string $status  Status filter: 'active', 'inactive', or 'all'.
	 * @param int    $limit   Max items to return.
	 * @param int    $offset  Items to skip.
	 * @return array<object>
	 */
	public function get_all( string $status = 'all', int $limit = 20, int $offset = 0 ): array {
		$where = 'all' !== $status ? [ 'status' => $status ] : [];
		return $this->db->get( self::TABLE, $where, $limit, $offset, 'created_at', 'DESC' );
	}

	/**
	 * Count total items (for pagination).
	 *
	 * @param string $status Status filter.
	 * @return int
	 */
	public function count( string $status = 'all' ): int {
		global $wpdb;

		$table  = $wpdb->prefix . self::TABLE;
		$where  = '';
		$values = [];

		if ( 'all' !== $status ) {
			$where    = 'WHERE status = %s';
			$values[] = $status;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = $wpdb->get_var(
			$values
				? $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` {$where}", ...$values )
				: "SELECT COUNT(*) FROM `{$table}`"
		);

		return (int) $count;
	}

	/**
	 * Create a new item.
	 *
	 * This is where business rules are enforced BEFORE the DB is touched.
	 * Even though the REST API args already sanitised the input, we validate
	 * again here. Services should never assume clean input.
	 *
	 * @param array<string, mixed> $data Item data.
	 * @return int|false New item ID, or false on failure.
	 */
	public function create( array $data ): int|false {
		// Business rule: title is mandatory.
		if ( empty( $data['title'] ) ) {
			return false;
		}

		$item_data = [
			'user_id' => (int) ( $data['user_id'] ?? get_current_user_id() ),
			'title'   => sanitize_text_field( $data['title'] ),
			'content' => wp_kses_post( $data['content'] ?? '' ),
			'status'  => 'active',
		];

		$id = $this->db->insert( self::TABLE, $item_data );

		if ( false !== $id ) {
			/**
			 * Fires after a new item is created.
			 *
			 * Other plugins can hook here to respond to item creation.
			 * This is how WordPress plugins talk to each other.
			 *
			 * @param int   $id        New item ID.
			 * @param array $item_data Item data that was saved.
			 */
			do_action( 'my_ep_item_created', $id, $item_data );
		}

		return $id;
	}

	/**
	 * Update an existing item.
	 *
	 * @param int                  $id   Item ID to update.
	 * @param array<string, mixed> $data Fields to update.
	 * @return int|false Rows affected, or false on error.
	 */
	public function update( int $id, array $data ): int|false {
		// Only allow updating safe fields — never let ID or user_id be changed via this method.
		$allowed = [ 'title', 'content', 'status' ];
		$clean   = [];

		foreach ( $allowed as $field ) {
			if ( ! array_key_exists( $field, $data ) ) {
				continue;
			}

			$clean[ $field ] = match ( $field ) {
				'title'  => sanitize_text_field( $data[ $field ] ),
				'content' => wp_kses_post( $data[ $field ] ),
				'status' => in_array( $data[ $field ], [ 'active', 'inactive' ], true ) ? $data[ $field ] : 'active',
				default  => sanitize_text_field( $data[ $field ] ),
			};
		}

		if ( empty( $clean ) ) {
			return 0; // Nothing to update.
		}

		$result = $this->db->update( self::TABLE, $clean, [ 'id' => $id ] );

		if ( false !== $result ) {
			/** @fires my_ep_item_updated */
			do_action( 'my_ep_item_updated', $id, $clean );
		}

		return $result;
	}

	/**
	 * Delete an item.
	 *
	 * @param int $id Item ID.
	 * @return int|false Rows deleted, or false on error.
	 */
	public function delete( int $id ): int|false {
		$result = $this->db->delete( self::TABLE, [ 'id' => $id ] );

		if ( false !== $result ) {
			/** @fires my_ep_item_deleted */
			do_action( 'my_ep_item_deleted', $id );
		}

		return $result;
	}
}