<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bctguauu_get_logo_url() {
	$base_url = defined( 'BCTGUAUU_PLUGIN_URL' )
		? BCTGUAUU_PLUGIN_URL . 'assets/img/'
		: plugin_dir_url( dirname( __FILE__ ) ) . 'assets/img/';

	return $base_url . 'bct-guardian-logo-free.png';
}

function bctguauu_logo_shortcode() {
	$logo = bctguauu_get_logo_url();

	ob_start();
	?>
	<div class="bct-logo-box" style="margin-bottom:20px;">
		<img src="<?php echo esc_url( $logo ); ?>"
			 alt="<?php esc_attr_e( 'BCT Guardian Logo', 'bct-guardian' ); ?>"
			 style="width:220px;height:auto;border-radius:8px;">
	</div>
	<?php
	return ob_get_clean();
}

add_shortcode( 'bctguauu_logo', 'bctguauu_logo_shortcode' );
