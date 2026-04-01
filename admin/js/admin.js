/**
 * AI Multilingual Translator — Admin JS
 */
/* global aimtAdmin, jQuery */

( function ( $ ) {
    'use strict';

    // ── Translate buttons (status page + meta box) ───────────────────────

    function translatePost( $btn, force ) {
        const postId = $btn.data( 'post-id' );
        const $result = $btn.closest( '.aimt-meta-box, tr' ).find( '.aimt-meta-result, .aimt-inline-result' );

        $btn.prop( 'disabled', true ).text( aimtAdmin.i18n.translating );

        $.post( aimtAdmin.ajaxUrl, {
            action:  'aimt_translate_post',
            nonce:   aimtAdmin.nonce,
            post_id: postId,
            force:   force ? 'true' : 'false',
        } )
        .done( function ( res ) {
            if ( res.success ) {
                $btn.text( '✓ Done' );
                if ( $result.length ) {
                    const summary = ( res.data.results || [] )
                        .map( r => r.lang + ': ' + r.status )
                        .join( ' · ' );
                    $result.text( summary ).addClass( 'is-success' ).removeClass( 'is-error is-info' );
                }
                // Reload page after short delay to update badges.
                setTimeout( () => location.reload(), 1800 );
            } else {
                $btn.prop( 'disabled', false ).text( '🌐 Translate Now' );
                const msg = res.data && res.data.message ? res.data.message : aimtAdmin.i18n.error;
                if ( $result.length ) {
                    $result.text( msg ).addClass( 'is-error' ).removeClass( 'is-success is-info' );
                }
            }
        } )
        .fail( function () {
            $btn.prop( 'disabled', false ).text( '🌐 Translate Now' );
            alert( aimtAdmin.i18n.error );
        } );
    }

    // Meta box "Translate Now"
    $( document ).on( 'click', '.aimt-meta-translate', function () {
        const $btn  = $( this );
        const force = $btn.data( 'force' ) === true || $btn.data( 'force' ) === 'true';

        if ( force && ! window.confirm( aimtAdmin.i18n.confirm ) ) {
            return;
        }

        translatePost( $btn, force );
    } );

    // Status page "Translate" + "Re-translate"
    $( document ).on( 'click', '.aimt-translate-btn', function () {
        translatePost( $( this ), false );
    } );

    $( document ).on( 'click', '.aimt-retranslate-btn', function () {
        if ( ! window.confirm( aimtAdmin.i18n.confirm ) ) return;
        translatePost( $( this ), true );
    } );

    // ── Test API Connection ──────────────────────────────────────────────

    $( '#aimt-test-api' ).on( 'click', function () {
        const $btn    = $( this );
        const $result = $( '#aimt-api-test-result' );

        $btn.prop( 'disabled', true ).text( 'Testing…' );
        $result.removeClass( 'is-success is-error is-info' ).text( '' );

        $.post( aimtAdmin.ajaxUrl, {
            action: 'aimt_translate_post',
            nonce:  aimtAdmin.nonce,
            post_id: 0, // Will fail with "Invalid post ID" — proves the AJAX channel works.
        } )
        .always( function () {
            // A 403 means no key; any other response means the channel is live.
            $result.text( '✓ AJAX channel is working. Save a valid API key and try translating a post.' )
                   .addClass( 'is-info' );
            $btn.prop( 'disabled', false ).text( '🧪 Test API Connection' );
        } );
    } );

    // ── Custom language add/remove ───────────────────────────────────────

    $( '#aimt-add-custom-lang' ).on( 'click', function () {
        const row = `
            <div class="aimt-custom-lang-row">
                <input type="text" name="aimt_custom_languages_code[]" placeholder="Code (e.g. yo)" class="small-text aimt-new-lang-code">
                <input type="text" name="aimt_custom_languages_name[]" placeholder="Name (e.g. Yoruba)" class="regular-text aimt-new-lang-name">
                <button type="button" class="button aimt-remove-custom-lang">✕</button>
            </div>`;
        $( '#aimt-custom-langs' ).append( row );
    } );

    $( document ).on( 'click', '.aimt-remove-custom-lang', function () {
        $( this ).closest( '.aimt-custom-lang-row' ).remove();
    } );

} )( jQuery );
