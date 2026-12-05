<?php
/**
 * Settings screen.
 *
 * Variables provided by DevLab_LGPD_Admin::render_page():
 *
 * @var array  $devlab_lgpd_settings   Cleaned settings, text fields already resolved.
 * @var string $devlab_lgpd_wp_policy  URL of the WordPress privacy policy page, or ''.
 * @var string $devlab_lgpd_option_key Name of the option (prefix of the field names).
 *
 * @package DevLab_Cookiemark
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the name attribute of a field.
 *
 * @param string $option Option name.
 * @param string $key    Setting key.
 * @return string
 */
$devlab_lgpd_name = static function ( $option, $key ) {
	return $option . '[' . $key . ']';
};

// Shown in the preview and, as a placeholder, in the privacy field.
$devlab_lgpd_has_link = '' !== $devlab_lgpd_settings['privacy_url'] || '' !== $devlab_lgpd_wp_policy;
?>
<div class="wrap devlab-lgpd-wrap">
	<h1><?php esc_html_e( 'Cookiemark', 'devlab-cookiemark' ); ?></h1>
	<hr class="wp-header-end">

	<?php settings_errors(); ?>

	<div class="devlab-lgpd-layout">
		<div class="devlab-lgpd-main">

			<div class="notice notice-info inline devlab-lgpd-scope">
				<p>
					<strong><?php esc_html_e( 'This is an informational notice, not a consent management tool.', 'devlab-cookiemark' ); ?></strong>
					<?php esc_html_e( 'It shows a message and remembers, in the visitor\'s browser, that the visitor accepted it (with the button, or with Escape while the notice has the focus). It does not block, delay or manage scripts or cookies from other tools, and it does not make your site compliant with any law, including Brazil\'s LGPD. Make sure your privacy policy describes the cookies your site uses, and ask a qualified professional if you need legal advice.', 'devlab-cookiemark' ); ?>
				</p>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( DevLab_LGPD_Settings::GROUP ); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Cookie notice', 'devlab-cookiemark' ); ?></th>
							<td>
								<input type="hidden" name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'enabled' ) ); ?>" value="0">
								<label for="devlab-lgpd-enabled">
									<input
										type="checkbox"
										id="devlab-lgpd-enabled"
										name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'enabled' ) ); ?>"
										value="1"
										<?php checked( $devlab_lgpd_settings['enabled'] ); ?>
									>
									<?php esc_html_e( 'Show the notice on the site', 'devlab-cookiemark' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Turn this off to hide the notice everywhere without deactivating the plugin.', 'devlab-cookiemark' ); ?></p>
							</td>
						</tr>

						<tr>
							<th scope="row"><label for="devlab-lgpd-text-field"><?php esc_html_e( 'Notice text', 'devlab-cookiemark' ); ?></label></th>
							<td>
								<textarea
									id="devlab-lgpd-text-field"
									name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'text' ) ); ?>"
									class="large-text"
									rows="4"
									maxlength="<?php echo esc_attr( (string) DevLab_LGPD_Settings::TEXT_MAX ); ?>"
								><?php echo esc_textarea( $devlab_lgpd_settings['text'] ); ?></textarea>
								<p class="description">
									<?php
									printf(
										/* translators: 1: <a> tag, 2: <strong> tag, 3: <em> tag (shown as code). */
										esc_html__( 'You may use %1$s, %2$s and %3$s. Any other HTML is removed.', 'devlab-cookiemark' ),
										'<code>&lt;a href=&quot;&hellip;&quot;&gt;</code>',
										'<code>&lt;strong&gt;</code>',
										'<code>&lt;em&gt;</code>'
									);
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><label for="devlab-lgpd-button-field"><?php esc_html_e( 'Accept button text', 'devlab-cookiemark' ); ?></label></th>
							<td>
								<input
									type="text"
									id="devlab-lgpd-button-field"
									name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'button_text' ) ); ?>"
									value="<?php echo esc_attr( $devlab_lgpd_settings['button_text'] ); ?>"
									class="regular-text"
									maxlength="<?php echo esc_attr( (string) DevLab_LGPD_Settings::BUTTON_MAX ); ?>"
								>
							</td>
						</tr>

						<tr>
							<th scope="row"><label for="devlab-lgpd-privacy-field"><?php esc_html_e( 'Privacy Policy link', 'devlab-cookiemark' ); ?></label></th>
							<td>
								<input
									type="text"
									id="devlab-lgpd-privacy-field"
									name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'privacy_url' ) ); ?>"
									value="<?php echo esc_attr( $devlab_lgpd_settings['privacy_url'] ); ?>"
									class="regular-text code"
									inputmode="url"
									autocomplete="off"
									placeholder="<?php echo esc_attr( $devlab_lgpd_wp_policy ); ?>"
									data-has-default="<?php echo '' !== $devlab_lgpd_wp_policy ? '1' : '0'; ?>"
								>
								<p class="description">
									<?php
									if ( '' !== $devlab_lgpd_wp_policy ) {
										esc_html_e( 'Optional. Leave empty to link to the Privacy Policy page you chose in WordPress (the address shown in gray).', 'devlab-cookiemark' );
									} else {
										esc_html_e( 'Optional. Leave empty and no link is shown. You can also pick a Privacy Policy page under Settings > Privacy, and it will be used automatically.', 'devlab-cookiemark' );
									}
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Position', 'devlab-cookiemark' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Position', 'devlab-cookiemark' ); ?></legend>
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'position' ) ); ?>"
											value="bottom"
											<?php checked( $devlab_lgpd_settings['position'], 'bottom' ); ?>
										>
										<?php esc_html_e( 'Bottom of the page', 'devlab-cookiemark' ); ?>
									</label><br>
									<label>
										<input
											type="radio"
											name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'position' ) ); ?>"
											value="top"
											<?php checked( $devlab_lgpd_settings['position'], 'top' ); ?>
										>
										<?php esc_html_e( 'Top of the page', 'devlab-cookiemark' ); ?>
									</label>
								</fieldset>
							</td>
						</tr>

						<tr>
							<th scope="row"><label for="devlab-lgpd-color-bg"><?php esc_html_e( 'Background color', 'devlab-cookiemark' ); ?></label></th>
							<td>
								<input
									type="text"
									id="devlab-lgpd-color-bg"
									name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'color_bg' ) ); ?>"
									value="<?php echo esc_attr( $devlab_lgpd_settings['color_bg'] ); ?>"
									class="devlab-lgpd-color"
									data-default-color="<?php echo esc_attr( DevLab_LGPD_Settings::defaults()['color_bg'] ); ?>"
								>
							</td>
						</tr>

						<tr>
							<th scope="row"><label for="devlab-lgpd-color-text"><?php esc_html_e( 'Text color', 'devlab-cookiemark' ); ?></label></th>
							<td>
								<input
									type="text"
									id="devlab-lgpd-color-text"
									name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'color_text' ) ); ?>"
									value="<?php echo esc_attr( $devlab_lgpd_settings['color_text'] ); ?>"
									class="devlab-lgpd-color"
									data-default-color="<?php echo esc_attr( DevLab_LGPD_Settings::defaults()['color_text'] ); ?>"
								>
							</td>
						</tr>

						<tr>
							<th scope="row"><label for="devlab-lgpd-color-button"><?php esc_html_e( 'Button color', 'devlab-cookiemark' ); ?></label></th>
							<td>
								<input
									type="text"
									id="devlab-lgpd-color-button"
									name="<?php echo esc_attr( $devlab_lgpd_name( $devlab_lgpd_option_key, 'color_button' ) ); ?>"
									value="<?php echo esc_attr( $devlab_lgpd_settings['color_button'] ); ?>"
									class="devlab-lgpd-color"
									data-default-color="<?php echo esc_attr( DevLab_LGPD_Settings::defaults()['color_button'] ); ?>"
								>
								<p class="description"><?php esc_html_e( 'The label on the button turns white or dark by itself, so it stays readable.', 'devlab-cookiemark' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>

				<h2 class="title"><?php esc_html_e( 'Preview', 'devlab-cookiemark' ); ?></h2>
				<p id="devlab-lgpd-contrast" class="devlab-lgpd-contrast" role="status" aria-live="polite"></p>

				<div
					id="devlab-lgpd-preview"
					class="devlab-lgpd-preview devlab-lgpd-preview--<?php echo esc_attr( $devlab_lgpd_settings['position'] ); ?>"
					aria-hidden="true"
				>
					<div class="devlab-lgpd-preview__page">
						<span class="devlab-lgpd-preview__line"></span>
						<span class="devlab-lgpd-preview__line devlab-lgpd-preview__line--short"></span>
						<span class="devlab-lgpd-preview__line"></span>
					</div>
					<div class="devlab-lgpd-preview__bar">
						<p class="devlab-lgpd-preview__text">
							<span id="devlab-lgpd-preview-text"><?php echo wp_kses( $devlab_lgpd_settings['text'], DevLab_LGPD_Settings::allowed_html() ); ?></span>
							<a id="devlab-lgpd-preview-link" href="#" tabindex="-1"<?php echo $devlab_lgpd_has_link ? '' : ' hidden'; ?>><?php esc_html_e( 'Privacy Policy', 'devlab-cookiemark' ); ?></a>
						</p>
						<span id="devlab-lgpd-preview-button" class="devlab-lgpd-preview__button"><?php echo esc_html( $devlab_lgpd_settings['button_text'] ); ?></span>
					</div>
				</div>

				<?php submit_button(); ?>
			</form>
		</div>

		<aside class="devlab-lgpd-side">
			<?php require DEVLAB_LGPD_DIR . 'admin/views/portfolio-box.php'; ?>
		</aside>
	</div>
</div>
