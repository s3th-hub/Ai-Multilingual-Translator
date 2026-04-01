<?php
/**
 * Admin settings page.
 *
 * @package AiMultilingualTranslator\Admin
 */

declare(strict_types=1);

namespace AiMultilingualTranslator\Admin;

use AiMultilingualTranslator\Languages;

/**
 * Class Settings
 */
class Settings {

    /**
     * Register hooks.
     */
    public function init(): void {
        add_action( 'admin_menu', [ $this, 'add_menu' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'add_meta_boxes', [ $this, 'add_post_meta_box' ] );
        add_action( 'admin_notices', [ $this, 'maybe_show_rewrite_notice' ] );
    }

    /**
     * Add top-level admin menu page.
     */
    public function add_menu(): void {
        add_menu_page(
            __( 'AI Translator', 'ai-multilingual-translator' ),
            __( 'AI Translator', 'ai-multilingual-translator' ),
            'manage_options',
            'aimt-settings',
            [ $this, 'render_settings_page' ],
            'dashicons-translation',
            56
        );

        add_submenu_page(
            'aimt-settings',
            __( 'Settings', 'ai-multilingual-translator' ),
            __( 'Settings', 'ai-multilingual-translator' ),
            'manage_options',
            'aimt-settings',
            [ $this, 'render_settings_page' ]
        );

        add_submenu_page(
            'aimt-settings',
            __( 'Translation Status', 'ai-multilingual-translator' ),
            __( 'Translation Status', 'ai-multilingual-translator' ),
            'manage_options',
            'aimt-status',
            [ $this, 'render_status_page' ]
        );
    }

    /**
     * Register all settings using the WP Settings API.
     */
    public function register_settings(): void {
        // General.
        register_setting( 'aimt_options', 'aimt_openai_api_key', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '',
        ] );

        register_setting( 'aimt_options', 'aimt_openai_model', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'gpt-4o-mini',
        ] );

