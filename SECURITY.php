<?php
/**
 * Prevent direct file access
 * 
 * This file should be included at the top of every plugin file
 * to prevent direct access to that file.
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
