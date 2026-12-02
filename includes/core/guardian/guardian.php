<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GUARDIAN — Basic Email Verification with Popup
 */

/* ============================================================
 * 1. EMAIL VERIFICATION MODULE
 * ============================================================ */
class BCTGUAUU_Email_Verification {

	public static function send_verification_email( $email, $token ) {
		$user = get_user_by( 'email', $email );
		$name = $user ? $user->first_name : '';

		if ( empty( $name ) && $user ) {
			$name = $user->display_name;
		}

		$link = add_query_arg(
			array(
				'bctguauu_verify' => rawurlencode( $token ),
				'email'           => rawurlencode( $email ),
			),
			home_url( '/' )
		);

		/* translators: %s: Site name */
		$subject = sprintf( __( 'Confirm your registration on %s', 'bct-guardian' ), get_bloginfo( 'name' ) );
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$message = self::get_html_template( $name, $link );

		wp_mail( $email, $subject, $message, $headers );
	}

	public static function regenerate_token( $user_id ) {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return;
		}

		$token = wp_generate_password( 32, false );

		update_user_meta( $user_id, 'bctguauu_email_token', $token );
		update_user_meta( $user_id, 'bctguauu_email_token_time', time() );
		update_user_meta( $user_id, 'bctguauu_email_verified', '0' );

		self::send_verification_email( $user->user_email, $token );
	}

	private static function get_html_template( $name, $link ) {
		$site_name  = get_bloginfo( 'name' );
		$site_desc  = get_bloginfo( 'description' );
		$site_email = get_bloginfo( 'admin_email' );
		$site_url   = home_url();
		$year       = gmdate( 'Y' );

		ob_start();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="UTF-8">
<title><?php echo esc_html__( 'Confirm registration', 'bct-guardian' ) . ' – ' . esc_html( $site_name ); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0; padding:0; background:#f4f4f4; font-family:Arial, Helvetica, sans-serif;">
<div style="width:100%; padding:20px 0;">
	<div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.08);">
		<div style="background:#0b5ed7; color:#ffffff; padding:20px; text-align:center;">
			<div style="font-size:22px; font-weight:bold;"><?php echo esc_html( $site_name ); ?></div>
			<div style="font-size:14px; margin-top:5px;"><?php esc_html_e( 'Confirm your registration', 'bct-guardian' ); ?></div>
		</div>
		<div style="padding:25px 20px; color:#333333; font-size:15px; line-height:1.6;">
			<h1 style="font-size:20px; margin-bottom:10px;">
				<?php
				/* translators: %s: User first name or display name */
				printf( esc_html__( 'Hello %s!', 'bct-guardian' ), esc_html( $name ) );
				?>
			</h1>
			<p><?php esc_html_e( 'To complete your registration, please confirm your email address.', 'bct-guardian' ); ?></p>
			<div style="text-align:center; margin:25px 0;">
				<a href="<?php echo esc_url( $link ); ?>" target="_self" style="display:inline-block; background:#0b5ed7; color:#ffffff; padding:12px 24px; border-radius:24px; font-size:16px; font-weight:bold; text-decoration:none;">
					<?php esc_html_e( 'Confirm your account', 'bct-guardian' ); ?>
				</a>
			</div>
			<p style="text-align:center; font-size:13px; color:#777;">
				<?php esc_html_e( 'If the button does not work, copy and paste this link:', 'bct-guardian' ); ?><br>
				<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $link ); ?></a>
			</p>
			<p style="margin-top:25px;font-size:14px;color:#b30000;">
				<?php esc_html_e( 'This verification link is valid for 24 hours.', 'bct-guardian' ); ?>
			</p>
		</div>
		<div style="background:#fff7d6; padding:15px 20px; font-size:12px; color:#555;">
			<strong><?php echo esc_html( $site_name ); ?></strong><br>
			<?php echo esc_html( $site_desc ); ?><br><br>
			<?php echo esc_html( $site_email ); ?><br>
			<?php echo esc_url( $site_url ); ?><br>
			<div style="margin-top:8px; font-size:11px; color:#999;">
				&copy; <?php echo esc_html( $year ); ?> <?php esc_html_e( 'All rights reserved', 'bct-guardian' ); ?>
			</div>
		</div>
	</div>
