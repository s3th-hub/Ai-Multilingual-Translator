<?php
/**
 * Plugin Name: AI Multilingual Translator
 * Plugin URI:  https://github.com/your-org/ai-multilingual-translator
 * Description: Automatic AI-powered multilingual translation for WordPress using OpenAI API.
 * Version:     1.0.0
 * Author:      S3thhub
 * Author URI:  https://yoursite.com
 * License:     GPL-2.0-or-later
 * Text Domain: ai-multilingual-translator
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires at least: 6.0
 *
 * @package AiMultilingualTranslator
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants.
define( 'AIMT_VERSION', '1.0.0' );
define( 'AIMT_PLUGIN_FILE', __FILE__ );
define( 'AIMT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AIMT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AIMT_TABLE_NAME', 'ai_translations' );

// Autoloader.
spl_autoload_register( function ( string $class ): void {
    $prefix   = 'AiMultilingualTranslator\\';
    $base_dir = AIMT_PLUGIN_DIR . 'includes/';

    if ( strncmp( $prefix, $class, strlen( $prefix ) ) !== 0 ) {
        return;
    }

    $relative = substr( $class, strlen( $prefix ) );
    $file     = $base_dir . 'class-' . strtolower( str_replace( '\\', '-', $relative ) ) . '.php';

    if ( file_exists( $file ) ) {
        require $file;
    }
} );

// Activation / deactivation.
register_activation_hook( __FILE__, [ 'AiMultilingualTranslator\\Installer', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'AiMultilingualTranslator\\Installer', 'deactivate' ] );

// Bootstrap.
add_action( 'plugins_loaded', function (): void {
    $plugin = new AiMultilingualTranslator\Plugin();
    $plugin->init();
} );