        register_setting( 'aimt_options', 'aimt_base_language', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_key',
            'default'           => 'en',
        ] );

        register_setting( 'aimt_options', 'aimt_enabled_languages', [
            'type'              => 'array',
            'sanitize_callback' => [ $this, 'sanitize_lang_array' ],
            'default'           => [ 'en', 'sw' ],
        ] );

        register_setting( 'aimt_options', 'aimt_auto_translate', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'no',
        ] );

        register_setting( 'aimt_options', 'aimt_fallback_generate', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'no',
        ] );

        register_setting( 'aimt_options', 'aimt_custom_languages', [
            'type'              => 'array',
            'sanitize_callback' => [ $this, 'sanitize_custom_langs' ],
            'default'           => [],
        ] );

        // Sections.
        add_settings_section( 'aimt_api', __( 'OpenAI API', 'ai-multilingual-translator' ), '__return_false', 'aimt-settings' );
        add_settings_section( 'aimt_lang', __( 'Language Configuration', 'ai-multilingual-translator' ), '__return_false', 'aimt-settings' );
        add_settings_section( 'aimt_behavior', __( 'Behavior', 'ai-multilingual-translator' ), '__return_false', 'aimt-settings' );

        // Fields.
        add_settings_field( 'aimt_openai_api_key', __( 'OpenAI API Key', 'ai-multilingual-translator' ), [ $this, 'field_api_key' ], 'aimt-settings', 'aimt_api' );
        add_settings_field( 'aimt_openai_model', __( 'Model', 'ai-multilingual-translator' ), [ $this, 'field_model' ], 'aimt-settings', 'aimt_api' );
        add_settings_field( 'aimt_base_language', __( 'Base Language', 'ai-multilingual-translator' ), [ $this, 'field_base_lang' ], 'aimt-settings', 'aimt_lang' );
        add_settings_field( 'aimt_enabled_languages', __( 'Translate Into', 'ai-multilingual-translator' ), [ $this, 'field_enabled_langs' ], 'aimt-settings', 'aimt_lang' );
        add_settings_field( 'aimt_custom_languages', __( 'Custom Languages', 'ai-multilingual-translator' ), [ $this, 'field_custom_langs' ], 'aimt-settings', 'aimt_lang' );
        add_settings_field( 'aimt_auto_translate', __( 'Auto-translate on Publish', 'ai-multilingual-translator' ), [ $this, 'field_auto_translate' ], 'aimt-settings', 'aimt_behavior' );
        add_settings_field( 'aimt_fallback_generate', __( 'Generate on Missing Translation', 'ai-multilingual-translator' ), [ $this, 'field_fallback' ], 'aimt-settings', 'aimt_behavior' );
    }

    // ── Field renderers ─────────────────────────────────────────────────────

    public function field_api_key(): void {
        $val = get_option( 'aimt_openai_api_key', '' );
        printf(
            '<input type="password" class="regular-text" name="aimt_openai_api_key" id="aimt_openai_api_key" value="%s" autocomplete="new-password">
             <p class="description">%s <a href="https://platform.openai.com/api-keys" target="_blank">%s</a></p>',
            esc_attr( $val ),
            esc_html__( 'Get your key from', 'ai-multilingual-translator' ),
            esc_html__( 'OpenAI Dashboard →', 'ai-multilingual-translator' )
        );
    }

    public function field_model(): void {
        $val    = get_option( 'aimt_openai_model', 'gpt-4o-mini' );
        $models = [ 'gpt-4o-mini', 'gpt-4o', 'gpt-4-turbo', 'gpt-3.5-turbo' ];
        echo '<select name="aimt_openai_model" id="aimt_openai_model">';
        foreach ( $models as $model ) {
            printf( '<option value="%s"%s>%s</option>', esc_attr( $model ), selected( $val, $model, false ), esc_html( $model ) );
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__( 'gpt-4o-mini is cost-effective for bulk translations.', 'ai-multilingual-translator' ) . '</p>';
    }

    public function field_base_lang(): void {
        $val  = get_option( 'aimt_base_language', 'en' );
        $all  = Languages::get_all();
        echo '<select name="aimt_base_language" id="aimt_base_language">';
        foreach ( $all as $code => $data ) {
            printf( '<option value="%s"%s>%s (%s)</option>', esc_attr( $code ), selected( $val, $code, false ), esc_html( $data['name'] ), esc_html( $code ) );
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__( 'The language your original content is written in. This will never be overwritten.', 'ai-multilingual-translator' ) . '</p>';
    }

    public function field_enabled_langs(): void {
        $enabled = (array) get_option( 'aimt_enabled_languages', [ 'en', 'sw' ] );
        $all     = Languages::get_all();
        echo '<div class="aimt-lang-checkboxes">';
        foreach ( $all as $code => $data ) {
            printf(
                '<label class="aimt-lang-label"><input type="checkbox" name="aimt_enabled_languages[]" value="%s"%s> <span class="aimt-flag">%s</span> %s <code>(%s)</code></label>',
                esc_attr( $code ),
                checked( in_array( $code, $enabled, true ), true, false ),
                esc_html( $data['flag'] ),
                esc_html( $data['name'] ),
                esc_html( $code )
            );
        }
        echo '</div>';
        echo '<p class="description">' . esc_html__( 'Select all languages you want the site translated into.', 'ai-multilingual-translator' ) . '</p>';
    }

    public function field_custom_langs(): void {
        $custom = (array) get_option( 'aimt_custom_languages', [] );
        echo '<div id="aimt-custom-langs">';
        foreach ( $custom as $code => $name ) {
            printf(
                '<div class="aimt-custom-lang-row"><input type="text" name="aimt_custom_languages[%s]" placeholder="Code (e.g. yo)" value="%s" class="small-text"> <input type="text" name="aimt_custom_lang_names[%s]" placeholder="Name (e.g. Yoruba)" value="%s" class="regular-text"><button type="button" class="button aimt-remove-custom-lang">✕</button></div>',
                esc_attr( $code ), esc_attr( $code ), esc_attr( $code ), esc_attr( $name )
            );
        }
        echo '</div>';
        echo '<button type="button" class="button" id="aimt-add-custom-lang">' . esc_html__( '+ Add Language', 'ai-multilingual-translator' ) . '</button>';
        echo '<p class="description">' . esc_html__( 'Add language codes not listed above. OpenAI must support the language.', 'ai-multilingual-translator' ) . '</p>';
    }

    public function field_auto_translate(): void {
        $val = get_option( 'aimt_auto_translate', 'no' );
        printf(
            '<label><input type="checkbox" name="aimt_auto_translate" value="yes"%s> %s</label>',
            checked( $val, 'yes', false ),
            esc_html__( 'Automatically queue translation when a post is published or updated', 'ai-multilingual-translator' )
        );
    }

    public function field_fallback(): void {
        $val = get_option( 'aimt_fallback_generate', 'no' );
        printf(
            '<label><input type="checkbox" name="aimt_fallback_generate" value="yes"%s> %s</label>',
            checked( $val, 'yes', false ),
            esc_html__( 'Auto-generate missing translation when a visitor visits an untranslated language URL', 'ai-multilingual-translator' )
        );
        echo '<p class="description">' . esc_html__( 'Uses background scheduling — visitor sees the original content on first visit, translated on subsequent visits.', 'ai-multilingual-translator' ) . '</p>';
    }

    // ── Page renderers ───────────────────────────────────────────────────────

    public function render_settings_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        include AIMT_PLUGIN_DIR . 'templates/admin-settings.php';
    }

    public function render_status_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        include AIMT_PLUGIN_DIR . 'templates/admin-status.php';
    }

    /**
     * Meta box for individual post/page translate action.
     */
    public function add_post_meta_box(): void {
        $types = apply_filters( 'aimt_translatable_post_types', [ 'post', 'page' ] );
        foreach ( $types as $type ) {
            add_meta_box(
                'aimt-translate-box',
                __( '🌐 AI Translations', 'ai-multilingual-translator' ),
                [ $this, 'render_meta_box' ],
                $type,
                'side',
                'default'
            );
        }
    }

    /**
     * Render the per-post translation meta box.
     *
     * @param \WP_Post $post
     */
    public function render_meta_box( \WP_Post $post ): void {
        include AIMT_PLUGIN_DIR . 'templates/post-meta-box.php';
    }

    /**
     * Notice to flush rewrite rules if needed.
     */
    public function maybe_show_rewrite_notice(): void {
        if ( get_transient( 'aimt_flush_notice' ) ) {
            echo '<div class="notice notice-warning is-dismissible"><p>'
                . esc_html__( 'AI Translator: Settings saved. Please go to Settings → Permalinks and click "Save Changes" to activate language URL routing.', 'ai-multilingual-translator' )
                . '</p></div>';
            delete_transient( 'aimt_flush_notice' );
        }
    }

    // ── Sanitizers ──────────────────────────────────────────────────────────

    /**
     * @param mixed $input
     * @return string[]
     */
    public function sanitize_lang_array( $input ): array {
        if ( ! is_array( $input ) ) {
            return [];
        }
        return array_map( 'sanitize_key', $input );
    }

    /**
     * @param mixed $input
     * @return array<string, string>
     */
    public function sanitize_custom_langs( $input ): array {
        if ( ! is_array( $input ) ) {
            return [];
        }
        $out = [];
        foreach ( $input as $code => $name ) {
            $code = sanitize_key( $code );
            $name = sanitize_text_field( $name );
            if ( $code && $name ) {
                $out[ $code ] = $name;
            }
        }
        return $out;
    }
}
