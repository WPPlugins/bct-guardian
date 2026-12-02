<?php
/**
 * BCT Guardian – Init Module
 * Manages SAFE MODE, deferred activation, soft admin verification,
 * administrator vs standard user differentiation, and first login handling.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Initialize base options (only if they do not exist yet).
 */
function bctguauu_init_options() {

	if ( null === get_option( 'bctguauu_safe_mode', null ) ) {
		add_option( 'bctguauu_safe_mode', true );
	}

	if ( null === get_option( 'bctguauu_initialized', null ) ) {
		add_option( 'bctguauu_initialized', false );
	}

	if ( null === get_option( 'bctguauu_admin_verified', null ) ) {
		add_option( 'bctguauu_admin_verified', false );
	}
}
add_action( 'plugins_loaded', 'bctguauu_init_options', 1 );

/**
 * Return true if Guardian is currently in SAFE MODE.
 */
function bctguauu_is_safe_mode() {
	return (bool) get_option( 'bctguauu_safe_mode', true );
}

/**
 * Exit SAFE MODE.
 * Called ONLY when the administrator saves the Settings page.
 */
function bctguauu_exit_safe_mode() {

	update_option( 'bctguauu_safe_mode', false );
	update_option( 'bctguauu_initialized', true );

	// Mark all administrators as safe users
	$admins = get_users( array( 'role' => 'administrator' ) );

	if ( ! empty( $admins ) ) {
		foreach ( $admins as $admin ) {
			update_user_meta( $admin->ID, 'bctguauu_safe_user', '1' );
		}
	}
}

/**
 * Display Popup 2 in soft mode for the administrator.
 */
function bctguauu_show_popup2_soft( $user ) {

	setcookie(
		'bctguauu_popup2_soft',
		'1',
		time() + 3600,
		COOKIEPATH ? COOKIEPATH : '/',
		COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
		is_ssl(),
		true
	);
}

/**
 * Hook wp_login – handles administrator login (soft check) and standard users.
 */
function bctguauu_handle_login( $user_login, $user ) {

	// SAFE MODE -> do nothing
	if ( bctguauu_is_safe_mode() ) {
		return;
	}

	// ADMIN – soft verification on first login
	if ( user_can( $user, 'manage_options' ) ) {

		$admin_verified = (bool) get_option( 'bctguauu_admin_verified', false );

		if ( ! $admin_verified ) {

			bctguauu_show_popup2_soft( $user );

			update_option( 'bctguauu_admin_verified', true );

			update_user_meta( $user->ID, 'bctguauu_safe_user', '1' );

			return;
		}

		return;
	}

	// STANDARD USERS – full verification flow
	$is_safe_user = ( '1' === (string) get_user_meta( $user->ID, 'bctguauu_safe_user', true ) );

	if ( ! $is_safe_user ) {

		if ( function_exists( 'bctguauu_start_token_process' ) ) {
			bctguauu_start_token_process( $user );
		}

		if ( function_exists( 'bctguauu_show_popup2' ) ) {
			bctguauu_show_popup2( $user );
		}
	}
}
add_action( 'wp_login', 'bctguauu_handle_login', 10, 2 );

/**
 * Helper to mark a user as safe.
 */
function bctguauu_mark_user_safe( $user_id ) {
	if ( $user_id ) {
		update_user_meta( $user_id, 'bctguauu_safe_user', '1' );
	}
}

/**
 * Helper to check if a user is marked as safe.
 */
function bctguauu_is_user_safe( $user_id ) {
	if ( ! $user_id ) {
		return false;
	}
	return ( '1' === (string) get_user_meta( $user_id, 'bctguauu_safe_user', true ) );
}
