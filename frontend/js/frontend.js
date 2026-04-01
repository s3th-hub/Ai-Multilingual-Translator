/**
 * AI Multilingual Translator — Frontend JS
 * Handles language switcher interactions + AJAX language switch.
 */
/* global aimtFrontend, jQuery */

( function ( $ ) {
    'use strict';

    const {
        ajaxUrl,
        nonce,
        currentLang,
    } = aimtFrontend;

    // ── Dropdown open/close ──────────────────────────────────────────────

    function openDropdown( $sw ) {
        $sw.addClass( 'is-open' );
        $sw.find( '.aimt-switcher__current' ).attr( 'aria-expanded', 'true' );
    }

    function closeDropdown( $sw ) {
        $sw.removeClass( 'is-open' );
        $sw.find( '.aimt-switcher__current' ).attr( 'aria-expanded', 'false' );
    }

    function closeAllDropdowns() {
        $( '.aimt-switcher--dropdown' ).each( function () {
            closeDropdown( $( this ) );
        } );
    }

    $( document ).on( 'click', '.aimt-switcher__current', function ( e ) {
        e.stopPropagation();
        const $sw = $( this ).closest( '.aimt-switcher--dropdown' );
        if ( $sw.hasClass( 'is-open' ) ) {
            closeDropdown( $sw );
        } else {
            closeAllDropdowns();
            openDropdown( $sw );
        }
    } );

    $( document ).on( 'keydown', '.aimt-switcher__current', function ( e ) {
        if ( e.key === 'Enter' || e.key === ' ' ) {
            e.preventDefault();
            $( this ).trigger( 'click' );
        }
        if ( e.key === 'Escape' ) {
            closeDropdown( $( this ).closest( '.aimt-switcher--dropdown' ) );
        }
    } );

    // Close on outside click.
    $( document ).on( 'click', function () {
        closeAllDropdowns();
    } );

    // ── Language selection ───────────────────────────────────────────────

    function switchLanguage( lang, $switcher ) {
        if ( lang === currentLang ) {
            closeAllDropdowns();
            return;
        }

        $switcher.addClass( 'is-loading' );

        const postId = $switcher.data( 'post-id' ) || 0;

        $.post( ajaxUrl, {
            action:  'aimt_switch_lang',
            nonce:   nonce,
            lang:    lang,
            post_id: postId,
        } )
        .done( function ( res ) {
            if ( res.success && res.data.redirect ) {
                // Set cookie for 30 days.
                const expires = new Date();
                expires.setDate( expires.getDate() + 30 );
                document.cookie = 'aimt_lang=' + encodeURIComponent( lang )
                    + '; path=/; expires=' + expires.toUTCString()
                    + '; SameSite=Lax';

                window.location.href = res.data.redirect;
            } else {
                $switcher.removeClass( 'is-loading' );
            }
        } )
        .fail( function () {
            $switcher.removeClass( 'is-loading' );
        } );
    }

    // Dropdown option click.
    $( document ).on( 'click keydown', '.aimt-switcher__option', function ( e ) {
        if ( e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ' ) return;
        e.preventDefault();
        const lang     = $( this ).data( 'lang' );
        const $switcher = $( this ).closest( '.aimt-switcher' );
        closeAllDropdowns();
        switchLanguage( lang, $switcher );
    } );

    // Flag button click.
    $( document ).on( 'click', '.aimt-flag-btn', function () {
        const lang      = $( this ).data( 'lang' );
        const $switcher = $( this ).closest( '.aimt-switcher' );
        switchLanguage( lang, $switcher );
    } );

    // Pills/buttons click.
    $( document ).on( 'click', '.aimt-lang-btn', function () {
        const lang      = $( this ).data( 'lang' );
        const $switcher = $( this ).closest( '.aimt-switcher' );
        switchLanguage( lang, $switcher );
    } );

    // ── Mark currently active language option ────────────────────────────
    // (Handles cases where PHP current detection might differ from cookie.)
    $( function () {
        const lang = currentLang;

        $( '.aimt-switcher__option' ).each( function () {
            const isActive = $( this ).data( 'lang' ) === lang;
            $( this ).toggleClass( 'aimt-switcher__option--active', isActive );
            $( this ).attr( 'aria-selected', isActive ? 'true' : 'false' );
        } );

        $( '.aimt-flag-btn' ).each( function () {
            $( this ).toggleClass( 'aimt-flag-btn--active', $( this ).data( 'lang' ) === lang );
        } );

        $( '.aimt-lang-btn' ).each( function () {
            $( this ).toggleClass( 'aimt-lang-btn--active', $( this ).data( 'lang' ) === lang );
        } );
    } );

} )( jQuery );
