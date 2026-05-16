<?php
/**
 * Admin Dashboard Template.
 *
 * Template files contain ONLY display logic (HTML + minimal PHP).
 * Business logic belongs in Service classes, NOT here.
 *
 * ALWAYS escape output before printing. Never echo raw PHP variables.
 *
 * Variables available in this template (passed from AdminMenu::render_dashboard()):
 * @var string $page_title
 *
 * @package MyEnterprisePlugin
 */

// Security: Prevent direct access.
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap my-ep-dashboard">

	<h1><?php echo esc_html( $page_title ); ?></h1>

	<?php
	// settings_errors() displays any messages from the Settings API.
	// This shows "Settings saved." after a settings form submission.
	settings_errors( 'my_ep_messages' );
	?>

	<div class="my-ep-dashboard__grid">

		<div class="card">
			<h2 class="title"><?php esc_html_e( 'Quick Stats', 'my-enterprise-plugin' ); ?></h2>
			<p>
				<?php
				// This is how you safely output dynamic values in templates:
				// 1. Get the value.
				// 2. Escape it with the correct function for context.
				// 3. Echo it.
				$total_items = ( new \MyEnterprisePlugin\Services\ItemService() )->count();
				echo esc_html(
					sprintf(
						/* translators: %d: number of items */
						_n( '%d item', '%d items', $total_items, 'my-enterprise-plugin' ),
						$total_items
					)
				);
				?>
			</p>
		</div>

		<div class="card">
			<h2 class="title"><?php esc_html_e( 'Getting Started', 'my-enterprise-plugin' ); ?></h2>
			<ul>
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=my-ep-items' ) ); ?>">
						<?php esc_html_e( 'View Items', 'my-enterprise-plugin' ); ?>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=my-ep-settings' ) ); ?>">
						<?php esc_html_e( 'Configure Settings', 'my-enterprise-plugin' ); ?>
					</a>
				</li>
			</ul>
		</div>

	</div><!-- .my-ep-dashboard__grid -->

</div><!-- .wrap -->