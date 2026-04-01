<?php
/**
 * Router: language URL prefixes + content swap.
 *
 * @package AiMultilingualTranslator
 */

declare(strict_types=1);

namespace AiMultilingualTranslator;

/**
 * Class Router
 */
class Router {

    /** Query var used to pass detected language through WP rewrite. */
    private const QUERY_VAR = 'aimt_lang';

    /**
     * Wire up rewrite rules, query vars, and content filters.
     */
    public function init(): void {
        add_action( 'init', [ $this, 'add_rewrite_rules' ] );
        add_filter( 'query_vars', [ $this, 'add_query_var' ] );
        add_action( 'template_redirect', [ $this, 'maybe_redirect_to_translated' ] );

        // Swap content on the fly when a language prefix is active.
        add_filter( 'the_title',   [ $this, 'filter_title'   ], 10, 2 );
        add_filter( 'the_content', [ $this, 'filter_content' ] );
        add_filter( 'the_excerpt', [ $this, 'filter_excerpt' ] );

        // Add lang prefix to page links.
        add_filter( 'page_link',      [ $this, 'prefix_url' ] );
        add_filter( 'post_link',      [ $this, 'prefix_url' ] );
        add_filter( 'post_type_link', [ $this, 'prefix_url' ] );

        // Hook background translation event.
        add_action( 'aimt_background_translate', [ new TranslationEngine(), 'translate_post' ] );
    }

    /**
     * Add rewrite rules for every enabled language except base.
     * Pattern: /{lang_code}/{anything}  →  index.php?aimt_lang={lang_code}&pagename={anything}
     *          /{lang_code}/            →  index.php?aimt_lang={lang_code}&page_id={front_page}
     */
    public function add_rewrite_rules(): void {
        $base_lang = get_option( 'aimt_base_language', 'en' );
        $enabled   = Languages::get_enabled();

        foreach ( $enabled as $code => $data ) {
            if ( $code === $base_lang ) {
                continue;
            }

            $code_pattern = preg_quote( $code, '/' );

            // Match /{lang}/{slug}/
            add_rewrite_rule(
                '^' . $code_pattern . '/(.+)/?$',
                'index.php?' . self::QUERY_VAR . '=' . $code . '&pagename=$matches[1]',
                'top'
            );

            // Match /{lang}/ (front page in that language)
            add_rewrite_rule(
                '^' . $code_pattern . '/?$',
                'index.php?' . self::QUERY_VAR . '=' . $code . '&page_id=' . get_option( 'page_on_front', 0 ),
                'top'
            );
        }
    }

    /**
     * Register the custom query var so WP doesn't strip it.
     *
     * @param string[] $vars
     * @return string[]
     */
    public function add_query_var( array $vars ): array {
        $vars[] = self::QUERY_VAR;
        return $vars;
    }

    /**
     * Detect the active language for the current request.
     * Checks (in order): query var → cookie → browser Accept-Language → base.
     */
    public static function get_current_language(): string {
        // 1. Rewrite query var.
        $from_qv = get_query_var( self::QUERY_VAR );
        if ( $from_qv ) {
            return sanitize_key( $from_qv );
        }

        // 2. Cookie set by the JS switcher.
        if ( isset( $_COOKIE['aimt_lang'] ) ) {
            return sanitize_key( $_COOKIE['aimt_lang'] );
        }

        // 3. Browser Accept-Language header (first segment).
        if ( ! empty( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
            $accept  = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) );
            $primary = strtolower( substr( $accept, 0, 2 ) );
            $enabled = array_keys( Languages::get_enabled() );
            if ( in_array( $primary, $enabled, true ) ) {
                return $primary;
            }
        }

