<?php
/**
 * Plugin Name:       DevLab Cookiemark
 * Plugin URI:        https://wordpress.org/plugins/devlab-cookiemark/
 * Description:       A light, informational cookie notice for your site. It shows a short message with an accept button, remembers the choice in a cookie and does not manage or block any scripts.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            DevLab
 * Author URI:        https://devlab.ia.br
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       devlab-cookiemark
 *
 * @package DevLab_Cookiemark
 */

defined( 'ABSPATH' ) || exit;

define( 'DEVLAB_LGPD_VERSION', '0.1.0' );
define( 'DEVLAB_LGPD_FILE', __FILE__ );
define( 'DEVLAB_LGPD_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEVLAB_LGPD_URL', plugin_dir_url( __FILE__ ) );
define( 'DEVLAB_LGPD_SLUG', 'devlab-cookiemark' );

/**
 * Simple autoloader for the plugin's classes.
 *
 * Maps DevLab_LGPD_Some_Class to class-devlab-lgpd-some-class.php, looked up
 * in /includes first and /admin second.
 *
 * @param string $class_name Fully qualified class name being loaded.
 * @return void
 */
function devlab_lgpd_autoload( $class_name ) {
	if ( 0 !== strpos( $class_name, 'DevLab_LGPD_' ) ) {
		return;
	}

	$file = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';

	foreach ( array( 'includes', 'admin' ) as $folder ) {
		$path = DEVLAB_LGPD_DIR . $folder . '/' . $file;

		if ( is_readable( $path ) ) {
			require_once $path;
			return;
		}
	}
}
spl_autoload_register( 'devlab_lgpd_autoload' );

/**
 * Returns the single plugin instance.
 *
 * @return DevLab_LGPD_Plugin
 */
function devlab_lgpd() {
	return DevLab_LGPD_Plugin::instance();
}

/**
 * Creates the settings option with its defaults on activation, so the front
 * end never needs an extra query to find out that the option does not exist.
 *
 * The text fields are saved empty on purpose: an empty text means "use the
 * default text in the site language", which is resolved when the page is
 * rendered, after the translations are loaded.
 *
 * @return void
 */
function devlab_lgpd_activate() {
	add_option( DevLab_LGPD_Settings::OPTION, DevLab_LGPD_Settings::defaults() );
}
register_activation_hook( __FILE__, 'devlab_lgpd_activate' );

devlab_lgpd();
