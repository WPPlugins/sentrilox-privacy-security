<?php
/**
 * Lightweight, opt-in WordPress security hardening & internal health diagnostics.
 * Runs locally on the site with zero external server dependency.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Sentrilox_Hardening {

	/**
	 * Register opt-in hardening hooks based on saved settings.
	 */
	public static function init() {
		$settings = sentrilox_get_settings();

		if ( ! empty( $settings['enable_headers'] ) ) {
			add_action( 'send_headers', array( __CLASS__, 'send_security_headers' ) );
		}

		if ( ! empty( $settings['disable_xmlrpc'] ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			remove_action( 'wp_head', 'rsd_link' );
		}

		if ( ! empty( $settings['hide_wp_version'] ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
		}

		if ( ! empty( $settings['limit_login_attempts'] ) ) {
			add_filter( 'authenticate', array( __CLASS__, 'check_login_lockout' ), 30, 3 );
			add_action( 'wp_login_failed', array( __CLASS__, 'record_failed_login' ) );
			add_action( 'wp_login', array( __CLASS__, 'clear_failed_logins' ), 10, 2 );
		}
	}

	/**
	 * Send baseline HTTP security headers.
	 */
	public static function send_security_headers() {
		if ( headers_sent() ) {
			return;
		}
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		if ( is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
		}
	}

	/**
	 * Create an anonymized, privacy-safe transient key for the visitor IP.
	 *
	 * @return string
	 */
	private static function get_ip_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return 'sentrilox_login_' . substr( hash( 'sha256', $ip . wp_salt( 'auth' ) ), 0, 20 );
	}

	/**
	 * Block login attempts if threshold (5 consecutive failures in 15 minutes) is exceeded.
	 *
	 * @param WP_User|WP_Error|null $user     User or error.
	 * @param string                $username Submitted username.
	 * @param string                $password Submitted password.
	 * @return WP_User|WP_Error|null
	 */
	public static function check_login_lockout( $user, $username, $password ) {
		if ( empty( $username ) && empty( $password ) ) {
			return $user;
		}
		$attempts = (int) get_transient( self::get_ip_key() );
		if ( $attempts >= 5 ) {
			return new WP_Error(
				'sentrilox_too_many_retries',
				esc_html__( 'Too many failed sign-in attempts. Please wait 15 minutes before trying again.', 'sentrilox-privacy-security' )
			);
		}
		return $user;
	}

	/**
	 * Increment failed login counter for the hashed IP.
	 */
	public static function record_failed_login() {
		$key      = self::get_ip_key();
		$attempts = (int) get_transient( $key );
		set_transient( $key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
	}

	/**
	 * Reset failed login counter on successful sign-in.
	 */
	public static function clear_failed_logins() {
		delete_transient( self::get_ip_key() );
	}

	/**
	 * Run local WordPress security & privacy readiness audit checks.
	 *
	 * @return array
	 */
	public static function run_local_audit() {
		$checks   = array();
		$settings = sentrilox_get_settings();
		$site_key = sentrilox_sanitize_site_key( $settings['site_key'] );

		// 1. Sentrilox Consent & Script Shield Connection
		$checks[] = array(
			'title'  => __( 'Sentrilox Consent & Script Shield', 'sentrilox-privacy-security' ),
			'status' => '' !== $site_key ? 'pass' : 'fail',
			'detail' => '' !== $site_key
				? __( 'Connected. Cookie consent bar, prior-consent tracker blocking, and client-side monitoring are active.', 'sentrilox-privacy-security' )
				: __( 'Not connected yet. Paste your Site Key above to activate cookie consent logging and client-side script monitoring.', 'sentrilox-privacy-security' ),
		);

		// 2. Outdated Plugins Check
		$plugin_updates = get_site_transient( 'update_plugins' );
		$outdated_count = ( is_object( $plugin_updates ) && ! empty( $plugin_updates->response ) && is_array( $plugin_updates->response ) )
			? count( $plugin_updates->response )
			: 0;

		$checks[] = array(
			'title'  => __( 'Plugin Update Hygiene', 'sentrilox-privacy-security' ),
			'status' => 0 === $outdated_count ? 'pass' : ( $outdated_count <= 2 ? 'warn' : 'fail' ),
			'detail' => 0 === $outdated_count
				? __( 'All installed plugins appear up to date.', 'sentrilox-privacy-security' )
				: sprintf(
					/* translators: %d: number of outdated plugins */
					_n(
						'%d plugin has a pending update. Over 80%% of WordPress breaches exploit outdated plugins and unmonitored scripts.',
						'%d plugins have pending updates. Over 80%% of WordPress breaches exploit outdated plugins and unmonitored scripts.',
						$outdated_count,
						'sentrilox-privacy-security'
					),
					$outdated_count
				),
		);

		// 3. HTTPS / SSL Check
		$is_https = is_ssl() || ( 0 === strpos( home_url(), 'https://' ) );
		$checks[] = array(
			'title'  => __( 'HTTPS / TLS Encryption', 'sentrilox-privacy-security' ),
			'status' => $is_https ? 'pass' : 'fail',
			'detail' => $is_https
				? __( 'Site URL uses HTTPS encrypted transport.', 'sentrilox-privacy-security' )
				: __( 'Site is not configured with HTTPS. Enable SSL to protect visitor credentials and consent records.', 'sentrilox-privacy-security' ),
		);

		// 4. Default 'admin' Username Check
		$has_default_admin = ( false !== username_exists( 'admin' ) );
		$checks[]          = array(
			'title'  => __( 'Default "admin" Username', 'sentrilox-privacy-security' ),
			'status' => $has_default_admin ? 'warn' : 'pass',
			'detail' => $has_default_admin
				? __( 'A user account named "admin" exists. Automated brute-force bots target this username first.', 'sentrilox-privacy-security' )
				: __( 'No default "admin" username detected.', 'sentrilox-privacy-security' ),
		);

		// 5. Debug Display & File Editor Check
		$debug_display = defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY && defined( 'WP_DEBUG' ) && WP_DEBUG;
		$file_edit_off = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
		$checks[]      = array(
			'title'  => __( 'Debug Output & Built-in File Editor', 'sentrilox-privacy-security' ),
			'status' => $debug_display ? 'fail' : ( $file_edit_off ? 'pass' : 'warn' ),
			'detail' => $debug_display
				? __( 'WP_DEBUG_DISPLAY is enabled. Disable public PHP error output to avoid leaking server file paths.', 'sentrilox-privacy-security' )
				: ( $file_edit_off
					? __( 'Debug display is off and DISALLOW_FILE_EDIT is enabled.', 'sentrilox-privacy-security' )
					: __( 'Debug display is off. Consider defining DISALLOW_FILE_EDIT as true in wp-config.php for extra hardening.', 'sentrilox-privacy-security' ) ),
		);

		// 6. Hardening Controls Status
		$active_guards = (int) ! empty( $settings['enable_headers'] )
			+ (int) ! empty( $settings['disable_xmlrpc'] )
			+ (int) ! empty( $settings['hide_wp_version'] )
			+ (int) ! empty( $settings['limit_login_attempts'] );

		$checks[] = array(
			'title'  => __( 'Active WordPress Hardening Controls', 'sentrilox-privacy-security' ),
			'status' => $active_guards >= 3 ? 'pass' : 'warn',
			'detail' => sprintf(
				/* translators: %d: number of enabled hardening toggles out of 4 */
				__( '%d of 4 opt-in WordPress hardening toggles enabled (Security Headers, XML-RPC Block, Version Hide, Login Limiter).', 'sentrilox-privacy-security' ),
				$active_guards
			),
		);

		return $checks;
	}
}
