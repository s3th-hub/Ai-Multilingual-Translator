<?php
/**
 * PHPUnit bootstrap for AI Multilingual Translator.
 *
 * Usage:
 *   composer install
 *   WP_TESTS_DIR=/tmp/wordpress-tests-lib phpunit
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: '/tmp/wordpress-tests-lib';

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
    echo "Could not find WordPress test suite at '{$_tests_dir}'.
Run bin/install-wp-tests.sh first.\n";
    exit( 1 );
}

// Give access to tests_add_filter().
require_once $_tests_dir . '/includes/functions.php';

// Load the plugin.
tests_add_filter( 'muplugins_loaded', function () {
    require dirname( __DIR__ ) . '/ai-multilingual-translator.php';
} );

// Bootstrap WordPress test environment.
require $_tests_dir . '/includes/bootstrap.php';
