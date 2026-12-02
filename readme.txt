=== BCT Guardian – Auto User Cleaner & Security ===
Contributors: bctguardian
Tags: user cleaner, spam registration, email verification, security, cron monitor
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Email verification, suspicious user cleanup with explicit opt-in, whitelist/blacklist management, and activity logs.

== Description ==

**BCT Guardian – Auto User Cleaner & Security** is designed to improve user registration security and database hygiene on WordPress by combining automated checks, suspicious account review, and whitelist/blacklist rules.

It includes the **Guardian Cron Monitor & Fallback System**, ensuring reliable 24-hour scheduled tasks even on environments where standard WP-Cron is disabled or irregular.

= Core Features (100% Free, No License Key Required) =

* **Guardian – 24H Cron Monitor & Fallback:**
  * Automated 24-hour execution monitoring (disabled by default until explicitly enabled by the administrator).
  * Automatic fallback system when `DISABLE_WP_CRON` is active.
  * Real-time status, last run, and next run display in the admin dashboard.
  * Manual "Run Cleanup Now" trigger that runs immediately without altering the 24H cycle.

* **Suspicious User Detection & Cleanup:**
  * Detects newly registered accounts with invalid or disposable email patterns.
  * Supports both opt-in automated cleanup (affecting only unverified accounts registered after plugin activation) and manual review actions (Mark Safe, Delete, Whitelist, Blacklist).
  * Bulk actions directly from the dashboard.

* **Whitelist & Blacklist Management:**
  * Maintain trusted email/domain whitelists and blocked blacklists.
  * Automatic validation during user registration.

* **Email Verification Checks:**
  * Email format validation, disposable/temporary domain detection, and time-limited verification tokens.

* **Activity Logs:**
  * Essential diagnostic logs for cleanup actions, suspicious users, and cron runs.

= Optional PRO Add-on =

For users who need additional external integrations, an optional separate add-on (**BCT Guardian PRO**) is available on [Business Center Team](https://licenze.businesscenterteam.com/piani-guardian-pro.php), adding Cloudflare Turnstile integration, Two-Factor Authentication (2FA), risk scoring, and custom registration forms.

== Installation ==

1. Upload the `bct-guardian` folder to the `/wp-content/plugins/` directory, or install the plugin directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **BCT Guardian** in the WordPress admin menu to review suspicious users and configure your security preferences.

== Frequently Asked Questions ==

= Is a license key required to use this plugin? =

No. All features included in **BCT Guardian – Auto User Cleaner & Security** are completely free and work immediately upon activation without any license key or external registration.

= Will activating the plugin delete my existing users? =

No. Automated cleanup is disabled by default upon activation and, once enabled by an administrator, only evaluates unverified accounts registered after the plugin was activated.

= What happens if WP-Cron is disabled on my server? =

BCT Guardian automatically detects if `DISABLE_WP_CRON` is enabled and activates its built-in fallback mechanism to keep your 24-hour security checks running reliably.

= Does running a manual cleanup reset my 24-hour schedule? =

No. Triggering a manual cleanup executes immediately while preserving your original 24-hour cron schedule.

== Screenshots ==

1. BCT Guardian main dashboard showing 24H Cron Monitor and suspicious user overview.
2. Whitelist and Blacklist management panel.
3. Cron Monitor, registration security rules, and cleanup configuration panel.
4. Plugin settings, explicit opt-in controls, and email verification options.

== Changelog ==

= 1.1.2 =
* Fixed: Removed unnecessary `wp-admin/includes/user.php` includes in admin dashboard action handlers.
* Security: Unified verification meta keys across Guardian and User Cleaner so existing or verified users can never be flagged or deleted.
* Security: Enforced strict opt-in (disabled by default) across all scheduled cron cleanup hooks (`bct_cron_hourly` and `bct_ev_reload_24h`).
* Improved: Moved all inline admin CSS and JavaScript to standard `wp_enqueue_style` and `wp_add_inline_script` calls.

= 1.1.1 =
* Removed: All license key checks, locked features, and external license server calls from the free plugin.
* Security: Removed automatic login on registration/verification and added expiring one-time verification tokens.

= 1.0.2 =
* Improved: 24H cron cycle stability and WP-Cron fallback optimization.

= 1.0.0 =
* Initial release of BCT Guardian Auto User Cleaner.

== Upgrade Notice ==

= 1.1.2 =
WordPress.org compliance and security update: enforces strict opt-in on all scheduled cleanup hooks, aligns user verification meta keys, and uses standard WordPress script/style enqueuing.
