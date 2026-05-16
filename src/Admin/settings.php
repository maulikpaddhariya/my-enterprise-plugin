<?php
/**
 * Settings Page Template.
 *
 * Uses the WordPress Settings API helpers to render the form.
 *
 * settings_fields()  — Outputs the hidden nonce, action, and option_page fields.
 *                       This is what makes the form SECURE. Without it, the
 *                       Settings API won't accept the form submission.
 *
 * do_settings_sections() — Renders all sections and fields registered for
 *                           the 'my-ep-settings' page.
 *
 * submit_button() — Outputs a standardised, accessible submit button.
 *
 * @package MyEnterprisePlugin
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">

	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<form method="post" action="options.php">
		<?php
		// outputs hidden nonce + action fields — REQUIRED for Settings API security.
		settings_fields( 'my_ep_settings_group' );

		// Renders all our registered sections and fields.
		do_settings_sections( 'my-ep-settings' );

		// Outputs the Save Changes button.
		submit_button( __( 'Save Settings', 'my-enterprise-plugin' ) );
		?>
	</form>

</div>