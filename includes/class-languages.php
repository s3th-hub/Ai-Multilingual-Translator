<?php
/**
 * Supported language definitions.
 *
 * @package AiMultilingualTranslator
 */

declare(strict_types=1);

namespace AiMultilingualTranslator;

/**
 * Class Languages
 */
final class Languages {

    /**
     * Core languages bundled with the plugin.
     * Admin can add extra codes via settings.
     *
     * @return array<string, array{name: string, native: string, flag: string, rtl: bool}>
     */
    public static function get_all(): array {
        $core = [
            'en' => [ 'name' => 'English',    'native' => 'English',     'flag' => '🇬🇧', 'rtl' => false ],
            'sw' => [ 'name' => 'Kiswahili',  'native' => 'Kiswahili',   'flag' => '🇰🇪', 'rtl' => false ],
            'fr' => [ 'name' => 'French',     'native' => 'Français',    'flag' => '🇫🇷', 'rtl' => false ],
            'es' => [ 'name' => 'Spanish',    'native' => 'Español',     'flag' => '🇪🇸', 'rtl' => false ],
            'pt' => [ 'name' => 'Portuguese', 'native' => 'Português',   'flag' => '🇧🇷', 'rtl' => false ],
            'ar' => [ 'name' => 'Arabic',     'native' => 'العربية',     'flag' => '🇸🇦', 'rtl' => true  ],
            'zh' => [ 'name' => 'Chinese',    'native' => '中文',         'flag' => '🇨🇳', 'rtl' => false ],
            'de' => [ 'name' => 'German',     'native' => 'Deutsch',     'flag' => '🇩🇪', 'rtl' => false ],
            'it' => [ 'name' => 'Italian',    'native' => 'Italiano',    'flag' => '🇮🇹', 'rtl' => false ],
            'ja' => [ 'name' => 'Japanese',   'native' => '日本語',       'flag' => '🇯🇵', 'rtl' => false ],
            'ko' => [ 'name' => 'Korean',     'native' => '한국어',       'flag' => '🇰🇷', 'rtl' => false ],
            'hi' => [ 'name' => 'Hindi',      'native' => 'हिंदी',        'flag' => '🇮🇳', 'rtl' => false ],
            'ru' => [ 'name' => 'Russian',    'native' => 'Русский',     'flag' => '🇷🇺', 'rtl' => false ],
            'tr' => [ 'name' => 'Turkish',    'native' => 'Türkçe',      'flag' => '🇹🇷', 'rtl' => false ],
        ];

        // Merge in any custom languages the admin added.
        $custom = get_option( 'aimt_custom_languages', [] );
        if ( is_array( $custom ) ) {
            foreach ( $custom as $code => $label ) {
                $code = sanitize_key( $code );
                if ( $code && ! isset( $core[ $code ] ) ) {
                    $core[ $code ] = [
                        'name'   => sanitize_text_field( $label ),
                        'native' => sanitize_text_field( $label ),
                        'flag'   => '🌐',
                        'rtl'    => false,
                    ];
                }
            }
        }

        return $core;
    }

    /**
     * Get only the languages enabled by the admin.
     *
     * @return array<string, array{name: string, native: string, flag: string, rtl: bool}>
     */
    public static function get_enabled(): array {
        $enabled = (array) get_option( 'aimt_enabled_languages', [ 'en', 'sw' ] );
        $all     = self::get_all();
        $out     = [];

        foreach ( $enabled as $code ) {
            $code = sanitize_key( $code );
            if ( isset( $all[ $code ] ) ) {
                $out[ $code ] = $all[ $code ];
            }
        }

        return $out;
    }

    /**
     * Return a language's display name.
     */
    public static function get_name( string $code ): string {
        $all = self::get_all();
        return $all[ $code ]['native'] ?? strtoupper( $code );
    }

    /**
     * Is $code RTL?
     */
    public static function is_rtl( string $code ): bool {
        $all = self::get_all();
        return $all[ $code ]['rtl'] ?? false;
    }
}
