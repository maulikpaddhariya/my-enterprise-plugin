<?php
/**
 * Plugin bootstrap / service container.
 *
 * This is the central class of the plugin. Think of it as the "brain" —
 * it holds references to every major service the plugin provides and decides
 * when to start them.
 *
 * Design pattern used: Singleton + Service Container (simplified).
 *
 * Why Singleton? Because WordPress is a global-state environment. We need
 * exactly ONE instance of our plugin running per request. The Singleton pattern
 * guarantees that.
 *
 * @package MyEnterprisePlugin\Core
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Core;

use MyEnterprisePlugin\Admin\AdminLoader;
use MyEnterprisePlugin\Api\RestApiLoader;
use MyEnterprisePlugin\Frontend\FrontendLoader;
use MyEnterprisePlugin\Services\OrderService;
use MyEnterprisePlugin\Database\QueryBuilder;

/**
 * Class Plugin
 *
 * Boots and wires together all plugin components.
 */
final class Plugin {

	/**
	 * The single instance of this class.
	 *
	 * Declared private so it can only be set inside this class.
	 */
	private static ?Plugin $instance = null;

	/**
	 * Registry of resolved service objects.
	 *
	 * Once a service is created, we store it here so the same object is
	 * returned every time (lazy singleton services).
	 *
	 * @var array<string, object>
	 */
	private array $services = [];

	/**
	 * Private constructor — prevents `new Plugin()` from outside this class.
	 */
	private function __construct() {}

	/**
	 * Returns (or creates) the single instance.
	 *
	 * Usage anywhere in the plugin:
	 *   $plugin = Plugin::get_instance();
	 *
	 * @return static
	 */
	public static function get_instance(): static {
		if ( null === static::$instance ) {
			static::$instance = new static();
		}
		return static::$instance;
	}

	/**
	 * Boot the plugin.
	 *
	 * Called once on 'plugins_loaded'. Registers loaders for each area
	 * (admin, frontend, REST API) and shared services.
	 */
	public function boot(): void {
		// Load translated strings.
		$this->load_textdomain();

		// Register shared / core services available to all loaders.
		$this->register_services();

		// Conditionally load admin or frontend components.
		// We check is_admin() to avoid loading admin-only code on the frontend.
		if ( is_admin() ) {
			$this->make( AdminLoader::class )->register();
		} else {
			$this->make( FrontendLoader::class )->register();
		}

		// REST API runs on both admin and frontend requests.
		$this->make( RestApiLoader::class )->register();
	}

	/**
	 * Load plugin text domain for i18n (internationalisation).
	 *
	 * The text domain must match the one declared in the plugin header.
	 * Translations are loaded from /languages/my-enterprise-plugin-{locale}.mo
	 */
	private function load_textdomain(): void {
		load_plugin_textdomain(
			'my-enterprise-plugin',
			false,
			dirname( MY_EP_BASENAME ) . '/languages'
		);
	}

	/**
	 * Register services that other parts of the plugin need.
	 *
	 * Think of this as a very simple "service container" — we bind a class
	 * name to a factory closure. When something asks for QueryBuilder, we
	 * create it here (once) and return the same instance every time.
	 */
	private function register_services(): void {
		// Bind QueryBuilder — shared across the plugin.
		$this->bind( QueryBuilder::class, fn() => new QueryBuilder() );

		// Bind OrderService — depends on QueryBuilder.
		$this->bind( OrderService::class, fn() => new OrderService( $this->make( QueryBuilder::class ) ) );
	}

	/**
	 * Bind a class to a factory.
	 *
	 * @param string   $abstract The class or interface name (the "key").
	 * @param \Closure $factory  A closure that creates the object.
	 */
	public function bind( string $abstract, \Closure $factory ): void {
		// We store the factory, not the object yet. Objects are created lazily.
		$this->services[ $abstract ] = $factory;
	}

	/**
	 * Resolve a service by class name.
	 *
	 * First call: runs the factory and caches the result.
	 * Subsequent calls: returns the cached instance.
	 *
	 * @template T of object
	 * @param class-string<T> $abstract
	 * @return T
	 * @throws \RuntimeException If no binding exists and the class cannot be instantiated.
	 */
	public function make( string $abstract ): object {
		// Already instantiated? Return cached.
		if ( isset( $this->services[ $abstract ] ) && is_object( $this->services[ $abstract ] ) && ! ( $this->services[ $abstract ] instanceof \Closure ) ) {
			return $this->services[ $abstract ]; // @phpstan-ignore-line
		}

		// Has a factory? Run it and cache the result.
		if ( isset( $this->services[ $abstract ] ) && $this->services[ $abstract ] instanceof \Closure ) {
			$instance = ( $this->services[ $abstract ] )();
			$this->services[ $abstract ] = $instance;
			return $instance; // @phpstan-ignore-line
		}

		// No binding — try to create directly (no constructor dependencies).
		if ( class_exists( $abstract ) ) {
			return new $abstract();
		}

		throw new \RuntimeException(
			sprintf( 'No binding found for [%s] in the plugin container.', $abstract )
		);
	}

	/**
	 * Prevent cloning — there must always be exactly one instance.
	 */
	private function __clone() {}
}