<?php
/**
 * BCT Guardian – Footer Banner + Shortcode + Verified Badge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BCTGUAUU_Guardian_Banner {

	public static function init() {

		// Default disabled (opt-in via Settings per WordPress.org guidelines)
		if ( false === get_option( 'bctguauu_guardian_banner_enabled' ) ) {
			update_option( 'bctguauu_guardian_banner_enabled', '0' );
		}

		add_shortcode( 'bctguauu_guardian_banner', array( __CLASS__, 'render_banner' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_footer' ) );
	}

	/**
	 * Allowed HTML and SVG tags schema for wp_kses
	 */
	private static function get_allowed_html() {
		return array(
			'div'    => array(
				'class' => true,
				'style' => true,
			),
			'span'   => array(
				'style' => true,
			),
			'strong' => array(
				'style' => true,
			),
			'svg'    => array(
				'width'           => true,
				'height'          => true,
				'viewbox'         => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
			'path'   => array(
				'd' => true,
			),
		);
	}

	/**
	 * Build banner HTML output safely
	 */
	public static function render_banner() {

		$html = '
		<div class="bct-guardian-banner" style="
			display:flex;
			align-items:center;
			justify-content:center;
			gap:12px;
			padding:16px 0;
			font-size:15px;
			color:#555;
			opacity:0.90;
		">

			<!-- Guardian Shield Icon -->
			<svg width="22" height="22" viewBox="0 0 24 24" fill="none"
				 stroke="#6D6D6D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<path d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z"></path>
				<path d="M9 12l2 2l4-4"></path>
			</svg>

			<!-- Main Text -->
			<span>' . wp_kses_post( __( 'Site protected by <strong style="color:#333;">BCT Guardian</strong>', 'bct-guardian' ) ) . '</span>

			<!-- Verified Badge -->
			<span style="
				background:#4CAF50;
				color:white;
				padding:4px 10px;
				border-radius:12px;
				font-size:12px;
				font-weight:bold;
			">
				' . esc_html__( 'Verified', 'bct-guardian' ) . '
			</span>

		</div>';

		return wp_kses( $html, self::get_allowed_html() );
	}

	/**
	 * Render banner in footer (only if enabled by administrator)
	 */
	public static function render_footer() {

		if ( '1' !== (string) get_option( 'bctguauu_guardian_banner_enabled', get_option( 'bct_guardian_banner_enabled', '0' ) ) ) {
			return;
		}

		echo wp_kses( self::render_banner(), self::get_allowed_html() );
	}
}

BCTGUAUU_Guardian_Banner::init();
