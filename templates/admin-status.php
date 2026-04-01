<?php
/**
 * Template: Translation Status Page.
 *
 * @package AiMultilingualTranslator
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

$enabled   = AiMultilingualTranslator\Languages::get_enabled();
$base_lang = get_option( 'aimt_base_language', 'en' );
$table     = $wpdb->prefix . AIMT_TABLE_NAME;

// Fetch posts with translation counts.
$posts = get_posts( [
    'post_type'      => apply_filters( 'aimt_translatable_post_types', [ 'post', 'page' ] ),
    'post_status'    => 'publish',
    'posts_per_page' => 50,
    'orderby'        => 'date',
    'order'          => 'DESC',
] );
?>
<div class="wrap aimt-wrap">

    <div class="aimt-header">
        <div class="aimt-header__logo">
            <span class="aimt-header__icon">📊</span>
            <div>
                <h1><?php esc_html_e( 'Translation Status', 'ai-multilingual-translator' ); ?></h1>
                <p class="aimt-header__sub"><?php esc_html_e( 'Monitor and manage translations for all your content.', 'ai-multilingual-translator' ); ?></p>
            </div>
        </div>
    </div>

    <div class="aimt-card">
        <div class="aimt-card__body">
            <table class="wp-list-table widefat fixed striped aimt-status-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Post / Page', 'ai-multilingual-translator' ); ?></th>
                        <?php foreach ( $enabled as $code => $data ) :
                            if ( $code === $base_lang ) continue; ?>
                            <th class="aimt-lang-col"><?php echo esc_html( $data['flag'] . ' ' . $data['name'] ); ?></th>
                        <?php endforeach; ?>
                        <th><?php esc_html_e( 'Actions', 'ai-multilingual-translator' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $posts as $post ) :
                        $engine = new AiMultilingualTranslator\TranslationEngine();
                        $all_t  = $engine->get_all_translations( $post->ID );
                    ?>
                    <tr>
                        <td>
                            <strong><a href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>"><?php echo esc_html( $post->post_title ?: '(no title)' ); ?></a></strong>
                            <span class="aimt-post-type"><?php echo esc_html( $post->post_type ); ?></span>
                        </td>
                        <?php foreach ( $enabled as $code => $data ) :
                            if ( $code === $base_lang ) continue;
                            $has_title = isset( $all_t[ $code ]['post_title'] );
                            $has_body  = isset( $all_t[ $code ]['post_content'] );
                        ?>
                        <td class="aimt-lang-col">
                            <?php if ( $has_title && $has_body ) : ?>
                                <span class="aimt-badge aimt-badge--done">✓ <?php esc_html_e( 'Done', 'ai-multilingual-translator' ); ?></span>
                            <?php elseif ( $has_title || $has_body ) : ?>
                                <span class="aimt-badge aimt-badge--partial">~ <?php esc_html_e( 'Partial', 'ai-multilingual-translator' ); ?></span>
                            <?php else : ?>
                                <span class="aimt-badge aimt-badge--missing">— <?php esc_html_e( 'Missing', 'ai-multilingual-translator' ); ?></span>
                            <?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                        <td>
                            <button
                                class="button button-small aimt-translate-btn"
                                data-post-id="<?php echo esc_attr( $post->ID ); ?>"
                                data-nonce="<?php echo esc_attr( wp_create_nonce( 'aimt_admin_nonce' ) ); ?>">
                                <?php esc_html_e( 'Translate', 'ai-multilingual-translator' ); ?>
                            </button>
                            <button
                                class="button button-small aimt-retranslate-btn"
                                data-post-id="<?php echo esc_attr( $post->ID ); ?>"
                                data-nonce="<?php echo esc_attr( wp_create_nonce( 'aimt_admin_nonce' ) ); ?>">
                                <?php esc_html_e( 'Re-translate', 'ai-multilingual-translator' ); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p class="description">
        <?php printf(
            /* translators: %s: link to all posts */
            esc_html__( 'Showing 50 most recent published posts/pages. %s for more.', 'ai-multilingual-translator' ),
            '<a href="' . esc_url( admin_url( 'edit.php' ) ) . '">' . esc_html__( 'Manage posts', 'ai-multilingual-translator' ) . '</a>'
        ); ?>
    </p>

</div>
