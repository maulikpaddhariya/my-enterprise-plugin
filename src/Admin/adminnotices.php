<?php
/**
 * Admin Notices.
 *
 * Displays admin notices (the blue/yellow/red banner messages you see
 * at the top of WordPress admin pages).
 *
 * We store notices in a transient (temporary cache) so they survive a
 * redirect. Without this, a notice set before a redirect would be lost.
 * This pattern is called "flash messages" (like in Laravel/Rails).
 *
 * @package MyEnterprisePlugin\Admin
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Admin;

use MyEnterprisePlugin\Interfaces\Hookable;

/**
 * Class AdminNotices
 */
final class AdminNotices implements Hookable {

	/**
	 * Transient key for queued notices.
	 */
	private const TRANSIENT_KEY = 'my_ep_admin_notices';

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'admin_notices', [ $this, 'display_notices' ] );
	}

	/**
	 * Display any queued notices and then clear them.
	 */
	public function display_notices(): void {
		$notices = get_transient( self::TRANSIENT_KEY );
		if ( ! is_array( $notices ) || empty( $notices ) ) {
			return;
		}

		foreach ( $notices as $notice ) {
			$type    = esc_attr( $notice['type'] ?? 'info' );
			$message = wp_kses_post( $notice['message'] ?? '' );

			if ( empty( $message ) ) {
				continue;
			}

			printf(
				'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
				$type,
				$message
			);
		}

		// Clear the notices after displaying them.
		delete_transient( self::TRANSIENT_KEY );
	}

	/**
	 * Add a notice to the queue.
	 *
	 * The notice is stored in a transient so it survives a redirect.
	 * It will be shown on the next admin page load.
	 *
	 * Usage:
	 *   AdminNotices::add( 'Settings saved!', 'success' );
	 *
	 * @param string $message HTML-safe message.
	 * @param string $type    'success', 'error', 'warning', or 'info'.
	 */
	public static function add( string $message, string $type = 'info' ): void {
		$valid_types = [ 'success', 'error', 'warning', 'info' ];
		$type        = in_array( $type, $valid_types, true ) ? $type : 'info';

		$notices   = get_transient( self::TRANSIENT_KEY );
		$notices   = is_array( $notices ) ? $notices : [];
		$notices[] = [ 'message' => $message, 'type' => $type ];

		// Store for 60 seconds — long enough for a redirect.
		set_transient( self::TRANSIENT_KEY, $notices, 60 );
	}
}