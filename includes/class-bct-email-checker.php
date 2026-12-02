<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BCTGUAUU_Email_Checker {

	/**
	 * Hook into WordPress user registration validation automatically.
	 */
	public static function init() {
		add_filter( 'registration_errors', array( __CLASS__, 'filter_registration_errors' ), 10, 3 );
	}

	/**
	 * Validate email address, whitelist/blacklist, MX record, and disposable status during registration.
	 *
	 * @param WP_Error $errors               Registration error object.
	 * @param string   $sanitized_user_login Username.
	 * @param string   $user_email           Email address.
	 * @return WP_Error
	 */
	public static function filter_registration_errors( $errors, $sanitized_user_login, $user_email ) {
		if ( ! is_wp_error( $errors ) ) {
			$errors = new WP_Error();
		}

		if ( empty( $user_email ) ) {
			return $errors;
		}

		$check = self::validate( $user_email );

		if ( empty( $check['valid'] ) ) {
			$reason = isset( $check['reason'] ) ? (string) $check['reason'] : 'invalid_email';

			switch ( $reason ) {
				case 'blacklisted':
					$msg = __( '<strong>Error:</strong> This email address or domain is blocked by the site security policy.', 'bct-guardian' );
					break;
				case 'disposable_email':
					$msg = __( '<strong>Error:</strong> Disposable or temporary email addresses are not allowed.', 'bct-guardian' );
					break;
				case 'mx_not_found':
					$msg = __( '<strong>Error:</strong> The email domain does not appear to accept emails (missing MX record).', 'bct-guardian' );
					break;
				case 'smtp_fail':
					$msg = __( '<strong>Error:</strong> The email mailbox could not be verified.', 'bct-guardian' );
					break;
				default:
					$msg = __( '<strong>Error:</strong> Please enter a valid email address.', 'bct-guardian' );
					break;
			}

			$errors->add( 'bctguauu_' . $reason, $msg );

			if ( class_exists( 'BCTGUAUU_Logger' ) ) {
				BCTGUAUU_Logger::add( sanitize_email( $user_email ), 'Registration blocked: ' . $reason, 'registration_blocked' );
			}
		}

		return $errors;
	}

	/**
	 * Full email validation
	 */
	public static function validate( $email ) {
		$email = trim( strtolower( (string) $email ) );

		// 1) Email syntax
		if ( ! is_email( $email ) ) {
			return array(
				'valid'  => false,
				'reason' => 'invalid_syntax',
			);
		}

		$at_pos = strrchr( $email, '@' );
		$domain = $at_pos ? substr( $at_pos, 1 ) : '';

		if ( '' === $domain ) {
			return array(
				'valid'  => false,
				'reason' => 'invalid_syntax',
			);
		}

		// 2) Whitelist / Blacklist
		if ( class_exists( 'BCTGUAUU_Whitelist_Blacklist' ) ) {
			$whitelist = array_map( 'strtolower', (array) BCTGUAUU_Whitelist_Blacklist::get_whitelist() );
			$blacklist = array_map( 'strtolower', (array) BCTGUAUU_Whitelist_Blacklist::get_blacklist() );

			if ( in_array( $email, $whitelist, true ) || in_array( $domain, $whitelist, true ) ) {
				return array(
					'valid'  => true,
					'reason' => 'whitelisted',
				);
			}

			if ( in_array( $email, $blacklist, true ) || in_array( $domain, $blacklist, true ) ) {
				return array(
					'valid'  => false,
					'reason' => 'blacklisted',
				);
			}
		}

		// 3) MX DNS record check
		if ( function_exists( 'checkdnsrr' ) && ! checkdnsrr( $domain, 'MX' ) ) {
			return array(
				'valid'  => false,
				'reason' => 'mx_not_found',
			);
		}

		// 4) Disposable email check
		$disposable_domains = self::get_disposable_domains();

		if ( in_array( $domain, $disposable_domains, true ) ) {
			return array(
				'valid'  => false,
				'reason' => 'disposable_email',
			);
		}

		// 5) Optional SMTP Ping (fails open if port 25 is blocked by host)
		if ( ! self::smtp_ping( $email ) ) {
			return array(
				'valid'  => false,
				'reason' => 'smtp_fail',
			);
		}

		// 6) Valid
		return array(
			'valid'  => true,
			'reason' => 'ok',
		);
	}

	/**
	 * Disposable email domains list
	 */
	private static function get_disposable_domains() {
		$domains = array(
			'mailinator.com',
			'10minutemail.com',
			'tempmail.com',
			'guerrillamail.com',
			'trashmail.com',
			'yopmail.com',
		);

		return apply_filters( 'bctguauu_disposable_domains', $domains );
	}

	/**
	 * SMTP Ping — checks mailbox existence when outbound port 25 is reachable
	 */
	public static function smtp_ping( $email ) {
		$parts = explode( '@', $email );
		if ( 2 !== count( $parts ) ) {
			return false;
		}

		$domain     = $parts[1];
		$mx_records = array();

		if ( ! function_exists( 'getmxrr' ) || ! getmxrr( $domain, $mx_records ) || empty( $mx_records[0] ) ) {
			return false;
		}

		$mx = $mx_records[0];

		if ( ! function_exists( 'stream_socket_client' ) ) {
			return true;
		}

		$errno      = 0;
		$errstr     = '';
		$connection = @stream_socket_client( 'tcp://' . $mx . ':25', $errno, $errstr, 3 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		// If outbound port 25 is blocked by the hosting provider, fail-open so legitimate users are not blocked.
		if ( ! is_resource( $connection ) ) {
			return true;
		}

		stream_set_timeout( $connection, 3 );

		// Read initial server greeting
		fgets( $connection, 1024 );

		$commands = array(
			'HELO ' . $domain,
			'MAIL FROM: <check@' . $domain . '>',
			'RCPT TO: <' . $email . '>',
			'QUIT',
		);

		foreach ( $commands as $cmd ) {
			fwrite( $connection, $cmd . "\r\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
			$response = (string) fgets( $connection, 1024 );

			if ( 0 === strpos( $response, '550' ) || 0 === strpos( $response, '553' ) ) {
				fclose( $connection ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				return false;
			}
		}

		fclose( $connection ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return true;
	}
}

BCTGUAUU_Email_Checker::init();
