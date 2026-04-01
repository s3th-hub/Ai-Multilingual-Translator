<?php
/**
 * Plugin bootstrap / orchestrator.
 *
 * @package AiMultilingualTranslator
 */

declare(strict_types=1);

namespace AiMultilingualTranslator;

/**
 * Class Plugin
 */
final class Plugin {

    /** @var Admin\Settings */
    private Admin\Settings $settings;

    /** @var TranslationEngine */
    private TranslationEngine $engine;

    /** @var LanguageSwitcher */
    private LanguageSwitcher $switcher;

    /** @var Router */
    private Router $router;

    /** @var Ajax */
    private Ajax $ajax;

    /**
     * Wire up all modules.
     */
    public function init(): void {
        $this->settings = new Admin\Settings();
        $this->engine   = new TranslationEngine();
        $this->switcher = new LanguageSwitcher();
        $this->router   = new Router();
        $this->ajax     = new Ajax( $this->engine );

        $this->settings->init();
        $this->router->init();
        $this->switcher->init();
        $this->ajax->init();

        // Auto-translate on publish/update if enabled.
        if ( 'yes' === get_option( 'aimt_auto_translate', 'no' ) ) {
            add_action( 'save_post', [ $this->engine, 'auto_translate_post' ], 20, 2 );
        }

        // Enqueue assets.
        add_action( 'wp_enqueue_scripts', [ $this, 'frontend_assets' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'admin_assets' ] );

        // Load text domain.
        load_plugin_textdomain( 'ai-multilingual-translator', false, AIMT_PLUGIN_DIR . 'languages' );
    }

    /**
     * Frontend CSS + JS.
     */
    public function frontend_assets(): void {
        wp_enqueue_style(
            'aimt-frontend',
            AIMT_PLUGIN_URL . 'frontend/css/frontend.css',
            [],
            AIMT_VERSION
        );

        wp_enqueue_script(
            'aimt-frontend',
            AIMT_PLUGIN_URL . 'frontend/js/frontend.js',
            [ 'jquery' ],
            AIMT_VERSION,
            true
        );

        wp_localize_script( 'aimt-frontend', 'aimtFrontend', [
            'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
            'nonce'        => wp_create_nonce( 'aimt_frontend_nonce' ),
            'currentLang'  => Router::get_current_language(),
            'baseLang'     => get_option( 'aimt_base_language', 'en' ),
            'enabledLangs' => get_option( 'aimt_enabled_languages', [ 'en', 'sw' ] ),
        ] );
    }

    /**
     * Admin CSS + JS.
     */
    public function admin_assets( string $hook ): void {
        if ( ! in_array( $hook, [ 'toplevel_page_aimt-settings', 'post.php', 'post-new.php' ], true ) ) {
            return;
        }

        wp_enqueue_style(
            'aimt-admin',
            AIMT_PLUGIN_URL . 'admin/css/admin.css',
            [],
            AIMT_VERSION
        );

        wp_enqueue_script(
            'aimt-admin',
            AIMT_PLUGIN_URL . 'admin/js/admin.js',
            [ 'jquery' ],
            AIMT_VERSION,
            true
        );

        wp_localize_script( 'aimt-admin', 'aimtAdmin', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'aimt_admin_nonce' ),
            'i18n'    => [
                'translating'  => __( 'Translating…', 'ai-multilingual-translator' ),
                'done'         => __( 'Done! All translations updated.', 'ai-multilingual-translator' ),
                'error'        => __( 'Error during translation. Check API key.', 'ai-multilingual-translator' ),
                'confirm'      => __( 'Re-translate and overwrite existing translations?', 'ai-multilingual-translator' ),
            ],
        ] );
    }
}
