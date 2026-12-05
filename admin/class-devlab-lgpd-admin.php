<?php
/**
 * Admin screen, menu, assets and the single dismissible notice.
 *
 * @package DevLab_Cookiemark
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything that lives in the dashboard.
 */
class DevLab_LGPD_Admin {

	/**
	 * Slug of the settings screen.
	 */
	const PAGE_SLUG = 'devlab-cookiemark';

	/**
	 * User meta that remembers the notice was dismissed.
	 */
	const NOTICE_META = 'devlab_lgpd_notice_dismissed';

	/**
	 * Nonce action for the dismiss request.
	 */
	const NOTICE_NONCE = 'devlab_lgpd_dismiss_notice';

	/**
	 * Hook suffix of the settings screen, set when the menu is registered.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Hook suffix of the shared top-level screen, when this plugin created it.
	 * That screen shows the same settings, so it needs the same assets.
	 *
	 * @var string
	 */
	private $parent_hook_suffix = '';

	/**
	 * Whether this plugin created the shared "DevLab" top-level menu.
	 *
	 * @var bool
	 */
	private $owns_parent_menu = false;

	/**
	 * Registers the admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_menu', array( $this, 'cleanup_parent_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_notice' ) );
		add_action( 'wp_ajax_devlab_lgpd_dismiss_notice', array( $this, 'ajax_dismiss_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DEVLAB_LGPD_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds the settings screen under the shared "DevLab" top-level menu,
	 * creating that menu when no other DevLab plugin has done it yet.
	 *
	 * @return void
	 */
	public function register_menu() {
		if ( ! $this->devlab_menu_exists() ) {
			$this->parent_hook_suffix = (string) add_menu_page(
				__( 'DevLab', 'devlab-cookiemark' ),
				__( 'DevLab', 'devlab-cookiemark' ),
				'manage_options',
				'devlab',
				array( $this, 'render_page' ),
				'dashicons-shield-alt',
				80
			);
			$this->owns_parent_menu   = true;
		}

		$this->hook_suffix = (string) add_submenu_page(
			'devlab',
			__( 'Cookiemark', 'devlab-cookiemark' ),
			__( 'Cookiemark', 'devlab-cookiemark' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Removes the duplicate "DevLab" sub-item that WordPress adds to a new
	 * top-level menu. Runs after the sub-item exists, and only when this
	 * plugin created the menu.
	 *
	 * @return void
	 */
	public function cleanup_parent_menu() {
		if ( $this->owns_parent_menu ) {
			remove_submenu_page( 'devlab', 'devlab' );
		}
	}

	/**
	 * Whether another DevLab plugin already registered the top-level menu.
	 *
	 * @return bool
	 */
	private function devlab_menu_exists() {
		global $menu;

		if ( ! is_array( $menu ) ) {
			return false;
		}

		foreach ( $menu as $item ) {
			if ( isset( $item[2] ) && 'devlab' === $item[2] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the screen being displayed is one that renders the settings.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return bool
	 */
	private function is_plugin_screen( $hook_suffix ) {
		if ( '' === $hook_suffix ) {
			return false;
		}

		return $hook_suffix === $this->hook_suffix || $hook_suffix === $this->parent_hook_suffix;
	}

	/**
	 * Adds a "Settings" link to the plugin's row on the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );

		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'devlab-cookiemark' ) . '</a>'
		);

		return $links;
	}

	/**
	 * Whether the one-time notice should be shown to the current user.
	 *
	 * @return bool
	 */
	private function notice_is_visible() {
		return current_user_can( 'manage_options' )
			&& ! get_user_meta( get_current_user_id(), self::NOTICE_META, true );
	}

	/**
	 * Loads the CSS and JS on this plugin's screen only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( ! $this->is_plugin_screen( $hook_suffix ) ) {
			return;
		}

		// Both come with WordPress; nothing is bundled.
		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style(
			'devlab-lgpd-admin',
			DEVLAB_LGPD_URL . 'assets/css/admin.css',
			array( 'wp-color-picker' ),
			DEVLAB_LGPD_VERSION
		);

		// Starting colours of the live preview (validated hex values).
		$settings = DevLab_LGPD_Settings::get();

		wp_add_inline_style(
			'devlab-lgpd-admin',
			sprintf(
				'#devlab-lgpd-preview{--devlab-lgpd-bg:%1$s;--devlab-lgpd-text:%2$s;--devlab-lgpd-button:%3$s;--devlab-lgpd-button-text:%4$s;}',
				$settings['color_bg'],
				$settings['color_text'],
				$settings['color_button'],
				$settings['color_button_text']
			)
		);

		wp_enqueue_script(
			'devlab-lgpd-admin',
			DEVLAB_LGPD_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			DEVLAB_LGPD_VERSION,
			true
		);

		$data = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => $this->notice_is_visible() ? wp_create_nonce( self::NOTICE_NONCE ) : '',
			'i18n'    => array(
				/* translators: %s: contrast ratio, for example 3.2. */
				'lowTextContrast'   => __( 'The text is hard to read on this background (contrast %s:1). Aim for at least 4.5:1.', 'devlab-cookiemark' ),
				/* translators: %s: contrast ratio, for example 1.8. */
				'lowButtonContrast' => __( 'The button blends into the background (contrast %s:1). Aim for at least 3:1.', 'devlab-cookiemark' ),
				'policyLink'        => __( 'Privacy Policy', 'devlab-cookiemark' ),
				'defaultButton'     => DevLab_LGPD_Settings::default_button_text(),
				'defaultText'       => DevLab_LGPD_Settings::default_text(),
			),
		);

		wp_localize_script( 'devlab-lgpd-admin', 'devlabLgpd', $data );
	}

	/**
	 * Builds a DevLab Store link with the campaign parameters.
	 *
	 * @param string $content Identifies which link was clicked (utm_content).
	 * @return string Unescaped URL; escape with esc_url() on output.
	 */
	public function utm_url( $content ) {
		return add_query_arg(
			array(
				'utm_source'   => 'wporg',
				'utm_medium'   => 'plugin',
				'utm_campaign' => DEVLAB_LGPD_SLUG,
				'utm_content'  => $content,
			),
			'https://devlab.ia.br/store/'
		);
	}

	/**
	 * Prints the single, dismissible notice. It is a short thank-you with a link
	 * to the author's site, and it is limited to this plugin's own screen.
	 *
	 * @return void
	 */
	public function maybe_show_notice() {
		$screen = get_current_screen();

		if ( ! $screen || ! $this->is_plugin_screen( $screen->id ) || ! $this->notice_is_visible() ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible devlab-lgpd-notice">
			<p>
				<strong><?php esc_html_e( 'Thanks for using DevLab Cookiemark.', 'devlab-cookiemark' ); ?></strong>
				<?php esc_html_e( 'DevLab builds plugins and themes for WordPress.', 'devlab-cookiemark' ); ?>
				<a href="<?php echo esc_url( $this->utm_url( 'notice-store' ) ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Visit the DevLab Store', 'devlab-cookiemark' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'devlab-cookiemark' ); ?></span>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Remembers, per user, that the notice was dismissed. It never returns.
	 *
	 * @return void
	 */
	public function ajax_dismiss_notice() {
		check_ajax_referer( self::NOTICE_NONCE, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		update_user_meta( get_current_user_id(), self::NOTICE_META, 1 );
		wp_send_json_success();
	}

	/**
	 * Renders the settings screen.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to access this page.', 'devlab-cookiemark' ),
				'',
				array( 'response' => 403 )
			);
		}

		$devlab_lgpd_settings   = DevLab_LGPD_Settings::get();
		$devlab_lgpd_wp_policy  = (string) get_privacy_policy_url();
		$devlab_lgpd_option_key = DevLab_LGPD_Settings::OPTION;

		include DEVLAB_LGPD_DIR . 'admin/views/settings-page.php';
	}
}
