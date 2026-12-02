<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BCTGUAUU_Logger {

	private static $option_name = 'bct_secure_log';
	private static $max_entries = 500;

	/**
	 * Add an event to the log
	 */
	public static function add( $email, $reason, $source = 'system' ) {
		$log = get_option( self::$option_name, array() );
		if ( ! is_array( $log ) ) {
			$log = array();
		}

		$ip = 'unknown';
		if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
			$raw_ip   = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
			$valid_ip = filter_var( $raw_ip, FILTER_VALIDATE_IP );
			$ip       = $valid_ip ? $valid_ip : 'unknown';
		}

		$clean_email = is_email( $email ) ? sanitize_email( $email ) : sanitize_text_field( (string) $email );

		$log[] = array(
			'time'   => current_time( 'mysql' ),
			'email'  => $clean_email,
			'reason' => sanitize_text_field( (string) $reason ),
			'ip'     => $ip,
			'source' => sanitize_text_field( (string) $source ),
		);

		if ( count( $log ) > self::$max_entries ) {
			$log = array_slice( $log, -self::$max_entries );
		}

		update_option( self::$option_name, $log, false );
	}

	/**
	 * Return all log entries
	 */
	public static function get() {
		$log = get_option( self::$option_name, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Clear the log
	 */
	public static function clear() {
		update_option( self::$option_name, array(), false );
	}
}
