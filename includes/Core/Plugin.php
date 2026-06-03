<?php
namespace JobBoardManager\Core;

defined( 'ABSPATH' ) || exit;

class Plugin {

	private static $instance = null;

	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {

		add_action(
			'plugins_loaded',
			array( $this, 'init' )
		);
	}

	public function init() {
		\JobBoardManager\PostTypes\Job::init();
		\JobBoardManager\Taxonomies\JobCategory::init();
		\JobBoardManager\API\Rest::init();
	}
}