</div>
</body>
</html>
		<?php
		return ob_get_clean();
	}
}

/* ============================================================
 * 2. REGISTRATION -> GENERATE EXPIRING VERIFICATION TOKEN
 * ============================================================ */
function bctguauu_register_user( $user_id ) {
	if ( get_user_meta( $user_id, 'bctguauu_email_token', true ) ) {
		return;
	}

	$user = get_user_by( 'id', $user_id );
	if ( ! $user ) {
		return;
	}

	$token = wp_generate_password( 32, false );

	update_user_meta( $user_id, 'bctguauu_email_token', $token );
	update_user_meta( $user_id, 'bctguauu_email_token_time', time() );
	update_user_meta( $user_id, 'bctguauu_email_verified', '0' );
	update_user_meta( $user_id, 'bctguauu_verification_completed', '0' );
	update_user_meta( $user_id, 'show_admin_bar_front', 'false' );

	BCTGUAUU_Email_Verification::send_verification_email( $user->user_email, $token );
}

add_action( 'user_register', 'bctguauu_register_user', 999 );
add_action( 'woocommerce_created_customer', 'bctguauu_register_user', 999 );

/* ============================================================
 * 3. TOKEN CLICK -> EMAIL VERIFIED (EXPIRING ONE-TIME TOKEN, NO AUTO-LOGIN)
 * ============================================================ */
