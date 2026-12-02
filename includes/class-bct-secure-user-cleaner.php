<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BCTGUAUU_Secure_User_Cleaner {

	/**
	 * Check whether a user is verified or marked safe.
	 */
	public static function is_user_verified( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return true;
		}

		$meta_keys = array(
			'bctguauu_email_verified',
			'bctguauu_verification_completed',
			'bctguauu_safe_user',
		);

		foreach ( $meta_keys as $key ) {
			$val = get_user_meta( $user_id, $key, true );
			if ( in_array( (string) $val, array( '1', 'yes', 'true' ), true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Return list of suspicious users (never includes pre-existing or verified users)
	 */
	public static function get_suspicious_users() {
		$results = get_users(
			array(
				'number'  => 50,
				'orderby' => 'ID',
				'order'   => 'DESC',
				'fields'  => array( 'ID', 'user_email', 'user_registered' ),
			)
		);

		if ( empty( $results ) || ! is_array( $results ) ) {
			return array();
		}

		$installed_at   = (string) get_option( 'bctguauu_installed_at', '' );
		$installed_time = ! empty( $installed_at ) ? strtotime( $installed_at . ' UTC' ) : 0;

		$whitelist_raw = (string) get_option( 'bctguauu_whitelist', get_option( 'bct_whitelist', '' ) );
		$whitelist     = array_filter( array_map( 'trim', explode( "\n", $whitelist_raw ) ) );
		$suspicious    = array();

		foreach ( $results as $user ) {
			if ( empty( $user->user_email ) || user_can( $user->ID, 'manage_options' ) ) {
				continue;
			}

			// 0) Never touch users registered BEFORE plugin installation
			if ( $installed_time > 0 && ! empty( $user->user_registered ) ) {
				$reg_time = strtotime( $user->user_registered . ' UTC' );
				if ( $reg_time && $reg_time < $installed_time ) {
					continue;
				}
			}

			$email = sanitize_email( $user->user_email );

			// 1) Skip if in whitelist
			if ( in_array( $email, $whitelist, true ) ) {
				continue;
			}

			// 2) Check Guardian verification / safe meta keys
			if ( self::is_user_verified( $user->ID ) ) {
				continue;
			}

			// 3) Add to suspicious list
			$suspicious[] = array(
				'id'         => (int) $user->ID,
				'email'      => $email,
				'registered' => $user->user_registered,
				'verified'   => false,
				'2fa'        => false,
				'reason'     => 'unverified_email',
			);
		}

		return $suspicious;
	}

	/**
	 * Delete a single user
	 */
	public static function delete_user( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
			return false;
		}

		if ( self::is_user_verified( $user_id ) ) {
			return false;
		}

		$user  = get_user_by( 'id', $user_id );
		$email = $user ? $user->user_email : '';

		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		$deleted = wp_delete_user( $user_id );

		if ( $deleted && class_exists( 'BCTGUAUU_Logger' ) ) {
			BCTGUAUU_Logger::add( $email, 'User deleted', 'user_deleted' );
		}

		return (bool) $deleted;
	}

	/**
	 * Delete all suspicious users and return count of deleted accounts
	 */
	public static function delete_all_suspicious() {
		$users = self::get_suspicious_users();
		if ( empty( $users ) ) {
			return 0;
		}

		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		$deleted_count = 0;

		foreach ( $users as $u ) {
			$user_id = absint( $u['id'] );
			if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
				continue;
			}

			if ( self::is_user_verified( $user_id ) ) {
				continue;
			}

			$user  = get_user_by( 'id', $user_id );
			$email = $user ? $user->user_email : '';

			if ( wp_delete_user( $user_id ) ) {
				$deleted_count++;
				if ( class_exists( 'BCTGUAUU_Logger' ) ) {
					BCTGUAUU_Logger::add( $email, 'User deleted (bulk)', 'bulk_delete' );
				}
			}
		}

		return $deleted_count;
	}

	/**
	 * Mark a user as safe / verified
	 */
	public static function mark_safe( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return;
		}

		$user  = get_user_by( 'id', $user_id );
		$email = $user ? $user->user_email : '';

		update_user_meta( $user_id, 'bctguauu_email_verified', '1' );
		update_user_meta( $user_id, 'bctguauu_verification_completed', '1' );
		update_user_meta( $user_id, 'bctguauu_safe_user', '1' );
		delete_user_meta( $user_id, 'bctguauu_sospetto' );

		if ( class_exists( 'BCTGUAUU_Logger' ) ) {
			BCTGUAUU_Logger::add( $email, 'User marked as safe', 'safe_marked' );
		}
	}

	/**
	 * Add user's email to whitelist
	 */
	public static function add_to_whitelist( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return;
		}

		$user = get_user_by( 'id', $user_id );
		if ( ! $user || empty( $user->user_email ) ) {
			return;
		}

		$email     = sanitize_email( $user->user_email );
		$whitelist = (string) get_option( 'bctguauu_whitelist', get_option( 'bct_whitelist', '' ) );
		$lines     = array_filter( array_map( 'trim', explode( "\n", $whitelist ) ) );

		if ( ! in_array( $email, $lines, true ) ) {
			$lines[] = $email;
		}

		update_option( 'bctguauu_whitelist', implode( "\n", $lines ) );

		if ( class_exists( 'BCTGUAUU_Logger' ) ) {
			BCTGUAUU_Logger::add( $email, 'Email added to whitelist', 'whitelist' );
		}
	}
}
