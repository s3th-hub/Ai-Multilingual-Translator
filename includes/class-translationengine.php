<?php
/**
 * Translation Engine: OpenAI integration + DB persistence.
 *
 * @package AiMultilingualTranslator
 */

declare(strict_types=1);

namespace AiMultilingualTranslator;

/**
 * Class TranslationEngine
 */
class TranslationEngine {

    /** Fields we translate for each post. */
    private const TRANSLATABLE_FIELDS = [ 'post_title', 'post_content', 'post_excerpt', 'post_name' ];

    /**
     * Translate all enabled languages for a given post.
     *
     * @param int $post_id
     * @param bool $force  Overwrite existing translations.
     * @return array{lang: string, status: string}[]
     */
    public function translate_post( int $post_id, bool $force = false ): array {
        $post = get_post( $post_id );
        if ( ! $post || 'publish' !== $post->post_status ) {
            return [];
        }

        $base_lang = get_option( 'aimt_base_language', 'en' );
        $enabled   = Languages::get_enabled();
        $results   = [];

        foreach ( $enabled as $code => $lang_data ) {
            if ( $code === $base_lang ) {
                continue; // Never translate into the source language.
            }

            $results[] = $this->translate_post_to_lang( $post, $code, $lang_data['name'], $force );
        }

        return $results;
    }

    /**
     * Translate a single post into one language.
     *
     * @param \WP_Post $post
     * @param string   $lang_code
     * @param string   $lang_name  Human-readable name for the prompt.
     * @param bool     $force
     * @return array{lang: string, status: string}
     */
    public function translate_post_to_lang( \WP_Post $post, string $lang_code, string $lang_name, bool $force = false ): array {
        $api_key = $this->get_api_key();
        if ( empty( $api_key ) ) {
            return [ 'lang' => $lang_code, 'status' => 'no_api_key' ];
        }

        $fields_to_translate = [];

        foreach ( self::TRANSLATABLE_FIELDS as $field ) {
            if ( ! $force && $this->translation_exists( $post->ID, $lang_code, $field ) ) {
                continue;
            }
            $value = $post->$field ?? '';
            if ( ! empty( trim( $value ) ) ) {
                $fields_to_translate[ $field ] = $value;
            }
        }

        if ( empty( $fields_to_translate ) ) {
            return [ 'lang' => $lang_code, 'status' => 'already_translated' ];
        }

        $translated = $this->call_openai( $fields_to_translate, $lang_name, $lang_code );

        if ( is_wp_error( $translated ) ) {
            return [ 'lang' => $lang_code, 'status' => 'error: ' . $translated->get_error_message() ];
        }

        foreach ( $translated as $field => $value ) {
            // Slug gets extra sanitization.
            if ( 'post_name' === $field ) {
                $value = $this->slugify( $value );
            }
            $this->save_translation( $post->ID, $lang_code, $field, $value );
        }

        return [ 'lang' => $lang_code, 'status' => 'ok' ];
    }

    /**
     * Call the OpenAI Chat Completions API.
     *
     * @param array<string, string> $fields
     * @param string                $lang_name
     * @param string                $lang_code
     * @return array<string, string>|\WP_Error
     */
    private function call_openai( array $fields, string $lang_name, string $lang_code ) {
        $model = sanitize_text_field( get_option( 'aimt_openai_model', 'gpt-4o-mini' ) );

        // Build a JSON-structured prompt so we can parse the response reliably.
        $input_json = wp_json_encode( $fields, JSON_UNESCAPED_UNICODE );

        $system_prompt = "You are a professional multilingual translator. You translate WordPress post content accurately and naturally into the target language. Preserve all HTML tags exactly as they appear. For the 'post_name' field, return a URL-friendly slug in the target language (lowercase, hyphens only, no special characters). Return ONLY a valid JSON object with the same keys as the input, with translated values. No explanations, no markdown fences.";

        $user_prompt = "Translate the following WordPress post fields into {$lang_name} ({$lang_code}). Return only a JSON object with the same keys.\n\nInput:\n{$input_json}";

        $body = wp_json_encode( [
            'model'    => $model,
            'messages' => [
                [ 'role' => 'system', 'content' => $system_prompt ],
                [ 'role' => 'user',   'content' => $user_prompt ],
            ],
            'temperature'     => 0.3,
            'max_tokens'      => 4096,
            'response_format' => [ 'type' => 'json_object' ],
        ] );

        $response = wp_remote_post(
            'https://api.openai.com/v1/chat/completions',
            [
                'timeout' => 60,
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $this->get_api_key(),
                ],
                'body'    => $body,
            ]
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== (int) $code ) {
            $body_raw = wp_remote_retrieve_body( $response );
            $err_data = json_decode( $body_raw, true );
            $message  = $err_data['error']['message'] ?? "HTTP {$code}";
            return new \WP_Error( 'openai_error', $message );
        }

