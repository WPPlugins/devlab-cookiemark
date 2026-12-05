<?php
/**
 * Plugin bootstrap.
 *
 * @package DevLab_Cookiemark
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's components together.
 */
class DevLab_LGPD_Plugin {

	/**
	 * Single instance.
	 *
	 * @var DevLab_LGPD_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance, creating it on first use.
	 *
	 * @return DevLab_LGPD_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers the components. Private: use DevLab_LGPD_Plugin::instance().
	 */
	private function __construct() {
		// The saving rules (capability, sanitising) live in the settings class.
		new DevLab_LGPD_Settings();

		if ( is_admin() ) {
			// The admin UI is only loaded in the dashboard.
			new DevLab_LGPD_Admin();
		} else {
			// The banner only exists on the public side. It decides for itself
			// whether anything should be printed (master switch, previews...).
			new DevLab_LGPD_Banner();
		}
	}
}
