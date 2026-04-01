<?php
/**
 * Template: Language Switcher.
 *
 * Variables injected from LanguageSwitcher::render():
 *   $enabled      — array of enabled language data
 *   $current_lang — currently active lang code
 *   $post_id      — current post ID
 *   $style        — dropdown | flags | buttons
 *   $show_flags   — bool
 *   $show_names   — bool
 *
 * @package AiMultilingualTranslator
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div class="aimt-switcher aimt-switcher--<?php echo esc_attr( $style ); ?>"
     data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
     aria-label="<?php esc_attr_e( 'Language switcher', 'ai-multilingual-translator' ); ?>">

    <?php if ( 'dropdown' === $style ) : ?>

        <div class="aimt-switcher__current" tabindex="0" role="button" aria-haspopup="listbox" aria-expanded="false">
            <?php
            $current_data = $enabled[ $current_lang ] ?? reset( $enabled );
            if ( $show_flags ) : ?>
                <span class="aimt-flag" aria-hidden="true"><?php echo esc_html( $current_data['flag'] ); ?></span>
            <?php endif;
            if ( $show_names ) : ?>
                <span class="aimt-lang-name"><?php echo esc_html( $current_data['native'] ); ?></span>
            <?php endif; ?>
            <span class="aimt-switcher__arrow" aria-hidden="true">▾</span>
        </div>

        <ul class="aimt-switcher__dropdown" role="listbox">
            <?php foreach ( $enabled as $code => $data ) : ?>
            <li class="aimt-switcher__option <?php echo $code === $current_lang ? 'aimt-switcher__option--active' : ''; ?>"
                role="option"
                aria-selected="<?php echo $code === $current_lang ? 'true' : 'false'; ?>"
                data-lang="<?php echo esc_attr( $code ); ?>"
                tabindex="0">
                <?php if ( $show_flags ) : ?>
                    <span class="aimt-flag" aria-hidden="true"><?php echo esc_html( $data['flag'] ); ?></span>
                <?php endif; ?>
                <?php if ( $show_names ) : ?>
                    <span class="aimt-lang-name"><?php echo esc_html( $data['native'] ); ?></span>
                <?php endif; ?>
                <?php if ( $code === $current_lang ) : ?>
                    <span class="aimt-checkmark" aria-hidden="true">✓</span>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>

    <?php elseif ( 'flags' === $style ) : ?>

        <div class="aimt-switcher__flags" role="listbox">
            <?php foreach ( $enabled as $code => $data ) : ?>
            <button
                class="aimt-flag-btn <?php echo $code === $current_lang ? 'aimt-flag-btn--active' : ''; ?>"
                data-lang="<?php echo esc_attr( $code ); ?>"
                title="<?php echo esc_attr( $data['name'] ); ?>"
                aria-label="<?php echo esc_attr( $data['name'] ); ?>"
                <?php echo $code === $current_lang ? 'aria-current="true"' : ''; ?>>
                <?php echo esc_html( $data['flag'] ); ?>
            </button>
            <?php endforeach; ?>
        </div>

    <?php elseif ( 'buttons' === $style ) : ?>

        <div class="aimt-switcher__buttons" role="listbox">
            <?php foreach ( $enabled as $code => $data ) : ?>
            <button
                class="aimt-lang-btn <?php echo $code === $current_lang ? 'aimt-lang-btn--active' : ''; ?>"
                data-lang="<?php echo esc_attr( $code ); ?>"
                aria-label="<?php echo esc_attr( $data['name'] ); ?>"
                <?php echo $code === $current_lang ? 'aria-current="true"' : ''; ?>>
                <?php if ( $show_flags ) : ?>
                    <span class="aimt-flag" aria-hidden="true"><?php echo esc_html( $data['flag'] ); ?></span>
                <?php endif; ?>
                <?php if ( $show_names ) : ?>
                    <span><?php echo esc_html( strtoupper( $code ) ); ?></span>
                <?php endif; ?>
            </button>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

</div>
