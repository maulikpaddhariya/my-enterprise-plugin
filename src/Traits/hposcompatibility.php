<?php
/**
 * HPOS Compatibility Trait.
 *
 * ─── WHAT IS HPOS? ───────────────────────────────────────────────────────────
 * HPOS stands for High Performance Order Storage. It is a WooCommerce 7.1+
 * feature that moves order data from post meta (wp_postmeta) to dedicated,
 * optimised database tables (wc_orders, wc_orders_meta).
 *
 * Before HPOS:  Orders were stored as custom post type records in wp_posts
 *               with metadata in wp_postmeta. This works but is SLOW at scale
 *               because wp_postmeta has no efficient indexing for order queries.
 *
 * After HPOS:   Orders live in wc_orders (and related tables), allowing
 *               proper SQL indexes, faster queries, and better scalability.
 *
 * ─── WHAT DOES THIS MEAN FOR PLUGIN DEVELOPERS? ─────────────────────────────
 * Your plugin MUST NOT read/write order data via direct $wpdb queries to
 * wp_posts or wp_postmeta. Instead, ALWAYS use WooCommerce's Order object:
 *
 *   ❌ WRONG:  $wpdb->get_row("SELECT * FROM wp_posts WHERE post_type='shop_order'")
 *   ✓ RIGHT:  wc_get_order( $order_id )
 *
 *   ❌ WRONG:  get_post_meta( $order_id, '_billing_email', true )
 *   ✓ RIGHT:  $order->get_billing_email()
 *
 * To DECLARE your plugin is HPOS compatible, you call:
 *   \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MY_EP_FILE, true )
 *
 * If you DON'T declare compatibility, WooCommerce disables HPOS for the whole
 * site to avoid breaking third-party plugins. This is why declaring it matters.
 *
 * ─── HOW TO USE THIS TRAIT ───────────────────────────────────────────────────
 * Include this trait in any class that interacts with WooCommerce orders:
 *
 *   use HposCompatibility;
 *
 * Then call register_hpos_compatibility() from that class's register() method.
 *
 * @package MyEnterprisePlugin\Traits
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Traits;

/**
 * Trait HposCompatibility
 *
 * Declares WooCommerce HPOS compatibility and provides safe order accessors.
 */
trait HposCompatibility {

	/**
	 * Declare HPOS compatibility.
	 *
	 * Call this from your class's register() method if that class touches orders.
	 */
	public function register_hpos_compatibility(): void {
		add_action( 'before_woocommerce_init', static function (): void {
			// Only run if WooCommerce's FeaturesUtil exists.
			if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
				return;
			}

			// Tell WooCommerce: "this plugin supports HPOS".
			// The third parameter (true) = compatible, false = not compatible.
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables', // The feature name.
				MY_EP_FILE,            // Your plugin's main file path.
				true                   // Compatible: yes.
			);
		} );
	}

	/**
	 * Safely get a WooCommerce order object.
	 *
	 * Works correctly whether HPOS is enabled or not, because wc_get_order()
	 * is HPOS-aware — it checks the right storage backend automatically.
	 *
	 * @param int $order_id The order ID.
	 * @return \WC_Order|false
	 */
	protected function get_order( int $order_id ): \WC_Order|false {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return false;
		}

		$order = wc_get_order( $order_id );
		return ( $order instanceof \WC_Order ) ? $order : false;
	}

	/**
	 * Get an order meta value safely.
	 *
	 * ❌ Never use: get_post_meta( $order_id, $key, true )
	 * ✓  Always use: $order->get_meta( $key ) via this method.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $key      Meta key.
	 * @return mixed           Meta value, or empty string if not found.
	 */
	protected function get_order_meta( int $order_id, string $key ): mixed {
		$order = $this->get_order( $order_id );

		if ( false === $order ) {
			return '';
		}

		return $order->get_meta( $key );
	}

	/**
	 * Update an order meta value safely.
	 *
	 * ❌ Never use: update_post_meta( $order_id, $key, $value )
	 * ✓  Always use: $order->update_meta_data() + $order->save()
	 *
	 * @param int    $order_id Order ID.
	 * @param string $key      Meta key.
	 * @param mixed  $value    Meta value.
	 * @return bool            True on success.
	 */
	protected function update_order_meta( int $order_id, string $key, mixed $value ): bool {
		$order = $this->get_order( $order_id );

		if ( false === $order ) {
			return false;
		}

		$order->update_meta_data( $key, $value );
		$order->save(); // Must call save() to persist the changes.

		return true;
	}

	/**
	 * Query orders safely (HPOS-compatible).
	 *
	 * ❌ Never use: $wpdb->get_results( "SELECT * FROM wp_posts WHERE post_type = 'shop_order'" )
	 * ✓  Always use: wc_get_orders() with the args array.
	 *
	 * @param array<string, mixed> $args WC order query args.
	 * @return \WC_Order[]
	 */
	protected function query_orders( array $args = [] ): array {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return [];
		}

		return wc_get_orders( $args );
	}
}