<?php
/**
 * Template: Post Meta Box.
 *
 * @package AiMultilingualTranslator
 * @var \WP_Post $post
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$engine    = new AiMultilingualTranslator\TranslationEngine();
$enabled   = AiMultilingualTranslator\Languages::get_enabled();
$base_lang = get_option( 'aimt_base_language', 'en' );
$all_trans = $engine->get_all_translations( $post->ID );
?>

<div class="aimt-meta-box">
    <div class="aimt-meta-langs">
        <?php foreach ( $enabled as $code => $data ) :
            if ( $code === $base_lang ) continue;
            $done = isset( $all_trans[ $code ]['post_title'] );
        ?>
        <div class="aimt-meta-lang-row">
            <span class="aimt-flag"><?php echo esc_html( $data['flag'] ); ?></span>
            <span class="aimt-lang-name"><?php echo esc_html( $data['native'] ); ?></span>
            <span class="aimt-lang-status <?php echo $done ? 'aimt-lang-status--done' : 'aimt-lang-status--missing'; ?>">
                <?php echo $done ? '✓' : '—'; ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="aimt-meta-actions">
        <button
            type="button"
            class="button button-primary aimt-meta-translate"
            data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>"
            data-force="false">
            🌐 <?php esc_html_e( 'Translate Now', 'ai-multilingual-translator' ); ?>
        </button>

        <button
            type="button"
            class="button aimt-meta-translate"
            data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>"
            data-force="true">
            🔄 <?php esc_html_e( 'Re-translate All', 'ai-multilingual-translator' ); ?>
        </button>
    </div>

    <div class="aimt-meta-result"></div>

    <p class="description">
        <?php esc_html_e( 'Original content is never modified. Translations are stored separately.', 'ai-multilingual-translator' ); ?>
    </p>
</div>
