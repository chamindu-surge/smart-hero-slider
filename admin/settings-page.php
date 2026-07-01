<?php
/**
 * Admin settings page template for Smart Hero Slider.
 *
 * Included by SHS_Settings::render_page() — never accessed directly.
 * Capability check is performed before this file is required.
 *
 * @package SmartHeroSlider
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<p>
		<?php esc_html_e( 'Use the shortcode', 'smart-hero-slider' ); ?>
		<code>[smart_hero_slider]</code>
		<?php esc_html_e( 'on any page or post to display the slider.', 'smart-hero-slider' ); ?>
	</p>

	<?php settings_errors( SHS_OPTION_KEY ); ?>

	<form method="post" action="options.php">
		<?php
		settings_fields( 'shs_settings_group' );
		do_settings_sections( 'smart-hero-slider' );
		submit_button( __( 'Save Settings', 'smart-hero-slider' ) );
		?>
	</form>

	<hr>

	<h2><?php esc_html_e( 'Tools', 'smart-hero-slider' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Use these tools to verify your API key or force a cache refresh without waiting for expiry.', 'smart-hero-slider' ); ?>
	</p>

	<p>
		<button id="shs-test-api" class="button button-secondary">
			<?php esc_html_e( 'Test API Connection', 'smart-hero-slider' ); ?>
		</button>
		<button id="shs-refresh-movies" class="button button-secondary">
			<?php esc_html_e( 'Refresh Movies', 'smart-hero-slider' ); ?>
		</button>
	</p>

	<div id="shs-tool-result" style="margin-top:8px;font-weight:bold;"></div>

</div><!-- .wrap -->
