<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nasconde la barra admin superiore agli utenti standard,
 * ma permette all'amministratore di riattivarla dal profilo utente.
 */
add_filter(
	'show_admin_bar',
	function ( $show ) {
		if ( current_user_can( 'edit_posts' ) ) {
			return $show;
		}

		$user_id = get_current_user_id();
		if ( $user_id && 'true' === get_user_meta( $user_id, 'show_admin_bar_front', true ) ) {
			return true;
		}

		return false;
	}
);

/**
 * Blocca l’accesso all'area wp-admin per gli utenti non autorizzati,
 * reindirizzandoli alla pagina Account del frontend.
 */
function bctguauu_block_admin_area() {

	// Non bloccare mai le chiamate AJAX del frontend.
	if ( wp_doing_ajax() ) {
		return;
	}

	// Se siamo nel frontend → non fare nulla.
	if ( ! is_admin() ) {
		return;
	}

	// Se il Guardian è in SAFE MODE → non bloccare nulla.
	if ( function_exists( 'bctguauu_is_safe_mode' ) && bctguauu_is_safe_mode() ) {
		return;
	}

	$user = wp_get_current_user();

	// Amministratori, Redattori e Autori possono accedere al backend.
	if ( user_can( $user, 'edit_posts' ) ) {
		return;
	}

	// Se l'admin ha attivato manualmente la toolbar per questo utente, consenti l'accesso.
	if ( 'true' === get_user_meta( $user->ID, 'show_admin_bar_front', true ) ) {
		return;
	}

	// Recupera la pagina Account configurata nei Settings (bctguauu_dashboard_page) con fallback.
	$account_page = absint( get_option( 'bctguauu_dashboard_page', get_option( 'bct_dashboard_page', 0 ) ) );
	if ( ! $account_page ) {
		$account_page = absint( get_option( 'bctguauu_account_page', 0 ) );
	}

	if ( $account_page ) {
		$account_url = get_permalink( $account_page );
		if ( $account_url ) {
			wp_safe_redirect( $account_url );
			exit;
		}
	}

	// Fallback alla home del sito.
	wp_safe_redirect( home_url( '/' ) );
	exit;
}
add_action( 'admin_init', 'bctguauu_block_admin_area' );
