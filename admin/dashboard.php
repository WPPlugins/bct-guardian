<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ============================================================
 *  ACTIONS HANDLER (BEFORE DASHBOARD RENDER)
 * ============================================================
 */
add_action(
	'admin_init',
	function () {

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Page slug check only.
		if ( ! isset( $_GET['page'] ) || 'bctguauu-cleaner' !== sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Delete single user
		if ( isset( $_GET['delete'] ) ) {
			check_admin_referer( 'bct_user_action' );
			BCTGUAUU_Secure_User_Cleaner::delete_user( absint( $_GET['delete'] ) );
			wp_safe_redirect( admin_url( 'admin.php?page=bctguauu-cleaner' ) );
			exit;
		}

		// Mark safe
		if ( isset( $_GET['safe'] ) ) {
			check_admin_referer( 'bct_user_action' );
			BCTGUAUU_Secure_User_Cleaner::mark_safe( absint( $_GET['safe'] ) );
			wp_safe_redirect( admin_url( 'admin.php?page=bctguauu-cleaner' ) );
			exit;
		}


		// Add to whitelist
		if ( isset( $_GET['whitelist'] ) ) {
			check_admin_referer( 'bct_user_action' );
			$user_id = absint( $_GET['whitelist'] );
			$user    = get_user_by( 'id', $user_id );
			if ( $user && ! user_can( $user_id, 'manage_options' ) ) {
				BCTGUAUU_Whitelist_Blacklist::add_to_whitelist( $user->user_email );
				wp_delete_user( $user_id );
			}
			wp_safe_redirect( admin_url( 'admin.php?page=bctguauu-cleaner' ) );
			exit;
		}

		// Add to blacklist
		if ( isset( $_GET['blacklist'] ) ) {
			check_admin_referer( 'bct_user_action' );
			$user_id = absint( $_GET['blacklist'] );
			$user    = get_user_by( 'id', $user_id );
			if ( $user && ! user_can( $user_id, 'manage_options' ) ) {
				BCTGUAUU_Whitelist_Blacklist::add_to_blacklist( $user->user_email );
				wp_delete_user( $user_id );
			}
			wp_safe_redirect( admin_url( 'admin.php?page=bctguauu-cleaner' ) );
			exit;
		}

		// Bulk actions
		if ( isset( $_POST['bct_bulk_action'] ) && ! empty( $_POST['bct_selected_users'] ) && is_array( $_POST['bct_selected_users'] ) ) {
			check_admin_referer( 'bct_bulk_users_action', 'bct_bulk_nonce' );

			$action         = sanitize_text_field( wp_unslash( $_POST['bct_bulk_action'] ) );
			$selected_users = array_map( 'absint', wp_unslash( $_POST['bct_selected_users'] ) );

			foreach ( $selected_users as $user_id ) {
				if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
					continue;
				}

				$user = get_user_by( 'id', $user_id );
				if ( ! $user ) {
					continue;
				}

				$email = $user->user_email;

				if ( 'whitelist' === $action ) {
					BCTGUAUU_Whitelist_Blacklist::add_to_whitelist( $email );
				}

				if ( 'blacklist' === $action ) {
					BCTGUAUU_Whitelist_Blacklist::add_to_blacklist( $email );
				}

				wp_delete_user( $user_id );
			}

			wp_safe_redirect( admin_url( 'admin.php?page=bctguauu-cleaner' ) );
			exit;
		}
		
		// Manual cleanup ("Run cleanup now" button)
		if ( isset( $_GET['guardian_run_now'] ) ) {
			check_admin_referer( 'bctguauu_run_now_action' );

			$deleted_count = 0;
			if ( class_exists( 'BCTGUAUU_Secure_User_Cleaner' ) ) {
				$deleted_count = (int) BCTGUAUU_Secure_User_Cleaner::delete_all_suspicious();
			}

			update_option( 'bctguauu_guardian_last_run', time() );

			if ( class_exists( 'BCTGUAUU_Logger' ) ) {
				BCTGUAUU_Logger::add(
					'system',
					sprintf( 'Manual cleanup executed (%d suspicious users removed)', $deleted_count ),
					'manual_cleanup'
				);
			}

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'             => 'bctguauu-cleaner',
						'bctguauu_cleaned' => $deleted_count,
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}


		// Save whitelist/blacklist
		if ( isset( $_POST['bct_save_lists'] ) ) {
			check_admin_referer( 'bct_save_lists_action', 'bct_lists_nonce' );

			$whitelist_raw = isset( $_POST['bct_whitelist'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bct_whitelist'] ) ) : '';
			$blacklist_raw = isset( $_POST['bct_blacklist'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bct_blacklist'] ) ) : '';

			BCTGUAUU_Whitelist_Blacklist::save_lists( $whitelist_raw, $blacklist_raw );
			wp_safe_redirect( admin_url( 'admin.php?page=bctguauu-cleaner' ) );
			exit;
		}

		// Clear log
		if ( isset( $_GET['clear_log'] ) ) {
			check_admin_referer( 'bct_clear_log_action' );
			BCTGUAUU_Logger::clear();
			wp_safe_redirect( admin_url( 'admin.php?page=bctguauu-cleaner' ) );
			exit;
		}
	}
);

function bctguauu_render_dashboard() {

	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	echo '<div class="wrap">';

	echo '<div style="display:flex; align-items:stretch; gap:20px; margin-bottom:25px; overflow-x:auto;">';
	echo do_shortcode( '[bctguauu_logo]' );
	echo '</div>';

	echo '<h1><b>' . esc_html__( 'BCT Secure User Cleaner - Guardian Security', 'bct-guardian' ) . '</b></h1>';
	echo '<p>' . esc_html__( 'Email monitoring, suspicious users, whitelist/blacklist and recent activity. The Registration Guardian.', 'bct-guardian' ) . '</p><hr>';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation tab parameter.
	$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'dashboard';

	if ( 'settings' !== $current_tab ) {
		echo '<div class="bct-tabs">';

		echo '<a href="' . esc_url( admin_url( 'admin.php?page=bctguauu-cleaner&tab=dashboard' ) ) . '" 
				class="bct-tab-btn ' . ( 'dashboard' === $current_tab ? 'valid' : '' ) . '">
				' . esc_html__( 'Dashboard', 'bct-guardian' ) . '
			  </a>';

		echo '<a href="' . esc_url( admin_url( 'admin.php?page=bctguauu-cleaner&tab=settings' ) ) . '" 
				class="bct-tab-btn ' . ( 'settings' === $current_tab ? 'valid' : '' ) . '">
				' . esc_html__( 'Settings', 'bct-guardian' ) . '
			  </a>';

		echo '</div>';
	}

	// ============================
	// SETTINGS TAB
	// ============================
	if ( 'settings' === $current_tab ) {
		require_once __DIR__ . '/settings-page.php';
		if ( class_exists( 'BCTGUAUU_Settings_Page' ) ) {
			BCTGUAUU_Settings_Page::render();
		}
		echo '</div>'; // END WRAP
		return;
	}

	// ============================
	// 1) LAST 24 HOURS ACTIVITY
	// ============================
	echo '<div class="bct-box">';
	echo '<h2>' . esc_html__( 'Last 24 Hours Activity', 'bct-guardian' ) . '</h2>';
	BCTGUAUU_Reload_24H::render();
	echo '</div>';

		// ============================
	// 2) CRON GUARDIAN 24H
	// ============================
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only feedback notice flag after nonce-verified redirect.
	if ( isset( $_GET['bctguauu_cleaned'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cleaned_num = absint( $_GET['bctguauu_cleaned'] );
		echo '<div class="notice notice-success is-dismissible"><p><strong>' . sprintf(
			/* translators: %d: number of removed suspicious accounts */
			esc_html__( 'Manual cleanup completed: %d unverified suspicious account(s) removed.', 'bct-guardian' ),
			$cleaned_num
		) . '</strong></p></div>';
	}

	echo '<div class="bct-box">';
	echo '<h2>' . esc_html__( 'Guardian Cron 24H', 'bct-guardian' ) . '</h2>';

	$opt_in_enabled = ( '1' === (string) get_option( 'bctguauu_auto_cleanup_enabled', '0' ) );
	$last_run       = (int) get_option( 'bctguauu_guardian_last_run', get_option( 'bct_guardian_last_run', 0 ) );
	$now            = time();
	$diff           = $last_run ? ( $now - $last_run ) : 0;
	$next_run       = $last_run ? ( $last_run + 86400 ) : 0;

	$last_run_fmt = $last_run ? wp_date( 'Y-m-d H:i:s', $last_run ) : __( 'Never executed', 'bct-guardian' );
	$next_run_fmt = ( $opt_in_enabled && $last_run ) ? wp_date( 'Y-m-d H:i:s', $next_run ) : __( 'Disabled (Manual / Opt-in)', 'bct-guardian' );

	if ( $opt_in_enabled ) {
		$optin_badge = '<span style="color:#46b450; font-weight:bold;">🟢 ' . esc_html__( 'Enabled (Opt-in active)', 'bct-guardian' ) . '</span>';
	} else {
		$optin_badge = '<span style="color:#d63638; font-weight:bold;">⏸️ ' . esc_html__( 'Disabled by default (Enable in Settings)', 'bct-guardian' ) . '</span>';
	}

	if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
		$fallback_active = '<span style="color:#d63638; font-weight:bold;">🔴 ' . esc_html__( 'Fallback active (Admin-init 24H runner enabled)', 'bct-guardian' ) . '</span>';
	} else {
		$fallback_active = '<span style="color:#46b450; font-weight:bold;">🟢 ' . esc_html__( 'Standby (WP-Cron active)', 'bct-guardian' ) . '</span>';
	}

	echo '<table class="widefat fixed striped">';
	echo '<thead>
			<tr>
				<th>' . esc_html__( 'Parameter', 'bct-guardian' ) . '</th>
				<th>' . esc_html__( 'Value', 'bct-guardian' ) . '</th>
			</tr>
		  </thead><tbody>';

	echo '<tr><td>' . esc_html__( 'Automatic 24H Cleanup', 'bct-guardian' ) . '</td><td>' . wp_kses_post( $optin_badge ) . '</td></tr>';
	echo '<tr><td>' . esc_html__( 'Last execution', 'bct-guardian' ) . '</td><td>' . esc_html( $last_run_fmt ) . '</td></tr>';
	echo '<tr><td>' . esc_html__( 'Next execution', 'bct-guardian' ) . '</td><td>' . esc_html( $next_run_fmt ) . '</td></tr>';
	echo '<tr><td>' . esc_html__( 'Fallback status', 'bct-guardian' ) . '</td><td>' . wp_kses_post( $fallback_active ) . '</td></tr>';
	echo '<tr><td>' . esc_html__( 'Elapsed time', 'bct-guardian' ) . '</td><td>' . esc_html( round( $diff / 60 ) ) . ' ' . esc_html__( 'minutes', 'bct-guardian' ) . '</td></tr>';

	echo '</tbody></table>';

	$run_now_url = wp_nonce_url(
		admin_url( 'admin.php?page=bctguauu-cleaner&guardian_run_now=1' ),
		'bctguauu_run_now_action'
	);
	echo '<p><a href="' . esc_url( $run_now_url ) . '" class="button button-primary">' . esc_html__( 'Run cleanup now', 'bct-guardian' ) . '</a></p>';

	echo '</div>'; // END BOX CRON

       // ============================
    // 2) SUSPICIOUS USERS
    // ============================

    // Allowed SVG tags schema for action icons
    $bct_guardian_allowed_svg = array(
        'svg'      => array(
            'width'           => true,
            'height'          => true,
            'viewbox'         => true,
            'fill'            => true,
            'stroke'          => true,
            'stroke-width'    => true,
            'stroke-linecap'  => true,
            'stroke-linejoin' => true,
        ),
        'polyline' => array(
            'points' => true,
        ),
        'path'     => array(
            'd' => true,
        ),
        'polygon'  => array(
            'points' => true,
        ),
        'circle'   => array(
            'cx' => true,
            'cy' => true,
            'r'  => true,
        ),
        'line'     => array(
            'x1' => true,
            'y1' => true,
            'x2' => true,
            'y2' => true,
        ),
    );

    // ICON: Delete (trash)
    $bct_icon_delete = '
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
         stroke="#d9534f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="3 6 5 6 21 6"></polyline>
        <path d="M19 6l-1 14H6L5 6"></path>
        <path d="M10 11v6"></path>
        <path d="M14 11v6"></path>
    </svg>';

    // ICON: Mark safe (shield + check)
    $bct_icon_safe = '
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
         stroke="#4CAF50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z"></path>
        <path d="M9 12l2 2l4-4"></path>
    </svg>';

    // ICON: Whitelist (star)
    $bct_icon_whitelist = '
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
         stroke="#0275d8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="12 2 15 9 22 9 17 14 19 21 12 17 5 21 7 14 2 9 9 9"></polygon>
    </svg>';

    // ICON: Blacklist (ban circle)
    $bct_icon_blacklist = '
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
         stroke="#d9534f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="4" y1="4" x2="20" y2="20"></line>
    </svg>';

    echo '<div class="bct-box">';
    echo '<h2>' . esc_html__( 'Suspicious Users', 'bct-guardian' ) . '</h2>';

    $users = BCTGUAUU_Secure_User_Cleaner::get_suspicious_users();

    if ( ! is_array( $users ) ) {
        echo '<p>' . esc_html__( 'Unable to load suspicious users.', 'bct-guardian' ) . '</p>';
        echo '</div>';
    } elseif ( empty( $users ) ) {
        echo '<p>' . esc_html__( 'No suspicious users found.', 'bct-guardian' ) . '</p>';
        echo '</div>';
    } else {

        echo '<form method="post" action="' . esc_url( admin_url( 'admin.php?page=bctguauu-cleaner' ) ) . '">';
        wp_nonce_field( 'bct_bulk_users_action', 'bct_bulk_nonce' );

        // BULK ACTION BUTTONS
        echo '
            <button type="submit" class="button button-primary" name="bct_bulk_action" value="delete">
                ' . esc_html__( 'Delete selected', 'bct-guardian' ) . '
            </button>

            <button type="submit" class="button" style="background:#2271b1; color:white;"
                    name="bct_bulk_action" value="whitelist">
                ' . esc_html__( 'Send to Whitelist', 'bct-guardian' ) . '
            </button>

            <button type="submit" class="button" style="background:#000; color:white;"
                    name="bct_bulk_action" value="blacklist">
                ' . esc_html__( 'Send to Blacklist', 'bct-guardian' ) . '
            </button>

            <br><br>
        ';

        echo '<table class="widefat fixed striped">';
        echo '<thead>
                <tr>
                    <th style="width:30px;"><input type="checkbox" id="bct-select-all"></th>
                    <th>' . esc_html__( 'ID', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( 'Email', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( 'Registered', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( 'Email verified', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( '2FA', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( 'Reason', 'bct-guardian' ) . '</th>
                    <th style="text-align:center;">' . esc_html__( 'Actions', 'bct-guardian' ) . '</th>
                </tr>
              </thead><tbody>';

        foreach ( $users as $u ) {

            if ( ! is_array( $u ) ) {
                continue;
            }

            $user_id    = isset( $u['id'] ) ? absint( $u['id'] ) : 0;
            $id_display = $user_id > 0 ? (string) $user_id : '-';
            $email      = $u['email'] ?? '-';
            $registered = $u['registered'] ?? '-';
            $verified   = ! empty( $u['verified'] ) ? __( 'Yes', 'bct-guardian' ) : __( 'No', 'bct-guardian' );
            $fa2        = ! empty( $u['2fa'] ) ? __( 'Yes', 'bct-guardian' ) : __( 'No', 'bct-guardian' );
            $reason     = $u['reason'] ?? __( 'N/A', 'bct-guardian' );

            $delete_url    = wp_nonce_url( admin_url( 'admin.php?page=bctguauu-cleaner&delete=' . $user_id ), 'bct_user_action' );
            $safe_url      = wp_nonce_url( admin_url( 'admin.php?page=bctguauu-cleaner&safe=' . $user_id ), 'bct_user_action' );
            $whitelist_url = wp_nonce_url( admin_url( 'admin.php?page=bctguauu-cleaner&whitelist=' . $user_id ), 'bct_user_action' );
            $blacklist_url = wp_nonce_url( admin_url( 'admin.php?page=bctguauu-cleaner&blacklist=' . $user_id ), 'bct_user_action' );

            echo '<tr>';
            echo '<td><input type="checkbox" name="bct_selected_users[]" value="' . esc_attr( $user_id ) . '" class="bct-user-checkbox"></td>';
            echo '<td>' . esc_html( $id_display ) . '</td>';
            echo '<td>' . esc_html( $email ) . '</td>';
            echo '<td>' . esc_html( $registered ) . '</td>';
            echo '<td>' . esc_html( $verified ) . '</td>';
            echo '<td>' . esc_html( $fa2 ) . '</td>';
            echo '<td>' . esc_html( $reason ) . '</td>';

            echo '<td style="text-align:center; display:flex; gap:12px; justify-content:center;">';

            echo '<a href="' . esc_url( $delete_url ) . '" 
                    title="' . esc_attr__( 'Delete', 'bct-guardian' ) . '" style="display:inline-block;">' 
                    . wp_kses( $bct_icon_delete, $bct_guardian_allowed_svg ) . '</a>';

            echo '<a href="' . esc_url( $safe_url ) . '" 
                    title="' . esc_attr__( 'Mark safe', 'bct-guardian' ) . '" style="display:inline-block;">' 
                    . wp_kses( $bct_icon_safe, $bct_guardian_allowed_svg ) . '</a>';

            echo '<a href="' . esc_url( $whitelist_url ) . '" 
                    title="' . esc_attr__( 'Whitelist', 'bct-guardian' ) . '" style="display:inline-block;">' 
                    . wp_kses( $bct_icon_whitelist, $bct_guardian_allowed_svg ) . '</a>';

            echo '<a href="' . esc_url( $blacklist_url ) . '" 
                    title="' . esc_attr__( 'Blacklist', 'bct-guardian' ) . '" style="display:inline-block;">' 
                    . wp_kses( $bct_icon_blacklist, $bct_guardian_allowed_svg ) . '</a>';

            echo '</td>';

            echo '</tr>';
        }

        echo '</tbody></table>';

        echo '</form>';
        echo '</div>';
    }

    // ============================
    // 3) WHITELIST / BLACKLIST
    // ============================
    echo '<div class="bct-box">';
    echo '<h2>' . esc_html__( 'Whitelist & Blacklist', 'bct-guardian' ) . '</h2>';

    $whitelist_array = BCTGUAUU_Whitelist_Blacklist::get_whitelist();
    $blacklist_array = BCTGUAUU_Whitelist_Blacklist::get_blacklist();

    $whitelist = implode( "\n", $whitelist_array );
    $blacklist = implode( "\n", $blacklist_array );

    echo '<form method="post" action="' . esc_url( admin_url( 'admin.php?page=bctguauu-cleaner' ) ) . '">';
    wp_nonce_field( 'bct_save_lists_action', 'bct_lists_nonce' );
    echo '<div class="bct-lists-wrapper">';

    // WHITELIST
    echo '<div class="bct-list-box">';
    echo '<div class="bct-list-header">';
    echo '<h3 style="color:#2f8f2f;">' . esc_html__( 'Whitelist', 'bct-guardian' ) . '</h3>';
    echo '<span class="bct-list-counter">' . esc_html__( 'Items:', 'bct-guardian' ) . ' ' . absint( count( $whitelist_array ) ) . '</span>';
    echo '</div>';
    echo '<textarea name="bct_whitelist" rows="10" style="width:100%;">' . esc_textarea( $whitelist ) . '</textarea>';
    echo '</div>';

    // BLACKLIST
    echo '<div class="bct-list-box">';
    echo '<div class="bct-list-header">';
    echo '<h3 style="color:#b32d2e;">' . esc_html__( 'Blacklist', 'bct-guardian' ) . '</h3>';
    echo '<span class="bct-list-counter">' . esc_html__( 'Items:', 'bct-guardian' ) . ' ' . absint( count( $blacklist_array ) ) . '</span>';
    echo '</div>';
    echo '<textarea name="bct_blacklist" rows="10" style="width:100%;">' . esc_textarea( $blacklist ) . '</textarea>';
    echo '</div>';

    echo '</div>'; // wrapper

    echo '<p style="margin-top:15px;">
            <button type="submit" name="bct_save_lists" class="button button-primary">
                ' . esc_html__( 'Save lists', 'bct-guardian' ) . '
            </button>
          </p>';

    echo '</form>';
    echo '</div>';

    // ============================
    // 4) EVENT LOG
    // ============================
    echo '<div class="bct-box">';
    echo '<h2>' . esc_html__( 'Event Log', 'bct-guardian' ) . '</h2>';

    $log = BCTGUAUU_Logger::get();

    if ( empty( $log ) ) {
        echo '<p>' . esc_html__( 'No events recorded.', 'bct-guardian' ) . '</p>';
    } else {

        echo '<table class="widefat fixed striped">';
        echo '<thead>
                <tr>
                    <th>' . esc_html__( 'Date', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( 'Email', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( 'Reason', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( 'IP', 'bct-guardian' ) . '</th>
                    <th>' . esc_html__( 'Source', 'bct-guardian' ) . '</th>
                </tr>
              </thead><tbody>';

        foreach ( $log as $row ) {
            echo '<tr>';
            echo '<td>' . esc_html( $row['time'] ) . '</td>';
            echo '<td>' . esc_html( $row['email'] ) . '</td>';
            echo '<td>' . esc_html( $row['reason'] ) . '</td>';
            echo '<td>' . esc_html( $row['ip'] ) . '</td>';
            echo '<td>' . esc_html( $row['source'] ) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        $clear_log_url = wp_nonce_url(
            admin_url( 'admin.php?page=bctguauu-cleaner&clear_log=1' ),
            'bct_clear_log_action'
        );
        echo '<p><a href="' . esc_url( $clear_log_url ) . '" class="button bct-btn-danger">' . esc_html__( 'Clear log', 'bct-guardian' ) . '</a></p>';
    }

    echo '</div>'; // END BOX LOG
    echo '</div>'; // END WRAP

    echo '
    <div style="
        text-align:center;
        margin:10px 0 5px 0;
    ">
        <span style="
            display:inline-block;
            padding:4px 10px;
            background:#ecfdf5;
            color:#065f46;
            border:1px solid #10b981;
            border-radius:999px;
            font-size:11px;
            font-weight:600;
        ">
        🟢 BCT Guardian Security v' . esc_html( BCTGUAUU_VERSION ) . ' - 2026

        </span>
    </div>';
}
