<?php
/**
 * Plugin Action Links.
 *
 * Adds custom links to the plugin's row on the WordPress Plugins screen
 * (wp-admin/plugins.php).
 *
 * You've seen these — "Settings | Deactivate | Delete". We add our own
 * "Settings" link so users can quickly get to our settings page.
 *
 * @package MyEnterprisePlugin\Admin
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Admin;

use MyEnterprisePlugin\Interfaces\Hookable;

/**
 * Class PluginActionLinks
 */
final class PluginActionLinks implements Hookable {

	/**
	 * Register hooks.
	 */
	public function register(): void {
		// 'plugin_action_links_{basename}' filters the links for a specific plugin.
		// MY_EP_BASENAME is "my-enterprise-plugin/my-enterprise-plugin.php".
		add_filter( 'plugin_action_links_' . MY_EP_BASENAME, [ $this, 'add_action_links' ] );
	}

	/**
	 * Add custom links to the Plugins screen.
	 *
	 * @param array<string, string> $links Existing links (HTML strings).
	 * @return array<string, string>       Modified links.
	 */
	public function add_action_links( array $links ): array {
		$custom_links = [
			'settings' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=my-ep-settings' ) ),
				esc_html__( 'Settings', 'my-enterprise-plugin' )
			),
			'docs' => sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
				esc_url( 'https://example.com/docs' ),
				esc_html__( 'Docs', 'my-enterprise-plugin' )
			),
		];

		// Prepend our links so they appear BEFORE "Deactivate".
		return array_merge( $custom_links, $links );
	}
}