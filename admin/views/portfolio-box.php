<?php
/**
 * "Meet DevLab" box shown beside the settings form.
 *
 * Rendered inside DevLab_LGPD_Admin::render_page(), so $this is the admin
 * object. The box lives on this screen only; nothing here appears elsewhere
 * in the dashboard. It says only what the linked page really offers.
 *
 * @package DevLab_Cookiemark
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="devlab-lgpd-portfolio">
	<h2 class="devlab-lgpd-portfolio__title"><?php esc_html_e( 'Meet DevLab', 'devlab-cookiemark' ); ?></h2>

	<div class="devlab-lgpd-feature">
		<img
			class="devlab-lgpd-portfolio__icon"
			src="<?php echo esc_url( DEVLAB_LGPD_URL . 'assets/svg/icon-devlab.svg' ); ?>"
			alt=""
			width="40"
			height="40"
		>
		<p class="devlab-lgpd-feature__headline"><?php esc_html_e( 'Plugins and themes for WordPress', 'devlab-cookiemark' ); ?></p>
		<p class="devlab-lgpd-feature__text"><?php esc_html_e( 'The DevLab Store lists our free and paid plugins and themes for WordPress.', 'devlab-cookiemark' ); ?></p>
		<a class="button button-primary" href="<?php echo esc_url( $this->utm_url( 'portfolio-store' ) ); ?>" target="_blank" rel="noopener">
			<?php esc_html_e( 'Visit the DevLab Store', 'devlab-cookiemark' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'devlab-cookiemark' ); ?></span>
		</a>
	</div>

	<p class="devlab-lgpd-portfolio__note">
		<?php esc_html_e( 'This is a plain link to our own site. Nothing is sent unless you click it.', 'devlab-cookiemark' ); ?>
	</p>
</div>
