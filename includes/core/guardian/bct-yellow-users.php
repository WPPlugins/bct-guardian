<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * BCT Guardian — Pending Account Completion Reminder Module
 * Sends a single polite reminder email if an account verified its email
 * but has not completed the onboarding step after 3 days (Opt-in only).
 * Never flags or deletes verified email accounts.
 */

/* ============================================================
 * 1. Reminder email after 3 days (Opt-in only)
 * ============================================================ */
add_action(
	'bctguauu_daily_cleanup',
	function () {
		if ( '1' !== (string) get_option( 'bctguauu_auto_cleanup_enabled', '0' ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Background hourly cron job.
		$users = get_users(
			array(
				'meta_key'   => 'bctguauu_email_verified',
				'meta_value' => '1',
			)
		);
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value

		foreach ( $users as $user ) {
			if ( user_can( $user->ID, 'manage_options' ) ) {
				continue;
			}

			$completed = (string) get_user_meta( $user->ID, 'bctguauu_verification_completed', true );
			if ( '1' === $completed ) {
				continue;
			}

			$reg_time = ! empty( $user->user_registered ) ? strtotime( $user->user_registered . ' UTC' ) : 0;
			if ( ! $reg_time ) {
				continue;
			}

			if ( ( time() - $reg_time ) >= ( 3 * DAY_IN_SECONDS ) ) {
				if ( ! get_user_meta( $user->ID, 'bctguauu_yellow_reminder_sent', true ) ) {
					$subject = __( 'Complete your account verification', 'bct-guardian' );

					$message = sprintf(
						/* translators: 1: User display name, 2: Login URL */
						__( "Hello %1\$s,\n\nYou have verified your email address, but you have not yet completed your account setup.\nFor security reasons, please complete this step.\n\nLog in to your account (%2\$s) to finish.\n\nThank you.", 'bct-guardian' ),
						$user->display_name,
						wp_login_url()
					);

					wp_mail( $user->user_email, $subject, $message );

					update_user_meta( $user->ID, 'bctguauu_yellow_reminder_sent', '1' );
				}
			}
		}
	}
);
