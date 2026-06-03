<?php
namespace JobBoardManager\Taxonomies;

defined( 'ABSPATH' ) || exit;

class JobCategory {
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ) );
	}

	public static function register_taxonomy() {
		$labels = array(
			'name' => __( 'Job Categories', 'job-board-manager' ),
			'singular_name' => __( 'Job Category', 'job-board-manager' ),
			'search_items' => __( 'Search Job Categories', 'job-board-manager' ),
			'all_items' => __( 'All Job Categories', 'job-board-manager' ),
			'edit_item' => __( 'Edit Job Category', 'job-board-manager' ),
			'update_item' => __( 'Update Job Category', 'job-board-manager' ),
			'add_new_item' => __( 'Add New Job Category', 'job-board-manager' ),
			'new_item_name' => __( 'New Job Category Name', 'job-board-manager' ),
			'menu_name' => __( 'Job Categories', 'job-board-manager' ),
		);

		$args = array(
			'labels' => $labels,
			'public' => true,
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_rest' => true,
			'rest_base' => 'job-category',
            'rest_controller_class' => 'WP_REST_Terms_Controller',
			'hierarchical' => false,
			'rewrite' => array( 'slug' => 'job-category' ),
		);

		register_taxonomy( 'job_category', array( 'job' ), $args );
	}
}
