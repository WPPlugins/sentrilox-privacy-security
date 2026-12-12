=== Sentrilox Privacy Consent & Website Security ===
Contributors: sentrilox
Tags: cookie consent, privacy, gdpr, security, dpdp
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie consent bar (GDPR, CCPA, India DPDP), automated SHA-256 consent ledger, client-side script firewall, and WordPress security checks.

== Description ==

**Sentrilox** connects your WordPress site to the Sentrilox privacy operations and client-side security platform—while also providing built-in WordPress security health diagnostics and opt-in server-side hardening controls.

Over 80% of WordPress breaches exploit outdated plugins, exposed configuration files, and unmonitored third-party scripts. Sentrilox combines verified visitor consent management with active client-side script protection in one lightweight integration (~12 KB gzipped).

= Key Privacy & Consent Features (via Sentrilox Cloud) =

* **Strict Prior-Consent Tracker Blocking:** Loads first in `<head>` to pause external pixels (Google Analytics, Meta Pixel, TikTok, Hotjar, Clarity) and inline tracking scripts until visitor consent is granted.
* **Real-Time Cookie Guard & Cleaner:** Prevents optional tracking cookies before approval and automatically deletes existing tracking cookies when a visitor clicks Reject or revokes consent.
* **1-Click Consent Withdrawal:** Renders a clean corner Privacy Shield icon so visitors can update or withdraw consent at any time.
* **Auto Geo-Adapted Compliance:** Supports EU/UK GDPR (Google Consent Mode v2), US CCPA/GPC, India DPDP Act, UAE PDPL, and Singapore PDPA.
* **Multilingual Switcher & Built-In Audio Readout:** Supports 10 Indian languages (English, Hindi, Punjabi, Tamil, Telugu, Marathi, Bengali, Gujarati, Kannada, Malayalam) plus French, German, Spanish, and Arabic—with zero-cost native browser audio readout.
* **Tamper-Evident Consent Proof Database:** Logs every Accept, Reject, and custom choice with anonymized SHA-256 IP hashes and UTC timestamps, downloadable as CSV for audits.
* **Hosted Data Rights Portal (DSAR):** Give visitors a self-service portal for data access, correction, opt-out, and deletion requests.

= Key Website Security & Hardening Features =

* **Client-Side Script Firewall:** Alerts you inside your Sentrilox console when an unauthorized third-party JavaScript domain loads on checkout or login pages.
* **WordPress Security Health Audit:** Locally inspects your installation for pending plugin updates, HTTPS status, default `admin` username exposure, and public debug output.
* **Opt-In WordPress Hardening Toggles:** Optionally enable baseline HTTP Security Headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `HSTS`), disable XML-RPC, hide the WordPress version tag, and activate a lightweight login brute-force limiter.

== External Services ==

This plugin connects to the **Sentrilox** cloud service (`https://sentrilox.com`) **only after** a site administrator enters and saves a valid Sentrilox Site Key in **Settings > Sentrilox**. No external scripts are loaded and no data is transmitted upon plugin activation without a configured Site Key.

When a valid Site Key is configured, the plugin communicates with Sentrilox for the following purposes:

1. **Consent & Script Shield Engine (`https://sentrilox.com/cdn/c.js`):** Loaded on the frontend to render the cookie consent bar, block trackers before consent, and monitor unauthorized third-party scripts.
2. **Site Configuration & Plan Sync (`https://sentrilox.com/api/site-config.php`):** Queried using your Site Key to retrieve region consent mode, allowed script hosts, and active subscription tier (cached for 6 hours in WordPress transients).
3. **Consent Proof Logging (`https://sentrilox.com/api/log-consent.php`):** When a visitor clicks Accept, Reject, or saves preferences, the visitor's anonymous ID, selected categories, and a one-way SHA-256 hashed IP are recorded in your Sentrilox consent proof ledger.
4. **Unauthorized Script Alerts (`https://sentrilox.com/api/alert.php`):** If the Client-Side Script Firewall detects an unapproved external script URL executing on a page, that script URL and page URL are reported to your Sentrilox alert dashboard.

This service is operated by Sentrilox (MILLION PIECES). Please review our legal policies before connecting your site:

* [Sentrilox Terms & Conditions](https://sentrilox.com/terms)
* [Sentrilox Privacy Policy](https://sentrilox.com/privacy)

== Installation ==

1. Upload the `sentrilox-privacy-security` folder to `/wp-content/plugins/` or install directly through **Plugins > Add New** in WordPress.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Settings > Sentrilox**.
4. Create a free account at [sentrilox.com](https://sentrilox.com/app/register.php), add your domain, and copy your Site Key (starts with `sx_`).
5. Paste your Site Key into **Settings > Sentrilox**, choose any optional WordPress hardening toggles, and click **Save Sentrilox Settings**.

== Frequently Asked Questions ==

= Does this plugin work without creating a Sentrilox account? =

The local WordPress Security Health Audit and all 4 opt-in WordPress hardening toggles (Security Headers, XML-RPC disable, Version Hide, Login Limiter) work locally with no external account. To display the Cookie Consent Bar, record SHA-256 consent proofs, and activate Client-Side Script Firewall alerts, paste a free Site Key from sentrilox.com.

= How do Free and Paid plans activate? =

Start completely free with 1 website. When you upgrade to Starter, Growth (5 sites), or Agency (25 sites) on sentrilox.com, your WordPress plugin automatically syncs your active tier via your Site Key (or click "Sync Plan Status Now" inside Settings > Sentrilox for instant refresh). No separate Pro ZIP file is required.

= Will the consent script slow down my WordPress website? =

No. The Sentrilox engine is pure Vanilla JavaScript (~12 KB gzipped) rendered inside an isolated Shadow DOM with zero external CSS libraries and zero layout shift.

== Screenshots ==

1. Sentrilox Settings, Site Key Connection, and Local WordPress Security Health Audit.
2. Clean Shadow DOM Cookie Consent Bar with Multilingual Switcher and Audio Readout.
3. Automated Consent Proof Database and Security Shield Alerts in Sentrilox Console.

== Changelog ==

= 1.0.0 =
* Initial release on WordPress.org.
* Added Site Key integration for Sentrilox Consent & Script Integrity engine (`c.js`).
* Added automatic plan status sync with 6-hour caching and manual sync button.
* Added local WordPress Security Health Audit (plugin hygiene, HTTPS, default admin check, debug/editor checks).
* Added 4 opt-in WordPress hardening toggles (HTTP security headers, XML-RPC block, version hide, login brute-force limiter).

== Upgrade Notice ==

= 1.0.0 =
Initial public release of Sentrilox Privacy Consent & Website Security for WordPress.
