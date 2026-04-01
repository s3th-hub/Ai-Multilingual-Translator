<?php
/**
 * Language Switcher: shortcode [ai_language_switcher] + sidebar widget.
 *
 * @package AiMultilingualTranslator
 */

declare(strict_types=1);

namespace AiMultilingualTranslator;

/**
 * Class LanguageSwitcher
 */
class LanguageSwitcher {

    /**
     * Register shortcode and widget.
     */
    public function init(): void {
        add_shortcode( 'ai_language_switcher', [ $this, 'render_shortcode' ] );
        add_action( 'widgets_init', [ $this, 'register_widget' ] );

        // Also expose it in the block editor via a simple server-side block.
        add_action( 'init', [ $this, 'maybe_register_block' ] );
    }

    /**
     * Shortcode handler.
     *
     * Usage: [ai_language_switcher style="dropdown|flags|buttons" show_flags="true"]
     *
     * @param array<string, string> $atts
     * @return string
     */
    public function render_shortcode( array $atts ): string {
        $atts = shortcode_atts(
            [
                'style'      => 'dropdown',  // dropdown | flags | buttons
                'show_flags' => 'true',
                'show_names' => 'true',
            ],
            $atts,
            'ai_language_switcher'
        );

        return $this->render(
            sanitize_text_field( $atts['style'] ),
            'true' === $atts['show_flags'],
            'true' === $atts['show_names']
        );
    }

    /**
     * Build the switcher HTML.
     *
     * @param string $style
     * @param bool   $show_flags
     * @param bool   $show_names
     * @return string
     */
    public function render( string $style = 'dropdown', bool $show_flags = true, bool $show_names = true ): string {
        $enabled      = Languages::get_enabled();
        $current_lang = Router::get_current_language();
        $post_id      = get_the_ID() ?: 0;

        if ( empty( $enabled ) ) {
            return '';
        }

        ob_start();
        include AIMT_PLUGIN_DIR . 'templates/language-switcher.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Register the widget.
     */
    public function register_widget(): void {
        register_widget( __NAMESPACE__ . '\\LanguageSwitcherWidget' );
    }

    /**
     * Register a server-side Gutenberg block (optional, graceful fallback).
     */
    public function maybe_register_block(): void {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        register_block_type(
            'aimt/language-switcher',
            [
                'render_callback' => [ $this, 'render_shortcode' ],
                'attributes'      => [
                    'style'      => [ 'type' => 'string', 'default' => 'dropdown' ],
                    'show_flags' => [ 'type' => 'string', 'default' => 'true' ],
                    'show_names' => [ 'type' => 'string', 'default' => 'true' ],
                ],
            ]
        );
    }
}

/**
 * Widget class for the sidebar.
 */
class LanguageSwitcherWidget extends \WP_Widget {

    public function __construct() {
        parent::__construct(
            'aimt_language_switcher',
            __( 'AI Language Switcher', 'ai-multilingual-translator' ),
            [ 'description' => __( 'Lets visitors switch the site language.', 'ai-multilingual-translator' ) ]
        );
    }

    /**
     * @param array<string, string> $args
     * @param array<string, string> $instance
     */
    public function widget( $args, $instance ): void {
        echo wp_kses_post( $args['before_widget'] );

        if ( ! empty( $instance['title'] ) ) {
            echo wp_kses_post( $args['before_title'] )
                . esc_html( apply_filters( 'widget_title', $instance['title'] ) )
                . wp_kses_post( $args['after_title'] );
        }

        $switcher = new LanguageSwitcher();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $switcher->render(
            $instance['style'] ?? 'dropdown',
            ! empty( $instance['show_flags'] ),
            ! empty( $instance['show_names'] )
        );

        echo wp_kses_post( $args['after_widget'] );
    }

    /**
     * @param array<string, string> $instance
     * @return string
     */
    public function form( $instance ): string {
        $title      = $instance['title'] ?? '';
        $style      = $instance['style'] ?? 'dropdown';
        $show_flags = ! empty( $instance['show_flags'] );
        $show_names = ! empty( $instance['show_names'] );

        printf(
            '<p><label for="%s">%s</label><input class="widefat" id="%s" name="%s" type="text" value="%s"></p>',
            esc_attr( $this->get_field_id( 'title' ) ),
            esc_html__( 'Title:', 'ai-multilingual-translator' ),
            esc_attr( $this->get_field_id( 'title' ) ),
            esc_attr( $this->get_field_name( 'title' ) ),
            esc_attr( $title )
        );

        $styles = [ 'dropdown' => 'Dropdown', 'flags' => 'Flags Only', 'buttons' => 'Buttons' ];
        echo '<p><label>' . esc_html__( 'Style:', 'ai-multilingual-translator' ) . '<select name="' . esc_attr( $this->get_field_name( 'style' ) ) . '" class="widefat">';
        foreach ( $styles as $val => $label ) {
            printf( '<option value="%s"%s>%s</option>', esc_attr( $val ), selected( $style, $val, false ), esc_html( $label ) );
        }
        echo '</select></label></p>';

        printf(
            '<p><label><input type="checkbox" name="%s" value="1"%s> %s</label></p>',
            esc_attr( $this->get_field_name( 'show_flags' ) ),
            checked( $show_flags, true, false ),
            esc_html__( 'Show flag icons', 'ai-multilingual-translator' )
        );

        printf(
            '<p><label><input type="checkbox" name="%s" value="1"%s> %s</label></p>',
            esc_attr( $this->get_field_name( 'show_names' ) ),
            checked( $show_names, true, false ),
            esc_html__( 'Show language names', 'ai-multilingual-translator' )
        );

        return '';
    }

    /**
     * @param array<string, mixed> $new_instance
     * @param array<string, mixed> $old_instance
     * @return array<string, mixed>
     */
    public function update( $new_instance, $old_instance ): array {
        return [
            'title'      => sanitize_text_field( $new_instance['title'] ?? '' ),
            'style'      => sanitize_key( $new_instance['style'] ?? 'dropdown' ),
            'show_flags' => ! empty( $new_instance['show_flags'] ) ? 1 : 0,
            'show_names' => ! empty( $new_instance['show_names'] ) ? 1 : 0,
        ];
    }
}
