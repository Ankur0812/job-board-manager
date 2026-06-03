<?php
namespace JobBoardManager\Core;

defined( 'ABSPATH' ) || exit;

class Database {

	/**
	 * Create custom tables for the plugin
	 * Uses WordPress dbDelta for safe table creation
	 */
	public static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Job Applications Table
		$job_applications_table = $wpdb->prefix . 'job_applications';

		$sql = "CREATE TABLE $job_applications_table (
			id bigint(20) unsigned NOT NULL auto_increment,
			job_id bigint(20) unsigned NOT NULL,
			applicant_name varchar(255) NOT NULL,
			applicant_email varchar(255) NOT NULL,
			resume_link longtext NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY job_id (job_id),
			KEY created_at (created_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		// Clear any cached application counts after table creation
		Security::clear_all_caches();
	}

	/**
	 * Insert a job application with validation and sanitization
	 *
	 * @param int    $job_id Job ID
	 * @param string $name Applicant Name
	 * @param string $email Applicant Email
	 * @param string $resume_link Resume Link
	 * @return int|\WP_Error Application ID on success, WP_Error on failure
	 */
	public static function insert_application( $job_id, $name, $email, $resume_link ) {
		global $wpdb;

		// Validate job ID
		if ( ! Security::validate_job_id( $job_id ) ) {
			return new \WP_Error( 'invalid_job_id', __( 'Invalid job ID.', 'job-board-manager' ) );
		}

		// Sanitize inputs
		$name = Security::sanitize_text( $name );
		$email = Security::sanitize_email( $email );
		$resume_link = Security::sanitize_url( $resume_link );

		// Validate email
		if ( empty( $email ) || ! is_email( $email ) ) {
			return new \WP_Error( 'invalid_email', __( 'Invalid email address.', 'job-board-manager' ) );
		}

		// Validate name
		if ( empty( $name ) ) {
			return new \WP_Error( 'empty_name', __( 'Applicant name is required.', 'job-board-manager' ) );
		}

		// Validate resume link
		if ( empty( $resume_link ) ) {
			return new \WP_Error( 'empty_resume', __( 'Resume link is required.', 'job-board-manager' ) );
		}

		$table = $wpdb->prefix . 'job_applications';

		$result = $wpdb->insert(
			$table,
			array(
				'job_id'           => intval( $job_id ),
				'applicant_name'   => $name,
				'applicant_email'  => $email,
				'resume_link'      => $resume_link,
			),
			array( '%d', '%s', '%s', '%s' )
		);

		if ( $result ) {
			// Invalidate cache
			Security::invalidate_cache( 'applications_count_per_job' );
			Security::invalidate_cache( 'applications_count_for_job_' . $job_id );
			return $wpdb->insert_id;
		}

		return new \WP_Error( 'db_insert_error', __( 'Failed to insert application.', 'job-board-manager' ) );
	}

	/**
	 * Get application count per job with caching
	 *
	 * Optimized query to fetch total applications count for each job
	 * Results are cached for 1 hour
	 *
	 * @return array Array of job_id and application count
	 */
	public static function get_applications_count_per_job() {
		return Security::get_cached(
			'applications_count_per_job',
			array( __CLASS__, 'get_applications_count_per_job_uncached' )
		);
	}

	/**
	 * Get application count per job (no cache)
	 *
	 * @return array Array of job_id and application count
	 */
	public static function get_applications_count_per_job_uncached() {
		global $wpdb;

		$table = $wpdb->prefix . 'job_applications';

		$query = $wpdb->prepare(
			"SELECT job_id, COUNT(*) as application_count 
			FROM {$table}
			GROUP BY job_id
			ORDER BY application_count DESC"
		);

		return $wpdb->get_results( $query );
	}

	/**
	 * Get application count for a specific job with caching
	 *
	 * @param int $job_id Job ID
	 * @return int Application count
	 */
	public static function get_applications_count_for_job( $job_id ) {
		$job_id = intval( $job_id );

		if ( $job_id <= 0 ) {
			return 0;
		}

		return intval( Security::get_cached(
			'applications_count_for_job_' . $job_id,
			array( __CLASS__, 'get_applications_count_for_job_uncached' ),
			function() use ( $job_id ) {
				return self::get_applications_count_for_job_uncached( $job_id );
			}
		) );
	}

	/**
	 * Get application count for a specific job (no cache)
	 *
	 * @param int $job_id Job ID
	 * @return int Application count
	 */
	public static function get_applications_count_for_job_uncached( $job_id ) {
		global $wpdb;

		$table = $wpdb->prefix . 'job_applications';

		$query = $wpdb->prepare(
			"SELECT COUNT(*) FROM {$table} WHERE job_id = %d",
			intval( $job_id )
		);

		return intval( $wpdb->get_var( $query ) );
	}

	/**
	 * Get applications for a specific job with validation
	 *
	 * @param int $job_id Job ID
	 * @param int $limit Limit results (max 100)
	 * @param int $offset Offset results
	 * @return array Array of applications or empty on invalid input
	 */
	public static function get_applications_for_job( $job_id, $limit = 20, $offset = 0 ) {
		global $wpdb;

		// Validate job ID
		if ( ! Security::validate_job_id( $job_id ) ) {
			return array();
		}

		$limit = absint( $limit );
		$offset = absint( $offset );

		// Limit max results per query for performance
		if ( $limit > 100 || $limit < 1 ) {
			$limit = 20;
		}

		$table = $wpdb->prefix . 'job_applications';

		$query = $wpdb->prepare(
			"SELECT * FROM {$table} 
			WHERE job_id = %d
			ORDER BY created_at DESC
			LIMIT %d OFFSET %d",
			intval( $job_id ),
			$limit,
			$offset
		);

		return $wpdb->get_results( $query );
	}

	/**
	 * Delete an application
	 *
	 * @param int $app_id Application ID
	 * @return bool|\WP_Error True on success, WP_Error on failure
	 */
	public static function delete_application( $app_id ) {
		global $wpdb;

		$app_id = absint( $app_id );

		if ( $app_id <= 0 ) {
			return new \WP_Error( 'invalid_app_id', __( 'Invalid application ID.', 'job-board-manager' ) );
		}

		// Get the application to retrieve job_id for cache invalidation
		$table = $wpdb->prefix . 'job_applications';
		$app = $wpdb->get_row( $wpdb->prepare( "SELECT job_id FROM {$table} WHERE id = %d", $app_id ) );

		if ( ! $app ) {
			return new \WP_Error( 'app_not_found', __( 'Application not found.', 'job-board-manager' ) );
		}

		$result = $wpdb->delete(
			$table,
			array( 'id' => $app_id ),
			array( '%d' )
		);

		if ( $result ) {
			// Invalidate caches
			Security::invalidate_cache( 'applications_count_per_job' );
			Security::invalidate_cache( 'applications_count_for_job_' . $app->job_id );
			return true;
		}

		return new \WP_Error( 'db_delete_error', __( 'Failed to delete application.', 'job-board-manager' ) );
	}
}
