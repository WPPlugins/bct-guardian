<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * BCT Guardian — Suspicious Users 24H / 48H Module
 * Runs strictly when explicit opt-in is enabled in Settings.
 */

/* ============================================================
 * 1. Mark unverified users as Suspicious after 24H (Opt-in only)
 * ============================================================ */
add_action(
	'bctguauu_daily_cleanup',
	function () {
		if ( '1' !== (string) get_option( 'bctguauu_auto_cleanup_enabled', '0' ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Background hourly cron job.
		$user_ids = get_users(
			array(
				'meta_key'   => 'bctguauu_email_verified',
				'meta_value' => '0',
				'fields'     => 'ID',
			)
		);
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value

		foreach ( $user_ids as $user_id ) {
			$user_id = absint( $user_id );
			if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
				continue;
			}

			if ( class_exists( 'BCTGUAUU_Secure_User_Cleaner' ) && BCTGUAUU_Secure_User_Cleaner::is_user_verified( $user_id ) ) {
				continue;
			}

			$time = (int) get_user_meta( $user_id, 'bctguauu_email_token_time', true );
			if ( ! $time ) {
				continue;
			}

			if ( ( time() - $time ) > ( 24 * HOUR_IN_SECONDS ) ) {
				update_user_meta( $user_id, 'bctguauu_sospetto', '1' );
			}
		}
	}
);

/* ============================================================
 * 2. Delete unverified suspicious users after 48H (Opt-in only)
 * ============================================================ */
add_action(
	'bctguauu_daily_cleanup',
	function () {
		if ( '1' !== (string) get_option( 'bctguauu_auto_cleanup_enabled', '0' ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Background hourly cron job.
		$user_ids = get_users(
			array(
				'meta_key'   => 'bctguauu_sospetto',
				'meta_value' => '1',
				'fields'     => 'ID',
			)
		);
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value

		if ( empty( $user_ids ) ) {
			return;
		}

		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		foreach ( $user_ids as $user_id ) {
			$user_id = absint( $user_id );
			if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
				continue;
			}

			if ( class_exists( 'BCTGUAUU_Secure_User_Cleaner' ) && BCTGUAUU_Secure_User_Cleaner::is_user_verified( $user_id ) ) {
				delete_user_meta( $user_id, 'bctguauu_sospetto' );
				continue;
			}

			$time = (int) get_user_meta( $user_id, 'bctguauu_email_token_time', true );
			if ( ! $time ) {
				continue;
			}

			if ( ( time() - $time ) > ( 48 * HOUR_IN_SECONDS ) ) {
				wp_delete_user( $user_id );
			}
		}
	}
);
