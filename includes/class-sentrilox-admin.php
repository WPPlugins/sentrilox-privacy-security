<?php
/**
 * Sentrilox WordPress Admin Settings Page, Plan Sync & Health Dashboard.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Sentrilox_Admin {

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_styles' ) );
		add_action( 'admin_post_sentrilox_sync_plan', array( __CLASS__, 'handle_manual_plan_sync' ) );
	}

	/**
	 * Add Settings > Sentrilox menu item.
	 */
	public static function register_menu() {
		add_options_page(
			__( 'Sentrilox Privacy & Security', 'sentrilox-privacy-security' ),
			__( 'Sentrilox', 'sentrilox-privacy-security' ),
			'manage_options',
			'sentrilox-privacy-security',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue clean admin CSS exclusively on the Sentrilox settings page.
	 *
	 * @param string $hook Current admin screen hook.
	 */
	public static function enqueue_admin_styles( $hook ) {
		if ( 'settings_page_sentrilox-privacy-security' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'sentrilox-admin-css',
			SENTRILOX_PLUGIN_URL . 'assets/admin.css',
			array(),
			SENTRILOX_VERSION
		);
	}

	/**
	 * Register settings with strict sanitization.
	 */
	public static function register_settings() {
		register_setting(
			'sentrilox_settings_group',
			SENTRILOX_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize submitted plugin settings.
	 *
	 * @param mixed $input Raw form input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$raw_key   = isset( $input['site_key'] ) ? trim( sanitize_text_field( (string) $input['site_key'] ) ) : '';
		$clean_key = sentrilox_sanitize_site_key( $raw_key );

		if ( '' !== $raw_key && '' === $clean_key ) {
			add_settings_error(
				SENTRILOX_OPTION_KEY,
				'sentrilox_invalid_key',
				__( 'Invalid Site Key format. Please copy the exact key starting with "sx_" from your Sentrilox dashboard.', 'sentrilox-privacy-security' ),
				'error'
			);
		}

		// Clear cached plan status whenever settings are updated so fresh plan tier loads immediately.
		delete_transient( SENTRILOX_PLAN_TRANSIENT );

		return array(
			'site_key'             => $clean_key,
			'enable_headers'       => ! empty( $input['enable_headers'] ) ? 1 : 0,
			'disable_xmlrpc'       => ! empty( $input['disable_xmlrpc'] ) ? 1 : 0,
			'hide_wp_version'      => ! empty( $input['hide_wp_version'] ) ? 1 : 0,
			'limit_login_attempts' => ! empty( $input['limit_login_attempts'] ) ? 1 : 0,
		);
	}

	/**
	 * Fetch active Sentrilox plan status via wp_remote_get (cached 6 hours).
	 * Only executes when a valid Site Key is saved.
	 *
	 * @param string $site_key     Valid Site Key.
	 * @param bool   $force_reload Bypass transient cache.
	 * @return array|null
	 */
	public static function get_remote_plan_status( $site_key, $force_reload = false ) {
		if ( '' === $site_key ) {
			return null;
		}

		if ( ! $force_reload ) {
			$cached = get_transient( SENTRILOX_PLAN_TRANSIENT );
			if ( is_array( $cached ) && isset( $cached['site_key'] ) && $cached['site_key'] === $site_key ) {
				return $cached;
			}
		}

		$url = add_query_arg(
			array( 'id' => $site_key ),
			'https://sentrilox.com/api/site-config.php'
		);

		$response = wp_remote_get(
			esc_url_raw( $url ),
			array(
				'timeout' => 8,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return null;
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return null;
		}

		$result = array(
			'site_key'            => $site_key,
			'verified'            => ! empty( $data['verified'] ),
			'domain'              => isset( $data['domain'] ) ? sanitize_text_field( (string) $data['domain'] ) : '',
			'plan_tier'           => isset( $data['plan_tier'] ) ? sanitize_key( (string) $data['plan_tier'] ) : 'free',
			'subscription_status' => isset( $data['subscription_status'] ) ? sanitize_key( (string) $data['subscription_status'] ) : 'free',
			'shield_enabled'      => ! empty( $data['shield_enabled'] ),
			'synced_at'           => gmdate( 'Y-m-d H:i' ) . ' UTC',
		);

		set_transient( SENTRILOX_PLAN_TRANSIENT, $result, 6 * HOUR_IN_SECONDS );
		return $result;
	}

	/**
	 * Handle manual "Sync Plan Now" button click.
	 */
	public static function handle_manual_plan_sync() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'sentrilox-privacy-security' ) );
		}
		check_admin_referer( 'sentrilox_sync_plan_action' );

		$settings = sentrilox_get_settings();
		$site_key = sentrilox_sanitize_site_key( $settings['site_key'] );
		delete_transient( SENTRILOX_PLAN_TRANSIENT );
		if ( '' !== $site_key ) {
			self::get_remote_plan_status( $site_key, true );
		}

		set_transient( 'sentrilox_sync_notice_' . get_current_user_id(), 1, 30 );
		wp_safe_redirect(
			add_query_arg(
				array( 'page' => 'sentrilox-privacy-security' ),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render the Settings > Sentrilox admin workspace.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings    = sentrilox_get_settings();
		$site_key    = sentrilox_sanitize_site_key( $settings['site_key'] );
		$plan_status = self::get_remote_plan_status( $site_key );
		$audit_items = Sentrilox_Hardening::run_local_audit();
		$site_host   = wp_parse_url( home_url(), PHP_URL_HOST );
		$scan_url    = add_query_arg( array( 'scan' => $site_host ), 'https://sentrilox.com/' ) . '#scanner';
		$plan_tier   = ( is_array( $plan_status ) && ! empty( $plan_status['plan_tier'] ) ) ? strtoupper( $plan_status['plan_tier'] ) : 'FREE';
		$is_paid     = in_array( $plan_tier, array( 'STARTER', 'GROWTH', 'AGENCY' ), true );
		$sync_notice_key = 'sentrilox_sync_notice_' . get_current_user_id();
		$just_synced     = (bool) get_transient( $sync_notice_key );
		if ( $just_synced ) {
			delete_transient( $sync_notice_key );
		}
		?>
		<div class="wrap sx-wrap">
			<div class="sx-header">
				<div class="sx-brand-row">
					<span class="sx-logo-badge" aria-hidden="true">&#128737;</span>
					<div>
						<h1><?php esc_html_e( 'Sentrilox Privacy & Website Security', 'sentrilox-privacy-security' ); ?></h1>
						<p class="sx-sub"><?php esc_html_e( 'Automated cookie consent (GDPR, CCPA, India DPDP), SHA-256 proof database, client-side script monitoring, and WordPress security diagnostics.', 'sentrilox-privacy-security' ); ?></p>
					</div>
				</div>
				<div class="sx-header-actions">
					<a href="<?php echo esc_url( $scan_url ); ?>" target="_blank" rel="noopener noreferrer" class="button"><?php esc_html_e( 'Run External Deep Scan', 'sentrilox-privacy-security' ); ?></a>
					<a href="https://sentrilox.com/app/dashboard.php?tab=billing" target="_blank" rel="noopener noreferrer" class="button button-primary">
						<?php echo $is_paid ? esc_html__( 'Manage Subscription', 'sentrilox-privacy-security' ) : esc_html__( 'Upgrade Plan', 'sentrilox-privacy-security' ); ?>
					</a>
				</div>
			</div>

			<?php settings_errors( SENTRILOX_OPTION_KEY ); ?>
			<?php if ( $just_synced ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Plan status synced with Sentrilox successfully.', 'sentrilox-privacy-security' ); ?></p></div>
			<?php endif; ?>

			<!-- Security Context Banner (Factual, Data-Backed) -->
			<div class="sx-info-strip">
				<strong><?php esc_html_e( 'Why continuous protection matters:', 'sentrilox-privacy-security' ); ?></strong>
				<?php esc_html_e( 'Over 80% of WordPress breaches exploit outdated plugins, exposed configuration files, and unmonitored third-party scripts. Automated bots scan websites continuously for missing security headers and vulnerable components—activate real-time monitoring and verified consent logging in under 2 minutes.', 'sentrilox-privacy-security' ); ?>
			</div>

			<div class="sx-grid">
				<!-- Left Column: Connection + Hardening Controls -->
				<div class="sx-col-main">
					<form method="post" action="options.php">
						<?php settings_fields( 'sentrilox_settings_group' ); ?>

						<div class="sx-card">
							<h2><?php esc_html_e( '1. Connect Your Sentrilox Site Key', 'sentrilox-privacy-security' ); ?></h2>
							<p class="description">
								<?php esc_html_e( 'Paste your Site Key from your Sentrilox console to deploy the sub-15KB consent bar, automatic prior-consent tracker blocker, cookie cleaner, and client-side script firewall.', 'sentrilox-privacy-security' ); ?>
							</p>

							<table class="form-table" role="presentation">
								<tr>
									<th scope="row"><label for="sentrilox_site_key"><?php esc_html_e( 'Sentrilox Site Key', 'sentrilox-privacy-security' ); ?></label></th>
									<td>
										<input
											type="text"
											id="sentrilox_site_key"
											name="<?php echo esc_attr( SENTRILOX_OPTION_KEY ); ?>[site_key]"
											value="<?php echo esc_attr( $settings['site_key'] ); ?>"
											class="regular-text code"
											placeholder="sx_a1b2c3d4e5f6..."
										/>
										<p class="description">
											<?php esc_html_e( 'No key yet?', 'sentrilox-privacy-security' ); ?>
											<a href="https://sentrilox.com/app/register.php" target="_blank" rel="noopener noreferrer"><strong><?php esc_html_e( 'Get your free Site Key on sentrilox.com →', 'sentrilox-privacy-security' ); ?></strong></a>
										</p>
									</td>
								</tr>
							</table>

							<?php if ( '' !== $site_key ) : ?>
								<div class="sx-plan-box">
									<div>
										<span class="sx-pill <?php echo esc_attr( $is_paid ? 'sx-pill-pass' : 'sx-pill-neutral' ); ?>">
											<?php
											/* translators: %s: active plan tier name */
											echo esc_html( sprintf( __( 'Active Plan: %s', 'sentrilox-privacy-security' ), $plan_tier ) );
											?>
										</span>
										<?php if ( is_array( $plan_status ) && ! empty( $plan_status['shield_enabled'] ) ) : ?>
											<span class="sx-pill sx-pill-pass"><?php esc_html_e( 'Security Shield Pro: Active', 'sentrilox-privacy-security' ); ?></span>
										<?php endif; ?>
										<?php if ( is_array( $plan_status ) && ! empty( $plan_status['synced_at'] ) ) : ?>
											<span class="sx-muted">
												<?php
												/* translators: %s: UTC timestamp */
												echo esc_html( sprintf( __( 'Last synced: %s', 'sentrilox-privacy-security' ), $plan_status['synced_at'] ) );
												?>
											</span>
										<?php endif; ?>
									</div>
									<div>
										<a href="https://sentrilox.com/app/dashboard.php" target="_blank" rel="noopener noreferrer" class="button button-small"><?php esc_html_e( 'Open Consent Database', 'sentrilox-privacy-security' ); ?></a>
									</div>
								</div>
							<?php endif; ?>
						</div>

						<div class="sx-card">
							<h2><?php esc_html_e( '2. Lightweight WordPress Hardening (Opt-In)', 'sentrilox-privacy-security' ); ?></h2>
							<p class="description"><?php esc_html_e( 'Enable these safe, server-friendly security controls with zero theme editing. All options are off by default until you activate them.', 'sentrilox-privacy-security' ); ?></p>

							<table class="form-table" role="presentation">
								<tr>
									<th scope="row"><?php esc_html_e( 'HTTP Security Headers', 'sentrilox-privacy-security' ); ?></th>
									<td>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( SENTRILOX_OPTION_KEY ); ?>[enable_headers]" value="1" <?php checked( 1, (int) $settings['enable_headers'] ); ?> />
											<?php esc_html_e( 'Send X-Frame-Options, X-Content-Type-Options, Referrer-Policy, and HSTS (when HTTPS is active).', 'sentrilox-privacy-security' ); ?>
										</label>
									</td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Disable XML-RPC', 'sentrilox-privacy-security' ); ?></th>
									<td>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( SENTRILOX_OPTION_KEY ); ?>[disable_xmlrpc]" value="1" <?php checked( 1, (int) $settings['disable_xmlrpc'] ); ?> />
											<?php esc_html_e( 'Block XML-RPC amplification and credential-stuffing bot requests.', 'sentrilox-privacy-security' ); ?>
										</label>
									</td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Hide WordPress Version', 'sentrilox-privacy-security' ); ?></th>
									<td>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( SENTRILOX_OPTION_KEY ); ?>[hide_wp_version]" value="1" <?php checked( 1, (int) $settings['hide_wp_version'] ); ?> />
											<?php esc_html_e( 'Remove the WordPress generator meta tag from public HTML source.', 'sentrilox-privacy-security' ); ?>
										</label>
									</td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Login Brute-Force Limiter', 'sentrilox-privacy-security' ); ?></th>
									<td>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( SENTRILOX_OPTION_KEY ); ?>[limit_login_attempts]" value="1" <?php checked( 1, (int) $settings['limit_login_attempts'] ); ?> />
											<?php esc_html_e( 'Temporarily lock repeated failed sign-ins (5 consecutive failures = 15-minute cooldown using privacy-safe hashed IPs).', 'sentrilox-privacy-security' ); ?>
										</label>
									</td>
								</tr>
							</table>

							<?php submit_button( __( 'Save Sentrilox Settings', 'sentrilox-privacy-security' ) ); ?>
						</div>
					</form>

					<?php if ( '' !== $site_key ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:20px;">
							<input type="hidden" name="action" value="sentrilox_sync_plan" />
							<?php wp_nonce_field( 'sentrilox_sync_plan_action' ); ?>
							<button type="submit" class="button"><?php esc_html_e( 'Just Upgraded? Sync Plan Status Now', 'sentrilox-privacy-security' ); ?></button>
						</form>
					<?php endif; ?>
				</div>

				<!-- Right Column: Local WordPress Health Audit -->
				<div class="sx-col-side">
					<div class="sx-card">
						<h2><?php esc_html_e( 'WordPress Security & Privacy Health', 'sentrilox-privacy-security' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Live diagnostics for this WordPress installation:', 'sentrilox-privacy-security' ); ?></p>

						<div class="sx-audit-list">
							<?php foreach ( $audit_items as $item ) : ?>
								<div class="sx-audit-item sx-status-<?php echo esc_attr( $item['status'] ); ?>">
									<div class="sx-audit-title">
										<strong><?php echo esc_html( $item['title'] ); ?></strong>
										<span class="sx-pill sx-pill-<?php echo esc_attr( $item['status'] ); ?>">
											<?php
											if ( 'pass' === $item['status'] ) {
												esc_html_e( 'Pass', 'sentrilox-privacy-security' );
											} elseif ( 'warn' === $item['status'] ) {
												esc_html_e( 'Warning', 'sentrilox-privacy-security' );
											} else {
												esc_html_e( 'Action Needed', 'sentrilox-privacy-security' );
											}
											?>
										</span>
									</div>
									<p><?php echo esc_html( $item['detail'] ); ?></p>
								</div>
							<?php endforeach; ?>
						</div>

						<div class="sx-side-footer">
							<a href="<?php echo esc_url( $scan_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary" style="width:100%; text-align:center;">
								<?php esc_html_e( 'Audit Exposed .env, SPF/DMARC & Trackers →', 'sentrilox-privacy-security' ); ?>
							</a>
							<p class="sx-muted" style="margin-top:10px; margin-bottom:0;">
								<?php esc_html_e( 'Need help? Email support@sentrilox.com or view our', 'sentrilox-privacy-security' ); ?>
								<a href="https://sentrilox.com/how-it-works" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'setup guide', 'sentrilox-privacy-security' ); ?></a>.
							</p>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