        // 4. Fall back to base language.
        return (string) get_option( 'aimt_base_language', 'en' );
    }

    /**
     * If user lands on a translated URL and we have a translation, serve it.
     * Otherwise, optionally trigger auto-generation.
     */
    public function maybe_redirect_to_translated(): void {
        $lang = self::get_current_language();
        $base = get_option( 'aimt_base_language', 'en' );

        if ( $lang === $base ) {
            return; // Nothing to do for the base language.
        }

        // Only act on singular posts/pages.
        if ( ! is_singular() ) {
            return;
        }

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return;
        }

        $engine = new TranslationEngine();

        // Check if title translation exists as a proxy for "is translated".
        if ( ! $engine->translation_exists( $post_id, $lang, 'post_title' ) ) {
            if ( 'yes' === get_option( 'aimt_fallback_generate', 'no' ) ) {
                // Kick off translation and let the page load (content will be base lang this time).
                wp_schedule_single_event( time(), 'aimt_background_translate', [ $post_id ] );
            }
        }
    }

    /**
     * Filter: swap post title with translation.
     *
     * @param string $title
     * @param int    $post_id
     * @return string
     */
    public function filter_title( string $title, int $post_id ): string {
        $lang = self::get_current_language();
        $base = get_option( 'aimt_base_language', 'en' );

        if ( $lang === $base || ! $post_id ) {
            return $title;
        }

        $engine      = new TranslationEngine();
        $translated  = $engine->get_translation( $post_id, $lang, 'post_title' );

        return $translated ?? $title;
    }

    /**
     * Filter: swap post content.
     */
    public function filter_content( string $content ): string {
        $lang = self::get_current_language();
        $base = get_option( 'aimt_base_language', 'en' );

        if ( $lang === $base ) {
            return $content;
        }

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return $content;
        }

        $engine     = new TranslationEngine();
        $translated = $engine->get_translation( $post_id, $lang, 'post_content' );

        // Add RTL wrapper if needed.
        if ( null !== $translated && Languages::is_rtl( $lang ) ) {
            $translated = '<div dir="rtl" lang="' . esc_attr( $lang ) . '">' . $translated . '</div>';
        }

        return $translated ?? $content;
    }

    /**
     * Filter: swap post excerpt.
     */
    public function filter_excerpt( string $excerpt ): string {
        $lang = self::get_current_language();
        $base = get_option( 'aimt_base_language', 'en' );

        if ( $lang === $base ) {
            return $excerpt;
        }

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return $excerpt;
        }

        $engine     = new TranslationEngine();
        $translated = $engine->get_translation( $post_id, $lang, 'post_excerpt' );

        return $translated ?? $excerpt;
    }

    /**
     * Add language prefix to internal URLs.
     *
     * @param string $url
     * @return string
     */
    public function prefix_url( string $url ): string {
        $lang = self::get_current_language();
        $base = get_option( 'aimt_base_language', 'en' );

        if ( $lang === $base ) {
            return $url;
        }

        $home = trailingslashit( home_url() );

        // Avoid double-prefixing.
        $enabled = array_keys( Languages::get_enabled() );
        foreach ( $enabled as $code ) {
            if ( strpos( $url, $home . $code . '/' ) === 0 ) {
                return $url;
            }
        }

        // Replace home URL with home URL + lang prefix.
        if ( strpos( $url, $home ) === 0 ) {
            $path = substr( $url, strlen( $home ) );
            return $home . $lang . '/' . $path;
        }

        return $url;
    }

    /**
     * Generate a language-prefixed URL for a given post & language.
     */
    public static function get_url_for_lang( int $post_id, string $lang_code ): string {
        $base = get_option( 'aimt_base_language', 'en' );
        $url  = get_permalink( $post_id );

        if ( $lang_code === $base ) {
            return $url;
        }

        $home = trailingslashit( home_url() );

        // Get translated slug if available.
        $engine = new TranslationEngine();
        $slug   = $engine->get_translation( $post_id, $lang_code, 'post_name' );
        if ( ! $slug ) {
            // Fall back to original slug prefixed.
            $post = get_post( $post_id );
            $slug = $post ? $post->post_name : '';
        }

        return $home . $lang_code . '/' . $slug . '/';
    }
}
