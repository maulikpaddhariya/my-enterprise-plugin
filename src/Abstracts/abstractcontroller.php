<?php
/**
 * Abstract Controller.
 *
 * Provides shared, reusable security helpers to every controller in the plugin.
 *
 * ─── WHAT IS AN ABSTRACT CLASS? ─────────────────────────────────────────────
 * An abstract class is a "blueprint" that cannot be created directly (you can't
 * do `new AbstractController()`). Other classes extend it and gain all its
 * methods for free. Think of it as shared toolbox code.
 *
 * Every controller in the plugin extends this class so they all have access
 * to the same security utilities without copy-pasting code.
 *
 * ─── SECURITY CONCEPTS IN THIS CLASS ────────────────────────────────────────
 *
 * Sanitisation:  Strip dangerous characters from INPUT before using it.
 *               "hello<script>alert(1)</script>" → "hello"
 *
 * Escaping:      Make data SAFE FOR OUTPUT in a specific context (HTML, attr, URL).
 *               "O'Brian & Sons" → "O&#039;Brian &amp; Sons"
 *
 * Nonce:         A one-time token (Number Used Once) tied to an action and user.
 *               Prevents CSRF — Cross-Site Request Forgery, where a malicious
 *               site tricks a logged-in user into performing an unintended action.
 *
 * Capability:    Check that the logged-in user has permission to do something
 *               before doing it.
 *
 * @package MyEnterprisePlugin\Abstracts
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Abstracts;

/**
 * Class AbstractController
 */
abstract class AbstractController {

	// ─── Sanitisation Helpers ────────────────────────────────────────────────

	/**
	 * Sanitise a plain text field (strips all HTML).
	 *
	 * Use this for: form inputs, search queries, option values.
	 *
	 * @param mixed $value Raw input.
	 * @return string      Clean string.
	 */
	protected function sanitize_text( mixed $value ): string {
		return sanitize_text_field( (string) $value );
	}

	/**
	 * Sanitise a textarea (preserves newlines, strips HTML).
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	protected function sanitize_textarea( mixed $value ): string {
		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * Sanitise an email address.
	 *
	 * @param mixed $value Raw input.
	 * @return string      Valid email or empty string.
	 */
	protected function sanitize_email( mixed $value ): string {
		return sanitize_email( (string) $value );
	}

	/**
	 * Sanitise and validate an integer.
	 *
	 * @param mixed $value     Raw input.
	 * @param int   $min       Minimum allowed value.
	 * @param int   $max       Maximum allowed value.
	 * @return int             Clamped integer.
	 */
	protected function sanitize_int( mixed $value, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX ): int {
		$int = (int) $value;
		return max( $min, min( $max, $int ) );
	}

	/**
	 * Sanitise a URL.
	 *
	 * @param mixed $value Raw input.
	 * @return string      Safe URL or empty string.
	 */
	protected function sanitize_url( mixed $value ): string {
		return esc_url_raw( (string) $value );
	}

	/**
	 * Sanitise content that is allowed to contain some HTML (e.g. rich editor).
	 *
	 * Uses WordPress's wp_kses_post() which allows only "safe" HTML tags.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	protected function sanitize_html( mixed $value ): string {
		return wp_kses_post( (string) $value );
	}

	// ─── Escaping Helpers ────────────────────────────────────────────────────

	/**
	 * Escape for HTML output (inside HTML content).
	 *
	 * ALWAYS escape before echoing anything in HTML.
	 *
	 * @param mixed $value Value to escape.
	 * @return string
	 */
	protected function esc_html( mixed $value ): string {
		return esc_html( (string) $value );
	}

	/**
	 * Escape for HTML attribute output.
	 *
	 * Use inside HTML attributes: <input value="<?= $this->esc_attr($val) ?>">.
	 *
	 * @param mixed $value Value to escape.
	 * @return string
	 */
	protected function esc_attr( mixed $value ): string {
		return esc_attr( (string) $value );
	}

	/**
	 * Escape a URL for HTML output.
	 *
	 * Use for href, src, action attributes.
	 *
	 * @param mixed $value Value to escape.
	 * @return string
	 */
	protected function esc_url( mixed $value ): string {
		return esc_url( (string) $value );
	}

	// ─── Nonce Helpers ───────────────────────────────────────────────────────

	/**
	 * Create a nonce for a given action.
	 *
	 * Include this in any form or AJAX request that changes data.
	 * Usage: <input type="hidden" name="_nonce" value="<?= esc_attr($this->create_nonce('my_action')) ?>">
	 *
	 * @param string $action A descriptive name for the action.
	 * @return string        The nonce token (a short hash string).
	 */
	protected function create_nonce( string $action ): string {
		return wp_create_nonce( $action );
	}

	/**
	 * Verify a nonce and die if invalid.
	 *
	 * Call this at the very TOP of any form handler or AJAX handler before
	 * doing anything else. If the nonce is wrong or expired, execution stops.
	 *
	 * @param string $nonce  The token from the request.
	 * @param string $action The action it was created for.
	 * @throws \RuntimeException If nonce is invalid (only in non-AJAX context).
	 */
	protected function verify_nonce( string $nonce, string $action ): void {
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die(
				esc_html__( 'Security check failed. Please refresh the page and try again.', 'my-enterprise-plugin' ),
				esc_html__( 'Security Error', 'my-enterprise-plugin' ),
				[ 'response' => 403 ]
			);
		}
	}

	/**
	 * Verify a nonce from an AJAX request.
	 *
	 * Sends a JSON error response and exits if the nonce is wrong.
	 *
	 * @param string $nonce  The token from $_REQUEST.
	 * @param string $action The action name.
	 */
	protected function verify_ajax_nonce( string $nonce, string $action ): void {
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_send_json_error(
				[ 'message' => __( 'Security check failed.', 'my-enterprise-plugin' ) ],
				403
			);
		}
	}

	// ─── Capability / Permission Helpers ─────────────────────────────────────

	/**
	 * Check if the current user has a capability, and die if not.
	 *
	 * @param string $capability WordPress capability (e.g. 'manage_options').
	 */
	protected function require_capability( string $capability ): void {
		if ( ! current_user_can( $capability ) ) {
			wp_die(
				esc_html__( 'You do not have permission to perform this action.', 'my-enterprise-plugin' ),
				403
			);
		}
	}

	/**
	 * Get and sanitise a value from $_GET.
	 *
	 * @param string $key     Parameter name.
	 * @param string $default Default value if not present.
	 * @return string
	 */
	protected function get_query_param( string $key, string $default = '' ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET[ $key ] ) ? $this->sanitize_text( $_GET[ $key ] ) : $default;
	}

	/**
	 * Get and sanitise a value from $_POST.
	 *
	 * @param string $key     Parameter name.
	 * @param string $default Default value if not present.
	 * @return string
	 */
	protected function get_post_param( string $key, string $default = '' ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return isset( $_POST[ $key ] ) ? $this->sanitize_text( $_POST[ $key ] ) : $default;
	}

	/**
	 * Send a standard JSON success response.
	 *
	 * @param mixed $data Data to include in the response.
	 * @param int   $code HTTP status code.
	 */
	protected function json_success( mixed $data = null, int $code = 200 ): never {
		wp_send_json_success( $data, $code );
	}

	/**
	 * Send a standard JSON error response.
	 *
	 * @param string $message Human-readable error message.
	 * @param int    $code    HTTP status code.
	 */
	protected function json_error( string $message, int $code = 400 ): never {
		wp_send_json_error( [ 'message' => $message ], $code );
	}
}