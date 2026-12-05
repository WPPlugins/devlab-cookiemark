<?php
/**
 * Removes the plugin's data when it is deleted from the Plugins screen.
 *
 * @package DevLab_Cookiemark
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the option and the per-user "notice dismissed" flag of one site.
 *
 * The cookie the plugin sets lives in visitors' browsers; it cannot be
 * removed from here and expires by itself.
 *
 * @return void
 */
function devlab_lgpd_uninstall_site() {
	delete_option( 'devlab_lgpd_settings' );
	delete_metadata( 'user', 0, 'devlab_lgpd_notice_dismissed', '', true );
}

if ( is_multisite() ) {
	$devlab_lgpd_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $devlab_lgpd_site_ids as $devlab_lgpd_site_id ) {
		switch_to_blog( $devlab_lgpd_site_id );
		devlab_lgpd_uninstall_site();
		restore_current_blog();
	}
} else {
	devlab_lgpd_uninstall_site();
}
