<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * BCT Guardian – Master Module Loader
 */
class BCTGUAUU_Guardian_Loader {

	/**
	 * Initialize core module loading.
	 */
	public static function init() {
		$base_path = defined( 'BCTGUAUU_PLUGIN_PATH' )
			? rtrim( BCTGUAUU_PLUGIN_PATH, '/\\' )
			: dirname( __DIR__, 2 );

		self::load_core_modules( $base_path );
	}

	/**
	 * Load base plugin modules.
	 *
	 * @param string $base_path Plugin root directory path.
	 */
	private static function load_core_modules( $base_path ) {
		$modules = array(
			'/modules/guardian/guardian-loader.php',
			'/modules/check-email/check-email-loader.php',
			'/modules/whitelist-blacklist/whitelist-loader.php',
			'/modules/reload-24h/reload-loader.php',
			'/modules/popup-images/popup-images-loader.php',
			'/modules/account-page/account-loader.php',
		);

		/**
		 * Allow filtering or extending registered modules.
		 */
		$modules = apply_filters( 'bctguauu_registered_modules', $modules );

		foreach ( $modules as $module ) {
			$module_file = $base_path . $module;
			if ( file_exists( $module_file ) ) {
				require_once $module_file;
			}
		}
	}
}

BCTGUAUU_Guardian_Loader::init();
