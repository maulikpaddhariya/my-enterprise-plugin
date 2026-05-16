<?php
/**
 * REST API Loader.
 *
 * Registers all our custom REST API routes.
 *
 * ─── WHAT IS THE REST API? ───────────────────────────────────────────────────
 * The WordPress REST API lets JavaScript (or external apps) interact with your
 * WordPress site via HTTP requests, getting back JSON data.
 *
 * Example: fetch('/wp-json/my-ep/v1/items') → returns a list of items as JSON.
 *
 * This is what powers Gutenberg (the block editor) and is the modern way to
 * build interactive admin UIs without page reloads.
 *
 * ─── SECURITY IN REST API ────────────────────────────────────────────────────
 * Every route has a 'permission_callback' — this function runs FIRST and must
 * return true before WordPress runs your actual handler. Return false and
 * WordPress sends a 401/403 error automatically.
 *
 * NEVER use '__return_true' for routes that change data — that removes all
 * authentication.
 *
 * REST API uses its own nonce system: wp_create_nonce('wp_rest').
 * This nonce is sent in the X-WP-Nonce HTTP header.
 * WP_REST_Request verifies it automatically via wp_rest_check_request().
 *
 * @package MyEnterprisePlugin\Api
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Api;

use MyEnterprisePlugin\Interfaces\Hookable;

/**
 * Class RestApiLoader
 */
final class RestApiLoader implements Hookable {

	/**
	 * API namespace and version prefix for all our routes.
	 * Result: /wp-json/my-ep/v1/...
	 */
	public const NAMESPACE = 'my-ep/v1';

	/**
	 * Register hooks.
	 */
	public function register(): void {
		// 'rest_api_init' is the correct hook for registering REST routes.
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	/**
	 * Register all REST routes.
	 */
	public function register_routes(): void {
		( new ItemsController() )->register_routes();
	}
}