        $body_raw = wp_remote_retrieve_body( $response );
        $data     = json_decode( $body_raw, true );
        $content  = $data['choices'][0]['message']['content'] ?? '';
        $parsed   = json_decode( $content, true );

        if ( ! is_array( $parsed ) ) {
            return new \WP_Error( 'parse_error', 'Could not parse OpenAI JSON response.' );
        }

        // Sanitize each translated field.
        $sanitized = [];
        foreach ( $parsed as $key => $val ) {
            $key = sanitize_key( $key );
            // Allow HTML in content fields; sanitize others.
            if ( 'post_content' === $key ) {
                $sanitized[ $key ] = wp_kses_post( (string) $val );
            } else {
                $sanitized[ $key ] = sanitize_text_field( (string) $val );
            }
        }

        return $sanitized;
    }

    /**
     * Save a translated field to wp_ai_translations.
     */
    public function save_translation( int $post_id, string $lang_code, string $field, string $value ): void {
        global $wpdb;

        $table = $wpdb->prefix . AIMT_TABLE_NAME;

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $wpdb->query(
            $wpdb->prepare(
                // ON DUPLICATE KEY UPDATE uses the UNIQUE KEY (post_id, lang_code, field).
                "INSERT INTO `{$table}` (post_id, lang_code, field, translated)
                 VALUES (%d, %s, %s, %s)
                 ON DUPLICATE KEY UPDATE translated = VALUES(translated), updated_at = NOW()",
                $post_id,
                $lang_code,
                $field,
                $value
            )
        );
    }

    /**
     * Fetch a translation from the DB.
     *
     * @return string|null
     */
    public function get_translation( int $post_id, string $lang_code, string $field ): ?string {
        global $wpdb;

        $table = $wpdb->prefix . AIMT_TABLE_NAME;

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $wpdb->get_var(
            $wpdb->prepare(
                "SELECT translated FROM `{$table}` WHERE post_id = %d AND lang_code = %s AND field = %s LIMIT 1",
                $post_id,
                $lang_code,
                $field
            )
        );
    }

    /**
     * Check if a translation already exists in the DB.
     */
    public function translation_exists( int $post_id, string $lang_code, string $field ): bool {
        return null !== $this->get_translation( $post_id, $lang_code, $field );
    }

    /**
     * Hook: auto-translate on save_post.
     *
     * @param int      $post_id
     * @param \WP_Post $post
     */
    public function auto_translate_post( int $post_id, \WP_Post $post ): void {
        // Bail on autosave, revisions, or non-public post types.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( wp_is_post_revision( $post_id ) ) {
            return;
        }
        $translatable_types = apply_filters(
            'aimt_translatable_post_types',
            [ 'post', 'page' ]
        );
        if ( ! in_array( $post->post_type, $translatable_types, true ) ) {
            return;
        }

        // Run in the background to avoid blocking the save request.
        wp_schedule_single_event( time() + 5, 'aimt_background_translate', [ $post_id ] );
    }

    /**
     * Convert any string into a URL-safe slug.
     */
    private function slugify( string $text ): string {
        // Use WP's sanitize_title which handles unicode via remove_accents.
        $slug = sanitize_title( $text );
        // Fallback: strip anything non-alphanumeric.
        if ( empty( $slug ) ) {
            $slug = preg_replace( '/[^a-z0-9]+/', '-', strtolower( $text ) );
            $slug = trim( $slug, '-' );
        }
        return $slug ?: 'translated-post';
    }

    /**
     * Retrieve the OpenAI API key from options.
     */
    private function get_api_key(): string {
        return (string) get_option( 'aimt_openai_api_key', '' );
    }

    /**
     * Delete all translations for a post.
     */
    public function delete_post_translations( int $post_id ): void {
        global $wpdb;
        $table = $wpdb->prefix . AIMT_TABLE_NAME;
        $wpdb->delete( $table, [ 'post_id' => $post_id ], [ '%d' ] );
    }

    /**
     * Get all translations for a post grouped by language.
     *
     * @return array<string, array<string, string>>
     */
    public function get_all_translations( int $post_id ): array {
        global $wpdb;
        $table = $wpdb->prefix . AIMT_TABLE_NAME;

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT lang_code, field, translated FROM `{$table}` WHERE post_id = %d",
                $post_id
            ),
            ARRAY_A
        );

        $grouped = [];
        foreach ( (array) $rows as $row ) {
            $grouped[ $row['lang_code'] ][ $row['field'] ] = $row['translated'];
        }

        return $grouped;
    }
}
