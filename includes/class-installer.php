<?php
/**
 * Installer: DB table creation & activation/deactivation.
 *
 * @package AiMultilingualTranslator
 */

declare(strict_types=1);

namespace AiMultilingualTranslator;

/**
 * Class Installer
 */
final class Installer {

    /**
     * Runs on plugin activation.
     */
    public static function activate(): void {
        self::create_table();
        self::set_defaults();
        flush_rewrite_rules();
    }

    /**
     * Runs on plugin deactivation.
     */
    public static function deactivate(): void {
        flush_rewrite_rules();
    }

    /**
     * Create the wp_ai_translations table.
     */
    public static function create_table(): void {
        global $wpdb;

        $table   = $wpdb->prefix . AIMT_TABLE_NAME;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id       BIGINT(20) UNSIGNED NOT NULL,
            lang_code     VARCHAR(10)         NOT NULL,
            field         VARCHAR(50)         NOT NULL,
            translated    LONGTEXT            NOT NULL,
            created_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY   post_lang_field (post_id, lang_code, field),
            KEY          lang_code (lang_code),
            KEY          post_id   (post_id)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( 'aimt_db_version', AIMT_VERSION );
    }

    /**
     * Set sensible option defaults on first activation.
     */
    private static function set_defaults(): void {
        $defaults = [
            'aimt_base_language'     => 'en',
            'aimt_enabled_languages' => [ 'en', 'sw', 'fr', 'es' ],
            'aimt_auto_translate'    => 'no',
            'aimt_fallback_generate' => 'no',
            'aimt_openai_model'      => 'gpt-4o-mini',
        ];

        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( $key ) ) {
                update_option( $key, $value );
            }
        }
    }
}
