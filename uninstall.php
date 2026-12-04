<?php
/**
 * Uninstall: remove plugin options and cached data.
 * Widgets placed in the "Newsletter Popup" area are left to WordPress.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gnp_settings' );
delete_transient( 'gnp_github_release_info' );
