<?php
/**
 * Front end: enqueues the banner's CSS and JS and prints its markup.
 *
 * @package DevLab_Cookiemark
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prints the cookie notice on the public side of the site.
 *
 * The HTML is the same for every visitor and starts hidden. The script decides,
 * in the browser, whether to show it (no accepted cookie yet). That keeps the
 * output safe for page caches and means no database query depends on the
 * visitor.
 */
class DevLab_LGPD_Banner {

	/**
	 * Handle shared by the stylesheet and the script.
	 */
	const HANDLE = 'devlab-lgpd-banner';

	/**
	 * Cached answer of should_render(), so enqueueing and printing agree.
	 *
	 * @var bool|null
	 */
	private $render = null;

	/**
	 * Cleaned settings, read once per request.
	 *
	 * @var array|null
	 */
	private $settings = null;

	/**
	 * Registers the front-end hooks, unless the master switch is off, in which
	 * case the plugin adds no hooks at all.
	 */
	public function __construct() {
		if ( ! DevLab_LGPD_Settings::is_enabled() ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		// Priority 10: the markup must come before wp_print_footer_scripts (priority 20),
		// otherwise the script would run before the banner exists in the page.
		add_action( 'wp_footer', array( $this, 'render' ), 10 );
	}

	/**
	 * Whether the banner belongs on the request being served.
	 *
	 * @return bool
	 */
	private function should_render() {
		if ( null === $this->render ) {
			$this->render = ! is_admin() && ! is_customize_preview() && ! is_embed();
		}

		return $this->render;
	}

	/**
	 * Returns the cleaned settings, reading them only once.
	 *
	 * @return array
	 */
	private function settings() {
		if ( null === $this->settings ) {
			$this->settings = DevLab_LGPD_Settings::get();
		}

		return $this->settings;
	}

	/**
	 * Loads the stylesheet and the script, and passes the colours to the
	 * stylesheet as CSS variables. The colours are validated hex values.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_render() ) {
			return;
		}

		$settings = $this->settings();

		wp_enqueue_style(
			self::HANDLE,
			DEVLAB_LGPD_URL . 'assets/css/banner.css',
			array(),
			DEVLAB_LGPD_VERSION
		);

		wp_add_inline_style(
			self::HANDLE,
			sprintf(
				'.devlab-lgpd-banner{--devlab-lgpd-bg:%1$s;--devlab-lgpd-text:%2$s;--devlab-lgpd-button:%3$s;--devlab-lgpd-button-text:%4$s;}',
				$settings['color_bg'],
				$settings['color_text'],
				$settings['color_button'],
				$settings['color_button_text']
			)
		);

		wp_enqueue_script(
			self::HANDLE,
			DEVLAB_LGPD_URL . 'assets/js/banner.js',
			array(),
			DEVLAB_LGPD_VERSION,
			true
		);
	}

	/**
	 * Prints the banner at the end of the page. It is hidden until the script
	 * confirms that the visitor has not accepted yet.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->should_render() ) {
			return;
		}

		$settings   = $this->settings();
		$policy_url = $settings['privacy_url'];

		// No custom link: fall back to the page chosen in Settings > Privacy, if any.
		if ( '' === $policy_url ) {
			$policy_url = (string) get_privacy_policy_url();
		}

		// The cookie is scoped to this WordPress install, as WordPress does for its own cookies.
		$cookie_path = defined( 'COOKIEPATH' ) ? COOKIEPATH : '/';
		?>
		<div
			id="devlab-lgpd-banner"
			class="devlab-lgpd-banner devlab-lgpd-banner--<?php echo esc_attr( $settings['position'] ); ?>"
			role="dialog"
			aria-modal="false"
			aria-label="<?php echo esc_attr__( 'Cookie notice', 'devlab-cookiemark' ); ?>"
			aria-describedby="devlab-lgpd-text"
			data-cookie="<?php echo esc_attr( DevLab_LGPD_Settings::COOKIE_NAME ); ?>"
			data-days="<?php echo esc_attr( (string) DevLab_LGPD_Settings::COOKIE_DAYS ); ?>"
			data-path="<?php echo esc_attr( $cookie_path ); ?>"
			hidden
		>
			<div class="devlab-lgpd-banner__inner">
				<p id="devlab-lgpd-text" class="devlab-lgpd-banner__text">
					<?php echo wp_kses( DevLab_LGPD_Settings::add_noopener( wp_kses( $settings['text'], DevLab_LGPD_Settings::allowed_html() ) ), DevLab_LGPD_Settings::allowed_html() ); ?>
					<?php if ( '' !== $policy_url ) : ?>
						<a class="devlab-lgpd-banner__policy" href="<?php echo esc_url( $policy_url ); ?>"><?php esc_html_e( 'Privacy Policy', 'devlab-cookiemark' ); ?></a>
					<?php endif; ?>
				</p>
				<button type="button" class="devlab-lgpd-banner__button"><?php echo esc_html( $settings['button_text'] ); ?></button>
			</div>
		</div>
		<?php
	}
}
