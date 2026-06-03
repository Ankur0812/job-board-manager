<?php
/**
 * Plugin Name: Job Board Manager
 * Description: Job Board Manager
 * Version: 1.0.0
 * Author: Ankur Modi
 * Text Domain: job-board-manager
 */

defined( 'ABSPATH' ) || exit;

define( 'JBM_VERSION', '1.0.0' );
define( 'JBM_PLUGIN_FILE', __FILE__ );
define( 'JBM_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'JBM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once JBM_PLUGIN_PATH . 'includes/Core/Autoloader.php';

JobBoardManager\Core\Autoloader::register();

register_activation_hook(
	__FILE__,
	array( 'JobBoardManager\\Core\\Activator', 'activate' )
);

register_deactivation_hook(
	__FILE__,
	array( 'JobBoardManager\\Core\\Deactivator', 'deactivate' )
);

JobBoardManager\Core\Plugin::get_instance();
