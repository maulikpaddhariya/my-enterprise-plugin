<?php
/**
 * Items REST API Controller.
 *
 * Handles all HTTP requests to /wp-json/my-ep/v1/items.
 *
 * ─── REST CONTROLLER ANATOMY ────────────────────────────────────────────────
 * register_rest_route() is the WordPress function to register a route.
 * Each route has:
 *   - 'methods'             → GET, POST, PUT, DELETE (or WP_REST_Server constants).
 *   - 'callback'            → The function that handles the request.
 *   - 'permission_callback' → Runs FIRST. Return true to allow, false to deny.
 *   - 'args'                → Schema for accepted parameters with sanitise/validate callbacks.
 *
 * The 'args' system is the REST API's built-in sanitisation and validation.
 * WordPress will automatically:
 *   - Reject requests with invalid parameters (wrong type, out of range, etc).
 *   - Run your sanitize_callback before your handler sees the value.
 *   - Generate documentation in /wp-json.
 *
 * This is the BEST place to sanitise REST API input.
 *
 * @package MyEnterprisePlugin\Api
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Api;

use MyEnterprisePlugin\Services\ItemService;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Error;

/**
 * Class ItemsController
 */
final class ItemsController {

	/**
	 * @param ItemService $item_service Injected service that handles business logic.
	 */
	public function __construct(
		private readonly ItemService $item_service = new ItemService()
	) {}

