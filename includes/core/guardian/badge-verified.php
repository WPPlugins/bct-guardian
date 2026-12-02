<?php
/**
 * BCT Guardian — Badge Verified (Standalone)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper: check if user email is verified under Guardian meta keys.
 */
function bctguauu_is_user_email_verified( $user_id ) {
	return ( '1' === (string) get_user_meta( $user_id, 'bctguauu_email_verified', true ) );
}

/* ============================================================
 * ADMIN BAR BADGE
 * ============================================================ */
add_action(
	'admin_bar_menu',
	function ( $wp_admin_bar ) {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! bctguauu_is_user_email_verified( $user->ID ) ) {
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => 'bctguauu_verified_badge',
				'title' => '<span class="bct-adminbar-verified">✔ ' . esc_html__( 'Verified user', 'bct-guardian' ) . '</span>',
				'href'  => false,
				'meta'  => array(
					'class' => 'bct-adminbar-verified-node',
				),
			)
		);
	},
	999
);

/* ============================================================
 * ENQUEUE BADGE STYLES
 * ============================================================ */
function bctguauu_enqueue_verified_badge_styles() {
	wp_enqueue_style(
		'bctguauu-badge-verified',
		plugin_dir_url( dirname( __FILE__ ) ) . 'assets/badge-verified.css',
		array(),
		BCTGUAUU_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'bctguauu_enqueue_verified_badge_styles' );
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( in_array( $hook, array( 'profile.php', 'user-edit.php', 'users.php' ), true ) || false !== strpos( (string) $hook, 'bctguauu-cleaner' ) ) {
			bctguauu_enqueue_verified_badge_styles();
		}
	}
);

/* ============================================================
 * USER PROFILE BADGE (BACKEND)
 * ============================================================ */
add_action( 'show_user_profile', 'bctguauu_show_verified_badge' );
add_action( 'edit_user_profile', 'bctguauu_show_verified_badge' );

function bctguauu_show_verified_badge( $user ) {
	if ( ! bctguauu_is_user_email_verified( $user->ID ) ) {
		return;
	}
	?>
	<h2><?php esc_html_e( 'Account verification status', 'bct-guardian' ); ?></h2>
	<table class="form-table">
		<tr>
			<th><label><?php esc_html_e( 'Email verification', 'bct-guardian' ); ?></label></th>
			<td>
				<span class="bct-adminbar-verified">✔ <?php esc_html_e( 'Verified user', 'bct-guardian' ); ?></span>
			</td>
		</tr>
	</table>
	<?php
}

/* ============================================================
 * ACCOUNT PAGE BADGE (FRONTEND)
 * ============================================================ */
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_user_logged_in() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$user = wp_get_current_user();
		if ( ! bctguauu_is_user_email_verified( $user->ID ) ) {
			return $content;
		}

		$account_page = get_option( 'bctguauu_dashboard_page', get_option( 'bctguauu_account_page', '' ) );
		if ( ! $account_page ) {
			return $content;
		}

		$page_id  = get_queried_object_id();
		$page_obj = get_post( $page_id );

		if ( (string) $page_id === (string) $account_page || ( $page_obj instanceof WP_Post && $page_obj->post_name === $account_page ) ) {
			$badge = sprintf(
				'<div class="bct-account-verified-premium"><span class="bct-v-shield">🛡️</span> <span class="bct-v-text">%s</span></div>',
				esc_html__( 'User Verified by Guardian', 'bct-guardian' )
			);

			return $badge . $content;
		}

		return $content;
	}
);
