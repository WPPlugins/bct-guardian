<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BCTGUAUU_Guardian_Stats_Widget {

	public static function init() {

		// Show widget only if enabled by the administrator in Settings
		$show = get_option( 'bctguauu_show_dashboard_widget', get_option( 'bct_show_dashboard_widget', 1 ) );

		if ( ! $show ) {
			return;
		}

		add_action(
			'wp_dashboard_setup',
			array( __CLASS__, 'add_widget' )
		);
	}

	public static function add_widget() {

		// Show widget only to administrators
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'bctguauu_guardian_stats',
			__( 'BCT Guardian – Last 24 Hours Activity', 'bct-guardian' ),
			array( __CLASS__, 'render_widget' )
		);
	}

	public static function render_widget() {

		// 1) Active suspicious users
		$suspicious        = class_exists( 'BCTGUAUU_Secure_User_Cleaner' ) ? BCTGUAUU_Secure_User_Cleaner::get_suspicious_users() : array();
		$active_suspicious = is_array( $suspicious ) ? count( $suspicious ) : 0;

		// 2) Suspicious users in the last 24 hours
		$last24 = 0;
		$limit  = time() - 24 * 3600;

		if ( is_array( $suspicious ) ) {
			foreach ( $suspicious as $u ) {
				if ( isset( $u['registered'] ) && strtotime( $u['registered'] ) >= $limit ) {
					$last24++;
				}
			}
		}

		// 3) Users deleted by cron in the last 24 hours
		$deleted24 = 0;

		if ( class_exists( 'BCTGUAUU_Logger' ) ) {
			$logs = BCTGUAUU_Logger::get();

			if ( is_array( $logs ) ) {
				foreach ( $logs as $log ) {
					if ( isset( $log['source'], $log['time'] ) && 'bulk_delete' === $log['source'] && strtotime( $log['time'] ) >= $limit ) {
						$deleted24++;
					}
				}
			}
		}

		// 4) System status
		$status = ( 0 === $active_suspicious ) ? __( 'Clean', 'bct-guardian' ) : __( 'Activity detected', 'bct-guardian' );

		echo '<div style="padding:6px 4px;">';

		// SYSTEM STATUS BAR
		if ( 0 === $active_suspicious ) {
			echo '<div style="display:flex;align-items:center;background:#f0f9f1;border:1px solid #c3e6cb;padding:8px 12px;border-radius:4px;margin-bottom:14px;">';
			echo '<span class="dashicons dashicons-shield" style="color:#198754;margin-right:8px;"></span>';
			echo '<strong style="color:#155724;font-size:13px;">' . esc_html__( 'System Secure', 'bct-guardian' ) . '</strong>';
			echo '</div>';
		} else {
			echo '<div style="display:flex;align-items:center;background:#fff8e5;border:1px solid #ffeeba;padding:8px 12px;border-radius:4px;margin-bottom:14px;">';
			echo '<span class="dashicons dashicons-warning" style="color:#d63638;margin-right:8px;"></span>';
			echo '<strong style="color:#856404;font-size:13px;">' . esc_html__( 'Suspicious Activity Detected', 'bct-guardian' ) . '</strong>';
			echo '</div>';
		}

		// Status indicator colors
		$color_24h    = ( 0 === $last24 ) ? '#198754' : ( ( $last24 <= 3 ) ? '#ffb900' : '#d63638' );
		$color_active = ( 0 === $active_suspicious ) ? '#198754' : ( ( $active_suspicious <= 2 ) ? '#ffb900' : '#d63638' );

		// STATISTICS
		echo '<p style="margin:8px 0;"><strong>' . esc_html__( 'Suspicious in the last 24 hours:', 'bct-guardian' ) . '</strong> ' . esc_html( $last24 ) . ' <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' . esc_attr( $color_24h ) . ';margin-left:4px;"></span></p>';
		echo '<p style="margin:8px 0;"><strong>' . esc_html__( 'Deleted by cron (24H):', 'bct-guardian' ) . '</strong> ' . esc_html( $deleted24 ) . '</p>';
		echo '<p style="margin:8px 0;"><strong>' . esc_html__( 'Active suspicious:', 'bct-guardian' ) . '</strong> ' . esc_html( $active_suspicious ) . ' <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' . esc_attr( $color_active ) . ';margin-left:4px;"></span></p>';
		echo '<p style="margin:8px 0;"><strong>' . esc_html__( 'Status:', 'bct-guardian' ) . '</strong> ' . esc_html( $status ) . '</p>';

		// ACTION BUTTONS
		echo '<div style="margin-top:14px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">';

		echo '<a href="' . esc_url( admin_url( 'admin.php?page=bctguauu-cleaner' ) ) . '" class="button button-primary" style="display:inline-flex;align-items:center;gap:5px;">';
		echo '<span class="dashicons dashicons-shield-alt" style="font-size:16px;width:16px;height:16px;margin-top:2px;"></span> ';
		echo esc_html__( 'Go to BCT Guardian', 'bct-guardian' );
		echo '</a>';

		echo '<a href="' . esc_url( admin_url( 'admin.php?page=bctguauu-cleaner&tab=settings' ) ) . '" class="button">';
		echo esc_html__( 'Settings', 'bct-guardian' );
		echo '</a>';

		echo '</div>';
		echo '</div>';
	}
}

BCTGUAUU_Guardian_Stats_Widget::init();