add_action(
	'init',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public email verification link authenticated via expiring cryptographic token.
		if ( ! isset( $_GET['bctguauu_verify'], $_GET['email'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public email verification link authenticated via expiring cryptographic token.
		$token = sanitize_text_field( wp_unslash( $_GET['bctguauu_verify'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public email verification link authenticated via expiring cryptographic token.
		$email = sanitize_email( wp_unslash( $_GET['email'] ) );

		if ( '' === $token || ! is_email( $email ) ) {
			return;
		}

		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			return;
		}

		$saved      = (string) get_user_meta( $user->ID, 'bctguauu_email_token', true );
		$created_at = (int) get_user_meta( $user->ID, 'bctguauu_email_token_time', true );

		// Token expiration: 24 hours (86400 seconds)
		if ( '' === $saved || ( $created_at > 0 && ( time() - $created_at ) > DAY_IN_SECONDS ) ) {
			delete_user_meta( $user->ID, 'bctguauu_email_token' );
			delete_user_meta( $user->ID, 'bctguauu_email_token_time' );
			wp_safe_redirect( add_query_arg( 'bctguauu_token_expired', '1', wp_login_url() ) );
			exit;
		}

		if ( hash_equals( $saved, $token ) ) {
			update_user_meta( $user->ID, 'bctguauu_email_verified', '1' );
			delete_user_meta( $user->ID, 'bctguauu_email_token' );
			delete_user_meta( $user->ID, 'bctguauu_email_token_time' );

			if ( is_user_logged_in() && get_current_user_id() === (int) $user->ID ) {
				wp_safe_redirect( remove_query_arg( array( 'bctguauu_verify', 'email' ) ) );
			} else {
				wp_safe_redirect( add_query_arg( 'bctguauu_verified', '1', wp_login_url() ) );
			}
			exit;
		}
	}
);

/* ============================================================
 * 4. USER COMPLETION & RESEND EMAIL
 * ============================================================ */
add_action(
	'init',
	function () {
		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( isset( $_GET['bctguauu_complete'] ) ) {
			check_admin_referer( 'bctguauu_complete_verification' );

			if ( '1' === sanitize_text_field( wp_unslash( $_GET['bctguauu_complete'] ) ) ) {
				$user = wp_get_current_user();
				update_user_meta( $user->ID, 'bctguauu_verification_completed', '1' );
				update_user_meta( $user->ID, 'bctguauu_safe_user', '1' );

				$clean_url = remove_query_arg( array( 'bctguauu_complete', '_wpnonce' ) );
				wp_safe_redirect( $clean_url );
				exit;
			}
		}

		if ( isset( $_GET['bctguauu_resend_email'] ) ) {
			check_admin_referer( 'bctguauu_resend_email' );

			$user = wp_get_current_user();
			BCTGUAUU_Email_Verification::regenerate_token( $user->ID );

			$clean_url = remove_query_arg( array( 'bctguauu_resend_email', '_wpnonce' ) );
			wp_safe_redirect( $clean_url );
			exit;
		}
	}
);

/* ============================================================
 * 5. HELPER & ENQUEUED POPUP ASSETS (NO INLINE <SCRIPT>/<STYLE>)
 * ============================================================ */
if ( ! function_exists( 'bctguauu_should_show_verification_popup' ) ) {
	function bctguauu_should_show_verification_popup() {
		if ( ! is_user_logged_in() || is_admin() ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( user_can( $user, 'manage_options' ) ) {
			return false;
		}

		$verified = get_user_meta( $user->ID, 'bctguauu_email_verified', true );
		if ( '' === $verified ) {
			// Pre-existing user registered before plugin installation: never block.
			return false;
		}

		$completed = get_user_meta( $user->ID, 'bctguauu_verification_completed', true );

		return ( '1' !== $verified || '1' !== $completed );
	}
}

add_filter(
	'body_class',
	function ( $classes ) {
		if ( bctguauu_should_show_verification_popup() ) {
			$classes[] = 'bctguauu-popup-open';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! bctguauu_should_show_verification_popup() ) {
			return;
		}

		wp_register_style( 'bctguauu-popup-style', false, array(), BCTGUAUU_VERSION );
		wp_enqueue_style( 'bctguauu-popup-style' );

		$css = '
			.bctguauu-btn-resend:hover { background:#198754 !important; }
			.bctguauu-btn-home:hover { background:#084298 !important; }
			.bctguauu-btn-account:hover { background:#145c39 !important; }
			@keyframes bctguauuBounceFade {
				0% { opacity:0; transform:translateY(-10px); }
				40% { opacity:1; transform:translateY(4px); }
				70% { transform:translateY(-2px); }
				100% { transform:translateY(0); }
			}
			.bctguauu-mascotte-animata { animation: bctguauuBounceFade 1.2s ease-out; }
			body.bctguauu-popup-open #chat-widget,
			body.bctguauu-popup-open .chatbot-launcher,
			body.bctguauu-popup-open .tawk-button,
			body.bctguauu-popup-open iframe[title="chat"],
			body.bctguauu-popup-open .chat-icon,
			body.bctguauu-popup-open .crisp-client,
			body.bctguauu-popup-open .zopim,
			body.bctguauu-popup-open .livechat_button { display: none !important; }
		';
		wp_add_inline_style( 'bctguauu-popup-style', $css );
	}
);

/* ============================================================
 * 6. UNIVERSAL VERIFICATION POPUPS
 * ============================================================ */
add_action(
	'wp_footer',
	function () {
		if ( ! bctguauu_should_show_verification_popup() ) {
			return;
		}

		$user      = wp_get_current_user();
		$verified  = get_user_meta( $user->ID, 'bctguauu_email_verified', true );
		$completed = get_user_meta( $user->ID, 'bctguauu_verification_completed', true );

		/* POPUP 1 — EMAIL NOT YET VERIFIED */
		if ( '1' !== $verified ) {
			$resend_url = wp_nonce_url( add_query_arg( 'bctguauu_resend_email', '1' ), 'bctguauu_resend_email' );
			?>
			<div style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.95);z-index:999999999;"></div>

			<div style="position:fixed;top:50%;left:50%;transform:translate(-50%, -50%);background:#fff;padding:35px;border-radius:14px;z-index:1000000000;text-align:center;max-width:450px;width:90%;box-shadow:0 0 25px rgba(0,0,0,0.25);">
				<h2 style="margin-bottom:15px;display:flex;align-items:center;justify-content:center;gap:8px;">
					<span style="font-size:22px;color:#198754;">✔</span>
					<span><?php esc_html_e( 'Verify your email', 'bct-guardian' ); ?></span>
				</h2>

				<p style="font-size:16px;line-height:1.5;">
					<?php esc_html_e( 'Please check your inbox and click on the verification link we sent you.', 'bct-guardian' ); ?><br><br>
					<?php esc_html_e( 'If you did not receive anything, check your SPAM folder or resend the email.', 'bct-guardian' ); ?>
				</p>

				<a href="<?php echo esc_url( $resend_url ); ?>" class="bctguauu-btn-resend" style="display:inline-block;padding:12px 22px;background:#0b5ed7;color:#fff;border-radius:25px;text-decoration:none;font-size:15px;font-weight:600;transition:0.25s;margin-top:20px;">
					<?php esc_html_e( 'Did not receive the email? Resend', 'bct-guardian' ); ?>
				</a>
			</div>
			<?php
			return;
		}

		/* POPUP 2 — EMAIL VERIFIED BUT FLOW NOT COMPLETED */
		if ( '1' === $verified && '1' !== $completed ) {
			$name = $user->first_name ? $user->first_name : $user->display_name;

			$account_page_id = absint( get_option( 'bct_dashboard_page' ) );
			if ( ! $account_page_id ) {
				$account_page_id = absint( get_option( 'bct_account_page' ) );
			}

			$account_page_url = $account_page_id ? get_permalink( $account_page_id ) : '';
			if ( ! $account_page_url ) {
				$account_page_url = home_url( '/account/' );
			}

			$complete_url    = wp_nonce_url( add_query_arg( 'bctguauu_complete', '1', $account_page_url ), 'bctguauu_complete_verification' );
			$popup_image_url = trim( (string) get_option( 'bct_popup_image', '' ) );
			?>
			<div style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.95);z-index:999999999;"></div>

			<div style="position:fixed;top:50%;left:50%;transform:translate(-50%, -50%);background:#fff;padding:35px;border-radius:14px;z-index:1000000000;text-align:center;max-width:520px;width:90%;box-shadow:0 0 25px rgba(0,0,0,0.25);">
				<div class="bctguauu-popup-flex" style="display:flex;align-items:center;gap:20px;justify-content:center;flex-wrap:wrap;">
					<?php if ( '' !== $popup_image_url ) : ?>
						<img src="<?php echo esc_url( $popup_image_url ); ?>" alt="" class="bctguauu-mascotte-animata" style="max-width:200px;height:auto;flex-shrink:0;">
					<?php endif; ?>

					<div style="text-align:center;max-width:300px;width:100%;">
						<h2 style="margin-bottom:10px;font-size:28px;font-weight:800;color:#1fa463;display:flex;align-items:center;justify-content:center;gap:10px;">
							<span style="display:inline-flex;width:26px;height:26px;background:#1fa463;color:#fff;border-radius:30%;align-items:center;justify-content:center;font-size:16px;font-weight:bold;">✔</span>
							<?php
							/* translators: %s: User first name or display name */
							printf( esc_html__( 'Congratulations %s!', 'bct-guardian' ), esc_html( $name ) );
							?>
						</h2>

						<p style="font-size:18px;line-height:1.5;">
							<?php esc_html_e( 'Your email has been successfully verified by BCT Guardian Security System.', 'bct-guardian' ); ?><br>
							<?php esc_html_e( 'You can now access your account freely.', 'bct-guardian' ); ?>
						</p>
					</div>
				</div>

				<div style="margin-top:25px;display:flex;gap:10px;justify-content:center;">
					<a href="<?php echo esc_url( $complete_url ); ?>" class="bctguauu-btn-account" style="display:inline-flex;align-items:center;gap:8px;padding:12px 22px;background:#198754;color:#fff;border-radius:25px;text-decoration:none;font-size:15px;font-weight:600;transition:0.25s;">
						<span class="bctguauu-icon-account" style="font-size:18px;">👤</span>
						<?php esc_html_e( 'Go to your account', 'bct-guardian' ); ?>
					</a>
				</div>
			</div>
			<?php
		}
	}
);

/* ============================================================
 * 7. USER PROFILE VERIFICATION BANNER (ADMIN)
 * ============================================================ */
add_action( 'show_user_profile', 'bctguauu_show_verification_banner' );
add_action( 'edit_user_profile', 'bctguauu_show_verification_banner' );

function bctguauu_show_verification_banner( $user ) {
	?>
	<h2 style="margin-top:30px;"><?php esc_html_e( 'BCT Guardian Verification Status', 'bct-guardian' ); ?></h2>

	<div style="margin-top:10px;">
		<?php if ( user_can( $user, 'manage_options' ) ) : ?>
			<div style="display:inline-flex;align-items:center;gap:10px;background:#1fa463;padding:8px 16px;border-radius:20px;color:#fff;font-weight:600;font-size:14px;max-width:fit-content;">
				<span style="display:inline-flex;width:18px;height:18px;background:#fff;color:#1fa463;border-radius:50%;align-items:center;justify-content:center;font-size:12px;font-weight:bold;">✔</span>
				<?php esc_html_e( 'Administrator — Verified account', 'bct-guardian' ); ?>
			</div>
		<?php else : ?>
			<?php
			$verified  = get_user_meta( $user->ID, 'bctguauu_email_verified', true );
			$completed = get_user_meta( $user->ID, 'bctguauu_verification_completed', true );
			?>
			<?php if ( '' === $verified && '' === $completed ) : ?>
				<div style="display:inline-flex;align-items:center;gap:10px;background:#6c757d;padding:8px 16px;border-radius:20px;color:#fff;font-weight:600;font-size:14px;max-width:fit-content;">
					<?php esc_html_e( 'Legacy account (pending verification on next login)', 'bct-guardian' ); ?>
				</div>
			<?php elseif ( '1' !== $verified && '1' !== $completed ) : ?>
				<div style="display:inline-flex;align-items:center;gap:10px;background:#dc3545;padding:8px 16px;border-radius:20px;color:#fff;font-weight:600;font-size:14px;max-width:fit-content;">
					<span style="display:inline-flex;width:18px;height:18px;background:#fff;color:#dc3545;border-radius:50%;align-items:center;justify-content:center;font-size:12px;font-weight:bold;">!</span>
					<?php esc_html_e( 'Email NOT verified', 'bct-guardian' ); ?>
				</div>
			<?php elseif ( '1' === $verified && '1' !== $completed ) : ?>
				<div style="display:inline-flex;align-items:center;gap:10px;background:#ffc107;padding:8px 16px;border-radius:20px;color:#000;font-weight:600;font-size:14px;max-width:fit-content;">
					<span style="display:inline-flex;width:18px;height:18px;background:#000;color:#ffc107;border-radius:50%;align-items:center;justify-content:center;font-size:12px;font-weight:bold;">!</span>
					<?php esc_html_e( 'Email verified — flow NOT completed', 'bct-guardian' ); ?>
				</div>
			<?php else : ?>
				<div style="display:inline-flex;align-items:center;gap:10px;background:#1fa463;padding:8px 16px;border-radius:20px;color:#fff;font-weight:600;font-size:14px;max-width:fit-content;">
					<span style="display:inline-flex;width:18px;height:18px;background:#fff;color:#1fa463;border-radius:50%;align-items:center;justify-content:center;font-size:12px;font-weight:bold;">✔</span>
					<?php esc_html_e( 'Email verified and flow completed', 'bct-guardian' ); ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}
