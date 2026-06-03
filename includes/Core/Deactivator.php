<?php
namespace JobBoardManager\Core;

defined( 'ABSPATH' ) || exit;

class Deactivator {

	public static function deactivate() {
		flush_rewrite_rules();
	}
}
