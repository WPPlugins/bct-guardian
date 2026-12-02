<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
|--------------------------------------------------------------------------
| SCHEDULE HOURLY CRON & WP-CRON FALLBACK (ONLY WHEN EXPLICITLY OPTED-IN)
|--------------------------------------------------------------------------
*/
add_action(
	'init',
	function () {
		$opt_in_enabled = ( '1' === (string) get_option( 'bctguauu_auto_cleanup_enabled', '0' ) );

		if ( ! $opt_in_enabled ) {
			if ( wp_next_scheduled( 'bctguauu_daily_cleanup' ) ) {
				wp_clear_scheduled_hook( 'bctguauu_daily_cleanup' );
			}
			return;
		}

		if ( ! wp_next_scheduled( 'bctguauu_daily_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'bctguauu_daily_cleanup' );
		}
	}
);

add_action( 'bctguauu_daily_cleanup', array( 'BCTGUAUU_Guardian_Cron', 'maybe_run' ) );

// Fallback execution handler when DISABLE_WP_CRON is enabled
add_action(
	'admin_init',
	function () {
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			BCTGUAUU_Guardian_Cron::maybe_run();
		}
	}
);

class BCTGUAUU_Guardian_Cron {

	/**
	 * Check if opt-in is enabled and if it is time to run the 24H cleanup.
	 */
	public static function maybe_run() {
		if ( '1' !== (string) get_option( 'bctguauu_auto_cleanup_enabled', '0' ) ) {
			return;
		}

		$last_run = (int) get_option( 'bctguauu_guardian_last_run', get_option( 'bct_guardian_last_run', 0 ) );
		$now      = time();

		if ( ( $now - $last_run ) >= DAY_IN_SECONDS ) {
			if ( class_exists( 'BCTGUAUU_Secure_User_Cleaner' ) ) {
				$deleted = (int) BCTGUAUU_Secure_User_Cleaner::delete_all_suspicious();

				if ( class_exists( 'BCTGUAUU_Logger' ) ) {
					BCTGUAUU_Logger::add(
						'system',
						sprintf( 'Automatic cleanup (Opt-in 24H schedule: %d removed)', $deleted ),
						'guardian_cron'
					);
				}
			}

			update_option( 'bctguauu_guardian_last_run', $now );
		}
	}
}
