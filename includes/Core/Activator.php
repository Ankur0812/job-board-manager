<?php
namespace JobBoardManager\Core;

use JobBoardManager\Taxonomies\JobCategory;

defined( 'ABSPATH' ) || exit;

class Activator {

	public static function activate() {
		JobCategory::register_taxonomy();
		self::create_default_job_categories();
		Database::create_tables();
		flush_rewrite_rules();
	}

	private static function create_default_job_categories() {
		$terms = array( 'IT', 'Marketing', 'HR', 'Finance' );

		foreach ( $terms as $term ) {
			if ( ! term_exists( $term, 'job_category' ) ) {
				wp_insert_term( $term, 'job_category' );
			}
		}
	}
}
