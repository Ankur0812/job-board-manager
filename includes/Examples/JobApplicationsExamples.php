<?php
/**
 * Job Applications Database Examples
 *
 * This file demonstrates how to use the Database class for job applications.
 * These are example usages - integrate them into your API, Admin pages, or workflows.
 */

namespace JobBoardManager\Examples;

use JobBoardManager\Core\Database;

defined( 'ABSPATH' ) || exit;

/**
 * EXAMPLE 1: Insert a new job application
 * 
 * Usage:
 * $app_id = Database::insert_application(
 *     123,  // Job ID
 *     'John Doe',  // Applicant Name
 *     'john@example.com',  // Applicant Email
 *     'https://example.com/resumes/john-doe.pdf'  // Resume Link
 * );
 * 
 * if ( $app_id ) {
 *     echo 'Application inserted with ID: ' . $app_id;
 * } else {
 *     echo 'Failed to insert application';
 * }
 */
function example_insert_application() {
	$app_id = Database::insert_application(
		123,
		'John Doe',
		'john@example.com',
		'https://example.com/resumes/john-doe.pdf'
	);

	if ( $app_id ) {
		return array(
			'success' => true,
			'application_id' => $app_id,
			'message' => 'Application inserted successfully'
		);
	}

	return array(
		'success' => false,
		'message' => 'Failed to insert application'
	);
}

/**
 * EXAMPLE 2: Get total application count for a specific job
 * 
 * Usage:
 * $count = Database::get_applications_count_for_job( 123 );
 * echo 'Total applications for Job 123: ' . $count;
 */
function example_get_count_for_job() {
	$job_id = 123;
	$count = Database::get_applications_count_for_job( $job_id );

	return array(
		'job_id' => $job_id,
		'application_count' => $count
	);
}

/**
 * EXAMPLE 3: Get application count for ALL jobs (Optimized Query)
 * 
 * This is an optimized query that groups applications by job_id
 * and returns the count for each job, sorted by count in descending order.
 * 
 * Usage:
 * $stats = Database::get_applications_count_per_job();
 * foreach ( $stats as $stat ) {
 *     echo 'Job ' . $stat->job_id . ' has ' . $stat->application_count . ' applications';
 * }
 */
function example_get_count_per_job() {
	$stats = Database::get_applications_count_per_job();

	$formatted = array();
	foreach ( $stats as $stat ) {
		$formatted[] = array(
			'job_id' => intval( $stat->job_id ),
			'application_count' => intval( $stat->application_count )
		);
	}

	return $formatted;
}

/**
 * EXAMPLE 4: Get all applications for a specific job with pagination
 * 
 * Usage:
 * $applications = Database::get_applications_for_job( 123, 20, 0 );
 * foreach ( $applications as $app ) {
 *     echo $app->applicant_name . ' - ' . $app->applicant_email;
 * }
 */
function example_get_applications_for_job() {
	$job_id = 123;
	$limit = 20;
	$offset = 0;

	$applications = Database::get_applications_for_job( $job_id, $limit, $offset );

	$formatted = array();
	foreach ( $applications as $app ) {
		$formatted[] = array(
			'id' => intval( $app->id ),
			'job_id' => intval( $app->job_id ),
			'applicant_name' => $app->applicant_name,
			'applicant_email' => $app->applicant_email,
			'resume_link' => $app->resume_link,
			'created_at' => $app->created_at
		);
	}

	return $formatted;
}

/**
 * DATABASE SCHEMA
 * 
 * Table: wp_job_applications
 * 
 * Columns:
 * - id (bigint, auto-increment, primary key)
 * - job_id (bigint, indexed for performance)
 * - applicant_name (varchar 255)
 * - applicant_email (varchar 255)
 * - resume_link (longtext for URLs)
 * - created_at (datetime, indexed for sorting)
 * 
 * Indexes:
 * - PRIMARY KEY: id
 * - KEY: job_id (for quick lookups by job)
 * - KEY: created_at (for sorting by date)
 */
