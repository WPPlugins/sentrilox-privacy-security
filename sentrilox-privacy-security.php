<?php
/**
 * Plugin Name:       Sentrilox Privacy Consent & Website Security
 * Plugin URI:        https://sentrilox.com/
 * Description:       Unified cookie consent bar (GDPR, CCPA, India DPDP), automated SHA-256 consent proof ledger, client-side script firewall, and WordPress security health checks.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Sentrilox
 * Author URI:        https://sentrilox.com/about
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sentrilox-privacy-security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SENTRILOX_VERSION', '1.0.0' );
define( 'SENTRILOX_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SENTRILOX_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SENTRILOX_OPTION_KEY', 'sentrilox_settings' );
define( 'SENTRILOX_PLAN_TRANSIENT', 'sentrilox_plan_status_cache' );

require_once SENTRILOX_PLUGIN_DIR . 'includes/class-sentrilox-hardening.php';
require_once SENTRILOX_PLUGIN_DIR . 'includes/class-sentrilox-admin.php';

/**
 * Retrieve plugin settings with safe defaults.
 * All hardening toggles default to OFF so activation never alters site behavior unexpectedly.
 *
 * @return array
 */
function sentrilox_get_settings() {
	$defaults = array(
		'site_key'             => '',
		'enable_headers'       => 0,
		'disable_xmlrpc'       => 0,
		'hide_wp_version'      => 0,
		'limit_login_attempts' => 0,
	);
	$saved    = get_option( SENTRILOX_OPTION_KEY, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, $defaults );
}

/**
 * Sanitize and validate a Sentrilox Site Key.
 *
 * @param string $raw Raw input.
 * @return string
 */
function sentrilox_sanitize_site_key( $raw ) {
	$key = trim( sanitize_text_field( (string) $raw ) );
	if ( '' === $key ) {
		return '';
	}
	if ( preg_match( '/^sx_[a-zA-Z0-9]{8,64}$/', $key ) ) {
		return $key;
	}
	return '';
}

/**
 * Enqueue Sentrilox Consent & Script Integrity engine in <head> with priority 1 (no async)
 * ONLY when the site owner has configured a valid Site Key.
 */
function sentrilox_enqueue_frontend_engine() {
	if ( is_admin() ) {
		return;
	}
	$settings = sentrilox_get_settings();
	$site_key = sentrilox_sanitize_site_key( $settings['site_key'] );
	if ( '' === $site_key ) {
		return;
	}

	$script_url = add_query_arg(
		array( 'id' => $site_key ),
		'https://sentrilox.com/cdn/c.js'
	);

	wp_enqueue_script(
		'sentrilox-consent-shield',
		esc_url_raw( $script_url ),
		array(),
		SENTRILOX_VERSION,
		false
	);
}
add_action( 'wp_enqueue_scripts', 'sentrilox_enqueue_frontend_engine', 1 );

/**
 * Initialize hardening & admin components.
 */
function sentrilox_bootstrap_plugin() {
	Sentrilox_Hardening::init();
	if ( is_admin() ) {
		Sentrilox_Admin::init();
	}
}
add_action( 'plugins_loaded', 'sentrilox_bootstrap_plugin' );

/**
 * Add direct Settings link on the WordPress Plugins list page.
 *
 * @param array $links Existing action links.
 * @return array
 */
function sentrilox_plugin_action_links( $links ) {
	$settings_url = admin_url( 'options-general.php?page=sentrilox-privacy-security' );
	$custom_link  = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings & Audit', 'sentrilox-privacy-security' ) . '</a>';
	array_unshift( $links, $custom_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'sentrilox_plugin_action_links' );
