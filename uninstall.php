<?php

// Check that code was called from ClassicPress with uninstallation constant declared.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Hard-coded rather than referencing the plugin's constants: ClassicPress
// calls uninstall.php standalone, without loading the main plugin file
// first, so those constants are never defined here.
//
// This is the literal option name the plugin actually stores its settings
// under (see SETTINGS_OPTION_NAME in the main plugin file). Fixes a real
// bug in the pre-2.0.0 plugin's uninstall.php, which deleted 'azrcrv-rsss'
// instead - that key was never the storage key (it's the admin page slug),
// so uninstalling the pre-2.0.0 plugin never actually removed a site's
// saved suffix.
$option_name = 'azrcrv-rss';

/**
 * Delete the plugin's own option for the current site.
 *
 * This plugin has no database table and no cron event, so there is nothing
 * else to clean up.
 */
function azrcrv_rsss_uninstall_cleanup( $option_name ) {
	delete_option( $option_name );
}

// Remove from single site.
if ( ! is_multisite() ) {

	azrcrv_rsss_uninstall_cleanup( $option_name );

	// Remove from every site on a multisite network.
} else {
	global $wpdb;

	$site_ids         = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
	$original_site_id = get_current_blog_id();

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );

		azrcrv_rsss_uninstall_cleanup( $option_name );
	}

	switch_to_blog( $original_site_id );

	// Deliberately no delete_site_option() call here (fixes a bug in the
	// pre-2.0.0 plugin's uninstall.php): neither this plugin nor its
	// predecessor ever writes a network-level option via
	// update_site_option()/add_site_option() - settings are always
	// per-site - so there was never anything for that call to clean up.
}
