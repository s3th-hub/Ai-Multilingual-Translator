<?php
/**
 * AJAX handlers (admin + frontend).
 *
 * @package AiMultilingualTranslator
 */

declare(strict_types=1);

namespace AiMultilingualTranslator;

/**
 * Class Ajax
 */
class Ajax {

    /** @var TranslationEngine */
    private TranslationEngine $engine;

    /**
     * @param TranslationEngine $engine
     */
    public function __construct( TranslationEngine $engine ) {
        $this->engine = $engine;
    }

    /**
     * Register all AJAX actions.
     */
    public function init(): void {
        // Admin-only actions.
        add_action( 'wp_ajax_aimt_translate_post',    [ $this, 'handle_translate_post' ] );
        add_action( 'wp_ajax_aimt_delete_translations', [ $this, 'handle_delete_translations' ] );
        add_action( 'wp_ajax_aimt_get_status',        [ $this, 'handle_get_status' ] );

        // Frontend: switch language (sets cookie + returns translated URL).
        add_action( 'wp_ajax_aimt_switch_lang',        [ $this, 'handle_switch_lang' ] );
        add_action( 'wp_ajax_nopriv_aimt_switch_lang', [ $this, 'handle_switch_lang' ] );
    }

    /**
     * Admin: translate a post into all enabled languages.
     */
    public function handle_translate_post(): void {
        check_ajax_referer( 'aimt_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'ai-multilingual-translator' ) ], 403 );
        }

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        $force   = ! empty( $_POST['force'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['force'] ) );

        if ( ! $post_id ) {
            wp_send_json_error( [ 'message' => __( 'Invalid post ID.', 'ai-multilingual-translator' ) ] );
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( [ 'message' => __( 'You cannot edit this post.', 'ai-multilingual-translator' ) ], 403 );
        }

        $results = $this->engine->translate_post( $post_id, $force );

        wp_send_json_success( [
            'message' => __( 'Translation complete.', 'ai-multilingual-translator' ),
            'results' => $results,
        ] );
    }

    /**
     * Admin: delete all translations for a post.
     */
    public function handle_delete_translations(): void {
        check_ajax_referer( 'aimt_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'ai-multilingual-translator' ) ], 403 );
        }

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid post or permissions.', 'ai-multilingual-translator' ) ] );
        }

        $this->engine->delete_post_translations( $post_id );

        wp_send_json_success( [ 'message' => __( 'All translations deleted.', 'ai-multilingual-translator' ) ] );
    }

    /**
     * Admin: get translation status for a post.
     */
    public function handle_get_status(): void {
        check_ajax_referer( 'aimt_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( [], 403 );
        }

        $post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

        if ( ! $post_id ) {
            wp_send_json_error( [ 'message' => 'Invalid post ID' ] );
        }

        $translations = $this->engine->get_all_translations( $post_id );
        $enabled      = Languages::get_enabled();
        $base_lang    = get_option( 'aimt_base_language', 'en' );
        $status       = [];

        foreach ( $enabled as $code => $data ) {
            if ( $code === $base_lang ) {
                continue;
            }
            $status[ $code ] = [
                'name'       => $data['name'],
                'translated' => isset( $translations[ $code ]['post_title'] ),
                'fields'     => array_keys( $translations[ $code ] ?? [] ),
            ];
        }

        wp_send_json_success( [ 'status' => $status ] );
    }

    /**
     * Frontend: switch active language, return redirect URL.
     */
    public function handle_switch_lang(): void {
        check_ajax_referer( 'aimt_frontend_nonce', 'nonce' );

        $lang    = isset( $_POST['lang'] ) ? sanitize_key( $_POST['lang'] ) : '';
        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

        $enabled = array_keys( Languages::get_enabled() );

        if ( ! in_array( $lang, $enabled, true ) ) {
            wp_send_json_error( [ 'message' => 'Unsupported language.' ] );
        }

        // Build the URL for the target language.
        $url = $post_id
            ? Router::get_url_for_lang( $post_id, $lang )
            : home_url( '/' . $lang . '/' );

        wp_send_json_success( [
            'lang'     => $lang,
            'redirect' => esc_url_raw( $url ),
        ] );
    }
}
