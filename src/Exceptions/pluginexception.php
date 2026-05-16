<?php
/**
 * Plugin Exception.
 *
 * A custom exception class specific to our plugin.
 *
 * ─── WHY CUSTOM EXCEPTIONS? ─────────────────────────────────────────────────
 * Generic PHP exceptions (like \RuntimeException) work, but custom exceptions
 * let you:
 *  1. Catch ONLY our plugin's errors without catching unrelated exceptions.
 *  2. Add plugin-specific context (error codes, user messages, data).
 *  3. Provide clearer error messages and logs.
 *
 * Usage:
 *   throw new PluginException( 'Item not found.', 'item_not_found', 404 );
 *
 *   try {
 *       ...
 *   } catch ( PluginException $e ) {
 *       // Handle only OUR plugin's errors.
 *       error_log( $e->getMessage() );
 *   }
 *
 * @package MyEnterprisePlugin\Exceptions
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Exceptions;

/**
 * Class PluginException
 */
class PluginException extends \RuntimeException {

	/**
	 * @param string          $message   Human-readable error description.
	 * @param string          $code      Machine-readable error code (e.g. 'item_not_found').
	 * @param int             $http_code HTTP status code if this maps to an HTTP error.
	 * @param \Throwable|null $previous  Previous exception (for chaining).
	 */
	public function __construct(
		string $message,
		private readonly string $code_string = 'plugin_error',
		private readonly int $http_code = 500,
		?\Throwable $previous = null
	) {
		// Pass a numeric code to parent (PHP exceptions use int codes).
		parent::__construct( $message, $http_code, $previous );
	}

	/**
	 * Get the machine-readable error code string.
	 *
	 * @return string
	 */
	public function get_code_string(): string {
		return $this->code_string;
	}

	/**
	 * Get the HTTP status code.
	 *
	 * @return int
	 */
	public function get_http_code(): int {
		return $this->http_code;
	}

	/**
	 * Convert to a WP_Error for use in REST API responses.
	 *
	 * @return \WP_Error
	 */
	public function to_wp_error(): \WP_Error {
		return new \WP_Error(
			$this->code_string,
			$this->getMessage(),
			[ 'status' => $this->http_code ]
		);
	}
}