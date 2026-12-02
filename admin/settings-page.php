<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BCTGUAUU_Settings_Page {

	public static function init() {

		$sanitize_checkbox = static function ( $value ) {
			return ! empty( $value ) ? 1 : 0;
		};

		// Opzioni base
		register_setting(
			'bctguauu_cleaner_settings_group',
			'bctguauu_registration_page',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);
		register_setting(
			'bctguauu_cleaner_settings_group',
			'bctguauu_dashboard_page',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);
		register_setting(
			'bctguauu_cleaner_settings_group',
			'bctguauu_auto_cleanup_enabled',
			array(
				'type'              => 'integer',
				'sanitize_callback' => $sanitize_checkbox,
				'default'           => 0,
			)
		);

		// Opzioni Guardian / Banner / Widget
		register_setting(
			'bctguauu_cleaner_settings_group',
			'bctguauu_popup_image',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'esc_url_raw',
				'default'           => '',
			)
		);
		register_setting(
			'bctguauu_cleaner_settings_group',
			'bctguauu_guardian_banner_enabled',
			array(
				'type'              => 'integer',
				'sanitize_callback' => $sanitize_checkbox,
				'default'           => 0,
			)
		);
		register_setting(
			'bctguauu_cleaner_settings_group',
			'bctguauu_show_dashboard_widget',
			array(
				'type'              => 'integer',
				'sanitize_callback' => $sanitize_checkbox,
				'default'           => 0,
			)
		);
	}

	public static function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation parameter only.
		$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation parameter only.
		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : ( 'bctguauu-cleaner-settings' === $current_page ? 'settings' : 'dashboard' );

		$allowed_dropdown_html = array(
			'select' => array(
				'name'  => true,
				'id'    => true,
				'class' => true,
			),
			'option' => array(
				'value'    => true,
				'selected' => true,
				'class'    => true,
			),
		);
		?>
		<div class="wrap bct-settings-page">

			<!-- NAV BAR PREMIUM -->
			<div class="bct-nav-bar">

				<a href="<?php echo esc_url( admin_url( 'admin.php?page=bctguauu-cleaner&tab=dashboard' ) ); ?>"
				   class="bct-nav-btn <?php echo ( 'dashboard' === $current_tab ) ? 'bct-active-btn' : ''; ?>">
					<?php esc_html_e( 'Dashboard', 'bct-guardian' ); ?>
				</a>

				<a href="<?php echo esc_url( admin_url( 'admin.php?page=bctguauu-cleaner&tab=settings' ) ); ?>"
				   class="bct-nav-btn <?php echo ( 'settings' === $current_tab ) ? 'bct-active-btn' : ''; ?>">
					<?php esc_html_e( 'Settings', 'bct-guardian' ); ?>
				</a>

			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'bctguauu_cleaner_settings_group' ); ?>

				<div class="bct-settings-grid">

					<!-- CARD: REGISTRATION PAGE -->
					<div class="bct-settings-card">
						<h3>
							<svg class="bct-icon" viewBox="0 0 20 20">
								<path d="M10 0L12.5 7.5H20L14 12.5L16.5 20L10 15L3.5 20L6 12.5L0 7.5H7.5L10 0Z"/>
							</svg>
							<?php esc_html_e( 'Registration Page', 'bct-guardian' ); ?>
						</h3>

						<p><?php esc_html_e( 'Select the page used by Guardian to monitor the user registration flow.', 'bct-guardian' ); ?></p>

						<?php
						$reg_dropdown = wp_dropdown_pages(
							array(
								'name'              => 'bctguauu_registration_page',
								'show_option_none'  => esc_html__( 'Official registration page', 'bct-guardian' ),
								'option_none_value' => '',
								'selected'          => absint( get_option( 'bctguauu_registration_page', get_option( 'bct_registration_page', 0 ) ) ),
								'echo'              => 0,
							)
						);
						echo wp_kses( $reg_dropdown, $allowed_dropdown_html );
						?>

						<button type="submit" class="bct-btn"><?php esc_html_e( 'Save settings', 'bct-guardian' ); ?></button>
					</div>

					<!-- CARD: DASHBOARD USER -->
					<div class="bct-settings-card">
						<h3>
							<svg class="bct-icon" viewBox="0 0 20 20">
								<path d="M10 0C4.5 0 0 4.5 0 10C0 15.5 4.5 20 10 20C15.5 20 20 15.5 20 10C20 4.5 15.5 0 10 0ZM10 3C11.7 3 13 4.3 13 6C13 7.7 11.7 9 10 9C8.3 9 7 7.7 7 6C7 4.3 8.3 3 10 3ZM10 17C7 17 4.4 15.4 3 13C3 10.7 7 9.5 10 9.5C13 9.5 17 10.7 17 13C15.6 15.4 13 17 10 17Z"/>
							</svg>
							<?php esc_html_e( 'User Dashboard', 'bct-guardian' ); ?>
						</h3>

						<p><?php esc_html_e( 'Select the page used to access user account management.', 'bct-guardian' ); ?></p>

						<?php
						$dashboard_dropdown = wp_dropdown_pages(
							array(
								'name'              => 'bctguauu_dashboard_page',
								'show_option_none'  => esc_html__( 'User account page', 'bct-guardian' ),
								'option_none_value' => '',
								'selected'          => absint( get_option( 'bctguauu_dashboard_page', get_option( 'bct_dashboard_page', 0 ) ) ),
								'echo'              => 0,
							)
						);
						echo wp_kses( $dashboard_dropdown, $allowed_dropdown_html );
						?>

						<button type="submit" class="bct-btn"><?php esc_html_e( 'Save settings', 'bct-guardian' ); ?></button>
					</div>

					<!-- CARD: VERIFICATION POPUP IMAGE -->
					<div class="bct-settings-card">
						<h3>
							<svg class="bct-icon" viewBox="0 0 24 24">
								<path d="M4 4h16v16H4z"/>
							</svg>
							<?php esc_html_e( 'Verification Popup Image', 'bct-guardian' ); ?>
						</h3>

						<p><?php esc_html_e( 'Upload an image from your WordPress Media Library to display in the user verification popup.', 'bct-guardian' ); ?></p>

						<?php
						$popup_image = (string) get_option( 'bctguauu_popup_image', get_option( 'bct_popup_image', '' ) );
						?>

						<label><?php esc_html_e( 'Image URL', 'bct-guardian' ); ?></label>
						<input type="text"
							   id="bct_popup_image"
							   name="bctguauu_popup_image"
							   value="<?php echo esc_url( $popup_image ); ?>"
							   style="width:100%;max-width:400px;">

						<div>
							<button type="button" class="button button-secondary" id="bct-select-image">
								<?php esc_html_e( 'Choose image', 'bct-guardian' ); ?>
							</button>
						</div>
					</div>

					<!-- CARD: AUTOMATIC 24H CLEANUP (OPT-IN) -->
					<div class="bct-settings-card">
						<h3>
							<svg class="bct-icon" viewBox="0 0 24 24">
								<path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 11h-4V7h2v4h2z"/>
							</svg>
							<?php esc_html_e( 'Automatic 24H Suspicious User Cleanup (Opt-in)', 'bct-guardian' ); ?>
						</h3>

						<p><?php esc_html_e( 'Disabled by default for safety. When enabled, unverified users registered after plugin activation are automatically removed after 24 hours. Pre-existing users and administrators are never affected.', 'bct-guardian' ); ?></p>

						<?php
						$auto_cleanup = get_option( 'bctguauu_auto_cleanup_enabled', '0' );
						?>

						<div>
							<label class="bct-toggle">
								<input type="checkbox"
									   name="bctguauu_auto_cleanup_enabled"
									   value="1" <?php checked( $auto_cleanup, '1' ); ?>>
								<span class="bct-toggle-slider"></span>
							</label>
							<span style="margin-left:10px;font-weight:600;"><?php esc_html_e( 'Enable Automatic 24H Cleanup', 'bct-guardian' ); ?></span>
						</div>
					</div>

					<!-- CARD: VERIFIED SITE BANNER -->
					<div class="bct-settings-card">
						<h3>
							<svg class="bct-icon" viewBox="0 0 24 24">
								<path d="M12 2l9 4v6c0 5-3.8 9.7-9 10-5.2-.3-9-5-9-10V6l9-4z"/>
							</svg>
							<?php esc_html_e( 'Verified Site Banner', 'bct-guardian' ); ?>
						</h3>

						<p><?php esc_html_e( 'Display the Verified Site badge to visitors in your website footer.', 'bct-guardian' ); ?></p>

						<?php
						$banner_enabled = get_option( 'bctguauu_guardian_banner_enabled', get_option( 'bct_guardian_banner_enabled', '0' ) );
						?>

						<div>
							<label class="bct-toggle">
								<input type="checkbox"
									   name="bctguauu_guardian_banner_enabled"
									   value="1" <?php checked( $banner_enabled, '1' ); ?>>
								<span class="bct-toggle-slider"></span>
							</label>
							<span style="margin-left:10px;font-weight:600;"><?php esc_html_e( 'Enable Verified Site Banner', 'bct-guardian' ); ?></span>
						</div>
					</div>

					<!-- CARD: DASHBOARD WIDGET -->
					<div class="bct-settings-card">
						<h3><?php esc_html_e( 'Dashboard Widget', 'bct-guardian' ); ?></h3>
						<p><?php esc_html_e( 'Show or hide the BCT Guardian last 24H activity widget in the WordPress Dashboard.', 'bct-guardian' ); ?></p>

						<?php
						$checked = get_option( 'bctguauu_show_dashboard_widget', get_option( 'bct_show_dashboard_widget', 1 ) );
						?>

						<div>
							<label class="bct-toggle">
								<input type="checkbox"
									   name="bctguauu_show_dashboard_widget"
									   value="1" <?php checked( 1, $checked ); ?>>
								<span class="bct-toggle-slider"></span>
							</label>
							<span style="margin-left:10px;font-weight:600;"><?php esc_html_e( 'Show widget in Dashboard', 'bct-guardian' ); ?></span>
						</div>
					</div>

				</div><!-- /bct-settings-grid -->
				<br><br>
				<div style="text-align:center; margin: -10px 0;">
					<div style="
						display:inline-block;
						background:#fef7e0;
						border:1px solid #f7d98c;
						color:#8a6d3b;
						padding:12px 20px;
						border-radius:6px;
						font-size:14px;
						font-weight:500;
						max-width:100%;
						white-space:nowrap;
					">
						⚠ <?php esc_html_e( 'Always remember to save your settings to avoid losing your changes.', 'bct-guardian' ); ?>
					</div>
				</div>

				<div style="text-align:center; margin-top:20px;">

                  	<?php wp_nonce_field( 'bctguauu_settings_action', 'bctguauu_settings_nonce' ); ?>
					<input type="hidden" name="bctguauu_save_settings" value="1">
					<?php submit_button( __( 'Save settings', 'bct-guardian' ), 'primary', 'submit', false ); ?>
				</div>
			</form>

		</div><!-- /wrap -->

		<?php
		// Exit SAFE MODE once settings have been saved via Settings API
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard WordPress Settings API redirect flag.
		if ( isset( $_GET['settings-updated'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['settings-updated'] ) ) && current_user_can( 'manage_options' ) ) {
			if ( function_exists( 'bctguauu_exit_safe_mode' ) ) {
				bctguauu_exit_safe_mode();
			} elseif ( function_exists( 'bct_guardian_exit_safe_mode' ) ) {
				bct_guardian_exit_safe_mode();
			}
		}
		?>
		<hr>
		<?php
		$select_title = wp_json_encode( __( 'Select image', 'bct-guardian' ) );
		$inline_js    = 'jQuery(document).ready(function($){
			// WordPress Media Library picker for verification popup image
			if (typeof wp !== "undefined" && wp.media) {
				$("#bct-select-image").on("click", function(e) {
					e.preventDefault();

					var frame = wp.media({
						title: ' . $select_title . ',
						multiple: false
					});

					frame.on("select", function() {
						var attachment = frame.state().get("selection").first().toJSON();
						$("#bct_popup_image").val(attachment.url);
					});

					frame.open();
				});
			}
		});';
		wp_add_inline_script( 'jquery-core', $inline_js );
	}
}
