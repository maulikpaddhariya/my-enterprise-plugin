<?php
/**
 * Hookable Interface.
 *
 * ─── WHAT IS AN INTERFACE? ───────────────────────────────────────────────────
 * An interface is a CONTRACT. It says: "any class that implements me MUST have
 * these methods." The interface doesn't implement the methods — it just
 * declares them. The implementing class fills in the details.
 *
 * Why do we use interfaces?
 *  1. Consistency: Every loader class guarantees it has a register() method.
 *  2. Testability: In tests we can swap real loaders with fake "mock" ones.
 *  3. Type safety: PHP ensures the contract is fulfilled at the class level.
 *
 * Example:
 *   class AdminLoader implements Hookable {
 *       public function register(): void { ... }
 *   }
 *
 * @package MyEnterprisePlugin\Interfaces
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Interfaces;

/**
 * Interface Hookable
 *
 * Every class that registers WordPress hooks must implement this interface.
 */
interface Hookable {

	/**
	 * Register WordPress actions and filters.
	 *
	 * This method is called once during plugin boot. Put all your
	 * add_action() and add_filter() calls inside this method.
	 */
	public function register(): void;
}