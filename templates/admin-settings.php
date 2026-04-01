<?php
/**
 * Template: Admin Settings Page.
 *
 * @package AiMultilingualTranslator
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap aimt-wrap">

    <div class="aimt-header">
        <div class="aimt-header__logo">
            <span class="aimt-header__icon">🌐</span>
            <div>
                <h1><?php esc_html_e( 'AI Multilingual Translator', 'ai-multilingual-translator' ); ?></h1>
                <p class="aimt-header__sub"><?php esc_html_e( 'Powered by OpenAI — automatic translation for every language your audience speaks.', 'ai-multilingual-translator' ); ?></p>
            </div>
        </div>
        <div class="aimt-header__badge">v<?php echo esc_html( AIMT_VERSION ); ?></div>
    </div>

    <?php settings_errors( 'aimt_options' ); ?>

    <div class="aimt-layout">

        <!-- Main settings column -->
        <div class="aimt-main">
            <form method="post" action="options.php" id="aimt-settings-form">
                <?php settings_fields( 'aimt_options' ); ?>

                <!-- API Card -->
                <div class="aimt-card">
                    <div class="aimt-card__header">
                        <span class="aimt-card__icon">🔑</span>
                        <h2><?php esc_html_e( 'OpenAI API', 'ai-multilingual-translator' ); ?></h2>
                    </div>
                    <div class="aimt-card__body">
                        <?php do_settings_fields( 'aimt-settings', 'aimt_api' ); ?>
                    </div>
                </div>

                <!-- Language Card -->
                <div class="aimt-card">
                    <div class="aimt-card__header">
                        <span class="aimt-card__icon">🗺️</span>
                        <h2><?php esc_html_e( 'Language Configuration', 'ai-multilingual-translator' ); ?></h2>
                    </div>
                    <div class="aimt-card__body">
                        <?php do_settings_fields( 'aimt-settings', 'aimt_lang' ); ?>
                    </div>
                </div>

                <!-- Behavior Card -->
                <div class="aimt-card">
                    <div class="aimt-card__header">
                        <span class="aimt-card__icon">⚙️</span>
                        <h2><?php esc_html_e( 'Behavior', 'ai-multilingual-translator' ); ?></h2>
                    </div>
                    <div class="aimt-card__body">
                        <?php do_settings_fields( 'aimt-settings', 'aimt_behavior' ); ?>
                    </div>
                </div>

                <?php submit_button( __( 'Save Settings', 'ai-multilingual-translator' ), 'primary aimt-submit' ); ?>
            </form>
        </div>

        <!-- Sidebar column -->
        <div class="aimt-sidebar">

            <!-- Quick Actions -->
            <div class="aimt-card">
                <div class="aimt-card__header">
                    <span class="aimt-card__icon">⚡</span>
                    <h2><?php esc_html_e( 'Quick Actions', 'ai-multilingual-translator' ); ?></h2>
                </div>
                <div class="aimt-card__body">
                    <p class="description"><?php esc_html_e( 'Flush permalink structure after changing language settings.', 'ai-multilingual-translator' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'options-permalink.php' ) ); ?>" class="button button-secondary">
                        <?php esc_html_e( '🔄 Flush Permalinks', 'ai-multilingual-translator' ); ?>
                    </a>

                    <hr>

                    <p class="description"><?php esc_html_e( 'Test your API connection.', 'ai-multilingual-translator' ); ?></p>
                    <button type="button" id="aimt-test-api" class="button button-secondary">
                        <?php esc_html_e( '🧪 Test API Connection', 'ai-multilingual-translator' ); ?>
                    </button>
                    <div id="aimt-api-test-result" class="aimt-inline-result"></div>
                </div>
            </div>

            <!-- Shortcode Reference -->
            <div class="aimt-card">
                <div class="aimt-card__header">
                    <span class="aimt-card__icon">📋</span>
                    <h2><?php esc_html_e( 'Shortcode', 'ai-multilingual-translator' ); ?></h2>
                </div>
                <div class="aimt-card__body">
                    <p><?php esc_html_e( 'Add the language switcher anywhere:', 'ai-multilingual-translator' ); ?></p>
                    <code class="aimt-code">[ai_language_switcher]</code>
                    <code class="aimt-code">[ai_language_switcher style="flags"]</code>
                    <code class="aimt-code">[ai_language_switcher style="buttons" show_flags="true"]</code>
                    <p class="description"><?php esc_html_e( 'Styles: dropdown (default), flags, buttons', 'ai-multilingual-translator' ); ?></p>
                </div>
            </div>

            <!-- URL Structure -->
            <div class="aimt-card">
                <div class="aimt-card__header">
                    <span class="aimt-card__icon">🔗</span>
                    <h2><?php esc_html_e( 'URL Structure', 'ai-multilingual-translator' ); ?></h2>
                </div>
                <div class="aimt-card__body">
                    <?php
                    $enabled = AiMultilingualTranslator\Languages::get_enabled();
                    foreach ( $enabled as $code => $data ) :
                    ?>
                    <div class="aimt-url-example">
                        <span class="aimt-flag"><?php echo esc_html( $data['flag'] ); ?></span>
                        <code><?php echo esc_html( home_url( '/' . $code . '/your-page/' ) ); ?></code>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div><!-- .aimt-sidebar -->

    </div><!-- .aimt-layout -->

</div><!-- .aimt-wrap -->
