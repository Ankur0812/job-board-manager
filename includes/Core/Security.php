<?php
namespace JobBoardManager\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Security class for handling common security operations
 */
class Security {

	const CACHE_PREFIX = 'jbm_';
	const CACHE_TTL = HOUR_IN_SECONDS;

	/**
	 * Get or set cached data
	 *
	 * @param string $key Cache key
	 * @param callable $callback Function to call if cache miss
	 * @param int $ttl Time to live (default: 1 hour)
	 * @return mixed Cached or freshly computed data
	 */
	public static function get_cached( $key, $callback, $ttl = self::CACHE_TTL ) {
		$cache_key = self::CACHE_PREFIX . $key;
		$cached = wp_cache_get( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		// Fallback to transients if object cache is not persistent
		$transient_value = get_transient( $cache_key );
		if ( false !== $transient_value ) {
			return $transient_value;
		}

		// Call the callback to get fresh data
		$data = call_user_func( $callback );

		// Cache the result
		wp_cache_set( $cache_key, $data, '', $ttl );
		set_transient( $cache_key, $data, $ttl );

		return $data;
	}

	/**
	 * Invalidate cached data
	 *
	 * @param string $key Cache key
	 * @return void
	 */
	public static function invalidate_cache( $key ) {
		$cache_key = self::CACHE_PREFIX . $key;
		wp_cache_delete( $cache_key );
		delete_transient( $cache_key );
	}

	/**
	 * Invalidate all plugin caches
	 *
	 * @return void
	 */
	public static function clear_all_caches() {
		global $wp_object_cache;

		// Clear object cache
		if ( method_exists( $wp_object_cache, 'flush' ) ) {
			// Don't use flush() as it clears all caches, instead delete specific keys
			wp_cache_delete( 'jbm_jobs_count' );
			wp_cache_delete( 'jbm_applications_count' );
		}

		// Clear transients
		delete_transient( self::CACHE_PREFIX . 'jobs_count' );
		delete_transient( self::CACHE_PREFIX . 'applications_count' );
	}

	/**
	 * Validate job ID
	 *
	 * @param int $job_id Job ID to validate
	 * @return bool True if valid job ID
	 */
	public static function validate_job_id( $job_id ) {
		$job_id = absint( $job_id );
		if ( $job_id <= 0 ) {
			return false;
		}

		$post = get_post( $job_id );
		return $post && 'job' === $post->post_type;
	}

	/**
	 * Check user capability for job management
	 *
	 * @param string $action Action to check (edit, delete, create)
	 * @param int $post_id Optional post ID
	 * @return bool True if user has capability
	 */
	public static function check_job_capability( $action = 'edit', $post_id = 0 ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		switch ( $action ) {
			case 'create':
			case 'edit':
				return current_user_can( 'edit_posts' );
			case 'delete':
				return $post_id && current_user_can( 'delete_post', $post_id );
			default:
				return false;
		}
	}

	/**
	 * Sanitize URL
	 *
	 * @param string $url URL to sanitize
	 * @return string Sanitized URL
	 */
	public static function sanitize_url( $url ) {
		return esc_url_raw( $url );
	}

	/**
	 * Sanitize email
	 *
	 * @param string $email Email to sanitize
	 * @return string Sanitized email
	 */
	public static function sanitize_email( $email ) {
		return sanitize_email( $email );
	}

	/**
	 * Sanitize text field
	 *
	 * @param string $text Text to sanitize
	 * @return string Sanitized text
	 */
	public static function sanitize_text( $text ) {
		return sanitize_text_field( wp_unslash( $text ) );
	}

	/**
	 * Sanitize textarea
	 *
	 * @param string $text Text to sanitize
	 * @return string Sanitized text
	 */
	public static function sanitize_textarea( $text ) {
		return sanitize_textarea_field( wp_unslash( $text ) );
	}

	/**
	 * Escape text for display
	 *
	 * @param string $text Text to escape
	 * @return string Escaped text
	 */
	public static function escape_text( $text ) {
		return esc_html( $text );
	}

	/**
	 * Escape URL for display
	 *
	 * @param string $url URL to escape
	 * @return string Escaped URL
	 */
	public static function escape_url( $url ) {
		return esc_url( $url );
	}

	/**
	 * Escape HTML for display
	 *
	 * @param string $html HTML to escape
	 * @return string Escaped HTML
	 */
	public static function escape_html( $html ) {
		return wp_kses_post( $html );
	}

	/**
	 * Get safe nonce
	 *
	 * @param string $action Action for nonce
	 * @return string Nonce
	 */
	public static function get_nonce( $action ) {
		return wp_create_nonce( $action );
	}

	/**
	 * Verify nonce
	 *
	 * @param string $nonce Nonce to verify
	 * @param string $action Action to check against
	 * @return bool|int False if nonce is invalid, 1 if nonce is valid and generated in the past 12 hours, 2 if valid and generated in the past 24 hours
	 */
	public static function verify_nonce( $nonce, $action ) {
		return wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Sanitize integer
	 *
	 * @param mixed $value Value to sanitize
	 * @return int Sanitized integer
	 */
	public static function sanitize_int( $value ) {
		return absint( $value );
	}
}
