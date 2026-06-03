<?php
namespace JobBoardManager\API;

defined( 'ABSPATH' ) || exit;

class Rest {
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'jobboard_register_routes' ) );
	}

	public static function jobboard_register_routes() {
		register_rest_route(
			'jobboard/v1',
			'/jobs',
			array(
				'methods' => 'GET',
				'callback' => array( __CLASS__, 'get_jobs' ),
				'permission_callback' => array( __CLASS__, 'get_jobs_permissions_check' ),
				'args' => array(
					'page' => array(
						'type' => 'integer',
						'default' => 1,
						'minimum' => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page' => array(
						'type' => 'integer',
						'default' => 20,
						'minimum' => 1,
						'maximum' => 100,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'jobboard/v1',
			'/job',
			array(
				'methods' => 'POST',
				'callback' => array( __CLASS__, 'create_job' ),
				'permission_callback' => array( __CLASS__, 'create_job_permissions_check' ),
				'args' => array(
					'title' => array(
						'required' => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'company_name' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'salary' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'location' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'job_type' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'application_deadline' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'job_category' => array(
						'sanitize_callback' => array( __CLASS__, 'sanitize_category_terms' ),
					),
				),
			)
		);
	}

	public static function get_jobs( $request ) {
		$page = $request->get_param( 'page' ) ?: 1;
		$per_page = $request->get_param( 'per_page' ) ?: 20;

		$args = array(
			'post_type' => 'job',
			'post_status' => 'publish',
			'paged' => $page,
			'posts_per_page' => $per_page,
		);

		$jobs = get_posts( $args );
		$data = array();

		foreach ( $jobs as $job ) {
			$data[] = self::prepare_job_response( $job );
		}

		return rest_ensure_response( $data );
	}

	public static function get_jobs_permissions_check( $request ) {
		// Allow public read access to published jobs
		return true;
	}

	public static function create_job_permissions_check( $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'rest_not_logged_in', __( 'You must be logged in to create a job.', 'job-board-manager' ), array( 'status' => 401 ) );
		}

		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error( 'rest_invalid_nonce', __( 'Invalid nonce.', 'job-board-manager' ), array( 'status' => 403 ) );
		}

		if ( ! current_user_can( 'edit_posts' ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'You do not have permission to create jobs.', 'job-board-manager' ), array( 'status' => 403 ) );
		}

		return true;
	}

	public static function create_job( $request ) {
		$params = $request->get_json_params();
		$title = isset( $params['title'] ) ? sanitize_text_field( $params['title'] ) : '';
		if ( empty( $title ) ) {
			return new \WP_Error( 'rest_missing_title', __( 'Job title is required.', 'job-board-manager' ), array( 'status' => 400 ) );
		}

		$job_type = isset( $params['job_type'] ) ? sanitize_text_field( $params['job_type'] ) : '';
		$allowed_job_types = array( 'full-time', 'part-time', 'remote' );
		if ( $job_type && ! in_array( $job_type, $allowed_job_types, true ) ) {
			return new \WP_Error( 'rest_invalid_job_type', __( 'Invalid job type.', 'job-board-manager' ), array( 'status' => 400 ) );
		}

		$application_deadline = isset( $params['application_deadline'] ) ? sanitize_text_field( $params['application_deadline'] ) : '';
		if ( $application_deadline && ! self::validate_date( $application_deadline ) ) {
			return new \WP_Error( 'rest_invalid_deadline', __( 'Invalid application deadline.', 'job-board-manager' ), array( 'status' => 400 ) );
		}

		$post_id = wp_insert_post(
			array(
				'post_title' => $title,
				'post_type' => 'job',
				'post_status' => 'publish',
				'post_content' => isset( $params['content'] ) ? sanitize_textarea_field( $params['content'] ) : '',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, 'job_title', sanitize_text_field( isset( $params['job_title'] ) ? $params['job_title'] : $title ) );
		update_post_meta( $post_id, 'company_name', isset( $params['company_name'] ) ? sanitize_text_field( $params['company_name'] ) : '' );
		update_post_meta( $post_id, 'salary', isset( $params['salary'] ) ? sanitize_text_field( $params['salary'] ) : '' );
		update_post_meta( $post_id, 'location', isset( $params['location'] ) ? sanitize_text_field( $params['location'] ) : '' );
		update_post_meta( $post_id, 'job_type', $job_type );
		update_post_meta( $post_id, 'application_deadline', $application_deadline );

		if ( isset( $params['job_category'] ) && ! empty( $params['job_category'] ) ) {
			$terms = self::sanitize_category_terms( $params['job_category'] );
			wp_set_object_terms( $post_id, $terms, 'job_category', false );
		}

		return rest_ensure_response( self::prepare_job_response( get_post( $post_id ) ) );
	}

	public static function sanitize_category_terms( $terms ) {
		if ( empty( $terms ) ) {
			return array();
		}

		if ( is_string( $terms ) ) {
			$terms = array( $terms );
		}

		$clean = array();
		foreach ( (array) $terms as $term ) {
			$term = sanitize_text_field( wp_unslash( $term ) );
			if ( '' !== $term ) {
				$clean[] = $term;
			}
		}

		return $clean;
	}

	public static function validate_date( $date ) {
		$parsed = date_parse( $date );
		return $parsed['error_count'] === 0 && checkdate( $parsed['month'], $parsed['day'], $parsed['year'] );
	}

	public static function prepare_job_response( $post ) {
		if ( ! $post instanceof \WP_Post ) {
			return array();
		}

		$categories = wp_get_post_terms( $post->ID, 'job_category', array( 'fields' => 'names' ) );

		return array(
			'id' => absint( $post->ID ),
			'title' => esc_html( $post->post_title ),
			'content' => wp_kses_post( $post->post_content ),
			'company_name' => esc_html( get_post_meta( $post->ID, 'company_name', true ) ),
			'salary' => esc_html( get_post_meta( $post->ID, 'salary', true ) ),
			'location' => esc_html( get_post_meta( $post->ID, 'location', true ) ),
			'job_type' => esc_html( get_post_meta( $post->ID, 'job_type', true ) ),
			'application_deadline' => esc_html( get_post_meta( $post->ID, 'application_deadline', true ) ),
			'categories' => $categories,
			'link' => esc_url( get_permalink( $post ) ),
		);
	}
}
