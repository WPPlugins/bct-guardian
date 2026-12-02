<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BCTGUAUU_Reload_24H {

	/**
	 * Register daily cron event only when explicitly opted-in via Settings
	 */
	public static function register_cron() {
		if ( wp_next_scheduled( 'bct_ev_reload_24h' ) ) {
			wp_clear_scheduled_hook( 'bct_ev_reload_24h' );
		}

		$opt_in_enabled = ( '1' === (string) get_option( 'bctguauu_auto_cleanup_enabled', '0' ) );

		if ( ! $opt_in_enabled ) {
			if ( wp_next_scheduled( 'bctguauu_ev_reload_24h' ) ) {
				wp_clear_scheduled_hook( 'bctguauu_ev_reload_24h' );
			}
			return;
		}

		if ( ! wp_next_scheduled( 'bctguauu_ev_reload_24h' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'bctguauu_ev_reload_24h' );
		}
	}

	/**
	 * Cron hook -> delete suspicious users only if opt-in is active
	 */
	public static function run_cron() {
		if ( '1' !== (string) get_option( 'bctguauu_auto_cleanup_enabled', '0' ) ) {
			return;
		}

		if ( class_exists( 'BCTGUAUU_Secure_User_Cleaner' ) ) {
			BCTGUAUU_Secure_User_Cleaner::delete_all_suspicious();
		}
	}

	/**
	 * Retrieve last 24 hours activity (dashboard)
	 */
	public static function get_last_24h_activity() {
		if ( ! class_exists( 'BCTGUAUU_Logger' ) ) {
			return array();
		}

		$log = BCTGUAUU_Logger::get();
		if ( empty( $log ) ) {
			return array();
		}

		$last_24h  = array();
		$limit_str = wp_date( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );

		foreach ( $log as $entry ) {
			$entry_time = isset( $entry['time'] ) ? (string) $entry['time'] : '';

			if ( '' !== $entry_time && $entry_time >= $limit_str ) {
				$last_24h[] = array(
					'email'  => $entry['email'] ?? '',
					'reason' => $entry['reason'] ?? '',
					'ip'     => $entry['ip'] ?? '',
					'source' => $entry['source'] ?? '',
					'time'   => $entry_time,
				);
			}
		}

		return $last_24h;
	}

	/**
	 * Render module in dashboard
	 */
	public static function render() {
		$activity = self::get_last_24h_activity();

		echo '<div class="bct-box">';
		echo '<h2>' . esc_html__( 'Last 24 hours activity', 'bct-guardian' ) . '</h2>';

		if ( empty( $activity ) ) {
			echo '<p>' . esc_html__( 'No activity recorded in the last 24 hours.', 'bct-guardian' ) . '</p>';
			echo '</div>';
			return;
		}

		echo '<table class="widefat fixed striped">';
		echo '<thead>
				<tr>
					<th>' . esc_html__( 'Email', 'bct-guardian' ) . '</th>
					<th>' . esc_html__( 'Reason', 'bct-guardian' ) . '</th>
					<th>' . esc_html__( 'IP', 'bct-guardian' ) . '</th>
					<th>' . esc_html__( 'Source', 'bct-guardian' ) . '</th>
					<th>' . esc_html__( 'Date', 'bct-guardian' ) . '</th>
				</tr>
			  </thead>
			  <tbody>';

		foreach ( $activity as $row ) {
			echo '<tr>';
			echo '<td>' . esc_html( $row['email'] ) . '</td>';
			echo '<td>' . esc_html( $row['reason'] ) . '</td>';
			echo '<td>' . esc_html( $row['ip'] ) . '</td>';
			echo '<td>' . esc_html( $row['source'] ) . '</td>';
			echo '<td>' . esc_html( $row['time'] ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
		echo '</div>';
	}
}

/**
 * WordPress Hooks
 */
add_action( 'init', array( 'BCTGUAUU_Reload_24H', 'register_cron' ) );
add_action( 'bctguauu_ev_reload_24h', array( 'BCTGUAUU_Reload_24H', 'run_cron' ) );
