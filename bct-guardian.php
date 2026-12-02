<?php
/**
 * Plugin Name:       BCT Guardian – Auto User Cleaner & Security
 * Description:       Email verification, suspicious user cleanup with explicit opt-in, whitelist/blacklist management, and activity logs.
 * Version:           1.1.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Business Center Team Project
 * Author URI:        https://businesscenterteam.com
 * License:           GPLv2 or later
 * License URI:       https://gnu.org
 * Text Domain:       bct-guardian
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Unique constants (minimum 4 characters prefix: BCTGUAUU_)
 */
define( 'BCTGUAUU_VERSION', '1.1.2' );
define( 'BCTGUAUU_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'BCTGUAUU_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main admin page router
 */
function bctguauu_render_main_page() {
	if ( function_exists( 'bctguauu_render_dashboard' ) ) {
		bctguauu_render_dashboard();
	}
}

/**
 * Load core modules (100% free and unlocked)
 */
require_once BCTGUAUU_PLUGIN_PATH . 'includes/class-bct-logger.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/class-bct-email-checker.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/class-bct-whitelist-blacklist.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/class-bct-reload-24h.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/class-bct-secure-user-cleaner.php';

require_once BCTGUAUU_PLUGIN_PATH . 'includes/core/guardian/guardian.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/core/guardian/guardian-cron.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/core/guardian/badge-verified.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/core/guardian/bct-user-status.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/core/guardian/bct-sospetti-24h.php';
require_once BCTGUAUU_PLUGIN_PATH . 'includes/core/guardian/bct-yellow-users.php';

require_once BCTGUAUU_PLUGIN_PATH . 'modules/bct-guardian-banner.php';
require_once BCTGUAUU_PLUGIN_PATH . 'modules/dashboard/guardian-stats.php';
require_once BCTGUAUU_PLUGIN_PATH . 'modules/guardian-init.php';
require_once BCTGUAUU_PLUGIN_PATH . 'modules/guardian-block-admin.php';

require_once BCTGUAUU_PLUGIN_PATH . 'admin/dashboard.php';
require_once BCTGUAUU_PLUGIN_PATH . 'admin/bct-logo-manager.php';
require_once BCTGUAUU_PLUGIN_PATH . 'admin/settings-page.php';

/**
 * Safe activation hook:
 * - Saves installation timestamp so pre-existing users are never touched
 * - Marks pre-existing users as verified ONLY on the very first activation
 * - Keeps automatic cleanup disabled by default (strict opt-in)
 */
register_activation_hook( __FILE__, 'bctguauu_on_activation' );

function bctguauu_on_activation() {
	if ( ! get_option( 'bctguauu_installed_at' ) ) {
		update_option( 'bctguauu_installed_at', current_time( 'mysql', true ) );
	}

	if ( false === get_option( 'bctguauu_auto_cleanup_enabled', false ) ) {
		update_option( 'bctguauu_auto_cleanup_enabled', '0' );
	}

	if ( ! get_option( 'bctguauu_initial_users_migrated' ) ) {
		$existing_users = get_users( array( 'fields' => 'ID' ) );
		if ( ! empty( $existing_users ) ) {
			foreach ( $existing_users as $uid ) {
				$uid = (int) $uid;
				update_user_meta( $uid, 'bctguauu_email_verified', '1' );
				update_user_meta( $uid, 'bctguauu_verification_completed', '1' );
				update_user_meta( $uid, 'bctguauu_safe_user', '1' );
			}
		}
		update_option( 'bctguauu_initial_users_migrated', '1' );
	}
}

/**
 * Clean up scheduled cron events on plugin deactivation
 */
register_deactivation_hook( __FILE__, 'bctguauu_on_deactivation' );

function bctguauu_on_deactivation() {
	wp_clear_scheduled_hook( 'bctguauu_daily_cleanup' );
	wp_clear_scheduled_hook( 'bctguauu_24h_cleanup_event' );
}

/**
 * Initialize Settings API
 */
if ( class_exists( 'BCTGUAUU_Settings_Page' ) ) {
	add_action( 'admin_init', array( 'BCTGUAUU_Settings_Page', 'init' ) );
}

/**
 * Main Admin Menu
 */
add_action(
	'admin_menu',
	function () {
		add_menu_page(
			__( 'BCT Guardian', 'bct-guardian' ),
			__( 'BCT Guardian', 'bct-guardian' ),
			'manage_options',
			'bctguauu-cleaner',
			'bctguauu_render_main_page',
			'dashicons-shield-alt',
			26
		);

		add_submenu_page(
			'bctguauu-cleaner',
			__( 'Guardian Settings', 'bct-guardian' ),
			__( 'Settings', 'bct-guardian' ),
			'manage_options',
			'bctguauu-cleaner-settings',
			array( 'BCTGUAUU_Settings_Page', 'render' )
		);
	}
);

/**
 * Enqueue Admin CSS and Admin UI scripts (strictly scoped to plugin screens)
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();

		if ( ( $screen && false !== strpos( $screen->id, 'bctguauu-cleaner' ) ) || false !== strpos( (string) $hook, 'bctguauu-cleaner' ) ) {
			wp_enqueue_style(
				'bctguauu-admin-css',
				BCTGUAUU_PLUGIN_URL . 'includes/core/assets/admin.css',
				array(),
				BCTGUAUU_VERSION
			);

			wp_enqueue_media();

			$select_title = wp_json_encode( __( 'Select image', 'bct-guardian' ) );
			$inline_js    = 'document.addEventListener("click", function(e) {
				var btn = e.target.closest("#bct-select-image");
				if (!btn) { return; }
				e.preventDefault();
				if (typeof wp === "undefined" || !wp.media) { return; }
				var frame = wp.media({
					title: ' . $select_title . ',
					multiple: false
				});
				frame.on("select", function() {
					var attachment = frame.state().get("selection").first().toJSON();
					var input = document.getElementById("bct_popup_image");
					if (input && attachment && attachment.url) {
						input.value = attachment.url;
					}
				});
				frame.open();
			});
			document.addEventListener("change", function(e) {
				if (e.target && e.target.id === "bct-select-all") {
					var checked = e.target.checked;
					document.querySelectorAll(".bct-user-checkbox").forEach(function(cb) {
						cb.checked = checked;
					});
				}
			});';

			wp_add_inline_script( 'media-editor', $inline_js );
		}
	}
);
