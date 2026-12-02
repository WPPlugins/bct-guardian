<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * BCT Guardian — User Status Dots Module
 * Displays verification status indicators in the WordPress Users list table.
 */

/* ============================================================
 * 1. Add "Status" column in the Users list table
 * ============================================================ */
add_filter(
	'manage_users_columns',
	function ( $columns ) {
		$ordered = array();

		foreach ( $columns as $key => $label ) {
			$ordered[ $key ] = $label;

			if ( 'name' === $key ) {
				$ordered['bctguauu_status'] = esc_html__( 'Status', 'bct-guardian' );
			}
		}

		if ( ! isset( $ordered['bctguauu_status'] ) ) {
			$ordered['bctguauu_status'] = esc_html__( 'Status', 'bct-guardian' );
		}

		return $ordered;
	}
);

/* ============================================================
 * 2. Display colored status dot and tooltip for each user
 * ============================================================ */
add_filter(
	'manage_users_custom_column',
	function ( $value, $column_name, $user_id ) {
		if ( 'bctguauu_status' !== $column_name ) {
			return $value;
		}

		if ( user_can( $user_id, 'manage_options' ) ) {
			return sprintf(
				'<span title="%s" style="color:#1fa463;font-size:22px;cursor:pointer;">●</span>',
				esc_attr__( 'Administrator — Verified account', 'bct-guardian' )
			);
		}

		$verified  = ( '1' === (string) get_user_meta( $user_id, 'bctguauu_email_verified', true ) );
		$completed = ( '1' === (string) get_user_meta( $user_id, 'bctguauu_verification_completed', true ) )
			|| ( '1' === (string) get_user_meta( $user_id, 'bctguauu_safe_user', true ) );

		if ( $verified && $completed ) {
			return sprintf(
				'<span title="%s" style="color:#1fa463;font-size:22px;cursor:pointer;">●</span>',
				esc_attr__( 'Email verified and flow completed', 'bct-guardian' )
			);
		}

		if ( $verified && ! $completed ) {
			return sprintf(
				'<span title="%s" style="color:#ffc107;font-size:22px;cursor:pointer;">●</span>',
				esc_attr__( 'Email verified but flow not completed', 'bct-guardian' )
			);
		}

		return sprintf(
			'<span title="%s" style="color:#dc3545;font-size:22px;cursor:pointer;">●</span>',
			esc_attr__( 'Email not verified', 'bct-guardian' )
		);
	},
	10,
	3
);

/* ============================================================
 * 3. Column alignment CSS on Users screen (WordPress Enqueue API)
 * ============================================================ */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'users.php' === $hook ) {
			wp_add_inline_style( 'list-tables', '.column-bctguauu_status { width: 60px; text-align: center; }' );
		}
	}
);
