<?php
/**
 * Frontend Loader.
 *
 * Registers all frontend (public-facing) hooks and assets.
 * Only loaded when is_admin() is false.
 *
 * @package MyEnterprisePlugin\Frontend
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Frontend;

use MyEnterprisePlugin\Interfaces\Hookable;

/**
 * Class FrontendLoader
 */
final class FrontendLoader implements Hookable {

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_shortcode( 'my_ep_items', [ $this, 'render_items_shortcode' ] );
	}

	/**
	 * Enqueue frontend CSS and JS.
	 */
	public function enqueue_assets(): void {
		wp_enqueue_style(
			'my-ep-frontend',
			MY_EP_ASSETS_URL . 'frontend-app.css',
			[],
			MY_EP_VERSION
		);

		wp_enqueue_script(
			'my-ep-frontend',
			MY_EP_ASSETS_URL . 'frontend-app.js',
			[ 'jquery' ],
			MY_EP_VERSION,
			true
		);

		wp_localize_script(
			'my-ep-frontend',
			'myEpFrontend',
			[
				'restUrl' => rest_url( 'my-ep/v1/' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ), // Standard WP REST nonce for frontend.
			]
		);
	}

	/**
	 * Render the [my_ep_items] shortcode.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_items_shortcode( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'status' => 'active',
				'limit'  => '10',
			],
			$atts,
			'my_ep_items'
		);

		$status = sanitize_text_field( $atts['status'] );
		$limit  = absint( $atts['limit'] );

		ob_start();
		include MY_EP_PATH . 'templates/frontend/items-list.php';
		return (string) ob_get_clean();
	}
}