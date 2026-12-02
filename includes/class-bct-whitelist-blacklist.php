<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BCTGUAUU_Whitelist_Blacklist {

	const OPTION_WHITELIST = 'bctguauu_whitelist';
	const OPTION_BLACKLIST = 'bctguauu_blacklist';

	/**
	 * Save whitelist and blacklist
	 */
	public static function save_lists( $whitelist, $blacklist ) {
		$whitelist = sanitize_textarea_field( (string) $whitelist );
		$blacklist = sanitize_textarea_field( (string) $blacklist );

		update_option( self::OPTION_WHITELIST, $whitelist );
		update_option( self::OPTION_BLACKLIST, $blacklist );
	}

	/**
	 * Return whitelist as array
	 */
	public static function get_whitelist() {
		$data = (string) get_option( self::OPTION_WHITELIST, get_option( 'bct_whitelist', '' ) );
		return self::string_to_array( $data );
	}

	/**
	 * Return blacklist as array
	 */
	public static function get_blacklist() {
		$data = (string) get_option( self::OPTION_BLACKLIST, get_option( 'bct_blacklist', '' ) );
		return self::string_to_array( $data );
	}

	/**
	 * Add an email or domain to whitelist
	 */
	public static function add_to_whitelist( $email ) {
		$email = trim( strtolower( sanitize_text_field( (string) $email ) ) );
		if ( '' === $email ) {
			return;
		}

		$list = self::get_whitelist();

		if ( ! in_array( $email, $list, true ) ) {
			$list[] = $email;
			update_option( self::OPTION_WHITELIST, implode( "\n", array_unique( $list ) ) );
		}
	}

	/**
	 * Add an email or domain to blacklist
	 */
	public static function add_to_blacklist( $email ) {
		$email = trim( strtolower( sanitize_text_field( (string) $email ) ) );
		if ( '' === $email ) {
			return;
		}

		$list = self::get_blacklist();

		if ( ! in_array( $email, $list, true ) ) {
			$list[] = $email;
			update_option( self::OPTION_BLACKLIST, implode( "\n", array_unique( $list ) ) );
		}
	}

	/**
	 * Check if email or domain is whitelisted
	 */
	public static function is_whitelisted( $email ) {
		$email  = trim( strtolower( (string) $email ) );
		$at_pos = strrchr( $email, '@' );
		$domain = $at_pos ? substr( $at_pos, 1 ) : '';
		$list   = self::get_whitelist();

		return in_array( $email, $list, true ) || ( '' !== $domain && in_array( $domain, $list, true ) );
	}

	/**
	 * Check if email or domain is blacklisted
	 */
	public static function is_blacklisted( $email ) {
		$email  = trim( strtolower( (string) $email ) );
		$at_pos = strrchr( $email, '@' );
		$domain = $at_pos ? substr( $at_pos, 1 ) : '';
		$list   = self::get_blacklist();

		return in_array( $email, $list, true ) || ( '' !== $domain && in_array( $domain, $list, true ) );
	}

	/**
	 * Convert newline string to clean lowercase array
	 */
	private static function string_to_array( $string ) {
		$lines = array_filter(
			array_map(
				function ( $line ) {
					return trim( strtolower( $line ) );
				},
				explode( "\n", (string) $string )
			)
		);

		return array_values( array_unique( $lines ) );
	}
}