	/**
	 * Register all routes for the /items resource.
	 *
	 * We follow RESTful conventions:
	 *   GET  /items       → list all items
	 *   POST /items       → create a new item
	 *   GET  /items/{id}  → get one item
	 *   PUT  /items/{id}  → update one item
	 *   DELETE /items/{id} → delete one item
	 */
	public function register_routes(): void {
		// ── Collection routes (/items) ────────────────────────────────────────
		register_rest_route(
			RestApiLoader::NAMESPACE,
			'/items',
			[
				// GET /items
				[
					'methods'             => WP_REST_Server::READABLE, // 'GET'
					'callback'            => [ $this, 'get_items' ],
					'permission_callback' => [ $this, 'check_read_permission' ],
					'args'                => $this->get_collection_args(),
				],

				// POST /items
				[
					'methods'             => WP_REST_Server::CREATABLE, // 'POST'
					'callback'            => [ $this, 'create_item' ],
					'permission_callback' => [ $this, 'check_write_permission' ],
					'args'                => $this->get_item_args(),
				],
			]
		);

		// ── Single item routes (/items/{id}) ──────────────────────────────────
		register_rest_route(
			RestApiLoader::NAMESPACE,
			'/items/(?P<id>[\d]+)',          // (?P<id>[\d]+) = named capture: digits only.
			[
				// GET /items/123
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_item' ],
					'permission_callback' => [ $this, 'check_read_permission' ],
					'args'                => [ 'id' => $this->get_id_arg() ],
				],

				// PUT/PATCH /items/123
				[
					'methods'             => WP_REST_Server::EDITABLE, // 'PUT, PATCH'
					'callback'            => [ $this, 'update_item' ],
					'permission_callback' => [ $this, 'check_write_permission' ],
					'args'                => array_merge( [ 'id' => $this->get_id_arg() ], $this->get_item_args() ),
				],

				// DELETE /items/123
				[
					'methods'             => WP_REST_Server::DELETABLE, // 'DELETE'
					'callback'            => [ $this, 'delete_item' ],
					'permission_callback' => [ $this, 'check_write_permission' ],
					'args'                => [ 'id' => $this->get_id_arg() ],
				],
			]
		);
	}

	// ─── Permission Callbacks ─────────────────────────────────────────────────

	/**
	 * Allow authenticated users to read items.
	 *
	 * @return bool|WP_Error
	 */
	public function check_read_permission(): bool|WP_Error {
		// is_user_logged_in() ensures the request carries a valid cookie or
		// the X-WP-Nonce header. Anonymous REST requests can also be permitted
		// here if your use case requires it (e.g. public product listing).
		if ( ! is_user_logged_in() ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You must be logged in to view items.', 'my-enterprise-plugin' ),
				[ 'status' => 401 ]
			);
		}
		return true;
	}

	/**
	 * Only allow admins to create/update/delete items.
	 *
	 * @return bool|WP_Error
	 */
	public function check_write_permission(): bool|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to modify items.', 'my-enterprise-plugin' ),
				[ 'status' => 403 ]
			);
		}
		return true;
	}

	// ─── Route Handlers ───────────────────────────────────────────────────────

	/**
	 * GET /items
	 *
	 * By the time this callback runs, WordPress has already:
	 *  1. Verified the permission_callback returned true.
	 *  2. Validated all parameters against our 'args' schema.
	 *  3. Run any sanitize_callbacks on the values.
	 *
	 * So $request->get_param() gives us CLEAN, SAFE data.
	 *
	 * @param WP_REST_Request $request Full request object.
	 * @return WP_REST_Response
	 */
	public function get_items( WP_REST_Request $request ): WP_REST_Response {
		$page     = (int) $request->get_param( 'page' );
		$per_page = (int) $request->get_param( 'per_page' );
		$status   = (string) $request->get_param( 'status' );
		$offset   = ( $page - 1 ) * $per_page;

		$items = $this->item_service->get_all( $status, $per_page, $offset );
		$total = $this->item_service->count( $status );

		$response = new WP_REST_Response( array_map( [ $this, 'prepare_item_for_response' ], $items ), 200 );

		// Add pagination headers — these are standard REST API conventions.
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) (int) ceil( $total / $per_page ) );

		return $response;
	}

	/**
	 * GET /items/{id}
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id   = (int) $request->get_param( 'id' );
		$item = $this->item_service->find( $id );

		if ( null === $item ) {
			return new WP_Error(
				'not_found',
				__( 'Item not found.', 'my-enterprise-plugin' ),
				[ 'status' => 404 ]
			);
		}

		return new WP_REST_Response( $this->prepare_item_for_response( $item ), 200 );
	}

	/**
	 * POST /items
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$title   = (string) $request->get_param( 'title' );
		$content = (string) $request->get_param( 'content' );

		$id = $this->item_service->create( [
			'title'   => $title,
			'content' => $content,
			'user_id' => get_current_user_id(),
		] );

		if ( false === $id ) {
			return new WP_Error(
				'creation_failed',
				__( 'Failed to create item.', 'my-enterprise-plugin' ),
				[ 'status' => 500 ]
			);
		}

		$item = $this->item_service->find( $id );
		return new WP_REST_Response( $this->prepare_item_for_response( $item ), 201 );
	}

	/**
	 * PUT /items/{id}
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id   = (int) $request->get_param( 'id' );
		$item = $this->item_service->find( $id );

		if ( null === $item ) {
			return new WP_Error( 'not_found', __( 'Item not found.', 'my-enterprise-plugin' ), [ 'status' => 404 ] );
		}

		$data = array_filter( [
			'title'   => $request->get_param( 'title' ),
			'content' => $request->get_param( 'content' ),
			'status'  => $request->get_param( 'status' ),
		] );

		$updated = $this->item_service->update( $id, $data );

		if ( false === $updated ) {
			return new WP_Error( 'update_failed', __( 'Failed to update item.', 'my-enterprise-plugin' ), [ 'status' => 500 ] );
		}

		return new WP_REST_Response( $this->prepare_item_for_response( $this->item_service->find( $id ) ), 200 );
	}

	/**
	 * DELETE /items/{id}
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id     = (int) $request->get_param( 'id' );
		$item   = $this->item_service->find( $id );

		if ( null === $item ) {
			return new WP_Error( 'not_found', __( 'Item not found.', 'my-enterprise-plugin' ), [ 'status' => 404 ] );
		}

		$this->item_service->delete( $id );
		return new WP_REST_Response( [ 'deleted' => true, 'id' => $id ], 200 );
	}

	// ─── Response Preparation ────────────────────────────────────────────────

	/**
	 * Shape a DB row into a safe API response.
	 *
	 * We NEVER return raw DB rows. We explicitly choose what to expose.
	 * This prevents accidentally leaking sensitive columns.
	 *
	 * @param object|null $item
	 * @return array<string, mixed>
	 */
	private function prepare_item_for_response( ?object $item ): array {
		if ( null === $item ) {
			return [];
		}

		return [
			'id'         => (int) $item->id,
			'title'      => esc_html( $item->title ),
			'content'    => wp_kses_post( $item->content ),
			'status'     => esc_html( $item->status ),
			'user_id'    => (int) $item->user_id,
			'created_at' => $item->created_at,
			'updated_at' => $item->updated_at,
		];
	}

	// ─── Argument Definitions ────────────────────────────────────────────────

	/**
	 * Args for collection listing (GET /items).
	 *
	 * @return array<string, mixed>
	 */
	private function get_collection_args(): array {
		return [
			'page'     => [
				'description'       => __( 'Page number.', 'my-enterprise-plugin' ),
				'type'              => 'integer',
				'default'           => 1,
				'minimum'           => 1,
				'sanitize_callback' => 'absint',
			],
			'per_page' => [
				'description'       => __( 'Items per page.', 'my-enterprise-plugin' ),
				'type'              => 'integer',
				'default'           => 20,
				'minimum'           => 1,
				'maximum'           => 100,
				'sanitize_callback' => 'absint',
			],
			'status'   => [
				'description'       => __( 'Filter by status.', 'my-enterprise-plugin' ),
				'type'              => 'string',
				'default'           => 'active',
				'enum'              => [ 'active', 'inactive', 'all' ],
				'sanitize_callback' => 'sanitize_text_field',
			],
		];
	}

	/**
	 * Args for single item operations.
	 *
	 * @return array<string, mixed>
	 */
	private function get_item_args(): array {
		return [
			'title'   => [
				'description'       => __( 'Item title.', 'my-enterprise-plugin' ),
				'type'              => 'string',
				'required'          => true,
				'minLength'         => 1,
				'maxLength'         => 255,
				'sanitize_callback' => 'sanitize_text_field',
			],
			'content' => [
				'description'       => __( 'Item content.', 'my-enterprise-plugin' ),
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'wp_kses_post',
			],
		];
	}

	/**
	 * Arg definition for a numeric ID.
	 *
	 * @return array<string, mixed>
	 */
	private function get_id_arg(): array {
		return [
			'description'       => __( 'Unique item ID.', 'my-enterprise-plugin' ),
			'type'              => 'integer',
			'required'          => true,
			'minimum'           => 1,
			'sanitize_callback' => 'absint',
		];
	}
}