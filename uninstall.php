<?php
/**
 * Fired when the Sentrilox plugin is uninstalled from WordPress.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'sentrilox_settings' );
delete_transient( 'sentrilox_plan_status_cache' );
