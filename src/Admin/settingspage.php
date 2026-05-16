<?php
/**
 * Settings Page.
 *
 * Implements the WordPress Settings API for our plugin's options.
 *
 * ─── WHY USE THE SETTINGS API? ──────────────────────────────────────────────
 * The Settings API is WordPress's official way to handle options forms.
 * It handles:
 *  - Nonce verification automatically.
 *  - Sanitisation callbacks (you define HOW to sanitise).
 *  - Success/error messages after save.
 *  - The actual saving to wp_options.
 *
 * This is SAFER and more integrated than manually handling $_POST and
 * calling update_option() yourself.
 *
 * ─── KEY CONCEPTS ───────────────────────────────────────────────────────────
 *
 * register_setting()   — Tells WordPress: "This option exists, and here's
 *                        how to sanitise it when someone saves it."
 *
 * add_settings_section() — A visual group of related fields (with a title).
 *
 * add_settings_field()   — One field inside a section. Links to a callback
 *                          that renders the HTML for that field.
 *
 * @package MyEnterprisePlugin\Admin
 */

declare( strict_types=1 );

namespace MyEnterprisePlugin\Admin;

use MyEnterprisePlugin\Interfaces\Hookable;

/**
 * Class SettingsPage
 */
final class SettingsPage implements Hookable {

	/**
	 * The option name in wp_options.
	 */
	private const OPTION_NAME = 'my_ep_settings';

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Register settings, sections, and fields.
	 *
	 * This runs on 'admin_init' every request (not just on settings pages).
	 * WordPress needs this for its internal options form handling.
	 */
	public function register_settings(): void {
		// ── register_setting() ───────────────────────────────────────────────
		// This one call does a LOT:
		//  - Registers 'my_ep_settings' as a known option (safe to update).
		//  - Defines the sanitise callback so values are ALWAYS cleaned.
		//  - Enables the built-in success/error messages after form submission.
		register_setting(
			'my_ep_settings_group',      // The group name (used in settings_fields()).
			self::OPTION_NAME,           // The wp_options key where data is stored.
			[
				'sanitize_callback' => [ $this, 'sanitize_settings' ],
				'default'           => $this->get_defaults(),
			]
		);

		// ── Section: General ─────────────────────────────────────────────────
		add_settings_section(
			'my_ep_general_section',                                             // Section ID.
			__( 'General Settings', 'my-enterprise-plugin' ),                   // Section title.
			[ $this, 'render_general_section_description' ],                    // Optional description callback.
			'my-ep-settings'                                                     // Which page this appears on (our menu slug).
		);

		// ── Field: Items per page ────────────────────────────────────────────
		add_settings_field(
			'items_per_page',
			__( 'Items Per Page', 'my-enterprise-plugin' ),
			[ $this, 'render_items_per_page_field' ],
			'my-ep-settings',
			'my_ep_general_section'
		);

		// ── Field: Enable feature X ──────────────────────────────────────────
		add_settings_field(
			'enable_feature_x',
			__( 'Enable Feature X', 'my-enterprise-plugin' ),
			[ $this, 'render_enable_feature_field' ],
			'my-ep-settings',
			'my_ep_general_section'
		);

		// ── Field: Remove data on uninstall ──────────────────────────────────
		add_settings_field(
			'remove_data_on_uninstall',
			__( 'Remove Data on Uninstall', 'my-enterprise-plugin' ),
			[ $this, 'render_remove_data_field' ],
			'my-ep-settings',
			'my_ep_general_section'
		);
	}

	/**
	 * Sanitise all settings values BEFORE they are saved.
	 *
	 * This callback is called by WordPress when the settings form is submitted.
	 * Whatever you return here is what gets saved to the database.
	 *
	 * Think of it as a guard: no raw, untrusted input ever touches the DB.
	 *
	 * @param mixed $raw_input The raw submitted data (typically an array).
	 * @return array<string, mixed> Cleaned data.
	 */
	public function sanitize_settings( mixed $raw_input ): array {
		if ( ! is_array( $raw_input ) ) {
			return $this->get_defaults();
		}

		return [
			'items_per_page'          => min( 100, max( 1, (int) ( $raw_input['items_per_page'] ?? 20 ) ) ),
			'enable_feature_x'        => ! empty( $raw_input['enable_feature_x'] ),
			'remove_data_on_uninstall' => ! empty( $raw_input['remove_data_on_uninstall'] ),
		];
	}

	/**
	 * Get default settings.
	 *
	 * @return array<string, mixed>
	 */
	private function get_defaults(): array {
		return [
			'items_per_page'          => 20,
			'enable_feature_x'        => true,
			'remove_data_on_uninstall' => false,
		];
	}

	/**
	 * Get the current saved settings, merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		return wp_parse_args( get_option( self::OPTION_NAME, [] ), $this->get_defaults() );
	}

	// ─── Render Callbacks ────────────────────────────────────────────────────

	/**
	 * Section description.
	 */
	public function render_general_section_description(): void {
		echo '<p>' . esc_html__( 'Configure the general plugin settings.', 'my-enterprise-plugin' ) . '</p>';
	}

	/**
	 * Items per page field.
	 */
	public function render_items_per_page_field(): void {
		$settings = $this->get_settings();
		$value    = (int) $settings['items_per_page'];
		?>
		<input
			type="number"
			id="items_per_page"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[items_per_page]"
			value="<?php echo esc_attr( (string) $value ); ?>"
			min="1"
			max="100"
			class="small-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Number of items to display per page (1–100).', 'my-enterprise-plugin' ); ?>
		</p>
		<?php
	}

	/**
	 * Enable feature X field.
	 */
	public function render_enable_feature_field(): void {
		$settings = $this->get_settings();
		$checked  = ! empty( $settings['enable_feature_x'] );
		?>
		<label for="enable_feature_x">
			<input
				type="checkbox"
				id="enable_feature_x"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_feature_x]"
				value="1"
				<?php checked( $checked ); ?>
			/>
			<?php esc_html_e( 'Enable Feature X functionality', 'my-enterprise-plugin' ); ?>
		</label>
		<?php
	}

	/**
	 * Remove data on uninstall field.
	 */
	public function render_remove_data_field(): void {
		$settings = $this->get_settings();
		$checked  = ! empty( $settings['remove_data_on_uninstall'] );
		?>
		<label for="remove_data_on_uninstall">
			<input
				type="checkbox"
				id="remove_data_on_uninstall"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[remove_data_on_uninstall]"
				value="1"
				<?php checked( $checked ); ?>
			/>
			<?php esc_html_e( 'Delete all plugin data when the plugin is deleted.', 'my-enterprise-plugin' ); ?>
		</label>
		<p class="description" style="color:#d63638;">
			<?php esc_html_e( 'Warning: This cannot be undone.', 'my-enterprise-plugin' ); ?>
		</p>
		<?php
	}
}