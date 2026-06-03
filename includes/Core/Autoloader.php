<?php
namespace JobBoardManager\Core;

defined( 'ABSPATH' ) || exit;

class Autoloader {

	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	public static function autoload( $class ) {

		if ( 0 !== strpos( $class, 'JobBoardManager\\' ) ) {
			return;
		}

		$class = str_replace( 'JobBoardManager\\', '', $class );
		$class = str_replace( '\\', DIRECTORY_SEPARATOR, $class );

		$file = JBM_PLUGIN_PATH . 'includes/' . $class . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}
